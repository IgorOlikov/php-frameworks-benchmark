<?php

declare(strict_types=1);

namespace App\Adapter\Out\Search\OpenSearch\Native;

interface NativeHttpTransport
{
    /**
     * Sends one HTTP request and returns the status code and the response body.
     * Only for idempotent requests: a request may be sent twice if a kept-alive connection was closed.
     *
     * @return array{0: int, 1: string}
     */
    public function request(string $method, string $path, string $body = ''): array;
}
