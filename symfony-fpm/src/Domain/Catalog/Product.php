<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Catalog\ValueObject\Money;
use App\Domain\Catalog\ValueObject\ProductId;
use App\Domain\Catalog\ValueObject\Sku;
use DateTimeImmutable;
use InvalidArgumentException;

final class Product
{
    private function __construct(
        private readonly ProductId $id,
        private readonly Sku $sku,
        private readonly string $name,
        private readonly string $description,
        private readonly Money $price,
        private readonly bool $active,
        private readonly DateTimeImmutable $createdAt,
        private readonly DateTimeImmutable $updatedAt
    ) {
        if ($name === '' || mb_strlen($name) > 255) {
            throw new InvalidArgumentException('Product name must contain 1-255 characters.');
        }

        if (mb_strlen($description) > 5000) {
            throw new InvalidArgumentException('Product description cannot exceed 5000 characters.');
        }
    }

    public static function create(
        ProductId $id,
        Sku $sku,
        string $name,
        string $description,
        Money $price,
        bool $active = true
    ): self {
        $now = new DateTimeImmutable();

        return new self($id, $sku, trim($name), trim($description), $price, $active, $now, $now);
    }

    public static function reconstitute(
        ProductId $id,
        Sku $sku,
        string $name,
        string $description,
        Money $price,
        bool $active,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt
    ): self {
        return new self($id, $sku, $name, $description, $price, $active, $createdAt, $updatedAt);
    }

    public function id(): ProductId
    {
        return $this->id;
    }

    public function sku(): Sku
    {
        return $this->sku;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function price(): Money
    {
        return $this->price;
    }

    public function active(): bool
    {
        return $this->active;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
