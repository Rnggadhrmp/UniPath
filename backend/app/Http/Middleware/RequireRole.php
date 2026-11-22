<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    /** @param list<string> $roles */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user() || ! in_array($request->user()->role, $roles, true)) {
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN',
                'message' => 'Akses tidak diizinkan.',
                'errors' => (object) [],
            ], 403);
        }

        return $next($request);
    }
}
