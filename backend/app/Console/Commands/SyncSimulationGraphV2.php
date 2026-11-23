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

/** Safely migrates the one local simulation fixture from graph profile V1 to V2. */
class SyncSimulationGraphV2 extends Command
{
    protected $signature = 'unipath:sync-simulation-graph-v2 {--apply : Apply the reviewed V1 to V2 transition} {--confirm= : Must equal SIM-BLD-A when applying}';

    protected $description = 'Preview or apply the guarded SIM-BLD-A navigation graph V2 transition.';

    private const BUILDING_CODE = 'SIM-BLD-A';

    private const BUILDING_NAME = 'Gedung Simulasi A';

    private const FLOOR_V1_PATHS = [
        1 => 'simulation/floorplans/floor-1.svg',
        2 => 'simulation/floorplans/floor-2.svg',
    ];

    private const FLOOR_V2_PATHS = [
        1 => 'simulation/floorplans/v2/floor-1.svg',
        2 => 'simulation/floorplans/v2/floor-2.svg',
    ];

    /** @var array<int, array{code: string, name: string, type: string}> */
    private const ROOMS = [
        1 => ['code' => 'FTK-001', 'name' => 'Ruang Multimedia', 'type' => 'other'],
        2 => ['code' => 'FTK-002', 'name' => 'Laboratorium Komputer', 'type' => 'laboratory'],
        3 => ['code' => 'FTK-003', 'name' => 'Ruang Kelas A', 'type' => 'classroom'],
        4 => ['code' => 'FTK-004', 'name' => 'Ruang Praktikum', 'type' => 'laboratory'],
        5 => ['code' => 'FTK-005', 'name' => 'Ruang Kelas B', 'type' => 'classroom'],
        6 => ['code' => 'FTK-006', 'name' => 'Ruang Dosen', 'type' => 'lecturer'],
        7 => ['code' => 'FTK-007', 'name' => 'Ruang Kelas C', 'type' => 'classroom'],
        8 => ['code' => 'FTK-008', 'name' => 'Laboratorium Jaringan', 'type' => 'laboratory'],
        9 => ['code' => 'FTK-009', 'name' => 'Ruang Seminar', 'type' => 'classroom'],
        10 => ['code' => 'FTK-010', 'name' => 'Ruang Kelas D', 'type' => 'classroom'],
        11 => ['code' => 'FTK-011', 'name' => 'Laboratorium Multimedia', 'type' => 'laboratory'],
        12 => ['code' => 'FTK-012', 'name' => 'Ruang Diskusi', 'type' => 'other'],
    ];

    public function handle(): int
    {
        $createdFiles = [];

        try {
            $connection = DB::connection();
            $this->assertAllowedTarget($connection, (bool) $this->option('apply'));
            $plan = $this->buildPlan($connection);
            $this->renderPreview($plan);

            if (! $this->option('apply')) {
                $this->info('Mode preview: database dan private storage tidak diubah.');

                return self::SUCCESS;
            }

            if ($plan['profile'] === 'v2') {
                $this->info('Graph V2 sudah diterapkan; tidak ada perubahan dan graph_version tidak dinaikkan.');

                return self::SUCCESS;
            }

            $this->preparePrivateAssets($plan, $createdFiles);
            $this->applyTransition($connection, $plan);
            $this->info('Transisi graph simulasi V1 ke V2 berhasil diterapkan pada target yang telah divalidasi.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $cleanupFailed = $this->removeCreatedPrivateAssets($createdFiles);
            $this->error('Transisi dibatalkan: '.$exception->getMessage());
            if ($cleanupFailed) {
                $this->error('Pembersihan aset V2 baru tidak tuntas; file yang tidak dirujuk database perlu diperiksa pada private storage.');
            }

            return self::FAILURE;
        }
    }

    private function assertAllowedTarget(Connection $connection, bool $apply): void
    {
        if (app()->environment('testing')) {
            if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
                throw new RuntimeException('Tes command hanya boleh memakai SQLite in-memory.');
            }
            if ($apply && $this->option('confirm') !== self::BUILDING_CODE) {
                throw new RuntimeException('Mode apply pada tes juga memerlukan --confirm=SIM-BLD-A.');
            }

            return;
        }

        if (! app()->environment('local')) {
            throw new RuntimeException('Command hanya diizinkan pada APP_ENV=local (atau SQLite in-memory untuk tes).');
        }

        $default = (string) config('database.default');
        $mysql = config("database.connections.{$default}");
        if ($default !== 'mysql'
            || $connection->getDriverName() !== 'mysql'
            || ($mysql['host'] ?? null) !== '127.0.0.1'
            || (string) ($mysql['port'] ?? '') !== '3306'
            || ($mysql['database'] ?? null) !== 'unipath_db') {
            throw new RuntimeException('Target wajib MySQL lokal 127.0.0.1:3306/unipath_db.');
        }

        $identity = $connection->selectOne('SELECT DATABASE() AS database_name, @@port AS server_port');
        if (($identity->database_name ?? null) !== 'unipath_db' || (int) ($identity->server_port ?? 0) !== 3306) {
            throw new RuntimeException('Identitas koneksi aktual tidak cocok dengan target MySQL UniPath.');
        }

        if ($apply && $this->option('confirm') !== self::BUILDING_CODE) {
            throw new RuntimeException('Mode apply memerlukan --confirm=SIM-BLD-A.');
        }
    }

