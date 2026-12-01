<?php

namespace App\Http\Requests\Admin;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEventRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:10000'],
            'category' => ['required', 'string', 'max:80'],
            'organizer' => ['required', 'string', 'max:150'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at', 'before:2100-01-01'],
            'location' => ['required', 'string', 'max:255'],
            'building_id' => ['nullable', 'integer', Rule::exists('buildings', 'id')->whereNull('deleted_at')],
            'poster' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=4096,max_height=4096'],
            'information_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'status' => ['required', Rule::in(array_keys(Event::STATUSES))],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'nama kegiatan', 'description' => 'deskripsi', 'category' => 'kategori',
            'organizer' => 'penyelenggara', 'starts_at' => 'waktu mulai', 'ends_at' => 'waktu selesai',
            'location' => 'lokasi', 'building_id' => 'gedung terkait', 'poster' => 'poster',
            'information_url' => 'tautan pendaftaran atau informasi', 'status' => 'status publikasi',
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Kolom :attribute wajib diisi.',
            '*.string' => 'Kolom :attribute harus berupa teks.',
            '*.max' => 'Kolom :attribute maksimal :max karakter.',
            '*.date_format' => 'Masukkan tanggal dan jam yang valid untuk :attribute.',
            'starts_at.after_or_equal' => 'Waktu mulai paling awal 1 Januari 2000.',
            '*.before' => 'Kolom :attribute harus sebelum 1 Januari 2100.',
            'ends_at.after' => 'Waktu selesai harus sesudah waktu mulai.',
            'building_id.integer' => 'Pilihan gedung tidak valid.',
            'building_id.exists' => 'Gedung yang dipilih sudah tidak tersedia.',
            'poster.file' => 'Poster harus berupa berkas.',
            'poster.uploaded' => 'Poster gagal diunggah. Periksa ukuran berkas.',
            'poster.image' => 'Poster harus berupa gambar.',
            'poster.mimes' => 'Gunakan poster dalam format JPEG, PNG, atau WebP.',
            'poster.max' => 'Ukuran poster maksimal 4 MB.',
            'poster.dimensions' => 'Lebar dan tinggi poster masing-masing maksimal 4.096 piksel.',
            'information_url.url' => 'Masukkan tautan lengkap yang diawali http:// atau https://.',
            'status.in' => 'Pilih status Draf atau Terbit.',
        ];
    }
}
