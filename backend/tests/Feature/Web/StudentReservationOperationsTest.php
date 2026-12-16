<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

final class StudentReservationOperationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-12-04 08:00:00 UTC'));
        StudentSessionTest::createAccountSchema();
        StudentClassroomTest::createClassroomSchema();
        StudentNotificationTest::createNotificationSchema();
        self::extendWorkflowSchema();
        self::seedReservableRoom();
    }

    public static function extendWorkflowSchema(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->string('purpose')->default('study_group');
            $table->unsignedInteger('participant_count')->default(1);
            $table->dateTime('cancelled_at')->nullable();
            $table->unsignedBigInteger('cancelled_by_user_id')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->char('mobile_request_key', 32)->nullable();
            $table->unique(['user_id', 'mobile_request_key']);
            $table->timestamps();
        });
        Schema::create('reservation_decisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reservation_id');
            $table->unsignedBigInteger('actor_id');
            $table->string('status');
            $table->string('reason')->nullable();
            $table->boolean('coverage_acknowledged');
            $table->dateTime('created_at');
        });
        Schema::table('in_app_notifications', fn (Blueprint $table) => $table->unique(['resource_type', 'transition_id']));
    }

    public function test_mobile_requests_replay_by_owner_and_payload_without_repeating_decisions(): void
    {
        Sanctum::actingAs($this->user());
        $payload = [
            'room_id' => DB::table('rooms')->value('id'), 'date' => '2026-12-05',
            'start_time' => '10:00', 'end_time' => '11:00', 'purpose' => 'study_group', 'participant_count' => 2,
        ];
        $path = '/api/v1/reservations';
        $keyed = $payload + ['request_id' => str_repeat('a', 32)];
        $this->postJson($path, $payload + ['request_id' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('request_id');
        $this->assertDatabaseCount('reservations', 0);

        $id = $this->postJson($path, $keyed)->assertCreated()->json('data.id');
        $this->postJson($path, $keyed)->assertOk()->assertJsonPath('data.id', $id);
        $this->postJson($path, $payload)->assertOk()->assertJsonPath('data.id', $id);
        $this->postJson($path, array_replace($keyed, ['participant_count' => 3]))
            ->assertUnprocessable()->assertJsonValidationErrors('request_id');
        $this->travel(61)->seconds();
        $newKey = $payload + ['request_id' => str_repeat('b', 32)];
        $this->postJson($path, $newKey)->assertUnprocessable()->assertJsonValidationErrors('reservation');
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseCount('reservation_decisions', 1);

        $this->travel(61)->seconds();
        $this->patchJson("$path/$id/cancel")->assertOk();
        $this->postJson($path, $keyed)->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson($path, $newKey)->assertCreated();
        $this->assertDatabaseCount('reservations', 2);
        $this->assertDatabaseCount('reservation_decisions', 3);

        Sanctum::actingAs($this->user('lecturer'));
        $this->getJson("$path/$id")->assertNotFound();
        $this->postJson($path, $keyed)->assertCreated();
        $this->assertDatabaseCount('reservations', 3);
    }

    public static function seedReservableRoom(): void
    {
        $now = now('UTC');
        $building = DB::table('buildings')->insertGetId([
            'code' => 'UJI-RESERVASI', 'name' => 'Gedung reservasi sintetis', 'status' => 'published',
            'published_at' => $now, 'latitude' => 0, 'longitude' => 0, 'coordinates_verified_at' => $now,
            'operating_hours_json' => json_encode(array_fill(1, 7, ['open' => '07:00', 'close' => '20:00'])),
        ]);
        $floor = DB::table('floors')->insertGetId([
            'building_id' => $building, 'floor_number' => 1, 'label' => 'Lantai uji', 'is_active' => true,
        ]);
        $room = DB::table('rooms')->insertGetId([
            'floor_id' => $floor, 'code' => 'UJI-PESAN', 'name' => 'Ruang reservasi sintetis', 'is_active' => true,
        ]);
        DB::table('room_policies')->insert([
            'room_id' => $room, 'reservable' => true, 'allowed_purposes' => json_encode(['study_group']),
            'max_active_per_user' => 3, 'max_duration_minutes' => 120, 'advance_days' => 5, 'buffer_minutes' => 0,
        ]);
        DB::table('class_schedules')->insert(['room_id' => $room, 'academic_period_id' => 1, 'day_of_week' => 5]);
    }

    public function test_student_submits_replays_and_cancels_without_duplicate_history(): void
    {
        $student = $this->user();
        $this->studentSession($student);
        $this->get('/cari-ruang?date=2026-12-04&start_time=16%3A00&end_time=17%3A00')
            ->assertOk()->assertSee('Ajukan reservasi Ruang reservasi sintetis');
        $form = $this->get($this->formUrl())->assertOk()->assertHeaderContains('Cache-Control', 'no-store');
        $payload = $this->payload($form);
        $detail = route('portal.reservations.show', 1);
        $this->post($this->formUrl(), $payload)->assertStatus(303)->assertRedirect($detail)->assertHeaderContains('Cache-Control', 'no-store');
        $this->get($detail)->assertOk()->assertSee('menunggu peninjauan Admin')->assertSee('Batalkan pengajuan');
        $this->assertDatabaseHas('reservations', [
            'user_id' => $student->id, 'status' => 'pending', 'starts_at' => '2026-12-04 09:00:00',
        ]);
        $this->post($this->formUrl(), $payload)->assertRedirect($detail);
        $this->post($this->formUrl(), $this->payload($this->get($this->formUrl())))
            ->assertUnprocessable()->assertSee('Pengajuan yang sama masih aktif.');
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseCount('reservation_decisions', 1);
        $this->assertDatabaseCount('in_app_notifications', 0);

        $cancel = route('portal.reservations.cancel', 1);
        $this->get($cancel)->assertOk()->assertSee('Saya ingin membatalkan pengajuan ini.');
        $this->post($cancel, ['_token' => 'uji-csrf'])->assertUnprocessable()->assertSee('Konfirmasi pembatalan');
        $confirmation = ['_token' => 'uji-csrf', 'confirmation' => '1'];
        $this->post($cancel, $confirmation)->assertStatus(303)->assertRedirect($detail)->assertHeaderContains('Cache-Control', 'no-store');
        $this->get($detail)->assertOk()->assertSee('Reservasi dibatalkan.')->assertDontSee('Batalkan pengajuan');
        $this->post($cancel, $confirmation)->assertRedirect($detail);
        $this->post($this->formUrl(), $payload)->assertRedirect($detail);
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseCount('reservation_decisions', 2);
        $this->assertDatabaseHas('in_app_notifications', ['user_id' => $student->id, 'status' => 'cancelled']);
        $this->assertDatabaseCount('in_app_notifications', 1);

        $this->post($this->formUrl(), $this->payload($this->get($this->formUrl())))
            ->assertRedirect(route('portal.reservations.show', 2));
        $this->assertDatabaseCount('reservations', 2);
    }

    public function test_guest_admin_and_inactive_accounts_cannot_open_student_operations(): void
    {
        foreach ([$this->formUrl(), route('portal.reservations.cancel', 1)] as $url) {
            $this->get($url)->assertRedirect(route('portal.login'));
            $this->withSession(['_token' => 'uji-csrf'])->post($url, ['_token' => 'uji-csrf'])->assertRedirect(route('portal.login'));
        }
        $this->actingAs($this->user('admin'), 'student')->get($this->formUrl())->assertForbidden();
        $this->post($this->formUrl(), ['_token' => 'uji-csrf'])->assertForbidden();
        $this->studentSession($this->user(active: false));
        $this->post($this->formUrl(), ['_token' => 'uji-csrf'])->assertForbidden()->assertHeaderContains('Cache-Control', 'no-store');
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_both_write_routes_require_an_explicit_body_token_and_owner_scope(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $reservation = $this->pending($owner);
        $this->studentSession($other);
        foreach ([$this->formUrl(), route('portal.reservations.cancel', $reservation->id)] as $url) {
            $this->post($url, [], ['Sec-Fetch-Site' => 'same-origin', 'X-CSRF-TOKEN' => 'uji-csrf'])
                ->assertStatus(419)->assertHeaderContains('Cache-Control', 'no-store');
        }
        $cancel = route('portal.reservations.cancel', $reservation->id);
        $this->get($cancel)->assertNotFound()->assertHeaderContains('Cache-Control', 'no-store');
        $this->post($cancel, ['_token' => 'uji-csrf', 'confirmation' => '1'])->assertNotFound();
        $this->assertSame('pending', $reservation->refresh()->status);
        $this->assertDatabaseCount('reservation_decisions', 0);
    }

    public function test_public_eligibility_role_and_token_are_rechecked_on_submission(): void
    {
        $student = $this->user();
        $this->studentSession($student);
        $payload = $this->payload($this->get($this->formUrl()));
        $this->studentSession($this->user());
        $this->post($this->formUrl(), $payload)->assertUnprocessable()->assertSee('kedaluwarsa atau tidak cocok');
        $this->studentSession($student);
        $this->get('/cari-ruang/999999/reservasi')->assertNotFound();
        $this->get('/cari-ruang/99999999999999999999/reservasi')->assertNotFound();
        $this->post('/cari-ruang/999999/reservasi', $payload)->assertNotFound();
        DB::table('buildings')->update(['status' => 'draft']);
        $this->post($this->formUrl(), $payload)->assertNotFound()->assertDontSee('Gedung reservasi sintetis');
        $this->assertDatabaseCount('reservations', 0);
    }

    #[DataProvider('invalidRanges')]
    public function test_invalid_ranges_purpose_capacity_or_conflicts_are_rejected(array $override, string $message): void
    {
        $this->studentSession($this->user());
        $form = $this->get($this->formUrl());
        $this->post($this->formUrl(), $override + $this->payload($form))
            ->assertUnprocessable()->assertSee($message)->assertSee('Periksa pengajuan reservasi');
        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseCount('reservation_decisions', 0);
    }

    public static function invalidRanges(): array
    {
        return [
            'interval' => [['end_time' => '15:30'], 'Waktu selesai harus setelah waktu mulai.'],
            'purpose' => [['purpose' => 'meeting'], 'Kebijakan ruang atau jam operasional'],
            'capacity' => [['participant_count' => '50'], 'Periksa kapasitas'],
            'hours' => [['date' => '2026-12-05', 'start_time' => '20:00', 'end_time' => '21:00'], 'jam operasional'],
        ];
    }

    #[DataProvider('newConflicts')]
    public function test_server_rechecks_a_slot_that_became_unavailable_after_opening_form(string $conflict): void
    {
        $this->studentSession($this->user());
        $payload = $this->payload($this->get($this->formUrl()));
        match ($conflict) {
            'closure' => DB::table('room_closures')->insert([
                'room_id' => 1, 'starts_at' => '2026-12-04 09:00:00', 'ends_at' => '2026-12-04 10:00:00',
            ]),
            'schedule' => DB::table('class_schedules')->where('id', 1)->update([
                'start_time' => '16:15:00', 'end_time' => '16:45:00',
            ]),
            'exception' => DB::table('schedule_exceptions')->insert([
                'class_schedule_id' => 1, 'occurrence_date' => '2026-12-04', 'replacement_date' => '2026-12-04',
                'action' => 'replace', 'replacement_start_time' => '16:15:00', 'replacement_end_time' => '16:45:00',
            ]),
            'reservation' => $this->pending($this->user())->update(['status' => 'confirmed']),
        };
        $before = DB::table('reservations')->count();
        $this->post($this->formUrl(), $payload)->assertUnprocessable()->assertSee('berbenturan dengan jadwal');
        $this->assertDatabaseCount('reservations', $before);
        $this->assertDatabaseCount('reservation_decisions', 0);
    }

    public static function newConflicts(): array
    {
        return [
            'penutupan' => ['closure'],
            'jadwal mingguan' => ['schedule'],
            'jadwal pengganti' => ['exception'],
            'reservasi disetujui' => ['reservation'],
        ];
    }

    public function test_cancellation_rolls_back_if_notification_cannot_be_saved(): void
    {
        $student = $this->user();
        $reservation = $this->pending($student);
        $this->studentSession($student);
        $cancel = route('portal.reservations.cancel', $reservation->id);
        $body = ['_token' => 'uji-csrf', 'confirmation' => '1'];
        DB::unprepared("CREATE TRIGGER qa_notification_failure BEFORE INSERT ON in_app_notifications BEGIN SELECT RAISE(ABORT, 'qa'); END");
        $this->post($cancel, $body)->assertServiceUnavailable();
        $this->assertSame('pending', $reservation->refresh()->status);
        $this->assertDatabaseCount('reservation_decisions', 0);
        $this->assertDatabaseCount('in_app_notifications', 0);
        DB::unprepared('DROP TRIGGER qa_notification_failure');
        $this->post($cancel, $body)->assertStatus(303);
        $this->assertSame('cancelled', $reservation->refresh()->status);
        $this->assertDatabaseCount('reservation_decisions', 1);
        $this->assertDatabaseCount('in_app_notifications', 1);
    }

    public function test_student_submission_is_rate_limited(): void
    {
        $this->studentSession($this->user());
        $payload = ['end_time' => '15:30'] + $this->payload($this->get($this->formUrl()));
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post($this->formUrl(), $payload)->assertUnprocessable();
        }
        $this->post($this->formUrl(), $payload)->assertTooManyRequests()
            ->assertHeader('Retry-After')->assertHeaderContains('Cache-Control', 'no-store');
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_submission_rolls_back_and_same_form_can_be_retried(): void
    {
        $this->studentSession($this->user());
        $payload = $this->payload($this->get($this->formUrl()));
        DB::unprepared("CREATE TRIGGER qa_reservation_failure BEFORE INSERT ON reservation_decisions BEGIN SELECT RAISE(ABORT, 'qa'); END");
        $this->post($this->formUrl(), $payload)->assertServiceUnavailable()->assertSee('Pengajuan belum dapat dikonfirmasi');
        $this->assertDatabaseCount('reservations', 0);
        DB::unprepared('DROP TRIGGER qa_reservation_failure');
        $this->post($this->formUrl(), $payload)->assertRedirect(route('portal.reservations.show', 1));
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseCount('reservation_decisions', 1);
    }

    public function test_locked_role_checks_and_admin_transitions_preserve_the_existing_lifecycle(): void
    {
        $owner = $this->user();
        $reservation = $this->pending($owner);
        $admin = $this->user('admin');
        $lecturer = $this->user('lecturer');
        $workflow = app(ReservationWorkflow::class);
        foreach ([$owner, $lecturer] as $actor) {
            $this->assertDenied(fn () => $workflow->transition($reservation, $actor, 'reviewing', null, false));
        }
        $this->assertSame('reviewing', $workflow->transition($reservation, $admin, 'reviewing', null, false)->status);
        DB::table('users')->where('id', $admin->id)->update(['is_active' => false]);
        $this->assertDenied(fn () => $workflow->transition($reservation, $admin, 'confirmed', null, true));
        DB::table('users')->where('id', $admin->id)->update(['is_active' => true]);
        $this->assertSame('confirmed', $workflow->transition($reservation, $admin, 'confirmed', null, true)->status);
        $this->assertDatabaseCount('reservation_decisions', 2);
        $this->assertDatabaseCount('in_app_notifications', 2);

        $this->studentSession($owner);
        $this->post(route('portal.reservations.cancel', $reservation->id), ['_token' => 'uji-csrf', 'confirmation' => '1'])
            ->assertUnprocessable()->assertSee('Status sudah berubah');
        DB::table('users')->where('id', $owner->id)->update(['is_active' => false]);
        $this->assertDenied(fn () => $workflow->submit($owner, $this->fields() + ['room_id' => 1]));
        $this->assertDatabaseCount('reservation_decisions', 2);
    }

    public function test_lecturer_can_still_use_existing_api_submission_and_cancellation(): void
    {
        Sanctum::actingAs($this->user('lecturer'));
        $this->postJson('/api/v1/reservations', $this->fields() + ['room_id' => 1])
            ->assertCreated()->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.starts_at', '2026-12-04T16:00:00+07:00');
        $this->patchJson('/api/v1/reservations/1/cancel')->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->patchJson('/api/v1/reservations/1/cancel')->assertUnprocessable();
        $this->assertDatabaseCount('reservation_decisions', 2);
    }

    public function test_student_request_and_admin_approval_reach_the_owners_detail_and_inbox(): void
    {
        $owner = $this->user();
        $this->studentSession($owner);
        $detail = route('portal.reservations.show', 1);
        $this->post($this->formUrl(), $this->payload($this->get($this->formUrl())))
            ->assertStatus(303)->assertRedirect($detail);
        $decision = route('admin.reservations.decide', 1);
        $approval = ['status' => 'reviewing', 'confirmation' => '1'];
        $this->patch($decision, $approval)->assertRedirect(route('admin.login'));

        $this->actingAs($this->user('admin'), 'admin')->withSession([StudentSessionController::SESSION_KEY => false]);
        $this->patch($decision, $approval)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reservations', ['id' => 1, 'status' => 'reviewing']);
        $this->patch($decision, ['status' => 'confirmed', 'confirmation' => '1'])->assertSessionHasErrors('coverage');
        $this->patch($decision, ['status' => 'confirmed', 'confirmation' => '1', 'coverage' => '1'])->assertRedirect()->assertSessionHasNoErrors();

        $this->studentSession($owner);
        $this->get($detail)->assertOk()->assertSee('Disetujui')->assertDontSee('Batalkan pengajuan');
        $this->get(route('portal.notifications.index'))->assertOk()->assertSee(route('portal.reservations.show', 1, absolute: false));
        $this->assertDatabaseHas('in_app_notifications', ['user_id' => $owner->id, 'resource_type' => 'reservation', 'status' => 'confirmed']);
        $this->assertDatabaseCount('reservation_decisions', 3);
    }

    private function assertDenied(callable $action): void
    {
        try {
            $action();
            $this->fail('Perubahan seharusnya ditolak.');
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    private function user(string $role = 'student', bool $active = true): User
    {
        return User::create([
            'login_id' => 'UJI-'.uniqid(), 'name' => 'Mahasiswa sintetis', 'password' => 'sandi-sintetis',
            'role' => $role, 'is_active' => $active,
        ]);
    }

    private function studentSession(User $student): void
    {
        $this->actingAs($student, 'student')->withSession([StudentSessionController::SESSION_KEY => true, '_token' => 'uji-csrf']);
    }

    private function pending(User $owner): Reservation
    {
        return Reservation::create([
            'user_id' => $owner->id, 'room_id' => 1, 'purpose' => 'study_group', 'participant_count' => 4,
            'status' => 'pending', 'starts_at' => '2026-12-04 09:00:00', 'ends_at' => '2026-12-04 10:00:00',
        ]);
    }

    private function formUrl(): string
    {
        return route('portal.reservations.create', 1);
    }

    private function payload(TestResponse $form): array
    {
        $this->assertSame(1, preg_match('/name="_submission" value="([^"]+)"/', $form->getContent(), $matches));

        return $this->fields() + ['_token' => 'uji-csrf', '_submission' => html_entity_decode($matches[1])];
    }

    private function fields(): array
    {
        return [
            'date' => '2026-12-04', 'start_time' => '16:00', 'end_time' => '17:00',
            'purpose' => 'study_group', 'participant_count' => 4,
        ];
    }
}
