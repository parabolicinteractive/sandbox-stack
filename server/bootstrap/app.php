<?php

use App\Domain\Orders\Exceptions\InsufficientStock;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // Everything in routes/api.php is automatically prefixed with /api
        // and wrapped in the 'api' middleware group (stateless, throttled).
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('server/*') || $request->expectsJson(),
        );

        // Domain exception -> HTTP status, mapped in ONE place. The domain
        // throws InsufficientStock without knowing HTTP exists; controllers
        // stay thin because they never catch it. 422 because the request
        // was well-formed but unprocessable against current stock — the
        // same class of failure as validation, so clients handle one shape.
        $exceptions->render(fn (InsufficientStock $e, Request $request) => response()->json([
            'message' => $e->getMessage(),
            'shortages' => $e->shortages(),
        ], 422));
    })->create();
