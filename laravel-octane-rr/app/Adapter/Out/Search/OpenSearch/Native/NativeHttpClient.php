<?php

declare(strict_types=1);

namespace App\Adapter\Out\Search\OpenSearch\Native;

use Closure;
use InvalidArgumentException;
use RuntimeException;

/**
 * Minimal HTTP/1.1 keep-alive client for OpenSearch's JSON API over a PHP stream socket.
 *
 * No PSR-7 objects, middleware or promises: one fwrite() for the request, fgets()/fread() for the response.
 * Supports Content-Length and chunked bodies, HEAD, "Connection: close" and plain http:// only.
 *
 * - Long-running workers (Swoole, RoadRunner) keep the connection in this object.
 * - With $persistent = true (PHP-FPM) PHP keeps the socket open between requests of the same FPM process.
 * - Under Swoole coroutine hooks the stream socket is non-blocking for other coroutines; use one client
 *   per coroutine (see the Hyperf pool).
 *
 * Before reusing a connection the client checks that nothing is pending on it. Unread bytes (a response left
 * over from an interrupted request) or EOF (the server closed an idle connection) mean the connection is
 * dropped and a new one is opened, so a response can never be read for the wrong request.
 */
final class NativeHttpClient implements NativeHttpTransport
{
    /** @var resource|null */
    private $socket = null;

    private readonly string $address;

    private readonly string $hostHeader;

    /** @var Closure(): resource */
    private readonly Closure $connector;

    /**
     * @param null|Closure(): resource $connector opens the connection; for tests
     */
    public function __construct(
        string $baseUrl,
        private readonly float $connectTimeout = 3.0,
        private readonly float $timeout = 5.0,
        private readonly bool $persistent = false,
        ?Closure $connector = null,
    ) {
        $url = parse_url($baseUrl);
        if ($url === false || ($url['scheme'] ?? '') !== 'http' || ! isset($url['host'])) {
            throw new InvalidArgumentException('NativeHttpClient supports plain http:// URLs only, got: ' . $baseUrl);
        }
        $port = $url['port'] ?? 80;
        $this->address = 'tcp://' . $url['host'] . ':' . $port;
        $this->hostHeader = $url['host'] . (isset($url['port']) ? ':' . $port : '');
        $this->connector = $connector ?? $this->connect(...);
    }

    public function request(string $method, string $path, string $body = ''): array
    {
        $message = $method . ' ' . $path . " HTTP/1.1\r\nHost: " . $this->hostHeader
            . "\r\nAccept: application/json\r\nContent-Type: application/json\r\nContent-Length: " . strlen($body)
            . "\r\n\r\n" . $body;

        try {
            return $this->exchange($method, $message);
        } catch (StaleConnectionException) {
            // The kept-alive connection was closed before any response byte arrived: resend once.
            return $this->exchange($method, $message);
        }
    }

    public function close(): void
    {
        if ($this->socket !== null) {
            if (is_resource($this->socket)) {
                fclose($this->socket);
            }
            $this->socket = null;
        }
    }

    /** @return array{0: int, 1: string} */
    private function exchange(string $method, string $message): array
    {
        if ($this->socket !== null && ! $this->isIdle($this->socket)) {
            $this->close();
        }
        if ($this->socket === null) {
            $this->socket = ($this->connector)();
            // A persistent socket may come from an earlier PHP-FPM request: check it like a reused one.
            if ($this->persistent && ! $this->isIdle($this->socket)) {
                $this->close();
                $this->socket = ($this->connector)();
            }
        }

        try {
            $this->write($message);
            $statusLine = fgets($this->socket);
            if ($statusLine === false || $statusLine === '') {
                throw new StaleConnectionException('Connection closed before the response');
            }
            if (preg_match('#^HTTP/1\.[01] (\d{3})#', $statusLine, $match) !== 1) {
                throw new RuntimeException('Malformed HTTP status line: ' . rtrim($statusLine));
            }
            $status = (int) $match[1];

            $length = null;
            $chunked = false;
            $close = false;
            while (($line = fgets($this->socket)) !== "\r\n") {
                if ($line === false) {
                    throw new RuntimeException($this->readError('Truncated HTTP headers'));
                }
                $colon = strpos($line, ':');
                if ($colon === false) {
                    continue;
                }
                $value = trim(substr($line, $colon + 1));
                switch (strtolower(substr($line, 0, $colon))) {
                    case 'content-length':
                        $length = (int) $value;
                        break;
                    case 'transfer-encoding':
                        $chunked = stripos($value, 'chunked') !== false;
                        break;
                    case 'connection':
                        $close = strcasecmp($value, 'close') === 0;
                        break;
                }
            }

            if ($method === 'HEAD' || $status === 204 || $status === 304) {
                $body = '';
            } elseif ($chunked) {
                $body = $this->readChunked();
            } elseif ($length !== null) {
                $body = $this->readExactly($length);
            } else {
                $body = (string) stream_get_contents($this->socket);
                $close = true;
            }
        } catch (\Throwable $e) {
            $this->close();
            throw $e;
        }

        if ($close) {
            $this->close();
        }

        return [$status, $body];
    }

    /** @return resource */
    private function connect()
    {
        $flags = STREAM_CLIENT_CONNECT | ($this->persistent ? STREAM_CLIENT_PERSISTENT : 0);
        $context = stream_context_create(['socket' => ['tcp_nodelay' => true]]);
        $socket = @stream_socket_client($this->address, $errno, $error, $this->connectTimeout, $flags, $context);
        if ($socket === false) {
            throw new RuntimeException(sprintf('Cannot connect to %s: %s (%d)', $this->address, $error, $errno));
        }
        $seconds = (int) $this->timeout;
        stream_set_timeout($socket, $seconds, (int) (($this->timeout - $seconds) * 1_000_000));

        return $socket;
    }

    /** No unread bytes and no EOF on the connection. */
    private function isIdle($socket): bool
    {
        if (! is_resource($socket)) {
            return false;
        }
        $read = [$socket];
        $write = $except = null;

        return @stream_select($read, $write, $except, 0) === 0;
    }

    private function write(string $message): void
    {
        $length = strlen($message);
        for ($written = 0; $written < $length; $written += $bytes) {
            $bytes = @fwrite($this->socket, $written === 0 ? $message : substr($message, $written));
            if ($bytes === false || $bytes === 0) {
                throw new StaleConnectionException('Cannot write the request');
            }
        }
    }

    private function readExactly(int $length): string
    {
        $data = '';
        while (($missing = $length - strlen($data)) > 0) {
            $chunk = fread($this->socket, $missing);
            if ($chunk === false || $chunk === '') {
                throw new RuntimeException($this->readError(sprintf('Response body ended after %d of %d bytes', strlen($data), $length)));
            }
            $data .= $chunk;
        }

        return $data;
    }

    private function readChunked(): string
    {
        $body = '';
        while (true) {
            $line = fgets($this->socket);
            if ($line === false) {
                throw new RuntimeException($this->readError('Truncated chunked body'));
            }
            $size = hexdec(trim(explode(';', $line, 2)[0]));
            if ($size === 0) {
                while (($trailer = fgets($this->socket)) !== "\r\n") {
                    if ($trailer === false) {
                        throw new RuntimeException($this->readError('Truncated chunked trailer'));
                    }
                }

                return $body;
            }
            $body .= $this->readExactly((int) $size);
            $this->readExactly(2);
        }
    }

    private function readError(string $message): string
    {
        return stream_get_meta_data($this->socket)['timed_out'] ? $message . ' (timeout)' : $message;
    }
}
