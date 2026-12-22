<?php

namespace App\Http\Middleware;

use App\Services\ExhibitionDemo as Demo;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class ScopeExhibition
{
    public function handle(Request $request, Closure $next): Response
    {
        $api = $request->is('api/*');
        $generation = Demo::generation();
        $token = $api ? $request->bearerToken() : null;
        $session = ! $api && $request->hasSession() ? $request->session() : null;
        $stored = $session?->get(Demo::SESSION);
        $enter = $request->routeIs('portal.login.demo', 'api.login.demo');
        if ($enter) {
            // Never let request fields change the identity bucket for the login throttles.
            $request->merge(['login_id' => Demo::STUDENT]);
        }

        if ($stored !== null && (! $generation || $generation !== $stored)) {
            $session->invalidate();
            $session->regenerateToken();

            return redirect()->route($request->routeIs('admin.*') ? 'admin.login' : 'portal.login');
        }
        if ($token && str_starts_with($token, 'demo.')) {
            if (! $generation || ! str_starts_with($token, "demo.$generation.")) {
                throw new AuthenticationException;
            }
            $request->headers->set('Authorization', 'Bearer '.substr($token, strlen("demo.$generation.")));
            $enter = true;
        }
        if ($api && ! $token && $request->isMethod('GET') && $request->query('demo') === 'public' && $request->is('api/v1/events', 'api/v1/events/*', 'api/v1/lost-found/items', 'api/v1/lost-found/items/*')) {
            $enter = true;
        }

        if (! $stored && ! $token && $request->isMethod('post') && $request->routeIs('portal.login.store', 'admin.login.store', 'api.login.store')) {
            $id = $request->input('login_id');
            $enter = is_string($id) && in_array(strtoupper(trim($id)), [Demo::STUDENT, Demo::ADMIN], true);
        }
        if (! $stored && ! $enter) {
            return $next($request);
        }

        abort_unless($generation, 404);
        if ($session && ! $stored) {
            $guard = $request->routeIs('admin.*') ? 'admin' : 'student';
            if ($session->has(Auth::guard($guard)->getName())) {
                return redirect()->route($guard === 'admin' ? 'admin.dashboard' : 'portal.account');
            }
        }

        return Demo::within($generation, function () use ($request, $next, $session, $generation, $stored) {
            $response = $next($request);
            if ($session && ! $stored && Auth::guard($request->routeIs('admin.*') ? 'admin' : 'student')->check()) {
                $session->put(Demo::SESSION, $generation);
            }
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        });
    }
}
