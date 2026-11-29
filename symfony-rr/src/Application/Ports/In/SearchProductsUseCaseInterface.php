<?php

declare(strict_types=1);

namespace App\Application\Ports\In;

use App\Application\Catalog\DTO\ProductOutput;

interface SearchProductsUseCaseInterface
{
    /** @return list<ProductOutput> */
    public function execute(string $query, int $limit): array;
}
