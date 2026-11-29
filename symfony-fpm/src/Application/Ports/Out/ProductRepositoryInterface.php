<?php

declare(strict_types=1);

namespace App\Application\Ports\Out;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ValueObject\ProductId;

interface ProductRepositoryInterface
{
    public function save(Product $product): void;

    public function findById(ProductId $id): ?Product;
}
