<?php

declare(strict_types=1);

namespace App\Adapter\In\Http\Controller;

use App\Adapter\In\Http\Request\CreateProductRequest;
use App\Adapter\In\Http\Request\SearchProductsRequest;
use App\Application\Catalog\DTO\CreateProductInput;
use App\Application\Ports\In\CreateProductUseCaseInterface;
use App\Application\Ports\In\GetProductUseCaseInterface;
use App\Application\Ports\In\SearchProductsUseCaseInterface;
use Illuminate\Http\JsonResponse;

final class ProductController
{
    public function __construct(
        private readonly CreateProductUseCaseInterface $createProduct,
        private readonly GetProductUseCaseInterface $getProduct,
        private readonly SearchProductsUseCaseInterface $searchProducts
    ) {
    }

    public function create(CreateProductRequest $request): JsonResponse
    {
        $input = $request->validated();
        $product = $this->createProduct->execute(new CreateProductInput(
            $input['sku'],
            $input['name'],
            $input['description'] ?? '',
            (int) $input['price_minor'],
            $input['currency'],
            (bool) ($input['active'] ?? true)
        ));

        return response()->json(['data' => $product], 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(['data' => $this->getProduct->execute($id)]);
    }

    public function search(SearchProductsRequest $request): JsonResponse
    {
        $input = $request->validated();

        return response()->json([
            'data' => $this->searchProducts->execute($input['q'] ?? '', (int) ($input['limit'] ?? 20)),
        ]);
    }
}
