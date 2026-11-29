<?php

declare(strict_types=1);

use App\Adapter\In\Listener\PostgreSQLPoolWatcher;
use Hyperf\ExceptionHandler\Listener\ErrorExceptionHandler;

return [
    ErrorExceptionHandler::class,
    PostgreSQLPoolWatcher::class,
];
