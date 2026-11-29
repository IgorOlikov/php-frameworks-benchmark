<?php

declare(strict_types=1);

namespace App\Adapter\In\Listener;

use Hyperf\Metric\Listener\DBPoolWatcher;

final class PostgreSQLPoolWatcher extends DBPoolWatcher
{
    public function getPrefix(): string
    {
        return 'postgresql';
    }
}
