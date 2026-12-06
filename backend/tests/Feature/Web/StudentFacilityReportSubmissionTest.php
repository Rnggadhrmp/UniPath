<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\FacilityReport;
use App\Models\User;
use App\Support\StudentSubmissionToken;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class StudentFacilityReportSubmissionTest extends TestCase
{
    private const FORM = '/akun/laporan-fasilitas/baru';

    private const POST = '/akun/laporan-fasilitas';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        self::createFixture();
    }

    /** Use the existing isolated workflow and directory fixtures, including the facility UUID unique key. */
    public static function createFixture(): void
    {
        AdminFacilityReportTransitionTest::createFixture();
        StudentClassroomTest::createClassroomSchema();
        Schema::table('report_categories', function (Blueprint $table): void {
            $table->string('code')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::table('facility_reports', function (Blueprint $table): void {
            $table->unsignedBigInteger('node_id')->nullable();
        });
        Schema::table('report_attachments', function (Blueprint $table): void {
            $table->unsignedBigInteger('uploaded_by_user_id');
            $table->string('attachment_type');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedInteger('size_bytes');
            $table->timestamps();
        });
        DB::table('report_categories')->insert(['id' => 2, 'name' => 'Kategori nonaktif uji', 'is_active' => false]);
    }

    public function test_guest_admin_and_same_origin_requests_without_body_csrf_are_rejected(): void
    {
        $this->get(self::FORM)->assertRedirect(route('portal.login'));
        $this->post(self::POST)->assertRedirect(route('portal.login'));
        $admin = $this->user('admin');
        $this->actingAs($admin, 'admin')->get(self::FORM)->assertRedirect(route('portal.login'));
        $this->post(self::POST)->assertRedirect(route('portal.login'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->signIn($this->user());
        $headers = ['Sec-Fetch-Site' => 'same-origin', 'X-CSRF-TOKEN' => 'csrf-uji'];
        $this->post(self::POST.'?_token=csrf-uji', [], $headers)->assertStatus(419)->assertHeaderContains('Cache-Control', 'no-store');
        $this->post(self::POST, ['_token' => 'salah'], $headers)->assertStatus(419);
        $this->assertDatabaseCount('facility_reports', 0);
    }

    #[DataProvider('accountChanges')]
    public function test_workflow_revalidates_account_even_with_a_cached_session_actor(array $change): void
    {
        $student = $this->user();
        $this->signIn($student);
        $payload = $this->payload($this->formToken());
        DB::table('users')->where('id', $student->id)->update($change);
        $this->assertSame('student', Auth::guard('student')->user()->role);
        $this->post(self::POST, $payload)->assertForbidden()->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertDatabaseCount('facility_reports', 0);
    }

    public static function accountChanges(): array
    {
        return StudentClassroomTest::invalidAccountChanges();
    }

    public function test_submission_is_atomic_private_and_reaches_the_admin_queue(): void
    {
        $owner = $this->user();
        $this->signIn($owner);
        $this->get(route('portal.reports.index'))->assertOk()->assertSee(self::FORM);
        $title = '<script>Judul uji</script>';
        $response = $this->post(self::POST.'?return_url=https://example.invalid', array_replace($this->payload($this->formToken()), ['title' => $title]))
            ->assertStatus(303)->assertHeaderContains('Cache-Control', 'no-store');
        $report = FacilityReport::query()->sole();
        $url = route('portal.reports.show', $report->public_id);
        $this->assertTrue(Str::isUuid($report->public_id));
        $response->assertRedirect($url);
        $this->assertDatabaseHas('facility_reports', ['id' => $report->id, 'reporter_user_id' => $owner->id, 'status' => 'pending_verification', 'building_id' => null, 'floor_id' => null, 'room_id' => null, 'node_id' => null]);
        $this->assertDatabaseCount('report_status_histories', 1);
        $this->assertDatabaseHas('report_status_histories', ['facility_report_id' => $report->id, 'actor_user_id' => $owner->id, 'from_status' => null, 'to_status' => 'pending_verification', 'note' => null]);
        $this->assertDatabaseCount('in_app_notifications', 0);
        $this->get($url)->assertOk()->assertSee('Laporan fasilitas diterima')->assertSee($title)->assertDontSee($title, false);
        $this->signIn($this->user());
        $this->get($url)->assertNotFound()->assertHeaderContains('Cache-Control', 'no-store');
        $this->get(route('portal.reports.index'))->assertOk()->assertDontSee($title);
        $this->actingAs($this->user('admin'), 'admin')->withSession([StudentSessionController::SESSION_KEY => false]);
        $this->get(route('admin.reports.index', ['status' => 'pending_verification']))->assertOk()->assertSee($title);
        $internal = 'RAHASIA-ALUR-LAPORAN-SINTETIS';
        $this->post(route('admin.reports.transition', $report), ['status' => 'verified', 'note' => $internal])
            ->assertRedirect(route('admin.reports.show', $report));
        $this->get(route('admin.reports.show', $report))->assertOk()->assertSee($internal);
        $this->actingAs($owner, 'student')->withSession([StudentSessionController::SESSION_KEY => true]);
        $this->get($url)->assertOk()->assertSee('Ditinjau')->assertDontSee($internal);
        $this->get(route('portal.notifications.index'))->assertOk()->assertSee('Laporan diverifikasi')->assertDontSee($internal);
        Sanctum::actingAs($owner);
        $this->getJson(route('api.v1.reports.show', $report->public_id))->assertOk()
            ->assertJsonPath('data.status', 'verified')->assertJsonPath('data.timeline.1.note', null)->assertDontSee($internal);
        $this->assertDatabaseCount('report_status_histories', 2);
    }

    public function test_validation_rejects_ineligible_categories_bad_text_locations_and_uploads(): void
    {
        $this->signIn($this->user());
        $payload = $this->payload($this->formToken());
        $this->post(self::POST, array_replace($payload, ['report_category_id' => 2]))->assertStatus(422)->assertSee('Kategori laporan ini tidak aktif.');
        $this->post(self::POST, array_replace($payload, ['report_category_id' => 999, 'title' => 'x', 'description' => 'singkat', 'location_detail' => '   ']))
            ->assertStatus(422)->assertSee('Kategori laporan tidak ditemukan.')->assertSee('Isi keterangan lokasi.')
            ->assertSee('judul laporan minimal 5 karakter')->assertSee('deskripsi laporan minimal 10 karakter');
        $this->post(self::POST, array_replace($payload, ['location_detail' => str_repeat('x', 256)]))->assertStatus(422)->assertSee('keterangan lokasi maksimal 255 karakter');
        $this->post(self::POST, $payload + ['node_id' => 1, 'room_id' => 1, 'floor_id' => 1, 'building_id' => 1, 'status' => 'completed', 'reporter_user_id' => 99])
            ->assertStatus(422)->assertSee('Ada isian yang tidak dikenali');
        $this->post(self::POST, $payload + ['attachment' => UploadedFile::fake()->create('uji.png')])->assertStatus(422)->assertSee('Hapus lampiran');
        $this->assertDatabaseCount('facility_reports', 0);
        $this->assertDatabaseCount('report_status_histories', 0);
    }

    public function test_retry_after_rollback_replay_and_rate_limit(): void
    {
        $this->freezeTime();
        $student = $this->user();
        $this->signIn($student);
        $payload = $this->payload($this->formToken());
        DB::unprepared("CREATE TRIGGER fail_facility_history BEFORE INSERT ON report_status_histories BEGIN SELECT RAISE(ABORT, 'private_marker'); END");
        $this->post(self::POST, $payload)->assertStatus(503)->assertSee('Penyimpanan laporan belum dapat dikonfirmasi')->assertDontSee('private_marker');
        $this->assertDatabaseCount('facility_reports', 0);
        $this->assertDatabaseCount('report_status_histories', 0);
        DB::unprepared('DROP TRIGGER fail_facility_history');
        $success = $this->post(self::POST, $payload)->assertStatus(303);
        $this->post(self::POST, $payload)->assertStatus(303)->assertRedirect($success->headers->get('Location'));
        $this->post(self::POST, $this->payload($this->formToken()))->assertStatus(303);
        $this->post(self::POST, $this->payload(StudentSubmissionToken::issue('student-lost-item', (string) $student->id)))
            ->assertStatus(422)->assertSee('Token pengiriman tidak berlaku');
        $this->post(self::POST, $payload)->assertStatus(429)->assertHeader('Retry-After', '60');
        $this->signIn($this->user());
        $this->post(self::POST, $payload)->assertStatus(422)->assertHeaderMissing('Location');
        $this->assertDatabaseCount('facility_reports', 2);
        $this->assertDatabaseCount('report_status_histories', 2);
    }

    public function test_unique_uuid_conflict_returns_no_foreign_resource(): void
    {
        $student = $this->user();
        $this->signIn($student);
        $token = $this->formToken();
        $conflictingId = StudentSubmissionToken::submissionId($token, 'student-facility-report', (string) $student->id);
        FacilityReport::create([
            'public_id' => $conflictingId, 'reporter_user_id' => $this->user()->id, 'report_category_id' => 1,
            'title' => 'Laporan privat akun lain', 'description' => 'Deskripsi sintetis', 'status' => 'pending_verification',
        ]);

        $this->post(self::POST, $this->payload($token))->assertStatus(503)
            ->assertHeaderMissing('Location')->assertDontSee('Laporan privat akun lain');
        $this->assertDatabaseCount('facility_reports', 1);
        $this->assertDatabaseCount('report_status_histories', 0);
    }

    public function test_expired_token_and_absence_of_active_categories_fail_safely(): void
    {
        $this->signIn($this->user());
        $token = $this->formToken();
        $this->travel(2)->hours();
        $this->post(self::POST, $this->payload($token))->assertStatus(422)->assertSee('Token pengiriman tidak berlaku');
        DB::table('report_categories')->update(['is_active' => false]);
        $this->get(self::FORM)->assertOk()->assertSee('Belum ada kategori laporan yang aktif')->assertDontSee('Kirim laporan');
        $this->assertDatabaseCount('facility_reports', 0);
    }

    public function test_api_keeps_manual_and_structured_location_and_optional_photo_contracts(): void
    {
        Storage::fake('local');
        $reporter = $this->user('lecturer');
        Sanctum::actingAs($reporter);
        $payload = array_diff_key($this->payload('unused'), ['_token' => true, '_submission' => true]);
        $api = route('api.v1.reports.store');
        $this->postJson($api, array_replace($payload, ['report_category_id' => 2]))
            ->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED')->assertJsonPath('errors.report_category_id.0', 'Kategori laporan ini tidak aktif.');
        $this->postJson($api, array_replace($payload, ['location_detail' => '']))
            ->assertUnprocessable()->assertJsonPath('errors.location_detail.0', 'Pilih lokasi atau jelaskan lokasi secara manual.');
        $this->postJson($api, $payload)->assertCreated()->assertJsonPath('data.location.detail', $payload['location_detail']);
        $building = DB::table('buildings')->insertGetId(['code' => 'UJI', 'name' => 'Gedung sintetis', 'status' => 'draft']);
        $floor = DB::table('floors')->insertGetId(['building_id' => $building, 'floor_number' => 1, 'label' => 'Lantai sintetis', 'is_active' => true]);
        $room = DB::table('rooms')->insertGetId(['floor_id' => $floor, 'name' => 'Ruang sintetis', 'code' => 'UJI-R', 'is_active' => true]);
        $result = $this->post($api, array_replace($payload, [
            'location_detail' => '', 'room_id' => $room, 'photo' => UploadedFile::fake()->image('uji.png'),
        ]), ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.location.building', 'Gedung sintetis')
            ->assertJsonPath('data.location.floor', 'Lantai sintetis')->assertJsonPath('data.location.room', 'Ruang sintetis')
            ->assertJsonPath('data.status', 'pending_verification');
        $attachment = FacilityReport::where('public_id', $result->json('data.id'))->sole()->attachments()->sole();
        Storage::disk('local')->assertExists($attachment->storage_path);
        $this->assertSame($reporter->id, $attachment->uploaded_by_user_id);
    }

    private function user(string $role = 'student'): User
    {
        return User::create(['login_id' => 'UJI-'.Str::random(8), 'name' => 'Akun sintetis', 'password' => 'uji-terisolasi', 'role' => $role, 'is_active' => true]);
    }

    private function signIn(User $student): void
    {
        $this->actingAs($student, 'student')->withSession([StudentSessionController::SESSION_KEY => true, '_token' => 'csrf-uji']);
    }

    private function formToken(): string
    {
        return $this->get(self::FORM)->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertDontSee('Kategori nonaktif uji')->viewData('token');
    }

    private function payload(string $token): array
    {
        return ['_token' => 'csrf-uji', '_submission' => $token, 'report_category_id' => 1,
            'title' => 'Lampu area sintetis padam', 'description' => 'Lampu tidak menyala saat tombol ditekan.', 'location_detail' => 'Koridor sintetis lantai dasar'];
    }
}
