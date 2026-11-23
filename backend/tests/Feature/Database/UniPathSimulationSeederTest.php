<?php

namespace Tests\Feature\Database;

use Database\Seeders\UniPathSimulationSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class UniPathSimulationSeederTest extends TestCase
{
    use RefreshDatabase;

    private string $privateRoot;

    private mixed $previousPassword;

    private string $simulationPassword;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousPassword = getenv('UNIPATH_SIMULATION_PASSWORD');
        $this->simulationPassword = bin2hex(random_bytes(16));
        putenv('UNIPATH_SIMULATION_PASSWORD='.$this->simulationPassword);
        $_ENV['UNIPATH_SIMULATION_PASSWORD'] = $this->simulationPassword;
        $_SERVER['UNIPATH_SIMULATION_PASSWORD'] = $this->simulationPassword;

        $this->privateRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'unipath-seeder-test-'.bin2hex(random_bytes(12));
        mkdir($this->privateRoot, 0700, true);
        config(['filesystems.disks.local.root' => $this->privateRoot]);
        Storage::forgetDisk('local');
    }

    protected function tearDown(): void
    {
        Storage::forgetDisk('local');
        $this->removeTemporaryDirectory($this->privateRoot);

        if ($this->previousPassword === false) {
            putenv('UNIPATH_SIMULATION_PASSWORD');
            unset($_ENV['UNIPATH_SIMULATION_PASSWORD'], $_SERVER['UNIPATH_SIMULATION_PASSWORD']);
        } else {
            putenv('UNIPATH_SIMULATION_PASSWORD='.$this->previousPassword);
            $_ENV['UNIPATH_SIMULATION_PASSWORD'] = $this->previousPassword;
            $_SERVER['UNIPATH_SIMULATION_PASSWORD'] = $this->previousPassword;
        }

        parent::tearDown();
    }

    public function test_seed_creates_unique_random_qr_tokens_and_expected_simulation_fixtures(): void
    {
        // Reproduce a stale PHP superglobal masking a valid process environment value.
        $_ENV['UNIPATH_SIMULATION_PASSWORD'] = '';
        $_SERVER['UNIPATH_SIMULATION_PASSWORD'] = '';
        $this->assertSame('', env('UNIPATH_SIMULATION_PASSWORD'));
        $this->assertIsString(getenv('UNIPATH_SIMULATION_PASSWORD'));

        ob_start();
        try {
            app(UniPathSimulationSeeder::class)->run();
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertSame('', $output, 'Seeder must not print credentials or QR token material.');
        $this->assertSame(36, DB::table('users')->count());
        $this->assertSame(1, DB::table('study_programs')->count());
        $this->assertSame(1, DB::table('classes')->count());
        $this->assertSame(1, DB::table('users')->where('role', 'admin')->count());
        $this->assertSame(30, DB::table('users')->where('role', 'student')->count());
        $this->assertSame(5, DB::table('users')->where('role', 'lecturer')->count());
        $this->assertSame(30, DB::table('student_profiles')->count());
        $this->assertSame(5, DB::table('lecturer_profiles')->count());
        $this->assertSame(1, DB::table('buildings')->where('status', 'draft')->count());
        $this->assertSame(1, DB::table('buildings')->where('description', 'like', '%simulasi%')->count());
        $this->assertSame(2, DB::table('floors')->count());
        foreach (DB::table('floors')->orderBy('floor_number')->get() as $index => $floor) {
            $assetPath = sprintf('simulation/floorplans/v2/floor-%d.svg', $index + 1);
            $this->assertSame($assetPath, $floor->floorplan_path);
            $this->assertEqualsWithDelta(70.0, (float) $floor->width_m, 0.0005);
            $this->assertEqualsWithDelta(46.667, (float) $floor->height_m, 0.0005);
            $this->assertFileExists($this->privateRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $assetPath));
            $this->assertSame(
                file_get_contents(base_path(sprintf('../design/floor-plans/simulation/v2/floor-%d.svg', $index + 1))),
                file_get_contents($this->privateRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $assetPath)),
            );
        }
        $this->assertSame(12, DB::table('rooms')->count());
        $expectedRooms = [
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
        foreach ($expectedRooms as $index => [$code, $name, $type]) {
            $room = DB::table('rooms')->where('code', $code)->first();
            $this->assertNotNull($room);
            $this->assertSame($name, $room->name);
            $this->assertSame($type, $room->room_type);
            $this->assertStringContainsString('bukan inventaris resmi UNP', $room->description);
            $this->assertDatabaseHas('navigation_nodes', [
                'room_id' => $room->id,
                'code' => sprintf('SIM-N-%02d', $index + 1),
                'name' => $name,
                'node_type' => 'room',
            ]);
        }
        $this->assertSame(26, DB::table('navigation_nodes')->count());
        $this->assertSame(12, DB::table('navigation_nodes')->where('node_type', 'room')->count());
        $this->assertSame(6, DB::table('navigation_nodes')->where('node_type', 'corridor')->count());
        $this->assertSame(4, DB::table('navigation_nodes')->where('node_type', 'stairs')->count());
        $this->assertSame(4, DB::table('navigation_nodes')->where('node_type', 'entrance')->count());
        $this->assertSame(26, DB::table('navigation_edges')->where('is_active', true)->count());
        $this->assertSame(20, DB::table('navigation_edges')->where('connection_type', 'corridor')->where('is_active', true)->count());
        $this->assertSame(2, DB::table('navigation_edges')->where('connection_type', 'stairs')->where('is_active', true)->count());
        $this->assertSame(4, DB::table('navigation_edges')->where('connection_type', 'entrance')->where('is_active', true)->count());
        $this->assertSame(0, DB::table('navigation_edges')->where('connection_type', 'lift')->count());
        $this->assertSame(0, DB::table('navigation_edges')->where('distance_meters', '<=', 0)->count());
        $this->assertSame(12, DB::table('qr_checkpoints')->count());
        $this->assertSame(12, DB::table('qr_checkpoints')->where('is_active', true)->distinct('node_id')->count('node_id'));
        $this->assertSame(0, DB::table('qr_checkpoints as q')
            ->join('navigation_nodes as n', 'n.id', '=', 'q.node_id')
            ->where('n.node_type', '<>', 'room')->count());
        $this->assertSame(12, DB::table('room_policies')->where('reservable', false)->count());
        $this->assertSame(2, DB::table('facilities')->count());
        $this->assertSame(3, DB::table('class_schedules')->count());
        $this->assertSame(2, DB::table('schedule_exceptions')->count());
        $this->assertSame(3, DB::table('reservations')->where('status', 'cancelled')->count());
        $this->assertSame(8, DB::table('report_categories')->count());
        $this->assertSame(8, DB::table('facility_reports')->count());
        $this->assertSame(8, DB::table('facility_reports')->where('description', 'like', '%fiktif%')->count());
        $this->assertSame(8, DB::table('report_attachments')->count());
        $this->assertSame(14, DB::table('report_status_histories')->count());

        $this->assertTrue(Storage::disk('local')->exists('simulation/qr/checkpoints.json'));

        foreach (DB::table('report_attachments')->pluck('storage_path') as $path) {
            $this->assertFileExists($this->privateRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path));
        }
    }

    public function test_failure_rolls_back_database_rows_and_removes_new_private_files(): void
    {
        DB::unprepared("CREATE TRIGGER fail_simulation_history BEFORE INSERT ON report_status_histories BEGIN SELECT RAISE(ABORT, 'simulated test failure'); END;");

        try {
            app(UniPathSimulationSeeder::class)->run();
            $this->fail('Expected the SQLite test trigger to abort seeding.');
        } catch (QueryException) {
            // Expected: the seeder must roll back and remove files made in this invocation.
        }

        foreach ([
            'users', 'study_programs', 'classes', 'student_profiles', 'lecturer_profiles', 'subjects',
            'academic_periods', 'buildings', 'floors', 'rooms', 'navigation_nodes', 'navigation_edges',
            'qr_checkpoints', 'room_policies', 'class_schedules', 'schedule_exceptions', 'room_closures',
            'reservations', 'report_categories', 'facilities', 'facility_reports', 'report_attachments',
            'report_status_histories',
        ] as $table) {
            $this->assertSame(0, DB::table($table)->count(), "Seeder left rows in {$table} after rollback.");
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_existing_business_data_aborts_without_overwriting_or_creating_files(): void
    {
        DB::table('study_programs')->insert([
            'code' => 'PREEXISTING', 'name' => 'Existing test row',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        try {
            app(UniPathSimulationSeeder::class)->run();
            $this->fail('Expected existing business data to stop the seeder.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('empty business tables', $exception->getMessage());
        }

        $this->assertSame(1, DB::table('study_programs')->count());
        $this->assertSame('Existing test row', DB::table('study_programs')->value('name'));
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function removeTemporaryDirectory(string $root): void
    {
        if (! is_dir($root)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($root);
    }
}
