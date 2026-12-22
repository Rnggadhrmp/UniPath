<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\User;
use App\Services\InAppNotifications;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('category');
            $table->string('location')->nullable();
            $table->string('status');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
        });
    }

    public function test_guest_sees_empty_agenda_without_account_controls(): void
    {
        $response = $this->get(route('portal.home'))
            ->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeText('Jelajahi kampus. Temukan ruang.')
            ->assertSeeText('Ilustrasi konseptual kampus')
            ->assertSeeText('Simulasi AR — Lab. Multimedia FTK61')
            ->assertDontSeeText('Data simulasi')
            ->assertDontSeeText('Contoh Gedung A, Lantai 2')
            ->assertSee('href="#layanan"', false)
            ->assertSee('href="'.route('portal.locations.index').'">Jelajahi lokasi</a>', false)
            ->assertSee('Belum ada agenda mendatang yang dipublikasikan.')
            ->assertSee('Coba simulasi AR menuju Lab Multimedia FTK61 lewat delapan foto kampus, tanpa tayangan kamera langsung.')
            ->assertDontSee('Sesi web aktif')
            ->assertDontSee('Panel Admin');

        $header = Str::before(Str::after($response->getContent(), '<header class="site-header"'), '</header>');
        $this->assertStringNotContainsString('#layanan', $header);
        $this->assertStringNotContainsString('#android', $header);
        $response->assertSee('id="layanan"', false)->assertSee('id="android"', false);

        $this->get(route('admin.reports.index'))->assertRedirect(route('admin.login'));
        $this->getJson('/api/v1/notifications')->assertUnauthorized();
    }

    public function test_homepage_distinguishes_public_services_from_student_services(): void
    {
        $response = $this->get(route('portal.home'))->assertOk()
            ->assertSeeInOrder(['Lihat layanan', 'Mulai dari sini', 'Tanya UniPath', 'Direktori gedung', 'Barang hilang', 'Khusus mahasiswa', 'Cari ruang kelas', 'Reservasi ruang', 'Lapor fasilitas', 'Kegiatan terdekat', 'Kampus dalam'])
            ->assertSeeText('Layanan dengan akun')
            ->assertSeeText('Masuk ke akun')
            ->assertSeeText('Kedatangan Lab. Multimedia')
            ->assertSeeText('Ajukan Reservasi');

        $services = Str::between($response->getContent(), 'id="layanan"', '<section class="hp-agenda"');

        foreach (['portal.assistant.index', 'portal.login', 'portal.locations.index', 'portal.classrooms.index', 'portal.reports.create', 'portal.lost-found.index', 'portal.reservations.index'] as $route) {
            $this->assertStringContainsString('href="'.route($route).'"', $services);
        }

        foreach (['portal.classrooms.index', 'portal.reports.create', 'portal.reservations.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('portal.login'));
        }
    }

    public function test_android_promotion_and_shared_footer_use_verified_destinations(): void
    {
        $response = $this->get(route('portal.home'))->assertOk()
            ->assertSeeText('Coba UniPath Android')
            ->assertDontSeeText('Informasi ketersediaan')
            ->assertSeeText('UniPath dalam genggamanmu')
            ->assertSeeText('Versi demonstrasi')
            ->assertSeeText('belum dirilis untuk umum')
            ->assertSeeText('Lingkungan server lokal');

        $dialog = Str::between($response->getContent(), '<dialog id="android-demo"', '</dialog>');
        $this->assertStringContainsString('href="'.route('portal.locations.index').'"', $dialog);
        $this->assertStringContainsString('Jelajahi UniPath Web', $dialog);
        $this->assertStringNotContainsString('.apk', $dialog);
        $this->assertStringNotContainsString('Google Play', $dialog);

        $showcase = Str::between($response->getContent(), 'id="android"', '</section>');
        $this->assertSame(8, substr_count($showcase, 'data-light='));
        $this->assertSame(8, substr_count($showcase, 'data-dark='));
        $this->assertSame(1, substr_count($showcase, 'aria-current="true"'));
        $this->assertStringContainsString('2 dari 8 · Simulasi AR — Lab. Multimedia FTK61', $showcase);
        $this->assertStringNotContainsString('Dijkstra', $showcase);
        $this->assertStringNotContainsString('Pusat Layanan Pameran', $showcase);
        $this->assertStringNotContainsString('peta.webp', $showcase);
        foreach (['explorer', 'stairs', 'arrival', 'finder', 'reservation', 'lost', 'agenda', 'assistant'] as $screen) {
            foreach (['light', 'dark'] as $theme) {
                $path = "branding/android-showcase/{$screen}-{$theme}.webp";
                $this->assertFileExists(public_path($path));
                $this->assertStringContainsString($path, $showcase);
            }
        }

        $footer = Str::between($response->getContent(), '<footer class="site-footer">', '</footer>');

        foreach (['portal.locations.index', 'portal.events.index', 'portal.classrooms.index', 'portal.lost-found.index'] as $route) {
            $this->assertStringContainsString('href="'.route($route).'"', $footer);
        }

        foreach (['android', 'layanan'] as $section) {
            $this->assertStringContainsString('href="'.route('portal.home').'#'.$section.'"', $footer);
            $response->assertSee('id="'.$section.'"', false);
        }
    }

    public function test_portal_lists_only_current_published_events_and_escapes_text(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 3)->setTime(0, 0));

        foreach ([
            ['<script>Penanda publik</script>', 'published', '2026-12-03 02:00:00', '2026-12-03 03:00:00'],
            ['Penanda draf', 'draft', '2026-12-03 01:00:00', '2026-12-03 02:00:00'],
            ['Penanda lampau', 'published', '2026-12-02 01:00:00', '2026-12-02 02:00:00'],
        ] as [$title, $status, $start, $end]) {
            DB::table('events')->insert([
                'title' => $title,
                'category' => 'Penanda uji',
                'status' => $status,
                'starts_at' => $start,
                'ends_at' => $end,
            ]);
        }

        $this->get(route('portal.home'))
            ->assertOk()
            ->assertSee('<script>Penanda publik</script>')
            ->assertDontSee('<script>Penanda publik</script>', false)
            ->assertSee('09.00')
            ->assertSee('WIB')
            ->assertSeeText('Penanda uji')
            ->assertSee('href="'.route('portal.events.index').'">Lihat semua agenda', false)
            ->assertSee('href="'.route('portal.locations.index').'">Buka direktori', false)
            ->assertDontSee('Penanda draf')
            ->assertDontSee('Penanda lampau');
    }

    public function test_student_session_does_not_expose_identity_or_admin_access(): void
    {
        $student = new User(['role' => 'student', 'is_active' => true, 'email' => 'private@example.test']);

        $this->actingAs($student, 'student')->get(route('portal.home'))
            ->assertOk()
            ->assertDontSee('Sesi web aktif')
            ->assertDontSee('Layanan mahasiswa')
            ->assertDontSee($student->email)
            ->assertDontSee('Panel Admin');

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_signed_in_header_keeps_single_destination_per_service_and_posts_logout(): void
    {
        StudentSessionTest::createAccountSchema();
        StudentNotificationTest::createNotificationSchema();
        $student = User::create([
            'login_id' => 'NAV-UJI', 'name' => 'Mahasiswa sintetis', 'password' => 'uji-terisolasi',
            'role' => 'student', 'is_active' => true,
        ]);
        DB::table('in_app_notifications')->insert([
            'user_id' => $student->id, 'resource_type' => 'report', 'resource_id' => (string) Str::uuid(),
            'status' => 'verified', 'title' => InAppNotifications::title('report', 'verified'),
            'message' => InAppNotifications::message('report'),
        ]);

        $response = $this->actingAs($student, 'student')->withSession([StudentSessionController::SESSION_KEY => true])
            ->get(route('portal.account'))->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Layanan mahasiswa')->assertSee('Notifikasi, 1 belum dibaca')
            ->assertDontSee('Sesi web aktif')->assertDontSee('Panel Admin');

        $header = Str::before(Str::after($response->getContent(), '<header class="site-header"'), '</header>');
        $this->assertStringNotContainsString('#layanan', $header);
        $this->assertStringNotContainsString('#android', $header);
        foreach (['portal.classrooms.index', 'portal.reports.index', 'portal.reservations.index', 'portal.lost-found.mine',
            'portal.lost-found.claims', 'portal.notifications.index'] as $name) {
            $this->assertSame(1, substr_count($header, 'href="'.route($name).'"'), $name);
        }
        // Logo dan Beranda menuju dashboard, sedangkan menu akun membuka profil.
        $this->assertSame(2, substr_count($header, 'href="'.route('portal.account').'"'));
        $this->assertSame(1, substr_count($header, 'href="'.route('portal.profile.show').'"'));
        $this->assertStringContainsString('aria-controls="portal-navigation" aria-expanded="false"', $header);
        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('portal.account'), '/').'"\s+aria-current="page"/', $header);
        $this->assertStringContainsString('method="post" action="'.route('portal.logout').'"', $header);
        $this->assertStringContainsString('name="_token"', $header);
    }

    public function test_admin_session_uses_public_navigation_and_cannot_access_student_pages(): void
    {
        $admin = new User(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin, 'admin')->get(route('portal.home'))
            ->assertOk()
            ->assertDontSee('Panel Admin')
            ->assertDontSee('Layanan mahasiswa')
            ->assertDontSee('href="'.route('admin.dashboard').'"', false)
            ->assertDontSee('href="'.route('portal.notifications.index').'"', false)
            ->assertSee('href="'.route('portal.login').'"', false)
            ->assertSee('href="'.route('portal.assistant.index').'"', false);

        $this->get(route('portal.account'))->assertRedirect(route('portal.login'));
        $this->get(route('portal.notifications.index'))->assertRedirect(route('portal.login'));
        $this->get(route('portal.assistant.index', ['mode' => 'ruang']))
            ->assertOk()->assertSee('Masuk mahasiswa')->assertDontSee('data-assistant-form', false);

        $admin->is_active = false;
        $this->get(route('portal.home'))->assertDontSee('Panel Admin');
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_lecturer_session_does_not_get_student_or_admin_navigation(): void
    {
        $lecturer = new User(['role' => 'lecturer', 'is_active' => true]);

        $this->actingAs($lecturer, 'student')->get(route('portal.home'))
            ->assertOk()
            ->assertDontSee('Layanan mahasiswa')
            ->assertDontSee('Panel Admin')
            ->assertDontSee('href="'.route('portal.account').'"', false)
            ->assertSee('href="'.route('portal.login').'"', false);

        $this->get(route('portal.account'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }
}
