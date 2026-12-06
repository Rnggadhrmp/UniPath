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
use App\Services\FloorPlanStorage;
use App\Services\NavigationReadiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use LogicException;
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

    public function floorplan(string $buildingId, string $floorId, NavigationReadiness $readiness, FloorPlanStorage $plans): Response|JsonResponse
    {
        $floor = DB::transaction(function () use ($buildingId, $floorId, $readiness): ?Floor {
            $building = $this->publishedBuildings()->find($buildingId);
            if (! $building) {
                return null;
            }

            $graph = $readiness->inspect($building);

            return $graph['publication_issues'] === [] ? $graph['floors']->find($floorId) : null;
        });

        if (! $floor) {
            return $this->notFound('FLOORPLAN_NOT_FOUND', 'Denah tidak ditemukan.');
        }

        $path = $floor->floorplan_path;
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'Cache-Control' => 'no-store',
        ];

        if ($plans->isAdminPrivatePath($path)) {
            $image = $plans->rasterMetadata($path);

            return $image ? response()->file($image['file'], $headers + ['Content-Type' => $image['mime']])
                : $this->notFound('FLOORPLAN_NOT_FOUND', 'Denah tidak ditemukan.');
        }

        $disk = Storage::disk('local');

        return response($disk->get($path), 200, $headers + ['Content-Type' => $disk->mimeType($path) ?: '']);
    }

    public function searchLocations(LocationSearchRequest $request, NavigationReadiness $readiness): JsonResponse
    {
        $filters = $request->validated();
        $term = trim($filters['q']);
        $limit = (int) ($filters['limit'] ?? 10);
        $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $type = $filters['type'] ?? null;

        $buildings = $type === 'room' ? collect() : $this->publishedBuildings()
            ->whereRaw("(name LIKE ? ESCAPE '!' OR code LIKE ? ESCAPE '!')", [$pattern, $pattern])
            ->orderBy('name')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (Building $building): array => [
                'type' => 'building',
                'id' => (string) $building->getKey(),
                'name' => $building->name,
                'code' => $building->code,
                'building_id' => (string) $building->getKey(),
            ]);

        $graphs = [];
        $rooms = $type === 'building' ? collect() : Room::query()
            ->where('is_active', true)
            ->whereRaw("(name LIKE ? ESCAPE '!' OR code LIKE ? ESCAPE '!')", [$pattern, $pattern])
            ->whereHas('floor', fn (Builder $floor) => $floor->where('is_active', true)
                ->whereHas('building', fn (Builder $building) => $building->publicNavigationReady()))
            ->whereHas('navigationNodes', fn (Builder $node) => $node
                ->where('is_active', true)
                ->whereColumn('navigation_nodes.floor_id', 'rooms.floor_id'))
            ->with(['floor.building', 'navigationNodes' => fn ($query) => $query->where('is_active', true)->orderBy('id')])
            ->orderBy('name')->orderBy('id')
            ->lazy(100)
            ->map(function (Room $room) use ($readiness, &$graphs): ?array {
                $building = $room->floor?->building;
                if (! $building?->isPubliclyNavigable()) {
                    return null;
                }
                if (! array_key_exists($building->id, $graphs)) {
                    $graph = $readiness->inspect($building);
                    $graphs[$building->id] = $graph['publication_issues'] === []
                        ? $graph['coverage']['reachable_node_ids'] : [];
                }
                $eligible = $graphs[$building->id];
                $node = $room->navigationNodes->first(fn (NavigationNode $node): bool => isset($eligible[$node->id]));
                if (! $node) {
                    return null;
                }

                return [
                    'type' => 'room',
                    'id' => (string) $room->getKey(),
                    'code' => $room->code,
                    'name' => $room->name,
                    'building_id' => (string) $building->id,
                    'building_name' => $building->name,
                    'floor_id' => (string) $room->floor_id,
                    'floor_label' => $room->floor->label,
                    'destination_node_id' => (string) $node->getKey(),
                ];
            })->filter()->take($limit)->collect();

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
            ! $building || ! $building->isPubliclyNavigable() ||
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
        ['floors' => $floors, 'nodes' => $nodes, 'edges' => $edges, 'publication_issues' => $issues, 'coverage' => $coverage]
            = app(NavigationReadiness::class)->inspect($building);

        if ($issues !== []) {
            throw new NavigationGraphUnavailable(array_key_first($issues));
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
            'destinations' => $nodes->filter(fn (NavigationNode $node): bool => isset($coverage['reachable_node_ids'][$node->id]))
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
        return Building::query()->publicNavigationReady();
    }

    private function buildingSummary(Building $building): array
    {
        if (! $building->isPubliclyNavigable()) {
            throw new LogicException('Building summary requires verified public coordinates.');
        }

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
