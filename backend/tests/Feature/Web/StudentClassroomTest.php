<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudentClassroomTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        StudentSessionTest::createAccountSchema();
        self::createClassroomSchema();
    }

    public static function createClassroomSchema(): void
    {
        PortalLocationsTest::createDirectorySchema();
        Schema::table('rooms', function (Blueprint $table): void {
            $table->string('room_type')->default('classroom');
            $table->string('operational_status')->default('open');
            $table->integer('capacity')->default(30);
        });
        Schema::table('buildings', fn (Blueprint $table) => $table->json('operating_hours_json')->nullable());
        Schema::create('room_policies', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('room_id')->unique();
            $table->boolean('reservable')->default(false);
            $table->json('allowed_purposes');
            $table->unsignedSmallInteger('max_active_per_user')->nullable();
            $table->unsignedSmallInteger('max_duration_minutes')->nullable();
            $table->unsignedSmallInteger('advance_days')->nullable();
            $table->unsignedSmallInteger('buffer_minutes')->default(0);
        });
        Schema::create('academic_periods', function (Blueprint $table): void {
            $table->id();
            $table->date('start_date');
            $table->date('end_date');
        });
        Schema::create('class_schedules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('room_id');
            $table->unsignedBigInteger('academic_period_id');
            $table->unsignedBigInteger('lecturer_profile_id')->nullable();
            $table->smallInteger('day_of_week')->default(4);
            $table->time('start_time')->default('09:00:00');
            $table->time('end_time')->default('10:00:00');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('schedule_exceptions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('class_schedule_id');
            $table->date('occurrence_date');
            $table->string('action');
            $table->unsignedBigInteger('replacement_room_id')->nullable();
            $table->date('replacement_date')->nullable();
            $table->time('replacement_start_time')->nullable();
            $table->time('replacement_end_time')->nullable();
        });
        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('room_id');
            $table->unsignedBigInteger('user_id');
            $table->string('status');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
        });
        Schema::create('room_closures', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('room_id');
            $table->string('reason')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->boolean('is_active')->default(true);
        });
        DB::table('academic_periods')->insert(['id' => 1, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31']);
    }

    public function test_guest_admin_and_student_without_portal_origin_are_denied(): void
    {
        $this->get('/cari-ruang')->assertRedirect(route('portal.login'))->assertHeaderContains('Cache-Control', 'no-store');
        $loginPage = $this->get('/masuk')->assertOk()->getContent();
        $this->assertStringNotContainsString(route('portal.classrooms.index'), Str::before($loginPage, '<footer'));
        $this->assertStringContainsString(route('portal.classrooms.index'), Str::after($loginPage, '<footer'));
        $admin = $this->user('admin');
        $this->actingAs($admin, 'admin')->get('/cari-ruang')
            ->assertRedirect(route('portal.login'))->assertHeaderContains('Cache-Control', 'no-store')->assertDontSee('Panel Admin');
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
        $student = $this->user();
        $this->actingAs($student, 'student')->get('/cari-ruang')->assertForbidden();
        $this->assertAuthenticatedAs($student, 'student');
    }

    #[DataProvider('invalidAccountChanges')]
    public function test_invalid_student_sessions_are_revoked_on_the_next_private_request(array $change): void
    {
        $student = $this->user();
        $this->get('/masuk');
        $this->post('/masuk', ['login_id' => $student->login_id, 'password' => 'sandi-uji-terisolasi'])
            ->assertRedirect(route('portal.account'));
        $sessionId = session()->getId();
        DB::table('users')->where('id', $student->id)->update($change);
        Auth::forgetGuards();

        $this->withCookie(config('session.cookie').'_student', $sessionId)->get('/cari-ruang')
            ->assertForbidden()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSessionMissing(StudentSessionController::SESSION_KEY)->assertDontSee('Cari Ruang Tersedia');
        $this->assertGuest('student');
        $this->assertNotSame($sessionId, session()->getId());
    }

    public static function invalidAccountChanges(): array
    {
        return [
            'nonaktif' => [['is_active' => false]],
            'berubah peran' => [['role' => 'admin']],
            'dihapus' => [['deleted_at' => '2026-12-03 01:00:00']],
        ];
    }

    public function test_initial_page_and_invalid_filters_have_distinct_private_responses(): void
    {
        $this->startStudentSession();
        $this->get('/cari-ruang')->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Pilih tanggal dan rentang waktu')->assertDontSee('aria-label="Hapus filter ruang"', false);
        $draft = $this->building('UJI-DRAF', ['status' => 'draft']);
        $this->get($this->searchUrl(['date' => '2026-02-30', 'end_time' => '07:00', 'min_capacity' => 0, 'building_id' => $draft]))
            ->assertUnprocessable()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Format tanggal atau waktu tidak sesuai.')
            ->assertSee('Waktu selesai harus setelah waktu mulai.')
            ->assertSee('Nilai filter minimal satu.')
            ->assertSee('Pilih gedung dari daftar lokasi publik.')
            ->assertSee('data-portal-form-error', false)
            ->assertSee('href="'.route('portal.classrooms.index').'" aria-label="Hapus filter ruang"', false)
            ->assertSee('href="#ruang-end_time"', false)
            ->assertSee('aria-invalid="true" aria-describedby="ruang-error-end_time"', false)
            ->assertDontSee('UJI-DRAF');
        $this->get($this->searchUrl(['start_time' => '25:00', 'min_capacity' => 65536]))
            ->assertUnprocessable()->assertSee('Nilai filter terlalu besar.');
    }

    public function test_conflicts_exceptions_and_wib_conversion_filter_the_candidates_without_exposing_identities(): void
    {
        $this->startStudentSession();
        $building = $this->building('UJI-PUBLIK');
        $regular = $this->room($building, 'UJI-BENTROK-KELAS');
        $cancelled = $this->room($building, 'UJI-PEMBATALAN-KELAS');
        $moved = $this->room($building, 'UJI-ASAL-DIPINDAH');
        $replacementRoom = $this->room($building, 'UJI-TUJUAN-PENGGANTI');
        $reserved = $this->room($building, 'UJI-RESERVASI');
        $pending = $this->room($building, 'UJI-MASIH-PENDING');
        $boundary = $this->room($building, 'UJI-BATAS-INTERVAL');
        $closed = $this->room($building, 'UJI-DITUTUP');
        foreach ([$replacementRoom, $reserved, $pending, $boundary, $closed] as $room) {
            $this->schedule($room);
        }
        $this->schedule($regular, ['lecturer_profile_id' => 998771, 'start_time' => '08:00:00']);
        $cancelId = $this->schedule($cancelled, ['start_time' => '08:00:00']);
        $moveId = $this->schedule($moved, ['start_time' => '08:00:00']);
        DB::table('schedule_exceptions')->insert(['class_schedule_id' => $cancelId, 'occurrence_date' => '2026-12-03', 'action' => 'cancel']);
        DB::table('schedule_exceptions')->insert([
            'class_schedule_id' => $moveId, 'occurrence_date' => '2026-12-03', 'action' => 'replace',
            'replacement_room_id' => $replacementRoom, 'replacement_date' => '2026-12-03',
            'replacement_start_time' => '08:00:00', 'replacement_end_time' => '09:00:00',
        ]);
        foreach ([$reserved => 'confirmed', $pending => 'pending', $boundary => 'confirmed'] as $room => $status) {
            DB::table('reservations')->insert([
                'room_id' => $room, 'user_id' => 887712, 'status' => $status,
                'starts_at' => $room === $boundary ? '2026-12-03 00:00:00' : '2026-12-03 01:00:00',
                'ends_at' => $room === $boundary ? '2026-12-03 01:00:00' : '2026-12-03 02:00:00',
            ]);
        }
        DB::table('room_closures')->insert([
            'room_id' => $closed, 'starts_at' => '2026-12-03 01:00:00', 'ends_at' => '2026-12-03 02:00:00',
            'is_active' => true, 'reason' => 'UJI-CATATAN-PRIVAT',
        ]);

        $this->get($this->searchUrl(['min_capacity' => 30, 'building_id' => $building]))
            ->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Tidak ada jadwal tercatat pada rentang ini')
            ->assertSee('UJI-PEMBATALAN-KELAS')->assertSee('UJI-ASAL-DIPINDAH')
            ->assertSee('UJI-MASIH-PENDING')->assertSee('UJI-BATAS-INTERVAL')
            ->assertDontSee('UJI-BENTROK-KELAS')->assertDontSee('UJI-TUJUAN-PENGGANTI')
            ->assertDontSee('UJI-RESERVASI')->assertDontSee('UJI-DITUTUP')
            ->assertDontSee('998771')->assertDontSee('887712')->assertDontSee('UJI-CATATAN-PRIVAT');
    }

    public function test_eligibility_and_schedule_coverage_distinguish_no_data_and_no_matches(): void
    {
        $this->startStudentSession();
        $public = $this->building('UJI-GEDUNG-TERBIT');
        $draft = $this->building('UJI-GEDUNG-BELUM-TERBIT', ['status' => 'draft']);
        $eligible = $this->room($public, 'UJI-ADA-JADWAL');
        $this->room($public, 'UJI-TANPA-JADWAL');
        $inactive = $this->room($public, 'UJI-RUANG-NONAKTIF', ['is_active' => false]);
        $unpublished = $this->room($draft, 'UJI-RUANG-DRAF');
        foreach ([$inactive, $unpublished] as $room) {
            $this->schedule($room);
        }

        $this->get($this->searchUrl())->assertOk()->assertSee('Data jadwal untuk periode ini belum tersedia.')
            ->assertSee('0 dari 2')->assertDontSee('UJI-RUANG-DRAF')->assertDontSee('UJI-RUANG-NONAKTIF')
            ->assertSee('href="'.route('portal.classrooms.index').'" aria-label="Hapus filter ruang"', false);
        $schedule = $this->schedule($eligible, ['start_time' => '08:00:00']);
        $this->get($this->searchUrl())->assertOk()->assertSee('1 dari 2')
            ->assertSee('Tidak ada kandidat bebas bentrok')->assertDontSee('UJI-TANPA-JADWAL');
        DB::table('class_schedules')->where('id', $schedule)->update(['start_time' => '09:00:00']);
        $this->get($this->searchUrl())->assertOk()->assertSee('UJI-ADA-JADWAL')->assertDontSee('UJI-TANPA-JADWAL');
        $this->get($this->searchUrl(['min_capacity' => 31]))
            ->assertOk()->assertSee('Belum ada ruang kelas publik yang memenuhi filter.');
    }

    public function test_query_failure_returns_a_private_error_without_sql(): void
    {
        $this->startStudentSession();
        Schema::drop('class_schedules');
        $this->get($this->searchUrl())->assertServiceUnavailable()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Data ruang belum bisa dimuat.')->assertDontSee('SQLSTATE');
    }

    public function test_mobile_availability_keeps_its_validation_envelope_and_response_fields(): void
    {
        $uri = '/api/v1/rooms/availability';
        $this->getJson($uri)->assertUnauthorized();
        Sanctum::actingAs($this->user());
        $this->getJson($uri.'?date=tidak-valid&start_time=08%3A00&end_time=09%3A00')
            ->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED')
            ->assertJsonPath('errors.date.0', 'Format tanggal atau waktu tidak sesuai.');
        $this->getJson($uri.'?date=2026-12-03&start_time=08%3A00&end_time=09%3A00&timezone=Asia%2FJakarta')
            ->assertOk()->assertJsonPath('timezone', 'Asia/Jakarta')->assertJsonPath('coverage.eligible', 0)
            ->assertJsonPath('coverage.with_schedule', 0)->assertJsonPath('coverage.completeness_verified', false)
            ->assertJsonCount(0, 'data');
    }

    private function startStudentSession(): void
    {
        $this->actingAs($this->user(), 'student')->withSession([StudentSessionController::SESSION_KEY => true]);
    }

    private function user(string $role = 'student'): User
    {
        return User::create([
            'role' => $role, 'login_id' => 'UJI-'.strtoupper($role), 'name' => 'Akun fixture',
            'is_active' => true, 'password' => 'sandi-uji-terisolasi',
        ]);
    }

    private function building(string $name, array $attributes = []): int
    {
        return DB::table('buildings')->insertGetId($attributes + [
            'code' => $name, 'name' => $name, 'status' => 'published', 'published_at' => now(),
            'coordinates_verified_at' => now(), 'latitude' => 0, 'longitude' => 0,
        ]);
    }

    private function room(int $building, string $name, array $attributes = []): int
    {
        $floor = DB::table('floors')->insertGetId(['building_id' => $building, 'floor_number' => 1, 'label' => 'Lantai uji', 'is_active' => true]);

        return DB::table('rooms')->insertGetId($attributes + ['floor_id' => $floor, 'name' => $name, 'code' => $name, 'is_active' => true]);
    }

    private function schedule(int $room, array $attributes = []): int
    {
        return DB::table('class_schedules')->insertGetId($attributes + ['room_id' => $room, 'academic_period_id' => 1]);
    }

    private function searchUrl(array $filters = []): string
    {
        return route('portal.classrooms.index', $filters + ['date' => '2026-12-03', 'start_time' => '08:00', 'end_time' => '09:00']);
    }
}
