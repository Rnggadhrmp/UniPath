<?php

namespace Tests\Feature;

use App\Services\ExhibitionDemo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExhibitionBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_disabled_outside_the_exhibition_installation(): void
    {
        $this->assertNull(ExhibitionDemo::generation());
        $this->get('/masuk')->assertOk()->assertDontSee('Coba Akun Demo');
        $this->post('/masuk/demo', ['role' => 'admin'])->assertNotFound();
        $this->assertGuest('student');
        $this->assertGuest('admin');
        $this->getJson('/api/v1/auth/demo')->assertJsonPath('data.enabled', false);
        $this->postJson('/api/v1/auth/demo', ['login_id' => 'DEMO-FT-ADMIN'])->assertNotFound();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->getJson('/api/v1/events?demo=public')->assertNotFound();
    }

    public function test_expired_demo_cannot_fall_back_to_regular_student_session(): void
    {
        $this->withSession([ExhibitionDemo::SESSION => 'dx000000000000_'])
            ->get('/akun')->assertRedirect(route('portal.login'))
            ->assertSessionMissing(ExhibitionDemo::SESSION);
        $this->withToken('demo.dx000000000000_.1|stale')->getJson('/api/v1/auth/me')->assertUnauthorized();
    }
}
