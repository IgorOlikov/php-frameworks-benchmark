<?php

declare(strict_types=1);

use App\Adapter\In\Http\ExceptionHandler\AppExceptionHandler;
use App\Adapter\In\Http\ExceptionHandler\DomainExceptionHandler;
use App\Adapter\In\Http\ExceptionHandler\ValidationExceptionHandler;
use Hyperf\HttpServer\Exception\Handler\HttpExceptionHandler;

return [
    'handler' => [
        'http' => [
            HttpExceptionHandler::class,
            ValidationExceptionHandler::class,
            DomainExceptionHandler::class,
            AppExceptionHandler::class,
        ],
    ],
];