    /** @return array<string, mixed> */
    private function buildPlan(Connection $connection): array
    {
        $building = $connection->table('buildings')->where('code', self::BUILDING_CODE)->first();
        if (! $building
            || $building->name !== self::BUILDING_NAME
            || ! str_starts_with($building->code, 'SIM-')
            || ! str_contains(mb_strtolower((string) $building->description), 'simulasi')
            || $building->deleted_at !== null
            || $building->status !== 'published'
            || $building->published_at === null) {
            throw new RuntimeException('Identitas atau status published SIM-BLD-A tidak cocok dengan fixture simulasi.');
        }

        $version = (int) $building->graph_version;
        if (! in_array($version, [2, 3], true)) {
            throw new RuntimeException("graph_version harus 2 untuk V1 atau 3 untuk V2; ditemukan {$version}.");
        }

        $floors = $connection->table('floors')->where('building_id', $building->id)->orderBy('floor_number')->get();
        if ($floors->count() !== 2) {
            throw new RuntimeException('Target harus memiliki tepat dua record lantai.');
        }
        $floorIds = [];
        foreach ($floors as $index => $floor) {
            $number = $index + 1;
            if ((int) $floor->floor_number !== $number
                || $floor->label !== "Lantai Simulasi {$number}"
                || ! (bool) $floor->is_active
                || $floor->deleted_at !== null
                || abs((float) $floor->width_m - 70.0) >= 0.0005
                || abs((float) $floor->height_m - 46.667) >= 0.0005) {
                throw new RuntimeException("Metadata lantai {$number} tidak cocok dengan fixture simulasi.");
            }
            $floorIds[$number] = (int) $floor->id;
        }

        $paths = $floors->pluck('floorplan_path', 'floor_number')->all();
        $profile = $paths === self::FLOOR_V1_PATHS ? 'v1'
            : ($paths === self::FLOOR_V2_PATHS ? 'v2' : null);
        if ($profile === null || ($profile === 'v1' && $version !== 2) || ($profile === 'v2' && $version !== 3)) {
            throw new RuntimeException('Path aset dan graph_version bercampur atau tidak cocok dengan profil V1/V2.');
        }

        $rooms = $connection->table('rooms')->whereIn('floor_id', array_values($floorIds))->orderBy('id')->get();
        if ($rooms->count() !== 12) {
            throw new RuntimeException('Jumlah ruangan target harus tepat 12.');
        }
        $roomByNumber = [];
        foreach ($rooms as $room) {
            if (! preg_match('/^SIM-R-(\d{2})$/', (string) $room->code, $matches)) {
                $number = array_search($room->code, array_column(self::ROOMS, 'code'), true);
                if ($number === false) {
                    throw new RuntimeException('Kode ruang di luar mapping V1/V2 ditemukan.');
                }
                $number = (int) $number + 1;
            } else {
                $number = (int) $matches[1];
            }
            if ($number < 1 || $number > 12 || isset($roomByNumber[$number])) {
                throw new RuntimeException('Pemetaan kode ruang duplikat atau tidak valid.');
            }
            $expectedFloor = $number <= 6 ? 1 : 2;
            $expectedRoom = self::ROOMS[$number];
            $expectedCode = $profile === 'v1' ? sprintf('SIM-R-%02d', $number) : $expectedRoom['code'];
            $expectedName = $profile === 'v1' ? "Ruang Simulasi {$number}" : $expectedRoom['name'];
            $expectedType = $profile === 'v1' ? 'classroom' : $expectedRoom['type'];
            if ((int) $room->floor_id !== $floorIds[$expectedFloor]
                || $room->code !== $expectedCode
                || $room->name !== $expectedName
                || $room->room_type !== $expectedType
                || ! (bool) $room->is_active
                || $room->operational_status !== 'open'
                || $room->deleted_at !== null
                || ! str_contains(mb_strtolower((string) $room->description), 'simulasi')) {
                throw new RuntimeException("Record ruang {$number} tidak cocok dengan profil fixture {$profile}.");
            }
            $roomByNumber[$number] = $room;
        }
        ksort($roomByNumber);
        if (count($roomByNumber) !== 12) {
            throw new RuntimeException('Mapping room_id fixture tidak lengkap.');
        }

        $nodes = $connection->table('navigation_nodes')->whereIn('floor_id', array_values($floorIds))->orderBy('id')->get();
        $expectedNodeCodes = $profile === 'v1'
            ? $this->v1NodeCodes()
            : [...$this->v1NodeCodes(), ...array_keys($this->v2NodeDefinitions())];
        if ($nodes->count() !== count($expectedNodeCodes)) {
            throw new RuntimeException("Jumlah node tidak cocok dengan fixture {$profile}.");
        }
        $nodeByCode = [];
        $nodeIds = [];
        foreach ($nodes as $node) {
            if (isset($nodeByCode[$node->code])) {
                throw new RuntimeException('Kode node duplikat ditemukan.');
            }
            $nodeByCode[$node->code] = $node;
            $nodeIds[(int) $node->id] = (string) $node->code;
        }
        foreach ($expectedNodeCodes as $code) {
            if (! isset($nodeByCode[$code])) {
                throw new RuntimeException("Node fixture {$profile} tidak lengkap.");
            }
        }
        $this->validateNodes($nodeByCode, $roomByNumber, $floorIds, $profile);

        $edgeRows = $connection->table('navigation_edges as e')
            ->join('navigation_nodes as source', 'source.id', '=', 'e.source_node_id')
            ->join('navigation_nodes as target', 'target.id', '=', 'e.target_node_id')
            ->where(function ($query) use ($floorIds): void {
                $query->whereIn('source.floor_id', array_values($floorIds))
                    ->orWhereIn('target.floor_id', array_values($floorIds));
            })
            ->select(['e.id', 'e.source_node_id', 'e.target_node_id', 'e.distance_meters', 'e.connection_type', 'e.is_bidirectional', 'e.distance_source', 'e.is_active', 'source.floor_id as source_floor_id', 'target.floor_id as target_floor_id'])
            ->orderBy('e.id')->get();
        $this->validateEdges($edgeRows, $nodeIds, $profile);
        $this->validateGraphReachability($edgeRows, $nodeIds, $profile);

        $qrRows = $connection->table('qr_checkpoints')->whereIn('node_id', array_keys($nodeIds))
            ->select(['id', 'node_id', 'label', 'is_active'])->orderBy('id')->get();
        $roomNodeIds = [];
        for ($number = 1; $number <= 12; $number++) {
            $roomNodeIds[] = (int) $nodeByCode[sprintf('SIM-N-%02d', $number)]->id;
        }
        if ($qrRows->count() !== 12
            || $qrRows->contains(fn (object $qr): bool => ! (bool) $qr->is_active)
            || $qrRows->pluck('node_id')->map(fn ($id): int => (int) $id)->sort()->values()->all() !== collect($roomNodeIds)->sort()->values()->all()) {
            throw new RuntimeException('Relasi 12 checkpoint aktif ke node tujuan berubah atau tidak valid.');
        }

        $this->validateRoomUniqueness($connection, $floorIds, $profile);
        $this->validateAssets($floors, $profile);

        $dependents = $this->roomDependencyCounts($connection, array_map(fn (object $room): int => (int) $room->id, $roomByNumber));
        $desiredEdges = $this->v2EdgeDefinitions();
        $currentEdgeByIdentity = $this->edgeMap($edgeRows, $nodeIds);
        $reusedEdges = 0;
        foreach ($desiredEdges as $edge) {
            if (isset($currentEdgeByIdentity[$this->edgeIdentity($edge['source'], $edge['target'], $edge['type'])])) {
                $reusedEdges++;
            }
        }
        $activeNow = $edgeRows->where('is_active', true)->count();
        $activeV2 = count($desiredEdges);
        $this->validateAccessPolicies($connection, $building);

        return [
            'building' => $building,
            'floors' => $floors,
            'floor_ids' => $floorIds,
            'profile' => $profile,
            'rooms' => $roomByNumber,
            'nodes' => $nodeByCode,
            'node_ids' => $nodeIds,
            'edges' => $edgeRows,
            'qr_count' => $qrRows->count(),
            'dependents' => $dependents,
            'desired_edges' => $desiredEdges,
            'v1_edges' => $this->v1EdgeDefinitions(),
            'reused_edges' => $reusedEdges,
            'active_edges_now' => $activeNow,
            'active_edges_v2' => $activeV2,
        ];
    }

