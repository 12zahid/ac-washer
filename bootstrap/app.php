<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Never redirect API requests to a login page
        $middleware->redirectGuestsTo(fn () => response()->json(['message' => 'Unauthenticated.'], 401));

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'provider.verified' => \App\Http\Middleware\ProviderVerifiedMiddleware::class,
            'customer.active' => \App\Http\Middleware\CustomerActiveMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Return JSON 401 instead of redirecting to a login route
        $exceptions->shouldRenderJsonWhen(fn () => true);

        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, $request) {
            return response()->json(['message' => 'Unauthenticated. Please provide a valid Bearer token.'], 401);
        });
    })->create();
