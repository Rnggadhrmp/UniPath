<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CampusAssistantTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        StudentSessionTest::createAccountSchema();
        StudentClassroomTest::createClassroomSchema();
        $this->artisan('migrate', ['--path' => [
            'database/migrations/2026_11_30_000000_create_events_table.php',
        ]])->assertSuccessful();
    }

    public function test_guest_can_search_public_location_but_not_recommend_rooms(): void
    {
        $this->building('QA-PUBLIK', 'Gedung Uji Publik');
        $this->building('QA-DRAF', 'Gedung Uji Privat', 'draft');

        $this->get('/asisten?mode=ruang')->assertOk()->assertSee('Masuk mahasiswa')->assertDontSee('Jumlah peserta');
        $this->post('/asisten/lokasi', ['q' => 'Gedung Uji'])->assertOk()
            ->assertSee('Gedung Uji Publik')->assertSee(route('portal.locations.show', 'QA-PUBLIK'))
            ->assertDontSee('Gedung Uji Privat');
        $this->post('/asisten/ruang')->assertRedirect(route('portal.login'));
        $this->actingAs(new User(['role' => 'admin']), 'web')->post('/asisten/ruang')->assertForbidden();
    }

    public function test_agenda_uses_wib_day_and_only_displays_published_content_escaped(): void
    {
        $data = [
            'category' => 'seminar',
            'description' => 'Deskripsi fixture',
            'organizer' => 'Penyelenggara fixture',
            'starts_at' => '2026-12-06 17:10:00',
            'ends_at' => '2026-12-06 18:10:00',
            'location' => 'Lokasi uji',
        ];
        $event = Event::create($data + ['title' => 'Agenda Uji <script>alert(1)</script>', 'status' => 'published']);
        Event::create($data + ['title' => 'Agenda Uji Draf', 'status' => 'draft']);

        $this->post('/asisten/agenda', ['q' => 'Agenda Uji', 'date' => '2026-12-07'])->assertOk()
            ->assertSee($event->title)->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('07/12/2026 00:10')->assertSee(route('portal.events.show', $event->public_id))
            ->assertDontSee('Agenda Uji Draf');
        $this->post('/asisten/agenda', ['q' => 'Agenda Uji', 'date' => '2026-12-06'])->assertOk()
            ->assertSee('Tidak ada agenda terbit yang cocok');
    }

    public function test_room_recommendation_checks_capacity_conflict_and_coverage(): void
    {
        $this->studentSession();
        $building = $this->building('QA-KELAS', 'Gedung Uji Kelas');
        $floor = DB::table('floors')->insertGetId(['building_id' => $building, 'floor_number' => 1, 'label' => 'Lantai Uji', 'is_active' => true]);
        foreach ([['UJI-KECIL', 10], ['UJI-SESUAI', 24], ['UJI-TANPA-JADWAL', 40]] as [$code, $capacity]) {
            $room = DB::table('rooms')->insertGetId(['floor_id' => $floor, 'code' => $code, 'name' => $code, 'capacity' => $capacity, 'is_active' => true]);
            if ($code !== 'UJI-TANPA-JADWAL') {
                DB::table('class_schedules')->insert(['room_id' => $room, 'academic_period_id' => 1, 'day_of_week' => 1]);
            }
        }
        $filters = ['date' => '2026-12-07', 'min_capacity' => 20, 'duration' => 60];
        $this->post('/asisten/ruang', $filters + ['start_time' => '10:30'])->assertOk()
            ->assertSee('UJI-SESUAI')->assertDontSee('UJI-KECIL')->assertDontSee('UJI-TANPA-JADWAL')
            ->assertSee('Kelengkapan jadwal belum terverifikasi')->assertSee('end_time=11%3A30');
        $this->post('/asisten/ruang', $filters + ['start_time' => '09:00'])->assertOk()
            ->assertSee('Tidak ada kandidat bebas bentrok')->assertDontSee('UJI-SESUAI');
    }

    public function test_requests_with_unknown_fields_invalid_times_and_ambiguous_duration_are_rejected(): void
    {
        $this->post('/asisten/lokasi', ['q' => ['malformed']])->assertUnprocessable();
        $this->post('/asisten/agenda', ['user_id' => 123])->assertUnprocessable()
            ->assertSee('parameter yang tidak didukung');
        $this->studentSession();
        $this->post('/asisten/ruang')->assertUnprocessable();
        $filters = ['date' => '2026-12-07', 'min_capacity' => 20, 'start_time' => '23:30'];
        $this->post('/asisten/ruang', $filters + ['duration' => 60])->assertUnprocessable()
            ->assertSee('hari yang sama dalam WIB');
        $this->post('/asisten/ruang', $filters + ['duration' => 10, 'end_time' => '23:40'])->assertUnprocessable()
            ->assertSee('Pilih jam selesai atau durasi saja');
    }

    public function test_public_search_is_rate_limited(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->post('/asisten/lokasi', ['q' => 'Tidak ditemukan'])->assertOk();
        }
        $this->post('/asisten/lokasi', ['q' => 'Tidak ditemukan'])->assertTooManyRequests();
    }

    private function studentSession(): void
    {
        $student = new User(['role' => 'student', 'is_active' => true, 'name' => 'Mahasiswa Uji']);
        $student->id = 1;
        $this->actingAs($student, 'web')->withSession([StudentSessionController::SESSION_KEY => true]);
    }

    private function building(string $code, string $name, string $status = 'published'): int
    {
        return DB::table('buildings')->insertGetId([
            'code' => $code, 'name' => $name, 'status' => $status, 'latitude' => 0, 'longitude' => 0,
            'published_at' => now(), 'coordinates_verified_at' => now(),
        ]);
    }
}
