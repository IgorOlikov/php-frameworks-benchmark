<?php

declare(strict_types=1);

namespace App\Adapter\In\Console\Command;

use App\Application\Ports\Out\ProductSearchInterface;
use Hyperf\Command\Command;

final class CreateProductSearchIndexCommand extends Command
{
    protected ?string $signature = 'catalog:create-search-index';

    protected string $description = 'Create the OpenSearch product index when it does not exist';

    public function __construct(private readonly ProductSearchInterface $search)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->search->ensureIndex();
        $this->output->success('The product search index is ready.');

        return self::SUCCESS;
    }
}
