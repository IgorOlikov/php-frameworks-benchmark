<?php

declare(strict_types=1);

namespace App\Adapter\Out\Search\OpenSearch\Native;

use Closure;
use RuntimeException;
use Swoole\Coroutine\Channel;

/**
 * Coroutine-safe pool of NativeHttpClient connections for one Swoole worker.
 *
 * A connection serves one coroutine at a time; at most $size connections are opened lazily and
 * reused (keep-alive). With SWOOLE_HOOK_ALL their stream sockets yield to other coroutines on I/O.
 */
final class NativeHttpClientPool implements NativeHttpTransport
{
    private ?Channel $idle = null;

    private int $opened = 0;

    /**
     * @param Closure(): NativeHttpClient $factory
     */
    public function __construct(
        private readonly Closure $factory,
        private readonly int $size,
        private readonly float $waitTimeout,
    ) {
    }

    public function request(string $method, string $path, string $body = ''): array
    {
        // Created on first use: the channel belongs to the worker process, not to the master that built the container.
        $this->idle ??= new Channel($this->size);
        if ($this->idle->isEmpty() && $this->opened < $this->size) {
            ++$this->opened;
            $client = ($this->factory)();
        } else {
            $client = $this->idle->pop($this->waitTimeout);
            if (! $client instanceof NativeHttpClient) {
                throw new RuntimeException(sprintf('No free OpenSearch connection within %.3f s (pool size %d)', $this->waitTimeout, $this->size));
            }
        }

        try {
            return $client->request($method, $path, $body);
        } finally {
            // The client drops a broken socket itself and reconnects on the next request.
            $this->idle->push($client);
        }
    }
}
