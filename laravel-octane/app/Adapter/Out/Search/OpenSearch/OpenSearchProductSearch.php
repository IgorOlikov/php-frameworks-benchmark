<?php

declare(strict_types=1);

namespace App\Adapter\Out\Search\OpenSearch;

use App\Application\Ports\Out\ProductSearchInterface;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ValueObject\Money;
use App\Domain\Catalog\ValueObject\ProductId;
use App\Domain\Catalog\ValueObject\Sku;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Config\Repository;
use OpenSearch\Client;
use stdClass;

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
            'body' => [
                'settings' => [
                    'number_of_shards' => 1,
                    'number_of_replicas' => 0,
                ],
                'mappings' => [
                    'properties' => [
                        'id' => ['type' => 'keyword'],
                        'sku' => ['type' => 'keyword'],
                        'name' => ['type' => 'text', 'fields' => ['keyword' => ['type' => 'keyword']]],
                        'description' => ['type' => 'text'],
                        'price_minor' => ['type' => 'long'],
                        'currency' => ['type' => 'keyword'],
                        'active' => ['type' => 'boolean'],
                        'created_at' => ['type' => 'date'],
                        'updated_at' => ['type' => 'date'],
                    ],
                ],
            ],
        ]);
    }

    public function index(Product $product): void
    {
        $this->client()->index([
            'index' => $this->index,
            'id' => $product->id()->toString(),
            'body' => $this->serialize($product),
            'refresh' => $this->refresh,
        ]);
    }

    public function search(string $query, int $limit): array
    {
        $response = $this->client()->search([
            'index' => $this->index,
            'body' => [
                'size' => $limit,
                'query' => $query === '' ? ['match_all' => new stdClass()] : [
                    'multi_match' => [
                        'query' => $query,
                        'fields' => ['name^3', 'description', 'sku^2'],
                        'type' => 'best_fields',
                    ],
                ],
                'sort' => [
                    ['created_at' => ['order' => 'desc', 'unmapped_type' => 'date']],
                ],
            ],
        ]);

        return array_map(
            fn (array $hit): Product => $this->hydrate($hit['_source']),
            $response['hits']['hits'] ?? []
        );
    }

    private function client(): Client
    {
        // The DI container constructs this adapter before Swoole starts its HTTP workers.
        return $this->client ??= $this->clientFactory->create($this->settings);
    }

    private function serialize(Product $product): array
    {
        return [
            'id' => $product->id()->toString(),
            'sku' => $product->sku()->toString(),
            'name' => $product->name(),
            'description' => $product->description(),
            'price_minor' => $product->price()->amountMinor(),
            'currency' => $product->price()->currency(),
            'active' => $product->active(),
            'created_at' => $product->createdAt()->format(DateTimeInterface::ATOM),
            'updated_at' => $product->updatedAt()->format(DateTimeInterface::ATOM),
        ];
    }

    private function hydrate(array $source): Product
    {
        return Product::reconstitute(
            ProductId::fromString($source['id']),
            Sku::fromString($source['sku']),
            $source['name'],
            $source['description'],
            Money::of((int) $source['price_minor'], $source['currency']),
            (bool) $source['active'],
            new DateTimeImmutable($source['created_at']),
            new DateTimeImmutable($source['updated_at'])
        );
    }
}
