<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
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
        $this->actingAs($admin, 'admin')->get(self::PATH)->assertRedirect(route('portal.login'))
            ->assertHeaderContains('Cache-Control', 'no-store')->assertDontSee(self::PATH);
        $this->assertAuthenticatedAs($admin, 'admin');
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
        $this->withCookie(config('session.cookie').'_student', $sessionId)->get(self::PATH)->assertForbidden()
            ->assertHeaderContains('Cache-Control', 'no-store')->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertGuest('student');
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

    public function test_portal_bell_distinguishes_zero_overflow_and_unavailable_without_marking_read(): void
    {
        $student = $this->user('UJI-LONCENG');
        $this->signInStudent($student);

        $this->get(self::PATH)->assertOk()->assertSee('aria-label="Notifikasi, 0 belum dibaca"', false)
            ->assertDontSee('portal-notification-badge', false);

        for ($i = 1; $i <= 100; $i++) {
            $this->notification($student, 'report', (string) $i, 'verified');
        }
        $before = DB::table('in_app_notifications')->pluck('read_at', 'id')->all();
        $this->get(self::PATH)->assertOk()->assertSee('aria-label="Notifikasi, 100 belum dibaca"', false)
            ->assertSee('aria-hidden="true">99+</span>', false);
        $this->assertSame($before, DB::table('in_app_notifications')->pluck('read_at', 'id')->all());

        Schema::drop('in_app_notifications');
        $this->get(self::PATH)->assertServiceUnavailable()
            ->assertSee('aria-label="Notifikasi, jumlah belum dibaca tidak tersedia"', false)
            ->assertSee('portal-notification-badge-unavailable', false);
    }

    public function test_notification_actions_keep_the_application_subdirectory(): void
    {
        $student = $this->user('UJI-A');
        StudentReservationTest::createReservationSchema();
        DB::table('reservations')->insert(['id' => 17, 'user_id' => $student->id, 'room_id' => 1,
            'starts_at' => '2026-12-02 18:30:00', 'ends_at' => '2026-12-02 19:30:00']);
        $id = $this->notification($student, 'reservation', '17', 'confirmed');
        $this->signInStudent($student);
        $base = '/backend/public';
        $response = $this->withServerVariables([
            'SCRIPT_NAME' => $base.'/index.php',
            'SCRIPT_FILENAME' => public_path('index.php'),
        ])->get('http://localhost'.$base.'/akun/notifikasi')->assertOk();

        $this->assertSame($base, request()->getBaseUrl());
        $response->assertSee('href="http://localhost'.$base.'/riwayat-reservasi/17"', false)
            ->assertSee('action="http://localhost'.$base.'/akun/notifikasi/'.$id.'/baca"', false);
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
        $this->get('/riwayat-laporan/'.$report)->assertOk();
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

    public function test_web_read_actions_require_csrf_and_the_student_session(): void
    {
        $this->app->bind(PreventRequestForgery::class, static fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $student = $this->user('UJI-A');
        $id = $this->notification($student, 'report', '19', 'verified');
        $paths = [self::PATH.'/'.$id.'/baca', self::PATH.'/baca-semua'];
        $this->withSession(['_token' => 'token-fixture']);
        foreach ($paths as $path) {
            $this->post($path, ['_token' => 'token-fixture'])->assertRedirect(route('portal.login'));
            $this->get($path)->assertMethodNotAllowed();
        }
        $admin = $this->user('UJI-ADMIN', 'admin');
        $this->actingAs($admin, 'student');
        foreach ($paths as $path) {
            $this->post($path, ['_token' => 'token-fixture'])->assertForbidden()->assertHeaderContains('Cache-Control', 'no-store');
        }
        $this->assertAuthenticatedAs($admin, 'student');
        $this->signInStudent($student);
        foreach ($paths as $path) {
            $this->post($path)->assertStatus(419)->assertHeaderContains('Cache-Control', 'no-store');
            $this->post($path, ['_token' => 'salah'])->assertStatus(419);
            $this->post($path, [], ['Sec-Fetch-Site' => 'same-origin'])->assertStatus(419)
                ->assertHeaderContains('Cache-Control', 'no-store');
            $this->post($path, ['_token' => 'token-sesi-lain'], ['Sec-Fetch-Site' => 'same-origin'])->assertStatus(419);
        }
        $this->assertDatabaseHas('in_app_notifications', ['id' => $id, 'read_at' => null]);
        $this->post($paths[0], ['_token' => 'token-fixture'])->assertStatus(303);
        $this->assertNotNull(DB::table('in_app_notifications')->where('id', $id)->value('read_at'));
    }

    #[DataProvider('invalidAccountChanges')]
    public function test_invalidated_students_cannot_update_read_state(array $change): void
    {
        $student = $this->user('UJI-A');
        $id = $this->notification($student, 'report', '19', 'verified');
        $this->post('/masuk', ['login_id' => $student->login_id, 'password' => 'sandi-uji-notifikasi'])
            ->assertRedirect(route('portal.account'));
        $sessionId = session()->getId();
        DB::table('users')->where('id', $student->id)->update($change);
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie').'_student', $sessionId)->post(self::PATH.'/baca-semua')
            ->assertForbidden()->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertDatabaseHas('in_app_notifications', ['id' => $id, 'read_at' => null]);
    }

    public function test_read_actions_preserve_payload_cursor_and_first_read_time_with_api_sync(): void
    {
        $student = $this->user('UJI-A');
        $other = $this->user('UJI-B');
        $foreign = $this->notification($other, 'report', '19', 'verified');
        $oldest = $this->notification($student, 'report', '19', 'verified');
        for ($i = 0; $i < 21; $i++) {
            $this->notification($student, 'report', '19', 'verified');
        }
        $this->signInStudent($student);
        $snapshot = fn () => DB::table('in_app_notifications')->select('id', 'user_id', 'resource_id', 'resource_type', 'status',
            'transition_id', 'title', 'message', 'created_at')->orderBy('id')->get()->toJson();
        $before = $snapshot();
        $denied = $this->postReadAction(self::PATH.'/'.$foreign.'/baca', ['user_id' => $other->id])->assertNotFound();
        foreach (['invalida', '01', '18446744073709551616', '88888'] as $id) {
            $this->assertSame($denied->getContent(), $this->postReadAction(self::PATH.'/'.$id.'/baca')->assertNotFound()->getContent());
        }

        Sanctum::actingAs($student);
        $api = '/api/v1/notifications';
        $this->patchJson($api.'/'.$oldest.'/read')->assertOk();
        $original = DB::table('in_app_notifications')->where('id', $oldest)->value('read_at');
        $this->assertNotNull($original);
        $pageTwo = $this->get($this->get(self::PATH)->assertSee('21 notifikasi belum dibaca')->viewData('nextUrl'))
            ->assertSee('Sudah dibaca');
        $cursor = $pageTwo->viewData('returnCursor');
        $second = $oldest + 1;
        $individual = self::PATH.'/'.$second.'/baca';
        $this->postReadAction($individual, ['cursor' => $cursor, 'return_url' => 'https://example.test/', 'user_id' => $other->id])
            ->assertStatus(303)->assertRedirect(route('portal.notifications.index', ['cursor' => $cursor]))
            ->assertHeaderContains('Cache-Control', 'no-store');
        $this->get(route('portal.notifications.index', ['cursor' => $cursor]))->assertSee('20 notifikasi belum dibaca')
            ->assertSee('Notifikasi ditandai sudah dibaca.')->assertDontSee('Tandai dibaca:');
        $this->getJson($api.'/unread-count')->assertJsonPath('data.unread_count', 20);
        $readTime = DB::table('in_app_notifications')->where('id', $second)->value('read_at');
        $this->assertNotNull($readTime);
        $this->postReadAction($individual, ['cursor' => ['salah']])->assertRedirect(route('portal.notifications.index'));
        $this->assertDatabaseHas('in_app_notifications', ['id' => $second, 'read_at' => $readTime]);

        $bulk = self::PATH.'/baca-semua';
        $this->postReadAction($bulk, ['user_id' => $other->id, 'cursor' => $cursor])->assertStatus(303)
            ->assertRedirect(route('portal.notifications.index', ['cursor' => $cursor]));
        $this->get(self::PATH)->assertSee('Semua notifikasi ditandai sudah dibaca.')->assertSee('0 notifikasi belum dibaca')
            ->assertDontSee('Tandai semua dibaca');
        $after = DB::table('in_app_notifications')->orderBy('id')->pluck('read_at', 'id')->all();
        $this->postReadAction($bulk)->assertRedirect(route('portal.notifications.index'))
            ->assertSessionHas('notificationReadFeedback', 'Tidak ada notifikasi yang belum dibaca.');
        $this->assertSame($after, DB::table('in_app_notifications')->orderBy('id')->pluck('read_at', 'id')->all());
        $this->assertDatabaseHas('in_app_notifications', ['id' => $oldest, 'read_at' => $original]);
        $this->assertDatabaseHas('in_app_notifications', ['id' => $foreign, 'read_at' => null]);
        $this->getJson($api.'/unread-count')->assertJsonPath('data.unread_count', 0);
        $this->assertSame($before, $snapshot());

        $newArrival = $this->notification($student, 'report', '19', 'verified');
        $this->get(self::PATH)->assertSee('1 notifikasi belum dibaca');
        $this->assertDatabaseHas('in_app_notifications', ['id' => $newArrival, 'read_at' => null]);
        $this->postReadAction($bulk)->assertStatus(303);
        $this->getJson($api.'/unread-count')->assertJsonPath('data.unread_count', 0);
        $this->assertDatabaseHas('in_app_notifications', ['id' => $oldest, 'read_at' => $original]);
    }

    public function test_read_storage_failure_returns_private_error_without_success_or_write(): void
    {
        $student = $this->user('UJI-A');
        $id = $this->notification($student, 'report', '19', 'verified');
        $this->signInStudent($student);
        DB::unprepared("CREATE TRIGGER qa_read_error BEFORE UPDATE OF read_at ON in_app_notifications BEGIN SELECT RAISE(ABORT, 'fixture unavailable'); END");
        foreach ([self::PATH.'/'.$id.'/baca', self::PATH.'/baca-semua'] as $path) {
            $this->postReadAction($path)->assertServiceUnavailable()->assertHeaderContains('Cache-Control', 'no-store')
                ->assertSee('Status baca belum bisa diperbarui.')->assertDontSee('ditandai sudah dibaca')
                ->assertSessionMissing('notificationReadFeedback')->assertDontSee('fixture unavailable');
        }
        $this->assertDatabaseHas('in_app_notifications', ['id' => $id, 'read_at' => null]);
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
        $this->actingAs($student, 'student')->withSession([StudentSessionController::SESSION_KEY => true]);
    }

    private function postReadAction(string $path, array $data = []): TestResponse
    {
        return $this->post($path, $data + ['_token' => session()->token()]);
    }

    private function notification(User $recipient, string $type, string $reference, string $status, array $fields = []): int
    {
        return DB::table('in_app_notifications')->insertGetId($fields + [
            'user_id' => $recipient->id, 'resource_type' => $type, 'resource_id' => $reference, 'status' => $status,
        ]);
    }
}
