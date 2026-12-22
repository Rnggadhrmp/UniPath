<?php

namespace App\Services;

use App\Models\Building;
use App\Models\NavigationNode;
use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class PublicCampusLocationSearch
{
    public function __construct(private NavigationReadiness $readiness) {}

    public function search(string $term, ?string $type, int $limit): Collection
    {
        $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        $buildings = $type === 'room' ? collect() : Building::query()->publicNavigationReady()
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

        $alternate = preg_replace('/^lab\.?\s+/iu', 'Laboratorium ', $term);
        $alternate = preg_replace('/\bmushola\b/iu', 'Musala', $alternate);
        $alternatePattern = '%'.strtr($alternate, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $graphs = [];
        $rooms = $type === 'building' ? collect() : Room::query()
            ->where('is_active', true)
            ->whereRaw("(name LIKE ? ESCAPE '!' OR code LIKE ? ESCAPE '!' OR name LIKE ? ESCAPE '!')", [$pattern, $pattern, $alternatePattern])
            ->whereHas('floor', fn (Builder $floor) => $floor->where('is_active', true)
                ->whereHas('building', fn (Builder $building) => $building->publicNavigationReady()))
            ->whereHas('navigationNodes', fn (Builder $node) => $node
                ->where('is_active', true)
                ->whereColumn('navigation_nodes.floor_id', 'rooms.floor_id'))
            ->with(['floor.building', 'navigationNodes' => fn ($query) => $query->where('is_active', true)->orderBy('id')])
            ->orderBy('name')->orderBy('id')
            ->lazy(100)
            ->map(function (Room $room) use (&$graphs): ?array {
                $building = $room->floor?->building;
                if (! $building?->isPubliclyNavigable()) {
                    return null;
                }
                if (! array_key_exists($building->id, $graphs)) {
                    $graph = $this->readiness->inspect($building);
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

        return $buildings->concat($rooms)
            ->sortBy(fn (array $item): string => mb_strtolower($item['name']))
            ->take($limit)
            ->values();
    }
}