    /** @param array<string, object> $nodeByCode @param array<int, object> $roomByNumber @param array<int, int> $floorIds */
    private function validateNodes(array $nodeByCode, array $roomByNumber, array $floorIds, string $profile): void
    {
        for ($number = 1; $number <= 12; $number++) {
            $code = sprintf('SIM-N-%02d', $number);
            $node = $nodeByCode[$code];
            $expectedRoom = $roomByNumber[$number];
            $floorNumber = $number <= 6 ? 1 : 2;
            $x = (($number - 1) % 6 + 1) / 7;
            if ((int) $node->floor_id !== $floorIds[$floorNumber]
                || (int) $node->room_id !== (int) $expectedRoom->id
                || $node->node_type !== 'room'
                || ! (bool) $node->is_active
                || $node->deleted_at !== null
                || abs((float) $node->x_normalized - $x) > 0.000001
                || abs((float) $node->y_normalized - 0.5) > 0.000001
                || ($profile === 'v1' && $node->name !== "Titik Simulasi {$number}")
                || ($profile === 'v2' && $node->name !== self::ROOMS[$number]['name'])) {
                throw new RuntimeException("Node tujuan {$code} atau relasi room_id tidak cocok.");
            }
        }

        if ($profile === 'v1') {
            return;
        }

        foreach ($this->v2NodeDefinitions() as $code => $definition) {
            $node = $nodeByCode[$code];
            if ((int) $node->floor_id !== $floorIds[$definition['floor']]
                || $node->room_id !== null
                || $node->node_type !== $definition['type']
                || $node->name !== $definition['name']
                || ! (bool) $node->is_active
                || $node->deleted_at !== null
                || abs((float) $node->x_normalized - $definition['x']) > 0.000001
                || abs((float) $node->y_normalized - $definition['y']) > 0.000001) {
                throw new RuntimeException("Node non-destinasi {$code} tidak cocok dengan graph V2.");
            }
        }
    }

