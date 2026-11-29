<?php

declare(strict_types=1);

namespace App\Adapter\Out\Persistence\PostgreSQL;

use App\Application\Ports\Out\ProductRepositoryInterface;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ValueObject\Money;
use App\Domain\Catalog\ValueObject\ProductId;
use App\Domain\Catalog\ValueObject\Sku;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionResolverInterface;
use PDO;

final class PostgreSQLProductRepository implements ProductRepositoryInterface
{
    public function __construct(private readonly ConnectionResolverInterface $connections)
    {
    }

    public function save(Product $product): void
    {
        $connection = $this->connections->connection();
        assert($connection instanceof Connection);

        $statement = $connection->getPdo()->prepare(
            'INSERT INTO products (
                id, sku, name, description, price_minor, currency, active, created_at, updated_at
            ) VALUES (
                :id, :sku, :name, :description, :price_minor, :currency, :active, :created_at, :updated_at
            )
            ON CONFLICT (id) DO UPDATE SET
                sku = EXCLUDED.sku,
                name = EXCLUDED.name,
                description = EXCLUDED.description,
                price_minor = EXCLUDED.price_minor,
                currency = EXCLUDED.currency,
                active = EXCLUDED.active,
                updated_at = EXCLUDED.updated_at'
        );

        $values = [
            'id' => $product->id()->toString(),
            'sku' => $product->sku()->toString(),
            'name' => $product->name(),
            'description' => $product->description(),
            'price_minor' => $product->price()->amountMinor(),
            'currency' => $product->price()->currency(),
            'active' => $product->active(),
            'created_at' => $product->createdAt()->format('Y-m-d H:i:s.u'),
            'updated_at' => $product->updatedAt()->format('Y-m-d H:i:s.u'),
        ];

        foreach ($values as $name => $value) {
            $statement->bindValue(':' . $name, $value, match (gettype($value)) {
                'integer' => PDO::PARAM_INT,
                'boolean' => PDO::PARAM_BOOL,
                default => PDO::PARAM_STR,
            });
        }

        $statement->execute();
    }

    public function findById(ProductId $id): ?Product
    {
        $connection = $this->connections->connection();
        assert($connection instanceof Connection);

        $statement = $connection->getReadPdo()->prepare(
            'SELECT id, sku, name, description, price_minor, currency, active, created_at, updated_at
             FROM products
             WHERE id = :id
             LIMIT 1'
        );
        $statement->bindValue(':id', $id->toString(), PDO::PARAM_STR);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return Product::reconstitute(
            ProductId::fromString($row['id']),
            Sku::fromString($row['sku']),
            $row['name'],
            $row['description'],
            Money::of((int) $row['price_minor'], $row['currency']),
            (bool) $row['active'],
            new DateTimeImmutable($row['created_at']),
            new DateTimeImmutable($row['updated_at'])
        );
    }
}
