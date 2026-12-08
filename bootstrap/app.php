<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Rate limit public API routes (limiter is defined in AppServiceProvider).
        $middleware->throttleApi();

        // First in the API group: Origin check, gateway key and the visitor's real address (see GatewayGuard)
        $middleware->api(prepend: [\App\Http\Middleware\GatewayGuard::class]);
        $middleware->alias(['turnstile' => \App\Http\Middleware\VerifyTurnstile::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The API has no URL prefix, so anything outside the admin panel is treated as an API request.
        $isApi = fn(Request $request): bool      => ! $request->is('admin', 'admin/*', 'login', 'logout', 'up');

        // Always return JSON for API requests.
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request, Throwable $e) => $isApi($request) || $request->expectsJson()
        );

        $json = fn(string $message, int $status) =>
        response()->json(['success' => false, 'message' => $message], $status);

        $exceptions->render(function (ModelNotFoundException | NotFoundHttpException $e, Request $request) use ($json, $isApi) {
            if ($isApi($request)) {
                return $json('Resource not found.', 404);
            }
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($json, $isApi) {
            if ($isApi($request)) {
                return $json('Too many requests. Please slow down.', 429);
            }
        });
    })->create();
