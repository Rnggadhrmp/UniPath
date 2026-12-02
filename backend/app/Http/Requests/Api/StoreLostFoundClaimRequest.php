<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class StoreLostFoundClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user !== null && $user->is_active && in_array($user->role, ['student', 'lecturer'], true);
    }

    public function rules(): array
    {
        return [
            'evidence_description' => ['required', 'string', 'min:20', 'max:3000'],
            'evidence_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096'],
        ];
    }

    public function attributes(): array
    {
        return ['evidence_description' => 'keterangan bukti kepemilikan', 'evidence_photo' => 'foto bukti kepemilikan'];
    }

    public function messages(): array
    {
        return [
            'evidence_description.required' => 'Jelaskan bukti kepemilikan yang dapat diverifikasi.',
            'evidence_description.min' => 'Keterangan bukti minimal 20 karakter.',
            'evidence_description.max' => 'Keterangan bukti maksimal 3.000 karakter.',
            'evidence_photo.image' => 'Bukti harus berupa gambar.',
            'evidence_photo.mimes' => 'Gunakan foto JPG, PNG, atau WebP.',
            'evidence_photo.max' => 'Ukuran foto bukti maksimal 5 MB.',
            'evidence_photo.dimensions' => 'Dimensi foto bukti maksimal 4.096 × 4.096 piksel.',
        ];
    }
}
