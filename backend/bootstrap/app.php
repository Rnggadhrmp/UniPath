<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => App\Http\Middleware\RequireRole::class,
            'account.active' => App\Http\Middleware\EnsureActiveAccount::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = static fn (Request $request): bool => $request->is('api/v1/*');

        $exceptions->render(function (ValidationException $exception, Request $request) use ($isApi) {
            if (! $isApi($request)) return null;

            return response()->json([
                'success' => false,
                'code' => 'VALIDATION_FAILED',
                'message' => 'Data permintaan tidak valid.',
                'errors' => $exception->errors(),
            ], 422);
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) use ($isApi) {
            if (! $isApi($request)) return null;

            return response()->json([
                'success' => false,
                'code' => 'UNAUTHENTICATED',
                'message' => 'Autentikasi diperlukan.',
                'errors' => (object) [],
            ], 401);
        });

        $exceptions->render(function (TooManyRequestsHttpException $exception, Request $request) use ($isApi) {
            if (! $isApi($request)) return null;

            return response()->json([
                'success' => false,
                'code' => 'RATE_LIMITED',
                'message' => 'Terlalu banyak percobaan. Coba kembali nanti.',
                'errors' => (object) [],
            ], 429, ['Retry-After' => (string) ($exception->getHeaders()['Retry-After'] ?? 60)]);
        });
    })->create();
