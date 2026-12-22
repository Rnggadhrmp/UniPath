<?php

namespace App\Services;

use App\Models\Room;
use App\Models\ScheduleException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class ClassroomFinder
{
    public const DAYS = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public static function inventory(): Builder
    {
        return Room::query()->where('room_type', 'classroom')->whereHas('floor.building',
            fn ($building) => $building->whereRaw('UPPER(code) NOT LIKE ?', ['SIM-%']));
    }

    public static function overlaps(string $start, string $end, string $otherStart, string $otherEnd): bool
    {
        return substr($start.':00', 0, 8) < substr($otherEnd.':00', 0, 8)
            && substr($otherStart.':00', 0, 8) < substr($end.':00', 0, 8);
    }

    public static function eligible(): Builder
    {
        return self::inventory()->with('floor.building')->where('is_active', true)
            ->where('operational_status', 'open')->whereHas('floor', fn ($q) => $q->where('is_active', true))
            ->whereHas('floor.building', fn ($q) => $q->publicNavigationReady());
    }

    public function withoutConflicts(Builder $rooms, array $input): Builder
    {
        $date = $input['date'];
        $start = CarbonImmutable::parse($date.' '.$input['start_time'], 'Asia/Jakarta');
        $end = CarbonImmutable::parse($date.' '.$input['end_time'], 'Asia/Jakarta');
        $period = fn ($q) => $q->where('start_date', '<=', $date)->where('end_date', '>=', $date);
        $schedules = fn ($q) => $q->where('is_active', true)->whereHas('academicPeriod', $period);
        $replacementRooms = ScheduleException::query()
            ->join('class_schedules', 'class_schedules.id', '=', 'schedule_exceptions.class_schedule_id')
            ->selectRaw('COALESCE(replacement_room_id, '.\Illuminate\Support\Facades\DB::connection()->getQueryGrammar()->wrap('class_schedules.room_id').')')
            ->where('action', 'replace')->where('replacement_date', $date)
            ->where('class_schedules.is_active', true)
            ->where('replacement_start_time', '<', $input['end_time'])->where('replacement_end_time', '>', $input['start_time']);
        $interval = fn ($q) => $q->where('starts_at', '<', $end->utc())->where('ends_at', '>', $start->utc());
        return $rooms->whereNotIn('id', $replacementRooms)
            ->whereDoesntHave('classSchedules', function ($q) use ($schedules, $start, $input, $date) {
                $schedules($q)->where('day_of_week', $start->dayOfWeekIso)
                    ->where('start_time', '<', $input['end_time'])->where('end_time', '>', $input['start_time'])
                    ->whereDoesntHave('exceptions', fn ($e) => $e->where('occurrence_date', $date)->whereIn('action', ['cancel', 'replace']));
            })->whereDoesntHave('reservations', fn ($q) => $interval($q)->where('status', 'confirmed'))
            ->whereDoesntHave('closures', fn ($q) => $interval($q)->where('is_active', true));
    }

    public function search(array $input): array
    {
        $date = $input['date'];
        $start = CarbonImmutable::parse($date.' '.$input['start_time'], 'Asia/Jakarta');
        $end = CarbonImmutable::parse($date.' '.$input['end_time'], 'Asia/Jakarta');
        $period = fn ($q) => $q->where('start_date', '<=', $date)->where('end_date', '>=', $date);
        $schedules = fn ($q) => $q->where('is_active', true)->whereHas('academicPeriod', $period);
        $rooms = self::eligible()
            ->when($input['building_id'] ?? null, fn ($q, $id) => $q->whereHas('floor', fn ($f) => $f->where('building_id', $id)))
            ->when($input['min_capacity'] ?? null, fn ($q, $min) => $q->where('capacity', '>=', $min));
        $eligible = (clone $rooms)->count();
        $covered = $rooms->whereHas('classSchedules', $schedules);
        $coveredCount = (clone $covered)->count();
        $results = $this->withoutConflicts($covered, $input)
            ->orderBy('name')->orderBy('id')->get()->map(fn ($room) => [
                'id' => $room->id, 'name' => $room->name, 'code' => $room->code,
                'building' => $room->floor->building->name, 'floor' => $room->floor->label,
                'status' => 'Tidak ada jadwal tercatat pada rentang ini',
            ]);
        $message = match (true) {
            $eligible === 0 => 'Belum ada ruang kelas publik yang memenuhi filter.',
            $coveredCount === 0 => 'Data jadwal untuk periode ini belum tersedia.',
            $results->isEmpty() => 'Tidak ada kandidat bebas bentrok pada ruang yang memiliki data jadwal.',
            default => 'Hasil berdasarkan jadwal tercatat. Kondisi fisik ruangan perlu diperiksa.',
        };
        return ['data' => $results, 'message' => $message, 'timezone' => 'Asia/Jakarta',
            'coverage' => ['eligible' => $eligible, 'with_schedule' => $coveredCount, 'completeness_verified' => false]];
    }
}
