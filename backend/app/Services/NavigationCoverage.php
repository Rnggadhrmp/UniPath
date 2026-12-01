<?php

namespace App\Services;

final class NavigationCoverage
{
    /** Analyze the active Graph V2 snapshot selected by NavigationReadiness. */
    public function analyze(iterable $nodes, iterable $edges): array
    {
        $active = [];
        $entries = [];
        $destinations = [];
        foreach ($nodes as $node) {
            if (! $node->is_active) {
                continue;
            }
            $id = (int) $node->id;
            $active[$id] = $node;
            if ($node->node_type === 'entrance') {
                $entries[$id] = $node;
            }
            if ($node->room_id !== null && $node->room?->is_active
                && (int) $node->room->floor_id === (int) $node->floor_id) {
                $destinations[$id] = (int) $node->room_id;
            }
        }

        $directed = $undirected = array_fill_keys(array_keys($active), []);
        foreach ($edges as $edge) {
            $source = (int) $edge->source_node_id;
            $target = (int) $edge->target_node_id;
            $distance = (float) $edge->distance_meters;
            if (! $edge->is_active || ! isset($active[$source], $active[$target])
                || ! is_finite($distance) || $distance <= 0
                || ($active[$source]->floor_id != $active[$target]->floor_id
                    && ! in_array($edge->connection_type, ['stairs', 'lift'], true))) {
                continue;
            }
            $directed[$source][] = $target;
            if ($edge->is_bidirectional) {
                $directed[$target][] = $source;
            }
            if ($source !== $target) {
                $undirected[$source][] = $target;
                $undirected[$target][] = $source;
            }
        }

        $groups = 0;
        $seen = [];
        $isolated = [];
        foreach ($active as $id => $node) {
            if (! isset($seen[$id])) {
                $groups++;
                $this->visit($id, $undirected, $seen);
            }
            if ($undirected[$id] === []) {
                $isolated[] = $node->code;
            }
        }

        $nodeIds = $routesByEntry = [];
        foreach ($entries as $id => $entry) {
            $visited = [];
            $this->visit($id, $directed, $visited);
            unset($visited[$id]); // A zero-distance path is not navigation coverage.
            $rooms = [];
            $otherFloors = [];
            foreach ($visited as $nodeId => $_) {
                if (isset($destinations[$nodeId])) {
                    $nodeIds[$nodeId] = true;
                    $rooms[$destinations[$nodeId]] = true;
                }
                $floorId = (int) $active[$nodeId]->floor_id;
                if ($floorId !== (int) $entry->floor_id) {
                    $otherFloors[$floorId] = true;
                }
            }
            $routesByEntry[] = [
                'code' => $entry->code,
                'floor_id' => (int) $entry->floor_id,
                'room_ids' => array_keys($rooms),
                'other_floor_ids' => array_keys($otherFloors),
            ];
        }

        $allRooms = array_values(array_unique($destinations));
        $reachableRooms = array_values(array_unique(array_intersect_key($destinations, $nodeIds)));

        return [
            'groups' => $groups,
            'isolated_codes' => $isolated,
            'entries' => $routesByEntry,
            'reachable_node_ids' => $nodeIds,
            'reachable_room_ids' => $reachableRooms,
            'unreachable_room_ids' => array_values(array_diff($allRooms, $reachableRooms)),
        ];
    }

    private function visit(int $start, array $adjacency, array &$seen): void
    {
        $seen[$start] = true;
        $stack = [$start];
        while ($stack !== []) {
            foreach ($adjacency[array_pop($stack)] as $neighbor) {
                if (! isset($seen[$neighbor])) {
                    $seen[$neighbor] = true;
                    $stack[] = $neighbor;
                }
            }
        }
    }
}
