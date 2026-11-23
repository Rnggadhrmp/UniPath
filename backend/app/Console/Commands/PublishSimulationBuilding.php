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

class PublishSimulationBuilding extends Command
{
    protected $signature = 'unipath:publish-simulation-building
        {--apply : Publish only the validated UniPath simulation building}
        {--confirm= : Must be exactly SIM-BLD-A when --apply is used}';

    protected $description = 'Preview or explicitly publish the validated SIM-BLD-A demo building.';

    private const BUILDING_CODE = 'SIM-BLD-A';

    private const BUILDING_NAME = 'Gedung Simulasi A';

    private const FLOORPLAN_PATHS_V1 = [
        1 => 'simulation/floorplans/floor-1.svg',
        2 => 'simulation/floorplans/floor-2.svg',
    ];

    private const FLOORPLAN_PATHS_V2 = [
        1 => 'simulation/floorplans/v2/floor-1.svg',
        2 => 'simulation/floorplans/v2/floor-2.svg',
    ];

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        if ($this->option('confirm') !== null && ! $apply) {
            $this->error('--confirm hanya dapat digunakan bersama --apply.');

            return self::FAILURE;
        }
        if ($apply && $this->option('confirm') !== self::BUILDING_CODE) {
            $this->error('Apply ditolak. Sertakan --confirm=SIM-BLD-A untuk mengonfirmasi target tepat.');

            return self::FAILURE;
        }

