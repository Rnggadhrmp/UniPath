<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Floor;
use App\Services\FloorPlanStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class FloorPlanController extends Controller
{
    public function show(Building $building, Floor $floor, FloorPlanStorage $plans): BinaryFileResponse
    {
        abort_unless($floor->building_id === $building->id, 404);
        $image = $plans->rasterMetadata($floor->floorplan_path);
        abort_unless($image, 404);

        return response()->file($image['file'], [
            'Content-Type' => $image['mime'],
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public function store(Request $request, Building $building, Floor $floor, FloorPlanStorage $plans): RedirectResponse
    {
        abort_unless($floor->building_id === $building->id && ! $building->isLegacyNavigationArchive(), 404);
        $request->validate([
            'floorplan' => ['bail', 'required', 'file', 'max:4096', 'image', 'mimes:png,jpg,jpeg,webp', 'dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096'],
            'plan_revision' => ['required', 'string', 'size:64'],
        ], [
            'floorplan.required' => 'Pilih gambar denah.',
            'floorplan.uploaded' => 'Unggahan gagal. Periksa ukuran berkas.',
            'floorplan.file' => 'Pilih berkas gambar yang valid.',
            'floorplan.image' => 'Berkas harus berupa gambar.',
            'floorplan.mimes' => 'Gunakan format PNG, JPEG, atau WebP.',
            'floorplan.max' => 'Ukuran berkas maksimal 4 MB.',
            'floorplan.dimensions' => 'Lebar dan tinggi gambar masing-masing maksimal 4.096 piksel.',
            'plan_revision.required' => 'Muat ulang detail lantai sebelum mengunggah denah.',
            'plan_revision.size' => 'Muat ulang detail lantai sebelum mengunggah denah.',
            'plan_revision.string' => 'Muat ulang detail lantai sebelum mengunggah denah.',
        ]);

        $upload = $request->file('floorplan');
        $extension = match ($upload->getMimeType()) {
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            default => throw ValidationException::withMessages(['floorplan' => 'Format gambar tidak didukung.']),
        };
        $name = Str::uuid().'.'.$extension;
        $path = FloorPlanStorage::DIRECTORY.'/'.$name;

        try {
            $old = DB::transaction(function () use ($building, $floor, $plans, $upload, $name, $request): ?string {
                $currentBuilding = Building::query()->lockForUpdate()->findOrFail($building->id);
                $current = $currentBuilding->floors()->lockForUpdate()->findOrFail($floor->id);
                if ($reason = $plans->uploadBlocker($currentBuilding, $current)) {
                    throw ValidationException::withMessages(['floorplan' => $reason]);
                }

                $old = $current->floorplan_path;
                if (! hash_equals(hash('sha256', (string) $old), $request->input('plan_revision'))) {
                    throw ValidationException::withMessages(['floorplan' => 'Denah sudah berubah. Muat ulang halaman dan periksa gambar terbaru.']);
                }

                if ($upload->storeAs(FloorPlanStorage::DIRECTORY, $name, 'local') === false) {
                    throw ValidationException::withMessages(['floorplan' => 'Berkas denah gagal disimpan.']);
                }

                $current->floorplan_path = FloorPlanStorage::DIRECTORY.'/'.$name;
                if (! $current->save()) {
                    throw ValidationException::withMessages(['floorplan' => 'Referensi denah gagal disimpan.']);
                }

                return $old;
            });
        } catch (Throwable $exception) {
            $plans->discardIfUnused($path);

            throw $exception;
        }

        $plans->discardIfUnused($old);

        return to_route('admin.buildings.floors.show', [$building, $floor])
            ->with('status', 'Gambar denah disimpan. Kesesuaian dengan lokasi fisik masih perlu diperiksa.');
    }
}
