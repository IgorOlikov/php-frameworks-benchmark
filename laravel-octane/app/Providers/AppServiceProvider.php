<?php

namespace App\Providers;

use App\Adapter\Out\Persistence\PostgreSQL\PostgreSQLProductRepository;
use App\Adapter\Out\Search\OpenSearch\OpenSearchProductSearch;
use App\Application\Catalog\UseCase\CreateProductUseCase;
use App\Application\Catalog\UseCase\GetProductUseCase;
use App\Application\Catalog\UseCase\SearchProductsUseCase;
use App\Application\Ports\In\CreateProductUseCaseInterface;
use App\Application\Ports\In\GetProductUseCaseInterface;
use App\Application\Ports\In\SearchProductsUseCaseInterface;
use App\Application\Ports\Out\ProductRepositoryInterface;
use App\Application\Ports\Out\ProductSearchInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Stateless services live for the whole worker lifetime. As plain $bindings the
     * container rebuilt them via Reflection on every request, because Octane flushes
     * the cached controller instance before each request.
     */
    public $singletons = [
        CreateProductUseCaseInterface::class => CreateProductUseCase::class,
        GetProductUseCaseInterface::class => GetProductUseCase::class,
        SearchProductsUseCaseInterface::class => SearchProductsUseCase::class,
        ProductRepositoryInterface::class => PostgreSQLProductRepository::class,
    ];

    public function register(): void
    {
        $this->app->singleton(ProductSearchInterface::class, OpenSearchProductSearch::class);
    }

    public function boot(): void
    {
        // Resolve in the base application so the Octane request sandbox shares the adapter.
        $this->app->make(ProductSearchInterface::class);
    }
}