    private function validateEdges(Collection $edges, array $nodeIds, string $profile): void
    {
        $byIdentity = $this->edgeMap($edges, $nodeIds);
        if ($profile === 'v1') {
            $expected = $this->v1EdgeDefinitions();
            if ($edges->count() !== count($expected) || $edges->where('is_active', true)->count() !== count($expected)) {
                throw new RuntimeException('Jumlah edge V1 berubah dari baseline 11 edge aktif.');
            }
            foreach ($expected as $definition) {
                $edge = $byIdentity[$this->edgeIdentity($definition['source'], $definition['target'], $definition['type'])] ?? null;
                if (! $edge || ! (bool) $edge->is_active || ! $this->edgeMatches($edge, $definition)) {
                    throw new RuntimeException('Edge V1 tidak cocok dengan baseline graph_version=2.');
                }
            }

            return;
        }

        $expected = $this->v2EdgeDefinitions();
        if ($edges->where('is_active', true)->count() !== count($expected)
            || $edges->count() !== count($expected) + count($this->v1EdgesToDeactivate())) {
            throw new RuntimeException('Jumlah edge V2 aktif/nonaktif tidak cocok dengan hasil transisi idempotent.');
        }
        foreach ($expected as $definition) {
            $edge = $byIdentity[$this->edgeIdentity($definition['source'], $definition['target'], $definition['type'])] ?? null;
            if (! $edge || ! (bool) $edge->is_active || ! $this->edgeMatches($edge, $definition)) {
                throw new RuntimeException('Ada edge aktif V2 yang hilang atau drift.');
            }
        }
        foreach ($this->v1EdgesToDeactivate() as $definition) {
            $edge = $byIdentity[$this->edgeIdentity($definition['source'], $definition['target'], $definition['type'])] ?? null;
            if (! $edge || (bool) $edge->is_active) {
                throw new RuntimeException('Edge V1 lama tidak tercatat nonaktif sesuai transisi.');
            }
        }
    }

    private function validateGraphReachability(Collection $edges, array $nodeIds, string $profile): void
    {
        if ($profile === 'v1') {
            return;
        }

        $codesById = $nodeIds;
        $adjacency = array_fill_keys(array_values($codesById), []);
        foreach ($edges->where('is_active', true) as $edge) {
            $source = $codesById[(int) $edge->source_node_id] ?? null;
            $target = $codesById[(int) $edge->target_node_id] ?? null;
            if ($source === null || $target === null) {
                throw new RuntimeException('Edge aktif V2 mengarah ke node di luar graph target.');
            }
            $adjacency[$source][] = $target;
            if ((bool) $edge->is_bidirectional) {
                $adjacency[$target][] = $source;
            }
        }

        $starts = ['SIM-E-L1-FRONT', 'SIM-S-L1-A', 'SIM-S-L1-B', 'SIM-S-L2-A', 'SIM-S-L2-B'];
        foreach ($starts as $start) {
            if (! isset($adjacency[$start])) {
                throw new RuntimeException("Titik awal graph V2 {$start} tidak tersedia.");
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
            if (count($visited) !== count($adjacency)) {
                throw new RuntimeException("Graph V2 tidak terhubung dari titik awal {$start}.");
            }
        }
    }

    private function validateRoomUniqueness(Connection $connection, array $floorIds, string $profile): void
    {
        if ($profile !== 'v1') {
            return;
        }
        foreach (self::ROOMS as $number => $room) {
            $floorId = $floorIds[$number <= 6 ? 1 : 2];
            $collision = $connection->table('rooms')->where('floor_id', $floorId)->where('code', $room['code'])->exists();
            if ($collision) {
                throw new RuntimeException("Kode ruang tujuan {$room['code']} sudah dipakai record lain pada lantai target.");
            }
        }
    }

    private function validateAccessPolicies(Connection $connection, object $building): void
    {
        if ($building->status !== 'published' || (int) $building->graph_version < 2) {
            throw new RuntimeException('Command hanya mengganti graph published tanpa mengubah status publikasi.');
        }
    }

    private function validateAssets(Collection $floors, string $profile): void
    {
        $disk = Storage::disk('local');
        foreach ($floors as $index => $floor) {
            $number = $index + 1;
            $sourcePath = base_path(sprintf('../design/floor-plans/simulation/v2/floor-%d.svg', $number));
            $source = @file_get_contents($sourcePath);
            if (! is_string($source)) {
                throw new RuntimeException("SVG sumber V2 lantai {$number} tidak tersedia.");
            }
            $this->assertValidSvg($source, $number);

            if ($profile === 'v1') {
                $legacyPath = self::FLOOR_V1_PATHS[$number];
                if (! $disk->exists($legacyPath) || $disk->mimeType($legacyPath) !== 'image/svg+xml') {
                    throw new RuntimeException("Aset V1 lantai {$number} yang masih dipakai API tidak tersedia/valid.");
                }

                continue;
            }

            $targetPath = self::FLOOR_V2_PATHS[$number];
            if (! $disk->exists($targetPath)) {
                throw new RuntimeException("Path V2 lantai {$number} belum memiliki aset privat.");
            }
            $stored = $disk->get($targetPath);
            if ($disk->mimeType($targetPath) !== 'image/svg+xml'
                || ! hash_equals(hash('sha256', $source), hash('sha256', $stored))) {
                throw new RuntimeException("Aset privat V2 lantai {$number} tidak identik dengan sumber yang direview.");
            }
            $this->assertValidSvg($stored, $number);
        }
    }

    private function assertValidSvg(string $contents, int $floorNumber): void
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $root = $document->documentElement;
        if (! $loaded
            || $root?->namespaceURI !== 'http://www.w3.org/2000/svg'
            || $root->getAttribute('viewBox') !== '0 0 1200 800'
            || $root->getAttribute('data-simulation') !== 'true'
            || $root->getAttribute('data-floor-number') !== (string) $floorNumber
            || $root->getAttribute('data-width-m') !== '70'
            || $root->getAttribute('data-height-m') !== '46.667'
            || stripos($contents, '<script') !== false) {
            throw new RuntimeException("SVG lantai {$floorNumber} gagal validasi keamanan/metadata.");
        }
    }

