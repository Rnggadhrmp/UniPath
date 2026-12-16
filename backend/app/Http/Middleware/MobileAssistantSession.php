<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

final class MobileAssistantSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();
        abort_unless($request->bearerToken() && $token instanceof PersonalAccessToken, 401);

        // Only a validated bearer token can address this cache entry. Web cookies never select it.
        $id = hash_hmac('sha1', $token->token, (string) config('app.key'));
        $key = 'mobile-assistant:'.$id;
        $lock = Cache::lock($key.':lock', 30);
        if (! $lock->get()) {
            return response()->json([
                'success' => false, 'code' => 'ASSISTANT_BUSY',
                'message' => 'Pertanyaan sebelumnya masih diproses. Coba lagi sebentar.',
            ], 429, ['Retry-After' => '2', 'Cache-Control' => 'private, no-store']);
        }

        try {
            $session = new Store('mobile-assistant', new ArraySessionHandler(10), $id);
            $saved = Cache::get($key);
            if (is_string($saved)) {
                $session->replace(Crypt::decrypt($saved));
            }
            $request->setLaravelSession($session);
            $request->attributes->set(self::class, true);

            $response = $next($request);
            if ($session->all() === []) {
                Cache::forget($key);
            } elseif (! Cache::put($key, Crypt::encrypt($session->all()), now()->addMinutes(10))) {
                return response()->json([
                    'success' => false, 'code' => 'ASSISTANT_UNAVAILABLE',
                    'message' => 'Percakapan belum dapat disimpan. Coba lagi nanti.',
                ], 503, ['Cache-Control' => 'private, no-store']);
            }

            return $response;
        } finally {
            $lock->release();
        }
    }
}
