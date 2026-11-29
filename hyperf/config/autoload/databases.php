<?php

declare(strict_types=1);

use function Hyperf\Support\env;

return [
    'default' => [
        'driver' => env('DB_DRIVER', 'pgsql'),
        'host' => env('DB_HOST', 'postgres'),
        'port' => (int) env('DB_PORT', 5432),
        'database' => env('DB_DATABASE', 'catalog'),
        'username' => env('DB_USERNAME', 'hyperf'),
        'password' => env('DB_PASSWORD', 'hyperf'),
        'charset' => 'utf8',
        'prefix' => env('DB_PREFIX', ''),
        'schema' => env('DB_SCHEMA', 'public'),
        'sslmode' => env('DB_SSLMODE', 'prefer'),
        'options' => [
            // One round trip per query instead of Parse/Bind/Execute + DEALLOCATE for native prepares.
            PDO::ATTR_EMULATE_PREPARES => filter_var(env('DB_EMULATE_PREPARES', true), FILTER_VALIDATE_BOOL),
        ],
        'pool' => [
            'min_connections' => (int) env('DB_POOL_MIN', 1),
            'max_connections' => (int) env('DB_POOL_MAX', 10),
            'connect_timeout' => (float) env('DB_CONNECT_TIMEOUT', 5),
            'wait_timeout' => (float) env('DB_WAIT_TIMEOUT', 3),
            'heartbeat' => 30,
            'max_idle_time' => (float) env('DB_MAX_IDLE_TIME', 60),
        ],
    ],
];
