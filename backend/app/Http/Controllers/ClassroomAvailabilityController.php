<?php

namespace App\Http\Controllers;

use App\Services\ClassroomFinder;
use Illuminate\Http\Request;

class ClassroomAvailabilityController
{
    public function __invoke(Request $request, ClassroomFinder $finder)
    {
        $admin = $request->routeIs('admin.schedules.preview');
        $result = null;
        if (!$admin || $request->hasAny(['date', 'start_time', 'end_time'])) {
            $input = $request->validate([
                'date' => 'required|date_format:Y-m-d', 'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time', 'timezone' => 'sometimes|in:Asia/Jakarta',
                'building_id' => 'nullable|integer|min:1', 'min_capacity' => 'nullable|integer|min:1|max:65535',
            ], ['required' => 'Lengkapi tanggal dan kedua waktu.', 'date_format' => 'Format tanggal atau waktu tidak sesuai.',
                'after' => 'Waktu selesai harus setelah waktu mulai.', 'in' => 'Gunakan zona waktu Asia/Jakarta.',
                'integer' => 'Filter harus berupa bilangan bulat.', 'min' => 'Nilai filter minimal satu.', 'max' => 'Nilai filter terlalu besar.']);
            $result = $finder->search($input);
        }
        return $admin ? view('admin.schedules.preview', compact('result')) : response()->json($result);
    }
}
