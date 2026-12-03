<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

    public function test_guest_sees_empty_agenda_and_only_public_links(): void
    {
        $this->get(route('portal.home'))
            ->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Portal layanan kampus FT UNP')
            ->assertSee('Belum ada agenda mendatang yang dipublikasikan.')
            ->assertSee('Khusus aplikasi Android')
            ->assertDontSee('Sesi web aktif')
            ->assertDontSee('Panel Admin');

        $this->get(route('admin.reports.index'))->assertRedirect(route('admin.login'));
        $this->getJson('/api/v1/notifications')->assertUnauthorized();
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
            ->assertDontSee('Penanda draf')
            ->assertDontSee('Penanda lampau');
    }

    public function test_student_session_does_not_expose_identity_or_admin_access(): void
    {
        $student = new User(['role' => 'student', 'is_active' => true, 'email' => 'private@example.test']);

        $this->actingAs($student, 'web')->get(route('portal.home'))
            ->assertOk()
            ->assertSee('Sesi web aktif')
            ->assertDontSee($student->email)
            ->assertDontSee('Panel Admin');

        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_only_active_admin_session_sees_admin_link(): void
    {
        $admin = new User(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin, 'web')->get(route('portal.home'))
            ->assertOk()
            ->assertSee('Panel Admin');

        $admin->is_active = false;
        $this->get(route('portal.home'))->assertDontSee('Panel Admin');
        $this->get(route('admin.dashboard'))->assertForbidden();
    }
}
