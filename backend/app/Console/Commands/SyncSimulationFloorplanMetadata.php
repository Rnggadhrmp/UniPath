<?php

namespace App\Console\Commands;

use DOMDocument;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class SyncSimulationFloorplanMetadata extends Command
{
    protected $signature = 'unipath:simulation-floorplans {--apply : Apply the reviewed floorplan metadata to the exact local demo fixture}';

    protected $description = 'Preview or apply floorplan assets and illustrative dimensions for the UniPath simulation building.';

    private const BUILDING_CODE = 'SIM-BLD-A';

    /** @var array<int, array{path: string, source: string, width_m: string, height_m: string}> */
    private const FLOORS = [
        1 => [
            'path' => 'simulation/floorplans/floor-1.svg',
            'source' => 'design/floor-plans/simulation/floor-1.svg',
            'width_m' => '70.000',
            'height_m' => '46.667',
        ],
        2 => [
            'path' => 'simulation/floorplans/floor-2.svg',
            'source' => 'design/floor-plans/simulation/floor-2.svg',
            'width_m' => '70.000',
            'height_m' => '46.667',
        ],
    ];

    public function handle(): int
    {
        $createdFiles = [];

        try {
            $connection = DB::connection();
            $this->assertSafeTarget($connection);
            $plan = $this->buildPlan($connection);
            $this->renderPlan($plan, (bool) $this->option('apply'));

            if (! $this->option('apply')) {
                $this->info('Mode preview: tidak ada file atau record yang diubah.');

                return self::SUCCESS;
            }

            $this->createMissingPrivateFiles($plan, $createdFiles);
            DB::transaction(function () use ($connection): void {
                $building = $connection->table('buildings')
                    ->where('code', self::BUILDING_CODE)
                    ->lockForUpdate()
                    ->first();

                if (! $building || $building->status !== 'draft') {
                    throw new RuntimeException('Simulation building is no longer the expected draft.');
                }

                $connection->table('floors')
                    ->where('building_id', $building->id)
                    ->orderBy('floor_number')
                    ->lockForUpdate()
                    ->get();

                $plan = $this->buildPlan($connection);
                foreach ($plan['floors'] as $floor) {
                    $floorNumber = (int) $floor->floor_number;
                    $asset = self::FLOORS[$floorNumber];
                    if ($floor->floorplan_path === $asset['path']
                        && abs((float) $floor->width_m - (float) $asset['width_m']) < 0.0005
                        && abs((float) $floor->height_m - (float) $asset['height_m']) < 0.0005) {
                        continue;
                    }
                    $connection->table('floors')
                        ->where('id', $floor->id)
                        ->where('building_id', $building->id)
                        ->update([
                            'floorplan_path' => $asset['path'],
                            'width_m' => $asset['width_m'],
                            'height_m' => $asset['height_m'],
                            'updated_at' => now(),
                        ]);
                }
            });

            $this->info('Metadata denah simulasi diterapkan pada fixture UniPath yang telah divalidasi.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $cleanupFailed = $this->removeCreatedPrivateFiles($createdFiles);
            $this->error('Operasi dibatalkan karena target atau validasi fixture tidak memenuhi syarat.');
            if ($cleanupFailed) {
                $this->error('Pembersihan file privat baru gagal; periksa storage privat secara lokal.');
            }

            return self::FAILURE;
        }
    }

    private function assertSafeTarget(Connection $connection): void
    {
        $driver = $connection->getDriverName();
        if (app()->environment('testing')) {
            if ($driver !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
                throw new RuntimeException('Tests must use isolated SQLite memory.');
            }

            return;
        }

        if (! app()->environment('local')
            || $driver !== 'mysql'
            || $connection->getConfig('host') !== '127.0.0.1'
            || (int) $connection->getConfig('port') !== 3306
            || $connection->getDatabaseName() !== 'unipath_db') {
            throw new RuntimeException('Only the exact local UniPath MySQL target is permitted.');
        }
    }

    /** @return array{building: object, floors: Collection<int, object>, files: array<int, array{source: string, contents: string, state: string}>} */
    private function buildPlan(Connection $connection): array
    {
        $buildings = $connection->table('buildings')->where('code', self::BUILDING_CODE)->get();
        if ($buildings->count() !== 1) {
            throw new RuntimeException('Expected exactly one simulation building.');
        }
        $building = $buildings->first();
        if ($building->name !== 'Gedung Simulasi A'
            || ! str_contains(strtolower((string) $building->description), 'simulasi')
            || $building->status !== 'draft') {
            throw new RuntimeException('Building identity or draft status does not match the demo fixture.');
        }

        $floors = $connection->table('floors')
            ->where('building_id', $building->id)
            ->orderBy('floor_number')
            ->get();
        if ($floors->count() !== count(self::FLOORS)) {
            throw new RuntimeException('Expected exactly two simulation floors.');
        }

        $privateDisk = Storage::disk('local');
        $privateRoot = rtrim($privateDisk->path(''), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $files = [];
        foreach ($floors as $index => $floor) {
            $number = (int) $floor->floor_number;
            if ($number !== $index + 1 || ! isset(self::FLOORS[$number])) {
                throw new RuntimeException('Simulation floor numbering is unexpected.');
            }

            $asset = self::FLOORS[$number];
            if ($floor->label !== "Lantai Simulasi {$number}"
                || ! (bool) $floor->is_active
                || ($floor->floorplan_path !== null && $floor->floorplan_path !== $asset['path'])
                || ! $this->sameNullableDecimal($floor->width_m, $asset['width_m'])
                || ! $this->sameNullableDecimal($floor->height_m, $asset['height_m'])) {
                throw new RuntimeException('A simulation floor has conflicting metadata.');
            }

            $source = base_path('../'.$asset['source']);
            $contents = @file_get_contents($source);
            if (! is_string($contents) || ! $this->isExpectedSvg($contents, $number, $asset)) {
                throw new RuntimeException('A required simulation SVG is missing or invalid.');
            }

            $privatePath = $privateDisk->path($asset['path']);
            if (! str_starts_with(strtolower($privatePath), strtolower($privateRoot))) {
                throw new RuntimeException('A private asset path escaped the local storage directory.');
            }
            if (is_file($privatePath)) {
                $existing = @file_get_contents($privatePath);
                if (! is_string($existing) || ! hash_equals(hash('sha256', $contents), hash('sha256', $existing))) {
                    throw new RuntimeException('An existing private asset differs from the reviewed source.');
                }
                $fileState = 'identik, dipertahankan';
            } elseif (file_exists($privatePath)) {
                throw new RuntimeException('A private asset path exists but is not a regular file.');
            } else {
                $fileState = 'belum ada, akan dibuat';
            }

            $files[$number] = ['source' => $source, 'contents' => $contents, 'state' => $fileState];
        }

        $this->assertExpectedGraph($connection, (int) $building->id);

        return ['building' => $building, 'floors' => $floors, 'files' => $files];
    }

    /** @param array{width_m: string, height_m: string} $asset */
    private function isExpectedSvg(string $contents, int $floorNumber, array $asset): bool
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->documentElement;

        return $loaded
            && $root?->namespaceURI === 'http://www.w3.org/2000/svg'
            && $root->getAttribute('data-simulation') === 'true'
            && $root->getAttribute('data-floor-number') === (string) $floorNumber
            && $root->getAttribute('data-width-m') === (string) (float) $asset['width_m']
            && $root->getAttribute('data-height-m') === (string) (float) $asset['height_m'];
    }

    private function assertExpectedGraph(Connection $connection, int $buildingId): void
    {
        $nodes = $connection->table('navigation_nodes as n')
            ->join('floors as f', 'f.id', '=', 'n.floor_id')
            ->leftJoin('rooms as r', 'r.id', '=', 'n.room_id')
            ->where('f.building_id', $buildingId)
            ->select(['n.code', 'n.node_type', 'n.x_normalized', 'n.y_normalized', 'n.is_active', 'r.code as room_code', 'f.floor_number'])
            ->orderBy('n.code')
            ->get();
        if ($nodes->count() !== 12) {
            throw new RuntimeException('Simulation graph node count is unexpected.');
        }

        foreach ($nodes as $node) {
            if (! preg_match('/^SIM-N-(\d{2})$/', $node->code, $matches)) {
                throw new RuntimeException('Unexpected node found in the simulation graph.');
            }
            $number = (int) $matches[1];
            $floorNumber = $number <= 6 ? 1 : 2;
            $position = ($number - 1) % 6 + 1;
            if ((int) $node->floor_number !== $floorNumber
                || $node->room_code !== sprintf('SIM-R-%02d', $number)
                || $node->node_type !== 'room'
                || ! (bool) $node->is_active
                || abs((float) $node->x_normalized - ($position / 7)) > 0.000001
                || abs((float) $node->y_normalized - 0.5) > 0.000001) {
                throw new RuntimeException('Simulation node mapping or coordinates differ from the reviewed fixture.');
            }
        }

        $edges = $connection->table('navigation_edges as e')
            ->join('navigation_nodes as s', 's.id', '=', 'e.source_node_id')
            ->join('floors as sf', 'sf.id', '=', 's.floor_id')
            ->join('navigation_nodes as t', 't.id', '=', 'e.target_node_id')
            ->join('floors as tf', 'tf.id', '=', 't.floor_id')
            ->where('sf.building_id', $buildingId)
            ->where('tf.building_id', $buildingId)
            ->select(['s.code as source_code', 't.code as target_code', 'e.connection_type', 'e.distance_meters', 'e.distance_source', 'e.is_bidirectional', 'e.is_active'])
            ->get();
        $expected = [];
        foreach ([1, 7] as $start) {
            for ($number = $start; $number < $start + 5; $number++) {
                $expected[] = [sprintf('SIM-N-%02d', $number), sprintf('SIM-N-%02d', $number + 1), 'corridor', 10.0];
            }
        }
        $expected[] = ['SIM-N-01', 'SIM-N-07', 'stairs', 8.0];

        if ($edges->count() !== count($expected)) {
            throw new RuntimeException('Simulation graph edge count is unexpected.');
        }
        foreach ($expected as [$source, $target, $type, $distance]) {
            $match = $edges->first(fn (object $edge): bool => $edge->source_code === $source
                && $edge->target_code === $target
                && $edge->connection_type === $type);
            if (! $match
                || abs((float) $match->distance_meters - $distance) > 0.001
                || $match->distance_source !== 'manual'
                || ! (bool) $match->is_bidirectional
                || ! (bool) $match->is_active) {
                throw new RuntimeException('Simulation graph edge differs from the reviewed fixture.');
            }
        }

        $checkpointCount = $connection->table('qr_checkpoints as q')
            ->join('navigation_nodes as n', 'n.id', '=', 'q.node_id')
            ->join('floors as f', 'f.id', '=', 'n.floor_id')
            ->where('f.building_id', $buildingId)
            ->where('q.is_active', true)
            ->count();
        if ($checkpointCount !== 12) {
            throw new RuntimeException('Active simulation checkpoint count is unexpected.');
        }
    }

    private function sameNullableDecimal(mixed $actual, string $expected): bool
    {
        return $actual === null || abs((float) $actual - (float) $expected) < 0.0005;
    }

    /** @param array{building: object, floors: Collection<int, object>, files: array<int, array{source: string, contents: string, state: string}>} $plan */
    private function renderPlan(array $plan, bool $apply): void
    {
        $this->line('Target fixture: '.self::BUILDING_CODE.' (record '.$plan['building']->id.'), status draft.');
        $this->line('Operasi: '.($apply ? 'apply terbatas' : 'preview read-only').'; graph, akun, QR, dan status gedung tidak diubah.');
        $this->table(
            ['Floor ID', 'Lantai', 'floorplan_path', 'width_m', 'height_m', 'File private'],
            $plan['floors']->map(function (object $floor) use ($plan): array {
                $number = (int) $floor->floor_number;
                $asset = self::FLOORS[$number];

                return [
                    $floor->id,
                    $number,
                    sprintf('%s -> %s', $floor->floorplan_path ?? '(null)', $asset['path']),
                    sprintf('%s -> %s', $floor->width_m ?? '(null)', $asset['width_m']),
                    sprintf('%s -> %s', $floor->height_m ?? '(null)', $asset['height_m']),
                    $plan['files'][$number]['state'],
                ];
            })->all(),
        );
    }

    /** @param array{building: object, floors: Collection<int, object>, files: array<int, array{source: string, contents: string, state: string}>} $plan
     * @param  array<string, string>  $createdFiles  path => SHA-256 of bytes created by this invocation
     */
    private function createMissingPrivateFiles(array $plan, array &$createdFiles): void
    {
        $disk = Storage::disk('local');
        foreach ($plan['floors'] as $floor) {
            $number = (int) $floor->floor_number;
            $relativePath = self::FLOORS[$number]['path'];
            if ($disk->exists($relativePath)) {
                continue;
            }

            $target = $disk->path($relativePath);
            $root = rtrim($disk->path(''), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
            if (! str_starts_with(strtolower($target), strtolower($root))) {
                throw new RuntimeException('Private asset target is outside storage root.');
            }
            $directory = dirname($target);
            if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
                throw new RuntimeException('Unable to create private asset directory.');
            }
            $handle = @fopen($target, 'x+b');
            if ($handle === false) {
                throw new RuntimeException('Private asset appeared or could not be created.');
            }
            $createdFiles[$relativePath] = hash('sha256', $plan['files'][$number]['contents']);
            try {
                $contents = $plan['files'][$number]['contents'];
                $offset = 0;
                while ($offset < strlen($contents)) {
                    $written = fwrite($handle, substr($contents, $offset));
                    if ($written === false || $written === 0) {
                        throw new RuntimeException('Unable to write private simulation asset.');
                    }
                    $offset += $written;
                }
                if (! fflush($handle)) {
                    throw new RuntimeException('Unable to flush private simulation asset.');
                }
            } finally {
                fclose($handle);
            }
        }
    }

    /** @param array<string, string> $createdFiles path => SHA-256 */
    private function removeCreatedPrivateFiles(array $createdFiles): bool
    {
        $disk = Storage::disk('local');
        $failed = false;
        foreach (array_reverse($createdFiles, true) as $path => $hash) {
            if (! $disk->exists($path)) {
                continue;
            }

            $contents = @file_get_contents($disk->path($path));
            if (! is_string($contents) || ! hash_equals($hash, hash('sha256', $contents))) {
                $failed = true;

                continue;
            }

            if (! $disk->delete($path)) {
                $failed = true;
            }
        }

        return $failed;
    }
}
