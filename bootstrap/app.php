<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'feature' => \App\Http\Middleware\EnsureUserHasFeature::class,
            'restaurant.user' => \App\Http\Middleware\EnsureUserHasRestaurant::class,
            'restaurant.role' => \App\Http\Middleware\EnsureUserHasRestaurantRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Return a clean JSON error for AJAX/Livewire requests that hit a 5xx server error,
        // so the frontend error overlay can display a generic message instead of an HTML dump.
        // Framework-owned exceptions (validation, auth, 4xx HTTP) are excluded so they keep
        // their standard Laravel responses (422, 401, 403, 404, etc.).
        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            // Let Laravel handle these with their proper status codes
            if ($e instanceof \Illuminate\Validation\ValidationException
                || $e instanceof \Illuminate\Auth\AuthenticationException
                || $e instanceof \Illuminate\Auth\Access\AuthorizationException
                || $e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException
                || $e instanceof \Symfony\Component\HttpKernel\Exception\HttpException
                || $e instanceof \Illuminate\Http\Exceptions\HttpResponseException
            ) {
                return null;
            }

            $statusCode = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;

            if ($statusCode < 500) {
                return null;
            }

            return response()->json([
                'message' => 'Algo salió mal, por favor intenta nuevamente más tarde.',
            ], $statusCode);
        });
    })->create();
