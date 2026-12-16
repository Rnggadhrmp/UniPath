<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class MobileAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['campus_assistant.enabled' => false]);
    }

    public function test_local_agenda_uses_published_records_without_external_processing(): void
    {
        $this->withToken(User::factory()->create()->createToken('mobile')->plainTextToken);
        $data = [
            'category' => 'seminar', 'description' => 'Fixture sintetis',
            'organizer' => 'Tim Uji', 'location' => 'Ruang uji',
            'starts_at' => '2026-12-18 03:00:00', 'ends_at' => '2026-12-18 04:00:00',
        ];
        Event::create($data + ['title' => 'Agenda publik uji', 'status' => 'published']);
        Event::create($data + ['title' => 'Agenda privat uji', 'status' => 'draft']);

        $this->postJson('/api/v1/assistant/ask', ['question' => 'Cari agenda 2026-12-18'])
            ->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertJsonPath('data.source', 'local')
            ->assertJsonPath('data.items.0.title', 'Agenda publik uji')
            ->assertJsonCount(1, 'data.items');
        Http::assertNothingSent();
    }

    public function test_consent_is_per_token_single_use_and_provider_failure_does_not_retry(): void
    {
        config([
            'campus_assistant.enabled' => true, 'campus_assistant.provider' => 'gemini',
            'campus_assistant.model' => 'gemini-test', 'campus_assistant.gemini_key' => 'synthetic-test-key',
        ]);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response('', 503)]);
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $this->withToken($token);
        $first = $this->postJson('/api/v1/assistant/ask', ['question' => 'Di mana gedung itu?'])
            ->assertOk()->assertJsonPath('data.kind', 'consent_required');
        $payload = ['pending' => $first->json('data.pending.token'), 'consent' => true];
        Http::assertNothingSent();

        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('mobile')->plainTextToken)
            ->postJson('/api/v1/assistant/confirm', $payload)->assertOk()->assertJsonPath('data.kind', 'message');
        Http::assertNothingSent();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/assistant/confirm', $payload)
            ->assertServiceUnavailable()->assertJsonPath('code', 'ASSISTANT_UNAVAILABLE');
        $this->postJson('/api/v1/assistant/confirm', $payload)->assertOk()->assertJsonPath('data.kind', 'message');
        Http::assertSentCount(1);
    }

    public function test_assistant_rejects_guests_and_lecturer_room_search_and_reports_provider_unavailable(): void
    {
        $ask = '/api/v1/assistant/ask';
        $this->postJson($ask, ['question' => 'Cari agenda'])->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken(User::factory()->create(['role' => 'lecturer'])->createToken('mobile')->plainTextToken);
        $this->postJson($ask, ['question' => 'Cari ruang'])->assertForbidden();
        $this->postJson($ask, ['question' => 'Di mana gedung itu?'])->assertServiceUnavailable();
        $this->postJson($ask, ['question' => 'Di mana gedung itu? NIM 123456789'])->assertOk()
            ->assertJsonPath('data.message', 'Hapus tautan, identitas, atau informasi rahasia dari pertanyaan.');
        $this->deleteJson('/api/v1/assistant/conversation')->assertOk();
        Http::assertNothingSent();
    }
}
