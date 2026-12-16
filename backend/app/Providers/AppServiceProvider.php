<?php

namespace App\Providers;

use App\Http\Controllers\StudentSessionController;
use App\Http\Middleware\EnsureStudentPortalSession;
use App\Models\User;
use App\Services\AnthropicCampusIntentParser;
use App\Services\CampusIntentParser;
use App\Services\GeminiCampusIntentParser;
use App\Services\InAppNotifications;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CampusIntentParser::class, fn ($app) => $app->make(
            config('campus_assistant.provider') === 'gemini' ? GeminiCampusIntentParser::class : AnthropicCampusIntentParser::class
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('campus-intent', static function (Request $request): Limit {
            $identity = $request->routeIs('api.v1.assistant.*')
                ? $request->user()->role.':'.$request->user()->getAuthIdentifier()
                : (EnsureStudentPortalSession::marked($request) && EnsureStudentPortalSession::activeStudent($request)
                    ? 'student:'.$request->user('student')->getAuthIdentifier()
                    : 'guest:'.$request->ip());

            // Local interpretation and external confirmation each retain a five-request limit.
            $key = match (true) {
                $request->routeIs('portal.assistant.ask', 'api.v1.assistant.ask') => 'local:'.$identity,
                $request->routeIs('api.v1.assistant.reset') => 'reset:'.$identity,
                default => $identity,
            };

            return Limit::perMinute(5)->by(hash_hmac('sha256', $key, (string) config('app.key')));
        });

        View::composer(['portal.auth.account', 'layouts.portal'], static function (BladeView $view): void {
            $request = request();
            if (array_key_exists('notificationUnreadCount', $view->getData())
                || ! EnsureStudentPortalSession::marked($request)
                || ! EnsureStudentPortalSession::activeStudent($request)) {
                return;
            }

            try {
                $count = InAppNotifications::forRecipient($request->user('student')->id)->whereNull('read_at')->count();
                $view->with('notificationUnreadCount', $count);
            } catch (QueryException) {
                // Pass the unavailable state through to the layout without retrying the query.
                $view->with('notificationUnreadCount', null);
            }
        });

        // A role change must not turn a student login into an admin session.
        Gate::define('use-admin-web-session', static fn (User $user): bool => $user->role === 'admin'
            && $user->is_active && request()->session()->get(StudentSessionController::SESSION_KEY) !== true);

        RateLimiter::for('auth-login', function (Request $request): array {
            $loginId = $request->input('login_id');
            $identity = is_string($loginId) ? mb_strtolower(trim($loginId)) : '';
            $key = static fn (string $value): string => hash_hmac('sha256', $value, (string) config('app.key'));

            return [
                Limit::perMinute(max(1, (int) config('unipath.auth_login_ip_attempts_per_minute', 20)))
                    ->by('mobile-ip:'.$key((string) $request->ip())),
                Limit::perMinute(max(1, (int) config('unipath.auth_login_attempts_per_minute', 5)))
                    ->by('mobile-identity:'.$key($identity)),
            ];
        });

        RateLimiter::for('admin-login', function (Request $request): array {
            $loginId = $request->input('login_id');
            $identity = is_string($loginId) ? mb_strtolower(trim($loginId)) : '';
            $key = static fn (string $value): string => hash_hmac('sha256', $value, (string) config('app.key'));

            return [
                Limit::perMinute(5)->by('admin-ip:'.$key((string) $request->ip())),
                Limit::perMinute(5)->by('admin-identity:'.$key($identity)),
            ];
        });

        RateLimiter::for('student-recovery', static function (Request $request): array {
            $nim = $request->input('login_id');
            $identity = is_string($nim) ? mb_strtolower(trim($nim)) : '';
            $limited = static fn (Request $request, array $headers) => response()->view('portal.auth.unavailable', [
                'title' => 'Terlalu banyak percobaan pemulihan',
                'message' => 'Tunggu satu menit sebelum mencoba kembali.',
            ], 429, $headers)->header('Cache-Control', 'private, no-store');

            return [
                Limit::perMinute(12)->by('recovery-ip:'.$request->ip())->response($limited),
                Limit::perMinute(5)->by('recovery-nim:'.hash_hmac('sha256', $identity, config('app.key')))->response($limited),
            ];
        });

        RateLimiter::for('student-password', static fn (Request $request): Limit => Limit::perMinute(5)
            ->by('student-password:'.$request->user($request->is('api/*') ? 'sanctum' : 'student')->getAuthIdentifier())
            ->response(static fn (Request $request, array $headers) => $request->is('api/*')
                ? response()->json(['success' => false, 'code' => 'RATE_LIMITED', 'message' => 'Tunggu satu menit sebelum mencoba kembali.'], 429, $headers)->header('Cache-Control', 'private, no-store')
                : response()->view('portal.auth.unavailable', [
                'title' => 'Terlalu banyak percobaan',
                'message' => 'Tunggu satu menit sebelum mencoba kembali.',
            ], 429, $headers)));

        RateLimiter::for('student-web-login', function (Request $request): array {
            $loginId = $request->input('login_id');
            $identity = is_string($loginId) ? mb_strtolower(trim($loginId)) : '';
            $key = static fn (string $value): string => hash_hmac('sha256', $value, (string) config('app.key'));
            $limited = static fn (Request $request, array $headers) => response()->view('portal.auth.unavailable', [
                'title' => 'Terlalu banyak percobaan masuk',
                'message' => 'Tunggu sebentar sebelum mencoba masuk kembali.',
            ], 429, $headers)->header('Cache-Control', 'private, no-store');

            return [
                Limit::perMinute(10)->by('student-ip:'.$key((string) $request->ip()))->response($limited),
                Limit::perMinute(5)->by('student-identity:'.$key($identity))->response($limited),
            ];
        });

        RateLimiter::for('qr-resolution', function (Request $request): Limit {
            return Limit::perMinute(max(1, (int) config('unipath.qr_lookup_attempts_per_minute', 30)))
                ->by((string) $request->ip());
        });
    }
}
