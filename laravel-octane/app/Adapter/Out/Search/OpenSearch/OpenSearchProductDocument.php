<?php

declare(strict_types=1);

namespace App\Adapter\Out\Search\OpenSearch;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ValueObject\Money;
use App\Domain\Catalog\ValueObject\ProductId;
use App\Domain\Catalog\ValueObject\Sku;
use DateTimeImmutable;
use DateTimeInterface;
use stdClass;

/**
 * The product document in OpenSearch: index settings, search query, serialization and hydration.
 * Shared by the SDK adapter and the native HTTP adapter, so both send and read exactly the same JSON.
 */
final class OpenSearchProductDocument
{
    public static function indexDefinition(): array
    {
        return [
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
        ];
    }

    public static function searchBody(string $query, int $limit): array
    {
        return [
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
        ];
    }

    public static function serialize(Product $product): array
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

    public static function hydrate(array $source): Product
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

    /** @return list<Product> */
    public static function hydrateHits(array $response): array
    {
        return array_map(
            static fn (array $hit): Product => self::hydrate($hit['_source']),
            $response['hits']['hits'] ?? []
        );
    }
}
