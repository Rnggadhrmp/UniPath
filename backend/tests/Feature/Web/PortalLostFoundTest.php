<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\StudentSessionController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortalLostFoundTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        self::createLostFoundSchema();
    }

    public static function createLostFoundSchema(): void
    {
        Schema::create('lost_found_items', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('item_type');
            $table->string('category');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('location_description')->nullable();
            $table->date('incident_date')->nullable();
            $table->string('status');
            $table->unsignedBigInteger('reporter_user_id')->nullable();
            $table->unsignedBigInteger('reviewed_by_user_id')->nullable();
            $table->string('photo_path')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
        });
        Schema::create('lost_found_claims', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('lost_found_item_id');
            $table->string('status');
            $table->uuid('public_id')->nullable();
            $table->unsignedBigInteger('claimant_user_id')->nullable();
            $table->text('evidence_description')->nullable();
            $table->string('evidence_photo_path')->nullable();
        });
    }

    public function test_public_web_and_api_exclude_nonpublic_reports_and_approved_claims(): void
    {
        $public = $this->item('Penanda laporan publik');
        $publishedWithClaim = $this->item('Penanda privat disetujui');
        $this->claim($public, 'pending');
        $this->claim($publishedWithClaim, 'approved');
        $excluded = [$publishedWithClaim];
        foreach (['submitted', 'rejected', 'resolved', 'archived'] as $status) {
            $excluded[] = $this->item('Penanda privat '.$status, ['status' => $status]);
        }

        $this->get('/barang-hilang')->assertOk()
            ->assertSee('Penanda laporan publik')
            ->assertSee(route('portal.lost-found.show', $public))
            ->assertDontSee('Penanda privat');
        $this->getJson(route('api.v1.lost-found.items.index'))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $public);
        $this->get('/barang-hilang?q=privat')->assertOk()->assertSee('Tidak ada laporan publik yang cocok');

        foreach ([...$excluded, '1', 'bukan-uuid', Str::uuid()->toString()] as $publicId) {
            $this->get(route('portal.lost-found.show', $publicId))
                ->assertNotFound()->assertSee('Laporan barang tidak ditemukan')->assertDontSee('Penanda privat');
        }
        $this->getJson(route('api.v1.lost-found.items.show', $publishedWithClaim))->assertNotFound();
    }

    public function test_public_detail_escapes_text_and_keeps_media_and_claims_private(): void
    {
        $title = '</title><script>Penanda judul</script>';
        $description = '<b>Penanda deskripsi</b>';
        $location = '<img src=x onerror=alert(1)>';
        $id = $this->item($title, [
            'description' => $description, 'location_description' => $location,
            'reporter_user_id' => 902135, 'reviewed_by_user_id' => 906137,
            'photo_path' => 'lost-found/items/foto-privat.png',
            'rejection_reason' => 'Penanda moderasi privat', 'resolution_note' => 'Penanda serah terima privat',
        ]);
        $claim = $this->claim($id, 'pending');

        $this->get(route('portal.lost-found.show', $id))->assertOk()
            ->assertSeeInOrder(['<title>', e($title).' · Barang hilang dan temuan', '</title>'], false)
            ->assertSee($description)->assertSee($location)
            ->assertDontSee($title, false)->assertDontSee($description, false)->assertDontSee($location, false)
            ->assertSee('3 Desember 2026')->assertSee('UniPath Android')
            ->assertDontSee('902135')->assertDontSee('906137')->assertDontSee('904136')
            ->assertDontSee('foto-privat.png')->assertDontSee('bukti-privat.png')
            ->assertDontSee($claim)->assertDontSee('Penanda bukti privat')
            ->assertDontSee('Penanda moderasi privat')->assertDontSee('Penanda serah terima privat');

        $this->getJson(route('api.v1.lost-found.items.show', $id))->assertOk()
            ->assertJsonMissingPath('data.photo_url')->assertJsonMissingPath('data.reporter_user_id');
        $this->getJson(route('api.v1.lost-found.my-items.index'))->assertUnauthorized();
        $this->getJson(route('api.v1.lost-found.my-items.photo', $id))->assertUnauthorized();
        $this->getJson(route('api.v1.lost-found.my-claims.index'))->assertUnauthorized();
        $this->getJson(route('api.v1.lost-found.my-claims.evidence', $claim))->assertUnauthorized();
    }

    public function test_search_filters_and_stable_pagination_keep_only_supported_parameters(): void
    {
        foreach (range(1, 9) as $number) {
            $this->item('Penanda laporan '.$number.' selesai', ['description' => 'Pencarian % literal']);
        }
        $this->item('Penanda jenis lain', ['item_type' => 'lost', 'description' => 'Pencarian % literal']);
        $this->item('Penanda kategori lain', ['category' => 'keys', 'description' => 'Pencarian % literal']);
        $this->item('Penanda tanpa persen', ['description' => 'Pencarian lain']);
        $filters = ['q' => '%', 'type' => 'found', 'category' => 'bags'];

        $this->get(route('portal.lost-found.index', $filters + ['asing' => 'jangan-dibawa']))
            ->assertOk()->assertSee(route('portal.lost-found.index', $filters + ['page' => 2]))
            ->assertSeeInOrder(['Penanda laporan 9 selesai', 'Penanda laporan 2 selesai'])
            ->assertDontSee('Penanda laporan 1 selesai')->assertDontSee('Penanda jenis lain')
            ->assertDontSee('Penanda kategori lain')->assertDontSee('Penanda tanpa persen')->assertDontSee('jangan-dibawa');
        $this->get(route('portal.lost-found.index', $filters + ['page' => 2]))
            ->assertOk()->assertSee('Penanda laporan 1 selesai')->assertDontSee('Penanda laporan 2 selesai')
            ->assertSee('href="'.route('portal.lost-found.index', ['type' => 'found']).'" aria-label="Hapus filter"', false)
            ->assertSee(route('portal.lost-found.index', ['q' => '%', 'category' => 'bags', 'type' => 'lost']));
        $this->get('/barang-hilang?q=lokasi-uji')->assertOk()->assertSee('Penanda jenis lain');
        $this->get('/barang-hilang?q[]=uji')->assertUnprocessable()->assertSee('Kata kunci harus berupa teks');
        $this->get('/barang-hilang?type=apa&category=tak-ada')->assertUnprocessable()
            ->assertSee('Jenis barang yang dipilih tidak tersedia.')->assertSee('Kategori yang dipilih tidak tersedia.')
            ->assertSee('href="'.route('portal.lost-found.index').'" aria-label="Hapus filter"', false)
            ->assertDontSee('Penanda laporan 9 selesai');
        $this->get('/barang-hilang?page=0')->assertUnprocessable()->assertSee('Nomor halaman harus berupa bilangan bulat')
            ->assertSee('href="'.route('portal.lost-found.index').'" aria-label="Hapus filter"', false);
        $this->get('/barang-hilang?page=2')->assertOk()->assertSee('aria-label="Hapus filter"', false);
        $this->get('/barang-hilang')->assertOk()->assertSee('Semua laporan')
            ->assertSee('href="'.route('portal.lost-found.index').'" aria-label="Hapus filter"', false);
    }

    public function test_filter_reset_stays_on_the_valid_tab_even_when_the_query_is_rejected(): void
    {
        foreach (['found' => 'Barang ditemukan', 'lost' => 'Barang hilang'] as $type => $label) {
            $query = ['type' => $type];
            $reset = 'href="'.route('portal.lost-found.index', $query).'" aria-label="Hapus filter"';

            $this->get(route('portal.lost-found.index', $query))
                ->assertOk()->assertSee($reset, false)->assertSee('aria-current="page" >'.$label, false)
                ->assertSee('value="'.$type.'" selected', false)->assertViewHas('filters', $query);
            $this->get(route('portal.lost-found.index', $query + ['q' => 'tas', 'category' => 'bags', 'page' => 2]))
                ->assertOk()->assertSee($reset, false);
            $this->get(route('portal.lost-found.index', $query + ['category' => 'tidak-sah']))
                ->assertUnprocessable()->assertSee($reset, false)->assertSee('aria-current="page" >'.$label, false)
                ->assertSee('value="'.$type.'" selected', false)->assertViewHas('filters', $query)
                ->assertViewHas('items', fn ($items) => $items === null);
        }

        $this->get('/barang-hilang?type[]=lost')->assertUnprocessable()
            ->assertSee('href="'.route('portal.lost-found.index').'" aria-label="Hapus filter"', false)
            ->assertSee('aria-current="page" >Semua laporan', false)
            ->assertViewHas('filters', [])->assertViewHas('items', fn ($items) => $items === null);
    }

    public function test_empty_listing_and_query_failure_have_different_responses(): void
    {
        $this->get('/barang-hilang')->assertOk()->assertSee('Belum ada laporan barang yang tersedia untuk publik.');

        Schema::drop('lost_found_items');
        $this->get('/barang-hilang')->assertServiceUnavailable()->assertSee('Daftar barang belum bisa dimuat')
            ->assertDontSee('Belum ada laporan')->assertDontSee('SQLSTATE');
        $this->get(route('portal.lost-found.show', Str::uuid()->toString()))
            ->assertServiceUnavailable()->assertSee('Laporan barang belum bisa dimuat')->assertDontSee('SQLSTATE');
    }

    public function test_public_pages_show_reporting_actions_only_to_active_student_sessions(): void
    {
        StudentSessionTest::createAccountSchema();
        StudentNotificationTest::createNotificationSchema();
        $student = User::forceCreate([
            'login_id' => 'UJI-AKSI-BARANG',
            'name' => 'Mahasiswa uji',
            'email' => 'uji-actions@example.test',
            'password' => 'sandi-uji',
            'role' => 'student',
            'is_active' => true,
        ]);
        $pages = ['/barang-hilang', route('portal.lost-found.show', $this->item('Barang publik'))];
        $actionLabels = ['Laporkan barang hilang', 'Laporkan barang temuan', 'Riwayat laporan saya'];

        foreach ($pages as $page) {
            $this->get($page)->assertOk()
                ->assertSee('Masuk ke akun mahasiswa')
                ->assertDontSeeText($actionLabels);
        }

        $this->actingAs($student, 'student');
        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertDontSeeText($actionLabels);
        }

        $this->withSession([StudentSessionController::SESSION_KEY => true]);
        foreach ($pages as $page) {
            $this->get($page)->assertOk()
                ->assertHeaderContains('Cache-Control', 'private')
                ->assertHeaderContains('Cache-Control', 'no-store')
                ->assertSee(route('portal.lost-found.lost.create'))
                ->assertSee(route('portal.lost-found.found.create'))
                ->assertSee(route('portal.lost-found.mine'))
                ->assertSeeTextInOrder($actionLabels)
                ->assertDontSee($student->email);
        }

        $student->is_active = false;
        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertDontSeeText($actionLabels);
        }

        $student->is_active = true;
        $student->role = 'admin';
        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertDontSeeText($actionLabels);
        }
    }

    private function item(string $title, array $attributes = []): string
    {
        $id = Str::uuid()->toString();
        DB::table('lost_found_items')->insert($attributes + [
            'public_id' => $id, 'title' => $title, 'item_type' => 'found', 'category' => 'bags',
            'description' => 'Penanda deskripsi untuk uji.', 'location_description' => 'lokasi-uji',
            'incident_date' => '2026-12-03', 'status' => 'published', 'created_at' => '2026-12-03 01:00:00',
        ]);

        return $id;
    }

    private function claim(string $item, string $status): string
    {
        $id = Str::uuid()->toString();
        DB::table('lost_found_claims')->insert([
            'public_id' => $id, 'lost_found_item_id' => DB::table('lost_found_items')->where('public_id', $item)->value('id'),
            'status' => $status, 'claimant_user_id' => 904136,
            'evidence_description' => 'Penanda bukti privat', 'evidence_photo_path' => 'lost-found/claim-evidence/bukti-privat.png',
        ]);

        return $id;
    }
}
