<?php

return [
    'host' => env('OPENSEARCH_HOST', 'http://opensearch:9200'),
    'index' => env('OPENSEARCH_PRODUCT_INDEX', 'products'),
    'refresh' => env('OPENSEARCH_REFRESH', false),
    'connect_timeout' => (float) env('OPENSEARCH_CONNECT_TIMEOUT', 3),
    'timeout' => (float) env('OPENSEARCH_TIMEOUT', 5),
];
