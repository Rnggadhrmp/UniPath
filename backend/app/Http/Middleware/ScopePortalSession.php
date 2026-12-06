<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\SessionManager;
use Symfony\Component\HttpFoundation\Response;

final class ScopePortalSession
{
    public function __construct(private SessionManager $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $cookie = config('session.cookie');
        $path = config('session.path');
        $basePath = rtrim($path === '/' ? $request->getBasePath() : $path, '/');
        $admin = $request->routeIs('admin.*');
        $name = $cookie.($admin ? '_admin' : '_student');

        // StartSession and CSRF must use the same scope for the entire web request.
        $store = $this->sessions->driver();
        $previousName = $store->getName();
        $store->setName($name);
        config(['session.cookie' => $name, 'session.path' => $admin ? $basePath.'/admin' : ($basePath ?: '/')]);

        try {
            $response = $next($request);
            if ($admin) {
                $response->headers->set('Cache-Control', 'private, no-store');
            }

            return $response;
        } finally {
            $store->setName($previousName);
            config(['session.cookie' => $cookie, 'session.path' => $path]);
        }
    }
}
