<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->app->bind(PreventRequestForgery::class, static fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        self::createAccountSchema();
    }

    public static function createAccountSchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('login_id')->unique();
            $table->string('name');
            $table->string('password');
            $table->string('role');
            $table->boolean('is_active');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('student_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('study_program_id')->nullable();
            $table->unsignedBigInteger('class_id')->nullable();
        });
        foreach (['study_programs', 'classes'] as $name) {
            Schema::create($name, function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->softDeletes();
            });
        }
    }

    public function test_dashboard_uses_one_owner_scoped_unread_count_and_handles_missing_profile(): void
    {
        StudentNotificationTest::createNotificationSchema();
        $student = $this->user('NIM-AKUN-UJI', ['name' => 'Mahasiswa dashboard']);
        $other = $this->user('NIM-AKUN-LAIN', ['name' => 'Nama rahasia akun lain']);
        $fixture = ['resource_type' => 'report', 'resource_id' => '12', 'status' => 'verified'];
        DB::table('in_app_notifications')->insert($fixture + ['user_id' => $student->id]);
        DB::table('in_app_notifications')->insert($fixture + ['user_id' => $student->id, 'read_at' => now()]);
        DB::table('in_app_notifications')->insert($fixture + ['user_id' => $other->id, 'title' => 'Notifikasi rahasia akun lain']);

        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            if (str_contains($query->sql, 'in_app_notifications')) {
                $queries[] = $query->bindings;
            }
        });

        $this->actingAs($student, 'student')->withSession([StudentSessionController::SESSION_KEY => true])
            ->get('/akun?user_id='.$other->id)->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeInOrder(['Halo, Mahasiswa dashboard', 'Informasi akun', 'Akses cepat', 'Riwayat saya', '1 notifikasi belum dibaca.'])
            ->assertSee('Notifikasi, 1 belum dibaca')->assertSee('Program studi dan kelas belum tercatat')
            ->assertDontSee($other->name)->assertDontSee('Notifikasi rahasia akun lain');
        $this->assertSame([[$student->id]], $queries);

        DB::table('in_app_notifications')->where('user_id', $student->id)->update(['read_at' => now()]);
        $this->get('/akun')->assertOk()->assertSee('Tidak ada notifikasi yang belum dibaca.');
        Schema::drop('in_app_notifications');
        $this->get('/akun')->assertOk()->assertSee('Jumlah notifikasi belum tersedia.')->assertDontSee('Notifikasi, 0 belum dibaca');
    }

    public function test_guest_can_browse_public_pages_and_is_sent_to_student_login_for_account(): void
    {
        PortalLocationsTest::createDirectorySchema();
        PortalLostFoundTest::createLostFoundSchema();
        $this->createEventsTable();

        foreach (['portal.home', 'portal.events.index', 'portal.locations.index', 'portal.lost-found.index'] as $name) {
            $this->get(route($name))->assertOk()->assertSee(route('portal.login'))->assertDontSee('Akun saya');
        }
        $this->get('/akun')->assertRedirect(route('portal.login'));
        $this->get('/masuk')->assertOk()->assertSee('Masuk untuk membuka halaman akun Anda.')
            ->assertSee('autocomplete="current-password"', false);
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_home_links_and_direct_visit_follow_student_login_and_logout(): void
    {
        $this->createEventsTable();
        $student = $this->user('NAV-HOME');
        $public = route('portal.home');
        $account = route('portal.account');

        $this->get('/')->assertOk()->assertSee('class="brand" href="'.$public.'"', false);
        $this->post('/masuk', $this->credentials($student->login_id, session()->token()))
            ->assertRedirect($account);
        $this->get('/acara')->assertOk()
            ->assertSee('class="brand" href="'.$account.'"', false)
            ->assertSeeInOrder(['class="portal-campus-links"', 'href="'.$account.'"', '>Beranda</a>'], false);
        $this->get('/')->assertRedirect($account)->assertHeaderContains('Cache-Control', 'no-store');
        $this->get('/akun')->assertOk()
            ->assertSeeInOrder(['class="portal-campus-links"', 'href="'.$account.'"', 'aria-current="page"', '>Beranda</a>'], false);

        $this->post('/keluar', ['_token' => session()->token()])->assertRedirect(route('portal.login'));
        $this->get('/')->assertOk()
            ->assertSee('class="brand" href="'.$public.'"', false)
            ->assertSeeInOrder(['class="portal-campus-links"', 'href="'.$public.'"', 'aria-current="page"', '>Beranda</a>'], false);
    }

    public function test_active_student_logs_in_with_rotated_session_and_sees_only_their_profile(): void
    {
        $student = $this->user('NIM-UJI-AKTIF', ['name' => '<em>Mahasiswa uji</em>']);
        $programId = DB::table('study_programs')->insertGetId(['name' => 'Program uji']);
        $classId = DB::table('classes')->insertGetId(['name' => 'Kelas uji']);
        DB::table('student_profiles')->insert(['user_id' => $student->id, 'study_program_id' => $programId, 'class_id' => $classId]);

        $this->get('/masuk')->assertOk();
        $oldId = session()->getId();
        $oldCsrf = session()->token();

        $this->withSession(['url.intended' => 'https://contoh.invalid/luar'])
            ->post('/masuk?return=https://contoh.invalid/luar', $this->credentials($student->login_id, $oldCsrf))
            ->assertRedirect(route('portal.account'))->assertSessionMissing('url.intended');
        $this->assertAuthenticatedAs($student, 'student');
        $this->assertNotSame($oldId, session()->getId());
        $this->assertNotSame($oldCsrf, session()->token());
        $this->assertTrue(session(StudentSessionController::SESSION_KEY));

        $other = $this->user('NIM-UJI-LAIN', ['name' => 'Penanda profil lain']);
        $this->get('/akun?user_id='.$other->id)->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee($student->name)->assertDontSee($student->name, false)
            ->assertSee('Program uji')->assertSee('Kelas uji')->assertSee('Akun saya')
            ->assertSee(route('portal.logout'))->assertDontSee('Panel Admin')->assertDontSee($other->name)
            ->assertDontSee($student->login_id)->assertDontSee($student->email)
            ->assertDontSee($student->phone)->assertDontSee($student->password)->assertDontSee('access_token');
        $this->get('/masuk')->assertRedirect(route('portal.account'));
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_invalid_and_ineligible_credentials_use_the_same_message(): void
    {
        $this->user('UJI-AKTIF');
        $this->user('UJI-NONAKTIF', ['is_active' => false]);
        $this->user('UJI-ADMIN', ['role' => 'admin']);
        $this->user('UJI-DOSEN', ['role' => 'lecturer']);
        $this->user('UJI-TERHAPUS')->delete();
        $this->get('/masuk');

        foreach (['UJI-AKTIF', 'UJI-NONAKTIF', 'UJI-ADMIN', 'UJI-DOSEN', 'UJI-TERHAPUS', 'UJI-TIDAK-ADA'] as $id) {
            $password = $id === 'UJI-AKTIF' ? 'sandi-salah-uji' : 'sandi-fixture-uji';
            $this->from('https://contoh.invalid/luar')->post('/masuk', $this->credentials($id, session()->token(), $password) + ['rahasia' => 'abaikan'])
                ->assertRedirect(route('portal.login'))
                ->assertSessionHasErrors(['credentials' => 'NIM atau kata sandi tidak sesuai.'])
                ->assertSessionHas('_old_input', ['login_id' => $id]);
            $this->assertGuest('student');
        }
    }

    public function test_validation_flashes_only_the_account_identifier(): void
    {
        $this->get('/masuk');
        $this->post('/masuk', $this->credentials('UJI-VALIDASI', session()->token(), str_repeat('x', 73)))
            ->assertRedirect(route('portal.login'))->assertSessionHasErrors(['password' => 'Kata sandi paling banyak 72 karakter.'])
            ->assertSessionHas('_old_input', ['login_id' => 'UJI-VALIDASI']);
        $this->withCookie(config('session.cookie').'_student', session()->getId())->get('/masuk')
            ->assertOk()->assertSee('value="UJI-VALIDASI"', false)
            ->assertSee('aria-describedby="password-error"', false)
            ->assertSee('data-portal-form-error', false)
            ->assertSee('href="#mahasiswa-password"', false)
            ->assertSee('autocomplete="username"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('aria-controls="mahasiswa-password"', false)
            ->assertDontSee(str_repeat('x', 73));
    }

    public function test_login_and_logout_require_csrf_and_logout_invalidates_the_session(): void
    {
        $student = $this->user('UJI-CSRF');
        $this->get('/masuk')->assertOk();
        $this->post('/masuk', ['login_id' => $student->login_id, 'password' => 'sandi-fixture-uji'])
            ->assertStatus(419)->assertSee('Sesi formulir sudah berakhir');
        $this->assertGuest('student');
        $this->post('/masuk', $this->credentials($student->login_id, session()->token()))->assertRedirect(route('portal.account'));
        $oldId = session()->getId();
        $oldCsrf = session()->token();

        $this->get('/keluar')->assertMethodNotAllowed();
        $this->post('/keluar', ['_token' => 'token-tidak-sesuai'])->assertStatus(419);
        $this->assertAuthenticatedAs($student, 'student');
        $this->withSession(['private-marker' => 'ada'])->post('/keluar', ['_token' => $oldCsrf])
            ->assertRedirect(route('portal.login'))->assertSessionMissing('private-marker');
        $this->assertGuest('student');
        $this->assertNotSame($oldId, session()->getId());
        $this->assertNotSame($oldCsrf, session()->token());
        $this->get('/akun')->assertRedirect(route('portal.login'));
    }

    public function test_deactivated_student_loses_access_and_the_session_on_the_next_account_request(): void
    {
        $student = $this->user('UJI-DINONAKTIFKAN');
        $this->get('/masuk')->assertOk();
        $this->post('/masuk', $this->credentials($student->login_id, session()->token()))->assertRedirect(route('portal.account'));
        $this->get('/akun')->assertOk();
        $sessionId = session()->getId();

        DB::table('users')->where('id', $student->id)->update(['is_active' => false]);
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie').'_student', $sessionId)->get('/akun')
            ->assertForbidden()->assertSee('Akun mahasiswa tidak dapat diakses')->assertDontSee($student->name)
            ->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertGuest('student');
        $this->assertNotSame($sessionId, session()->getId());
        $this->get('/akun')->assertRedirect(route('portal.login'));
    }

    public function test_role_change_does_not_give_a_student_session_access_to_admin_or_keep_student_access(): void
    {
        $student = $this->user('UJI-PERUBAHAN-PERAN');
        $this->get('/masuk')->assertOk();
        $this->post('/masuk', $this->credentials($student->login_id, session()->token()))->assertRedirect(route('portal.account'));
        $sessionId = session()->getId();

        DB::table('users')->where('id', $student->id)->update(['role' => 'admin']);
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie').'_student', $sessionId)->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/akun')->assertForbidden()->assertDontSee('Panel Admin')
            ->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertGuest('student');
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_still_log_in_and_access_admin_but_not_student_account(): void
    {
        $admin = $this->user('UJI-ADMIN-PORTAL', ['role' => 'admin']);
        PortalLocationsTest::createDirectorySchema();
        Schema::table('buildings', fn (Blueprint $table) => $table->integer('graph_version')->default(1));
        foreach (['qr_checkpoints', 'reservations', 'facility_reports'] as $name) {
            Schema::create($name, function (Blueprint $table): void {
                $table->id();
                $table->string('status')->nullable();
                $table->unsignedBigInteger('node_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->softDeletes();
            });
        }
        $this->createEventsTable();

        $this->get('/admin/login')->assertOk();
        $this->post('/admin/login', $this->credentials($admin->login_id, session()->token()))->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->get('/admin')->assertOk();
        $this->get('/masuk')->assertOk()->assertSee('Masuk sebagai mahasiswa');
        $this->get('/akun')->assertRedirect(route('portal.login'));
        $this->post('/keluar', ['_token' => session()->token()])->assertRedirect(route('portal.login'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('student');
    }

    public function test_portal_cookies_isolate_login_rotation_csrf_and_logout(): void
    {
        config(['session.path' => '/backend/public']);
        $admin = $this->user('UJI-ADMIN-PARALEL', ['role' => 'admin']);
        $student = $this->user('UJI-MHS-PARALEL');
        $cookies = [];
        $request = function (string $method, string $url, array $data = []) use (&$cookies) {
            // Each request starts with the browser cookie jar and an empty in-memory store.
            Auth::forgetGuards();
            session()->flush();
            $response = $this->call($method, $url, $data, $cookies);
            foreach ($response->headers->getCookies() as $cookie) {
                $cookies[$cookie->getName()] = $cookie->getValue();
            }

            return $response;
        };
        $adminCookie = config('session.cookie').'_admin';
        $studentCookie = config('session.cookie').'_student';

        $adminEntry = $request('GET', '/admin/login');
        $adminEntry->assertOk()->assertCookie($adminCookie)->assertCookieMissing($studentCookie);
        $this->assertSame('/backend/public/admin', $adminEntry->getCookie($adminCookie, false)->getPath());
        $adminBeforeLogin = session()->getId();
        $request('POST', '/admin/login', $this->credentials($admin->login_id, session()->token()))
            ->assertRedirect(route('admin.dashboard'))->assertCookieMissing($studentCookie);
        $this->assertNotSame($adminBeforeLogin, session()->getId());
        $adminToken = session()->token();

        $studentEntry = $request('GET', '/masuk');
        $studentEntry->assertOk()->assertCookie($studentCookie)->assertCookieMissing($adminCookie);
        $this->assertSame('/backend/public', $studentEntry->getCookie($studentCookie, false)->getPath());
        $studentBeforeLogin = session()->getId();
        $request('POST', '/masuk', $this->credentials($student->login_id, session()->token()))
            ->assertRedirect(route('portal.account'))->assertCookieMissing($adminCookie);
        $this->assertNotSame($studentBeforeLogin, session()->getId());
        $studentToken = session()->token();
        $this->assertNotSame($adminToken, $studentToken);

        $request('GET', '/admin/login')->assertRedirect(route('admin.dashboard'));
        $request('GET', '/masuk')->assertRedirect(route('portal.account'));
        $request('POST', '/admin/logout', ['_token' => $studentToken])->assertStatus(419);
        $request('POST', '/keluar', ['_token' => $adminToken])->assertStatus(419);

        $request('POST', '/keluar', ['_token' => $studentToken])->assertRedirect(route('portal.login'));
        $request('GET', '/akun')->assertRedirect(route('portal.login'));
        $request('GET', '/admin/login')->assertRedirect(route('admin.dashboard'));

        $request('GET', '/masuk')->assertOk();
        $request('POST', '/masuk', $this->credentials($student->login_id, session()->token()))
            ->assertRedirect(route('portal.account'));
        $request('POST', '/admin/logout', ['_token' => $adminToken])->assertRedirect(route('admin.login'));
        $request('GET', '/admin')->assertRedirect(route('admin.login'));
        $request('GET', '/masuk')->assertRedirect(route('portal.account'));
    }

    public function test_login_attempts_are_limited_across_ips_for_the_same_normalized_identity(): void
    {
        $this->get('/masuk');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/masuk', $this->credentials('UJI-BATAS', session()->token()))->assertRedirect(route('portal.login'));
        }
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->post('/masuk', $this->credentials('  uji-batas  ', session()->token()))
            ->assertTooManyRequests()->assertSee('Terlalu banyak percobaan masuk')->assertHeader('Retry-After');
        $this->assertGuest('student');
    }

    public function test_login_attempts_for_different_nims_share_the_ip_limit_until_it_expires(): void
    {
        $this->get('/masuk');
        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post('/masuk', $this->credentials('UJI-NIM-'.$attempt, session()->token()))->assertRedirect(route('portal.login'));
        }

        $this->post('/masuk', $this->credentials('UJI-NIM-LAIN', session()->token()))
            ->assertTooManyRequests()->assertSee('Tunggu sebentar sebelum mencoba masuk kembali.');
        $this->assertGuest('student');
        $this->travel(61)->seconds();
        $this->post('/masuk', $this->credentials('UJI-NIM-LAIN', session()->token()))->assertRedirect(route('portal.login'));
    }

    private function createEventsTable(): void
    {
        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->string('title');
            $table->string('category');
            $table->string('location')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
        });
    }

    private function user(string $loginId, array $attributes = []): User
    {
        return User::create($attributes + [
            'login_id' => $loginId,
            'name' => 'Nama pribadi fixture',
            'password' => 'sandi-fixture-uji',
            'role' => 'student',
            'is_active' => true,
            'email' => 'privat@example.test',
            'phone' => '0800000000',
        ]);
    }

    private function credentials(string $loginId, string $token, string $password = 'sandi-fixture-uji'): array
    {
        return ['login_id' => $loginId, 'password' => $password, '_token' => $token];
    }
}