    /** @return array<int, array{source: string, target: string, type: string, distance: float}> */
    private function v1EdgeDefinitions(): array
    {
        $edges = [];
        foreach ([1, 7] as $start) {
            for ($number = $start; $number < $start + 5; $number++) {
                $edges[] = ['source' => sprintf('SIM-N-%02d', $number), 'target' => sprintf('SIM-N-%02d', $number + 1), 'type' => 'corridor', 'distance' => 10.0];
            }
        }
        $edges[] = ['source' => 'SIM-N-01', 'target' => 'SIM-N-07', 'type' => 'stairs', 'distance' => 8.0];

        return $edges;
    }

    /** @return array<string, array{floor: int, type: string, name: string, x: float, y: float}> */
    private function v2NodeDefinitions(): array
    {
        $nodes = [];
        foreach ([1, 2] as $floor) {
            foreach (['W' => 0.36, 'M' => 0.50, 'E' => 0.64] as $suffix => $x) {
                $nodes[sprintf('SIM-C-L%d-%s', $floor, $suffix)] = [
                    'floor' => $floor, 'type' => 'corridor', 'name' => $suffix === 'M' ? 'Simpang Tengah Simulasi' : 'Simpang Koridor Simulasi', 'x' => $x, 'y' => 0.5,
                ];
            }
            foreach (['A' => 0.36, 'B' => 0.64] as $suffix => $x) {
                $nodes[sprintf('SIM-S-L%d-%s', $floor, $suffix)] = [
                    'floor' => $floor, 'type' => 'stairs', 'name' => "Landing Tangga {$suffix} Simulasi Lantai {$floor}", 'x' => $x, 'y' => 0.42,
                ];
            }
        }
        foreach ([
            'FRONT' => ['x' => 0.50, 'y' => 0.14, 'name' => 'Pintu Depan Simulasi'],
            'BACK' => ['x' => 0.50, 'y' => 0.86, 'name' => 'Pintu Belakang Simulasi'],
            'WEST' => ['x' => 0.08, 'y' => 0.50, 'name' => 'Pintu Samping Barat Simulasi'],
            'EAST' => ['x' => 0.92, 'y' => 0.50, 'name' => 'Pintu Samping Timur Simulasi'],
        ] as $suffix => $values) {
            $nodes['SIM-E-L1-'.$suffix] = [
                'floor' => 1, 'type' => 'entrance', 'name' => $values['name'], 'x' => $values['x'], 'y' => $values['y'],
            ];
        }

        return $nodes;
    }

