<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // register custom middleware aliases
        $middleware->alias([
            'checkRole' => App\Http\Middleware\CheckRole::class,
            'isAdmin' => App\Http\Middleware\IsAdmin::class,
            'isSuperadmin' => App\Http\Middleware\IsSuperadmin::class,
        ]);

        // Register rate limiters
        RateLimiter::for('api', function (\Illuminate\Http\Request $request) {
            return Limit::perMinute(60)
                ->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('auth', function (\Illuminate\Http\Request $request) {
            return Limit::perMinute(5)
                ->by($request->ip());
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Global API exception handling
        $exceptions->renderable(function (Throwable $e, $request) {
            // only handle API requests
            if (!$request->is('api/*')) {
                return null;
            }

            $makeResponse = function (string $message, $error = null, int $status = 500) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'error' => $error,
                ], $status);
            };

            if ($e instanceof AuthenticationException) {
                return $makeResponse('Unauthenticated', $e->getMessage() ?: 'Unauthenticated', 401);
            }

            if ($e instanceof AuthorizationException) {
                return $makeResponse('Forbidden', $e->getMessage() ?: 'Forbidden', 403);
            }

            if ($e instanceof ModelNotFoundException) {
                return $makeResponse('Resource not found', $e->getMessage() ?: 'Resource not found', 404);
            }

            if ($e instanceof NotFoundHttpException) {
                return $makeResponse('Endpoint not found', $e->getMessage() ?: 'Endpoint not found', 404);
            }

            if ($e instanceof ValidationException) {
                return response()->json([
                    'success' => false,
                    'message' => 'The given data was invalid.',
                    'errors' => $e->errors(),
                ], 422);
            }

            if ($e instanceof HttpException) {
                $status = $e->getStatusCode();
                return $makeResponse($e->getMessage() ?: 'Http error', $e->getMessage(), $status);
            }

            return $makeResponse('Internal server error', config('app.debug') ? (string) $e : 'Internal server error', 500);
        });
    })->create();
