<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\NavigationGraphUnavailable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\BuildingIndexRequest;
use App\Http\Requests\Api\LocationSearchRequest;
use App\Models\Building;
use App\Models\Floor;
use App\Models\NavigationEdge;
use App\Models\NavigationNode;
use App\Models\QrCheckpoint;
use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class NavigationController extends Controller
{
    public function buildings(BuildingIndexRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $query = $this->publishedBuildings();

        if (isset($filters['q'])) {
            $term = $filters['q'];
            $query->where(fn (Builder $builder) => $builder
                ->where('code', 'like', "%{$term}%")
                ->orWhere('name', 'like', "%{$term}%"));
        }

        $buildings = $query->orderBy('name')->paginate(
            perPage: (int) ($filters['per_page'] ?? 20),
            page: (int) ($filters['page'] ?? 1),
        );

        return response()->json([
            'success' => true,
            'message' => 'Gedung tersedia.',
            'data' => $buildings->getCollection()->map(fn (Building $building): array => $this->buildingSummary($building))->values(),
            'meta' => [
                'current_page' => $buildings->currentPage(),
                'per_page' => $buildings->perPage(),
                'total' => $buildings->total(),
                'last_page' => $buildings->lastPage(),
            ],
            'links' => [
                'next' => $buildings->nextPageUrl(),
                'prev' => $buildings->previousPageUrl(),
            ],
        ]);
    }

    public function building(string $buildingId): JsonResponse
    {
        $data = DB::transaction(function () use ($buildingId): ?array {
            $building = $this->publishedBuildings()
                ->with(['floors' => fn ($query) => $query->where('is_active', true)->orderBy('floor_number')])
                ->find($buildingId);

            if (! $building) {
                return null;
            }

            return [
                ...$this->buildingSummary($building),
                'description' => $building->description,
                'status' => $building->status,
                'floors' => $building->floors->map(fn (Floor $floor): array => $this->floorDto($building, $floor))->values(),
            ];
        });

        if ($data === null) {
            return $this->notFound('BUILDING_NOT_FOUND', 'Gedung tidak ditemukan.');
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail gedung.',
            'data' => $data,
        ]);
    }

    public function graph(string $buildingId): JsonResponse
    {
        try {
            $graph = DB::transaction(function () use ($buildingId): ?array {
                $building = $this->publishedBuildings()->find($buildingId);

                return $building ? $this->publishedGraph($building) : null;
            });
        } catch (Throwable $exception) {
            Log::warning('Published navigation graph failed integrity checks.', [
                'building_id' => (string) $buildingId,
                'reason' => $exception instanceof NavigationGraphUnavailable ? $exception->getMessage() : 'graph_read_failed',
            ]);

            return response()->json([
                'success' => false,
                'code' => 'GRAPH_UNAVAILABLE',
                'message' => 'Graf navigasi belum dapat digunakan.',
                'errors' => (object) [],
            ], 503);
        }

        if ($graph === null) {
            return $this->notFound('GRAPH_NOT_PUBLISHED', 'Graf gedung tidak tersedia untuk publik.');
        }

        return response()->json([
            'success' => true,
            'message' => 'Graf navigasi tersedia.',
            'data' => $graph,
        ]);
    }

    public function floorplan(string $buildingId, string $floorId): Response|JsonResponse
    {
        $floor = Floor::query()
            ->join('buildings as current_building', 'current_building.id', '=', 'floors.building_id')
            ->where('floors.id', $floorId)
            ->where('is_active', true)
            ->where('floors.building_id', $buildingId)
            ->where('current_building.status', 'published')
            ->select('floors.*')
            ->first();

        if (! $floor || ! $this->hasSupportedFloorplan($floor->floorplan_path)) {
            return $this->notFound('FLOORPLAN_NOT_FOUND', 'Denah tidak ditemukan.');
        }

        $disk = Storage::disk('local');
        $path = $floor->floorplan_path;
        $mimeType = $disk->mimeType($path) ?: '';

        return response($disk->get($path), 200, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'Cache-Control' => 'no-store',
        ]);
    }

    public function searchLocations(LocationSearchRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $term = trim($filters['q']);
        $limit = (int) ($filters['limit'] ?? 10);
        $pattern = "%{$term}%";

        $buildings = $this->publishedBuildings()
            ->where(fn (Builder $query) => $query->where('name', 'like', $pattern)->orWhere('code', 'like', $pattern))
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (Building $building): array => [
                'type' => 'building',
                'id' => (string) $building->getKey(),
                'name' => $building->name,
                'building_id' => (string) $building->getKey(),
            ]);

        $rooms = Room::query()
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query->where('name', 'like', $pattern)->orWhere('code', 'like', $pattern))
            ->whereHas('floor', fn (Builder $floor) => $floor->where('is_active', true)
                ->whereHas('building', fn (Builder $building) => $building->where('status', 'published')))
            ->whereHas('navigationNodes', fn (Builder $node) => $node
                ->where('is_active', true)
                ->whereColumn('navigation_nodes.floor_id', 'rooms.floor_id'))
            ->with([
                'floor.building',
                'navigationNodes' => fn ($query) => $query->where('is_active', true)->orderBy('id'),
            ])
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (Room $room): array => [
                'type' => 'room',
                'id' => (string) $room->getKey(),
                'code' => $room->code,
                'name' => $room->name,
                'building_id' => (string) $room->floor->building_id,
                'floor_id' => (string) $room->floor_id,
                'destination_node_id' => (string) $room->navigationNodes
                    ->first(fn (NavigationNode $node): bool => (int) $node->floor_id === (int) $room->floor_id)
                    ->getKey(),
            ]);

        $results = $buildings->concat($rooms)
            ->sortBy(fn (array $item): string => mb_strtolower($item['name']))
            ->take($limit)
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Hasil pencarian lokasi.',
            'data' => $results,
        ]);
    }

    public function qr(string $code): JsonResponse
    {
        $hash = hash('sha256', $code);
        try {
            $checkpoint = QrCheckpoint::query()
                ->where('code_hash', $hash)
                ->where('is_active', true)
                ->with(['node.floor.building', 'node.room'])
                ->first();
        } catch (Throwable) {
            Log::warning('Public QR checkpoint lookup failed.');

            return response()->json([
                'success' => false,
                'code' => 'QR_LOOKUP_UNAVAILABLE',
                'message' => 'Checkpoint belum dapat diperiksa.',
                'errors' => (object) [],
            ], 503);
        }

        $node = $checkpoint?->node;
        $floor = $node?->floor;
        $building = $floor?->building;
        $room = $node?->room;

        if (! $checkpoint || ! $node?->is_active || ! $floor?->is_active ||
            ! $building || $building->status !== 'published' ||
            ($node->room_id !== null && (! $room || ! $room->is_active || (int) $room->floor_id !== (int) $floor->getKey()))) {
            return $this->notFound('QR_NOT_FOUND', 'Checkpoint tidak ditemukan.');
        }

        return response()->json([
            'success' => true,
            'message' => 'Checkpoint dikenali.',
            'data' => [
                'checkpoint_id' => (string) $checkpoint->getKey(),
                'node_id' => (string) $node->getKey(),
                'floor_id' => (string) $floor->getKey(),
                'building_id' => (string) $building->getKey(),
                'label' => $checkpoint->label ?? $node->name,
                'graph_version' => (int) $building->graph_version,
                'is_simulation' => $this->isSimulation($building),
            ],
        ]);
    }

    private function publishedGraph(Building $building): array
    {
        $floors = Floor::query()
            ->where('building_id', $building->getKey())
            ->where('is_active', true)
            ->orderBy('floor_number')
            ->get();

        if ($floors->isEmpty()) {
            throw new NavigationGraphUnavailable('no_active_floors');
        }

        foreach ($floors as $floor) {
            if ((float) $floor->width_m <= 0 || (float) $floor->height_m <= 0 ||
                ! $this->hasSupportedFloorplan($floor->floorplan_path)) {
                throw new NavigationGraphUnavailable('floor_metadata_incomplete');
            }
        }

        $nodes = NavigationNode::query()
            ->where('is_active', true)
            ->whereIn('floor_id', $floors->modelKeys())
            ->with(['floor', 'room'])
            ->orderBy('floor_id')
            ->orderBy('id')
            ->get();

        $nodes = $nodes->filter(function (NavigationNode $node) use ($floors): bool {
            $floor = $floors->firstWhere('id', $node->floor_id);
            if (! $floor || (float) $node->x_normalized < 0 || (float) $node->x_normalized > 1 ||
                (float) $node->y_normalized < 0 || (float) $node->y_normalized > 1) {
                throw new NavigationGraphUnavailable('node_reference_or_coordinates_invalid');
            }

            if ($node->room_id !== null && (! $node->room || ! $node->room->is_active || (int) $node->room->floor_id !== (int) $floor->getKey())) {
                throw new NavigationGraphUnavailable('node_room_reference_invalid');
            }

            return true;
        })->values();

        if ($nodes->isEmpty()) {
            throw new NavigationGraphUnavailable('no_active_nodes');
        }

        $nodeIds = $nodes->modelKeys();
        $edges = NavigationEdge::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($nodeIds): void {
                $query->whereIn('source_node_id', $nodeIds)->orWhereIn('target_node_id', $nodeIds);
            })
            ->with(['sourceNode.floor', 'targetNode.floor'])
            ->orderBy('id')
            ->get();

        foreach ($edges as $edge) {
            if (! $edge->sourceNode?->is_active || ! $edge->targetNode?->is_active ||
                ! in_array((int) $edge->source_node_id, array_map('intval', $nodeIds), true) ||
                ! in_array((int) $edge->target_node_id, array_map('intval', $nodeIds), true) ||
                (float) $edge->distance_meters <= 0) {
                throw new NavigationGraphUnavailable('active_edge_reference_invalid');
            }

            $crossFloor = (int) $edge->sourceNode->floor_id !== (int) $edge->targetNode->floor_id;
            if ($crossFloor && ! in_array($edge->connection_type, ['stairs', 'lift'], true)) {
                throw new NavigationGraphUnavailable('cross_floor_connection_invalid');
            }
        }

        return [
            'building_id' => (string) $building->getKey(),
            'graph_version' => (int) $building->graph_version,
            'is_simulation' => $this->isSimulation($building),
            'floors' => $floors->map(fn (Floor $floor): array => $this->floorDto($building, $floor))->values(),
            'nodes' => $nodes->map(fn (NavigationNode $node): array => [
                'id' => (string) $node->getKey(),
                'floor_id' => (string) $node->floor_id,
                'room_id' => $node->room_id === null ? null : (string) $node->room_id,
                'name' => $node->name,
                'type' => $node->node_type,
                'x' => (float) $node->x_normalized,
                'y' => (float) $node->y_normalized,
                'active' => true,
            ])->values(),
            'edges' => $edges->map(fn (NavigationEdge $edge): array => [
                'id' => (string) $edge->getKey(),
                'source' => (string) $edge->source_node_id,
                'target' => (string) $edge->target_node_id,
                'distance_meters' => (float) $edge->distance_meters,
                'connection_type' => $edge->connection_type,
                'bidirectional' => (bool) $edge->is_bidirectional,
                'active' => true,
            ])->values(),
            'destinations' => $nodes->filter(fn (NavigationNode $node): bool => $node->room_id !== null)
                ->map(fn (NavigationNode $node): array => [
                    'room_id' => (string) $node->room_id,
                    'node_id' => (string) $node->getKey(),
                    'code' => $node->room->code,
                    'label' => $node->room->name,
                    'floor_id' => (string) $node->floor_id,
                ])->values(),
        ];
    }

    private function publishedBuildings(): Builder
    {
        return Building::query()->where('status', 'published');
    }

    private function buildingSummary(Building $building): array
    {
        return [
            'id' => (string) $building->getKey(),
            'code' => $building->code,
            'name' => $building->name,
            'latitude' => (float) $building->latitude,
            'longitude' => (float) $building->longitude,
            'graph_version' => (int) $building->graph_version,
            'is_simulation' => $this->isSimulation($building),
        ];
    }

    private function floorDto(Building $building, Floor $floor): array
    {
        return [
            'id' => (string) $floor->getKey(),
            'number' => (int) $floor->floor_number,
            'label' => $floor->label,
            'width_m' => $floor->width_m === null ? null : (float) $floor->width_m,
            'height_m' => $floor->height_m === null ? null : (float) $floor->height_m,
            'floorplan_url' => "/api/v1/buildings/{$building->getKey()}/floors/{$floor->getKey()}/floorplan",
        ];
    }

    private function isSimulation(Building $building): bool
    {
        return str_starts_with($building->code, 'SIM-');
    }

    private function isSafeStoragePath(?string $path): bool
    {
        if (! is_string($path) || trim($path) === '' || str_contains($path, "\0")) {
            return false;
        }

        $normalized = str_replace('\\', '/', $path);
        if (str_starts_with($normalized, '/') || preg_match('/^[A-Za-z]:/', $normalized)) {
            return false;
        }

        return ! in_array('..', explode('/', $normalized), true);
    }

    private function hasSupportedFloorplan(?string $path): bool
    {
        if (! $this->isSafeStoragePath($path)) {
            return false;
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return false;
        }

        return in_array($disk->mimeType($path), ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'], true);
    }

    private function notFound(string $code, string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'code' => $code,
            'message' => $message,
            'errors' => (object) [],
        ], 404);
    }
}
