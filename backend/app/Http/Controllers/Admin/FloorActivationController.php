<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Floor;
use App\Models\NavigationEdge;
use App\Models\Room;
use App\Services\NavigationReadiness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FloorActivationController extends Controller
{
    public function update(Request $request, Building $building, Floor $floor, NavigationReadiness $readiness): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:activate,deactivate'],
            'confirmation' => ['required', 'accepted'],
        ], [
            'action.required' => 'Pilih tindakan lantai.',
            'action.in' => 'Tindakan lantai tidak tersedia.',
            'confirmation.required' => 'Konfirmasikan perubahan status lantai.',
            'confirmation.accepted' => 'Konfirmasikan perubahan status lantai.',
        ]);
        $activate = $data['action'] === 'activate';

        DB::transaction(function () use ($building, $floor, $activate, $readiness): void {
            $current = Building::query()->lockForUpdate()->findOrFail($building->id);
            abort_if($current->isLegacyNavigationArchive(), 404);
            $level = $current->floors()->lockForUpdate()->findOrFail($floor->id);

            if ($current->status !== 'draft' || $current->published_at !== null) {
                throw ValidationException::withMessages(['activation' => 'Tarik gedung ke draf sebelum mengubah status lantai.']);
            }
            if ($level->is_active === $activate) {
                throw ValidationException::withMessages(['activation' => 'Status lantai sudah berubah. Muat ulang halaman untuk melihat status terbaru.']);
            }

            if ($activate) {
                $graph = $readiness->inspect($current, $level);
                if ($graph['issues'] !== []) {
                    throw ValidationException::withMessages(['activation' => $readiness->messages($graph['issues'])]);
                }
                $nodes = $graph['candidate_nodes'];
                Room::query()->where('floor_id', $level->id)->where('is_active', false)
                    ->whereIn('id', $nodes->pluck('room_id')->filter()->unique())->update(['is_active' => true]);
                $level->navigationNodes()->where('is_active', false)->whereKey($nodes->modelKeys())->update(['is_active' => true]);
                NavigationEdge::query()->where('is_active', false)->whereKey($graph['candidate_edges']->modelKeys())->update(['is_active' => true]);
            } else {
                if ($blocker = $readiness->deactivationBlocker($level)) {
                    throw ValidationException::withMessages(['activation' => $blocker]);
                }
                $ids = $level->navigationNodes()->pluck('id');
                NavigationEdge::query()->where('is_active', true)->whereIn('source_node_id', $ids)
                    ->whereIn('target_node_id', $ids)->update(['is_active' => false]);
                $level->navigationNodes()->where('is_active', true)->update(['is_active' => false]);
            }

            $level->update(['is_active' => $activate]);
            $current->increment('graph_version');
        });

        return to_route('admin.buildings.floors.show', [$building, $floor])->with('status', $activate
            ? 'Lantai diaktifkan. Gedung masih berstatus draf.'
            : 'Lantai dan graf lokal dinonaktifkan.');
    }
}
