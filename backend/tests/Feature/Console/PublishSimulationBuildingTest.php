<?php

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublishSimulationBuildingTest extends TestCase
{
    use RefreshDatabase;

    private int $buildingId;

    private array $floorIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->createValidSimulationFixture();
    }

    public function test_default_preview_validates_but_does_not_publish_or_expose_draft(): void
    {
        $exitCode = Artisan::call('unipath:publish-simulation-building');
        $output = Artisan::output();
        $this->assertStringContainsString('PREVIEW PASS', $output);
        $this->assertStringContainsString('Node, koordinat, dan relasi ruang', $output);
        $this->assertSame(0, $exitCode, $output);

        $this->assertDatabaseHas('buildings', [
            'id' => $this->buildingId,
            'status' => 'draft',
            'published_at' => null,
            'graph_version' => 1,
        ]);
        $this->getJson('/api/v1/buildings')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/buildings/'.$this->buildingId.'/graph')
            ->assertNotFound()
            ->assertJsonPath('code', 'GRAPH_NOT_PUBLISHED');
    }

    public function test_v2_graph_and_floorplans_are_served_together_in_isolated_api_test(): void
    {
        DB::table('buildings')->where('id', $this->buildingId)->update([
            'status' => 'published',
            'published_at' => now(),
            'graph_version' => 2,
        ]);

        $this->getJson('/api/v1/buildings/'.$this->buildingId.'/graph')
            ->assertOk()
            ->assertJsonPath('data.graph_version', 2)
            ->assertJsonPath('data.is_simulation', true)
            ->assertJsonCount(2, 'data.floors')
            ->assertJsonCount(26, 'data.nodes')
            ->assertJsonCount(26, 'data.edges')
            ->assertJsonCount(12, 'data.destinations')
            ->assertJsonPath('data.destinations.0.code', 'FTK-001')
            ->assertJsonPath('data.destinations.0.label', 'Ruang Multimedia')
            ->assertJsonFragment(['type' => 'stairs'])
            ->assertJsonFragment(['type' => 'entrance']);

        foreach ($this->floorIds as $index => $floorId) {
            $this->get('/api/v1/buildings/'.$this->buildingId.'/floors/'.$floorId.'/floorplan')
                ->assertOk()
                ->assertHeader('Content-Type', 'image/svg+xml')
                ->assertSee('Denah SIMULASI UniPath', false)
                ->assertSee('Lantai '.($index + 1), false);
        }
    }

    public function test_validation_failure_keeps_building_draft(): void
    {
        DB::table('navigation_edges')->where('connection_type', 'stairs')->update(['distance_meters' => 0]);

        $this->artisan('unipath:publish-simulation-building')
            ->expectsOutputToContain('FAIL')
            ->expectsOutputToContain('Validasi gagal')
            ->assertExitCode(1);

        $this->assertDatabaseHas('buildings', [
            'id' => $this->buildingId,
            'status' => 'draft',
            'published_at' => null,
            'graph_version' => 1,
        ]);
    }

    public function test_soft_deleted_floor_fails_closed(): void
    {
        DB::table('floors')->where('id', $this->floorIds[0])->update(['deleted_at' => now()]);

        $this->artisan('unipath:publish-simulation-building')
            ->expectsOutputToContain('FAIL')
            ->expectsOutputToContain('Validasi gagal')
            ->assertExitCode(1);

        $this->assertDatabaseHas('buildings', [
            'id' => $this->buildingId,
            'status' => 'draft',
            'published_at' => null,
            'graph_version' => 1,
        ]);
    }

    public function test_apply_requires_exact_operator_confirmation_and_only_updates_building_state(): void
    {
        $exitCode = Artisan::call('unipath:publish-simulation-building', ['--apply' => true]);
        $this->assertSame(1, $exitCode);
        $this->assertSame('draft', DB::table('buildings')->where('id', $this->buildingId)->value('status'));

        $nodeCount = DB::table('navigation_nodes')->count();
        $edgeCount = DB::table('navigation_edges')->count();
        $qrCount = DB::table('qr_checkpoints')->count();
        $floorSnapshot = DB::table('floors')->orderBy('floor_number')->get()->toArray();
        $updatedAt = DB::table('buildings')->where('id', $this->buildingId)->value('updated_at');

        $this->artisan('unipath:publish-simulation-building', [
            '--apply' => true,
            '--confirm' => 'SIM-BLD-A',
        ])->expectsOutputToContain('dipublikasikan')
            ->assertExitCode(0);

        $building = DB::table('buildings')->where('id', $this->buildingId)->first();
        $this->assertSame('published', $building->status);
        $this->assertNotNull($building->published_at);
        $this->assertSame(2, (int) $building->graph_version);
        $this->assertSame($updatedAt, $building->updated_at);
        $this->assertSame($nodeCount, DB::table('navigation_nodes')->count());
        $this->assertSame($edgeCount, DB::table('navigation_edges')->count());
        $this->assertSame($qrCount, DB::table('qr_checkpoints')->count());
        $this->assertEquals($floorSnapshot, DB::table('floors')->orderBy('floor_number')->get()->toArray());

        $this->getJson('/api/v1/buildings')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.code', 'SIM-BLD-A')
            ->assertJsonPath('data.0.is_simulation', true);

        $this->getJson('/api/v1/buildings/'.$this->buildingId.'/graph')
            ->assertOk()
            ->assertJsonPath('data.graph_version', 2)
            ->assertJsonPath('data.is_simulation', true)
            ->assertJsonCount(2, 'data.floors')
            ->assertJsonCount(26, 'data.nodes')
            ->assertJsonCount(26, 'data.edges')
            ->assertJsonCount(12, 'data.destinations');

        foreach ($this->floorIds as $floorId) {
            $this->get('/api/v1/buildings/'.$this->buildingId.'/floors/'.$floorId.'/floorplan')
                ->assertOk()
                ->assertHeader('Content-Type', 'image/svg+xml')
                ->assertHeader('X-Content-Type-Options', 'nosniff');
        }
    }

    public function test_repeating_apply_is_idempotent_and_does_not_increment_version_again(): void
    {
        $args = ['--apply' => true, '--confirm' => 'SIM-BLD-A'];
        $this->assertSame(0, Artisan::call('unipath:publish-simulation-building', $args));
        $publishedAt = DB::table('buildings')->where('id', $this->buildingId)->value('published_at');
        $updatedAt = DB::table('buildings')->where('id', $this->buildingId)->value('updated_at');

        $this->artisan('unipath:publish-simulation-building', $args)
            ->expectsOutputToContain('tidak ada perubahan')
            ->assertExitCode(0);

        $this->assertSame('published', DB::table('buildings')->where('id', $this->buildingId)->value('status'));
        $this->assertSame(2, (int) DB::table('buildings')->where('id', $this->buildingId)->value('graph_version'));
        $this->assertSame($publishedAt, DB::table('buildings')->where('id', $this->buildingId)->value('published_at'));
        $this->assertSame($updatedAt, DB::table('buildings')->where('id', $this->buildingId)->value('updated_at'));
    }

    private function createValidSimulationFixture(): void
    {
        $now = now();
        $this->buildingId = DB::table('buildings')->insertGetId([
            'code' => 'SIM-BLD-A',
            'name' => 'Gedung Simulasi A',
            'description' => 'Data simulasi; bukan hasil survei lapangan.',
            'latitude' => 0,
            'longitude' => 0,
            'status' => 'draft',
            'published_at' => null,
            'graph_version' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $nodeIds = [];
        for ($floorNumber = 1; $floorNumber <= 2; $floorNumber++) {
            $floorPath = sprintf('simulation/floorplans/v2/floor-%d.svg', $floorNumber);
            $asset = file_get_contents(base_path(sprintf('../design/floor-plans/simulation/v2/floor-%d.svg', $floorNumber)));
            $this->assertIsString($asset);
            Storage::disk('local')->put($floorPath, $asset);
            $floorId = DB::table('floors')->insertGetId([
                'building_id' => $this->buildingId,
                'floor_number' => $floorNumber,
                'label' => "Lantai Simulasi {$floorNumber}",
                'floorplan_path' => $floorPath,
                'width_m' => 70,
                'height_m' => 46.667,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->floorIds[] = $floorId;
        }

        $roomFixtures = [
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
        foreach ($roomFixtures as $index => [$roomCode, $roomName, $roomType]) {
            $number = $index + 1;
            $floorNumber = $number <= 6 ? 1 : 2;
            $floorId = $this->floorIds[$floorNumber - 1];
            $position = ($number - 1) % 6 + 1;
            $roomId = DB::table('rooms')->insertGetId([
                'floor_id' => $floorId,
                'code' => $roomCode,
                'name' => $roomName,
                'room_type' => $roomType,
                'capacity' => null,
                'operational_status' => 'open',
                'description' => 'Data simulasi; nama usulan, bukan inventaris resmi UNP.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $nodeIds[$number] = DB::table('navigation_nodes')->insertGetId([
                'floor_id' => $floorId,
                'room_id' => $roomId,
                'code' => sprintf('SIM-N-%02d', $number),
                'name' => $roomName,
                'node_type' => 'room',
                'x_normalized' => $position / 7,
                'y_normalized' => 0.5,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('qr_checkpoints')->insert([
                'node_id' => $nodeIds[$number],
                'code_hash' => hash('sha256', 'test-fixture-'.$number),
                'label' => "QR Simulasi {$number}",
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $corridorIds = [];
        $stairIds = [];
        foreach ([1, 2] as $floorNumber) {
            foreach (['W' => 0.36, 'M' => 0.50, 'E' => 0.64] as $suffix => $x) {
                $corridorIds[$floorNumber][$suffix] = $this->insertGraphNode(
                    $this->floorIds[$floorNumber - 1], sprintf('SIM-C-L%d-%s', $floorNumber, $suffix), 'corridor', $x, 0.5, $now,
                );
            }
            foreach (['A' => 0.36, 'B' => 0.64] as $suffix => $x) {
                $stairIds[$floorNumber][$suffix] = $this->insertGraphNode(
                    $this->floorIds[$floorNumber - 1], sprintf('SIM-S-L%d-%s', $floorNumber, $suffix), 'stairs', $x, 0.42, $now,
                );
            }

            $start = $floorNumber === 1 ? 1 : 7;
            $spine = [
                [$nodeIds[$start], 1 / 7], [$nodeIds[$start + 1], 2 / 7], [$corridorIds[$floorNumber]['W'], 0.36],
                [$nodeIds[$start + 2], 3 / 7], [$corridorIds[$floorNumber]['M'], 0.50], [$nodeIds[$start + 3], 4 / 7],
                [$corridorIds[$floorNumber]['E'], 0.64], [$nodeIds[$start + 4], 5 / 7], [$nodeIds[$start + 5], 6 / 7],
            ];
            for ($index = 0; $index < count($spine) - 1; $index++) {
                $this->insertEdge($spine[$index][0], $spine[$index + 1][0], 'corridor', abs($spine[$index + 1][1] - $spine[$index][1]) * 70, $now);
            }
            $this->insertEdge($corridorIds[$floorNumber]['W'], $stairIds[$floorNumber]['A'], 'corridor', 0.08 * 46.667, $now);
            $this->insertEdge($corridorIds[$floorNumber]['E'], $stairIds[$floorNumber]['B'], 'corridor', 0.08 * 46.667, $now);
        }

        foreach (['A', 'B'] as $suffix) {
            $this->insertEdge($stairIds[1][$suffix], $stairIds[2][$suffix], 'stairs', 8, $now);
        }

        $entrances = [
            ['SIM-E-L1-FRONT', 0.50, 0.14, $corridorIds[1]['M'], 0.36 * 46.667],
            ['SIM-E-L1-BACK', 0.50, 0.86, $corridorIds[1]['M'], 0.36 * 46.667],
            ['SIM-E-L1-WEST', 0.08, 0.50, $nodeIds[1], (1 / 7 - 0.08) * 70],
            ['SIM-E-L1-EAST', 0.92, 0.50, $nodeIds[6], (0.92 - 6 / 7) * 70],
        ];
        foreach ($entrances as [$code, $x, $y, $targetId, $weight]) {
            $entranceId = $this->insertGraphNode($this->floorIds[0], $code, 'entrance', $x, $y, $now);
            $this->insertEdge($entranceId, $targetId, 'entrance', $weight, $now);
        }
    }

    private function insertGraphNode(int $floorId, string $code, string $type, float $x, float $y, mixed $now): int
    {
        return DB::table('navigation_nodes')->insertGetId([
            'floor_id' => $floorId,
            'room_id' => null,
            'code' => $code,
            'name' => 'Titik Simulasi '.$code,
            'node_type' => $type,
            'x_normalized' => $x,
            'y_normalized' => $y,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function insertEdge(int $source, int $target, string $type, float $distance, mixed $now): void
    {
        DB::table('navigation_edges')->insert([
            'source_node_id' => $source,
            'target_node_id' => $target,
            'distance_meters' => $distance,
            'connection_type' => $type,
            'is_bidirectional' => true,
            'distance_source' => 'manual',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
