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

final class StudentLostFoundSubmissionTest extends TestCase
{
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

    #[DataProvider('reportTypes')]
    public function test_guest_and_admin_cannot_use_either_route_and_admin_remains_signed_in(string $type): void
    {
        $this->withSession(['_token' => 'csrf-test']);
        $form = route("portal.lost-found.{$type}.create");
        $submit = $this->submitPath($type);
        $this->get($form)->assertRedirect(route('portal.login'))->assertHeaderContains('Cache-Control', 'no-store');
        $this->post($submit, ['_token' => 'csrf-test'])->assertRedirect(route('portal.login'));

        $admin = $this->user('admin');
        $this->actingAs($admin, 'admin');
        $this->get($form)->assertRedirect(route('portal.login'))->assertHeaderContains('Cache-Control', 'no-store');
        $this->post($submit, ['_token' => 'csrf-test'])->assertRedirect(route('portal.login'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseCount('lost_found_items', 0);
    }

    #[DataProvider('invalidAccounts')]
    public function test_revoked_student_cannot_submit(string $type, array $change): void
    {
        $student = $this->user();
        $this->post('/masuk', ['login_id' => $student->login_id, 'password' => 'uji-terisolasi'])->assertRedirect(route('portal.account'));
        $payload = $this->payload($this->formToken(type: $type), session()->token());
        $sessionId = session()->getId();
        DB::table('users')->where('id', $student->id)->update($change);
        Auth::forgetGuards();

        $this->withCookie(config('session.cookie').'_student', $sessionId)->post($this->submitPath($type), $payload)
            ->assertForbidden()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertGuest('student');
        $this->assertDatabaseCount('lost_found_items', 0);
    }

    public static function invalidAccounts(): array
    {
        $cases = [];
        foreach (self::reportTypes() as [$type]) {
            foreach (StudentClassroomTest::invalidAccountChanges() as $label => [$change]) {
                $cases[$type.' '.$label] = [$type, $change];
            }
        }

        return $cases;
    }

    public static function reportTypes(): array
    {
        return ['hilang' => ['lost'], 'ditemukan' => ['found']];
    }

    #[DataProvider('reportTypes')]
    public function test_workflow_revalidates_student_role_even_if_the_guard_has_a_stale_user(string $type): void
    {
        $student = $this->user();
        $this->signIn($student);
        $payload = $this->payload($this->formToken(type: $type));
        DB::table('users')->where('id', $student->id)->update(['role' => 'lecturer']);
        $this->assertSame('student', Auth::guard('student')->user()->role);

        $this->post($this->submitPath($type), $payload)->assertForbidden()->assertSessionMissing(StudentSessionController::SESSION_KEY);
        $this->assertDatabaseCount('lost_found_items', 0);
    }

    #[DataProvider('reportTypes')]
    public function test_form_body_csrf_is_required_even_for_same_origin_and_header_tokens(string $type): void
    {
        $this->signIn($this->user());
        $payload = $this->payload($this->formToken(type: $type));
        unset($payload['_token']);
        foreach ([[], ['Sec-Fetch-Site' => 'same-origin', 'X-CSRF-TOKEN' => 'csrf-test']] as $headers) {
            $this->post($this->submitPath($type).'?_token=csrf-test', $payload, $headers)->assertStatus(419)
                ->assertSee('Sesi formulir sudah berakhir')->assertHeaderContains('Cache-Control', 'no-store');
            $this->post($this->submitPath($type), $payload + ['_token' => 'salah'], $headers)->assertStatus(419);
        }
        $this->assertDatabaseCount('lost_found_items', 0);
    }

    #[DataProvider('reportTypes')]
    public function test_submission_is_private_atomic_visible_to_moderators_and_escaped(string $type): void
    {
        $this->freezeTime();
        $student = $this->user();
        $this->signIn($student);
        $this->get(route('portal.lost-found.mine'))->assertOk()
            ->assertSee(route('portal.lost-found.lost.create'))->assertSee('Laporkan Barang Hilang')
            ->assertSee(route('portal.lost-found.found.create'))->assertSee('Laporkan Barang Ditemukan');
        $title = '<script>judul uji</script>';
        $description = '<img src=x onerror=alert(1)> deskripsi uji';
        $response = $this->post($this->submitPath($type).'?return_url=https://example.invalid', array_replace($this->payload($this->formToken(type: $type)), [
            'title' => $title, 'description' => $description,
        ]))->assertStatus(303)->assertHeaderContains('Cache-Control', 'no-store');

        $item = LostFoundItem::query()->sole();
        $this->assertTrue(Str::isUuid($item->public_id));
        $response->assertRedirect(route('portal.lost-found.mine.show', $item->public_id));
        $this->assertDatabaseHas('lost_found_items', [
            'id' => $item->id, 'reporter_user_id' => $student->id, 'item_type' => $type, 'status' => 'submitted', 'photo_path' => null,
        ]);
        $this->assertDatabaseCount('lost_found_item_histories', 1);
        $this->assertDatabaseHas('lost_found_item_histories', [
            'lost_found_item_id' => $item->id, 'actor_user_id' => $student->id, 'from_status' => null, 'to_status' => 'submitted',
        ]);
        $this->get($response->headers->get('Location'))->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee($type === 'found' ? 'Laporan barang temuan telah diterima' : 'Laporan barang hilang telah diterima')->assertSee(e($title), false)->assertSee(e($description), false)
            ->assertDontSee($title, false)->assertDontSee($description, false);
        $this->get(route('portal.lost-found.mine'))->assertOk()->assertSee($title);
        $this->get(route('portal.lost-found.index'))->assertOk()->assertDontSee($title);
        $this->get(route('portal.lost-found.show', $item->public_id))->assertNotFound();
        $this->getJson(route('api.v1.lost-found.items.index'))->assertOk()->assertJsonCount(0, 'data');

        $this->signIn($this->user());
        $this->get($response->headers->get('Location'))->assertNotFound();
        $this->get(route('portal.lost-found.mine'))->assertOk()->assertDontSee($title);

        $this->actingAs($this->user('admin'), 'admin')->withSession([StudentSessionController::SESSION_KEY => false]);
        $this->get(route('admin.lost-found.index', ['status' => 'submitted']))->assertOk()->assertSee($title);
    }

    #[DataProvider('reportTypes')]
    public function test_tampering_unexpected_uploads_and_bad_input_are_rejected_with_text_feedback(string $type): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 3)->setTime(18, 0));
        $this->signIn($this->user());
        $payload = $this->payload($this->formToken(type: $type));

