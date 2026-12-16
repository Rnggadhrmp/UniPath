<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_active_admin_can_login_and_session_is_regenerated(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'login_id' => 'ADMIN-WEB-1',
            'password' => 'correct-password',
            'is_active' => true,
        ]);
        $this->get(route('admin.login'));
        $oldSessionId = session()->getId();

        $response = $this->withSession(['url.intended' => 'https://attacker.example/'])
            ->post(route('admin.login.store'), [
                'login_id' => $admin->login_id,
                'password' => 'correct-password',
            ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Ringkasan kampus')->assertSee('Data navigasi aktif');
    }

    public function test_invalid_credentials_use_a_generic_message(): void
    {
        User::factory()->create(['role' => 'admin', 'login_id' => 'ADMIN-WEB-2']);

        $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'login_id' => 'ADMIN-WEB-2',
            'password' => 'wrong-password',
        ])->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['login_id' => 'Login ID atau kata sandi tidak sesuai.']);
    }

    public function test_student_and_lecturer_cannot_login_to_admin_web(): void
    {
        foreach (['student', 'lecturer'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'login_id' => strtoupper($role).'-WEB',
                'password' => 'correct-password',
            ]);

            $this->from(route('admin.login'))->post(route('admin.login.store'), [
                'login_id' => $user->login_id,
                'password' => 'correct-password',
            ])->assertRedirect(route('admin.login'))
                ->assertSessionHasErrors(['login_id' => 'Login ID atau kata sandi tidak sesuai.']);
        }
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin', 'login_id' => 'ADMIN-INACTIVE',
            'password' => 'correct-password', 'is_active' => false,
        ]);

        $this->post(route('admin.login.store'), [
            'login_id' => $admin->login_id,
            'password' => 'correct-password',
        ])->assertSessionHasErrors(['login_id' => 'Login ID atau kata sandi tidak sesuai.']);

        $this->assertGuest('admin');
    }

    public function test_guest_is_redirected_and_authenticated_non_admin_gets_html_forbidden(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student, 'admin')->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertHeader('content-type', 'text/html; charset=UTF-8')
            ->assertSee('Halaman ini khusus admin');
    }

    public function test_admin_can_logout_and_session_is_invalidated(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'admin')->withSession(['admin-marker' => 'present']);
        $oldToken = session()->token();

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
        $this->assertNotSame('present', session('admin-marker'));
        $this->assertNotSame($oldToken, session()->token());
    }

    public function test_admin_login_route_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('admin.login.store'), [
                'login_id' => 'UNKNOWN-ADMIN',
                'password' => 'wrong-password',
            ]);
        }

        $this->post(route('admin.login.store'), [
            'login_id' => 'UNKNOWN-ADMIN',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_admin_post_routes_are_in_web_csrf_middleware_group(): void
    {
        $login = Route::getRoutes()->getByName('admin.login.store');
        $logout = Route::getRoutes()->getByName('admin.logout');
        foreach ([$login, $logout] as $route) {
            $this->assertContains('POST', $route->methods());
            $this->assertContains(PreventRequestForgery::class, app('router')->gatherRouteMiddleware($route));
        }
        $this->assertContains('throttle:admin-login', $login->middleware());
        $this->assertContains('auth:admin', $logout->middleware());
        $this->assertStringContainsString('_token', $this->get(route('admin.login'))->getContent());
    }

    public function test_post_without_csrf_token_is_rejected_by_web_middleware(): void
    {
        $this->app->instance('env', 'local');

        $this->post(route('admin.login.store'), [
            'login_id' => 'ADMIN-WEB',
            'password' => 'not-a-real-credential',
        ])->assertStatus(419);
    }

    public function test_logged_in_admin_is_redirected_from_login_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin, 'admin')->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }
}
