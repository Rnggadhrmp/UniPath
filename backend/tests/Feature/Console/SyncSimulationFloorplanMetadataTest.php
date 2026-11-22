<?php

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SyncSimulationFloorplanMetadataTest extends TestCase
{
    use RefreshDatabase;

    private string $privateRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->privateRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'unipath-floorplan-sync-'.bin2hex(random_bytes(12));
        mkdir($this->privateRoot, 0700, true);
        config(['filesystems.disks.local.root' => $this->privateRoot]);
        Storage::forgetDisk('local');
        $this->createSimulationFixture();
    }

    protected function tearDown(): void
    {
        Storage::forgetDisk('local');
        $this->removeTemporaryDirectory($this->privateRoot);

        parent::tearDown();
    }

    public function test_default_command_previews_only_the_exact_draft_fixture(): void
    {
        $this->artisan('unipath:simulation-floorplans')
            ->expectsOutputToContain('SIM-BLD-A')
            ->expectsOutputToContain('70.000')
            ->expectsOutputToContain('preview read-only')
            ->assertExitCode(0);
        $this->assertDatabaseHas('floors', ['floor_number' => 1, 'floorplan_path' => null, 'width_m' => null, 'height_m' => null]);
        $this->assertFalse(Storage::disk('local')->exists('simulation/floorplans/floor-1.svg'));
        $this->assertSame('draft', DB::table('buildings')->where('code', 'SIM-BLD-A')->value('status'));
    }

    public function test_apply_updates_only_floor_metadata_and_is_idempotent_in_isolated_sqlite(): void
    {
        $exitCode = Artisan::call('unipath:simulation-floorplans', ['--apply' => true]);

        $this->assertSame(0, $exitCode, Artisan::output());
        $this->assertSame(2, DB::table('floors')->where('floorplan_path', 'like', 'simulation/floorplans/floor-%.svg')->count());
        $this->assertSame(2, DB::table('floors')->where('width_m', '70.000')->where('height_m', '46.667')->count());
        $this->assertSame('draft', DB::table('buildings')->where('code', 'SIM-BLD-A')->value('status'));
        $this->assertSame(12, DB::table('navigation_nodes')->count());
        $this->assertSame(11, DB::table('navigation_edges')->count());
        $this->assertSame(12, DB::table('qr_checkpoints')->count());
        $this->assertTrue(Storage::disk('local')->exists('simulation/floorplans/floor-1.svg'));
        $this->assertTrue(Storage::disk('local')->exists('simulation/floorplans/floor-2.svg'));

        $updatedAt = DB::table('floors')->where('floor_number', 1)->value('updated_at');
        $exitCode = Artisan::call('unipath:simulation-floorplans', ['--apply' => true]);

        $this->assertSame(0, $exitCode, Artisan::output());
        $this->assertSame($updatedAt, DB::table('floors')->where('floor_number', 1)->value('updated_at'));
    }

    public function test_published_building_or_changed_graph_aborts_without_writes(): void
    {
        DB::table('buildings')->where('code', 'SIM-BLD-A')->update(['status' => 'published']);
        $exitCode = Artisan::call('unipath:simulation-floorplans', ['--apply' => true]);
        $this->assertSame(1, $exitCode);
        $this->assertDatabaseHas('floors', ['floor_number' => 1, 'floorplan_path' => null, 'width_m' => null]);
        $this->assertFalse(Storage::disk('local')->exists('simulation/floorplans/floor-1.svg'));

        DB::table('buildings')->where('code', 'SIM-BLD-A')->update(['status' => 'draft']);
        DB::table('navigation_edges')->where('connection_type', 'corridor')->limit(1)->update(['distance_meters' => 9]);
        $exitCode = Artisan::call('unipath:simulation-floorplans', ['--apply' => true]);
        $this->assertSame(1, $exitCode);
        $this->assertDatabaseHas('floors', ['floor_number' => 1, 'floorplan_path' => null, 'width_m' => null]);
        $this->assertFalse(Storage::disk('local')->exists('simulation/floorplans/floor-1.svg'));
    }

    private function createSimulationFixture(): void
    {
        $now = now();
        $buildingId = DB::table('buildings')->insertGetId([
            'code' => 'SIM-BLD-A', 'name' => 'Gedung Simulasi A',
            'description' => 'Fixture data simulasi; bukan hasil survei.',
            'latitude' => 0, 'longitude' => 0, 'status' => 'draft', 'graph_version' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $floorIds = [];
        for ($floorNumber = 1; $floorNumber <= 2; $floorNumber++) {
            $floorIds[$floorNumber] = DB::table('floors')->insertGetId([
                'building_id' => $buildingId, 'floor_number' => $floorNumber,
                'label' => "Lantai Simulasi {$floorNumber}", 'floorplan_path' => null,
                'width_m' => null, 'height_m' => null, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $nodeIds = [];
        for ($number = 1; $number <= 12; $number++) {
            $floorNumber = $number <= 6 ? 1 : 2;
            $position = ($number - 1) % 6 + 1;
            $roomId = DB::table('rooms')->insertGetId([
                'floor_id' => $floorIds[$floorNumber], 'code' => sprintf('SIM-R-%02d', $number),
                'name' => "Ruang Simulasi {$number}", 'room_type' => 'classroom',
                'capacity' => null, 'operational_status' => 'open', 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $nodeIds[$number] = DB::table('navigation_nodes')->insertGetId([
                'floor_id' => $floorIds[$floorNumber], 'room_id' => $roomId,
                'code' => sprintf('SIM-N-%02d', $number), 'name' => "Titik Simulasi {$number}",
                'node_type' => 'room', 'x_normalized' => $position / 7, 'y_normalized' => 0.5,
                'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('qr_checkpoints')->insert([
                'node_id' => $nodeIds[$number], 'code_hash' => hash('sha256', 'test-only-'.$number),
                'label' => "Checkpoint simulasi {$number}", 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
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
            'source_node_id' => $source, 'target_node_id' => $target,
            'distance_meters' => $distance, 'connection_type' => $type,
            'is_bidirectional' => true, 'distance_source' => 'manual', 'is_active' => true,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private function removeTemporaryDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }
        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        ) as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($path);
    }
}
