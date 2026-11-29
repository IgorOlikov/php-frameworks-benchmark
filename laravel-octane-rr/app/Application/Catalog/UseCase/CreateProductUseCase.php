<?php

declare(strict_types=1);

namespace App\Application\Catalog\UseCase;

use App\Application\Catalog\DTO\CreateProductInput;
use App\Application\Catalog\DTO\ProductOutput;
use App\Application\Ports\In\CreateProductUseCaseInterface;
use App\Application\Ports\Out\ProductRepositoryInterface;
use App\Application\Ports\Out\ProductSearchInterface;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ValueObject\Money;
use App\Domain\Catalog\ValueObject\ProductId;
use App\Domain\Catalog\ValueObject\Sku;

final class CreateProductUseCase implements CreateProductUseCaseInterface
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ProductSearchInterface $search
    ) {
    }

    public function execute(CreateProductInput $input): ProductOutput
    {
        $product = Product::create(
            ProductId::generate(),
            Sku::fromString($input->sku),
            $input->name,
            $input->description,
            Money::of($input->priceMinor, $input->currency),
            $input->active
        );

        $this->products->save($product);
        $this->search->index($product);

        return ProductOutput::fromProduct($product);
    }
}
