<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class StudentReservationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        StudentSessionTest::createAccountSchema();
        self::createReservationSchema();
    }

    public static function createReservationSchema(): void
    {
        PortalLocationsTest::createDirectorySchema();
        Schema::table('rooms', function (Blueprint $table): void {
            $table->string('room_type')->default('classroom');
            $table->string('operational_status')->default('open');
        });
        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('room_id');
            $table->string('purpose')->default('study_group');
            $table->string('status')->default('pending');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedBigInteger('cancelled_by_user_id')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });
        Schema::create('reservation_decisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reservation_id');
            $table->unsignedBigInteger('actor_id');
            $table->string('status');
            $table->string('reason')->nullable();
            $table->boolean('coverage_acknowledged')->default(false);
        });
    }

    public function test_guest_and_admin_access_are_rejected_and_admin_stays_signed_in(): void
    {
        $paths = [route('portal.reservations.index'), route('portal.reservations.show', 1)];
        foreach ($paths as $path) {
            $this->get($path)->assertRedirect(route('portal.login'))
                ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store');
        }
        $this->get('/masuk')->assertOk()->assertDontSee(route('portal.reservations.index'));

        $admin = $this->user('UJI-ADMIN', 'admin');
        $this->actingAs($admin, 'admin');
        foreach ($paths as $path) {
            $this->get($path)->assertRedirect(route('portal.login'))->assertDontSee('Panel Admin')
                ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
                ->assertDontSee(route('portal.reservations.index'));
        }
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
    }

    #[DataProvider('invalidAccountChanges')]
    public function test_invalid_student_sessions_are_revoked(array $change): void
    {
        $student = $this->user('UJI-A');
        $id = $this->reservation($student, $this->room());
        $this->login($student);
        $sessionId = session()->getId();
        DB::table('users')->where('id', $student->id)->update($change);
        Auth::forgetGuards();

        $this->withCookie(config('session.cookie').'_student', $sessionId)->get(route('portal.reservations.show', $id))
            ->assertForbidden()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertDontSee('Reservasi #'.$id)->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertGuest('student');
    }

    public static function invalidAccountChanges(): array
    {
        return StudentClassroomTest::invalidAccountChanges();
    }

    public function test_ownership_scopes_listing_pagination_and_detail_for_each_student(): void
    {
        $a = $this->user('UJI-A');
        $b = $this->user('UJI-B');
        $room = $this->room();
        $own = [];
        for ($i = 1; $i <= 9; $i++) {
            $own[] = $this->reservation($a, $room);
        }
        $foreign = $this->reservation($b, $room, ['id' => 812]);
        $spoof = ['user_id' => $b->id, 'requester_id' => $b->id];
        $this->login($a);
        $url = fn (int $id) => route('portal.reservations.show', $id);

        $this->get(route('portal.reservations.index', $spoof))->assertOk()
            ->assertSeeInOrder(array_map($url, array_reverse(array_slice($own, 1))))
            ->assertSee('Berikutnya')->assertDontSee($url($foreign))->assertDontSee($url($own[0]).'"', false);
        $this->get(route('portal.reservations.index', ['page' => 2] + $spoof))->assertOk()
            ->assertSee($url($own[0]))->assertSee('Sebelumnya')->assertDontSee($url($foreign));
        $this->get(route('portal.reservations.show', ['reference' => $own[0]] + $spoof))->assertOk();

        $denied = $this->get(route('portal.reservations.show', ['reference' => $foreign] + $spoof))->assertNotFound();
        foreach (['987', '812abcd', '0812', '+812', '18446744073709551616'] as $reference) {
            $missing = $this->get(route('portal.reservations.show', $reference))->assertNotFound()
                ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
                ->assertDontSee('Reservasi #812');
            $this->assertSame($denied->getContent(), $missing->getContent());
        }

        $this->post('/keluar')->assertRedirect();
        $this->login($b);
        $this->get(route('portal.reservations.index'))->assertOk()->assertSee($url($foreign))->assertDontSee($url($own[0]).'"', false);
        $this->get($url($foreign))->assertOk()->assertSee('Reservasi #812');
        $this->get($url($own[0]))->assertNotFound();
    }

    public function test_labels_wib_dates_escaping_and_private_field_allowlist(): void
    {
        $student = $this->user('UJI-A');
        $roomName = '<script>ruang uji</script>';
        $room = $this->room($roomName);
        $id = $this->reservation($student, $room, [
            'status' => 'confirmed', 'purpose' => 'replacement_class',
            'starts_at' => '2026-12-02 18:00:00', 'ends_at' => '2026-12-02 20:00:00',
            'updated_at' => '2026-12-02 10:15:00', 'cancelled_by_user_id' => 891234,
            'cancellation_reason' => 'ALASAN-PEMBATALAN-RAHASIA',
        ]);
        foreach (['pending', 'reviewing', 'rejected', 'cancelled'] as $status) {
            $this->reservation($student, $room, ['status' => $status]);
        }
        $unknownPurpose = $this->reservation($student, $room, ['purpose' => '<script>tujuan uji</script>']);
        DB::table('reservation_decisions')->insert([
            'reservation_id' => $id, 'actor_id' => 891234, 'status' => 'confirmed', 'reason' => 'CATATAN-KEPUTUSAN-INTERNAL',
        ]);
        $this->login($student);
        $tables = ['reservations', 'reservation_decisions'];
        $snapshot = fn () => array_map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson(), $tables);
        $before = $snapshot();

        $list = $this->get(route('portal.reservations.index'))->assertOk()
            ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Diajukan')->assertSee('Ditinjau')->assertSee('Disetujui')->assertSee('Ditolak')->assertSee('Dibatalkan');
        $detail = $this->get(route('portal.reservations.show', $id))->assertOk()
            ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Kelas pengganti')->assertSee('Disetujui')
            ->assertSee('3 Desember 2026, 01.00')->assertSee('03.00</time> WIB', false)
            ->assertSee('2 Desember 2026, 08.00 WIB')->assertSee('2 Desember 2026, 17.15 WIB');
        foreach ([$list, $detail] as $response) {
            $response->assertSee($roomName)->assertDontSee($roomName, false)->assertSee('Gedung uji publik')
                ->assertDontSee('CATATAN-KEPUTUSAN-INTERNAL')->assertDontSee('ALASAN-PEMBATALAN-RAHASIA')
                ->assertDontSee('891234')->assertDontSee('coverage_acknowledged')->assertDontSee('CATATAN-RUANG-INTERNAL');
        }
        $this->get(route('portal.reservations.show', $unknownPurpose))->assertOk()
            ->assertDontSee('Tujuan pengajuan')->assertDontSee('tujuan uji');
        $this->assertSame($before, $snapshot());
    }

    public function test_missing_or_restricted_locations_do_not_leak_even_on_owned_records(): void
    {
        $student = $this->user('UJI-A');
        $draft = $this->room('RUANG-TERSEMBUNYI', ['status' => 'draft', 'name' => 'GEDUNG-TERSEMBUNYI']);
        $archived = $this->room('RUANG-ARSIP', ['code' => 'SIM-QA', 'name' => 'GEDUNG-ARSIP']);
        $inactive = $this->room('RUANG-NONAKTIF', roomFields: ['is_active' => false]);
        $deleted = $this->room('RUANG-DIHAPUS', roomFields: ['deleted_at' => '2026-12-02 00:00:00']);
        $inactiveFloor = $this->room('LANTAI-NONAKTIF', floorFields: ['is_active' => false]);
        $rooms = [$draft, $archived, $inactive, $deleted, $inactiveFloor, 90001];
        $ids = array_map(fn ($room) => $this->reservation($student, $room), $rooms);
        $this->login($student);

        $paths = [route('portal.reservations.index'), ...array_map(fn ($id) => route('portal.reservations.show', $id), $ids)];
        foreach ($paths as $path) {
            $this->get($path)->assertOk()->assertSee('Informasi lokasi tidak tersedia.')
                ->assertDontSee('RUANG-TERSEMBUNYI')->assertDontSee('GEDUNG-TERSEMBUNYI')
                ->assertDontSee('RUANG-ARSIP')->assertDontSee('GEDUNG-ARSIP')->assertDontSee('RUANG-NONAKTIF')
                ->assertDontSee('RUANG-DIHAPUS')->assertDontSee('LANTAI-NONAKTIF')->assertDontSee('90001');
        }
    }

    public function test_empty_history_and_database_errors_return_private_safe_responses(): void
    {
        $this->login($this->user('UJI-A'));
        $this->get(route('portal.reservations.index'))->assertOk()->assertSee('Anda belum pernah mengajukan reservasi ruangan.');

        Schema::drop('reservations');
        foreach ([route('portal.reservations.index'), route('portal.reservations.show', 1)] as $path) {
            $this->get($path)->assertServiceUnavailable()->assertSee('Riwayat reservasi belum bisa dimuat')
                ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
                ->assertDontSee('SQLSTATE');
        }
    }

    public function test_listing_batches_location_queries(): void
    {
        $student = $this->user('UJI-A');
        for ($i = 1; $i <= 8; $i++) {
            $this->reservation($student, $this->room('Ruang uji '.$i));
        }
        $this->login($student);
        $queries = [];
        DB::listen(function (QueryExecuted $event) use (&$queries): void {
            if (preg_match('/\bfrom "(reservations|rooms|floors|buildings)"/', $event->sql, $matches)) {
                $queries[] = $matches[1];
            }
        });

        $this->get(route('portal.reservations.index'))->assertOk()->assertSee('Ruang uji 1')->assertSee('Ruang uji 8');
        $this->assertSame(['reservations', 'rooms', 'floors', 'buildings'], $queries);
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

    private function room(string $name = 'Ruang uji publik', array $buildingFields = [], array $roomFields = [], array $floorFields = []): int
    {
        $building = DB::table('buildings')->insertGetId($buildingFields + [
            'code' => 'QA-'.(DB::table('buildings')->count() + 1), 'name' => 'Gedung uji publik', 'status' => 'published',
            'latitude' => 0, 'longitude' => 0, 'coordinates_verified_at' => now(), 'published_at' => now(),
        ]);
        $floor = DB::table('floors')->insertGetId($floorFields + [
            'building_id' => $building, 'floor_number' => 1, 'label' => 'Lantai uji', 'is_active' => true,
        ]);

        return DB::table('rooms')->insertGetId($roomFields + [
            'floor_id' => $floor, 'name' => $name, 'code' => 'QA-R', 'is_active' => true, 'description' => 'CATATAN-RUANG-INTERNAL',
        ]);
    }

    private function reservation(User $student, int $room, array $fields = []): int
    {
        return DB::table('reservations')->insertGetId($fields + [
            'user_id' => $student->id, 'room_id' => $room,
            'starts_at' => '2026-12-04 01:00:00', 'ends_at' => '2026-12-04 02:00:00',
            'created_at' => '2026-12-02 01:00:00', 'updated_at' => '2026-12-02 01:00:00',
        ]);
    }
}
