<?php

declare(strict_types=1);

namespace App\Application\Catalog\DTO;

use App\Domain\Catalog\Product;
use DateTimeInterface;
use JsonSerializable;

final class ProductOutput implements JsonSerializable
{
    private function __construct(private readonly Product $product)
    {
    }

    public static function fromProduct(Product $product): self
    {
        return new self($product);
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->product->id()->toString(),
            'sku' => $this->product->sku()->toString(),
            'name' => $this->product->name(),
            'description' => $this->product->description(),
            'price_minor' => $this->product->price()->amountMinor(),
            'currency' => $this->product->price()->currency(),
            'active' => $this->product->active(),
            'created_at' => $this->product->createdAt()->format(DateTimeInterface::ATOM),
        ];
    }
}
