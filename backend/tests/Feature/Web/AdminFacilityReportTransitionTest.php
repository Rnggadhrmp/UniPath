<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\FacilityReport;
use App\Models\User;
use App\Services\InAppNotifications;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class AdminFacilityReportTransitionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        self::createFixture();
    }

    /** Extend the existing read-side fixtures with the columns and unique key used by the write workflow. */
    public static function createFixture(): void
    {
        StudentSessionTest::createAccountSchema();
        StudentFacilityReportTest::createReportSchema();
        StudentNotificationTest::createNotificationSchema();

        Schema::table('facility_reports', function (Blueprint $table): void {
            $table->unsignedBigInteger('floor_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->dateTime('resolved_at')->nullable();
        });
        Schema::table('report_status_histories', function (Blueprint $table): void {
            $table->unsignedBigInteger('actor_user_id');
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->dateTime('changed_at');
            $table->text('note')->nullable()->change();
        });
        Schema::table('in_app_notifications', function (Blueprint $table): void {
            $table->unique(['resource_type', 'transition_id']);
        });
    }

    #[DataProvider('validTransitions')]
    public function test_admin_transition_records_status_history_and_safe_notification(string $from, string $to, array $notes, ?string $note, string $title): void
    {
        $admin = $this->user('admin');
        $reporter = $this->user();
        $report = $this->report($reporter, $from);
        $this->actingAs($admin, 'admin');

        $this->post(route('admin.reports.transition', $report), [
            'status' => $to, 'reporter_user_id' => $admin->id, 'verified_by_user_id' => $reporter->id, 'title' => 'Judul pengganti',
        ] + $notes)->assertRedirect(route('admin.reports.show', $report))
            ->assertSessionHas('status', 'Status laporan diperbarui.');

        $report->refresh();
        $this->assertSame($to, $report->status);
        $this->assertSame('Laporan fasilitas sintetis', $report->title);
        $this->assertSame($reporter->id, $report->reporter_user_id);
        $this->assertSame($to === 'verified' ? $admin->id : null, $report->verified_by_user_id);
        $this->assertSame($notes['reason'] ?? null, $report->rejection_reason);
        $this->assertSame($notes['resolution_note'] ?? null, $report->resolution_note);
        $this->assertSame($to === 'completed', $report->resolved_at !== null);

        $history = $report->statusHistories()->sole();
        $this->assertSame([$from, $to, $admin->id, $note], [$history->from_status, $history->to_status, $history->actor_user_id, $history->note]);
        $this->assertDatabaseCount('in_app_notifications', 1);
        $this->assertDatabaseHas('in_app_notifications', [
            'user_id' => $reporter->id, 'resource_type' => 'report', 'resource_id' => $report->public_id,
            'transition_id' => $history->id, 'status' => $to, 'title' => $title,
            'message' => 'Buka laporan untuk melihat tindak lanjut.', 'read_at' => null,
        ]);

        $marker = 'RAHASIA-RIWAYAT-SINTETIS-'.$to;
        $history->update(['note' => $marker]);
        $this->get(route('admin.reports.show', $report))->assertOk()->assertSee($marker);

        $url = route('api.v1.reports.show', $report->public_id);
        Sanctum::actingAs($this->user());
        $this->getJson($url)->assertNotFound()->assertDontSee($marker);
        Sanctum::actingAs($reporter);
        $this->getJson($url)->assertOk()
            ->assertJsonStructure(['data' => ['timeline' => [['status', 'at', 'note']]]])
            ->assertJsonPath('data.timeline.0.status', $to)
            ->assertJsonPath('data.timeline.0.note', null)
            ->assertJsonPath('data.rejection_reason', $notes['reason'] ?? null)
            ->assertJsonPath('data.resolution_note', $notes['resolution_note'] ?? null)
            ->assertDontSee($marker);
    }

    public static function validTransitions(): array
    {
        return [
            'verifikasi' => ['pending_verification', 'verified', ['note' => 'Catatan internal uji'], 'Catatan internal uji', 'Laporan diverifikasi'],
            'tindak lanjut' => ['verified', 'in_repair', [], null, 'Laporan sedang ditangani'],
            'selesai' => ['in_repair', 'completed', ['resolution_note' => 'Penyelesaian uji'], 'Penyelesaian uji', 'Laporan selesai'],
            'tolak' => ['pending_verification', 'rejected', ['reason' => 'Alasan penolakan uji'], 'Alasan penolakan uji', 'Laporan ditolak'],
        ];
    }

    public function test_only_active_admin_session_can_transition(): void
    {
        $student = $this->user();
        $report = $this->report($student);
        $route = route('admin.reports.transition', $report);
        $payload = ['status' => 'verified'];
        $this->post($route, $payload)->assertRedirect(route('admin.login'));

        foreach ([$student, $this->user('lecturer'), $this->user('admin', false)] as $unauthorized) {
            $this->actingAs($unauthorized, 'admin')->post($route, $payload)->assertForbidden();
        }

        Auth::guard('admin')->logout();
        $this->post(route('portal.login.store'), ['login_id' => $student->login_id, 'password' => 'sandi-uji-terisolasi'])
            ->assertRedirect(route('portal.account'))->assertSessionHas(StudentSessionController::SESSION_KEY, true);
        $sessionId = session()->getId();
        $student->update(['role' => 'admin']);
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie').'_student', $sessionId)->post($route, $payload)->assertRedirect(route('admin.login'));
        $this->assertNoTransition($report);
    }

    public function test_admin_transition_keeps_framework_csrf_enforcement(): void
    {
        $this->app->bind(PreventRequestForgery::class, static fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $report = $this->report($this->user());
        $route = route('admin.reports.transition', $report);
        $this->actingAs($this->user('admin'), 'admin')->withSession(['_token' => 'csrf-uji']);
        $this->post($route, ['status' => 'verified'], ['Sec-Fetch-Site' => 'cross-site'])->assertStatus(419);
        $this->post($route, ['status' => 'verified', '_token' => 'salah'])->assertStatus(419);
        $this->assertNoTransition($report);
        $this->post($route, ['status' => 'verified', '_token' => 'csrf-uji'])->assertRedirect(route('admin.reports.show', $report));
        $this->assertSame('verified', $report->refresh()->status);
    }

    #[DataProvider('invalidTransitions')]
    public function test_invalid_transitions_and_required_notes_do_not_write(string $from, array $payload, string $error): void
    {
        $report = $this->report($this->user(), $from);
        $this->actingAs($this->user('admin'), 'admin')->from(route('admin.reports.show', $report))
            ->post(route('admin.reports.transition', $report), $payload)
            ->assertRedirect(route('admin.reports.show', $report))->assertSessionHasErrors($error);
        $this->assertNoTransition($report, $from);
    }

    public static function invalidTransitions(): array
    {
        return [
            'status tidak dikenal' => ['pending_verification', ['status' => 'published'], 'status'],
            'loncat status' => ['pending_verification', ['status' => 'completed', 'resolution_note' => 'Catatan uji'], 'status'],
            'status terminal' => ['rejected', ['status' => 'verified'], 'status'],
            'alasan wajib' => ['pending_verification', ['status' => 'rejected'], 'reason'],
            'alasan terlalu pendek' => ['pending_verification', ['status' => 'rejected', 'reason' => 'abc'], 'reason'],
            'catatan penyelesaian wajib' => ['in_repair', ['status' => 'completed'], 'resolution_note'],
            'catatan penyelesaian terlalu pendek' => ['in_repair', ['status' => 'completed', 'resolution_note' => 'abc'], 'resolution_note'],
        ];
    }

    #[DataProvider('failedWrites')]
    public function test_failure_rolls_back_status_history_and_notification_and_allows_retry(string $table): void
    {
        $report = $this->report($this->user());
        $route = route('admin.reports.transition', $report);
        $this->actingAs($this->user('admin'), 'admin');
        config(['app.debug' => false]);
        DB::unprepared("CREATE TRIGGER fail_workflow AFTER INSERT ON {$table} BEGIN SELECT RAISE(ABORT, 'workflow_fixture'); END");

        $this->post($route, ['status' => 'verified'])->assertServerError()->assertDontSee('workflow_fixture');
        $this->assertNoTransition($report);
        $this->assertNull($report->verified_by_user_id);
        $this->assertNull(session('status'));

        DB::unprepared('DROP TRIGGER fail_workflow');
        $this->post($route, ['status' => 'verified'])->assertRedirect(route('admin.reports.show', $report));
        $this->assertSame('verified', $report->refresh()->status);
        $this->assertDatabaseCount('report_status_histories', 1);
        $this->assertDatabaseCount('in_app_notifications', 1);
    }

    public static function failedWrites(): array
    {
        return ['riwayat' => ['report_status_histories'], 'notifikasi' => ['in_app_notifications']];
    }

    public function test_repeated_transition_and_notification_do_not_duplicate_records_or_expose_internal_notes(): void
    {
        $reporter = $this->user();
        $report = $this->report($reporter);
        $route = route('admin.reports.transition', $report);
        $this->actingAs($this->user('admin'), 'admin');
        $payload = ['status' => 'verified', 'note' => 'Penanda catatan internal sintetis'];
        $this->post($route, $payload)->assertRedirect(route('admin.reports.show', $report));
        $this->post($route, $payload)->assertSessionHasErrors('status');
        $history = $report->statusHistories()->sole();
        InAppNotifications::record($reporter->id, 'report', $report->public_id, $history->id, 'verified');
        $this->assertDatabaseCount('report_status_histories', 1);
        $this->assertDatabaseCount('in_app_notifications', 1);

        $this->actingAs($reporter, 'student')->withSession([StudentSessionController::SESSION_KEY => true]);
        $this->get(route('portal.reports.show', $report->public_id))->assertOk()->assertSee('Ditinjau')->assertDontSee($payload['note']);
        $this->get(route('portal.notifications.index'))->assertOk()->assertSee('Laporan diverifikasi')
            ->assertSee('Buka laporan untuk melihat tindak lanjut.')->assertSee(route('portal.reports.show', $report->public_id, absolute: false))
            ->assertDontSee($payload['note']);
    }

    private function assertNoTransition(FacilityReport $report, string $status = 'pending_verification'): void
    {
        $this->assertSame($status, $report->refresh()->status);
        $this->assertDatabaseCount('report_status_histories', 0);
        $this->assertDatabaseCount('in_app_notifications', 0);
    }

    private function user(string $role = 'student', bool $active = true): User
    {
        return User::create([
            'login_id' => 'UJI-'.Str::random(8), 'name' => 'Akun sintetis', 'password' => 'sandi-uji-terisolasi',
            'role' => $role, 'is_active' => $active,
        ]);
    }

    private function report(User $reporter, string $status = 'pending_verification'): FacilityReport
    {
        return FacilityReport::create([
            'public_id' => (string) Str::uuid(), 'reporter_user_id' => $reporter->id, 'report_category_id' => 1,
            'status' => $status, 'title' => 'Laporan fasilitas sintetis', 'description' => 'Deskripsi fasilitas sintetis',
        ]);
    }
}
