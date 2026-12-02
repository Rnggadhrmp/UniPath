<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBuildingRequest;
use App\Http\Requests\Admin\VerifyBuildingCoordinatesRequest;
use App\Models\Building;
use App\Models\QrCheckpoint;
use App\Services\FloorPlanStorage;
use App\Services\NavigationReadiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class BuildingController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $validator = validator($request->query(), [
            'q' => ['nullable', 'string', 'max:160'],
            'status' => ['nullable', Rule::in(['draft', 'published'])],
            'coordinates' => ['nullable', Rule::in(['missing', 'pending', 'verified'])],
        ], [
            'q.max' => 'Kata pencarian maksimal 160 karakter.',
            'status.in' => 'Pilih status gedung yang tersedia.',
            'coordinates.in' => 'Pilih status koordinat yang tersedia.',
        ]);

        if ($validator->fails()) {
            return to_route('admin.buildings.index')->withErrors($validator);
        }

        $filters = $validator->validated();
        $buildingColumns = ['id', 'code', 'name', 'status', 'graph_version', 'latitude', 'longitude', 'coordinates_verified_at'];
        $floorCounts = ['floors as active_floors_count' => fn (Builder $query) => $query->where('is_active', true)];

        try {
            $query = Building::query()
                ->whereRaw('UPPER(code) NOT LIKE ?', [Building::LEGACY_NAVIGATION_PREFIX.'%']);

            if (($search = trim($filters['q'] ?? '')) !== '') {
                $query->where(fn (Builder $buildings) => $buildings
                    ->whereLike('name', '%'.$search.'%')
                    ->orWhereLike('code', '%'.$search.'%'));
            }

            if (isset($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            if (isset($filters['coordinates'])) {
                match ($filters['coordinates']) {
                    'missing' => $query->where(fn (Builder $coordinates) => $coordinates->whereNull('latitude')->orWhereNull('longitude')),
                    'pending' => $query->whereNotNull('latitude')->whereNotNull('longitude')->whereNull('coordinates_verified_at'),
                    'verified' => $query->whereNotNull('latitude')->whereNotNull('longitude')->whereNotNull('coordinates_verified_at'),
                };
            }

            $buildings = $query->select($buildingColumns)->withCount($floorCounts)
                ->orderBy('name')->orderBy('id')->paginate(15)->appends($filters);

            $archivedBuildings = Building::query()
                ->whereRaw('UPPER(code) LIKE ?', [Building::LEGACY_NAVIGATION_PREFIX.'%'])
                ->select($buildingColumns)->withCount($floorCounts)
                ->orderBy('code')->get();

            return response()->view('admin.buildings.index', compact('buildings', 'archivedBuildings', 'filters'));
        } catch (QueryException) {
            return response()->view('admin.data-unavailable', ['section' => 'gedung'], 503);
        }
    }

    public function create(): View
    {
        return view('admin.buildings.form', ['building' => new Building]);
    }

    public function store(SaveBuildingRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['code', 'name', 'description', 'latitude', 'longitude']);
        $building = DB::transaction(function () use ($data): Building {
            $building = new Building;
            $building->fill($data);
            $building->forceFill([
                'status' => 'draft',
                'published_at' => null,
                'coordinates_verified_at' => null,
                'graph_version' => 1,
            ]);
            $building->save();

            return $building;
        });

        return to_route('admin.buildings.show', $building)->with('status', 'Gedung disimpan sebagai draf. Koordinat yang diisi tetap menunggu verifikasi terpisah.');
    }

    public function show(Building $building, FloorPlanStorage $plans, NavigationReadiness $navigation): Response
    {
        try {
            return response()->view('admin.buildings.show', $this->navigationData($building, $plans, $navigation));
        } catch (QueryException) {
            return response()->view('admin.data-unavailable', ['section' => 'detail gedung'], 503);
        }
    }

    public function survey(Building $building, FloorPlanStorage $plans, NavigationReadiness $navigation): Response
    {
        abort_if($this->isArchived($building), 404);

        try {
            return response()->view('admin.buildings.survey', $this->navigationData($building, $plans, $navigation))
                ->header('Cache-Control', 'private, no-store');
        } catch (QueryException) {
            return response()->view('admin.data-unavailable', ['section' => 'lembar survei gedung'], 503);
        }
    }

    private function navigationData(Building $building, FloorPlanStorage $plans, NavigationReadiness $navigation): array
    {
        $building->load(['floors' => function ($query): void {
            $query->select(['id', 'building_id', 'floor_number', 'label', 'floorplan_path', 'width_m', 'height_m', 'is_active'])
                ->withCount([
                    'rooms as rooms_count',
                    'rooms as active_rooms_count' => fn ($rooms) => $rooms->where('is_active', true),
                    'navigationNodes as nodes_count',
                    'navigationNodes as active_nodes_count' => fn ($nodes) => $nodes->where('is_active', true),
                ])
                ->addSelect([
                    'local_edges_count' => DB::table('navigation_edges as e')->selectRaw('count(*)')
                        ->join('navigation_nodes as a', 'a.id', '=', 'e.source_node_id')
                        ->join('navigation_nodes as b', 'b.id', '=', 'e.target_node_id')
                        ->whereColumn('a.floor_id', 'floors.id')->whereColumn('b.floor_id', 'a.floor_id')
                        ->whereNull('a.deleted_at')->whereNull('b.deleted_at'),
                    'checkpoints_count' => DB::table('qr_checkpoints as qr')->selectRaw('count(*)')
                        ->join('navigation_nodes as n', 'n.id', '=', 'qr.node_id')
                        ->whereColumn('n.floor_id', 'floors.id')->whereNull('n.deleted_at'),
                ])
                ->orderBy('floor_number');
        }]);

        $floorRecords = $building->floors;
        $floors = $floorRecords->map(function ($floor) use ($plans): array {
            $plan = $plans->rasterMetadata($floor->floorplan_path);
            $dimensionsMissing = $floor->width_m === null || $floor->height_m === null;
            $dimensionsInvalid = ! $dimensionsMissing && ((float) $floor->width_m <= 0 || (float) $floor->height_m <= 0);

            return [
                'id' => $floor->id,
                'floor_number' => $floor->floor_number,
                'label' => $floor->label,
                'is_active' => $floor->is_active,
                'width_m' => $floor->width_m,
                'height_m' => $floor->height_m,
                'rooms_count' => $floor->rooms_count,
                'active_rooms_count' => $floor->active_rooms_count,
                'nodes_count' => $floor->nodes_count,
                'active_nodes_count' => $floor->active_nodes_count,
                'local_edges_count' => (int) $floor->local_edges_count,
                'checkpoints_count' => (int) $floor->checkpoints_count,
                'floorplan_available' => $plan !== null || $plans->isSupportedByPublicGraph($floor->floorplan_path),
                'floorplan_private' => $plans->isAdminPrivatePath($floor->floorplan_path),
                'floorplan_admin_preview' => $plan !== null,
                'floorplan_invalid' => filled($floor->floorplan_path) && $plan === null && ! $plans->isSupportedByPublicGraph($floor->floorplan_path),
                'dimensions_missing' => $dimensionsMissing,
                'dimensions_invalid' => $dimensionsInvalid,
            ];
        });

        $isArchived = $this->isArchived($building);
        $readiness = $this->buildingReadiness($building, $floorRecords, $plans, $navigation);

        return compact('building', 'floors', 'isArchived', 'readiness');
    }

    private function buildingReadiness(Building $building, Collection $floors, FloorPlanStorage $plans, NavigationReadiness $navigation): array
    {
        $graph = $navigation->inspect($building);
        $activeFloors = $graph['floors'];
        $nodes = $graph['nodes'];
        $edges = $graph['edges'];
        $nodeById = $nodes->keyBy('id');
        $activeRooms = (int) $floors->where('is_active', true)->sum('active_rooms_count');
        $linkedRooms = $nodes->filter(fn ($node) => $node->room?->is_active && $node->room->floor_id === $node->floor_id)
            ->pluck('room_id')->unique()->count();
        $interFloor = $edges->filter(function ($edge) use ($nodeById): bool {
            $source = $nodeById->get($edge->source_node_id);
            $target = $nodeById->get($edge->target_node_id);

            return $source && $target && $source->floor_id !== $target->floor_id
                && (float) $edge->distance_meters > 0 && in_array($edge->connection_type, ['stairs', 'lift'], true);
        })->count();
        $blockers = $navigation->messages($graph['publication_issues']);
        $coordinateBlocker = $navigation->coordinateBlocker($building);
        if ($coordinateBlocker !== null) {
            array_unshift($blockers, $coordinateBlocker);
        }

        return [
            'profile_complete' => filled($building->name) && filled($building->code),
            'coordinate_label' => match (true) {
                $building->latitude === null || $building->longitude === null => 'Belum lengkap',
                ! $building->hasValidCoordinates() => 'Perlu diperbaiki',
                ! $building->hasVerifiedCoordinates() => 'Menunggu verifikasi',
                default => 'Terverifikasi',
            },
            'point_published' => $building->isPubliclyNavigable(),
            'publishable' => $blockers === [],
            'floor_count' => $floors->count(),
            'active_floor_count' => $activeFloors->count(),
            'room_count' => (int) $floors->sum('rooms_count'),
            'active_room_count' => $activeRooms,
            'floorplan_ready_count' => $activeFloors->filter(fn ($floor) => $plans->rasterMetadata($floor->floorplan_path) !== null)->count(),
            'public_floorplan_ready_count' => $activeFloors->filter(fn ($floor) => (float) $floor->width_m > 0
                && (float) $floor->height_m > 0 && $plans->isSupportedByPublicGraph($floor->floorplan_path))->count(),
            'active_node_count' => $nodes->count(),
            'active_edge_count' => $edges->count(),
            'linked_room_count' => $linkedRooms,
            'inter_floor_edge_count' => $interFloor,
            'qr_checkpoint_count' => QrCheckpoint::query()->where('is_active', true)->whereIn('node_id', $nodes->modelKeys())->count(),
            'graph_eligible' => $graph['issues'] === [],
            'coverage' => $graph['coverage'],
            'coverage_floors' => $activeFloors->mapWithKeys(fn ($floor) => [$floor->id => $floor->label ?: 'Lantai '.$floor->floor_number]),
            'coverage_rooms' => $nodes->pluck('room')->filter()->keyBy('id'),
            'graph_blockers' => $blockers,
            'graph_warnings' => array_values(array_filter([
                $edges->isEmpty() && $nodes->isNotEmpty() ? 'Belum ada koneksi aktif antartitik. Periksa apakah diperlukan untuk rute di lapangan.' : null,
                $activeFloors->count() > 1 && $interFloor === 0 ? 'Belum ada koneksi tangga atau lift antarlantai yang tercatat.' : null,
                $activeRooms > $linkedRooms ? 'Sebagian ruang aktif belum terhubung ke node tujuan.' : null,
            ])),
        ];
    }

    public function edit(Building $building): View
    {
        abort_if($this->isArchived($building), 404);

        return view('admin.buildings.form', compact('building'));
    }

    public function update(SaveBuildingRequest $request, Building $building): RedirectResponse
    {
        abort_if($this->isArchived($building), 404);
        $data = $request->safe()->only(['name', 'description', 'latitude', 'longitude']);

        $coordinateChanged = DB::transaction(function () use ($building, $data): bool {
            $current = Building::query()->lockForUpdate()->findOrFail($building->getKey());
            abort_if($this->isArchived($current), 404);

            $changed = $this->normalizeCoordinate($current->latitude) !== $this->normalizeCoordinate($data['latitude'] ?? null)
                || $this->normalizeCoordinate($current->longitude) !== $this->normalizeCoordinate($data['longitude'] ?? null);

            $current->fill($data);
            if ($changed) {
                $current->forceFill(['coordinates_verified_at' => null]);
                if ($current->status === 'published') {
                    $current->forceFill(['status' => 'draft', 'published_at' => null]);
                }
            }
            $current->save();

            return $changed;
        });

        $message = $coordinateChanged
            ? 'Perubahan gedung disimpan. Verifikasi koordinat sebelumnya dibatalkan; gedung dikembalikan ke draf bila sebelumnya terbit.'
            : 'Perubahan informasi gedung berhasil disimpan.';

        return to_route('admin.buildings.show', $building)->with('status', $message);
    }

    public function verifyCoordinates(VerifyBuildingCoordinatesRequest $request, Building $building): RedirectResponse
    {
        abort_if($this->isArchived($building), 404);

        $result = DB::transaction(function () use ($building): array {
            $current = Building::query()->lockForUpdate()->findOrFail($building->getKey());
            abort_if($this->isArchived($current), 404);

            if (! $current->hasValidCoordinates()) {
                return ['verified' => false, 'demoted' => false];
            }

            $demoted = $current->status === 'published';
            $current->forceFill(['coordinates_verified_at' => now()]);
            if ($demoted) {
                $current->forceFill(['status' => 'draft', 'published_at' => null]);
            }
            $current->save();

            return ['verified' => true, 'demoted' => $demoted];
        });

        if (! $result['verified']) {
            return back()->withErrors(['coordinates' => 'Isi latitude dan longitude yang valid sebelum verifikasi.']);
        }

        $message = $result['demoted']
            ? 'Koordinat dicatat telah diperiksa. Status gedung dikembalikan ke draf; terbitkan kembali secara terpisah bila diperlukan.'
            : 'Koordinat dicatat telah diperiksa oleh admin. Ini tidak memverifikasi kesiapan navigasi dalam ruang.';

        return to_route('admin.buildings.show', $building)->with('status', $message);
    }

    public function publish(Request $request, Building $building, NavigationReadiness $navigation): RedirectResponse
    {
        $request->validate(
            ['confirmation' => ['required', 'accepted']],
            ['confirmation.required' => 'Konfirmasikan publikasi navigasi gedung.',
                'confirmation.accepted' => 'Konfirmasikan publikasi navigasi gedung.'],
        );
        abort_if($this->isArchived($building), 404);

        $blockers = DB::transaction(function () use ($building, $navigation): array {
            $current = Building::query()->lockForUpdate()->findOrFail($building->getKey());
            abort_if($this->isArchived($current), 404);

            if ($coordinateBlocker = $navigation->coordinateBlocker($current)) {
                return [$coordinateBlocker];
            }
            $graphIssues = $navigation->inspect($current)['publication_issues'];
            if ($graphIssues !== []) {
                return $navigation->messages($graphIssues);
            }
            if (! $current->isPubliclyNavigable()) {
                $current->forceFill(['status' => 'published', 'published_at' => now()])->save();
            }

            return [];
        });

        if ($blockers !== []) {
            return back()->withErrors(['publication' => $blockers]);
        }

        return to_route('admin.buildings.show', $building)->with('status', 'Gedung dan navigasi pada lantai aktif diterbitkan.');
    }

    public function unpublish(Request $request, Building $building): RedirectResponse
    {
        $request->validate(
            ['confirmation' => ['required', 'accepted']],
            ['confirmation.accepted' => 'Konfirmasikan pengembalian gedung ke draf.'],
        );
        abort_if($this->isArchived($building), 404);

        DB::transaction(function () use ($building): void {
            $current = Building::query()->lockForUpdate()->findOrFail($building->getKey());
            abort_if($this->isArchived($current), 404);
            $current->forceFill(['status' => 'draft', 'published_at' => null])->save();
        });

        return to_route('admin.buildings.show', $building)->with('status', 'Gedung dikembalikan ke draf dan tidak lagi ditawarkan melalui daftar gedung publik.');
    }

    public function showFloor(Building $building, string $floor, FloorPlanStorage $plans, NavigationReadiness $navigation): Response
    {
        try {
            $level = $building->floors()
                ->select(['floors.id', 'building_id', 'floor_number', 'label', 'width_m', 'height_m', 'is_active', 'floorplan_path'])
                ->selectRaw("CASE WHEN TRIM(COALESCE(floorplan_path, '')) <> '' THEN 1 ELSE 0 END AS floorplan_available")
                ->withCount([
                    'rooms',
                    'rooms as active_rooms_count' => fn ($rooms) => $rooms->where('is_active', true),
                    'navigationNodes as active_nodes_count' => fn ($nodes) => $nodes->where('is_active', true),
                ])
                ->findOrFail($floor);

            $nodes = $level->navigationNodes()
                ->select(['id', 'floor_id', 'room_id', 'code', 'name', 'node_type', 'is_active'])
                ->with(['room' => fn ($rooms) => $rooms->select(['id', 'floor_id', 'code', 'name'])->where('floor_id', $level->id)])
                ->orderBy('code')
                ->paginate(15);

            $checkpointCount = QrCheckpoint::query()
                ->whereHas('node', fn ($nodes) => $nodes->where('floor_id', $level->id))
                ->count();

            return response()->view('admin.buildings.floor-show', [
                'building' => $building,
                'floor' => $level,
                'nodes' => $nodes,
                'checkpointCount' => $checkpointCount,
                'planImage' => $plans->rasterMetadata($level->floorplan_path),
                'planBlocker' => $plans->uploadBlocker($building, $level),
                'activationBlockers' => ! $level->is_active && ! $building->isLegacyNavigationArchive()
                    && $building->status === 'draft' && $building->published_at === null
                    ? $navigation->messages($navigation->inspect($building, $level)['issues']) : [],
                'deactivationBlocker' => $level->is_active && ! $building->isLegacyNavigationArchive()
                    && $building->status === 'draft' && $building->published_at === null
                    ? $navigation->deactivationBlocker($level) : null,
            ]);
        } catch (QueryException) {
            return response()->view('admin.data-unavailable', ['section' => 'detail lantai'], 503);
        }
    }

    private function isArchived(Building $building): bool
    {
        return $building->isLegacyNavigationArchive();
    }

    private function normalizeCoordinate(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : number_format((float) $value, 7, '.', '');
    }
}
