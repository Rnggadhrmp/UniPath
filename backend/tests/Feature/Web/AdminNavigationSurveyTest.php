<?php

namespace Tests\Feature\Web;

use App\Models\Building;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminNavigationSurveyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');

        Schema::create('buildings', function (Blueprint $table): void {
            $table->id();
            $table->string('code');
            $table->string('name');
            $table->string('status');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('coordinates_verified_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('graph_version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('floors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('building_id');
            $table->integer('floor_number');
            $table->string('label');
            $table->string('floorplan_path')->nullable();
            $table->decimal('width_m', 9, 3)->nullable();
            $table->decimal('height_m', 9, 3)->nullable();
            $table->boolean('is_active');
            $table->softDeletes();
        });
        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('floor_id');
            $table->string('code');
            $table->string('name');
            $table->boolean('is_active');
            $table->softDeletes();
        });
        Schema::create('navigation_nodes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('floor_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('code');
            $table->string('node_type');
            $table->decimal('x_normalized', 8, 6);
            $table->decimal('y_normalized', 8, 6);
            $table->boolean('is_active');
            $table->softDeletes();
        });
        Schema::create('navigation_edges', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('source_node_id');
            $table->unsignedBigInteger('target_node_id');
            $table->string('connection_type');
            $table->decimal('distance_meters', 10, 3);
            $table->boolean('is_bidirectional');
            $table->boolean('is_active');
        });
        Schema::create('qr_checkpoints', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('node_id');
            $table->string('code_hash');
            $table->boolean('is_active');
        });
    }

    public function test_empty_draft_has_a_survey_path_and_printable_observations(): void
    {
        $this->signIn();
        $building = $this->building();
        $survey = route('admin.buildings.survey', $building);

        $this->get(route('admin.buildings.show', $building))->assertOk()
            ->assertSee('Persiapan survei navigasi')
            ->assertSee($survey, false)
            ->assertSee('Tambah lantai setelah survei');
        $response = $this->get($survey)->assertOk()
            ->assertSee('Belum ada lantai tercatat')
            ->assertSee('Aktifkan setidaknya satu lantai yang siap.')
            ->assertSee('Tanggal survei:')
            ->assertSee('Nama petugas:')
            ->assertSee('Sumber atau referensi bukti:')
            ->assertSee('UniPath · Lembar survei navigasi · '.$building->code)
            ->assertSee('Catatan bukti, pengukuran, dan tindak lanjut')
            ->assertDontSee('<form', false)
            ->assertDontSee('<img', false);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertSame('draft', $building->fresh()->status);
        $this->assertDatabaseCount('floors', 0);
        $this->post($survey)->assertMethodNotAllowed();
    }

    public function test_partial_inventory_and_authoritative_readiness_are_distinct(): void
    {
        $this->signIn();
        $building = $this->building(['name' => 'Lokasi uji <b>', 'latitude' => 1, 'longitude' => 2]);
        $path = 'admin-floorplans/00000000-0000-4000-8000-000000000001.png';
        Storage::disk('local')->put($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a5ioAAAAASUVORK5CYII='));
        $floor = DB::table('floors')->insertGetId([
            'building_id' => $building->id, 'floor_number' => 1, 'label' => 'Lantai uji',
            'is_active' => true, 'floorplan_path' => $path, 'width_m' => 12, 'height_m' => 10,
        ]);
        $room = DB::table('rooms')->insertGetId(['floor_id' => $floor, 'code' => 'R', 'name' => 'Ruang uji', 'is_active' => true]);
        $entry = $this->node($floor, 'entrance');
        $destination = $this->node($floor, 'room', $room);
        DB::table('navigation_edges')->insert([
            'source_node_id' => $entry, 'target_node_id' => $destination, 'connection_type' => 'corridor',
            'distance_meters' => 5, 'is_bidirectional' => true, 'is_active' => false,
        ]);
        DB::table('qr_checkpoints')->insert(['node_id' => $destination, 'code_hash' => 'penanda-rahasia-uji', 'is_active' => false]);
        $survey = route('admin.buildings.survey', $building);

        $this->get($survey)->assertOk()
            ->assertSee('Lokasi uji <b>')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Tercatat 1 ruang, 2 node, 1 koneksi selantai, dan 1 checkpoint QR.')
            ->assertSee('Hubungkan pintu masuk ke setidaknya satu tujuan ruang aktif')
            ->assertDontSee($path)
            ->assertDontSee('penanda-rahasia-uji')
            ->assertDontSee(route('admin.buildings.floors.floorplan.show', [$building, $floor]), false);

        $building->forceFill(['coordinates_verified_at' => now()])->save();
        DB::table('navigation_edges')->where('source_node_id', $entry)->update(['is_active' => true]);
        $this->get($survey)->assertOk()
            ->assertSee('Persyaratan teknis publikasi terpenuhi')
            ->assertSee('Draf')
            ->assertSee('Cocokkan data dengan kondisi lapangan');
        $this->assertFalse($building->fresh()->isPubliclyNavigable());
    }

    public function test_survey_requires_active_admin_and_excludes_archives(): void
    {
        $building = $this->building();
        $route = route('admin.buildings.survey', $building);
        $this->get($route)->assertRedirect(route('admin.login'));
        $this->signIn('student');
        $this->get($route)->assertForbidden();
        $this->signIn('admin', false);
        $this->get($route)->assertForbidden();
        $this->signIn();
        $archive = $this->building(['code' => 'SIM-ARSIP']);
        $this->get(route('admin.buildings.survey', $archive))->assertNotFound();
        $this->assertFalse($archive->isPubliclyNavigable());
    }

    private function building(array $attributes = []): Building
    {
        return Building::create($attributes + ['code' => 'UJI', 'name' => 'Lokasi uji', 'status' => 'draft', 'graph_version' => 1]);
    }

    private function node(int $floor, string $type, ?int $room = null): int
    {
        return DB::table('navigation_nodes')->insertGetId([
            'floor_id' => $floor, 'code' => $type, 'node_type' => $type, 'room_id' => $room,
            'is_active' => true, 'x_normalized' => 0, 'y_normalized' => 0,
        ]);
    }

    private function signIn(string $role = 'admin', bool $active = true): void
    {
        $this->actingAs(new User(['name' => 'Akun uji', 'role' => $role, 'is_active' => $active]), 'admin');
    }
}
