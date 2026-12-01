<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class LocationSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['required', 'string', 'min:2', 'max:120'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'type' => ['sometimes', 'in:building,room'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.required' => 'Masukkan kata kunci.',
            'q.string' => 'Kata kunci harus berupa teks.',
            'q.min' => 'Masukkan minimal dua karakter.',
            'q.max' => 'Kata kunci maksimal 120 karakter.',
            'type.in' => 'Jenis lokasi tidak tersedia.',
        ];
    }
}
