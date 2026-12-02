<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\NavigationEdge;
use App\Models\NavigationNode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InterFloorConnectionController extends Controller
{
    private const TYPES = [
        'stairs' => 'Tangga',
        'lift' => 'Lift',
    ];

    public function index(Building $building): View
    {
        $this->ensureAvailable($building);

        $nodes = $this->candidateNodes($building)
            ->with('floor:id,building_id,floor_number,label')
            ->orderBy('floor_id')
            ->orderBy('code')
            ->get();
        $edges = $this->buildingEdges($building)
            ->with([
                'sourceNode:id,floor_id,code,name,node_type',
                'sourceNode.floor:id,building_id,floor_number,label',
                'targetNode:id,floor_id,code,name,node_type',
                'targetNode.floor:id,building_id,floor_number,label',
            ])
            ->orderBy('navigation_edges.id')
            ->get();

        return view('admin.buildings.inter-floor-connections', [
            'building' => $building,
            'nodes' => $nodes,
            'edges' => $edges,
            'types' => self::TYPES,
            'editable' => $this->isEditable($building),
        ]);
    }

    public function store(Request $request, Building $building): RedirectResponse
    {
        $request->merge(['connection_form' => 'new']);
        $data = $this->validated($request);

        $this->persist($building, null, $data);

        return to_route('admin.buildings.inter-floor-connections.index', $building)
            ->with('status', 'Koneksi antarlantai disimpan. Gedung tetap berstatus draf.');
    }

    public function update(Request $request, Building $building, NavigationEdge $edge): RedirectResponse
    {
        $request->merge(['connection_form' => 'edge-'.$edge->id]);
        $data = $this->validated($request);

        $this->persist($building, $edge, $data);

        return to_route('admin.buildings.inter-floor-connections.index', $building)
            ->with('status', 'Koneksi antarlantai diperbarui. Gedung tetap berstatus draf.');
    }

    public function destroy(Request $request, Building $building, NavigationEdge $edge): RedirectResponse
    {
        $request->merge(['connection_form' => 'delete-'.$edge->id]);
        $data = $request->validate([
            'graph_version' => ['required', 'integer', 'min:1'],
            'confirmation' => ['required', 'accepted'],
        ], [
            'graph_version.required' => 'Versi graf tidak tersedia. Muat ulang halaman.',
            'confirmation.required' => 'Konfirmasikan penghapusan koneksi.',
            'confirmation.accepted' => 'Konfirmasikan penghapusan koneksi.',
        ]);

        DB::transaction(function () use ($building, $edge, $data): void {
            $current = $this->lockedEditableBuilding($building, (int) $data['graph_version']);
            $stored = $this->buildingEdges($current)->lockForUpdate()->findOrFail($edge->id);
            $stored->delete();
            $current->increment('graph_version');
        });

        return to_route('admin.buildings.inter-floor-connections.index', $building)
            ->with('status', 'Koneksi antarlantai dihapus. Periksa kembali cakupan rute sebelum publikasi.');
    }

    private function persist(Building $building, ?NavigationEdge $edge, array $data): void
    {
        DB::transaction(function () use ($building, $edge, $data): void {
            $current = $this->lockedEditableBuilding($building, (int) $data['graph_version']);
            $stored = $edge === null
                ? new NavigationEdge
                : $this->buildingEdges($current)->lockForUpdate()->findOrFail($edge->id);
            $nodes = $this->candidateNodes($current)
                ->whereKey([$data['source_node_id'], $data['target_node_id']])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $source = $nodes->get($data['source_node_id']);
            $target = $nodes->get($data['target_node_id']);

            if (! $source || ! $target) {
                throw ValidationException::withMessages([
                    'source_node_id' => 'Pilih dua node aktif pada lantai aktif di gedung ini.',
                ]);
            }
            if ($source->floor_id === $target->floor_id) {
                throw ValidationException::withMessages([
                    'target_node_id' => 'Pilih node pada lantai yang berbeda.',
                ]);
            }
            if ($source->node_type !== $data['connection_type'] || $target->node_type !== $data['connection_type']) {
                throw ValidationException::withMessages([
                    'connection_type' => 'Jenis koneksi harus sama dengan jenis kedua node.',
                ]);
            }

            // The unique key also covers inactive rows with the same ordered endpoints.
            $duplicate = NavigationEdge::query()
                ->when($stored->exists, fn (Builder $query) => $query->where('navigation_edges.id', '!=', $stored->id))
                ->where('navigation_edges.connection_type', $data['connection_type'])
                ->where(function (Builder $query) use ($data): void {
                    $query->where(function (Builder $direct) use ($data): void {
                        $direct->where('navigation_edges.source_node_id', $data['source_node_id'])
                            ->where('navigation_edges.target_node_id', $data['target_node_id']);
                    })->orWhere(function (Builder $reverse) use ($data): void {
                        $reverse->where('navigation_edges.source_node_id', $data['target_node_id'])
                            ->where('navigation_edges.target_node_id', $data['source_node_id'])
                            ->where('navigation_edges.is_active', true)
                            ->when(! $data['is_bidirectional'], fn (Builder $edge) => $edge
                                ->where('navigation_edges.is_bidirectional', true));
                    });
                })
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages([
                    'target_node_id' => 'Koneksi antara kedua node ini sudah tercatat.',
                ]);
            }

            $stored->fill([
                'source_node_id' => $source->id,
                'target_node_id' => $target->id,
                'connection_type' => $data['connection_type'],
                'distance_meters' => $data['distance_meters'],
                'is_bidirectional' => $data['is_bidirectional'],
                'distance_source' => 'manual',
                'is_active' => true,
            ])->save();
            $current->increment('graph_version');
        });
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'graph_version' => ['required', 'integer', 'min:1'],
            'source_node_id' => ['required', 'integer', 'different:target_node_id'],
            'target_node_id' => ['required', 'integer'],
            'connection_type' => ['required', Rule::in(array_keys(self::TYPES))],
            'distance_meters' => ['required', 'numeric', 'decimal:0,3', 'between:0.001,9999999.999'],
            'is_bidirectional' => ['required', 'boolean'],
        ], [
            '*.required' => 'Lengkapi kolom ini.',
            '*.integer' => 'Pilih nilai bilangan bulat.',
            '*.different' => 'Pilih dua node berbeda.',
            '*.in' => 'Jenis koneksi tidak tersedia.',
            '*.numeric' => 'Masukkan angka yang valid.',
            '*.decimal' => 'Gunakan maksimal tiga angka desimal.',
            '*.between' => 'Jarak harus di antara :min dan :max meter.',
            '*.boolean' => 'Pilih arah koneksi.',
        ]);

        $data['is_bidirectional'] = $request->boolean('is_bidirectional');

        return $data;
    }

    private function lockedEditableBuilding(Building $building, int $graphVersion): Building
    {
        $current = Building::query()->lockForUpdate()->findOrFail($building->id);
        $this->ensureAvailable($current);

        if (! $this->isEditable($current)) {
            throw ValidationException::withMessages([
                'connection' => 'Tarik gedung ke draf sebelum mengubah koneksi antarlantai.',
            ]);
        }
        if ($current->graph_version !== $graphVersion) {
            throw ValidationException::withMessages([
                'connection' => 'Graf telah berubah. Muat ulang halaman sebelum melanjutkan.',
            ]);
        }

        return $current;
    }

    private function candidateNodes(Building $building): Builder
    {
        return NavigationNode::query()
            ->where('navigation_nodes.is_active', true)
            ->whereIn('navigation_nodes.node_type', array_keys(self::TYPES))
            ->whereHas('floor', fn (Builder $query) => $query
                ->where('building_id', $building->id)
                ->where('is_active', true));
    }

    private function buildingEdges(Building $building): Builder
    {
        $inBuilding = fn (Builder $query) => $query->whereHas('floor', fn (Builder $floors) => $floors
            ->where('building_id', $building->id));

        return NavigationEdge::query()
            ->select('navigation_edges.*')
            ->join('navigation_nodes as inter_floor_sources', 'inter_floor_sources.id', '=', 'navigation_edges.source_node_id')
            ->join('navigation_nodes as inter_floor_targets', 'inter_floor_targets.id', '=', 'navigation_edges.target_node_id')
            ->whereColumn('inter_floor_sources.floor_id', '!=', 'inter_floor_targets.floor_id')
            ->where('navigation_edges.is_active', true)
            ->whereIn('navigation_edges.connection_type', array_keys(self::TYPES))
            ->whereHas('sourceNode', $inBuilding)
            ->whereHas('targetNode', $inBuilding);
    }

    private function ensureAvailable(Building $building): void
    {
        abort_if($building->isLegacyNavigationArchive(), 404);
    }

    private function isEditable(Building $building): bool
    {
        return $building->status === 'draft' && $building->published_at === null;
    }
}
