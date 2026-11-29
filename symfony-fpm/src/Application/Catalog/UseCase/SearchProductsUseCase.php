<?php

declare(strict_types=1);

namespace App\Application\Catalog\UseCase;

use App\Application\Catalog\DTO\ProductOutput;
use App\Application\Ports\In\SearchProductsUseCaseInterface;
use App\Application\Ports\Out\ProductSearchInterface;

final class SearchProductsUseCase implements SearchProductsUseCaseInterface
{
    public function __construct(private readonly ProductSearchInterface $search)
    {
    }

    public function execute(string $query, int $limit): array
    {
        $limit = max(1, min(100, $limit));

        return array_map(
            static fn ($product) => ProductOutput::fromProduct($product),
            $this->search->search(trim($query), $limit)
        );
    }
}
