<?php

use App\Adapter\In\Http\Controller\NativeProductSearchController;
use App\Adapter\In\Http\Controller\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('v1/products', [ProductController::class, 'search']);
Route::get('v1/native/products', NativeProductSearchController::class);
Route::post('v1/products', [ProductController::class, 'create']);
Route::get('v1/products/{id}', [ProductController::class, 'show']);
