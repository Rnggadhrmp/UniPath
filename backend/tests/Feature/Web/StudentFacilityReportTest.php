<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class StudentFacilityReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        StudentSessionTest::createAccountSchema();
        self::createReportSchema();
    }

    public static function createReportSchema(): void
    {
        Schema::create('report_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        Schema::create('facility_reports', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->unsignedBigInteger('reporter_user_id');
            $table->unsignedBigInteger('report_category_id');
            $table->unsignedBigInteger('building_id')->nullable();
            $table->unsignedBigInteger('verified_by_user_id')->nullable();
            $table->string('status');
            $table->string('title');
            $table->text('description');
            $table->string('location_detail')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
        });
        Schema::create('report_attachments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('facility_report_id');
            $table->string('storage_path');
        });
        Schema::create('report_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('facility_report_id');
            $table->text('note');
        });

        DB::table('report_categories')->insert(['id' => 1, 'name' => 'Kategori uji']);
    }

    public function test_guests_and_admin_cannot_access_either_route_and_admin_session_remains_valid(): void
    {
        $paths = [route('portal.reports.index'), route('portal.reports.show', (string) Str::uuid())];
        foreach ($paths as $path) {
            $this->get($path)->assertRedirect(route('portal.login'))->assertHeaderContains('Cache-Control', 'no-store');
        }
        $this->get('/masuk')->assertOk()->assertDontSee(route('portal.reports.index'));

        $admin = $this->user('UJI-ADMIN', 'admin');
        $this->actingAs($admin, 'admin');
        foreach ($paths as $path) {
            $this->get($path)->assertRedirect(route('portal.login'))->assertHeaderContains('Cache-Control', 'no-store')
                ->assertDontSee('Panel Admin')->assertDontSee(route('portal.reports.index'));
        }
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
    }

    #[DataProvider('invalidAccountChanges')]
    public function test_invalid_students_lose_private_access(array $change): void
    {
        $student = $this->user('UJI-A');
        $report = $this->report($student, 'Laporan uji');
        $this->login($student);
        $sessionId = session()->getId();
        DB::table('users')->where('id', $student->id)->update($change);
        Auth::forgetGuards();

        $this->withCookie(config('session.cookie').'_student', $sessionId)
            ->get(route('portal.reports.show', $report['public_id']))->assertForbidden()
            ->assertHeaderContains('Cache-Control', 'no-store')->assertDontSee('Laporan uji')
            ->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertGuest('student');
    }

    public static function invalidAccountChanges(): array
    {
        return StudentClassroomTest::invalidAccountChanges();
    }

    public function test_pagination_and_details_remain_scoped_to_the_authenticated_reporter(): void
    {
        $studentA = $this->user('UJI-A');
        $studentB = $this->user('UJI-B');
        $a = $this->report($studentA, 'Laporan A paling lama', ['created_at' => '2026-12-01 01:00:00']);
        for ($number = 1; $number <= 8; $number++) {
            $this->report($studentA, 'Laporan A urutan '.$number);
        }
        $b = $this->report($studentB, 'Laporan milik B saja');
        $spoofed = ['reporter_user_id' => $studentB->id, 'user_id' => $studentB->id];
        $this->login($studentA);

        $this->get(route('portal.reports.index', $spoofed))->assertOk()
            ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeInOrder(['Laporan A urutan 8', 'Laporan A urutan 7', 'Laporan A urutan 1'])
            ->assertSee('Berikutnya')->assertDontSee($a['title'])->assertDontSee($b['title']);
        $this->get(route('portal.reports.index', ['page' => 2] + $spoofed))->assertOk()
            ->assertSee($a['title'])->assertSee('Sebelumnya')->assertDontSee($b['title'])->assertDontSee('Laporan A urutan 1');
        $this->get(route('portal.reports.show', ['publicId' => $a['public_id']] + $spoofed))->assertOk()->assertSee($a['title']);

        $denied = $this->get(route('portal.reports.show', ['publicId' => $b['public_id']] + $spoofed))
            ->assertNotFound()->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
            ->assertDontSee($b['title'])->assertDontSee($b['public_id']);
        foreach ([(string) Str::uuid(), '2', 'uuid-rusak'] as $identifier) {
            $unknown = $this->get(route('portal.reports.show', $identifier))->assertNotFound();
            $this->assertSame($denied->getContent(), $unknown->getContent());
        }

        $this->post('/keluar')->assertRedirect();
        $this->login($studentB);
        $this->get(route('portal.reports.index'))->assertOk()->assertSee($b['title'])->assertDontSee($a['title']);
        $this->get(route('portal.reports.show', $b['public_id']))->assertOk()->assertSee($b['title']);
        $this->get(route('portal.reports.show', $a['public_id']))->assertNotFound();
    }

    public function test_get_requests_expose_only_student_fields_and_leave_reports_unchanged(): void
    {
        $student = $this->user('UJI-A');
        $report = $this->report($student, 'Lampu tidak menyala', [
            'description' => '<script>markup laporan uji</script>',
            'location_detail' => 'Lokasi dijelaskan pelapor',
            'updated_at' => '2026-12-02 10:15:00',
            'status' => 'in_repair',
            'building_id' => 789321,
            'verified_by_user_id' => 789123,
            'rejection_reason' => 'CATATAN-PENOLAKAN-INTERNAL',
            'resolution_note' => 'CATATAN-PENYELESAIAN-INTERNAL',
        ]);
        $id = DB::table('facility_reports')->where('public_id', $report['public_id'])->value('id');
        DB::table('report_attachments')->insert(['facility_report_id' => $id, 'storage_path' => 'private/laporan/rahasia.png']);
        DB::table('report_status_histories')->insert(['facility_report_id' => $id, 'note' => 'CATATAN-RIWAYAT-INTERNAL']);
        $tables = ['facility_reports', 'report_attachments', 'report_status_histories'];
        $snapshot = fn () => array_map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson(), $tables);
        $before = $snapshot();
        $this->login($student);

        $list = $this->get(route('portal.reports.index'))->assertOk()->assertSee('Diproses')
            ->assertDontSee($report['description'])->assertDontSee($report['location_detail']);
        $detail = $this->get(route('portal.reports.show', $report['public_id']))->assertOk()
            ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee($report['public_id'])->assertSee('Kategori uji')->assertSee('Lampu tidak menyala')
            ->assertSee('Diproses')->assertSee('2 Desember 2026, 08.00 WIB')->assertSee('2 Desember 2026, 17.15 WIB')
            ->assertSee('Lokasi dijelaskan pelapor')->assertSee($report['description'])->assertDontSee($report['description'], false);

        foreach ([$list, $detail] as $response) {
            $response->assertDontSee('CATATAN-PENOLAKAN-INTERNAL')->assertDontSee('CATATAN-PENYELESAIAN-INTERNAL')
                ->assertDontSee('CATATAN-RIWAYAT-INTERNAL')->assertDontSee('private/laporan/rahasia.png')
                ->assertDontSee('789321')->assertDontSee('789123')->assertDontSee('reporter_user_id');
        }
        $this->assertSame($before, $snapshot());
    }

    public function test_student_without_reports_sees_the_empty_state(): void
    {
        $this->report($this->user('UJI-B'), 'Laporan pengguna lain');
        $this->login($this->user('UJI-A'));

        $this->get(route('portal.reports.index'))->assertOk()
            ->assertSee('Anda belum pernah mengirim laporan fasilitas.')
            ->assertDontSee('Laporan pengguna lain')->assertDontSee('Berikutnya');
    }

    private function user(string $loginId, string $role = 'student'): User
    {
        return User::create([
            'login_id' => $loginId, 'name' => 'Akun fixture', 'password' => 'sandi-uji-terisolasi',
            'role' => $role, 'is_active' => true,
        ]);
    }

    private function login(User $student): void
    {
        $this->get('/masuk')->assertOk();
        $this->post('/masuk', ['login_id' => $student->login_id, 'password' => 'sandi-uji-terisolasi'])
            ->assertRedirect(route('portal.account'));
    }

    private function report(User $reporter, string $title, array $attributes = []): array
    {
        $report = $attributes + [
            'public_id' => (string) Str::uuid(),
            'reporter_user_id' => $reporter->id,
            'report_category_id' => 1,
            'status' => 'pending_verification',
            'title' => $title,
            'description' => 'Deskripsi fixture akun sendiri',
            'created_at' => '2026-12-02 01:00:00',
            'updated_at' => '2026-12-02 01:00:00',
        ];
        DB::table('facility_reports')->insert($report);

        return $report;
    }
}
