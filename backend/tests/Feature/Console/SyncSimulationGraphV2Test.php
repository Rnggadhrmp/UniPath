<?php

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SyncSimulationGraphV2Test extends TestCase
{
    use RefreshDatabase;

    private int $buildingId;

    /** @var array<int, int> */
    private array $floorIds = [];

    /** @var array<int, int> */
    private array $roomIds = [];

    /** @var array<int, int> */
    private array $roomNodeIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->createV1Fixture();
    }

    public function test_default_preview_is_read_only_and_lists_the_exact_transition(): void
    {
        $beforeRooms = DB::table('rooms')->orderBy('id')->get()->toArray();
        $beforeNodes = DB::table('navigation_nodes')->orderBy('id')->get()->toArray();
        $beforeEdges = DB::table('navigation_edges')->orderBy('id')->get()->toArray();
        $beforeBuilding = DB::table('buildings')->where('id', $this->buildingId)->first();
        $beforeFiles = Storage::disk('local')->allFiles();

        $exitCode = Artisan::call('unipath:sync-simulation-graph-v2');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('PREVIEW', strtoupper($output));
        $this->assertStringContainsString('SIM-BLD-A', $output);
        $this->assertStringContainsString('graph_version 2', $output);
        $this->assertStringContainsString('26', $output);
        $this->assertStringContainsString('SIM-R-01', $output);
        $this->assertStringContainsString('FTK-001', $output);
        $this->assertStringContainsString('Room ID dipertahankan', $output);
        $this->assertEquals($beforeRooms, DB::table('rooms')->orderBy('id')->get()->toArray());
        $this->assertEquals($beforeNodes, DB::table('navigation_nodes')->orderBy('id')->get()->toArray());
        $this->assertEquals($beforeEdges, DB::table('navigation_edges')->orderBy('id')->get()->toArray());
        $this->assertEquals($beforeBuilding, DB::table('buildings')->where('id', $this->buildingId)->first());
        $this->assertSame($beforeFiles, Storage::disk('local')->allFiles());
        $this->assertFalse(Storage::disk('local')->exists('simulation/floorplans/v2/floor-1.svg'));
        $this->assertFalse(Storage::disk('local')->exists('simulation/floorplans/v2/floor-2.svg'));
    }

    public function test_apply_preserves_room_node_and_qr_relations_and_serves_v2_api(): void
    {
        $roomIds = DB::table('rooms')->orderBy('id')->pluck('id')->all();
        $roomNodeIds = DB::table('navigation_nodes')->whereNotNull('room_id')->orderBy('id')->pluck('id')->all();
        $qrRelations = DB::table('qr_checkpoints')->select(['id', 'node_id'])->orderBy('id')->get()->toArray();
        $roomPolicyRoomIds = DB::table('room_policies')->orderBy('room_id')->pluck('room_id')->all();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $exitCode = Artisan::call('unipath:sync-simulation-graph-v2', [
            '--apply' => true,
            '--confirm' => 'SIM-BLD-A',
        ]);
        $queryLog = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame(0, $exitCode, Artisan::output());
        $checkpointQueries = array_values(array_filter(
            $queryLog,
            fn (array $query): bool => str_contains(strtolower($query['query']), 'qr_checkpoints'),
        ));
        $this->assertNotEmpty($checkpointQueries);
        foreach ($checkpointQueries as $query) {
            $this->assertStringNotContainsString('code_hash', strtolower($query['query']));
            $this->assertDoesNotMatchRegularExpression('/select\s+\*/i', $query['query']);
        }

        $this->assertSame($roomIds, DB::table('rooms')->orderBy('id')->pluck('id')->all());
        $this->assertSame($roomNodeIds, DB::table('navigation_nodes')->whereNotNull('room_id')->orderBy('id')->pluck('id')->all());
        $this->assertEquals($qrRelations, DB::table('qr_checkpoints')->select(['id', 'node_id'])->orderBy('id')->get()->toArray());
        $this->assertSame($roomPolicyRoomIds, DB::table('room_policies')->orderBy('room_id')->pluck('room_id')->all());
        $this->assertSame(3, (int) DB::table('buildings')->where('id', $this->buildingId)->value('graph_version'));
        $this->assertSame('published', DB::table('buildings')->where('id', $this->buildingId)->value('status'));
        $this->assertSame(26, DB::table('navigation_nodes')->where('is_active', true)->count());
        $this->assertSame(26, DB::table('navigation_edges')->where('is_active', true)->count());
        $this->assertSame(7, DB::table('navigation_edges')->where('is_active', false)->count());
        $this->assertSame(12, DB::table('qr_checkpoints')->where('is_active', true)->count());
        $this->assertSame(12, DB::table('rooms')->where('code', 'like', 'FTK-%')->count());
        $this->assertSame(2, DB::table('floors')->where('floorplan_path', 'like', 'simulation/floorplans/v2/%')->count());
        $this->assertTrue(Storage::disk('local')->exists('simulation/floorplans/v2/floor-1.svg'));
        $this->assertTrue(Storage::disk('local')->exists('simulation/floorplans/v2/floor-2.svg'));
        $this->assertTrue(Storage::disk('local')->exists('simulation/floorplans/floor-1.svg'));
        $this->assertTrue(Storage::disk('local')->exists('simulation/floorplans/floor-2.svg'));

        foreach (self::roomFixtures() as $index => [$code, $name, $type]) {
            $roomId = $roomIds[$index];
            $this->assertDatabaseHas('rooms', ['id' => $roomId, 'code' => $code, 'name' => $name, 'room_type' => $type]);
            $this->assertDatabaseHas('navigation_nodes', ['id' => $roomNodeIds[$index], 'room_id' => $roomId, 'name' => $name]);
        }

        $this->getJson('/api/v1/buildings/'.$this->buildingId.'/graph')
            ->assertOk()
            ->assertJsonPath('data.graph_version', 3)
            ->assertJsonCount(26, 'data.nodes')
            ->assertJsonCount(26, 'data.edges')
            ->assertJsonCount(12, 'data.destinations')
            ->assertJsonPath('data.floors.0.floorplan_url', '/api/v1/buildings/'.$this->buildingId.'/floors/'.$this->floorIds[1].'/floorplan')
            ->assertJsonPath('data.destinations.0.code', 'FTK-001')
            ->assertJsonPath('data.destinations.0.label', 'Ruang Multimedia');

        foreach ($this->floorIds as $floorId) {
            $response = $this->get('/api/v1/buildings/'.$this->buildingId.'/floors/'.$floorId.'/floorplan');
            $response
                ->assertOk()
                ->assertHeader('Content-Type', 'image/svg+xml')
                ->assertSee('Denah SIMULASI UniPath', false);
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        }
    }

    public function test_repeated_apply_is_idempotent_and_does_not_increment_graph_version(): void
    {
        $args = ['--apply' => true, '--confirm' => 'SIM-BLD-A'];
        $exitCode = Artisan::call('unipath:sync-simulation-graph-v2', $args);
        $this->assertSame(0, $exitCode, Artisan::output());
        $updatedAt = DB::table('buildings')->where('id', $this->buildingId)->value('updated_at');
        $nodes = DB::table('navigation_nodes')->count();
        $edges = DB::table('navigation_edges')->count();
        $files = Storage::disk('local')->allFiles();

        $this->artisan('unipath:sync-simulation-graph-v2', $args)
            ->expectsOutputToContain('tidak ada perubahan')
            ->assertExitCode(0);

        $this->assertSame(3, (int) DB::table('buildings')->where('id', $this->buildingId)->value('graph_version'));
        $this->assertSame($updatedAt, DB::table('buildings')->where('id', $this->buildingId)->value('updated_at'));
        $this->assertSame($nodes, DB::table('navigation_nodes')->count());
        $this->assertSame($edges, DB::table('navigation_edges')->count());
        $this->assertSame($files, Storage::disk('local')->allFiles());
    }

    public function test_database_failure_rolls_back_rows_and_removes_only_assets_created_by_this_run(): void
    {
        DB::unprepared("CREATE TRIGGER fail_v2_edge_insert BEFORE INSERT ON navigation_edges BEGIN SELECT RAISE(ABORT, 'test failure'); END;");

        $this->artisan('unipath:sync-simulation-graph-v2', [
            '--apply' => true,
            '--confirm' => 'SIM-BLD-A',
        ])->expectsOutputToContain('Transisi dibatalkan')->assertExitCode(1);

        $this->assertSame(2, (int) DB::table('buildings')->where('id', $this->buildingId)->value('graph_version'));
        $this->assertSame(12, DB::table('navigation_nodes')->count());
        $this->assertSame(11, DB::table('navigation_edges')->where('is_active', true)->count());
        $this->assertSame('SIM-R-01', DB::table('rooms')->where('id', $this->roomIds[1])->value('code'));
        $this->assertSame('simulation/floorplans/floor-1.svg', DB::table('floors')->where('id', $this->floorIds[1])->value('floorplan_path'));
        $this->assertFalse(Storage::disk('local')->exists('simulation/floorplans/v2/floor-1.svg'));
        $this->assertFalse(Storage::disk('local')->exists('simulation/floorplans/v2/floor-2.svg'));
        $this->assertTrue(Storage::disk('local')->exists('simulation/floorplans/floor-1.svg'));
        $this->assertTrue(Storage::disk('local')->exists('simulation/floorplans/floor-2.svg'));
    }

    public function test_conflicting_metadata_and_graph_drift_fail_closed_without_writes(): void
    {
        DB::table('rooms')->where('id', $this->roomIds[3])->update(['name' => 'Unexpected room']);
        $this->artisan('unipath:sync-simulation-graph-v2')
            ->expectsOutputToContain('profil fixture v1')
            ->assertExitCode(1);
        $this->assertFalse(Storage::disk('local')->exists('simulation/floorplans/v2/floor-1.svg'));

        DB::table('rooms')->where('id', $this->roomIds[3])->update(['name' => 'Ruang Simulasi 3']);
        DB::table('navigation_edges')->where('connection_type', 'corridor')->where('id', 1)->update(['distance_meters' => 999]);
        $this->artisan('unipath:sync-simulation-graph-v2', ['--apply' => true, '--confirm' => 'SIM-BLD-A'])
            ->expectsOutputToContain('Edge V1 tidak cocok')
            ->assertExitCode(1);

        $this->assertSame(2, (int) DB::table('buildings')->where('id', $this->buildingId)->value('graph_version'));
        $this->assertSame(12, DB::table('navigation_nodes')->count());
        $this->assertFalse(Storage::disk('local')->exists('simulation/floorplans/v2/floor-1.svg'));
    }

    public function test_apply_rejects_wrong_confirmation_and_non_target_database(): void
    {
        $this->assertSame(1, Artisan::call('unipath:sync-simulation-graph-v2', ['--apply' => true]));
        $this->app['env'] = 'local';
        $this->artisan('unipath:sync-simulation-graph-v2', ['--apply' => true, '--confirm' => 'SIM-BLD-A'])
            ->expectsOutputToContain('Target wajib MySQL lokal')
            ->assertExitCode(1);
        $this->app['env'] = 'testing';

        $this->assertSame(2, (int) DB::table('buildings')->where('id', $this->buildingId)->value('graph_version'));
        $this->assertSame(12, DB::table('navigation_nodes')->count());
        $this->assertFalse(Storage::disk('local')->exists('simulation/floorplans/v2/floor-1.svg'));
    }

    public function test_existing_conflicting_v2_asset_is_never_overwritten(): void
    {
        Storage::disk('local')->put('simulation/floorplans/v2/floor-1.svg', '<svg>different</svg>');

        $this->artisan('unipath:sync-simulation-graph-v2', ['--apply' => true, '--confirm' => 'SIM-BLD-A'])
            ->expectsOutputToContain('sudah ada tetapi berbeda')
            ->assertExitCode(1);

        $this->assertSame('<svg>different</svg>', Storage::disk('local')->get('simulation/floorplans/v2/floor-1.svg'));
        $this->assertSame(2, (int) DB::table('buildings')->where('id', $this->buildingId)->value('graph_version'));
        $this->assertFalse(Storage::disk('local')->exists('simulation/floorplans/v2/floor-2.svg'));
    }

    private function createV1Fixture(): void
    {
        $now = now();
        $this->buildingId = DB::table('buildings')->insertGetId([
            'code' => 'SIM-BLD-A', 'name' => 'Gedung Simulasi A',
            'description' => 'Data simulasi; bukan hasil survei.', 'latitude' => 0, 'longitude' => 0,
            'status' => 'published', 'published_at' => $now, 'graph_version' => 2,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        for ($floorNumber = 1; $floorNumber <= 2; $floorNumber++) {
            $this->floorIds[$floorNumber] = DB::table('floors')->insertGetId([
                'building_id' => $this->buildingId, 'floor_number' => $floorNumber,
                'label' => "Lantai Simulasi {$floorNumber}",
                'floorplan_path' => sprintf('simulation/floorplans/floor-%d.svg', $floorNumber),
                'width_m' => '70.000', 'height_m' => '46.667', 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $source = file_get_contents(base_path(sprintf('../design/floor-plans/simulation/floor-%d.svg', $floorNumber)));
            $this->assertIsString($source);
            Storage::disk('local')->put(sprintf('simulation/floorplans/floor-%d.svg', $floorNumber), $source);
        }

        for ($number = 1; $number <= 12; $number++) {
            $floorNumber = $number <= 6 ? 1 : 2;
            $this->roomIds[$number] = DB::table('rooms')->insertGetId([
                'floor_id' => $this->floorIds[$floorNumber], 'code' => sprintf('SIM-R-%02d', $number),
                'name' => "Ruang Simulasi {$number}", 'room_type' => 'classroom', 'capacity' => null,
                'operational_status' => 'open', 'description' => 'Ruang data simulasi.', 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $position = ($number - 1) % 6 + 1;
            $this->roomNodeIds[$number] = DB::table('navigation_nodes')->insertGetId([
                'floor_id' => $this->floorIds[$floorNumber], 'room_id' => $this->roomIds[$number],
                'code' => sprintf('SIM-N-%02d', $number), 'name' => "Titik Simulasi {$number}",
                'node_type' => 'room', 'x_normalized' => $position / 7, 'y_normalized' => 0.5,
                'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('qr_checkpoints')->insert([
                'node_id' => $this->roomNodeIds[$number],
                'code_hash' => hash('sha256', random_bytes(32)),
                'label' => "QR Simulasi {$number}", 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('room_policies')->insert([
                'room_id' => $this->roomIds[$number], 'reservable' => false,
                'allowed_purposes' => '[]', 'buffer_minutes' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach ([1, 7] as $start) {
            for ($number = $start; $number < $start + 5; $number++) {
                $this->insertEdge($number, $number + 1, 'corridor', 10.0, $now);
            }
        }
        $this->insertEdge(1, 7, 'stairs', 8.0, $now);
    }

    private function insertEdge(int $source, int $target, string $type, float $distance, mixed $now): void
    {
        DB::table('navigation_edges')->insert([
            'source_node_id' => $this->roomNodeIds[$source], 'target_node_id' => $this->roomNodeIds[$target],
            'distance_meters' => $distance, 'connection_type' => $type, 'is_bidirectional' => true,
            'distance_source' => 'manual', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    /** @return list<array{string, string, string}> */
    private static function roomFixtures(): array
    {
        return [
            ['FTK-001', 'Ruang Multimedia', 'other'],
            ['FTK-002', 'Laboratorium Komputer', 'laboratory'],
            ['FTK-003', 'Ruang Kelas A', 'classroom'],
            ['FTK-004', 'Ruang Praktikum', 'laboratory'],
            ['FTK-005', 'Ruang Kelas B', 'classroom'],
            ['FTK-006', 'Ruang Dosen', 'lecturer'],
            ['FTK-007', 'Ruang Kelas C', 'classroom'],
            ['FTK-008', 'Laboratorium Jaringan', 'laboratory'],
            ['FTK-009', 'Ruang Seminar', 'classroom'],
            ['FTK-010', 'Ruang Kelas D', 'classroom'],
            ['FTK-011', 'Laboratorium Multimedia', 'laboratory'],
            ['FTK-012', 'Ruang Diskusi', 'other'],
        ];
    }
}
