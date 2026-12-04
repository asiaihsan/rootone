<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // This API has no login page, so never redirect guests: they get a 401 instead.
        $middleware->redirectGuestsTo(fn () => null);

        // Use the rate limits from AppServiceProvider on every API route.
        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Errors on API URLs are always JSON, never an HTML page.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Give every error the same shape: { "message": "...", "errors": {...} }
        $exceptions->respond(function (Response $response, Throwable $e) {
            if (! $response instanceof JsonResponse) {
                return $response;
            }

            $data = $response->getData(true);

            // Laravel's default text here would reveal our class names.
            $message = $e->getPrevious() instanceof ModelNotFoundException
                ? 'Resource not found.'
                : $data['message'];

            return $response->setData([
                'message' => $message,
                'errors' => (object) ($data['errors'] ?? []),
            ]);
        });
    })->create();
