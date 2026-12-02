<?php

namespace App\Http\Requests\Api;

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
        return [
            'type' => ['required', Rule::in(array_keys(LostFoundItem::TYPES))],
            'category' => ['required', Rule::in(array_keys(LostFoundItem::CATEGORIES))],
            'title' => ['required', 'string', 'min:4', 'max:160'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'location_description' => ['required', 'string', 'min:3', 'max:255'],
            'incident_date' => ['required', 'date_format:Y-m-d'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $date = $this->input('incident_date');
            if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
                && $date > now('Asia/Jakarta')->toDateString()) {
                $validator->errors()->add('incident_date', 'Tanggal kejadian tidak boleh di masa mendatang.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'type' => 'jenis laporan', 'category' => 'kategori barang', 'title' => 'nama barang',
            'description' => 'deskripsi barang', 'location_description' => 'perkiraan lokasi',
            'incident_date' => 'tanggal kejadian', 'photo' => 'foto barang',
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Kolom :attribute wajib diisi.',
            '*.in' => 'Pilihan :attribute tidak tersedia.',
            '*.min' => 'Kolom :attribute terlalu singkat.',
            '*.max' => 'Kolom :attribute melampaui batas yang diizinkan.',
            '*.date_format' => 'Gunakan format tanggal YYYY-MM-DD.',
            'photo.image' => 'Foto barang harus berupa gambar.',
            'photo.mimes' => 'Gunakan foto JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
            'photo.dimensions' => 'Dimensi foto maksimal 4.096 × 4.096 piksel.',
        ];
    }
}
