<?php

declare(strict_types=1);

namespace App\Application\Ports\Out;

use App\Domain\Catalog\Product;

interface ProductSearchInterface
{
    public function ensureIndex(): void;

    public function index(Product $product): void;

    /** @return list<Product> */
    public function search(string $query, int $limit): array;
}
