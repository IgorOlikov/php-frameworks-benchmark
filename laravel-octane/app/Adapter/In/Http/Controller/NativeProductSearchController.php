<?php

declare(strict_types=1);

namespace App\Adapter\In\Http\Controller;

use App\Adapter\In\Http\Request\SearchProductsQuery;
use App\Application\Ports\In\SearchProductsUseCaseInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/v1/native/products: same query, validation and response as GET /api/v1/products,
 * but the use case searches through the native HTTP client (AppServiceProvider::NATIVE_SEARCH).
 */
final class NativeProductSearchController
{
    public function __construct(private readonly SearchProductsUseCaseInterface $searchProducts)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $query = SearchProductsQuery::fromRequest($request);

        return response()->json([
            'data' => $this->searchProducts->execute($query->q, $query->limit),
        ]);
    }
}
