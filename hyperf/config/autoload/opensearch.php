<?php

declare(strict_types=1);

use function Hyperf\Support\env;

return [
    'host' => env('OPENSEARCH_HOST', 'http://opensearch:9200'),
    'index' => env('OPENSEARCH_PRODUCT_INDEX', 'products'),
    'refresh' => env('OPENSEARCH_REFRESH', true),
    'connect_timeout' => (float) env('OPENSEARCH_CONNECT_TIMEOUT', 3),
    'timeout' => (float) env('OPENSEARCH_TIMEOUT', 5),
    'pool_wait_timeout' => max(0.001, (float) env('OPENSEARCH_POOL_WAIT_TIMEOUT', 3)),
    'coroutine_concurrency' => (int) env('OPENSEARCH_COROUTINE_CONCURRENCY', 8),
];
