<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Floor;
use App\Models\NavigationEdge;
use App\Services\FloorPlanStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GraphEditorController extends Controller
{
    public const NODES = ['corridor' => 'Koridor', 'room' => 'Ruangan', 'entrance' => 'Pintu masuk', 'stairs' => 'Tangga', 'lift' => 'Lift', 'junction' => 'Persimpangan', 'area' => 'Area'];

    public const EDGES = ['corridor' => 'Koridor', 'stairs' => 'Tangga', 'lift' => 'Lift', 'entrance' => 'Pintu masuk'];

    private function state(Building $building, Floor $floor)
    {
        abort_unless($floor->building_id == $building->id && ! $building->isLegacyNavigationArchive()
            && $building->status === 'draft' && ! $building->published_at && ! $floor->is_active, 403, 'Editor hanya tersedia untuk lantai nonaktif pada gedung draf.');
        $nodes = $floor->navigationNodes()->orderBy('id')->get();
        $ids = $nodes->modelKeys();
        $edges = NavigationEdge::whereIn('source_node_id', $ids)->orWhereIn('target_node_id', $ids)->orderBy('id')->get();
        $locked = $nodes->contains('is_active', true) || $edges->contains(fn ($e) => $e->is_active
            || ! in_array($e->source_node_id, $ids) || ! in_array($e->target_node_id, $ids))
            || DB::table('qr_checkpoints')->whereIn('node_id', $ids)->exists();
        $revision = hash('sha256', serialize([$building->graph_version, $floor->floorplan_path, $floor->width_m, $floor->height_m, $nodes->toArray(), $edges->toArray()]));

        return compact('nodes', 'edges', 'revision', 'locked');
    }

    public function show(Building $building, Floor $floor, FloorPlanStorage $plans)
    {
        return view('admin.buildings.graph-editor', $this->state($building, $floor) + [
            'building' => $building, 'floor' => $floor, 'image' => $plans->rasterMetadata($floor->floorplan_path),
            'rooms' => $floor->rooms()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function save(Request $request, Building $building, Floor $floor, FloorPlanStorage $plans)
    {
        DB::transaction(function () use ($building, $floor, $request, $plans) {
            $building = Building::query()->lockForUpdate()->findOrFail($building->id);
            $floor = $building->floors()->lockForUpdate()->findOrFail($floor->id);
            $state = $this->state($building, $floor);
            abort_if($state['locked'] || ! $plans->rasterMetadata($floor->floorplan_path), 409, 'Denah tidak tersedia atau graf terkunci.');
            abort_unless($request->input('revision') === $state['revision'], 409, 'Graf berubah. Muat ulang halaman sebelum melanjutkan.');
            $request->validate(['kind' => 'required|in:node,edge', 'id' => 'nullable|integer|min:1']);
            $id = $request->input('id');
            if ($request->kind === 'node') {
                $node = $id ? $state['nodes']->find($id) : $floor->navigationNodes()->make();
                abort_unless($node, 404);
                $unique = Rule::unique('navigation_nodes', 'code')->where('floor_id', $floor->id);
                if ($node->exists) {
                    $unique->ignore($node);
                }
                $data = $request->validate([
                    'code' => ['required', 'string', 'max:32', $unique], 'name' => 'nullable|string|max:120',
                    'node_type' => ['required', Rule::in(array_keys(self::NODES))],
                    'room_id' => ['nullable', 'integer', 'prohibited_unless:node_type,room', Rule::exists('rooms', 'id')->where('floor_id', $floor->id)->whereNull('deleted_at')],
                    'x_normalized' => 'required|numeric|decimal:0,6|between:0,1',
                    'y_normalized' => 'required|numeric|decimal:0,6|between:0,1',
                ], $this->messages());
                $object = $node->fill($data + ['room_id' => null])->fill(['is_active' => false]);
            } else {
                $edge = $id ? $state['edges']->find($id) : new NavigationEdge;
                abort_unless($edge, 404);
                $endpoint = ['required', 'integer', Rule::in($state['nodes']->modelKeys())];
                $data = $request->validate([
                    'source_node_id' => $endpoint, 'target_node_id' => [...$endpoint, 'different:source_node_id'],
                    'connection_type' => ['required', Rule::in(array_keys(self::EDGES))],
                    'distance_meters' => 'required|numeric|decimal:0,3|between:0.001,9999999.999',
                    'is_bidirectional' => 'required|boolean',
                ], $this->messages());
                foreach ($state['edges'] as $other) {
                    if ($other->is($edge) || $other->connection_type !== $data['connection_type']) {
                        continue;
                    }
                    $same = $other->source_node_id == $data['source_node_id'] && $other->target_node_id == $data['target_node_id'];
                    $reverse = $other->source_node_id == $data['target_node_id'] && $other->target_node_id == $data['source_node_id'];
                    if ($same || ($reverse && ($other->is_bidirectional || $data['is_bidirectional']))) {
                        throw ValidationException::withMessages(['target_node_id' => 'Koneksi dengan arah dan jenis ini sudah tersedia.']);
                    }
                }
                $object = $edge->fill($data + ['distance_source' => 'manual', 'is_active' => false]);
            }

            if ($object->isDirty()) {
                abort_unless($object->save(), 500, 'Perubahan graf gagal disimpan.');
                $building->increment('graph_version');
            }
        });

        return response()->json(['message' => 'Perubahan draf tersimpan.']);
    }

    private function messages(): array
    {
        return ['*.required' => 'Lengkapi kolom ini.', '*.unique' => 'Kode sudah digunakan di lantai ini.',
            '*.in' => 'Pilihan tidak tersedia di lantai ini.', '*.exists' => 'Ruangan tidak tersedia di lantai ini.',
            '*.decimal' => 'Periksa jumlah angka desimal.', '*.between' => 'Nilai harus di antara :min dan :max.',
            '*.different' => 'Pilih dua titik berbeda.', '*.prohibited_unless' => 'Hanya titik ruangan yang dapat ditautkan.',
            '*.max' => 'Maksimal :max karakter.', '*.integer' => 'Pilih nilai bilangan bulat.', '*.numeric' => 'Masukkan angka yang valid.'];
    }
}
