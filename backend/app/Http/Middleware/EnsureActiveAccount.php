<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->is_active || $this->legacyTokenExpired($user->currentAccessToken())) {
            return response()->json([
                'success' => false,
                'code' => 'UNAUTHENTICATED',
                'message' => 'Autentikasi diperlukan.',
                'errors' => (object) [],
            ], 401);
        }

        return $next($request);
    }

    private function legacyTokenExpired(mixed $token): bool
    {
        $minutes = (int) config('unipath.mobile_legacy_token_ttl_minutes', 0);

        return $minutes > 0 && $token instanceof PersonalAccessToken
            && $token->name === 'mobile' && $token->expires_at === null
            && $token->created_at?->copy()->addMinutes($minutes)->isPast();
    }
}
