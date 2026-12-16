<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class StudentAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private string $token;

    private const URL = '/api/v1/profile';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->owner = User::create(['name' => 'Akun Uji', 'role' => 'student', 'login_id' => 'TEST-123', 'email' => 'test@example.invalid', 'is_active' => true, 'password' => 'uji-lokal-saja']);
        $this->token = $this->owner->createToken('mobile')->plainTextToken;
    }

    private function api(): static
    {
        Auth::forgetGuards();

        return $this->withToken($this->token);
    }

    public function test_access(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->owner->update(['role' => 'lecturer']);
        $this->api()->getJson(self::URL)->assertForbidden();
        $this->api()->patchJson(self::URL.'/contact', ['phone' => '01234567'])->assertForbidden();
        $this->owner->update(['role' => 'student', 'is_active' => false]);
        $this->api()->getJson(self::URL)->assertUnauthorized();
    }

    public function test_contact_is_shared_with_web_and_identity_is_read_only(): void
    {
        $this->api()->getJson(self::URL)->assertOk()->assertJsonPath('data.login_id', 'TEST-123')->assertHeader('Cache-Control', 'no-store, private');
        $this->api()->patchJson(self::URL.'/contact', ['phone' => '123 456'])->assertUnprocessable();
        $this->api()->patchJson(self::URL.'/contact', ['phone' => '+62812345678', 'email' => 'x', 'name' => 'X', 'user_id' => 999, 'login_id' => 'X'])->assertOk();
        $this->assertDatabaseHas('users', ['name' => 'Akun Uji', 'email' => 'test@example.invalid', 'login_id' => 'TEST-123', 'phone' => '+62812345678']);
        $this->post('/masuk', ['login_id' => 'TEST-123', 'password' => 'uji-lokal-saja'])->assertRedirect(route('portal.account'));
        $this->get('/akun/profil?bagian=kontak')->assertSee('+62812345678');
        $this->patch('/akun/profil/kontak', ['phone' => '0812345678'])->assertRedirect();
        $this->api()->getJson(self::URL)->assertJsonPath('data.phone', '0812345678');
        $this->api()->patchJson(self::URL.'/contact', ['phone' => null])->assertOk();
        $this->assertNull($this->owner->fresh()->phone);
    }

    public function test_photo_is_private_validated_and_replaceable(): void
    {
        $path = self::URL.'/photo';
        $this->getJson($path)->assertUnauthorized();
        $this->api()->postJson($path, ['photo' => UploadedFile::fake()->createWithContent('invalid.jpg', 'bad')])->assertUnprocessable();
        foreach (['a.png', 'b.jpg'] as $filename) {
            $this->api()->postJson($path, ['photo' => UploadedFile::fake()->image($filename, 120, 100)])->assertOk();
            $current = $this->owner->fresh()->avatar_path;
            Storage::disk('local')->assertExists($current);
            if (isset($old)) {
                $this->assertNotSame($old, $current);
            }
            $old = $current;
            $this->api()->getJson($path)->assertOk()->assertHeader('Content-Type', 'image/jpeg')
                ->assertHeader('Cache-Control', 'no-store, private');
        }
        $other = User::create(['name' => 'Uji lain', 'role' => 'student', 'login_id' => 'TEST-456', 'is_active' => true, 'password' => 'uji-lokal-saja']);
        $this->api()->withToken($other->createToken('mobile')->plainTextToken)->getJson($path.'?user_id='.$this->owner->id)->assertNotFound();
        $this->api()->deleteJson($path)->assertUnprocessable();
        $this->api()->deleteJson($path, ['confirm' => true])->assertOk();
        $this->api()->getJson($path)->assertNotFound();
    }

    public function test_password_rotates_web_session_and_revokes_all_tokens(): void
    {
        $this->post('/masuk', ['login_id' => 'TEST-123', 'password' => 'uji-lokal-saja'])->assertRedirect(route('portal.account'));
        $this->owner->createToken('mobile');
        $payload = ['current_password' => 'uji-lokal-saja', 'password' => 'baru-lokal-uji', 'password_confirmation' => 'baru-lokal-uji'];
        $this->api()->putJson(self::URL.'/password', ['current_password' => 'wrong'] + $payload)->assertUnprocessable()->assertJsonStructure(['errors' => ['current_password']]);
        $this->api()->putJson(self::URL.'/password', ['password' => 'short'] + $payload)->assertUnprocessable();
        $this->api()->putJson(self::URL.'/password', $payload)->assertOk();
        $this->assertSame(0, $this->owner->tokens()->count());
        $this->api()->getJson(self::URL)->assertUnauthorized();
        Auth::forgetGuards();
        $this->get('/akun/profil')->assertForbidden();
        $this->postJson('/api/v1/auth/login', ['login_id' => 'TEST-123', 'password' => 'baru-lokal-uji'])->assertOk();
    }

    public function test_throttles_incorrect_password(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->api()->putJson(self::URL.'/password', [])->assertStatus($i === 5 ? 429 : 422);
        }
    }
}
