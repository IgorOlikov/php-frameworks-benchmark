<?php

declare(strict_types=1);

return [
    'generator' => [
        'amqp' => [
            'consumer' => [
                'namespace' => 'App\Adapter\In\Amqp\Consumer',
            ],
            'producer' => [
                'namespace' => 'App\Adapter\In\Amqp\Producer',
            ],
        ],
        'aspect' => [
            'namespace' => 'App\Adapter\In\Aspect',
        ],
        'command' => [
            'namespace' => 'App\Adapter\In\Console\Command',
        ],
        'controller' => [
            'namespace' => 'App\Adapter\In\Http\Controller',
        ],
        'job' => [
            'namespace' => 'App\Adapter\In\Job',
        ],
        'listener' => [
            'namespace' => 'App\Adapter\In\Listener',
        ],
        'middleware' => [
            'namespace' => 'App\Adapter\In\Http\Middleware',
        ],
        'Process' => [
            'namespace' => 'App\Adapter\In\Process',
        ],
    ],
];
