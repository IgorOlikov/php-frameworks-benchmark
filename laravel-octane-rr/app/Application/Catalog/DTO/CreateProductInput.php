<?php

declare(strict_types=1);

namespace App\Application\Catalog\DTO;

final class CreateProductInput
{
    public function __construct(
        public readonly string $sku,
        public readonly string $name,
        public readonly string $description,
        public readonly int $priceMinor,
        public readonly string $currency,
        public readonly bool $active
    ) {
    }
}
