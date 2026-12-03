<?php

namespace App\Http\Requests;

use App\Models\LostFoundItem;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class LostFoundItemText
{
    /** The shared text contract also defines the fields accepted by the portal. */
    public static function rules(): array
    {
        return [
            'category' => ['required', Rule::in(array_keys(LostFoundItem::CATEGORIES))],
            'title' => ['required', 'string', 'min:4', 'max:160'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'location_description' => ['required', 'string', 'min:3', 'max:255'],
            'incident_date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /** Incident dates describe the local calendar day even when application timestamps use UTC. */
    public static function checkIncidentDate(Validator $validator, mixed $date): void
    {
        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
            && $date > now('Asia/Jakarta')->toDateString()) {
            $validator->errors()->add('incident_date', 'Tanggal kejadian tidak boleh di masa mendatang.');
        }
    }

    public static function attributes(): array
    {
        return [
            'category' => 'kategori barang', 'title' => 'nama barang',
            'description' => 'deskripsi barang', 'location_description' => 'perkiraan lokasi',
            'incident_date' => 'tanggal kejadian',
        ];
    }

    public static function messages(): array
    {
        return [
            '*.required' => 'Kolom :attribute wajib diisi.',
            '*.in' => 'Pilihan :attribute tidak tersedia.',
            '*.min' => 'Kolom :attribute terlalu singkat.',
            '*.max' => 'Kolom :attribute melampaui batas yang diizinkan.',
            '*.date_format' => 'Gunakan format tanggal YYYY-MM-DD.',
        ];
    }
}
