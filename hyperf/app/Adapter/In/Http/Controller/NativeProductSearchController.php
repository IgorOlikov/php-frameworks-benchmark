<?php

declare(strict_types=1);

namespace App\Adapter\In\Http\Controller;

use App\Adapter\In\Http\Request\SearchProductsQuery;
use App\Adapter\Out\Search\OpenSearch\Native\NativeOpenSearchProductSearch;
use App\Application\Catalog\UseCase\SearchProductsUseCase;
use App\Application\Ports\In\SearchProductsUseCaseInterface;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Hyperf\HttpServer\Contract\ResponseInterface as HttpResponse;
use Psr\Http\Message\ResponseInterface;

/**
 * GET /api/v1/native/products: same query, validation and response as GET /api/v1/products,
 * but the search use case runs over the native HTTP client instead of the OpenSearch SDK.
 */
#[Controller(prefix: '/api/v1/native/products')]
final class NativeProductSearchController
{
    private readonly SearchProductsUseCaseInterface $searchProducts;

    public function __construct(private readonly HttpResponse $response, NativeOpenSearchProductSearch $search)
    {
        // Hyperf DI has no contextual bindings: the controller is a singleton, so this runs once per worker.
        $this->searchProducts = new SearchProductsUseCase($search);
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
