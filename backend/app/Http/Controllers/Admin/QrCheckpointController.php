<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NavigationFilters;
use App\Models\Building;
use App\Models\Floor;
use App\Models\QrCheckpoint;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class QrCheckpointController extends Controller
{
    public function index(Request $request): Response
    {
        try {
            $filters = NavigationFilters::validated($request, 'admin.qr-checkpoints.index');
            $checkpoints = QrCheckpoint::query()
                ->select(['id', 'node_id', 'label', 'is_active'])
                ->with([
                    'node:id,floor_id,room_id,code,name,is_active',
                    'node.floor:id,building_id,floor_number,label,is_active',
                    'node.floor.building:id,code,name,status',
                    'node.room:id,floor_id,code,name,is_active',
                ])
                ->when(isset($filters['q']), function ($query) use ($filters): void {
                    $term = $filters['q'];
                    $query->where(function ($checkpoints) use ($term): void {
                        $checkpoints->where('label', 'like', '%'.$term.'%')
                            ->orWhereHas('node', fn ($nodes) => $nodes->where('code', 'like', '%'.$term.'%')->orWhere('name', 'like', '%'.$term.'%')->orWhereHas('room', fn ($rooms) => $rooms->where('code', 'like', '%'.$term.'%')->orWhere('name', 'like', '%'.$term.'%')));
                    });
                })
                ->when($filters['building_id'] ?? null, fn ($query, $id) => $query->whereHas('node.floor', fn ($floors) => $floors->where('building_id', $id)))
                ->when($filters['floor_id'] ?? null, fn ($query, $id) => $query->whereHas('node', fn ($nodes) => $nodes->where('floor_id', $id)))
                ->when(isset($filters['status']), fn ($query) => $query->where('is_active', $filters['status'] === 'active'))
                ->when(! isset($filters['building_id']), fn ($query) => $query->whereHas('node.floor.building', fn ($buildings) => $buildings->where('code', 'not like', Building::LEGACY_NAVIGATION_PREFIX.'%')))
                ->orderBy('id')
                ->paginate(15)
                ->appends($filters);
            $buildings = Building::query()->select(['id', 'code', 'name'])->orderBy('code')->get();
            $floors = Floor::query()
                ->select(['id', 'building_id', 'floor_number', 'label'])
                ->whereHas('building')
                ->orderBy('building_id')->orderBy('floor_number')->get();

            return response()->view('admin.qr-checkpoints.index', compact('checkpoints', 'buildings', 'floors', 'filters'));
        } catch (QueryException) {
            return response()->view('admin.data-unavailable', ['section' => 'checkpoint QR'], 503);
        }
    }
}
