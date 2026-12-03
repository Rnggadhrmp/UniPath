<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class StudentNotificationTest extends TestCase
{
    private const PATH = '/akun/notifikasi';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        StudentSessionTest::createAccountSchema();
        self::createNotificationSchema();
    }

    public static function createNotificationSchema(): void
    {
        Schema::create('in_app_notifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('resource_type');
            $table->string('resource_id');
            $table->unsignedBigInteger('transition_id')->default(919191);
            $table->string('status');
            $table->string('title')->default('<script>teks-privat</script>');
            $table->string('message')->default('https://example.test/redirect?private=evidence.png');
            $table->string('created_at')->nullable()->default('2026-12-02 18:30:00');
            $table->string('read_at')->nullable();
        });
    }

    public function test_guests_and_admin_are_rejected_and_admin_remains_signed_in(): void
    {
        $notificationQueries = [];
        DB::listen(function (QueryExecuted $event) use (&$notificationQueries): void {
            if (str_contains($event->sql, 'in_app_notifications')) {
                $notificationQueries[] = $event->sql;
            }
        });
        $this->get(self::PATH)->assertRedirect(route('portal.login'))
            ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store');
        $this->get('/masuk')->assertDontSee(self::PATH);
        $admin = $this->user('UJI-ADMIN', 'admin');
        $this->actingAs($admin, 'web')->get(self::PATH)->assertForbidden()
            ->assertHeaderContains('Cache-Control', 'no-store')->assertDontSee(self::PATH);
        $this->assertAuthenticatedAs($admin, 'web');
        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
        $this->assertSame([], $notificationQueries);
    }

    #[DataProvider('invalidAccountChanges')]
    public function test_invalidated_student_sessions_lose_access(array $changes): void
    {
        $student = $this->user('UJI-A');
        $this->post('/masuk', ['login_id' => $student->login_id, 'password' => 'sandi-uji-notifikasi'])
            ->assertRedirect(route('portal.account'));
        $sessionId = session()->getId();
        DB::table('users')->where('id', $student->id)->update($changes);
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie'), $sessionId)->get(self::PATH)->assertForbidden()
            ->assertHeaderContains('Cache-Control', 'no-store')->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertGuest('web');
    }

    public static function invalidAccountChanges(): array
    {
        return StudentClassroomTest::invalidAccountChanges();
    }

    public function test_owner_only_pagination_counts_safe_text_and_timestamps(): void
    {
        $student = $this->user('UJI-A');
        $other = $this->user('UJI-B');
        $this->notification($student, 'reservation', '17', 'rejected');
        for ($i = 0; $i < 20; $i++) {
            $this->notification($student, 'report', '19', 'verified', ['read_at' => 'invalid']);
        }
        $this->notification($student, 'unknown', 'https://example.test/evil', 'pending', ['created_at' => 'invalid']);
        $foreignId = $this->notification($other, 'lost_found_claim', '0', 'returned');
        $this->signInStudent($student);

        $this->get('/akun')->assertOk()->assertSee('2 belum dibaca');
        $before = DB::table('in_app_notifications')->get()->all();
        $first = $this->get(self::PATH.'?user_id='.$other->id.'&redirect=https://example.test/evil');
        $first->assertOk()->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('2 notifikasi belum dibaca')->assertSeeInOrder(['Pembaruan UniPath', 'Laporan diverifikasi'])
            ->assertSee('Sudah dibaca')->assertSee('Belum dibaca')->assertSee('3 Desember 2026, 01.30 WIB')
            ->assertSee('Waktu tidak tersedia')->assertSee('Berikutnya')->assertDontSee('Reservasi ditolak')
            ->assertDontSee('Serah terima barang dikonfirmasi')->assertDontSee('919191')
            ->assertDontSee('teks-privat')->assertDontSee('evidence.png')->assertDontSee('example.test');
        $next = $first->viewData('nextUrl');
        $this->get($next)->assertOk()->assertSee('Reservasi ditolak')->assertSee('Sebelumnya')
            ->assertDontSee('Serah terima barang dikonfirmasi')->assertSee('2 notifikasi belum dibaca');
        $foreignCursor = (new Cursor(['id' => $foreignId]))->encode();
        $this->get(self::PATH.'?cursor='.$foreignCursor)->assertOk()->assertDontSee('Serah terima barang dikonfirmasi');

        foreach (['cursor[]=x', 'cursor=%%%%', 'cursor='.(new Cursor(['user_id' => $other->id]))->encode()] as $query) {
            $this->get(self::PATH.'?'.$query)->assertUnprocessable()->assertSee('Halaman notifikasi tidak valid.')
                ->assertHeaderContains('Cache-Control', 'no-store');
        }
        $this->assertEquals($before, DB::table('in_app_notifications')->get()->all());
        $this->signInStudent($other);
        $this->get(self::PATH)->assertOk()->assertSee('1 notifikasi belum dibaca')
            ->assertSee('Serah terima barang dikonfirmasi')->assertDontSee('Laporan diverifikasi');
    }

    public function test_destinations_check_current_ownership_and_batch_each_resource(): void
    {
        $student = $this->user('UJI-A');
        $other = $this->user('UJI-B');
        StudentFacilityReportTest::createReportSchema();
        StudentReservationTest::createReservationSchema();
        PortalLostFoundTest::createLostFoundSchema();

        $item = (string) Str::uuid();
        $foreignItem = (string) Str::uuid();
        $claim = (string) Str::uuid();
        $foreignClaim = (string) Str::uuid();
        $report = (string) Str::uuid();
        DB::table('facility_reports')->insert(['public_id' => $report, 'reporter_user_id' => $student->id,
            'report_category_id' => 1, 'title' => 'Judul privat', 'description' => 'Lokasi rahasia', 'status' => 'verified']);
        DB::table('reservations')->insert(['id' => 17, 'user_id' => $student->id, 'room_id' => 1,
            'starts_at' => '2026-12-02 18:30:00', 'ends_at' => '2026-12-02 19:30:00']);
        foreach ([$item => $student->id, $foreignItem => $other->id] as $uuid => $owner) {
            DB::table('lost_found_items')->insert(['public_id' => $uuid, 'reporter_user_id' => $owner,
                'item_type' => 'found', 'title' => 'Judul privat', 'category' => 'other', 'status' => 'archived']);
        }
        foreach ([$claim => $student->id, $foreignClaim => $other->id] as $uuid => $owner) {
            DB::table('lost_found_claims')->insert(['public_id' => $uuid, 'claimant_user_id' => $owner,
                'lost_found_item_id' => 1, 'status' => 'approved', 'evidence_description' => 'BUKTI-PRIVAT']);
        }

        foreach ([
            ['report', $report, 'verified'], ['reservation', '17', 'confirmed'],
            ['lost_found_item', $item, 'archived'], ['lost_found_claim', $claim, 'approved'],
            ['lf_claim_owner', $item, 'claim_pending'], ['lf_claim_owner', $foreignItem, 'claim_approved'],
            ['lf_claim_owner', $foreignClaim, 'claim_pending'], ['lost_found_claim', $foreignClaim, 'approved'],
            ['lost_found_item', (string) Str::uuid(), 'archived'], ['report', '12345', 'verified'],
            ['reservation', '//example.test/evil', 'confirmed'], ['reservation', '017', 'confirmed'],
            ['lost_found_item', 'https://example.test/evil', 'archived'],
        ] as [$type, $reference, $status]) {
            $this->notification($student, $type, $reference, $status);
        }
        $this->signInStudent($student);
        $queries = [];
        DB::listen(function (QueryExecuted $event) use (&$queries): void {
            if (preg_match('/\bfrom "(facility_reports|reservations|lost_found_items|lost_found_claims|in_app_notifications)"/', $event->sql, $matches)) {
                $queries[] = $matches[1];
            }
        });
        $tables = ['facility_reports', 'reservations', 'lost_found_items', 'lost_found_claims', 'in_app_notifications'];
        $snapshot = fn () => array_map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson(), $tables);
        $before = $snapshot();
        $queries = [];
        $response = $this->get(self::PATH)->assertOk()
            ->assertSee('/riwayat-laporan/'.$report)->assertSee('/riwayat-reservasi/17')
            ->assertSee('/akun/barang-hilang/'.$item)->assertSee('/akun/klaim-barang-hilang/'.$claim)
            ->assertDontSee($foreignItem)->assertDontSee($foreignClaim)->assertDontSee('example.test')
            ->assertDontSee('12345')->assertDontSee('BUKTI-PRIVAT')->assertDontSee('Judul privat');
        $this->assertSame(5, substr_count($response->getContent(), '>Lihat rincian</a>'));
        $this->assertSame(8, substr_count($response->getContent(), 'Rincian tidak tersedia'));
        $this->assertSame(['in_app_notifications' => 2, 'lost_found_items' => 1, 'lost_found_claims' => 1,
            'reservations' => 1, 'facility_reports' => 1], array_count_values($queries));
        $this->assertSame($before, $snapshot());

        DB::table('facility_reports')->where('public_id', $report)->update(['reporter_user_id' => $other->id]);
        $this->get('/riwayat-laporan/'.$report)->assertNotFound();
        $this->get(self::PATH)->assertOk()->assertDontSee('/riwayat-laporan/'.$report);
    }

    public function test_empty_and_database_failure_are_handled_privately(): void
    {
        $this->signInStudent($this->user('UJI-A'));
        $this->get(self::PATH)->assertOk()->assertSee('Belum ada notifikasi.')->assertSee('0 notifikasi belum dibaca');
        Schema::drop('in_app_notifications');
        $this->get(self::PATH)->assertServiceUnavailable()->assertSee('Notifikasi belum bisa dimuat.')
            ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
            ->assertDontSee('SQLSTATE');
        $this->get('/akun')->assertOk()->assertSee(self::PATH)->assertDontSee('Notifikasi, 0 belum dibaca');
    }

    #[DataProvider('notificationApiRoles')]
    public function test_notification_api_cursor_and_read_state_remain_recipient_scoped(string $role): void
    {
        $recipient = $this->user('UJI-PEMILIK', $role);
        $other = $this->user('UJI-LAIN');
        $foreignId = $this->notification($other, 'report', '19', 'verified');
        $oldest = $this->notification($recipient, 'report', '19', 'verified');
        for ($i = 0; $i < 20; $i++) {
            $this->notification($recipient, 'report', '19', 'verified');
        }
        Sanctum::actingAs($recipient);

        $path = '/api/v1/notifications';
        $page = $this->getJson($path.'?user_id='.$other->id)->assertOk()
            ->assertJsonCount(20, 'data')->assertJsonPath('data.0.id', $oldest + 20)
            ->assertJsonPath('data.0.created_at', '2026-12-02T18:30:00.000Z')
            ->assertJsonPath('data.0.read_at', null)
            ->assertJsonPath('data.0.title', '<script>teks-privat</script>')
            ->assertJsonStructure(['success', 'data' => [['id', 'resource_type', 'resource_id', 'status', 'title', 'message', 'created_at', 'read_at']], 'meta' => ['next_cursor']]);
        $this->getJson($path.'?cursor='.$page->json('meta.next_cursor'))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $oldest);
        $this->getJson($path.'/unread-count')->assertOk()->assertJsonPath('data.unread_count', 21);
        $this->patchJson($path.'/'.$foreignId.'/read')->assertNotFound();
        $this->patchJson($path.'/'.$oldest.'/read')->assertOk()->assertJsonPath('success', true);
        $readAt = DB::table('in_app_notifications')->where('id', $oldest)->value('read_at');
        $this->assertNotNull($readAt);
        $this->patchJson($path.'/'.$oldest.'/read')->assertOk()->assertJsonPath('success', true);
        $this->getJson($path.'/unread-count')->assertOk()->assertJsonPath('data.unread_count', 20);
        $this->patchJson($path.'/read-all', ['user_id' => $other->id])->assertOk()->assertJsonPath('success', true);
        $this->getJson($path.'/unread-count')->assertOk()->assertJsonPath('data.unread_count', 0);
        $this->assertDatabaseHas('in_app_notifications', ['id' => $oldest, 'read_at' => $readAt]);
        $this->assertDatabaseHas('in_app_notifications', ['id' => $foreignId, 'read_at' => null]);
    }

    public static function notificationApiRoles(): array
    {
        return [['student'], ['lecturer']];
    }

    private function user(string $login, string $role = 'student'): User
    {
        return User::create(['login_id' => $login, 'name' => 'Akun sintetis', 'role' => $role,
            'password' => 'sandi-uji-notifikasi', 'is_active' => true]);
    }

    private function signInStudent(User $student): void
    {
        $this->actingAs($student, 'web')->withSession([StudentSessionController::SESSION_KEY => true]);
    }

    private function notification(User $recipient, string $type, string $reference, string $status, array $fields = []): int
    {
        return DB::table('in_app_notifications')->insertGetId($fields + [
            'user_id' => $recipient->id, 'resource_type' => $type, 'resource_id' => $reference, 'status' => $status,
        ]);
    }
}
