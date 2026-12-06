<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBuildingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->role === 'admin';
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:65535'],
            'latitude' => ['present', 'nullable', 'required_with:longitude', 'numeric', 'decimal:0,7', 'between:-90,90'],
            'longitude' => ['present', 'nullable', 'required_with:latitude', 'numeric', 'decimal:0,7', 'between:-180,180'],
        ];

        if ($this->isMethod('post')) {
            $rules['code'] = [
                'required',
                'string',
                'max:30',
                'regex:/\A[A-Z0-9]+(?:-[A-Z0-9]+)*\z/',
                Rule::unique('buildings', 'code'),
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama gedung',
            'code' => 'kode gedung',
            'description' => 'deskripsi',
            'latitude' => 'latitude',
            'longitude' => 'longitude',
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Kolom :attribute wajib diisi.',
            'code.regex' => 'Gunakan huruf kapital, angka, dan tanda hubung tanpa spasi.',
            'code.unique' => 'Kode gedung sudah digunakan.',
            'latitude.required_with' => 'Latitude dan longitude harus diisi sebagai pasangan.',
            'longitude.required_with' => 'Latitude dan longitude harus diisi sebagai pasangan.',
            'latitude.decimal' => 'Latitude boleh memiliki paling banyak 7 angka desimal.',
            'longitude.decimal' => 'Longitude boleh memiliki paling banyak 7 angka desimal.',
            'latitude.between' => 'Latitude harus berada antara -90 dan 90.',
            'longitude.between' => 'Longitude harus berada antara -180 dan 180.',
        ];
    }
}
