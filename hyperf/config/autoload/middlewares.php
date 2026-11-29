<?php

declare(strict_types=1);

use Hyperf\Metric\Middleware\MetricMiddleware;
use Hyperf\Validation\Middleware\ValidationMiddleware;

return [
    'http' => [
        MetricMiddleware::class,
        ValidationMiddleware::class,
    ],
];
