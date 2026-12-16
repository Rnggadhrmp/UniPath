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
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class StudentLostFoundClaimTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        StudentSessionTest::createAccountSchema();
        PortalLostFoundTest::createLostFoundSchema();
        Schema::table('lost_found_claims', function (Blueprint $table): void {
            $table->unsignedBigInteger('reviewed_by_user_id')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('evidence_photo_mime_type')->nullable();
            $table->timestamps();
        });
    }

    public function test_guests_and_admins_are_rejected_without_invalidating_admin_sessions(): void
    {
        $paths = [route('portal.lost-found.claims'), route('portal.lost-found.claims.show', (string) Str::uuid())];
        foreach ($paths as $path) {
            $this->get($path)->assertRedirect(route('portal.login'))
                ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store');
        }
        $this->get('/masuk')->assertOk()->assertDontSee(route('portal.lost-found.claims'));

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
    public function test_invalid_student_accounts_are_revoked(array $change): void
    {
        [$item] = $this->item($this->user('UJI-OWNER'), 'Barang uji');
        $claim = $this->claim($this->user('UJI-A'), $item);
        $student = User::where('login_id', 'UJI-A')->firstOrFail();
        $this->login($student);
        $sessionId = session()->getId();
        DB::table('users')->where('id', $student->id)->update($change);
        Auth::forgetGuards();

        $this->withCookie(config('session.cookie').'_student', $sessionId)->get(route('portal.lost-found.claims.show', $claim))
            ->assertForbidden()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSessionMissing(StudentSessionController::SESSION_KEY)->assertDontSee('Detail klaim');
        $this->assertGuest('student');
    }

    public static function invalidAccountChanges(): array
    {
        return StudentClassroomTest::invalidAccountChanges();
    }

    public function test_claimant_ownership_is_separate_from_item_reporter_ownership(): void
    {
        $reporter = $this->user('UJI-REPORTER');
        $claimantA = $this->user('UJI-A');
        $claimantB = $this->user('UJI-B');
        [$item, $itemId] = $this->item($reporter, 'Barang bersama yang masih publik');
        $claimA = $this->claim($claimantA, $item, 'approved');
        $claimB = $this->claim($claimantB, $item);
        $this->login($reporter);
        $this->get(route('portal.lost-found.claims'))->assertOk()->assertSee('Anda belum pernah mengajukan klaim.')
            ->assertDontSee($claimA)->assertDontSee($claimB);
        $this->get(route('portal.lost-found.claims.show', $claimB))->assertNotFound();

        $this->post('/keluar')->assertRedirect();
        $this->login($claimantA);
        $this->get(route('portal.lost-found.claims'))->assertOk()->assertSee('Disetujui')
            ->assertDontSee('Barang bersama yang masih publik')->assertDontSee('UJI-REPORTER')->assertDontSee('UJI-B');
        $this->get(route('portal.lost-found.claims.show', $claimA))->assertOk()->assertSee('Detail klaim')
            ->assertSee($claimA)->assertSee('Informasi barang tidak tersedia.')
            ->assertDontSee('Barang bersama yang masih publik');
        $this->get(route('portal.lost-found.claims.show', $claimB))->assertNotFound();

        $this->post('/keluar')->assertRedirect();
        $this->login($claimantB);
        $this->get(route('portal.lost-found.claims'))->assertOk()->assertSee('Menunggu tinjauan')
            ->assertDontSee(route('portal.lost-found.claims.show', $claimA));
    }

    public function test_mobile_duplicate_claim_returns_the_safe_item_error(): void
    {
        $claimant = $this->user('UJI-CLAIMANT');
        [$item] = $this->item($this->user('UJI-REPORTER'), 'Barang uji');
        $this->claim($claimant, $item);
        Sanctum::actingAs($claimant);

        $this->post(route('api.v1.lost-found.claims.store', $item), [
            'evidence_description' => 'Gantungan sintetis untuk bukti uji.',
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_FAILED')
            ->assertJsonPath('message', 'Data permintaan tidak valid.')
            ->assertJsonPath('errors.item.0', 'Anda sudah memiliki klaim yang menunggu tinjauan untuk barang ini.');
        $this->assertDatabaseCount('lost_found_claims', 1);
    }

    public function test_private_or_removed_item_metadata_stays_hidden_and_claims_remain_visible(): void
    {
        $claimant = $this->user('UJI-A');
        [$approvedItem] = $this->item($this->user('UJI-REPORTER'), 'JUDUL-BARANG-DITUTUP', 'published');
        [$draftItem] = $this->item($this->user('UJI-REPORTER-2'), 'JUDUL-BARANG-PRIVAT', 'submitted');
        [$rejectedItem] = $this->item($this->user('UJI-REPORTER-3'), 'JUDUL-BARANG-DITOLAK', 'rejected');
        $approved = $this->claim($claimant, $approvedItem, 'approved');
        $hidden = $this->claim($claimant, $draftItem);
        $rejected = $this->claim($claimant, $rejectedItem, 'rejected');
        DB::table('lost_found_claims')->where('public_id', $approved)->update([
            'evidence_description' => 'JAWABAN-VERIFIKASI-RAHASIA',
            'evidence_photo_path' => 'lost-found/claim-evidence/rahasia.png',
            'reviewed_by_user_id' => 970001, 'rejection_reason' => 'ALASAN-INTERNAL-RAHASIA',
        ]);
        $this->login($claimant);
        $tables = ['lost_found_items', 'lost_found_claims'];
        $snapshot = fn () => array_map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson(), $tables);
        $before = $snapshot();
        $list = $this->get(route('portal.lost-found.claims'))->assertOk()
            ->assertSee('Menunggu tinjauan')->assertSee('Disetujui')->assertSee('Ditolak')
            ->assertSee('Klaim barang · '.$hidden)->assertDontSee('JUDUL-BARANG-PRIVAT')
            ->assertDontSee('JUDUL-BARANG-DITOLAK');
        $detail = $this->get(route('portal.lost-found.claims.show', $hidden))->assertOk()
            ->assertSee($hidden)->assertSee('Informasi barang tidak tersedia.')
            ->assertDontSee('JUDUL-BARANG-PRIVAT')->assertDontSee('lokasi rahasia');
        $approvedDetail = $this->get(route('portal.lost-found.claims.show', $approved))->assertOk()
            ->assertSee($approved)->assertSee('Informasi barang tidak tersedia.')
            ->assertDontSee('JUDUL-BARANG-DITUTUP');
        $rejectedDetail = $this->get(route('portal.lost-found.claims.show', $rejected))->assertOk()
            ->assertSee($rejected)->assertSee('Informasi barang tidak tersedia.')
            ->assertDontSee('JUDUL-BARANG-DITOLAK');

        foreach ([$list, $detail, $approvedDetail, $rejectedDetail] as $response) {
            $response->assertDontSee('UJI-REPORTER')->assertDontSee('970001')
                ->assertDontSee('JAWABAN-VERIFIKASI-RAHASIA')->assertDontSee('rahasia.png')
                ->assertDontSee('ALASAN-INTERNAL-RAHASIA')->assertDontSee('evidence_description')
                ->assertDontSee('evidence_photo_path')->assertDontSee('lost_found_claim_histories');
        }
        $this->assertSame($before, $snapshot());
    }

    public function test_invalid_foreign_and_unknown_claim_uuids_have_equivalent_not_found_responses(): void
    {
        [$item] = $this->item($this->user('UJI-REPORTER'), 'Barang uji');
        $claim = $this->claim($this->user('UJI-B'), $item);
        $this->login($this->user('UJI-A'));
        $denied = $this->get(route('portal.lost-found.claims.show', $claim))
            ->assertNotFound()->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store');
        foreach (['uuid-rusak', '1', (string) Str::uuid()] as $identifier) {
            $unknown = $this->get(route('portal.lost-found.claims.show', $identifier))
                ->assertNotFound()->assertDontSee($claim);
            $this->assertSame($denied->getContent(), $unknown->getContent());
        }
    }

    public function test_pagination_empty_history_and_claim_queries_are_batched(): void
    {
        $claimant = $this->user('UJI-A');
        $owner = $this->user('UJI-OWNER');
        [$item] = $this->item($owner, 'Barang publik');
        $ids = [];
        for ($i = 1; $i <= 9; $i++) {
            $ids[] = $this->claim($claimant, $item);
        }
        $otherClaim = $this->claim($this->user('UJI-B'), $item);
        $this->login($claimant);
        $queries = [];
        DB::listen(function (QueryExecuted $event) use (&$queries): void {
            if (preg_match('/\bfrom "(lost_found_claims|lost_found_items)"/', $event->sql, $matches)) {
                $queries[] = $matches[1];
            }
        });
        $first = $this->get(route('portal.lost-found.claims', ['claimant_user_id' => 987654]))
            ->assertOk()->assertSee('Berikutnya')->assertDontSee($otherClaim)->assertDontSee('UJI-B');
        $this->assertSame(['lost_found_claims', 'lost_found_items'], $queries);
        $this->get(route('portal.lost-found.claims', ['page' => 2, 'claimant_user_id' => 987654]))
            ->assertOk()->assertSee($ids[0])->assertSee('Sebelumnya')->assertDontSee($otherClaim);
        $detail = $this->get(route('portal.lost-found.claims.show', ['publicId' => $ids[0], 'claimant_user_id' => 987654]))
            ->assertOk()->assertHeaderContains('Cache-Control', 'no-store');
        $first->assertHeaderContains('Cache-Control', 'private');
        $this->assertSame($detail->getContent(), $this->get(route('portal.lost-found.claims.show', $ids[0]))->getContent());

        $this->post('/keluar')->assertRedirect();
        $this->login($this->user('UJI-KOSONG'));
        $this->get(route('portal.lost-found.claims'))->assertOk()->assertSee('Anda belum pernah mengajukan klaim.');
    }

    public function test_public_title_is_escaped_and_a_missing_item_keeps_the_claim_accessible(): void
    {
        $student = $this->user('UJI-A');
        $title = '<b>Barang uji</b> & lainnya';
        [$item, $itemId] = $this->item($this->user('UJI-REPORTER'), $title);
        $claim = $this->claim($student, $item);
        $this->login($student);

        $this->get(route('portal.lost-found.claims'))->assertOk()->assertSee($title)
            ->assertSee('<title>Klaim Lost &amp; Found saya · UniPath</title>', false)
            ->assertDontSee($title, false);
        $path = route('portal.lost-found.claims.show', $claim);
        $this->get($path)->assertOk()->assertSee($title)->assertDontSee($title, false)
            ->assertSee($item)->assertSee('3 Desember 2026, 08.00 WIB');

        DB::table('lost_found_items')->where('id', $itemId)->delete();
        $this->get($path)->assertOk()->assertSee($claim)->assertSee('Informasi barang tidak tersedia.')
            ->assertDontSee($item)->assertDontSee($title);
    }

    public function test_claim_database_errors_return_private_generic_responses(): void
    {
        $this->login($this->user('UJI-A'));
        Schema::drop('lost_found_claims');

        foreach ([route('portal.lost-found.claims'), route('portal.lost-found.claims.show', (string) Str::uuid())] as $path) {
            $this->get($path)->assertServiceUnavailable()->assertSee('Klaim saya belum bisa dimuat')
                ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
                ->assertDontSee('SQLSTATE');
        }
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

    private function item(User $reporter, string $title, string $status = 'published'): array
    {
        $publicId = (string) Str::uuid();
        $id = DB::table('lost_found_items')->insertGetId([
            'public_id' => $publicId, 'reporter_user_id' => $reporter->id, 'item_type' => 'found',
            'category' => 'bags', 'title' => $title, 'description' => 'Deskripsi barang sintetis',
            'location_description' => 'lokasi rahasia', 'incident_date' => '2026-12-03', 'status' => $status,
            'created_at' => '2026-12-03 01:00:00', 'updated_at' => '2026-12-03 01:00:00',
        ]);

        return [$publicId, $id];
    }

    private function claim(User $claimant, string $item, string $status = 'pending'): string
    {
        $publicId = (string) Str::uuid();
        DB::table('lost_found_claims')->insert([
            'public_id' => $publicId,
            'lost_found_item_id' => DB::table('lost_found_items')->where('public_id', $item)->value('id'),
            'claimant_user_id' => $claimant->id, 'status' => $status,
            'evidence_description' => 'BUKTI-KLAIM-RAHASIA',
            'evidence_photo_path' => 'lost-found/claim-evidence/bukti-rahasia.png',
            'created_at' => '2026-12-03 01:00:00', 'updated_at' => '2026-12-03 01:00:00',
        ]);

        return $publicId;
    }
}
