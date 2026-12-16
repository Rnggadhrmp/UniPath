<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private string $password;

    protected function setUp(): void
    {
        parent::setUp();
        $this->password = bin2hex(random_bytes(16));
    }

    public function test_student_can_login_and_receive_safe_profile_and_bearer_token(): void
    {
        $user = $this->createStudent();

        $response = $this->postJson('/api/v1/auth/login', [
            'login_id' => $user->login_id,
            'password' => $this->password,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.role', 'student')
            ->assertJsonPath('data.user.program', 'Program Test')
            ->assertJsonPath('data.user.class', 'Kelas Test')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.password_hash')
            ->assertJsonMissingPath('data.user.remember_token');

        $this->assertSame(1, DB::table('personal_access_tokens')->count());
        $storedToken = DB::table('personal_access_tokens')->value('token');
        $plainToken = $response->json('data.access_token');
        $this->assertNotSame($plainToken, $storedToken);
        $this->assertSame(64, strlen($storedToken));
    }

    public function test_lecturer_can_login(): void
    {
        $user = $this->createLecturer();

        $this->postJson('/api/v1/auth/login', ['login_id' => $user->login_id, 'password' => $this->password])
            ->assertOk()
            ->assertJsonPath('data.user.role', 'lecturer')
            ->assertJsonPath('data.user.program', 'Program Test')
            ->assertJsonPath('data.user.class', null);
    }

    public function test_wrong_password_and_unknown_login_id_share_generic_failure(): void
    {
        $user = $this->createStudent();
        $wrongPassword = $this->postJson('/api/v1/auth/login', ['login_id' => $user->login_id, 'password' => 'wrong-'.$this->password]);
        $unknownLogin = $this->postJson('/api/v1/auth/login', ['login_id' => 'UNKNOWN-LOGIN', 'password' => $this->password]);

        $wrongPassword->assertUnauthorized()->assertJsonPath('code', 'INVALID_CREDENTIALS');
        $unknownLogin->assertUnauthorized()->assertJsonPath('code', 'INVALID_CREDENTIALS');
        $this->assertSame($wrongPassword->json('message'), $unknownLogin->json('message'));
        $this->assertSame(0, DB::table('personal_access_tokens')->count());
    }

    public function test_invalid_login_payload_uses_api_validation_envelope(): void
    {
        $this->postJson('/api/v1/auth/login', ['login_id' => '', 'password' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'VALIDATION_FAILED')
            ->assertJsonStructure(['errors' => ['login_id', 'password']]);
    }

    public function test_login_is_rate_limited(): void
    {
        config(['unipath.auth_login_attempts_per_minute' => 2]);
        $user = $this->createStudent();

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->postJson('/api/v1/auth/login', ['login_id' => $user->login_id, 'password' => 'bad-'.$this->password])
                ->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', ['login_id' => $user->login_id, 'password' => 'bad-'.$this->password])
            ->assertStatus(429)
            ->assertJsonPath('code', 'RATE_LIMITED');
    }

    public function test_identity_limit_spans_addresses_and_resets_after_the_window(): void
    {
        config(['unipath.auth_login_attempts_per_minute' => 2]);
        $this->freezeTime();
        $user = $this->createStudent();
        foreach (['192.0.2.10', '192.0.2.11'] as $ip) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->postJson('/api/v1/auth/login', ['login_id' => strtolower($user->login_id), 'password' => 'wrong'])
                ->assertUnauthorized();
        }
        $data = ['login_id' => $user->login_id, 'password' => $this->password];
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.12'])->postJson('/api/v1/auth/login', $data)
            ->assertTooManyRequests()->assertJsonPath('code', 'RATE_LIMITED')->assertHeader('Retry-After', '60');
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/login', $data)->assertOk();
    }

    public function test_ip_limit_spans_identities_and_ignores_forwarded_headers_from_untrusted_clients(): void
    {
        config(['unipath.auth_login_ip_attempts_per_minute' => 2]);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.20']);
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $response = $this->postJson('/api/v1/auth/login', ['login_id' => 'UNKNOWN-'.$attempt, 'password' => 'wrong'], [
                'X-Forwarded-For' => '198.51.100.'.$attempt,
            ]);
            $response->assertStatus($attempt === 3 ? 429 : 401);
        }
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_me_rejects_requests_without_a_token(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_valid_token_reads_me_and_logout_revokes_only_that_token(): void
    {
        $user = $this->createStudent();
        $login = $this->postJson('/api/v1/auth/login', ['login_id' => $user->login_id, 'password' => $this->password])->assertOk();
        $token = $login->json('data.access_token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', (string) $user->id)
            ->assertJsonPath('data.login_id', $user->login_id)
            ->assertJsonMissingPath('data.access_token')
            ->assertJsonMissingPath('data.password');

        $this->withToken($token)->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('data', null);

        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHENTICATED');
        $this->assertSame(0, DB::table('personal_access_tokens')->count());
    }

    public function test_admin_cannot_login_or_use_academic_mobile_endpoints(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'login_id' => 'ADMIN-TEST', 'password' => Hash::make($this->password)]);

        $this->postJson('/api/v1/auth/login', ['login_id' => $admin->login_id, 'password' => $this->password])
            ->assertForbidden()
            ->assertJsonPath('code', 'MOBILE_LOGIN_FORBIDDEN');
        $this->assertSame(0, DB::table('personal_access_tokens')->count());

        $adminToken = $admin->createToken('test')->plainTextToken;
        $this->withToken($adminToken)->getJson('/api/v1/auth/me')
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');
    }

    public function test_disabled_account_cannot_login(): void
    {
        $user = $this->createStudent(['is_active' => false]);

        $this->postJson('/api/v1/auth/login', ['login_id' => $user->login_id, 'password' => $this->password])
            ->assertUnauthorized()
            ->assertJsonPath('code', 'INVALID_CREDENTIALS');
    }

    public function test_existing_token_is_rejected_after_account_is_disabled(): void
    {
        $user = $this->createStudent();
        $token = $this->postJson('/api/v1/auth/login', ['login_id' => $user->login_id, 'password' => $this->password])
            ->assertOk()
            ->json('data.access_token');
        DB::table('users')->where('id', $user->id)->update(['is_active' => false]);
        Auth::forgetGuards();

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_mobile_token_expiry_is_configurable_and_legacy_token_remains_valid(): void
    {
        config(['unipath.mobile_token_ttl_minutes' => 2]);
        $this->freezeSecond();
        $user = $this->createStudent();
        $legacy = $user->createToken('mobile')->plainTextToken;
        $token = $this->postJson('/api/v1/auth/login', ['login_id' => $user->login_id, 'password' => $this->password])
            ->assertOk()->json('data.access_token');
        $this->assertEquals(now()->addMinutes(2), $user->tokens()->latest('id')->firstOrFail()->expires_at);
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
        $this->travel(121)->seconds();
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
        Auth::forgetGuards();
        $this->withToken($legacy)->getJson('/api/v1/auth/me')->assertOk();
        config(['unipath.mobile_legacy_token_ttl_minutes' => 2]);
        Auth::forgetGuards();
        $this->withToken($legacy)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_mobile_token_follows_current_role_and_rejects_deleted_accounts(): void
    {
        $user = $this->createStudent();
        $token = $user->createToken('mobile')->plainTextToken;
        $user->update(['role' => 'lecturer']);
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()
            ->assertJsonPath('data.role', 'lecturer')
            ->assertJsonPath('data.class', null);
        Auth::forgetGuards();
        $user->update(['role' => 'admin']);
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertForbidden();
        Auth::forgetGuards();
        $user->delete();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    private function createStudent(array $attributes = []): User
    {
        $programId = $this->programId();
        $classId = DB::table('classes')->insertGetId([
            'study_program_id' => $programId,
            'code' => 'TEST-CLASS',
            'name' => 'Kelas Test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::factory()->create(array_merge([
            'role' => 'student',
            'login_id' => 'TEST-STUDENT',
            'password' => Hash::make($this->password),
        ], $attributes));
        DB::table('student_profiles')->insert([
            'user_id' => $user->id,
            'study_program_id' => $programId,
            'class_id' => $classId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    private function createLecturer(): User
    {
        $programId = $this->programId();
        $user = User::factory()->create([
            'role' => 'lecturer',
            'login_id' => 'TEST-LECTURER',
            'password' => Hash::make($this->password),
        ]);
        DB::table('lecturer_profiles')->insert([
            'user_id' => $user->id,
            'study_program_id' => $programId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    private function programId(): int
    {
        return DB::table('study_programs')->insertGetId([
            'code' => 'TEST-PROGRAM',
            'name' => 'Program Test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
