<?php

namespace App\Http\Controllers\Admin;

use App\Models\{AcademicPeriod, CampusClass, ClassSchedule, LecturerProfile, ScheduleException, Subject};
use App\Services\ClassroomFinder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleController
{
    public function index(Request $request)
    {
        $filters = $request->validate(['room_id' => 'nullable|integer', 'building_id' => 'nullable|integer',
            'day_of_week' => 'nullable|integer|between:1,7', 'time' => 'nullable|date_format:H:i']);
        $rooms = ClassroomFinder::inventory()->with('floor.building')->orderBy('name')->get();
        $query = ClassSchedule::with(['room.floor.building', 'academicPeriod', 'subject'])
            ->whereIn('room_id', $rooms->modelKeys());
        foreach (['room_id', 'day_of_week'] as $key) {
            if (isset($filters[$key])) $query->where($key, $filters[$key]);
        }
        if (isset($filters['building_id'])) $query->whereHas('room.floor', fn ($q) => $q->where('building_id', $filters['building_id']));
        if (isset($filters['time'])) $query->where('start_time', '<=', $filters['time'])->where('end_time', '>', $filters['time']);
        $schedules = $query->orderBy('day_of_week')->orderBy('start_time')->orderBy('id')->paginate(20)->withQueryString();
        return view('admin.schedules.index', compact('rooms', 'schedules'));
    }

    public function create()
    {
        return $this->form(new ClassSchedule);
    }

    public function edit(ClassSchedule $schedule)
    {
        ClassroomFinder::inventory()->findOrFail($schedule->room_id);
        return $this->form($schedule);
    }

    private function form(ClassSchedule $schedule)
    {
        $rooms = ClassroomFinder::inventory()->with('floor.building')->orderBy('name')->get();
        $options = [
            'room_id' => ['Ruangan', $rooms->mapWithKeys(fn ($r) => [$r->id => $r->floor->building->name.' · '.$r->floor->label.' · '.$r->name])],
            'day_of_week' => ['Hari', ClassroomFinder::DAYS],
            'academic_period_id' => ['Periode akademik', AcademicPeriod::orderByDesc('start_date')->pluck('name', 'id')],
            'subject_id' => ['Mata kuliah', Subject::orderBy('name')->pluck('name', 'id')],
            'class_id' => ['Rombongan belajar', CampusClass::orderBy('name')->pluck('name', 'id')],
            'lecturer_profile_id' => ['Dosen', LecturerProfile::with('user')->get()->filter(fn ($p) => $p->user)->mapWithKeys(fn ($p) => [$p->id => $p->user->name])],
        ];
        return view('admin.schedules.form', compact('schedule', 'options'));
    }

    public function store(Request $request)
    {
        return $this->save($request, new ClassSchedule);
    }

    public function update(Request $request, ClassSchedule $schedule)
    {
        return $this->save($request, $schedule);
    }

    private function save(Request $request, ClassSchedule $schedule)
    {
        $data = $request->validate([
            'room_id' => 'required|integer', 'academic_period_id' => 'required|integer|exists:academic_periods,id',
            'subject_id' => 'required|integer|exists:subjects,id,deleted_at,NULL',
            'class_id' => 'nullable|integer|exists:classes,id,deleted_at,NULL',
            'lecturer_profile_id' => 'nullable|integer|exists:lecturer_profiles,id',
            'day_of_week' => 'required|integer|between:1,7', 'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ], ['required' => 'Lengkapi bidang wajib.', 'integer' => 'Pilihan tidak sah.', 'exists' => 'Pilihan sudah tidak tersedia.',
            'between' => 'Pilih hari yang sah.', 'date_format' => 'Gunakan waktu dalam format jam dan menit.', 'after' => 'Waktu selesai harus setelah waktu mulai.']);
        DB::transaction(function () use ($schedule, $data) {
            $roomIds = array_unique(array_filter([$schedule->room_id, (int) $data['room_id']]));
            $locked = ClassroomFinder::inventory()->whereKey($roomIds)->orderBy('id')->lockForUpdate()->get();
            if ($locked->count() !== count($roomIds)) throw ValidationException::withMessages(['room_id' => 'Pilih ruang kelas dari inventaris kampus.']);
            if ($schedule->exists) {
                $current = ClassSchedule::lockForUpdate()->findOrFail($schedule->id);
                if ($current->room_id != $schedule->room_id || $current->exceptions()->exists()) {
                    throw ValidationException::withMessages(['room_id' => 'Jadwal berpindah ruangan atau memiliki pengecualian tanggal. Periksa kembali jadwal.']);
                }
                $schedule = $current;
            }
            $period = AcademicPeriod::findOrFail($data['academic_period_id']);
            $regular = ClassSchedule::where('room_id', $data['room_id'])->where('is_active', true)
                ->when($schedule->exists, fn ($q) => $q->where('id', '!=', $schedule->id))
                ->where('day_of_week', $data['day_of_week'])->where('start_time', '<', $data['end_time'])
                ->where('end_time', '>', $data['start_time'])->whereHas('academicPeriod', fn ($q) =>
                    $q->where('start_date', '<=', $period->end_date->toDateString())->where('end_date', '>=', $period->start_date->toDateString()));
            $replacement = ScheduleException::where('action', 'replace')->where(function ($q) use ($data) {
                $q->where('replacement_room_id', $data['room_id'])->orWhere(fn ($fallback) =>
                    $fallback->whereNull('replacement_room_id')->whereHas('classSchedule', fn ($s) => $s->where('room_id', $data['room_id'])));
            })
                ->whereHas('classSchedule', fn ($q) => $q->where('is_active', true))
                ->whereBetween('replacement_date', [$period->start_date->toDateString(), $period->end_date->toDateString()])
                ->get()->contains(fn ($e) => $e->replacement_date->dayOfWeekIso === (int) $data['day_of_week']
                    && ClassroomFinder::overlaps($data['start_time'], $data['end_time'], $e->replacement_start_time, $e->replacement_end_time));
            $conflict = $regular->with(['academicPeriod', 'exceptions'])->get()->contains(function ($other) use ($period, $data) {
                $first = max($period->start_date, $other->academicPeriod->start_date)->copy();
                $last = min($period->end_date, $other->academicPeriod->end_date);
                $first->addDays(((int) $data['day_of_week'] - $first->dayOfWeekIso + 7) % 7);
                $adjusted = $other->exceptions->whereIn('action', ['cancel', 'replace'])
                    ->mapWithKeys(fn ($e) => [$e->occurrence_date->toDateString() => true]);
                for ($date = $first; $date <= $last; $date->addWeek()) {
                    if (!$adjusted->has($date->toDateString())) return true;
                }
                return false;
            });
            if ($conflict || $replacement) throw ValidationException::withMessages(['start_time' => 'Waktu ini berbenturan dengan jadwal ruangan pada periode yang dipilih.']);
            $schedule->fill($data)->save();
        }, 3);
        return to_route('admin.schedules.index')->with('status', 'Jadwal ruangan disimpan.');
    }

    public function destroy(Request $request, ClassSchedule $schedule)
    {
        $request->validate(['confirm' => 'accepted'], ['accepted' => 'Centang konfirmasi penghapusan.']);
        DB::transaction(function () use ($schedule) {
            ClassroomFinder::inventory()->lockForUpdate()->findOrFail($schedule->room_id);
            $current = ClassSchedule::where('room_id', $schedule->room_id)->lockForUpdate()->findOrFail($schedule->id);
            if ($current->exceptions()->exists()) throw ValidationException::withMessages(['confirm' => 'Jadwal memiliki pengecualian tanggal dan harus dipertahankan.']);
            $current->delete();
        });
        return to_route('admin.schedules.index')->with('status', 'Jadwal dihapus.');
    }
}
