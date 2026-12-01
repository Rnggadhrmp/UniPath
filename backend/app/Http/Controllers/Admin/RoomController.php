<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NavigationFilters;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RoomController extends Controller
{
    public function index(Request $request): Response
    {
        try {
            $filters = NavigationFilters::validated($request, 'admin.rooms.index');
            $rooms = Room::query()
                ->select(['id', 'floor_id', 'code', 'name', 'operational_status', 'is_active'])
                ->with([
                    'floor:id,building_id,floor_number,label',
                    'floor.building:id,code,name,status',
                ])
                ->withCount(['navigationNodes as navigation_nodes_count'])
                ->when(isset($filters['q']), function ($query) use ($filters): void {
                    $term = $filters['q'];
                    $query->where(function ($rooms) use ($term): void {
                        $rooms->where('code', 'like', '%'.$term.'%')->orWhere('name', 'like', '%'.$term.'%');
                    });
                })
                ->when($filters['building_id'] ?? null, fn ($query, $id) => $query->whereHas('floor', fn ($floors) => $floors->where('building_id', $id)))
                ->when($filters['floor_id'] ?? null, fn ($query, $id) => $query->where('floor_id', $id))
                ->when(isset($filters['status']), fn ($query) => $query->where('is_active', $filters['status'] === 'active'))
                ->when(! isset($filters['building_id']), fn ($query) => $query->whereHas('floor.building', fn ($buildings) => $buildings->where('code', 'not like', Building::LEGACY_NAVIGATION_PREFIX.'%')))
                ->orderBy('code')
                ->orderBy('id')
                ->paginate(15)
                ->appends($filters);
            $buildings = Building::query()->select(['id', 'code', 'name'])->orderBy('code')->get();
            $floors = Floor::query()
                ->select(['id', 'building_id', 'floor_number', 'label'])
                ->whereHas('building')
                ->orderBy('building_id')->orderBy('floor_number')->get();

            return response()->view('admin.rooms.index', compact('rooms', 'buildings', 'floors', 'filters'));
        } catch (QueryException) {
            return response()->view('admin.data-unavailable', ['section' => 'ruangan'], 503);
        }
    }
}
