<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\LostFoundItemText;
use App\Models\LostFoundItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreLostFoundItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->is_active && in_array($user->role, ['student', 'lecturer'], true);
    }

    public function rules(): array
    {
        return ['type' => ['required', Rule::in(array_keys(LostFoundItem::TYPES))]] + LostFoundItemText::rules() + \App\Services\LostFoundMedia::rules() + [
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(fn (Validator $validator) => LostFoundItemText::checkIncidentDate($validator, $this->input('incident_date')));
    }

    public function attributes(): array
    {
        return ['type' => 'jenis laporan'] + LostFoundItemText::attributes() + ['photo' => 'foto barang'];
    }

    public function messages(): array
    {
        return LostFoundItemText::messages() + [
            'photo.image' => 'Foto barang harus berupa gambar.',
            'photo.mimes' => 'Gunakan foto JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
            'photo.dimensions' => 'Dimensi foto maksimal 4.096 × 4.096 piksel.',
        ];
    }
}
