<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureAdminWebAccess;
use App\Http\Middleware\RequireRole;
use App\Http\Middleware\ScopePortalSession;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $scope = \App\Http\Middleware\ScopeExhibition::class;
        $middleware->web(prepend: [ScopePortalSession::class], append: [$scope]);
        $middleware->api(prepend: [$scope]);
        $middleware->appendToPriorityList(\Illuminate\Session\Middleware\StartSession::class, $scope);
        $middleware->redirectGuestsTo(fn (Request $request): string => route(
            $request->routeIs('portal.account', 'portal.logout') ? 'portal.login' : 'admin.login',
        ));
        $middleware->alias([
            'role' => RequireRole::class,
            'account.active' => EnsureActiveAccount::class,
            'admin.web' => EnsureAdminWebAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['recovery_code']);
        $isApi = static fn (Request $request): bool => $request->is('api/v1/*');

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($exception->getStatusCode() !== 419 || ! $request->routeIs('portal.login.store', 'portal.logout', 'portal.notifications.read', 'portal.notifications.read-all', 'portal.lost-found.lost.store', 'portal.lost-found.found.store', 'portal.reports.store', 'portal.reservations.store', 'portal.reservations.cancel')) {
                return null;
            }

            return response()->view('portal.auth.unavailable', [
                'title' => 'Sesi formulir sudah berakhir',
                'message' => 'Buka kembali halaman portal dan coba lagi.',
            ], 419)->header('Cache-Control', 'private, no-store');
        });

        $exceptions->render(function (ValidationException $exception, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'code' => 'VALIDATION_FAILED',
                'message' => 'Data permintaan tidak valid.',
                'errors' => $exception->errors(),
            ], 422);
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'code' => 'UNAUTHENTICATED',
                'message' => 'Autentikasi diperlukan.',
                'errors' => (object) [],
            ], 401);
        });

        $exceptions->render(function (TooManyRequestsHttpException $exception, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'code' => 'RATE_LIMITED',
                'message' => 'Terlalu banyak percobaan. Coba kembali nanti.',
                'errors' => (object) [],
            ], 429, ['Retry-After' => (string) ($exception->getHeaders()['Retry-After'] ?? 60)]);
        });
    })->create();
