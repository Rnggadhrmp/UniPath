<?php

namespace App\Http\Requests;

final class ClassroomAvailabilityFilters
{
    public const RULES = [
        'date' => 'required|date_format:Y-m-d',
        'start_time' => 'required|date_format:H:i',
        'end_time' => 'required|date_format:H:i|after:start_time',
        'timezone' => 'sometimes|in:Asia/Jakarta',
        'building_id' => 'nullable|integer|min:1',
        'min_capacity' => 'nullable|integer|min:1|max:65535',
    ];

    public const MESSAGES = [
        'required' => 'Lengkapi tanggal dan kedua waktu.',
        'date_format' => 'Format tanggal atau waktu tidak sesuai.',
        'after' => 'Waktu selesai harus setelah waktu mulai.',
        'in' => 'Gunakan zona waktu Asia/Jakarta.',
        'integer' => 'Filter harus berupa bilangan bulat.',
        'min' => 'Nilai filter minimal satu.',
        'max' => 'Nilai filter terlalu besar.',
    ];
}
