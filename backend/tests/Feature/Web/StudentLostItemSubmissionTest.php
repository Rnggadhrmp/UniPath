<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\LostFoundItem;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class StudentLostItemSubmissionTest extends TestCase
{
    private const FORM = '/akun/barang-hilang/laporan/baru';

    private const SUBMIT = '/akun/barang-hilang/laporan';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        self::createFixture();
    }

    /** Minimal SQLite schema for the real workflow, including its production UUID uniqueness rule. */
    public static function createFixture(): void
    {
        StudentSessionTest::createAccountSchema();
        PortalLostFoundTest::createLostFoundSchema();
        Schema::table('lost_found_items', fn (Blueprint $table) => $table->string('photo_mime_type')->nullable());
        Schema::create('lost_found_item_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lost_found_item_id')->constrained();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->dateTime('changed_at');
        });
    }

    public function test_guest_and_admin_cannot_use_either_route_and_admin_remains_signed_in(): void
    {
        $this->withSession(['_token' => 'csrf-test']);
        $this->get(self::FORM)->assertRedirect(route('portal.login'))->assertHeaderContains('Cache-Control', 'no-store');
        $this->post(self::SUBMIT, ['_token' => 'csrf-test'])->assertRedirect(route('portal.login'));

        $admin = $this->user('admin');
        $this->actingAs($admin, 'web');
        $this->get(self::FORM)->assertForbidden()->assertHeaderContains('Cache-Control', 'no-store');
        $this->post(self::SUBMIT, ['_token' => 'csrf-test'])->assertForbidden();
        $this->assertAuthenticatedAs($admin, 'web');
        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseCount('lost_found_items', 0);
    }

    #[DataProvider('invalidAccounts')]
    public function test_revoked_student_cannot_submit(array $change): void
    {
        $student = $this->user();
        $this->post('/masuk', ['login_id' => $student->login_id, 'password' => 'uji-terisolasi'])->assertRedirect(route('portal.account'));
        $payload = $this->payload($this->formToken(), session()->token());
        $sessionId = session()->getId();
        DB::table('users')->where('id', $student->id)->update($change);
        Auth::forgetGuards();

        $this->withCookie(config('session.cookie'), $sessionId)->post(self::SUBMIT, $payload)
            ->assertForbidden()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertGuest('web');
        $this->assertDatabaseCount('lost_found_items', 0);
    }

    public static function invalidAccounts(): array
    {
        return StudentClassroomTest::invalidAccountChanges();
    }

    public function test_workflow_revalidates_student_role_even_if_the_guard_has_a_stale_user(): void
    {
        $student = $this->user();
        $this->signIn($student);
        $payload = $this->payload($this->formToken());
        DB::table('users')->where('id', $student->id)->update(['role' => 'lecturer']);
        $this->assertSame('student', Auth::guard('web')->user()->role);

        $this->post(self::SUBMIT, $payload)->assertForbidden()->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertDatabaseCount('lost_found_items', 0);
    }

    public function test_form_body_csrf_is_required_even_for_same_origin_and_header_tokens(): void
    {
        $this->signIn($this->user());
        $payload = $this->payload($this->formToken());
        unset($payload['_token']);
        foreach ([[], ['Sec-Fetch-Site' => 'same-origin', 'X-CSRF-TOKEN' => 'csrf-test']] as $headers) {
            $this->post(self::SUBMIT.'?_token=csrf-test', $payload, $headers)->assertStatus(419)
                ->assertSee('Sesi formulir sudah berakhir')->assertHeaderContains('Cache-Control', 'no-store');
            $this->post(self::SUBMIT, $payload + ['_token' => 'salah'], $headers)->assertStatus(419);
        }
        $this->assertDatabaseCount('lost_found_items', 0);
    }

    public function test_submission_is_private_atomic_visible_to_moderators_and_escaped(): void
    {
        $this->freezeTime();
        $student = $this->user();
        $this->signIn($student);
        $this->get(route('portal.lost-found.mine'))->assertOk()->assertSee(self::FORM)->assertSee('Laporkan Barang Hilang');
        $title = '<script>judul uji</script>';
        $description = '<img src=x onerror=alert(1)> deskripsi uji';
        $response = $this->post(self::SUBMIT.'?return_url=https://example.invalid', array_replace($this->payload($this->formToken()), [
            'title' => $title, 'description' => $description,
        ]))->assertStatus(303)->assertHeaderContains('Cache-Control', 'no-store');

        $item = LostFoundItem::query()->sole();
        $this->assertTrue(Str::isUuid($item->public_id));
        $response->assertRedirect(route('portal.lost-found.mine.show', $item->public_id));
        $this->assertDatabaseHas('lost_found_items', [
            'id' => $item->id, 'reporter_user_id' => $student->id, 'item_type' => 'lost', 'status' => 'submitted', 'photo_path' => null,
        ]);
        $this->assertDatabaseCount('lost_found_item_histories', 1);
        $this->assertDatabaseHas('lost_found_item_histories', [
            'lost_found_item_id' => $item->id, 'actor_user_id' => $student->id, 'from_status' => null, 'to_status' => 'submitted',
        ]);
        $this->get($response->headers->get('Location'))->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Laporan barang hilang telah diterima')->assertSee(e($title), false)->assertSee(e($description), false)
            ->assertDontSee($title, false)->assertDontSee($description, false);
        $this->get(route('portal.lost-found.mine'))->assertOk()->assertSee($title);
        $this->get(route('portal.lost-found.index'))->assertOk()->assertDontSee($title);
        $this->get(route('portal.lost-found.show', $item->public_id))->assertNotFound();
        $this->getJson(route('api.v1.lost-found.items.index'))->assertOk()->assertJsonCount(0, 'data');

        $this->signIn($this->user());
        $this->get($response->headers->get('Location'))->assertNotFound();
        $this->get(route('portal.lost-found.mine'))->assertOk()->assertDontSee($title);

        $this->actingAs($this->user('admin'), 'web')->withSession([StudentSessionController::SESSION_KEY => false]);
        $this->get(route('admin.lost-found.index', ['status' => 'submitted']))->assertOk()->assertSee($title);
    }

    public function test_tampering_unexpected_uploads_and_bad_input_are_rejected_with_text_feedback(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 3)->setTime(18, 0));
        $this->signIn($this->user());
        $payload = $this->payload($this->formToken());

        $this->post(self::SUBMIT, $payload + [
            'reporter_user_id' => 99, 'status' => 'published', 'type' => 'found', 'public_id' => Str::uuid()->toString(),
            'is_public' => true, 'history' => ['to_status' => 'published'], 'photo_path' => 'tidak-diizinkan',
        ])->assertStatus(422)->assertSee('Ada isian yang tidak dikenali')->assertHeaderContains('Cache-Control', 'no-store');
        $this->post(self::SUBMIT, $payload + ['file_rahasia' => UploadedFile::fake()->create('uji.jpg', 1, 'image/jpeg')])
            ->assertStatus(422)->assertSee('Hapus lampiran');
        $this->post(self::SUBMIT, array_replace($payload, [
            'category' => 'inactive-fixture', 'title' => '', 'description' => str_repeat('a', 5001),
            'location_description' => 'x', 'incident_date' => '2026-12-05',
        ]))->assertStatus(422)->assertSee('Pilihan kategori barang tidak tersedia')->assertSee('Kolom nama barang wajib diisi')
            ->assertSee('Kolom deskripsi barang melampaui batas')->assertSee('Kolom perkiraan lokasi terlalu singkat')
            ->assertSee('Tanggal kejadian tidak boleh di masa mendatang')->assertSee('aria-describedby="laporan-title-error"', false);
        $this->post(self::SUBMIT, array_replace($payload, ['incident_date' => '2026-11-31']))
            ->assertStatus(422)->assertSee('Gunakan format tanggal YYYY-MM-DD');
        $this->assertDatabaseCount('lost_found_items', 0);
        $this->post(self::SUBMIT, $payload)->assertStatus(303);
        $this->assertSame('2026-12-04', LostFoundItem::query()->sole()->incident_date->toDateString());
    }

    public function test_replay_is_scoped_to_student_and_distinct_tokens_accept_identical_text(): void
    {
        $student = $this->user();
        $this->signIn($student);
        $first = $this->payload($this->formToken());
        $second = $this->payload($this->formToken());
        $firstResponse = $this->post(self::SUBMIT, $first)->assertStatus(303);
        $this->post(self::SUBMIT, $first)->assertStatus(303)->assertRedirect($firstResponse->headers->get('Location'));
        $secondResponse = $this->post(self::SUBMIT, $second)->assertStatus(303);
        $this->assertNotSame($firstResponse->headers->get('Location'), $secondResponse->headers->get('Location'));

        $this->signIn($this->user());
        $this->post(self::SUBMIT, $first)->assertStatus(422)->assertSee('Token pengiriman tidak berlaku')
            ->assertDontSee($firstResponse->headers->get('Location'));
        $this->assertDatabaseCount('lost_found_items', 2);
        $this->assertDatabaseCount('lost_found_item_histories', 2);
    }

    public function test_expired_token_is_rejected_and_form_can_recover(): void
    {
        $this->signIn($this->user());
        $payload = $this->payload($this->formToken());
        $this->travel(2)->hours();
        $invalid = $this->post(self::SUBMIT, $payload)->assertStatus(422)->assertSee('Token pengiriman tidak berlaku');
        $this->assertDatabaseCount('lost_found_items', 0);
        $this->post(self::SUBMIT, array_replace($payload, ['_submission' => $this->formToken($invalid)]))->assertStatus(303);
    }

    public function test_malformed_modified_and_wrong_purpose_tokens_are_rejected(): void
    {
        $this->signIn($this->user());
        $token = $this->formToken();
        $encrypted = json_decode(base64_decode($token), true, flags: JSON_THROW_ON_ERROR);
        $encrypted['value'][0] = $encrypted['value'][0] === 'A' ? 'B' : 'A';
        [, $owner, $uuid, $expires] = explode('|', Crypt::decryptString($token));
        foreach (['format-tidak-valid', base64_encode(json_encode($encrypted)), Crypt::encryptString("other-operation|{$owner}|{$uuid}|{$expires}")] as $invalid) {
            $this->post(self::SUBMIT, $this->payload($invalid))->assertStatus(422)->assertSee('Token pengiriman tidak berlaku');
        }
        $this->assertDatabaseCount('lost_found_items', 0);
        $this->assertDatabaseCount('lost_found_item_histories', 0);
        $this->post(self::SUBMIT, $this->payload($token))->assertStatus(303);
    }

    public function test_database_rejects_uuid_collision_without_disclosing_the_other_owner(): void
    {
        $this->signIn($this->user());
        $token = $this->formToken();
        [, , $uuid] = explode('|', Crypt::decryptString($token));
        LostFoundItem::create([
            'public_id' => $uuid, 'reporter_user_id' => $this->user()->id, 'item_type' => 'lost',
            'category' => 'bags', 'title' => 'Laporan privat lainnya', 'status' => 'submitted',
        ]);

        $this->post(self::SUBMIT, $this->payload($token))->assertStatus(503)
            ->assertHeaderMissing('Location')->assertDontSee('Laporan privat lainnya');
        $this->assertDatabaseCount('lost_found_items', 1);
        $this->assertDatabaseCount('lost_found_item_histories', 0);
    }

    public function test_rate_limit_is_per_student_and_returns_retry_information(): void
    {
        $this->freezeTime();
        $this->signIn($this->user());
        $payload = $this->payload($this->formToken());
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(self::SUBMIT, $payload)->assertStatus(303);
        }
        $this->post(self::SUBMIT, $payload)->assertStatus(429)->assertHeader('Retry-After', '60')
            ->assertHeaderContains('Cache-Control', 'no-store')->assertSee('Terlalu banyak percobaan');
        $this->signIn($this->user());
        $this->post(self::SUBMIT, $this->payload($this->formToken()))->assertStatus(303);
        $this->assertDatabaseCount('lost_found_items', 2);
    }

    public function test_failed_history_insert_rolls_back_item_and_allows_same_token_retry(): void
    {
        $this->signIn($this->user());
        $payload = $this->payload($this->formToken());
        DB::unprepared("CREATE TRIGGER fail_history BEFORE INSERT ON lost_found_item_histories BEGIN SELECT RAISE(ABORT, 'internal_failure_marker'); END");

        $this->post(self::SUBMIT, $payload)->assertStatus(503)->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Penyimpanan laporan belum dapat dikonfirmasi')->assertDontSee('internal_failure_marker')
            ->assertDontSee('Laporan barang hilang telah diterima');
        $this->assertDatabaseCount('lost_found_items', 0);
        $this->assertDatabaseCount('lost_found_item_histories', 0);
        DB::unprepared('DROP TRIGGER fail_history');
        $this->post(self::SUBMIT, $payload)->assertStatus(303);
        $this->assertDatabaseCount('lost_found_items', 1);
        $this->assertDatabaseCount('lost_found_item_histories', 1);
    }

    public function test_existing_api_retains_validation_envelope_and_lecturer_found_submission(): void
    {
        $lecturer = $this->user('lecturer');
        Sanctum::actingAs($lecturer);
        $api = route('api.v1.lost-found.my-items.store');
        $payload = array_diff_key($this->payload('unused'), ['_token' => true, '_submission' => true]) + ['type' => 'found'];
        $this->postJson($api, array_replace($payload, ['incident_date' => now('Asia/Jakarta')->addDay()->toDateString()]))
            ->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED')
            ->assertJsonPath('errors.incident_date.0', 'Tanggal kejadian tidak boleh di masa mendatang.');
        $this->postJson($api, $payload)->assertCreated()->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'found')->assertJsonPath('data.status', 'submitted')->assertJsonPath('data.photo_url', null);
        $this->assertDatabaseHas('lost_found_items', ['reporter_user_id' => $lecturer->id, 'item_type' => 'found']);
    }

    public function test_existing_student_api_can_submit_a_lost_item_with_a_private_photo(): void
    {
        Storage::fake('local');
        $student = $this->user();
        Sanctum::actingAs($student);
        $api = route('api.v1.lost-found.my-items.store');
        $payload = array_diff_key($this->payload('unused'), ['_token' => true, '_submission' => true]) + ['type' => 'lost'];
        $response = $this->post($api, $payload + ['photo' => UploadedFile::fake()->image('uji.png')], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.type', 'lost')->assertJsonPath('data.status', 'submitted');
        $item = LostFoundItem::where('public_id', $response->json('data.id'))->sole();
        $response->assertJsonPath('data.photo_url', route('api.v1.lost-found.my-items.photo', $item->public_id, false));
        $this->assertSame($student->id, $item->reporter_user_id);
        $this->assertSame('image/png', $item->photo_mime_type);
        Storage::disk('local')->assertExists($item->photo_path);
    }

    private function user(string $role = 'student'): User
    {
        return User::create([
            'login_id' => 'UJI-'.Str::random(8), 'name' => 'Akun sintetis', 'password' => 'uji-terisolasi', 'role' => $role, 'is_active' => true,
        ]);
    }

    private function signIn(User $student): void
    {
        $this->actingAs($student, 'web')->withSession([StudentSessionController::SESSION_KEY => true, '_token' => 'csrf-test']);
    }

    private function formToken(?TestResponse $response = null): string
    {
        $response ??= $this->get(self::FORM)->assertOk()->assertHeaderContains('Cache-Control', 'no-store');

        return $response->viewData('token');
    }

    private function payload(string $token, string $csrf = 'csrf-test'): array
    {
        return [
            '_token' => $csrf, '_submission' => $token, 'category' => 'bags', 'title' => 'Tas biru uji',
            'description' => 'Tas biru berbahan kain', 'location_description' => 'Area lobi uji',
            'incident_date' => now('Asia/Jakarta')->toDateString(),
        ];
    }
}