    /** @return array<int, array{source: string, target: string, type: string, distance: float}> */
    private function v2EdgeDefinitions(): array
    {
        $edges = [];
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
                $edges[] = [
                    'source' => $spine[$index][0], 'target' => $spine[$index + 1][0], 'type' => 'corridor',
                    'distance' => abs($spine[$index + 1][1] - $spine[$index][1]) * 70,
                ];
            }
            foreach (['A' => 'W', 'B' => 'E'] as $stair => $junction) {
                $edges[] = ['source' => "SIM-C-L{$floor}-{$junction}", 'target' => "SIM-S-L{$floor}-{$stair}", 'type' => 'corridor', 'distance' => 0.08 * 46.667];
            }
        }
        foreach (['A', 'B'] as $stair) {
            $edges[] = ['source' => "SIM-S-L1-{$stair}", 'target' => "SIM-S-L2-{$stair}", 'type' => 'stairs', 'distance' => 8.0];
        }
        foreach ([
            ['SIM-E-L1-FRONT', 'SIM-C-L1-M', 0.36 * 46.667],
            ['SIM-E-L1-BACK', 'SIM-C-L1-M', 0.36 * 46.667],
            ['SIM-E-L1-WEST', 'SIM-N-01', (1 / 7 - 0.08) * 70],
            ['SIM-E-L1-EAST', 'SIM-N-06', (0.92 - 6 / 7) * 70],
        ] as [$source, $target, $distance]) {
            $edges[] = ['source' => $source, 'target' => $target, 'type' => 'entrance', 'distance' => $distance];
        }

        return $edges;
    }

    /** @return list<array{source: string, target: string, type: string, distance: float}> */
    private function v1EdgesToDeactivate(): array
    {
        $reused = [
            $this->edgeIdentity('SIM-N-01', 'SIM-N-02', 'corridor'),
            $this->edgeIdentity('SIM-N-05', 'SIM-N-06', 'corridor'),
            $this->edgeIdentity('SIM-N-07', 'SIM-N-08', 'corridor'),
            $this->edgeIdentity('SIM-N-11', 'SIM-N-12', 'corridor'),
        ];

        return array_values(array_filter($this->v1EdgeDefinitions(), fn (array $edge): bool => ! in_array($this->edgeIdentity($edge['source'], $edge['target'], $edge['type']), $reused, true)));
    }

    private function v1NodeCodes(): array
    {
        return array_map(fn (int $number): string => sprintf('SIM-N-%02d', $number), range(1, 12));
    }

    private function edgeIdentity(string $source, string $target, string $type): string
    {
        return $source.'|'.$target.'|'.$type;
    }

    private function edgeMap(Collection $edges, array $nodeIds): array
    {
        $result = [];
        foreach ($edges as $edge) {
            $source = $nodeIds[(int) $edge->source_node_id] ?? null;
            $target = $nodeIds[(int) $edge->target_node_id] ?? null;
            if ($source === null || $target === null) {
                throw new RuntimeException('Edge target melintasi batas gedung atau memakai node yang tidak dikenal.');
            }
            $identity = $this->edgeIdentity($source, $target, $edge->connection_type);
            if (isset($result[$identity])) {
                throw new RuntimeException('Identitas edge duplikat ditemukan.');
            }
            $result[$identity] = $edge;
        }

        return $result;
    }

    private function edgeMatches(object $row, array $expected): bool
    {
        $sameFloor = (int) $row->source_floor_id === (int) $row->target_floor_id;

        return abs((float) $row->distance_meters - $expected['distance']) < 0.001
            && (bool) $row->is_bidirectional
            && $row->distance_source === 'manual'
            && ($expected['type'] === 'stairs' ? ! $sameFloor : $sameFloor);
    }

    private function roomDependencyCounts(Connection $connection, array $roomIds): array
    {
        $relations = [
            'room_policies' => 'room_id', 'class_schedules' => 'room_id', 'reservations' => 'room_id',
            'schedule_exceptions (replacement)' => 'replacement_room_id', 'facilities' => 'room_id',
            'facility_reports' => 'room_id', 'room_closures' => 'room_id',
        ];
        $counts = [];
        foreach ($relations as $table => $column) {
            [$tableName] = explode(' ', $table, 2);
            $counts[$table] = $connection->table($tableName)->whereIn($column, $roomIds)->count();
        }

        return $counts;
    }

    private function renderPreview(array $plan): void
    {
        $this->line('Target: '.self::BUILDING_CODE.' — '.$plan['building']->name.' (SIMULASI).');
        $this->line('Profil: '.strtoupper($plan['profile']).'; status '.$plan['building']->status.'; graph_version '.(int) $plan['building']->graph_version.'.');
        $this->line('Database terverifikasi: '.(app()->environment('testing') ? 'SQLite in-memory (test)' : '127.0.0.1:3306/unipath_db').'.');
        $this->table(['Floor ID', 'Lantai', 'Aset saat ini', 'Aset V2 tujuan'], $plan['floors']->map(fn (object $floor): array => [
            $floor->id, $floor->floor_number, $floor->floorplan_path, self::FLOOR_V2_PATHS[(int) $floor->floor_number],
        ])->all());

        $mapping = [];
        foreach (self::ROOMS as $number => $room) {
            $current = $plan['rooms'][$number];
            $nodeCode = sprintf('SIM-N-%02d', $number);
            $mapping[] = [
                $current->code.' — '.$current->name,
                $room['code'].' — '.$room['name'],
                $current->id,
                $plan['nodes'][$nodeCode]->id.' / '.$nodeCode,
            ];
        }
        $this->table(['Ruang V1', 'Ruang V2 (simulasi)', 'Room ID dipertahankan', 'Node ID / kode dipertahankan'], $mapping);

        $this->table(['Objek', 'Sekarang', 'Sesudah transisi'], [
            ['Node aktif', $plan['profile'] === 'v1' ? 12 : 26, 26],
            ['Edge aktif', $plan['active_edges_now'], 26],
            ['Node insert', 0, $plan['profile'] === 'v1' ? 14 : 0],
            ['Edge insert', 0, $plan['profile'] === 'v1' ? 22 : 0],
            ['Edge deactivate', 0, $plan['profile'] === 'v1' ? count($this->v1EdgesToDeactivate()) : 0],
            ['Edge existing dipakai ulang/update', 0, $plan['profile'] === 'v1' ? $plan['reused_edges'] : 0],
            ['Ruang update code/name/type', 0, $plan['profile'] === 'v1' ? 12 : 0],
            ['Node tujuan update name', 0, $plan['profile'] === 'v1' ? 12 : 0],
            ['Floorplan path update', 0, $plan['profile'] === 'v1' ? 2 : 0],
            ['QR checkpoint update', 0, 0],
            ['graph_version', (int) $plan['building']->graph_version, 3],
        ]);
        $this->line('Aset V2: dua SVG akan disalin secara eksklusif ke private storage; aset V1 tidak ditimpa/dihapus.');
        $this->table(['Relasi ruang yang tetap memakai room_id lama', 'Record'], collect($plan['dependents'])->map(fn (int $count, string $table): array => [$table, $count])->values()->all());
    }

    private function preparePrivateAssets(array $plan, array &$createdFiles): void
    {
        $disk = Storage::disk('local');
        $root = rtrim($disk->path(''), DIRECTORY_SEPARATOR);
        $public = rtrim(public_path(), DIRECTORY_SEPARATOR);
        if (str_starts_with(strtolower($root.DIRECTORY_SEPARATOR), strtolower($public.DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('Private disk ternyata berada di dalam public path.');
        }

        foreach ($plan['floors'] as $index => $floor) {
            $number = $index + 1;
            $relative = self::FLOOR_V2_PATHS[$number];
            $sourcePath = base_path(sprintf('../design/floor-plans/simulation/v2/floor-%d.svg', $number));
            $contents = @file_get_contents($sourcePath);
            if (! is_string($contents)) {
                throw new RuntimeException("SVG sumber V2 lantai {$number} tidak dapat dibaca.");
            }
            $this->assertValidSvg($contents, $number);

            if ($disk->exists($relative)) {
                $existing = $disk->get($relative);
                if ($disk->mimeType($relative) !== 'image/svg+xml'
                    || ! hash_equals(hash('sha256', $contents), hash('sha256', $existing))) {
                    throw new RuntimeException("Aset private tujuan lantai {$number} sudah ada tetapi berbeda; tidak ditimpa.");
                }

                continue;
            }

            $target = $disk->path($relative);
            if (! str_starts_with(strtolower($target), strtolower($root.DIRECTORY_SEPARATOR))) {
                throw new RuntimeException('Target aset V2 berada di luar private storage root.');
            }
            $directory = dirname($target);
            if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
                throw new RuntimeException('Direktori staging private SVG V2 gagal dibuat.');
            }
            $handle = @fopen($target, 'x+b');
            if ($handle === false) {
                throw new RuntimeException('Aset V2 muncul bersamaan atau tidak dapat dibuat eksklusif.');
            }
            $createdFiles[$relative] = hash('sha256', $contents);
            try {
                $offset = 0;
                while ($offset < strlen($contents)) {
                    $written = fwrite($handle, substr($contents, $offset));
                    if ($written === false || $written === 0) {
                        throw new RuntimeException('Penulisan private SVG V2 tidak lengkap.');
                    }
                    $offset += $written;
                }
                if (! fflush($handle)) {
                    throw new RuntimeException('Private SVG V2 gagal di-flush.');
                }
            } finally {
                fclose($handle);
            }
            if ($disk->mimeType($relative) !== 'image/svg+xml'
                || ! hash_equals(hash('sha256', $contents), hash('sha256', $disk->get($relative)))) {
                throw new RuntimeException('Validasi hasil salin private SVG V2 gagal.');
            }
        }
    }

    private function applyTransition(Connection $connection, array $initialPlan): void
    {
        $createdAt = now();
        $connection->transaction(function () use ($connection, $initialPlan, $createdAt): void {
            $building = $connection->table('buildings')->where('id', $initialPlan['building']->id)->lockForUpdate()->first();
            if (! $building || $building->code !== self::BUILDING_CODE) {
                throw new RuntimeException('Gedung target berubah setelah preview.');
            }
            $connection->table('floors')->where('building_id', $building->id)->orderBy('id')->lockForUpdate()->get();
            $floorIds = $connection->table('floors')->where('building_id', $building->id)->pluck('id');
            $connection->table('rooms')->whereIn('floor_id', $floorIds)->orderBy('id')->lockForUpdate()->get();
            $nodeIds = $connection->table('navigation_nodes')->whereIn('floor_id', $floorIds)->orderBy('id')->lockForUpdate()->pluck('id');
            $connection->table('navigation_edges')->where(function ($query) use ($nodeIds): void {
                $query->whereIn('source_node_id', $nodeIds)->orWhereIn('target_node_id', $nodeIds);
            })->orderBy('id')->lockForUpdate()->get();
            $connection->table('qr_checkpoints')->whereIn('node_id', $nodeIds)->orderBy('id')
                ->select(['id', 'node_id'])->lockForUpdate()->get();

            $fresh = $this->buildPlan($connection);
            if ($fresh['profile'] !== 'v1'
                || (int) $fresh['building']->id !== (int) $initialPlan['building']->id
                || (int) $fresh['building']->graph_version !== 2) {
                throw new RuntimeException('Baseline berubah setelah preview; transisi dibatalkan.');
            }

            $nodeIdsByCode = [];
            foreach ($fresh['nodes'] as $code => $node) {
                $nodeIdsByCode[$code] = (int) $node->id;
            }
            foreach (self::ROOMS as $number => $room) {
                $roomRow = $fresh['rooms'][$number];
                $connection->table('rooms')->where('id', $roomRow->id)->update([
                    'code' => $room['code'], 'name' => $room['name'], 'room_type' => $room['type'], 'updated_at' => $createdAt,
                ]);
                $connection->table('navigation_nodes')->where('id', $nodeIdsByCode[sprintf('SIM-N-%02d', $number)])->update([
                    'name' => $room['name'], 'updated_at' => $createdAt,
                ]);
            }

            foreach ($this->v2NodeDefinitions() as $code => $node) {
                $nodeIdsByCode[$code] = (int) $connection->table('navigation_nodes')->insertGetId([
                    'floor_id' => $fresh['floor_ids'][$node['floor']], 'room_id' => null,
                    'code' => $code, 'name' => $node['name'], 'node_type' => $node['type'],
                    'x_normalized' => $node['x'], 'y_normalized' => $node['y'], 'is_active' => true,
                    'created_at' => $createdAt, 'updated_at' => $createdAt,
                ]);
            }

            $desiredIdentities = [];
            foreach ($this->v2EdgeDefinitions() as $edge) {
                $sourceId = $nodeIdsByCode[$edge['source']];
                $targetId = $nodeIdsByCode[$edge['target']];
                $desiredIdentities[] = [$sourceId, $targetId, $edge['type']];
            }
            $activeEdges = $connection->table('navigation_edges')
                ->where(function ($query) use ($nodeIds): void {
                    $query->whereIn('source_node_id', $nodeIds)->orWhereIn('target_node_id', $nodeIds);
                })->where('is_active', true)->get();
            foreach ($activeEdges as $edge) {
                $keep = collect($desiredIdentities)->contains(fn (array $identity): bool => (int) $identity[0] === (int) $edge->source_node_id
                    && (int) $identity[1] === (int) $edge->target_node_id
                    && $identity[2] === $edge->connection_type);
                if (! $keep) {
                    $connection->table('navigation_edges')->where('id', $edge->id)->update(['is_active' => false, 'updated_at' => $createdAt]);
                }
            }

            foreach ($this->v2EdgeDefinitions() as $edge) {
                $sourceId = $nodeIdsByCode[$edge['source']];
                $targetId = $nodeIdsByCode[$edge['target']];
                $existing = $connection->table('navigation_edges')->where([
                    'source_node_id' => $sourceId, 'target_node_id' => $targetId, 'connection_type' => $edge['type'],
                ])->first();
                $values = [
                    'distance_meters' => $edge['distance'], 'is_bidirectional' => true,
                    'distance_source' => 'manual', 'is_active' => true, 'updated_at' => $createdAt,
                ];
                if ($existing) {
                    $connection->table('navigation_edges')->where('id', $existing->id)->update($values);
                } else {
                    $connection->table('navigation_edges')->insert($values + [
                        'source_node_id' => $sourceId, 'target_node_id' => $targetId,
                        'connection_type' => $edge['type'], 'created_at' => $createdAt,
                    ]);
                }
            }

            foreach ($fresh['floors'] as $floor) {
                $number = (int) $floor->floor_number;
                $connection->table('floors')->where('id', $floor->id)->update([
                    'floorplan_path' => self::FLOOR_V2_PATHS[$number],
                    'width_m' => '70.000', 'height_m' => '46.667', 'updated_at' => $createdAt,
                ]);
            }

            $affected = $connection->table('buildings')->where('id', $building->id)
                ->where('status', 'published')->where('graph_version', 2)
                ->update(['graph_version' => 3, 'updated_at' => $createdAt]);
            if ($affected !== 1) {
                throw new RuntimeException('graph_version tidak dapat dinaikkan tepat satu kali dari 2 ke 3.');
            }

            $verified = $this->buildPlan($connection);
            if ($verified['profile'] !== 'v2' || (int) $verified['building']->graph_version !== 3) {
                throw new RuntimeException('Validasi V2 akhir gagal di dalam transaksi.');
            }
        }, 3);
    }

    private function removeCreatedPrivateAssets(array $createdFiles): bool
    {
        $disk = Storage::disk('local');
        $failed = false;
        foreach (array_reverse($createdFiles, true) as $path => $expectedHash) {
            if (! $disk->exists($path)) {
                continue;
            }
            $contents = @file_get_contents($disk->path($path));
            if (! is_string($contents) || ! hash_equals($expectedHash, hash('sha256', $contents))) {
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
