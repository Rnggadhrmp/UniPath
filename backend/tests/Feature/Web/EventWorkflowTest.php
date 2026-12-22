<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventSubmission;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventWorkflowTest extends TestCase
{
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        StudentSessionTest::createAccountSchema();
        StudentNotificationTest::createNotificationSchema();
        Schema::table('in_app_notifications', fn ($t) => $t->unique(['resource_type', 'transition_id']));
        Schema::create('buildings', fn ($t) => $t->id());
        foreach (['2026_11_30_000000_create_events_table', '2026_12_17_000001_create_event_management_tables'] as $name) {
            (require database_path('migrations/'.$name.'.php'))->up();
        }
        $this->owner = User::factory()->create();
    }

    private function login(User $u): void
    {
        $this->actingAs($u, 'student')->withSession([StudentSessionController::SESSION_KEY => true]);
    }

    private function payload(): array
    {
        $d = fn ($n) => now('Asia/Jakarta')->addDays($n)->format('Y-m-d\TH:i');

        return ['request_id' => Str::uuid()->toString(), 'title' => 'Lokakarya', 'category' => 'Seminar', 'organizer' => 'Klub', 'contact_name' => 'Panitia', 'contact_value' => 'panitia@example.org', 'location' => 'A', 'description' => 'Presentasi', 'starts_at' => $d(3), 'ends_at' => $d(4), 'opens_at' => $d(-1), 'closes_at' => $d(2), 'mode' => 'internal', 'free' => 1, 'quota' => 1, 'allow_cancel' => 1, 'poster' => UploadedFile::fake()->image('k.png', 80, 110)];
    }

    private function submit(): EventSubmission
    {
        $this->login($this->owner);
        $this->get(route('agenda.form'))->assertOk();
        $d = $this->payload();
        $this->post(route('agenda.submit'), $d)->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('agenda.submit'), $d)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('event_submissions', 1);

        return EventSubmission::sole();
    }

    public function test_review_and_private_poster(): void
    {
        $this->get(route('agenda.form'))->assertRedirect();
        $s = $this->submit();
        $this->get(route('agenda.poster', $s->public_id))->assertOk();
        $this->login(User::factory()->create());
        $this->get(route('agenda.poster', $s->public_id))->assertNotFound();
        $this->get(route('agenda.submission', $s->public_id))->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'admin')->withSession([StudentSessionController::SESSION_KEY => false]);
        $this->post(route('admin.agenda.reject', $s->public_id))->assertSessionHasErrors('reason');
        $this->post(route('admin.agenda.reject', $s->public_id), ['reason' => 'Mandat belum lengkap'])->assertRedirect();
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('in_app_notifications', 1);
        $this->login($this->owner);
        $this->get(route('agenda.submission', $s->public_id))->assertOk()->assertSee('Mandat belum lengkap');
    }

    public function test_registration_lifecycle(): void
    {
        $s = $this->submit();
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'admin')->withSession([StudentSessionController::SESSION_KEY => false]);
        for ($i = 0; $i < 2; $i++) {
            $this->post(route('admin.agenda.approve', $s->public_id), ['verified' => 1, 'rules_checked' => 1])->assertSessionHasNoErrors()->assertRedirect();
        }
        $id = Event::sole()->public_id;
        $this->get(route('admin.events.show', Event::sole()))->assertOk()->assertSee('Kelola kegiatan');
        $this->get(route('admin.agenda.participants', $id))->assertOk();
        $this->post(route('admin.agenda.quota', $id), ['quota' => 2, 'reason' => 'Tambahan tempat'])->assertSessionHasNoErrors();
        $this->post(route('admin.agenda.quota', $id), ['quota' => 1, 'reason' => 'Kembali semula'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('event_activity_log', ['action' => 'quota']);
        $this->get(route('portal.events.show', $id))->assertOk()->assertSee('Daftar dengan UniPath');
        $u = User::factory()->create(['name' => '=1+2']);
        $this->login($u);
        $this->get(route('agenda.confirm', $id))->assertOk();
        $req = fn () => ['confirm' => true, 'request_id' => (string) Str::uuid()];
        $d = $req();
        $url = route('agenda.register', $id);
        $this->post($url, $d)->assertSessionHasNoErrors();
        $this->post($url, $d)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('in_app_notifications', 2);
        $p = EventRegistration::sole()->public_id;
        $this->get(route('agenda.participants', $id))->assertNotFound();
        $this->login($this->owner);
        $this->post($url, $req())->assertSessionHasErrors('agenda');
        $this->get(route('agenda.participants', $id))->assertOk();
        $this->assertStringContainsString("'=1+2", $this->post(route('agenda.csv', $id), ['confirm' => 1])->assertOk()->streamedContent());
        Sanctum::actingAs($this->owner);
        $this->getJson(route('api.v1.agenda.registration', $p))->assertNotFound();
        Sanctum::actingAs($u);
        $this->getJson(route('api.v1.agenda.mine', $id))->assertOk()->assertJsonPath('data.registration.id', $p);
        $this->postJson(route('api.v1.agenda.cancel', $p), $req())->assertOk()->assertJsonPath('data.status', 'cancelled_by_student');
        $this->postJson(route('api.v1.agenda.register', $id), $req())->assertOk()->assertJsonPath('data.id', $p);
        $this->assertDatabaseCount('in_app_notifications', 4);
        $this->getJson(route('api.v1.agenda.registrations'))->assertOk()->assertJsonPath('data.0.status', 'registered');
        $this->login($this->owner);
        $this->travel(35)->days();
        $this->get(route('agenda.participants', $id))->assertNotFound();
        $this->travelBack();
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'admin')->withSession([StudentSessionController::SESSION_KEY => false]);
        $this->post(route('admin.agenda.stop', $id), ['reason' => 'Batal', 'confirm' => 1])->assertRedirect();
        $this->assertSame('cancelled_by_event', EventRegistration::sole()->status);
        $this->assertDatabaseCount('in_app_notifications', 5);
    }

    public function test_external_and_information_only_do_not_register_students(): void
    {
        foreach (['external', 'info'] as $mode) {
            $this->login($this->owner);
            $data = ['mode' => $mode, 'title' => $mode, 'external_url' => 'https://example.org/signup'] + $this->payload();
            foreach (['quota', 'opens_at', 'closes_at', 'allow_cancel', 'free'] as $k) {
                unset($data[$k]);
            }
            if ($mode === 'info') {
                unset($data['external_url']);
            }
            $this->post(route('agenda.submit'), $data)->assertSessionHasNoErrors();
            $s = EventSubmission::whereMode($mode)->sole();
            $this->assertNull($s->quota);
            $this->assertNotSame($s->contact_value, $s->getRawOriginal('contact_value'));
            $this->actingAs(User::factory()->create(['role' => 'admin']), 'admin')->withSession([StudentSessionController::SESSION_KEY => false]);
            $this->post(route('admin.agenda.approve', $s->public_id))->assertSessionHasErrors(['verified', 'rules_checked']);
            $this->post(route('admin.agenda.approve', $s->public_id), ['verified' => 1, 'rules_checked' => 1])->assertSessionHasNoErrors();
            $id = $s->fresh()->event->public_id;
            $this->getJson(route('api.v1.events.show', $id))->assertOk()->assertJsonPath('data.registration.mode', $mode)->assertDontSee('panitia@example.org');
            $this->get(route('portal.events.show', $id))->assertOk()->assertDontSee('panitia@example.org')->assertDontSee('Daftar dengan UniPath');
            $this->login($this->owner);
            $this->post(route('agenda.register', $id), ['confirm' => 1, 'request_id' => (string) Str::uuid()])->assertSessionHasErrors('agenda');
        }
        $this->assertDatabaseCount('event_registrations', 0);
    }

    public function test_throttle_and_invalid_url(): void
    {
        $this->login($this->owner);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('agenda.submit'), ['mode' => 'external', 'external_url' => 'javascript:alert(1)'])->assertUnprocessable()->assertJsonValidationErrors('external_url');
        }
        $this->postJson(route('agenda.submit'), [])->assertStatus(429);
    }

    public function test_csrf_required(): void
    {
        $this->app->bind(PreventRequestForgery::class, static fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $this->login($this->owner);
        $this->post(route('agenda.submit'))->assertStatus(419);
        $this->assertDatabaseCount('event_submissions', 0);
    }

    public function test_unsafe_upload_and_unpaid_confirmation(): void
    {
        $this->login($this->owner);
        $this->post(route('agenda.submit'),['poster' => UploadedFile::fake()->create('a.html'), 'free' => 0] + $this->payload())->assertSessionHasErrors(['poster', 'free']);
        $this->assertDatabaseCount('event_submissions',0);
    }
}
