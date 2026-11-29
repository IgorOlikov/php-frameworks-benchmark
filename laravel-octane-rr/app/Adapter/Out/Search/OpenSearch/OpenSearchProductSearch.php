<?php

declare(strict_types=1);

namespace App\Adapter\Out\Search\OpenSearch;

use App\Application\Ports\Out\ProductSearchInterface;
use App\Domain\Catalog\Product;
use Illuminate\Contracts\Config\Repository;
use OpenSearch\Client;

final class OpenSearchProductSearch implements ProductSearchInterface
{
    private ?Client $client = null;

    private readonly array $settings;

    private readonly string $index;

    private readonly bool $refresh;

    public function __construct(private readonly OpenSearchClientFactory $clientFactory, Repository $config)
    {
        $this->settings = $config->get('opensearch');
        $this->index = $this->settings['index'];
        $this->refresh = (bool) $this->settings['refresh'];
    }

    public function ensureIndex(): void
    {
        if ($this->client()->indices()->exists(['index' => $this->index])) {
            return;
        }

        $this->client()->indices()->create([
            'index' => $this->index,
            'body' => OpenSearchProductDocument::indexDefinition(),
        ]);
    }

    public function index(Product $product): void
    {
        $this->client()->index([
            'index' => $this->index,
            'id' => $product->id()->toString(),
            'body' => OpenSearchProductDocument::serialize($product),
            'refresh' => $this->refresh,
        ]);
    }

    public function search(string $query, int $limit): array
    {
        $response = $this->client()->search([
            'index' => $this->index,
            'body' => OpenSearchProductDocument::searchBody($query, $limit),
        ]);

        return OpenSearchProductDocument::hydrateHits($response);
    }

    private function client(): Client
    {
        // The DI container constructs this adapter before Swoole starts its HTTP workers.
        return $this->client ??= $this->clientFactory->create($this->settings);
    }
}
