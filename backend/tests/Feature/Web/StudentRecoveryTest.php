<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $admin;

    private const ADMIN = '/admin/pemulihan-mahasiswa';

    private const PUBLIC_URL = '/lupa-kata-sandi';

    private const TABLE = 'student_recovery_codes';

    private const NEW_PASSWORD = 'synthetic-new-pass';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        foreach (['admin', 'student'] as $role) {
            $this->$role = User::create(['login_id' => 'local-'.$role, 'name' => 'Uji '.$role, 'password' => 'old-test-password', 'is_active' => true, 'role' => $role]);
        }
    }

    private function form(): array
    {
        $this->actingAs($this->admin, 'admin')->get(self::ADMIN)->assertOk();

        return ['student_id' => $this->student->id, 'verified' => 1, 'nonce' => session('recovery_form'), 'action' => 'issue'];
    }

    private function issue(): string
    {
        $data = $this->form();
        $r = $this->post(self::ADMIN, $data)->assertOk()->assertHeaderContains('Cache-Control', 'no-store');

        return $r->viewData('code');
    }

    private function payload(string $code): array
    {
        return ['login_id' => $this->student->login_id, 'recovery_code' => $code, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD];
    }

    public function test_confirm_issue_revoke_and_no_replay(): void
    {
        $data = $this->form();
        $this->post(self::ADMIN, array_diff_key($data, ['verified' => 1]))->assertSessionHasErrors('verified');
        $this->assertDatabaseCount(self::TABLE, 0);
        $code = $this->post(self::ADMIN, $data)->assertOk()->viewData('code');
        $this->assertFalse(str_contains(serialize(session()->all()), $code));
        $this->assertFalse(str_contains(serialize(DB::table(self::TABLE)->first()), $code));
        $this->post(self::ADMIN, $data)->assertSessionHasErrors('nonce');
        $this->assertDatabaseCount(self::TABLE, 1);
        $this->get(self::ADMIN)->assertDontSee($code);
        $this->post(self::ADMIN, ['action' => 'revoke'] + $this->form())->assertRedirect(self::ADMIN);
        $this->assertDatabaseHas(self::TABLE, ['issued_by' => $this->admin->id, 'revoked_by' => $this->admin->id, 'digest' => null]);
        $this->post(self::PUBLIC_URL, $this->payload($code))->assertSessionHasErrors('recovery');
    }

    public function test_reset_revokes_sessions_tokens_and_preserves_others(): void
    {
        $old = $this->student->createToken('mobile')->plainTextToken;
        $adminHash = $this->admin->password;
        $other = User::create(['login_id' => 'other', 'role' => 'student', 'is_active' => true, 'name' => 'Other', 'password' => 'other-test-password']);
        $other->createToken('mobile');
        $code = $this->issue();
        $this->get(self::PUBLIC_URL)->assertOk()->assertSee('Kode pemulihan');
        $this->post(self::PUBLIC_URL, $this->payload($code))->assertRedirect('/masuk')->assertSessionHas('recovered');
        $this->assertAuthenticatedAs($this->admin, 'admin');
        $this->assertSame($adminHash, $this->admin->fresh()->password);
        $this->assertSame(1, $other->tokens()->count());
        $this->assertSame(1, (int) $this->student->fresh()->student_session_version);
        $this->assertDatabaseHas(self::TABLE, ['digest' => null, 'revoked_at' => null]);
        $this->post(self::PUBLIC_URL, $this->payload($code))->assertSessionHasErrors('recovery');
        $this->actingAs($this->student->fresh(), 'student')->withSession(['portal.student_session' => true, 'portal.student_version' => 0])->get('/akun')->assertForbidden();
        Auth::forgetGuards();
        $this->withToken($old)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $login = ['login_id' => $this->student->login_id];
        $this->postJson('/api/v1/auth/login', $login + ['password' => 'old-test-password'])->assertUnauthorized();
        $token = $this->postJson('/api/v1/auth/login', $login + ['password' => self::NEW_PASSWORD])->assertOk()->json('data.access_token');
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
        $this->post('/masuk', $login + ['password' => 'old-test-password'])->assertSessionHasErrors('credentials');
        $this->post('/masuk', $login + ['password' => self::NEW_PASSWORD])->assertRedirect('/akun');
    }

    public function test_unknown_wrong_superseded_and_expired_are_indistinguishable(): void
    {
        $old = $this->issue();
        $new = $this->issue();
        foreach ([$this->payload('incorrect'), ['login_id' => 'unknown'] + $this->payload($new), $this->payload($old)] as $payload) {
            $this->post(self::PUBLIC_URL, $payload)->assertRedirect(self::PUBLIC_URL)->assertSessionHasErrors('recovery');
            $message ??= session('errors')->first('recovery');
            $this->assertSame($message, session('errors')->first('recovery'));
            $this->assertNull(session('_old_input'));
        }
        $this->travel(10)->minutes();
        $this->post(self::PUBLIC_URL, $this->payload($new))->assertSessionHasErrors(['recovery' => $message]);
    }

    public function test_forbidden_and_inactive(): void
    {
        $this->post(self::ADMIN)->assertRedirect(route('admin.login'));
        $this->actingAs($this->student, 'admin')->post(self::ADMIN)->assertForbidden();
        $code = $this->issue();
        $this->student->update(['is_active' => false]);
        $this->post(self::PUBLIC_URL, $this->payload($code))->assertSessionHasErrors('recovery');
        $this->post(self::ADMIN, $this->form())->assertNotFound();
        $this->post(self::ADMIN, ['student_id' => $this->admin->id] + $this->form())->assertNotFound();
    }

    public function test_identity_limit(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.$i])->post(self::PUBLIC_URL, $this->payload('bad'))->assertStatus($i === 6 ? 429 : 302);
        }
    }

    public function test_ip_limit(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->post(self::PUBLIC_URL, ['login_id' => 'x'.$i] + $this->payload('bad'))->assertStatus($i === 13 ? 429 : 302);
        }
    }

    public function test_password_reuse_does_not_consume_code(): void
    {
        $code = $this->issue();
        $data = $this->payload($code);
        $this->from(self::PUBLIC_URL)->post(self::PUBLIC_URL, ['password' => 'old-test-password', 'password_confirmation' => 'old-test-password'] + $data)->assertSessionHasErrors('password');
        $this->assertFalse(str_contains(serialize(session()->all()), $code));
        $this->post(self::PUBLIC_URL, $data)->assertRedirect('/masuk');
    }

    public function test_csrf(): void
    {
        $this->app->bind(PreventRequestForgery::class, static fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $this->post(self::PUBLIC_URL)->assertStatus(419);
        $this->actingAs($this->admin, 'admin')->post(self::ADMIN)->assertStatus(419);
    }

    public function test_rollback(): void
    {
        $m = require database_path('migrations/2026_12_14_000002_create_student_recovery_codes_table.php');
        $m->down();
        $this->assertFalse(Schema::hasTable(self::TABLE));
        $this->get(self::PUBLIC_URL)->assertOk()->assertDontSee('name="recovery_code"', false);
        $m->up();
        $this->assertTrue(Schema::hasTable(self::TABLE));
    }
}
