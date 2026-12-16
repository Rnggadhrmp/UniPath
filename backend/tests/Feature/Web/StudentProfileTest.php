<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private const BASE = '/akun/profil';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->user = User::create(['name' => 'Mira Sari', 'login_id' => '23000123', 'role' => 'student', 'is_active' => true, 'password' => 'uji-lokal-saja', 'email' => 'mira@example.invalid']);
    }

    private function login(): void
    {
        $this->post('/masuk', ['login_id' => $this->user->login_id, 'password' => 'uji-lokal-saja'])->assertRedirect(route('portal.account'));
    }

    public function test_student_only_and_sections(): void
    {
        $this->get(self::BASE)->assertRedirect(route('portal.login'));
        $this->login();
        foreach (['profil', 'foto', 'sandi', 'tampilan', 'kontak'] as $page) {
            $this->get(self::BASE.'?bagian='.$page)->assertOk()->assertSee('Mira Sari');
        }
        $this->user->update(['role' => 'lecturer']);
        Auth::forgetGuards();
        $this->get(self::BASE)->assertForbidden();
    }

    public function test_contact_is_owner_only_and_identity_is_immutable(): void
    {
        $this->login();
        $this->patch(self::BASE.'/kontak', ['phone' => 'X'])->assertSessionHasErrors('phone');
        $this->patch(self::BASE.'/kontak', ['user_id' => 99, 'role' => 'admin', 'login_id' => 'bad', 'name' => 'bad', 'email' => 'bad@example.invalid', 'phone' => '+62000000000'])->assertRedirect(route('portal.profile.show'));
        $this->assertDatabaseHas('users', ['id' => $this->user->id, 'role' => 'student', 'login_id' => '23000123', 'name' => 'Mira Sari', 'email' => 'mira@example.invalid', 'phone' => '+62000000000']);
    }

    public function test_csrf(): void
    {
        $this->login();
        $this->app->bind(PreventRequestForgery::class, static fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $this->patch(self::BASE.'/kontak', ['phone' => '0812345678'])->assertStatus(419);
    }

    public function test_photo_lifecycle(): void
    {
        $this->login();
        $url = self::BASE.'/foto';
        foreach ([UploadedFile::fake()->createWithContent('x.jpg', '<svg/>'), UploadedFile::fake()->image('x.png', 4100, 10), UploadedFile::fake()->image('x.jpg')->size(2050), UploadedFile::fake()->image('x.php')] as $bad) {
            $this->post($url, ['photo' => $bad])->assertSessionHasErrors('photo');
        }
        $this->post($url, ['photo' => UploadedFile::fake()->image('avatar.png')])->assertRedirect(route('portal.profile.show'));
        $path = $this->user->refresh()->avatar_path;
        Storage::disk('local')->assertExists($path);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        foreach (['/akun', self::BASE] as $page) {
            $this->get($page)->assertOk()->assertSee('data-student-photo');
        }
        $this->post($url, ['photo' => UploadedFile::fake()->image('new.jpg')])->assertRedirect(route('portal.profile.show'));
        Storage::disk('local')->assertMissing($path);
        $new = $this->user->refresh()->avatar_path;
        $this->delete($url)->assertSessionHasErrors('confirm');
        $this->delete($url, ['confirm' => 1])->assertRedirect(route('portal.profile.show'));
        Storage::disk('local')->assertMissing($new);
        $this->get($url)->assertNotFound();
    }

    public function test_foreign_file_not_served_or_deleted(): void
    {
        $this->login();
        $p = 'student-avatars/99/'.str_repeat('b', 48).'.jpg';
        Storage::disk('local')->put($p, 'private');
        Auth::guard('student')->user()->update(['avatar_path' => $p]);
        $this->get(self::BASE.'/foto')->assertNotFound();
        $this->delete(self::BASE.'/foto', ['confirm' => 1])->assertRedirect(route('portal.profile.show'));
        Storage::disk('local')->assertExists($p);
    }

    public function test_password_limit_and_admin_isolation(): void
    {
        $admin = User::create(['name' => 'Admin lokal', 'login_id' => 'admin-local', 'role' => 'admin', 'is_active' => true, 'password' => 'uji-lokal-saja']);
        $this->actingAs($admin, 'admin')->get(self::BASE)->assertRedirect(route('portal.login'));
        $this->login();
        $data = ['current_password' => 'wrong', 'password' => 'uji-baru-lokal', 'password_confirmation' => 'uji-baru-lokal'];
        for ($i = 0; $i < 5; $i++) {
            $this->put(self::BASE.'/kata-sandi', $data)->assertSessionHasErrors('current_password');
        }
        $this->put(self::BASE.'/kata-sandi', $data)->assertStatus(429);
        $this->travel(61)->seconds();
        $this->put(self::BASE.'/kata-sandi', $data)->assertSessionHasErrors('current_password');
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_version_migration_round_trip(): void
    {
        $migration = require database_path('migrations/2026_12_14_000001_add_student_session_version_to_users.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('users', 'student_session_version'));
        $migration->up();
        $this->assertSame(0, (int) $this->user->fresh()->student_session_version);
    }

    public function test_password_rotation_and_mobile_login(): void
    {
        $token = $this->user->createToken('mobile')->plainTextToken;
        $other = User::create(['role' => 'student', 'name' => 'Other', 'login_id' => '999', 'password' => 'other-test', 'is_active' => true]);
        $other->createToken('mobile');
        $this->login();
        $url = self::BASE.'/kata-sandi';
        $new = 'baru-khusus-uji';
        $data = ['password' => $new, 'password_confirmation' => $new];
        $this->put($url, $data + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $before = session()->getId();
        $this->put($url, $data + ['current_password' => 'uji-lokal-saja'])->assertSessionHasNoErrors()->assertRedirect(route('portal.profile.show'));
        $this->assertNotSame($before, session()->getId());
        $this->assertTrue(Hash::check($new, $this->user->fresh()->password));
        $this->assertSame(1, $other->tokens()->count());
        $this->assertSame(0, $this->user->tokens()->count());
        $this->get(self::BASE)->assertOk();
        $this->withSession(['portal.student_version' => 0, StudentSessionController::SESSION_KEY => true])->get(self::BASE)->assertForbidden();
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['login_id' => '23000123', 'password' => 'uji-lokal-saja'])->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['login_id' => '23000123', 'password' => $new])->assertOk()->assertJsonStructure(['data' => ['access_token']]);
    }
}
