<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureStudentPortalSession;
use App\Http\Requests\ClassroomAvailabilityFilters;
use App\Services\CampusAssistant;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

final class CampusAssistantController extends Controller
{
    public function index(Request $request): Response
    {
        $tool = $request->query('mode');

        return $this->page($request, is_string($tool) && isset(CampusAssistant::TOOLS[$tool]) ? $tool : 'lokasi');
    }

    public function search(Request $request, CampusAssistant $assistant, string $tool): Response
    {
        $rules = match ($tool) {
            'lokasi' => ['q' => 'required|string|min:2|max:80'],
            'agenda' => ['q' => 'nullable|string|min:2|max:80', 'date' => 'nullable|date_format:Y-m-d'],
            'ruang' => [
                'date' => ClassroomAvailabilityFilters::RULES['date'],
                'start_time' => ClassroomAvailabilityFilters::RULES['start_time'],
                'end_time' => 'nullable|required_without:duration|prohibits:duration|date_format:H:i|after:start_time',
                'duration' => 'nullable|integer|min:1|max:1439',
                'min_capacity' => 'required|integer|min:1|max:65535',
            ],
        };
        $input = $request->except('_token');
        $validator = Validator::make($input, $rules, [
            'q.required' => 'Masukkan nama atau kode lokasi.',
            'q.min' => 'Gunakan setidaknya dua karakter.',
            'q.max' => 'Gunakan paling banyak 80 karakter.',
            'end_time.required_without' => 'Isi jam selesai atau durasi.',
            'end_time.prohibits' => 'Pilih jam selesai atau durasi saja.',
            'min_capacity.required' => 'Masukkan jumlah peserta.',
        ] + ClassroomAvailabilityFilters::MESSAGES);
        $validator->after(function ($validator) use ($input, $rules, $tool): void {
            if (array_diff_key($input, $rules) !== []) {
                $validator->errors()->add('search', 'Permintaan memuat parameter yang tidak didukung.');
            }
            if ($tool === 'ruang' && $validator->errors()->isEmpty() && isset($input['duration'])) {
                $start = CarbonImmutable::parse($input['date'].' '.$input['start_time'], 'Asia/Jakarta');
                if (! $start->isSameDay($start->addMinutes((int) $input['duration']))) {
                    $validator->errors()->add('duration', 'Waktu selesai harus pada hari yang sama dalam WIB.');
                }
            }
        });

        $values = array_filter(array_intersect_key($input, $rules), 'is_scalar');
        if ($validator->fails()) {
            return $this->page($request, $tool, $values, errors: $validator->errors()->all(), status: 422);
        }

        $filters = $validator->validated();
        if ($tool === 'ruang') {
            if (isset($filters['duration'])) {
                $filters['end_time'] = CarbonImmutable::parse($filters['date'].' '.$filters['start_time'], 'Asia/Jakarta')
                    ->addMinutes((int) $filters['duration'])->format('H:i');
            }
            unset($filters['duration']);
        }

        try {
            return $this->page($request, $tool, $values, $assistant->search($tool, $filters));
        } catch (QueryException $exception) {
            report($exception);

            return $this->page($request, $tool, $values, errors: ['Data kampus sedang tidak dapat diakses. Silakan coba lagi.'], status: 503);
        }
    }

    private function page(Request $request, string $tool, array $values = [], ?array $result = null, array $errors = [], int $status = 200): Response
    {
        return response()->view('portal.assistant.index', [
            'tool' => $tool,
            'tools' => CampusAssistant::TOOLS,
            'values' => $values,
            'result' => $result,
            'searchErrors' => $errors,
            'canSearchRooms' => EnsureStudentPortalSession::marked($request) && EnsureStudentPortalSession::activeStudent($request),
        ], $status)->header('Cache-Control', 'private, no-store');
    }
}
