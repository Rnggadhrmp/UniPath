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
        $this->artisan('unipath:publish-simulation-building')
            ->expectsOutputToContain('PREVIEW PASS')
            ->expectsOutputToContain('Node, koordinat, dan relasi ruang')
            ->assertExitCode(0);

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
            ->assertJsonCount(12, 'data.nodes')
            ->assertJsonCount(11, 'data.edges')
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
            $floorPath = sprintf('simulation/floorplans/floor-%d.svg', $floorNumber);
            $asset = file_get_contents(base_path(sprintf('../design/floor-plans/simulation/floor-%d.svg', $floorNumber)));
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

        for ($number = 1; $number <= 12; $number++) {
            $floorNumber = $number <= 6 ? 1 : 2;
            $floorId = $this->floorIds[$floorNumber - 1];
            $position = ($number - 1) % 6 + 1;
            $roomId = DB::table('rooms')->insertGetId([
                'floor_id' => $floorId,
                'code' => sprintf('SIM-R-%02d', $number),
                'name' => "Ruang Simulasi {$number}",
                'room_type' => 'classroom',
                'capacity' => null,
                'operational_status' => 'open',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $nodeIds[$number] = DB::table('navigation_nodes')->insertGetId([
                'floor_id' => $floorId,
                'room_id' => $roomId,
                'code' => sprintf('SIM-N-%02d', $number),
                'name' => "Titik Simulasi {$number}",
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

        foreach ([1, 7] as $start) {
            for ($number = $start; $number < $start + 5; $number++) {
                $this->insertEdge($nodeIds[$number], $nodeIds[$number + 1], 'corridor', 10, $now);
            }
        }
        $this->insertEdge($nodeIds[1], $nodeIds[7], 'stairs', 8, $now);
    }

    private function insertEdge(int $source, int $target, string $type, int $distance, mixed $now): void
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
