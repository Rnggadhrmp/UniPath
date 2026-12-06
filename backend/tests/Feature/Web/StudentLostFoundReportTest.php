<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class StudentLostFoundReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        StudentSessionTest::createAccountSchema();
        PortalLostFoundTest::createLostFoundSchema();
        Schema::table('lost_found_claims', function (Blueprint $table): void {
            $table->timestamps();
        });
        Schema::create('lost_found_item_histories', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('lost_found_item_id');
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('note')->nullable();
            $table->dateTime('changed_at');
        });
    }

    public function test_guests_and_admins_are_rejected_without_logging_out_admin(): void
    {
        $paths = [route('portal.lost-found.mine'), route('portal.lost-found.mine.show', (string) Str::uuid())];
        foreach ($paths as $path) {
            $this->get($path)->assertRedirect(route('portal.login'))
                ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store');
        }

        $admin = $this->user('UJI-ADMIN', 'admin');
        $this->actingAs($admin, 'admin');
        foreach ($paths as $path) {
            $this->get($path)->assertRedirect(route('portal.login'))->assertDontSee('Panel Admin')
                ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store');
        }
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
    }

    #[DataProvider('invalidAccountChanges')]
    public function test_disabled_deleted_or_role_changed_students_lose_private_access(array $change): void
    {
        $student = $this->user('UJI-A');
        $report = $this->item($student, 'Laporan privat uji', ['status' => 'submitted']);
        $this->login($student);
        $sessionId = session()->getId();
        DB::table('users')->where('id', $student->id)->update($change);
        Auth::forgetGuards();

        $this->withCookie(config('session.cookie').'_student', $sessionId)
            ->get(route('portal.lost-found.mine.show', $report))->assertForbidden()
            ->assertHeaderContains('Cache-Control', 'no-store')->assertDontSee('Laporan privat uji')
            ->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertGuest('student');
    }

    public static function invalidAccountChanges(): array
    {
        return StudentClassroomTest::invalidAccountChanges();
    }

    public function test_owner_only_scope_covers_both_types_pagination_and_uuid_not_found_equivalence(): void
    {
        $a = $this->user('UJI-A');
        $b = $this->user('UJI-B');
        $own = [];
        for ($number = 1; $number <= 9; $number++) {
            $own[] = $this->item($a, 'Laporan milik A '.$number, ['item_type' => $number % 2 ? 'lost' : 'found']);
        }
        $foreign = $this->item($b, 'Laporan milik B saja', ['status' => 'submitted']);
        $spoof = ['reporter_user_id' => $b->id, 'user_id' => $b->id];
        $this->login($a);
        $url = fn (string $publicId) => route('portal.lost-found.mine.show', $publicId);

        $this->get(route('portal.lost-found.mine', $spoof))->assertOk()
            ->assertSeeInOrder(array_map($url, array_reverse(array_slice($own, 1))))
            ->assertSee('Berikutnya')->assertDontSee($url($foreign))->assertDontSee('Laporan milik B saja');
        $this->get(route('portal.lost-found.mine', ['page' => 2] + $spoof))->assertOk()
            ->assertSee($url($own[0]))->assertSee('Sebelumnya')->assertDontSee($url($foreign));
        $this->get($url($own[0]))->assertOk()->assertSee('Barang hilang');
        $this->get($url($own[1]))->assertOk()->assertSee('Barang temuan');

        $denied = $this->get($url($foreign))->assertNotFound()->assertDontSee('Laporan milik B saja');
        foreach (['bukan-uuid', '1', (string) Str::uuid()] as $identifier) {
            $unknown = $this->get($url($identifier))->assertNotFound()
                ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store');
            $this->assertSame($denied->getContent(), $unknown->getContent());
        }

        $this->post('/keluar')->assertRedirect();
        $this->login($b);
        $this->get(route('portal.lost-found.mine'))->assertOk()->assertSee('Laporan milik B saja')
            ->assertDontSee('Laporan milik A 1');
        $this->get($url($foreign))->assertOk()->assertSee('Laporan milik B saja');
        $this->get($url($own[0]))->assertNotFound();
    }

    public function test_owner_history_shows_existing_statuses_but_hides_claim_moderation_and_private_fields(): void
    {
        $student = $this->user('UJI-A');
        $report = $this->item($student, '<script>judul laporan</script>', [
            'item_type' => 'found', 'category' => 'electronics', 'status' => 'resolved',
            'description' => '<img src=x onerror=alert(1)> deskripsi',
            'location_description' => '<script>lokasi</script>',
            'photo_path' => 'lost-found/items/foto-rahasia.png', 'reviewed_by_user_id' => 980001,
            'rejection_reason' => 'ALASAN-MODERASI-RAHASIA', 'resolution_note' => 'CATATAN-PENYELESAIAN-RAHASIA',
            'updated_at' => '2026-12-03 10:15:00',
        ]);
        $id = DB::table('lost_found_items')->where('public_id', $report)->value('id');
        $claim = DB::table('lost_found_claims')->insertGetId([
            'lost_found_item_id' => $id, 'public_id' => (string) Str::uuid(), 'claimant_user_id' => 980002,
            'status' => 'approved', 'evidence_description' => 'BUKTI-KEPEMILIKAN-RAHASIA',
            'evidence_photo_path' => 'lost-found/claim-evidence/bukti-rahasia.png',
            'created_at' => '2026-12-03 10:00:00', 'updated_at' => '2026-12-03 10:00:00',
        ]);
        DB::table('lost_found_item_histories')->insert([
            'lost_found_item_id' => $id, 'actor_user_id' => 980001, 'from_status' => 'published',
            'to_status' => 'resolved', 'note' => 'CATATAN-HISTORY-RAHASIA', 'changed_at' => '2026-12-03 10:00:00',
        ]);
        $this->login($student);
        $tables = ['lost_found_items', 'lost_found_claims', 'lost_found_item_histories'];
        $snapshot = fn () => array_map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson(), $tables);
        $before = $snapshot();
        $list = $this->get(route('portal.lost-found.mine'))->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Barang temuan')->assertSee('Elektronik')->assertSee('Dikonfirmasi telah diserahkan');
        $detail = $this->get(route('portal.lost-found.mine.show', $report))->assertOk()
            ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee(e('<script>judul laporan</script>'), false)->assertSee(e('<script>lokasi</script>'), false)
            ->assertSee(e('<img src=x onerror=alert(1)> deskripsi'), false)
            ->assertSee('3 Desember 2026, 08.00 WIB')->assertSee('3 Desember 2026, 17.15 WIB')
            ->assertDontSee('<script>lokasi</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('privateImage');

        foreach ([$list, $detail] as $response) {
            $response->assertDontSee('<script>judul laporan</script>', false)->assertDontSee('980001')->assertDontSee('980002')
                ->assertDontSee('ALASAN-MODERASI-RAHASIA')->assertDontSee('CATATAN-PENYELESAIAN-RAHASIA')
                ->assertDontSee('CATATAN-HISTORY-RAHASIA')->assertDontSee('BUKTI-KEPEMILIKAN-RAHASIA')
                ->assertDontSee('foto-rahasia.png')->assertDontSee('bukti-rahasia.png')
                ->assertDontSee('lost_found_claims');
        }
        $this->get('/barang-hilang')->assertOk()->assertDontSee('judul laporan')
            ->assertDontSee('Laporan privat uji');
        $this->assertSame($before, $snapshot());
    }

    public function test_private_history_keeps_nonpublic_and_approved_claim_items_available_only_to_owner(): void
    {
        $owner = $this->user('UJI-A');
        $private = $this->item($owner, 'Laporan sudah dimoderasi', ['status' => 'rejected']);
        $public = $this->item($owner, 'Laporan temuan sudah disetujui klaim', ['item_type' => 'found']);
        DB::table('lost_found_claims')->insert([
            'lost_found_item_id' => DB::table('lost_found_items')->where('public_id', $public)->value('id'),
            'status' => 'approved',
        ]);
        $this->login($owner);
        $this->get(route('portal.lost-found.mine'))->assertOk()
            ->assertSee('Laporan sudah dimoderasi')->assertSee('Laporan temuan sudah disetujui klaim');
        $this->get(route('portal.lost-found.mine.show', $private))->assertOk();
        $this->get(route('portal.lost-found.mine.show', $public))->assertOk();
        $this->get('/barang-hilang')->assertOk()->assertDontSee('Laporan sudah dimoderasi')
            ->assertDontSee('Laporan temuan sudah disetujui klaim');
        $this->get(route('portal.lost-found.show', $private))->assertNotFound();
        $this->get(route('portal.lost-found.show', $public))->assertNotFound();
    }

    public function test_empty_state_and_batched_queries(): void
    {
        $owner = $this->user('UJI-A');
        for ($number = 1; $number <= 8; $number++) {
            $this->item($owner, 'Laporan kelompok '.$number);
        }
        $this->login($owner);
        $queries = [];
        DB::listen(function (QueryExecuted $event) use (&$queries): void {
            if (str_contains($event->sql, 'lost_found_items')) {
                $queries[] = $event->sql;
            }
        });
        $this->get(route('portal.lost-found.mine'))->assertOk()->assertSee('Laporan kelompok 1')->assertSee('Laporan kelompok 8');
        $this->assertCount(1, $queries);

        $this->post('/keluar')->assertRedirect();
        $this->login($this->user('UJI-KOSONG'));
        $this->get(route('portal.lost-found.mine'))->assertOk()
            ->assertSee('Anda belum pernah melaporkan barang hilang atau temuan.');
    }

    private function user(string $loginId, string $role = 'student'): User
    {
        return User::create([
            'login_id' => $loginId, 'name' => 'Nama mahasiswa privat', 'password' => 'sandi-uji-terisolasi',
            'role' => $role, 'is_active' => true,
        ]);
    }

    private function login(User $student): void
    {
        $this->get('/masuk')->assertOk();
        $this->post('/masuk', ['login_id' => $student->login_id, 'password' => 'sandi-uji-terisolasi'])
            ->assertRedirect(route('portal.account'));
    }

    private function item(User $owner, string $title, array $fields = []): string
    {
        $publicId = (string) Str::uuid();
        DB::table('lost_found_items')->insert($fields + [
            'public_id' => $publicId, 'reporter_user_id' => $owner->id, 'item_type' => 'lost',
            'category' => 'bags', 'title' => $title, 'description' => 'Deskripsi laporan pemilik',
            'location_description' => 'Lokasi yang dilaporkan pemilik', 'incident_date' => '2026-12-03',
            'status' => 'submitted', 'created_at' => '2026-12-03 01:00:00', 'updated_at' => '2026-12-03 01:00:00',
        ]);

        return $publicId;
    }
}
