<?php

namespace Tests\Feature\Web;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalLocationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        self::createDirectorySchema();
    }

    public static function createDirectorySchema(): void
    {
        Schema::create('buildings', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status');
            $table->dateTime('published_at')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->dateTime('coordinates_verified_at')->nullable();
            $table->softDeletes();
        });
        Schema::create('floors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('building_id');
            $table->integer('floor_number');
            $table->string('label');
            $table->string('floorplan_path')->nullable();
            $table->integer('width_m')->default(5);
            $table->integer('height_m')->default(5);
            $table->boolean('is_active');
            $table->softDeletes();
        });
        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('floor_id');
            $table->string('name');
            $table->string('code');
            $table->string('photo_path')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active');
            $table->softDeletes();
        });
        Schema::create('navigation_nodes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('floor_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('code');
            $table->string('node_type');
            $table->decimal('x_normalized', 6, 4)->default(0.5);
            $table->decimal('y_normalized', 6, 4)->default(0.5);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
        });
        Schema::create('navigation_edges', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('source_node_id');
            $table->unsignedBigInteger('target_node_id');
            $table->string('connection_type')->default('corridor');
            $table->integer('distance_meters')->default(5);
            $table->boolean('is_bidirectional')->default(true);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
        });
    }

    public function test_guests_only_discover_published_verified_real_buildings(): void
    {
        $this->building('TEST-PUB', 'Penanda publik');
        foreach ([
            'TEST-DRAF' => ['status' => 'draft'],
            'SIM-BLD-A' => [],
            'sim-arsip' => [],
            'TEST-BELUM' => ['published_at' => null],
            'TEST-BELUM-VERIFIKASI' => ['coordinates_verified_at' => null],
            'TEST-KOORDINAT' => ['latitude' => 91],
            'TEST-TERHAPUS' => ['deleted_at' => now()],
        ] as $code => $attributes) {
            $this->building($code, 'Penanda tersembunyi '.$code, $attributes);
        }

        $this->get('/lokasi')->assertOk()->assertSee('Penanda publik')
            ->assertSee(route('portal.locations.show', 'TEST-PUB'))->assertDontSee('Penanda tersembunyi');
        $this->get('/lokasi?q=tersembunyi')->assertOk()->assertSee('Tidak ada gedung publik yang cocok')->assertDontSee('Penanda tersembunyi');

        foreach (['TEST-DRAF', 'SIM-BLD-A', 'TEST-BELUM-VERIFIKASI', 'TEST-TERHAPUS', 'TEST-TIDAK-ADA', 'tidak_valid', '1'] as $code) {
            $this->get(route('portal.locations.show', $code))
                ->assertNotFound()->assertSee('Gedung tidak ditemukan')->assertDontSee('Penanda tersembunyi');
        }
    }

    public function test_detail_only_displays_active_floors_and_public_rooms_and_escapes_text(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('uji/denah-privat.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/pZsAAAAASUVORK5CYII='));
        $name = '</title><script>Penanda judul</script>';
        $building = $this->building('TEST-LANTAI', $name, ['description' => '<b>Penanda deskripsi</b>']);
        $active = $this->floor($building, '<em>Lantai aktif</em>', true);
        $inactive = $this->floor($building, 'Lantai tersembunyi', false);
        $deleted = $this->floor($building, 'Lantai terhapus', true);
        DB::table('floors')->where('id', $deleted)->update(['deleted_at' => now()]);
        $room = $this->room($active, '<em>Ruang publik</em>');
        $isolated = $this->room($active, 'Ruang tidak terjangkau');
        $this->room($active, 'Ruang belum terhubung');
        $this->room($active, 'Ruang nonaktif', false);
        $this->room($inactive, 'Ruang lantai tersembunyi');
        $entry = $this->node($active, null, 'entrance');
        $destination = $this->node($active, $room, 'room');
        $this->node($active, $isolated, 'room');
        DB::table('navigation_edges')->insert(['source_node_id' => $entry, 'target_node_id' => $destination]);

        $this->get('/lokasi/TEST-LANTAI/ruang/'.$room)->assertOk()->assertSee('<em>Ruang publik</em>');
        $this->get('/lokasi/TEST-LANTAI/ruang/'.$isolated)->assertNotFound()->assertDontSee('Ruang tidak terjangkau');
        $this->get('/lokasi/TEST-LANTAI/ruang/invalid')->assertNotFound();

        $this->get('/lokasi/TEST-LANTAI')->assertOk()
            ->assertSeeInOrder(['<title>', e($name).' · Lokasi kampus', '</title>'], false)
            ->assertSee('<b>Penanda deskripsi</b>')->assertSee('<em>Lantai aktif</em>')->assertSee('<em>Ruang publik</em>')
            ->assertDontSee($name, false)->assertDontSee('<b>Penanda deskripsi</b>', false)
            ->assertDontSee('<em>Ruang publik</em>', false)->assertDontSee('<em>Lantai aktif</em>', false)
            ->assertDontSee('Lantai tersembunyi')->assertDontSee('Lantai terhapus')
            ->assertDontSee('Ruang tidak terjangkau')->assertDontSee('Ruang belum terhubung')->assertDontSee('Ruang nonaktif')
            ->assertDontSee('denah-privat.png')->assertDontSee('foto-privat.png')->assertDontSee('kode-node-internal')
            ->assertDontSee('/api/v1/')->assertSee('melalui aplikasi UniPath Android');

        DB::table('navigation_edges')->update(['is_active' => false]);
        $this->get('/lokasi/TEST-LANTAI')->assertOk()->assertSee('<em>Lantai aktif</em>')
            ->assertDontSee('Ruang publik')->assertSee('Belum ada informasi ruang yang tersedia');
    }

    public function test_search_uses_literal_keywords_and_only_keeps_the_search_in_pagination(): void
    {
        foreach (range(1, 9) as $number) {
            $this->building('TEST-PAGE-'.$number, 'Penanda % sama');
        }
        $this->building('TEST-OTHER', 'Penanda lain');
        $this->get(route('portal.locations.index', ['q' => '%', 'tambahan' => 'rahasia']))
            ->assertOk()->assertSee(route('portal.locations.index', ['q' => '%', 'page' => 2]))
            ->assertDontSee('TEST-OTHER')->assertDontSee('TEST-PAGE-9')->assertDontSee('rahasia');
        $this->get('/lokasi?q=%25&page=2')->assertOk()->assertSee('TEST-PAGE-9')->assertDontSee('TEST-PAGE-8')
            ->assertSee('href="'.route('portal.locations.index').'" aria-label="Hapus pencarian"', false);
        $this->get('/lokasi?q=TEST-OTHER')->assertOk()->assertSee('Penanda lain')->assertDontSee('Penanda % sama');
        $this->get('/lokasi?q[]=rahasia')->assertUnprocessable()->assertSee('Perbaiki kata kunci')
            ->assertSee('href="'.route('portal.locations.index').'" aria-label="Hapus pencarian"', false)
            ->assertDontSee('rahasia')->assertDontSee('TEST-PAGE-9');
        $this->get('/lokasi?q='.str_repeat('a', 121))->assertUnprocessable();
        $this->get('/lokasi?page[]=2')->assertUnprocessable()->assertSee('Nomor halaman harus berupa bilangan bulat')
            ->assertSee('href="'.route('portal.locations.index').'" aria-label="Hapus pencarian"', false);
        $this->get('/lokasi?page=2')->assertOk()->assertSee('aria-label="Hapus pencarian"', false);
        $this->get('/lokasi')->assertOk()->assertSee('Daftar gedung')->assertDontSee('aria-label="Hapus pencarian"', false);
    }

    public function test_empty_and_database_failure_are_distinct(): void
    {
        $this->get('/lokasi')->assertOk()->assertSee('Belum ada gedung kampus yang tersedia untuk publik.');

        Schema::drop('buildings');
        $this->get('/lokasi')->assertServiceUnavailable()->assertSee('Direktori belum bisa dimuat')
            ->assertDontSee('Belum ada gedung')->assertDontSee('SQLSTATE');
        $this->get('/lokasi/TEST-ADA')->assertServiceUnavailable()->assertSee('Informasi lokasi belum bisa dimuat')
            ->assertDontSee('SQLSTATE');
    }

    private function building(string $code, string $name, array $attributes = []): int
    {
        return DB::table('buildings')->insertGetId($attributes + [
            'code' => $code, 'name' => $name, 'status' => 'published',
            'published_at' => now(), 'coordinates_verified_at' => now(), 'latitude' => 0, 'longitude' => 0,
        ]);
    }

    private function floor(int $building, string $label, bool $active): int
    {
        return DB::table('floors')->insertGetId([
            'building_id' => $building, 'label' => $label, 'floor_number' => 1,
            'is_active' => $active, 'floorplan_path' => 'uji/denah-privat.png',
        ]);
    }

    private function room(int $floor, string $name, bool $active = true): int
    {
        return DB::table('rooms')->insertGetId([
            'floor_id' => $floor, 'name' => $name, 'is_active' => $active, 'code' => 'TEST-RUANG',
            'photo_path' => 'uji/foto-privat.png',
        ]);
    }

    private function node(int $floor, ?int $room, string $type): int
    {
        return DB::table('navigation_nodes')->insertGetId([
            'floor_id' => $floor, 'room_id' => $room, 'node_type' => $type, 'code' => 'kode-node-internal',
        ]);
    }
}
