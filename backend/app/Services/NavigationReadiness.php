<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Floor;
use App\Models\NavigationEdge;
use App\Models\NavigationNode;
use Illuminate\Database\Eloquent\Collection;

final class NavigationReadiness
{
    public function __construct(private FloorPlanStorage $plans, private NavigationCoverage $coverage) {}

    public function coordinateBlocker(Building $building): ?string
    {
        if (! $building->hasValidCoordinates()) {
            return 'Lengkapi pasangan latitude dan longitude yang valid.';
        }

        return $building->hasVerifiedCoordinates() ? null : 'Verifikasi koordinat secara terpisah.';
    }

    /**
     * Evaluate the graph the API would read, optionally including a floor proposed for activation.
     */
    public function inspect(Building $building, ?Floor $candidate = null): array
    {
        $floors = $building->floors()->where(fn ($query) => $query->where('is_active', true)
            ->when($candidate, fn ($query) => $query->orWhereKey($candidate->id)))
            ->orderBy('floor_number')->get();
        $nodes = NavigationNode::query()->whereIn('floor_id', $floors->modelKeys())
            ->where(fn ($query) => $query->where('is_active', true)
                ->when($candidate, fn ($query) => $query->orWhere('floor_id', $candidate->id)))
            ->with('room')->orderBy('floor_id')->orderBy('id')->get();
        $candidateNodes = $candidate ? $nodes->where('floor_id', $candidate->id) : new Collection;
        $nodeIds = $nodes->modelKeys();
        $candidateIds = $candidateNodes->modelKeys();
        $edges = NavigationEdge::query()->where(function ($query) use ($nodeIds, $candidateIds): void {
            $query->where(fn ($active) => $active->where('is_active', true)
                ->where(fn ($endpoints) => $endpoints->whereIn('source_node_id', $nodeIds)->orWhereIn('target_node_id', $nodeIds)))
                ->orWhere(fn ($local) => $local->whereIn('source_node_id', $candidateIds)->whereIn('target_node_id', $candidateIds));
        })->orderBy('id')->get();

        $issues = $this->issues($floors, $nodes, $edges, $candidate);
        $coverage = $candidate === null && $issues === [] ? $this->coverage->analyze($nodes, $edges) : null;
        $publicationIssues = $issues;
        if ($coverage !== null) {
            if ($coverage['entries'] === []) {
                $publicationIssues['no_navigation_entry'][] = 'Tandai pintu masuk yang benar-benar ada sebagai node aktif pada denah.';
            } elseif ($coverage['reachable_room_ids'] === []) {
                $publicationIssues['no_reachable_destination'][] = 'Hubungkan pintu masuk ke setidaknya satu tujuan ruang aktif melalui jalur yang dapat dilalui sesuai arah koneksi.';
            }
        }

        return [
            'floors' => $floors,
            'nodes' => $nodes,
            'edges' => $edges,
            'candidate_nodes' => $candidateNodes,
            'candidate_edges' => $edges->whereIn('source_node_id', $candidateIds)->whereIn('target_node_id', $candidateIds),
            'issues' => $issues,
            'coverage' => $coverage,
            'publication_issues' => $publicationIssues,
        ];
    }

    public function issues(Collection $floors, Collection $nodes, Collection $edges, ?Floor $candidate = null): array
    {
        $issues = [];
        $floorById = $floors->keyBy('id');
        $nodeById = $nodes->keyBy('id');
        if ($floors->isEmpty()) {
            $issues['no_active_floors'][] = 'Aktifkan setidaknya satu lantai yang siap.';
        }
        foreach ($floors as $floor) {
            $label = $floor->label ?: 'Lantai '.$floor->floor_number;
            if ((float) $floor->width_m <= 0 || (float) $floor->height_m <= 0) {
                $issues['floor_metadata_incomplete'][] = "Isi lebar dan panjang denah yang valid untuk {$label}.";
            }
            if (! $this->plans->isSupportedByPublicGraph($floor->floorplan_path)) {
                $issues['floor_metadata_incomplete'][] = "Unggah denah yang dapat dibaca untuk {$label}.";
            }
        }
        if ($nodes->isEmpty() || ($candidate && ! $nodes->contains('floor_id', $candidate->id))) {
            $issues['no_active_nodes'][] = $candidate
                ? 'Simpan setidaknya satu node pada lantai ini sebelum aktivasi.'
                : 'Belum ada node aktif pada lantai aktif.';
        }
        foreach ($nodes as $node) {
            if (! isset($floorById[$node->floor_id]) || $node->x_normalized === null || $node->y_normalized === null
                || (float) $node->x_normalized < 0 || (float) $node->x_normalized > 1
                || (float) $node->y_normalized < 0 || (float) $node->y_normalized > 1) {
                $issues['node_reference_or_coordinates_invalid'][] = "Periksa lantai dan koordinat node {$node->code}.";
            }
            if ($node->room_id !== null && (! $node->room || (int) $node->room->floor_id !== (int) $node->floor_id
                || (! $node->room->is_active && (int) $candidate?->id !== (int) $node->floor_id))) {
                $issues['node_room_reference_invalid'][] = "Periksa tautan ruang pada node {$node->code}. Ruang harus tersedia pada lantai yang sama.";
            }
        }
        foreach ($edges as $edge) {
            $source = $nodeById->get($edge->source_node_id);
            $target = $nodeById->get($edge->target_node_id);
            if (! $source || ! $target || (float) $edge->distance_meters <= 0) {
                $issues['active_edge_reference_invalid'][] = "Periksa node ujung dan jarak koneksi #{$edge->id}.";
            } elseif ((int) $source->floor_id !== (int) $target->floor_id && ! in_array($edge->connection_type, ['stairs', 'lift'], true)) {
                $issues['cross_floor_connection_invalid'][] = "Koneksi antarlantai #{$edge->id} harus berupa tangga atau lift.";
            }
        }

        return $issues;
    }

    public function messages(array $issues): array
    {
        return array_merge([], ...array_values($issues));
    }

    public function deactivationBlocker(Floor $floor): ?string
    {
        $ids = $floor->navigationNodes()->select('id')->getQuery();
        $externalConnection = NavigationEdge::query()->where('is_active', true)
            ->where(fn ($edges) => $edges
                ->where(fn ($edge) => $edge->whereIn('source_node_id', $ids)->whereNotIn('target_node_id', $ids))
                ->orWhere(fn ($edge) => $edge->whereIn('target_node_id', $ids)->whereNotIn('source_node_id', $ids)))
            ->exists();

        return $externalConnection
            ? 'Lantai masih terhubung ke koneksi aktif di luar lantai. Tinjau koneksi tersebut sebelum menonaktifkan.'
            : null;
    }
}
