<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Internal JSON API: no proxies, no CORS, no maintenance-mode file check, no
        // defer() callbacks and no implicit model bindings. Input normalisation
        // (TrimStrings, ConvertEmptyStringsToNull) and size/path checks stay.
        $middleware->remove([
            \Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks::class,
            \Illuminate\Http\Middleware\TrustProxies::class,
            \Illuminate\Http\Middleware\HandleCors::class,
            \Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance::class,
        ]);
        $middleware->removeFromGroup('api', \Illuminate\Routing\Middleware\SubstituteBindings::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(fn (\App\Domain\Catalog\Exception\ProductNotFoundException $e) => response()->json(['error' => $e->getMessage()], 404));
        $exceptions->render(fn (\InvalidArgumentException $e) => response()->json(['error' => $e->getMessage()], 422));
        $exceptions->render(fn (\Illuminate\Validation\ValidationException $e) => response()->json([
            'error' => 'Validation failed.', 'details' => $e->errors(),
        ], 422));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
