<?php

declare(strict_types=1);

use App\Adapter\Out\Persistence\PostgreSQL\PostgreSQLProductRepository;
use App\Adapter\Out\Search\OpenSearch\Native\NativeOpenSearchProductSearch;
use App\Adapter\Out\Search\OpenSearch\Native\NativeOpenSearchProductSearchFactory;
use App\Adapter\Out\Search\OpenSearch\OpenSearchProductSearch;
use App\Application\Catalog\UseCase\CreateProductUseCase;
use App\Application\Catalog\UseCase\GetProductUseCase;
use App\Application\Catalog\UseCase\SearchProductsUseCase;
use App\Application\Ports\In\CreateProductUseCaseInterface;
use App\Application\Ports\In\GetProductUseCaseInterface;
use App\Application\Ports\In\SearchProductsUseCaseInterface;
use App\Application\Ports\Out\ProductRepositoryInterface;
use App\Application\Ports\Out\ProductSearchInterface;

return [
    CreateProductUseCaseInterface::class => CreateProductUseCase::class,
    GetProductUseCaseInterface::class => GetProductUseCase::class,
    SearchProductsUseCaseInterface::class => SearchProductsUseCase::class,
    ProductRepositoryInterface::class => PostgreSQLProductRepository::class,
    ProductSearchInterface::class => OpenSearchProductSearch::class,
    NativeOpenSearchProductSearch::class => NativeOpenSearchProductSearchFactory::class,
];
