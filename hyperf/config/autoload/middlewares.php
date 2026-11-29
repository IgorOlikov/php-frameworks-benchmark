<?php

declare(strict_types=1);

use Hyperf\Metric\Middleware\MetricMiddleware;
use Hyperf\Validation\Middleware\ValidationMiddleware;

return [
    'http' => [
        // TEMPORARILY DISABLED for the benchmarks: MetricMiddleware costs ~20% CPU per request even with
        // METRIC_DRIVER=noop, because Timer::end() rebuilds the metric factory via make() on every request.
        // Uncomment to export http_requests metrics again (and set METRIC_DRIVER=prometheus).
        // MetricMiddleware::class,
        ValidationMiddleware::class,
    ],
];
