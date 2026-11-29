<?php

declare(strict_types=1);

namespace App\Application\Catalog\UseCase;

use App\Application\Catalog\DTO\ProductOutput;
use App\Application\Ports\In\GetProductUseCaseInterface;
use App\Application\Ports\Out\ProductRepositoryInterface;
use App\Domain\Catalog\Exception\ProductNotFoundException;
use App\Domain\Catalog\ValueObject\ProductId;

final class GetProductUseCase implements GetProductUseCaseInterface
{
    public function __construct(private readonly ProductRepositoryInterface $products)
    {
    }

    public function execute(string $id): ProductOutput
    {
        $product = $this->products->findById(ProductId::fromString($id));

        if ($product === null) {
            throw ProductNotFoundException::withId($id);
        }

        return ProductOutput::fromProduct($product);
    }
}
