<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Adapter\Native;

use App\Adapter\Out\Search\OpenSearch\Native\NativeHttpClient;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Talks to a scripted HTTP server process over real TCP.
 *
 * @internal
 * @coversNothing
 */
final class NativeHttpClientTest extends TestCase
{
    /** @var resource|null */
    private $process;

    private ?string $script = null;

    protected function tearDown(): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process);
            proc_close($this->process);
        }
        if ($this->script !== null) {
            @unlink($this->script);
        }
    }

    public function testContentLengthResponsesShareOneKeepAliveConnection(): void
    {
        $client = new NativeHttpClient($this->serve([
            ['status' => 200, 'body' => '{conn}|{line}|{body}'],
            ['status' => 200, 'body' => '{conn}|{line}|{body}'],
        ]));

        self::assertSame([200, '1|POST /idx/_search HTTP/1.1|{"a":1}'], $client->request('POST', '/idx/_search', '{"a":1}'));
        self::assertSame([200, '1|GET /second HTTP/1.1|'], $client->request('GET', '/second'));
    }

    public function testChunkedBodyWithExtensionsAndTrailer(): void
    {
        $client = new NativeHttpClient($this->serve([
            ['status' => 200, 'chunked' => true, 'body' => str_repeat('0123456789', 5)],
            ['status' => 200, 'body' => 'conn {conn}'],
        ]));

        self::assertSame([200, str_repeat('0123456789', 5)], $client->request('POST', '/x', '{}'));
        self::assertSame([200, 'conn 1'], $client->request('POST', '/x', '{}'), 'the connection stays usable after a chunked body');
    }

    public function testHeadResponseHasNoBodyDespiteContentLength(): void
    {
        $client = new NativeHttpClient($this->serve([
            ['status' => 200, 'headers' => ['Content-Length' => '123']],
            ['status' => 200, 'body' => 'conn {conn}'],
        ]));

        self::assertSame([200, ''], $client->request('HEAD', '/idx'));
        self::assertSame([200, 'conn 1'], $client->request('GET', '/next'));
    }

    public function testErrorStatusIsReturnedWithBody(): void
    {
        $client = new NativeHttpClient($this->serve([['status' => 404, 'body' => '{"error":"index_not_found"}']]));

        self::assertSame([404, '{"error":"index_not_found"}'], $client->request('POST', '/missing/_search', '{}'));
    }

    public function testRequestIsResentOnceWhenKeptAliveConnectionWasClosed(): void
    {
        $client = new NativeHttpClient($this->serve([
            ['status' => 200, 'body' => 'conn {conn}'],
            ['drop' => true],
            ['status' => 200, 'body' => 'conn {conn}|{body}'],
        ]));

        self::assertSame([200, 'conn 1'], $client->request('POST', '/x', 'first'));
        self::assertSame([200, 'conn 2|second'], $client->request('POST', '/x', 'second'));
    }

    public function testConnectionCloseHeaderOpensNewConnection(): void
    {
        $client = new NativeHttpClient($this->serve([
            ['status' => 200, 'headers' => ['Connection' => 'close'], 'body' => 'conn {conn}', 'close_after' => true],
            ['status' => 200, 'body' => 'conn {conn}'],
        ]));

        self::assertSame([200, 'conn 1'], $client->request('GET', '/x'));
        self::assertSame([200, 'conn 2'], $client->request('GET', '/x'));
    }

    public function testIdleConnectionClosedByServerIsDetectedBeforeWriting(): void
    {
        $client = new NativeHttpClient($this->serve([
            ['status' => 200, 'body' => 'conn {conn}', 'close_after' => true],
            ['status' => 200, 'body' => 'conn {conn}'],
        ]));

        self::assertSame([200, 'conn 1'], $client->request('GET', '/x'));
        usleep(50_000); // let the FIN arrive
        self::assertSame([200, 'conn 2'], $client->request('GET', '/x'));
    }

    public function testPersistentSocketIsReusedByTheNextClientInstance(): void
    {
        $url = $this->serve([
            ['status' => 200, 'body' => 'conn {conn}'],
            ['status' => 200, 'body' => 'conn {conn}'],
        ]);

        // In PHP-FPM every request builds a new client; the persistent socket survives between them.
        self::assertSame([200, 'conn 1'], (new NativeHttpClient($url, persistent: true))->request('GET', '/x'));
        self::assertSame([200, 'conn 1'], (new NativeHttpClient($url, persistent: true))->request('GET', '/x'));
    }

    public function testUnreadResponseOnPersistentSocketIsNeverReturnedForTheNextRequest(): void
    {
        $url = $this->serve([
            ['status' => 200, 'body' => 'stale answer'],
            ['status' => 200, 'body' => 'conn {conn}|{body}'],
        ]);

        // Simulates an FPM request that died after sending: the response stays unread on the persistent socket.
        $socket = stream_socket_client(str_replace('http://', 'tcp://', $url), $errno, $error, 3, STREAM_CLIENT_CONNECT | STREAM_CLIENT_PERSISTENT);
        fwrite($socket, "GET /x HTTP/1.1\r\nHost: test\r\n\r\n");
        usleep(50_000);

        self::assertSame([200, 'conn 2|fresh'], (new NativeHttpClient($url, persistent: true))->request('POST', '/x', 'fresh'));
    }

    public function testMalformedStatusLineFails(): void
    {
        $client = new NativeHttpClient($this->serve([['status' => 'abc', 'body' => 'x']]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Malformed HTTP status line');
        $client->request('GET', '/x');
    }

    public function testConnectionErrorFails(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot connect');
        (new NativeHttpClient('http://127.0.0.1:1', 0.5))->request('GET', '/x');
    }

    public function testOnlyPlainHttpUrlsAreAccepted(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new NativeHttpClient('https://opensearch:9200');
    }

    private function serve(array $responses): string
    {
        $this->script = tempnam(sys_get_temp_dir(), 'http-script');
        file_put_contents($this->script, json_encode($responses, JSON_THROW_ON_ERROR));
        $this->process = proc_open([PHP_BINARY, __DIR__ . '/scripted-http-server.php', $this->script], [1 => ['pipe', 'w']], $pipes);
        $url = trim((string) fgets($pipes[1]));
        self::assertStringStartsWith('http://127.0.0.1:', $url);

        return $url;
    }
}
