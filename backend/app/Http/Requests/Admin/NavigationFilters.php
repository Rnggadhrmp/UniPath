<?php

namespace App\Http\Requests\Admin;

use App\Models\Floor;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as FilterValidator;

final class NavigationFilters
{
    public static function validated(Request $request, string $routeName): array
    {
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:80'],
            'building_id' => ['bail', 'nullable', 'integer', Rule::exists('buildings', 'id')->whereNull('deleted_at')],
            'floor_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', Rule::in(['active', 'inactive'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ], [
            'q.string' => 'Kata pencarian harus berupa teks.',
            'q.max' => 'Kata pencarian paling banyak 80 karakter.',
            'building_id.integer' => 'Pilihan gedung tidak valid.',
            'building_id.exists' => 'Gedung yang dipilih tidak tersedia.',
            'floor_id.integer' => 'Pilihan lantai tidak valid.',
            'status.*' => 'Pilihan status tidak valid.',
            'page.*' => 'Nomor halaman tidak valid.',
        ]);

        $validator->after(function (FilterValidator $validator): void {
            $floorId = $validator->getValue('floor_id');
            if ($floorId === null || $validator->errors()->hasAny(['building_id', 'floor_id'])) {
                return;
            }

            $buildingId = $validator->getValue('building_id');
            $exists = Floor::query()->whereKey($floorId)->whereHas('building')
                ->when($buildingId !== null, fn ($floors) => $floors->where('building_id', $buildingId))
                ->exists();

            if (! $exists) {
                $validator->errors()->add('floor_id', $buildingId === null
                    ? 'Lantai yang dipilih tidak tersedia.'
                    : 'Lantai tidak termasuk gedung yang dipilih atau tidak tersedia.');
            }
        });

        if ($validator->fails()) {
            $invalid = array_keys($validator->errors()->messages());
            if (in_array('building_id', $invalid, true)) {
                $invalid[] = 'floor_id';
            }

            $remaining = Arr::except($validator->getData(), [...$invalid, 'page']);
            $remaining = Arr::only($remaining, ['q', 'building_id', 'floor_id', 'status']);

            throw (new ValidationException($validator))->redirectTo(route($routeName, $remaining));
        }

        return $validator->validated();
    }
}