        try {
            $connection = DB::connection();
            $this->assertSafeTarget($connection);
            $result = $this->validateBuilding($connection);
            $this->renderChecks($result);

            if ($result['failed'] !== []) {
                $this->error('Validasi gagal; status gedung tidak diubah.');

                return self::FAILURE;
            }

            $building = $result['building'];
            if ($building->status === 'published') {
                $this->info('Gedung sudah published dan valid; tidak ada perubahan (idempoten).');

                return self::SUCCESS;
            }

            if (! $apply) {
                $this->info('PREVIEW PASS: SIM-BLD-A siap dipublikasikan; belum ada perubahan data.');

                return self::SUCCESS;
            }

            DB::transaction(function () use ($connection, $building): void {
                $locked = $connection->table('buildings')
                    ->where('id', $building->id)
                    ->where('code', self::BUILDING_CODE)
                    ->lockForUpdate()
                    ->first();
                if (! $locked || $locked->status !== 'draft') {
                    throw new RuntimeException('Simulation building is no longer an unpublished draft.');
                }

                $this->lockFixtureRows($connection, (int) $building->id);
                $current = $this->validateBuilding($connection);
                if ($current['failed'] !== [] || $current['building']->status !== 'draft') {
                    throw new RuntimeException('Simulation fixture failed validation after acquiring locks.');
                }

                $changed = $connection->table('buildings')
                    ->where('id', $building->id)
                    ->where('code', self::BUILDING_CODE)
                    ->where('status', 'draft')
                    ->update([
                        'status' => 'published',
                        'published_at' => now(),
                        'graph_version' => (int) $locked->graph_version + 1,
                    ]);

                if ($changed !== 1) {
                    throw new RuntimeException('Expected exactly one building row to change.');
                }
            });

            $this->info('SIM-BLD-A dipublikasikan; tidak ada gedung atau tabel lain yang diubah.');

            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Operasi dihentikan karena target atau validasi publikasi tidak lagi memenuhi syarat.');

            return self::FAILURE;
        }
    }

    private function assertSafeTarget(Connection $connection): void
    {
        if (app()->environment('testing')) {
            if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
                throw new RuntimeException('Publication tests must use isolated SQLite memory.');
            }

            return;
        }

        if (! app()->environment('local')
            || $connection->getDriverName() !== 'mysql'
            || $connection->getConfig('host') !== '127.0.0.1'
            || (int) $connection->getConfig('port') !== 3306
            || $connection->getDatabaseName() !== 'unipath_db') {
            throw new RuntimeException('Only local MySQL 127.0.0.1:3306/unipath_db is permitted.');
        }
    }

    /** @return array{building: object, failed: list<string>, rows: list<array{check: string, pass: bool, detail: string}>} */
    private function validateBuilding(Connection $connection): array
    {
        $building = $connection->table('buildings')->where('code', self::BUILDING_CODE)->first();
        if (! $building) {
            return [
                'building' => (object) ['id' => '-', 'status' => 'missing', 'graph_version' => 0],
                'failed' => ['SIM-BLD-A ditemukan tepat satu kali'],
                'rows' => [['check' => 'Identitas gedung', 'pass' => false, 'detail' => 'Target fixture tidak ditemukan.']],
            ];
        }

        $rows = [];
        $failed = [];
        $this->recordCheck($rows, $failed, 'Identitas simulasi',
            $building->name === self::BUILDING_NAME
                && str_starts_with($building->code, 'SIM-')
                && str_contains(strtolower((string) $building->description), 'simulasi')
                && $building->deleted_at === null,
            'Kode, nama, dan deskripsi harus menandai data simulasi.');

        $stateValid = ($building->status === 'draft' && $building->published_at === null)
            || ($building->status === 'published' && $building->published_at !== null);
        $this->recordCheck($rows, $failed, 'Status awal', $stateValid,
            $building->status === 'draft' ? 'draft; belum dipublikasikan.' : 'Harus draft atau sudah published secara konsisten.');

        $version = (int) $building->graph_version;
        $versionValid = $version >= 1
            && ($building->status === 'published' ? $version >= 2 : $version < 4294967295);
        $this->recordCheck($rows, $failed, 'graph_version', $versionValid,
            'Versi sekarang: '.$version.'; publikasi draft menaikkan versi satu kali.');

        $floors = $connection->table('floors')
            ->where('building_id', $building->id)
            ->orderBy('floor_number')
            ->get();
        $this->recordCheck($rows, $failed, 'Jumlah lantai', $floors->count() === 2,
            'Ditemukan '.$floors->count().' baris lantai; harus tepat dua.');

        $floorPaths = $floors->pluck('floorplan_path', 'floor_number')->all();
        $profile = $floorPaths === self::FLOORPLAN_PATHS_V1 ? 'v1'
            : ($floorPaths === self::FLOORPLAN_PATHS_V2 ? 'v2' : null);
        $this->recordCheck($rows, $failed, 'Profil aset', $profile !== null,
            $profile === null ? 'Path aset harus seluruhnya V1 atau seluruhnya V2.' : 'Aset '.$profile.' konsisten; tidak ada campuran versi.');

        $floorIds = [];
        foreach ($floors as $index => $floor) {
            $number = (int) $floor->floor_number;
            $floorIds[] = (int) $floor->id;
            $expectedPath = $profile === 'v2'
                ? (self::FLOORPLAN_PATHS_V2[$number] ?? null)
                : (self::FLOORPLAN_PATHS_V1[$number] ?? null);
            $metadataValid = $number === $index + 1
                && $expectedPath !== null
                && $floor->label === "Lantai Simulasi {$number}"
                && (bool) $floor->is_active
                && $floor->deleted_at === null
                && $floor->floorplan_path === $expectedPath
                && abs((float) $floor->width_m - 70.0) < 0.0005
                && abs((float) $floor->height_m - 46.667) < 0.0005;
            $this->recordCheck($rows, $failed, "Lantai {$number} aktif dan berdimensi simulasi", $metadataValid,
                'Path, status aktif, label, dan dimensi harus cocok dengan aset review.');

            if ($expectedPath !== null) {
                $assetPass = $this->validatePrivateSvg($expectedPath, $number, $profile ?? 'v1');
                $this->recordCheck($rows, $failed, "Aset privat lantai {$number}", $assetPass,
                    'SVG harus valid, bertipe image/svg+xml, dan identik dengan source simulasi.');
            }
        }

        $rooms = $connection->table('rooms')->whereIn('floor_id', $floorIds)->get();
        $this->recordCheck($rows, $failed, 'Ruangan simulasi', $rooms->count() === 12
            && $rooms->every(fn (object $room): bool => (bool) $room->is_active && $room->deleted_at === null),
            'Harus ada 12 ruangan aktif.');

        $nodes = $connection->table('navigation_nodes as n')
            ->join('floors as f', 'f.id', '=', 'n.floor_id')
            ->leftJoin('rooms as r', 'r.id', '=', 'n.room_id')
            ->where('f.building_id', $building->id)
            ->select(['n.id', 'n.floor_id', 'n.room_id', 'n.code', 'n.name as node_name', 'n.node_type', 'n.x_normalized', 'n.y_normalized', 'n.is_active', 'n.deleted_at as node_deleted_at', 'r.id as joined_room_id', 'r.code as room_code', 'r.name as room_name', 'r.room_type as room_type', 'r.floor_id as room_floor_id', 'r.is_active as room_active', 'r.deleted_at as room_deleted_at', 'f.floor_number', 'f.deleted_at as floor_deleted_at'])
            ->orderBy('n.code')
            ->get();
        $nodeCodes = [];
        $expectedNodes = $this->expectedNodes($profile ?? 'v1');
        $nodeValid = $nodes->count() === count($expectedNodes);
        foreach ($nodes as $node) {
            $expected = $expectedNodes[(string) $node->code] ?? null;
            if ($expected === null) {
                $nodeValid = false;

                continue;
            }
            $nodeCodes[(int) $node->id] = (string) $node->code;
            $nodeValid = $nodeValid
                && (int) $node->floor_number === $expected['floor']
                && $node->node_type === $expected['type']
                && ($expected['room_code'] === null
                    ? $node->room_id === null && $node->joined_room_id === null
                    : $node->room_code === $expected['room_code']
                        && $node->room_name === $expected['room_name']
                        && $node->room_type === $expected['room_type']
                        && ($profile !== 'v2' || $node->node_name === $expected['room_name'])
                        && $node->joined_room_id !== null
                        && (int) $node->room_floor_id === (int) $node->floor_id
                        && (bool) $node->room_active
                        && $node->room_deleted_at === null)
                && $node->node_deleted_at === null
                && $node->floor_deleted_at === null
                && (bool) $node->is_active
                && abs((float) $node->x_normalized - $expected['x']) < 0.000001
                && abs((float) $node->y_normalized - $expected['y']) < 0.000001;
        }
        $this->recordCheck($rows, $failed, 'Node, koordinat, dan relasi ruang', $nodeValid,
            count($expectedNodes).' node aktif harus cocok dengan profil '.$profile.' dan relasi ruang/lantai fixture.');

        $edges = $connection->table('navigation_edges as e')
            ->join('navigation_nodes as s', 's.id', '=', 'e.source_node_id')
            ->join('floors as sf', 'sf.id', '=', 's.floor_id')
            ->join('navigation_nodes as t', 't.id', '=', 'e.target_node_id')
            ->join('floors as tf', 'tf.id', '=', 't.floor_id')
            ->where(function ($query) use ($building): void {
                $query->where('sf.building_id', $building->id)
                    ->orWhere('tf.building_id', $building->id);
            })
            ->select(['s.code as source_code', 'sf.building_id as source_building_id', 't.code as target_code', 'tf.building_id as target_building_id', 'e.connection_type', 'e.distance_meters', 'e.distance_source', 'e.is_bidirectional', 'e.is_active'])
            ->get();
        $expectedEdges = $this->expectedEdges($profile ?? 'v1');
        $edgeValid = $edges->count() === count($expectedEdges);
        foreach ($expectedEdges as [$source, $target, $type, $distance]) {
            $edge = $edges->first(fn (object $item): bool => $item->source_code === $source
                && $item->target_code === $target
                && $item->connection_type === $type);
            $edgeValid = $edgeValid && $edge !== null
                && (int) $edge->source_building_id === (int) $building->id
                && (int) $edge->target_building_id === (int) $building->id
                && abs((float) $edge->distance_meters - $distance) < 0.001
                && $edge->distance_source === 'manual'
                && (bool) $edge->is_active
                && (bool) $edge->is_bidirectional;
        }
        $connected = $this->allNodesReachable(
            $nodeCodes,
            $edges,
            $profile === 'v2' ? 'SIM-E-L1-FRONT' : 'SIM-N-01',
            count($expectedNodes),
        );
        $this->recordCheck($rows, $failed, 'Edge dan konektivitas graph', $edgeValid && $connected,
            count($expectedEdges).' edge aktif sesuai profil; kedua lantai terhubung melalui landing stairs.');

        $activeQr = $connection->table('qr_checkpoints as q')
            ->join('navigation_nodes as n', 'n.id', '=', 'q.node_id')
            ->join('floors as f', 'f.id', '=', 'n.floor_id')
            ->where('f.building_id', $building->id)
            ->where('q.is_active', true)
            ->select(['n.code', DB::raw('COUNT(q.id) as checkpoint_count')])
            ->groupBy('n.code')
            ->get();
        $allQr = $connection->table('qr_checkpoints as q')
            ->join('navigation_nodes as n', 'n.id', '=', 'q.node_id')
            ->join('floors as f', 'f.id', '=', 'n.floor_id')
            ->where('f.building_id', $building->id)
            ->count();
        $expectedQrNodes = array_map(fn (int $number): string => sprintf('SIM-N-%02d', $number), range(1, 12));
        $actualQrNodes = $activeQr->pluck('code')->sort()->values()->all();
        $qrValid = $allQr === 12 && $activeQr->count() === 12 && $actualQrNodes === $expectedQrNodes
            && $activeQr->every(fn (object $checkpoint): bool => (int) $checkpoint->checkpoint_count === 1);
        $this->recordCheck($rows, $failed, 'QR checkpoint', $qrValid,
            '12 checkpoint aktif tetap melekat pada 12 node tujuan; hash dan token tidak dibaca atau ditampilkan.');

        return ['building' => $building, 'failed' => $failed, 'rows' => $rows];
    }

    /** @return array<string, array{floor: int, type: string, x: float, y: float, room_code: ?string, room_name: ?string, room_type: ?string}> */
    private function expectedNodes(string $profile): array
    {
        $roomMetadata = [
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
        $nodes = [];
        for ($number = 1; $number <= 12; $number++) {
            $floor = $number <= 6 ? 1 : 2;
            $position = ($number - 1) % 6 + 1;
            [$v2RoomCode, $v2RoomName, $v2RoomType] = $roomMetadata[$number - 1];
            $nodes[sprintf('SIM-N-%02d', $number)] = [
                'floor' => $floor, 'type' => 'room', 'x' => $position / 7, 'y' => 0.5,
                'room_code' => $profile === 'v2' ? $v2RoomCode : sprintf('SIM-R-%02d', $number),
                'room_name' => $profile === 'v2' ? $v2RoomName : "Ruang Simulasi $number",
                'room_type' => $profile === 'v2' ? $v2RoomType : 'classroom',
            ];
        }

        if ($profile === 'v1') {
            return $nodes;
        }

        foreach ([1, 2] as $floor) {
            foreach (['W' => 0.36, 'M' => 0.50, 'E' => 0.64] as $suffix => $x) {
                $nodes[sprintf('SIM-C-L%d-%s', $floor, $suffix)] = [
                    'floor' => $floor, 'type' => 'corridor', 'x' => $x, 'y' => 0.5, 'room_code' => null, 'room_name' => null, 'room_type' => null,
                ];
            }
            foreach (['A' => 0.36, 'B' => 0.64] as $suffix => $x) {
                $nodes[sprintf('SIM-S-L%d-%s', $floor, $suffix)] = [
                    'floor' => $floor, 'type' => 'stairs', 'x' => $x, 'y' => 0.42, 'room_code' => null, 'room_name' => null, 'room_type' => null,
                ];
            }
        }
        foreach ([
            'FRONT' => [0.50, 0.14], 'BACK' => [0.50, 0.86],
            'WEST' => [0.08, 0.50], 'EAST' => [0.92, 0.50],
        ] as $suffix => [$x, $y]) {
            $nodes['SIM-E-L1-'.$suffix] = [
                'floor' => 1, 'type' => 'entrance', 'x' => $x, 'y' => $y, 'room_code' => null, 'room_name' => null, 'room_type' => null,
            ];
        }

        return $nodes;
    }

    /** @return list<array{string, string, string, float}> */
    private function expectedEdges(string $profile): array
    {
        $edges = [];
        if ($profile === 'v1') {
            foreach ([1, 7] as $start) {
                for ($number = $start; $number < $start + 5; $number++) {
                    $edges[] = [sprintf('SIM-N-%02d', $number), sprintf('SIM-N-%02d', $number + 1), 'corridor', 10.0];
                }
            }
            $edges[] = ['SIM-N-01', 'SIM-N-07', 'stairs', 8.0];

            return $edges;
        }

        foreach ([1 => 1, 2 => 7] as $floor => $start) {
            $spine = [
                [sprintf('SIM-N-%02d', $start), 1 / 7],
                [sprintf('SIM-N-%02d', $start + 1), 2 / 7],
                [sprintf('SIM-C-L%d-W', $floor), 0.36],
                [sprintf('SIM-N-%02d', $start + 2), 3 / 7],
                [sprintf('SIM-C-L%d-M', $floor), 0.50],
                [sprintf('SIM-N-%02d', $start + 3), 4 / 7],
                [sprintf('SIM-C-L%d-E', $floor), 0.64],
                [sprintf('SIM-N-%02d', $start + 4), 5 / 7],
                [sprintf('SIM-N-%02d', $start + 5), 6 / 7],
            ];
            for ($index = 0; $index < count($spine) - 1; $index++) {
                [$source, $sourceX] = $spine[$index];
                [$target, $targetX] = $spine[$index + 1];
                $edges[] = [$source, $target, 'corridor', abs($targetX - $sourceX) * 70];
            }
            $edges[] = [sprintf('SIM-C-L%d-W', $floor), sprintf('SIM-S-L%d-A', $floor), 'corridor', 0.08 * 46.667];
            $edges[] = [sprintf('SIM-C-L%d-E', $floor), sprintf('SIM-S-L%d-B', $floor), 'corridor', 0.08 * 46.667];
        }

        $edges[] = ['SIM-S-L1-A', 'SIM-S-L2-A', 'stairs', 8.0];
        $edges[] = ['SIM-S-L1-B', 'SIM-S-L2-B', 'stairs', 8.0];
        $edges[] = ['SIM-E-L1-FRONT', 'SIM-C-L1-M', 'entrance', 0.36 * 46.667];
        $edges[] = ['SIM-E-L1-BACK', 'SIM-C-L1-M', 'entrance', 0.36 * 46.667];
        $edges[] = ['SIM-E-L1-WEST', 'SIM-N-01', 'entrance', (1 / 7 - 0.08) * 70];
        $edges[] = ['SIM-E-L1-EAST', 'SIM-N-06', 'entrance', (0.92 - 6 / 7) * 70];

        return $edges;
    }

    private function validatePrivateSvg(string $relativePath, int $floorNumber, string $profile): bool
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($relativePath)) {
            return false;
        }

        try {
            if ($disk->mimeType($relativePath) !== 'image/svg+xml') {
                return false;
            }
            $contents = $disk->get($relativePath);
            $sourcePath = $profile === 'v2'
                ? base_path(sprintf('../design/floor-plans/simulation/v2/floor-%d.svg', $floorNumber))
                : base_path(sprintf('../design/floor-plans/simulation/floor-%d.svg', $floorNumber));
            $source = @file_get_contents($sourcePath);
            if (! is_string($source) || ! hash_equals(hash('sha256', $source), hash('sha256', $contents))) {
                return false;
            }

            $document = new DOMDocument;
            $previous = libxml_use_internal_errors(true);
            try {
                $loaded = $document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS);
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
            $root = $document->documentElement;

            return $loaded
                && $root?->namespaceURI === 'http://www.w3.org/2000/svg'
                && $root->getAttribute('data-simulation') === 'true'
                && $root->getAttribute('data-floor-number') === (string) $floorNumber
                && $root->getAttribute('data-width-m') === '70'
                && $root->getAttribute('data-height-m') === '46.667';
        } catch (Throwable) {
            return false;
        }
    }

    /** @param array<int, string> $nodeCodes */
    private function allNodesReachable(array $nodeCodes, Collection $edges, string $startCode, int $expectedNodeCount): bool
    {
        if (count($nodeCodes) !== $expectedNodeCount) {
            return false;
        }

        $adjacency = array_fill_keys(array_values($nodeCodes), []);
        foreach ($edges as $edge) {
            if (! (bool) $edge->is_active
                || ! isset($adjacency[$edge->source_code], $adjacency[$edge->target_code])) {
                continue;
            }
            $adjacency[$edge->source_code][] = $edge->target_code;
            if ((bool) $edge->is_bidirectional) {
                $adjacency[$edge->target_code][] = $edge->source_code;
            }
        }

        $start = $startCode;
        if (! isset($adjacency[$start])) {
            return false;
        }
        $visited = [$start => true];
        $queue = [$start];
        while ($queue !== []) {
            $current = array_shift($queue);
            foreach ($adjacency[$current] as $next) {
                if (! isset($visited[$next])) {
                    $visited[$next] = true;
                    $queue[] = $next;
                }
            }
        }

        return count($visited) === count($adjacency);
    }

    /** @param list<array{check: string, pass: bool, detail: string}> $rows
     * @param  list<string>  $failed
     */
    private function recordCheck(array &$rows, array &$failed, string $check, bool $pass, string $detail): void
    {
        $rows[] = ['check' => $check, 'pass' => $pass, 'detail' => $detail];
        if (! $pass) {
            $failed[] = $check;
        }
    }

    /** @param array{building: object, failed: list<string>, rows: list<array{check: string, pass: bool, detail: string}>} $result */
    private function renderChecks(array $result): void
    {
        $this->line('Target: '.self::BUILDING_CODE.' (record '.$result['building']->id.'); status '.$result['building']->status.'.');
        $this->table(
            ['Validasi', 'Hasil', 'Detail'],
            array_map(fn (array $row): array => [$row['check'], $row['pass'] ? 'PASS' : 'FAIL', $row['detail']], $result['rows']),
        );
    }

    private function lockFixtureRows(Connection $connection, int $buildingId): void
    {
        $floorIds = $connection->table('floors')->where('building_id', $buildingId)->orderBy('id')->lockForUpdate()->pluck('id');
        $roomIds = $connection->table('rooms')->whereIn('floor_id', $floorIds)->orderBy('id')->lockForUpdate()->pluck('id');
        $nodeIds = $connection->table('navigation_nodes')->whereIn('floor_id', $floorIds)->orderBy('id')->lockForUpdate()->pluck('id');
        $connection->table('navigation_edges')
            ->where(function ($query) use ($nodeIds): void {
                $query->whereIn('source_node_id', $nodeIds)->orWhereIn('target_node_id', $nodeIds);
            })->orderBy('id')->lockForUpdate()->get();
        $connection->table('qr_checkpoints')->whereIn('node_id', $nodeIds)->orderBy('id')->lockForUpdate()->get();
    }
}
