<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveInfrastructureRequest extends FormRequest
{
    public const ROOM_TYPES = [
        'classroom' => 'Ruang kelas',
        'laboratory' => 'Laboratorium',
        'lecturer' => 'Ruang dosen',
        'administration' => 'Administrasi',
        'other' => 'Lainnya',
    ];

    public function rules(): array
    {
        if ($this->routeIs('admin.buildings.floors.*')) {
            $rules = [
                'label' => ['required', 'string', 'max:60'],
                'width_m' => ['nullable', 'required_with:height_m', 'numeric', 'decimal:0,3', 'between:0.001,999999.999'],
                'height_m' => ['nullable', 'required_with:width_m', 'numeric', 'decimal:0,3', 'between:0.001,999999.999'],
            ];
            if ($this->isMethod('POST')) {
                $rules['floor_number'] = ['required', 'integer', 'between:1,32767',
                    Rule::unique('floors')->where('building_id', $this->route('building')->id)];
            }

            return $rules;
        }

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'room_type' => ['required', Rule::in(array_keys(self::ROOM_TYPES))],
            'capacity' => ['nullable', 'integer', 'between:0,65535'],
            'description' => ['nullable', 'string', 'max:10000'],
        ];

        if ($this->isMethod('POST')) {
            $rules['building_id'] = ['bail', 'required', 'integer', Rule::exists('buildings', 'id')->whereNull('deleted_at')
                ->where(fn ($query) => $query->whereRaw("UPPER(code) NOT LIKE 'SIM-%'"))];
            $buildingId = $this->integer('building_id');
            $rules['floor_id'] = ['bail', 'required', 'integer', Rule::exists('floors', 'id')
                ->whereNull('deleted_at')->where('building_id', $buildingId)];
            $rules['code'] = ['bail', 'required', 'string', 'max:40',
                Rule::unique('rooms')->where('floor_id', $this->integer('floor_id'))];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Kolom ini wajib diisi.',
            '*.string' => 'Masukkan teks yang valid.',
            '*.integer' => 'Masukkan bilangan bulat yang valid.',
            '*.max' => 'Panjang maksimal :max karakter.',
            '*.between' => 'Masukkan nilai antara :min dan :max.',
            'floor_number.unique' => 'Nomor lantai sudah digunakan di gedung ini.',
            'code.unique' => 'Kode ruangan sudah digunakan di lantai ini.',
            'building_id.exists' => 'Pilih gedung yang tersedia untuk dikelola.',
            'floor_id.exists' => 'Pilih lantai yang berada di gedung tersebut.',
            'room_type.in' => 'Pilih jenis ruangan yang tersedia.',
            'width_m.required_with' => 'Isi kedua dimensi denah atau kosongkan keduanya.',
            'height_m.required_with' => 'Isi kedua dimensi denah atau kosongkan keduanya.',
            'width_m.numeric' => 'Lebar denah harus berupa angka dalam meter.',
            'height_m.numeric' => 'Tinggi denah harus berupa angka dalam meter.',
            'width_m.decimal' => 'Lebar denah maksimal memiliki tiga angka desimal.',
            'height_m.decimal' => 'Tinggi denah maksimal memiliki tiga angka desimal.',
            'width_m.between' => 'Lebar denah harus lebih besar dari 0 dan tidak melebihi 999.999,999 meter.',
            'height_m.between' => 'Tinggi denah harus lebih besar dari 0 dan tidak melebihi 999.999,999 meter.',
        ];
    }
}
