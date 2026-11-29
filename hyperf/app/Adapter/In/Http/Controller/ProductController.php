<?php

declare(strict_types=1);

namespace App\Adapter\In\Http\Controller;

use App\Adapter\In\Http\Request\CreateProductRequest;
use App\Adapter\In\Http\Request\SearchProductsQuery;
use App\Application\Catalog\DTO\CreateProductInput;
use App\Application\Ports\In\CreateProductUseCaseInterface;
use App\Application\Ports\In\GetProductUseCaseInterface;
use App\Application\Ports\In\SearchProductsUseCaseInterface;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Hyperf\HttpServer\Contract\ResponseInterface as HttpResponse;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/v1/products')]
final class ProductController
{
    public function __construct(
        private readonly HttpResponse $response,
        private readonly CreateProductUseCaseInterface $createProduct,
        private readonly GetProductUseCaseInterface $getProduct,
        private readonly SearchProductsUseCaseInterface $searchProducts
    ) {
    }

    #[PostMapping(path: '')]
    public function create(CreateProductRequest $request): ResponseInterface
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

        return $this->response->json(['data' => $product])->withStatus(201);
    }

    #[GetMapping(path: '{id}')]
    public function show(string $id): ResponseInterface
    {
        return $this->response->json(['data' => $this->getProduct->execute($id)]);
    }

    #[GetMapping(path: '')]
    public function search(RequestInterface $request): ResponseInterface
    {
        $query = SearchProductsQuery::fromRequest($request);

        return $this->response->json([
            'data' => $this->searchProducts->execute($query->q, $query->limit),
        ]);
    }
}
