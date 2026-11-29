<?php

declare(strict_types=1);

use App\Adapter\In\Console\Command\CreateProductSearchIndexCommand;
use Hyperf\Database\Commands\Migrations\MigrateCommand;
use Hyperf\Database\Commands\Migrations\InstallCommand;

return [
    MigrateCommand::class,
    InstallCommand::class,
    CreateProductSearchIndexCommand::class,
];