        $this->post($this->submitPath($type), $payload + [
            'reporter_user_id' => 99, 'status' => 'published', 'type' => 'found', 'reportType' => 'lost', 'public_id' => Str::uuid()->toString(),
            'is_public' => true, 'history' => ['to_status' => 'published'], 'photo_path' => 'tidak-diizinkan',
        ])->assertStatus(422)->assertSee('Ada isian yang tidak dikenali')->assertHeaderContains('Cache-Control', 'no-store');
        $this->post($this->submitPath($type), $payload + ['file_rahasia' => UploadedFile::fake()->create('uji.jpg', 1, 'image/jpeg')])
            ->assertStatus(422)->assertSee('Hapus lampiran');
        $this->post($this->submitPath($type), array_replace($payload, [
            'category' => 'inactive-fixture', 'title' => '', 'description' => str_repeat('a', 5001),
            'location_description' => 'x', 'incident_date' => '2026-12-05',
        ]))->assertStatus(422)->assertSee('Pilihan kategori barang tidak tersedia')->assertSee('Kolom nama barang wajib diisi')
            ->assertSee('Kolom deskripsi barang melampaui batas')->assertSee('Kolom perkiraan lokasi terlalu singkat')
            ->assertSee('Tanggal kejadian tidak boleh di masa mendatang')->assertSee('aria-describedby="laporan-title-error"', false);
        $this->post($this->submitPath($type), array_replace($payload, ['incident_date' => '2026-11-31']))
            ->assertStatus(422)->assertSee('Gunakan format tanggal YYYY-MM-DD');
        $this->assertDatabaseCount('lost_found_items', 0);
        $this->post($this->submitPath($type), $payload)->assertStatus(303);
        $this->assertSame('2026-12-04', LostFoundItem::query()->sole()->incident_date->toDateString());
    }

    #[DataProvider('reportTypes')]
    public function test_replay_is_scoped_to_student_and_distinct_tokens_accept_identical_text(string $type): void
    {
        $student = $this->user();
        $this->signIn($student);
        $first = $this->payload($this->formToken(type: $type));
        $second = $this->payload($this->formToken(type: $type));
        $firstResponse = $this->post($this->submitPath($type), $first)->assertStatus(303);
        $this->post($this->submitPath($type), $first)->assertStatus(303)->assertRedirect($firstResponse->headers->get('Location'));
        $secondResponse = $this->post($this->submitPath($type), $second)->assertStatus(303);
        $this->assertNotSame($firstResponse->headers->get('Location'), $secondResponse->headers->get('Location'));

        $this->signIn($this->user());
        $this->post($this->submitPath($type), $first)->assertStatus(422)->assertSee('Token pengiriman tidak berlaku')
            ->assertDontSee($firstResponse->headers->get('Location'));
        $this->assertDatabaseCount('lost_found_items', 2);
        $this->assertDatabaseCount('lost_found_item_histories', 2);
    }

    #[DataProvider('reportTypes')]
    public function test_expired_token_is_rejected_and_form_can_recover(string $type): void
    {
        $this->signIn($this->user());
        $payload = $this->payload($this->formToken(type: $type));
        $this->travel(2)->hours();
        $invalid = $this->post($this->submitPath($type), $payload)->assertStatus(422)->assertSee('Token pengiriman tidak berlaku');
        $this->assertDatabaseCount('lost_found_items', 0);
        $this->post($this->submitPath($type), array_replace($payload, ['_submission' => $this->formToken($invalid, $type)]))->assertStatus(303);
    }

    #[DataProvider('reportTypes')]
    public function test_malformed_modified_and_wrong_purpose_tokens_are_rejected(string $type): void
    {
        $this->signIn($this->user());
        $token = $this->formToken(type: $type);
        $encrypted = json_decode(base64_decode($token), true, flags: JSON_THROW_ON_ERROR);
        $encrypted['value'][0] = $encrypted['value'][0] === 'A' ? 'B' : 'A';
        [, $owner, $uuid, $expires] = explode('|', Crypt::decryptString($token));
        foreach (['format-tidak-valid', base64_encode(json_encode($encrypted)), Crypt::encryptString("other-operation|{$owner}|{$uuid}|{$expires}")] as $invalid) {
            $this->post($this->submitPath($type), $this->payload($invalid))->assertStatus(422)->assertSee('Token pengiriman tidak berlaku');
        }
        $this->assertDatabaseCount('lost_found_items', 0);
        $this->assertDatabaseCount('lost_found_item_histories', 0);
        $this->post($this->submitPath($type), $this->payload($token))->assertStatus(303);
    }

    #[DataProvider('reportTypes')]
    public function test_database_rejects_uuid_collision_without_disclosing_the_other_owner(string $type): void
    {
        $this->signIn($this->user());
        $token = $this->formToken(type: $type);
        [, , $uuid] = explode('|', Crypt::decryptString($token));
        LostFoundItem::create([
            'public_id' => $uuid, 'reporter_user_id' => $this->user()->id, 'item_type' => $type,
            'category' => 'bags', 'title' => 'Laporan privat lainnya', 'status' => 'submitted',
        ]);

        $this->post($this->submitPath($type), $this->payload($token))->assertStatus(503)
            ->assertHeaderMissing('Location')->assertDontSee('Laporan privat lainnya');
        $this->assertDatabaseCount('lost_found_items', 1);
        $this->assertDatabaseCount('lost_found_item_histories', 0);
    }

    public function test_report_entry_points_explain_their_purpose_and_reject_tokens_for_the_other_type(): void
    {
        $this->signIn($this->user());
        $lostForm = $this->get('/akun/barang-hilang/laporan/baru')->assertOk()->assertSee('Laporkan Barang Hilang');
        $foundForm = $this->get('/akun/barang-temuan/laporan/baru?reportType=lost')->assertOk()
            ->assertSee('Laporkan Barang Ditemukan')->assertSee('setelah Admin meninjau dan memublikasikan laporan')
            ->assertSee('nomor seri, kata sandi, PIN, nomor identitas')->assertSee('verifikasi secara privat')
            ->assertSee('aria-describedby="laporan-description-bantuan laporan-privasi"', false);
        $lost = $this->payload($this->formToken($lostForm));
        $found = $this->payload($this->formToken($foundForm));

        $this->post($this->submitPath('found'), $lost)->assertStatus(422)->assertSee('Token pengiriman tidak berlaku');
        $this->post($this->submitPath('lost'), $found)->assertStatus(422)->assertSee('Token pengiriman tidak berlaku');
        $this->assertDatabaseCount('lost_found_items', 0);
        $this->post('/akun/barang-hilang/laporan', $lost)->assertStatus(303);
        $this->post('/akun/barang-temuan/laporan?reportType=lost', $found)->assertStatus(303);

        $this->assertDatabaseCount('lost_found_items', 2);
        $this->assertDatabaseCount('lost_found_item_histories', 2);
        $this->assertSame(['lost', 'found'], LostFoundItem::query()->orderBy('id')->pluck('item_type')->all());
        $this->get(route('portal.lost-found.mine'))->assertOk()->assertSee('Barang hilang')->assertSee('Barang temuan');
    }

    public function test_completed_submissions_reject_cross_purpose_replay_and_accept_the_legacy_lost_token_format(): void
    {
        $student = $this->user();
        $this->signIn($student);
        $legacyLostToken = Crypt::encryptString(implode('|', ['student-lost-item', $student->id, Str::uuid(), now()->addHour()->timestamp]));
        $lost = $this->payload($legacyLostToken);
        $found = $this->payload($this->formToken(type: 'found'));

        $this->post($this->submitPath('lost'), $lost)->assertStatus(303);
        $this->post($this->submitPath('found'), $found)->assertStatus(303);

        $this->post($this->submitPath('found'), $lost)->assertStatus(422)
            ->assertHeaderMissing('Location')->assertSee('Token pengiriman tidak berlaku');
        $this->post($this->submitPath('lost'), $found)->assertStatus(422)
            ->assertHeaderMissing('Location')->assertSee('Token pengiriman tidak berlaku');
        $this->assertDatabaseCount('lost_found_items', 2);
        $this->assertDatabaseCount('lost_found_item_histories', 2);
    }

    public function test_rate_limit_is_shared_by_both_types_and_scoped_to_the_student(): void
    {
        $this->freezeTime();
        $this->signIn($this->user());
        $payloads = [
            'lost' => $this->payload($this->formToken(type: 'lost')),
            'found' => $this->payload($this->formToken(type: 'found')),
        ];
        foreach (['lost', 'found', 'lost', 'found', 'lost'] as $type) {
            $this->post($this->submitPath($type), $payloads[$type])->assertStatus(303);
        }
        foreach (['found', 'lost'] as $type) {
            $this->post($this->submitPath($type), $this->payload($this->formToken(type: $type)))
                ->assertStatus(429)->assertHeader('Retry-After', '60')
                ->assertHeaderContains('Cache-Control', 'no-store')->assertSee('Terlalu banyak percobaan');
        }
        $this->signIn($this->user());
        $this->post($this->submitPath('found'), $this->payload($this->formToken(type: 'found')))->assertStatus(303);
        $this->assertDatabaseCount('lost_found_items', 3);
    }

    #[DataProvider('reportTypes')]
    public function test_failed_history_insert_rolls_back_item_and_allows_same_token_retry(string $type): void
    {
        $this->signIn($this->user());
        $payload = $this->payload($this->formToken(type: $type));
        DB::unprepared("CREATE TRIGGER fail_history BEFORE INSERT ON lost_found_item_histories BEGIN SELECT RAISE(ABORT, 'internal_failure_marker'); END");

        $this->post($this->submitPath($type), $payload)->assertStatus(503)->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Penyimpanan laporan belum dapat dikonfirmasi')->assertDontSee('internal_failure_marker')
            ->assertDontSee($type === 'found' ? 'Laporan barang temuan telah diterima' : 'Laporan barang hilang telah diterima');
        $this->assertDatabaseCount('lost_found_items', 0);
        $this->assertDatabaseCount('lost_found_item_histories', 0);
        DB::unprepared('DROP TRIGGER fail_history');
        $this->post($this->submitPath($type), $payload)->assertStatus(303);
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

    private function gallerySchema(): object
    {
        Storage::fake('local');
        $migration = require database_path('migrations/2026_12_18_000001_add_item_media_to_lost_found_items.php');
        $migration->up();
        Schema::table('lost_found_items', fn (Blueprint $t) => $t->timestamp('reviewed_at')->nullable());
        Schema::table('lost_found_item_histories', fn (Blueprint $t) => $t->text('note')->nullable());
        (require database_path('migrations/2026_12_04_000001_create_in_app_notifications.php'))->up();

        return $migration;
    }

    public function test_gallery_publishing_is_explicit_and_removal_revokes_access(): void
    {
        $migration = $this->gallerySchema();
        $this->signIn($this->user());
        $token = $this->formToken();
        $payload = $this->payload($token) + ['brand' => 'Kanvas', 'color' => 'Biru', 'features' => 'Saku depan'];
        $photos = fn () => array_map(fn ($i) => UploadedFile::fake()->image("foto$i.jpg", 800, 600), range(1, 3));
        foreach ([1, 2] as $_) {
            $this->post($this->submitPath('lost'), $payload + ['photos' => $photos()])->assertStatus(303);
            $this->assertCount(6, Storage::disk('local')->allFiles());
        }
        $item = LostFoundItem::sole();
        $ids = array_column($item->gallery(false), 'id');
        $this->assertCount(3, $ids);
        $url = fn ($i) => route('api.v1.lost-found.gallery', [$item->public_id, $ids[$i]]);
        $this->get($url(0))->assertNotFound();
        $this->get(route('admin.lost-found.review-image', [$item, $ids[0]]))->assertRedirect();
        $admin = $this->user('admin');
        $this->actingAs($admin, 'admin')->withSession([StudentSessionController::SESSION_KEY => false]);
        $this->get(route('admin.lost-found.review-image', [$item, $ids[0]]))->assertOk();
        app(\App\Services\LostFoundWorkflow::class)->moderateItem($item, $admin, 'published', null, [$ids[1], $ids[2]], null, $item->photoRevision());
        $this->get($url(0))->assertNotFound();
        $this->get($url(1))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($url(1).'?thumb=1')->assertOk();
        $this->get(route('portal.lost-found.show', $item->public_id))->assertOk()->assertSee('Kanvas')
            ->assertSee($ids[1])->assertDontSee($ids[0])->assertDontSee($item->gallery(false)[0]['key']);
        $this->getJson(route('api.v1.lost-found.items.show', $item->public_id))->assertJsonPath('data.images', [$ids[1], $ids[2]]);
        $this->delete(route('admin.lost-found.remove-image', [$item, $ids[1]]), ['reason' => 'Identitas terlihat'])->assertRedirect();
        $this->get($url(1))->assertNotFound();
        $this->assertSame($admin->id, $item->refresh()->item_media['images'][1]['removed_by']);
        $this->assertCount(4, Storage::disk('local')->allFiles());
        DB::table('lost_found_claims')->insert(['lost_found_item_id' => $item->id, 'status' => 'approved', 'public_id' => (string) Str::uuid()]);
        $this->get($url(2))->assertNotFound();
        $migration->down();
        $this->assertFalse(Schema::hasColumn('lost_found_items', 'item_media'));
        $this->assertDatabaseCount('lost_found_items', 1);
    }

    public function test_review_confirmation_selective_publication_and_revision_conflict(): void
    {
        $this->gallerySchema();
        $this->signIn($this->user());
        $this->post($this->submitPath('lost'), $this->payload($this->formToken()) + [
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ])->assertStatus(303);
        $item = LostFoundItem::sole();
        $ids = array_column($item->gallery(false), 'id');
        $publish = route('admin.lost-found.moderate', $item);
        $manage = route('admin.lost-found.photos', $item);
        $this->patch($manage, [])->assertRedirect(route('admin.login'));
        $this->actingAs($this->user('admin'), 'admin')->withSession([StudentSessionController::SESSION_KEY => false]);
        $choice = ['status' => 'published', 'photo_revision' => $item->photoRevision()];
        $this->post($publish, $choice)->assertSessionHasErrors(['reviewed', 'private_only']);
        $this->assertSame('submitted', $item->refresh()->status);
        $this->post($publish, $choice + ['reviewed' => '1', 'approved_images' => [$ids[1]]])->assertRedirect();
        $this->assertSame([$ids[1]], array_column($item->refresh()->gallery(), 'id'));
        $this->assertSame('published', $item->status);
        $count = $item->histories()->count();
        $edit = ['reviewed' => '1', 'photo_revision' => $item->photoRevision(), 'approved_images' => $ids, 'main_image' => $ids[0]];
        $this->patch($manage, $edit)->assertRedirect();
        $this->assertSame($ids, array_column($item->refresh()->gallery(), 'id'));
        $this->patch($manage, $edit)->assertSessionHasErrors('approved_images');
        $this->patch($manage, ['reviewed' => '1', 'private_only' => '1', 'photo_revision' => $item->photoRevision()])->assertRedirect();
        $this->assertSame([], $item->refresh()->gallery());
        $this->assertCount(2, $item->gallery(false));
        $this->assertCount(3, $item->item_media['photo_history']);
        $this->assertSame($count, $item->histories()->count());
        $this->assertSame('published', $item->status);
    }

    public function test_publication_without_uploads_still_requires_confirmation(): void
    {
        $this->gallerySchema();
        $this->signIn($this->user());
        $this->post($this->submitPath('lost'), $this->payload($this->formToken()))->assertStatus(303);
        $item = LostFoundItem::sole();
        $this->actingAs($this->user('admin'), 'admin')->withSession([StudentSessionController::SESSION_KEY => false]);
        $url = route('admin.lost-found.moderate', $item);
        $this->post($url, ['status' => 'published'])->assertSessionHasErrors('reviewed');
        $this->post($url, ['status' => 'published', 'reviewed' => '1'])->assertRedirect();
        $this->assertSame('published', $item->refresh()->status);
        $this->assertSame([], $item->gallery());
    }

    public function test_photo_decision_is_visible_only_to_owner_even_if_report_is_published(): void
    {
        $this->gallerySchema();
        $student = $this->user();
        $this->signIn($student);
        $this->post($this->submitPath('lost'), $this->payload($this->formToken()) + [
            'photos' => [UploadedFile::fake()->image('tas.jpg')],
        ])->assertStatus(303);
        $item = LostFoundItem::sole();
        $id = $item->gallery(false)[0]['id'];
        $owner = route('portal.lost-found.mine.show', $item->public_id);
        $this->get($owner)->assertOk()->assertSee('1 foto menunggu peninjauan Admin')->assertDontSee($id);
        app(\App\Services\LostFoundWorkflow::class)->moderateItem($item, $this->user('admin'), 'published', null, [], null, $item->photoRevision());
        $this->get($owner)->assertOk()->assertSee('Foto tetap privat');
        $this->get(route('portal.lost-found.show', $item->public_id))->assertOk()
            ->assertSee('Ilustrasi kategori')->assertDontSee('Foto tetap privat')->assertDontSee($id);
        $this->get(route('api.v1.lost-found.gallery', [$item->public_id, $id]))->assertNotFound();
        Sanctum::actingAs($student);
        $this->getJson(route('api.v1.lost-found.my-items.show', $item->public_id))->assertOk()
            ->assertJsonPath('data.photo_status', $item->fresh()->ownerPhotoStatus())->assertDontSee($id);
    }

    public function test_gallery_rejects_invalid_files_and_supports_api_retries(): void
    {
        $this->gallerySchema();
        Sanctum::actingAs($this->user());
        $url = route('api.v1.lost-found.my-items.store');
        $payload = array_diff_key($this->payload('unused'), ['_token' => true, '_submission' => true]) + ['type' => 'found'];
        $image = fn () => UploadedFile::fake()->image('tas.png', 600, 400);
        foreach ([
            [UploadedFile::fake()->createWithContent('rusak.jpg', '<script>invalid</script>')],
            [$image()->size(5121)],
            [UploadedFile::fake()->image('besar.png', 4097, 2)],
            [$image(), $image(), $image(), $image()],
        ] as $files) {
            $this->post($url, $payload + ['photos' => $files], ['Accept' => 'application/json'])->assertStatus(422);
        }
        $this->assertCount(0, Storage::disk('local')->allFiles());
        $this->travel(2)->minutes();
        foreach ([1, 2, 3] as $count) {
            $this->post($url, $payload + ['photos' => array_map($image, range(1, $count))], ['Accept' => 'application/json'])->assertCreated();
            $this->assertCount($count, LostFoundItem::latest('id')->first()->gallery(false));
        }
    }

    private function user(string $role = 'student'): User
    {
        return User::create([
            'login_id' => 'UJI-'.Str::random(8), 'name' => 'Akun sintetis', 'password' => 'uji-terisolasi', 'role' => $role, 'is_active' => true,
        ]);
    }

    private function signIn(User $student): void
    {
        $this->actingAs($student, 'student')->withSession([StudentSessionController::SESSION_KEY => true, '_token' => 'csrf-test']);
    }

    private function formToken(?TestResponse $response = null, string $type = 'lost'): string
    {
        $response ??= $this->get(route("portal.lost-found.{$type}.create"))->assertOk()->assertHeaderContains('Cache-Control', 'no-store');

        return $response->viewData('token');
    }

    private function submitPath(string $type): string
    {
        return route("portal.lost-found.{$type}.store", absolute: false);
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
