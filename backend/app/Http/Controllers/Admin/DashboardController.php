<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Event;
use App\Models\FacilityReport;
use App\Models\Floor;
use App\Models\NavigationEdge;
use App\Models\NavigationNode;
use App\Models\QrCheckpoint;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Database\QueryException;
use Illuminate\Http\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        try {
            $statuses = Building::query()->selectRaw('status, COUNT(*) as total')
                ->where('code', 'not like', Building::LEGACY_NAVIGATION_PREFIX.'%')
                ->groupBy('status')->pluck('total', 'status');
            $counts = [
                'Lantai aktif' => Floor::query()->where('is_active', true)->whereHas('building', fn ($query) => $query->where('code', 'not like', Building::LEGACY_NAVIGATION_PREFIX.'%'))->count(),
                'Ruang aktif' => Room::query()->where('is_active', true)->whereHas('floor.building', fn ($query) => $query->where('code', 'not like', Building::LEGACY_NAVIGATION_PREFIX.'%'))->count(),
                'Node aktif' => NavigationNode::query()->where('is_active', true)->whereHas('floor.building', fn ($query) => $query->where('code', 'not like', Building::LEGACY_NAVIGATION_PREFIX.'%'))->count(),
                'Edge aktif' => NavigationEdge::query()->where('is_active', true)
                    ->whereHas('sourceNode.floor.building', fn ($query) => $query->where('code', 'not like', Building::LEGACY_NAVIGATION_PREFIX.'%'))
                    ->whereHas('targetNode.floor.building', fn ($query) => $query->where('code', 'not like', Building::LEGACY_NAVIGATION_PREFIX.'%'))->count(),
                'Checkpoint QR aktif' => QrCheckpoint::query()->where('is_active', true)->whereHas('node.floor.building', fn ($query) => $query->where('code', 'not like', Building::LEGACY_NAVIGATION_PREFIX.'%'))->count(),
            ];
            $reportFollowUp = FacilityReport::query()
                ->where('status', 'pending_verification')->count();
            $reservationFollowUp = Reservation::query()
                ->selectRaw('status, COUNT(*) as total')
                ->whereIn('status', ['pending', 'reviewing'])
                ->groupBy('status')
                ->pluck('total', 'status');
            $publishedEvents = Event::query()->published()->count();
            $buildings = Building::query()->select(['id', 'code', 'name', 'status', 'graph_version', 'latitude', 'longitude', 'coordinates_verified_at'])
                ->where('code', 'not like', Building::LEGACY_NAVIGATION_PREFIX.'%')
                ->orderBy('code')->limit(10)->get();
            $floorsByRoomCount = Floor::query()
                ->select(['id', 'building_id', 'floor_number', 'label'])
                ->where('is_active', true)
                ->whereHas('building', fn ($query) => $query->where('code', 'not like', Building::LEGACY_NAVIGATION_PREFIX.'%'))
                ->with('building:id,code')
                ->withCount(['rooms as active_rooms_count' => fn ($rooms) => $rooms->where('is_active', true)])
                ->orderByDesc('active_rooms_count')->orderBy('building_id')->orderBy('floor_number')->orderBy('id')
                ->limit(5)->get();

            return response()->view('admin.dashboard', compact(
                'statuses', 'counts', 'reportFollowUp', 'reservationFollowUp', 'publishedEvents', 'buildings', 'floorsByRoomCount',
            ));
        } catch (QueryException) {
            return response()->view('admin.dashboard', ['unavailable' => true], 503);
        }
    }
}
