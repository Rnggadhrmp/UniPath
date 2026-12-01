<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveInfrastructureRequest;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InfrastructureController extends Controller
{
    public function createFloor(Building $building): View
    {
        $this->allowBuilding($building);

        return view('admin.infrastructure.floor', ['building' => $building, 'floor' => new Floor]);
    }

    public function editFloor(Building $building, Floor $floor): View
    {
        $this->allowBuilding($building);
        abort_unless($floor->building_id === $building->id, 404);

        return view('admin.infrastructure.floor', compact('building', 'floor'));
    }

    public function storeFloor(SaveInfrastructureRequest $request, Building $building): RedirectResponse
    {
        try {
            $floor = DB::transaction(function () use ($request, $building) {
                $current = Building::query()->lockForUpdate()->findOrFail($building->id);
                $this->allowBuilding($current);

                return $current->floors()->create($request->validated() + ['is_active' => false]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['floor_number' => 'Nomor lantai sudah digunakan di gedung ini.']);
        }

        return to_route('admin.buildings.floors.show', [$building, $floor])->with('status', 'Lantai nonaktif berhasil ditambahkan.');
    }

    public function updateFloor(SaveInfrastructureRequest $request, Building $building, Floor $floor): RedirectResponse
    {
        DB::transaction(function () use ($request, $building, $floor): void {
            $current = Building::query()->lockForUpdate()->findOrFail($building->id);
            $this->allowBuilding($current);
            $level = $current->floors()->lockForUpdate()->findOrFail($floor->id);
            $level->fill($request->validated());
            if ($level->isDirty(['width_m', 'height_m'])
                && ($level->is_active || $current->status !== 'draft' || $current->published_at !== null)) {
                throw ValidationException::withMessages(['width_m' => 'Dimensi hanya dapat diubah pada lantai nonaktif di gedung draf.']);
            }
            $level->save();
        });

        return to_route('admin.buildings.floors.show', [$building, $floor])->with('status', 'Informasi lantai berhasil disimpan.');
    }

    public function createRoom(Request $request): View
    {
        $buildings = Building::query()->whereRaw('UPPER(code) NOT LIKE ?', [Building::LEGACY_NAVIGATION_PREFIX.'%'])
            ->with(['floors' => fn ($query) => $query->orderBy('floor_number')])->orderBy('name')->get();

        return view('admin.infrastructure.room', [
            'room' => new Room,
            'buildings' => $buildings,
            'selectedBuilding' => $request->query('building_id'),
            'selectedFloor' => $request->query('floor_id'),
        ]);
    }

    public function editRoom(Room $room): View
    {
        $room->load('floor.building');
        $this->allowBuilding($room->floor?->building);

        return view('admin.infrastructure.room', compact('room'));
    }

    public function storeRoom(SaveInfrastructureRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            DB::transaction(function () use ($data): void {
                $building = Building::query()->lockForUpdate()->find($data['building_id']);
                $this->allowBuilding($building);
                $floor = $building->floors()->lockForUpdate()->find($data['floor_id']);
                if (! $floor) {
                    throw ValidationException::withMessages(['floor_id' => 'Pilih lantai yang berada di gedung tersebut.']);
                }

                $floor->rooms()->create(\Illuminate\Support\Arr::except($data, ['building_id', 'floor_id']) + ['is_active' => false]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Kode ruangan sudah digunakan di lantai ini.']);
        }

        return to_route('admin.rooms.index', ['building_id' => $data['building_id'], 'floor_id' => $data['floor_id']])
            ->with('status', 'Ruangan nonaktif berhasil ditambahkan.');
    }

    public function updateRoom(SaveInfrastructureRequest $request, Room $room): RedirectResponse
    {
        $room->load('floor.building');
        $this->allowBuilding($room->floor?->building);
        $room->update($request->validated());

        return to_route('admin.rooms.index', ['building_id' => $room->floor->building_id, 'floor_id' => $room->floor_id])
            ->with('status', 'Informasi ruangan berhasil disimpan.');
    }

    private function allowBuilding(?Building $building): void
    {
        abort_unless($building && ! $building->isLegacyNavigationArchive(), 404);
    }
}
