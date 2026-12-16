<?php

namespace App\Http\Middleware;

use App\Http\Controllers\StudentSessionController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureStudentPortalSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (self::valid($request)) {
            $response = $next($request);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        }

        if (self::marked($request)) {
            self::revoke($request);
        } elseif (! $request->user('student')) {
            return ($request->expectsJson()
                ? response()->json(['message' => 'Autentikasi diperlukan.'], 401)
                : redirect()->guest(route('portal.login')))->header('Cache-Control', 'private, no-store');
        }

        return self::unavailable();
    }

    public static function valid(Request $request): bool
    {
        return self::marked($request) && self::activeStudent($request);
    }

    public static function marked(Request $request): bool
    {
        return $request->session()->get(StudentSessionController::SESSION_KEY) === true;
    }

    public static function activeStudent(Request $request): bool
    {
        $user = $request->user('student');

        return $user?->role === 'student' && $user->is_active && ! $user->trashed()
            && (int) $request->session()->get('portal.student_version', 0) === (int) $user->student_session_version;
    }

    public static function revoke(Request $request): void
    {
        Auth::guard('student')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public static function unavailable(): \Illuminate\Http\Response
    {
        return response()->view('portal.auth.unavailable', [
            'title' => 'Akun mahasiswa tidak dapat diakses',
            'message' => 'Halaman ini tersedia untuk mahasiswa dengan akun UniPath yang aktif.',
        ], 403)->header('Cache-Control', 'private, no-store');
    }
}
