<?php

namespace App\Providers;

use App\Adapter\Out\Persistence\PostgreSQL\PostgreSQLProductRepository;
use App\Adapter\In\Http\Controller\NativeProductSearchController;
use App\Adapter\Out\Search\OpenSearch\Native\NativeHttpClient;
use App\Adapter\Out\Search\OpenSearch\Native\NativeOpenSearchProductSearch;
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
    /** Search use case wired to the native OpenSearch adapter (warmed in config/octane.php). */
    public const NATIVE_SEARCH = 'catalog.search.native';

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

        // GET /api/v1/native/products: the same use case over the native HTTP client instead of the SDK.
        $this->app->singleton(NativeOpenSearchProductSearch::class, static function ($app): NativeOpenSearchProductSearch {
            $settings = $app['config']->get('opensearch');

            return new NativeOpenSearchProductSearch(
                new NativeHttpClient($settings['host'], (float) $settings['connect_timeout'], (float) $settings['timeout']),
                $settings['index'],
                (bool) $settings['refresh'],
            );
        });
        $this->app->singleton(self::NATIVE_SEARCH, static fn ($app): SearchProductsUseCaseInterface => new SearchProductsUseCase(
            $app->make(NativeOpenSearchProductSearch::class),
        ));
        $this->app->when(NativeProductSearchController::class)
            ->needs(SearchProductsUseCaseInterface::class)
            ->give(static fn ($app) => $app->make(self::NATIVE_SEARCH));
    }

    public function boot(): void
    {
        // Resolve in the base application so the Octane request sandbox shares the adapter.
        $this->app->make(ProductSearchInterface::class);
    }
}
