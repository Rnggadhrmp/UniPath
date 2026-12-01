<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReservationWorkflow
{
    public const LABELS = ['pending'=>'Diajukan', 'reviewing'=>'Ditinjau', 'confirmed'=>'Disetujui', 'rejected'=>'Ditolak', 'cancelled'=>'Dibatalkan'];
    public const PURPOSES = ['study_group'=>'Belajar kelompok', 'meeting'=>'Pertemuan', 'academic'=>'Kegiatan akademik'];

    public static function next(string $status): array
    {
        return match ($status) {
            'pending' => ['reviewing', 'cancelled'],
            'reviewing' => ['confirmed', 'rejected'],
            default => [],
        };
    }

    public function submit(User $user, array $data): Reservation
    {
        return DB::transaction(function () use ($user, $data) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            $start = CarbonImmutable::parse($data['date'].' '.$data['start_time'], 'Asia/Jakarta');
            $end = CarbonImmutable::parse($data['date'].' '.$data['end_time'], 'Asia/Jakarta');
            $this->check($room, $user->id, $start, $end, $data['purpose'], $data['participant_count']);
            $record = Reservation::create([
                'room_id'=>$room->id, 'user_id'=>$user->id, 'purpose'=>$data['purpose'],
                'participant_count'=>$data['participant_count'], 'status'=>'pending',
                'starts_at'=>$start->utc(), 'ends_at'=>$end->utc(),
            ]);
            $this->record($record, $user, null, false);
            return $record;
        });
    }

    public function transition(Reservation $reservation, User $actor, string $target, ?string $reason, bool $ack): Reservation
    {
        return DB::transaction(function () use ($reservation, $actor, $target, $reason, $ack) {
            User::whereKey($reservation->user_id)->lockForUpdate()->firstOrFail();
            $room = Room::withTrashed()->whereKey($reservation->room_id)->lockForUpdate()->firstOrFail();
            $current = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if (!in_array($target, self::next($current->status), true)) {
                throw ValidationException::withMessages(['status'=>'Status sudah berubah atau tindakan tidak diizinkan.']);
            }
            if ($target === 'cancelled') {
                abort_unless($actor->id == $current->user_id, 404);
                $current->cancelled_at = now();
                $current->cancelled_by_user_id = $actor->id;
                $current->cancellation_reason = $reason;
            } else {
                abort_if($actor->id == $current->user_id, 403);
            }
            if ($target === 'confirmed') {
                if (!$ack) {
                    throw ValidationException::withMessages(['coverage'=>'Konfirmasikan keterbatasan cakupan jadwal.']);
                }
                $this->check($room, $current->user_id, $current->starts_at->toImmutable()->setTimezone('Asia/Jakarta'),
                    $current->ends_at->toImmutable()->setTimezone('Asia/Jakarta'), $current->purpose, $current->participant_count);
            }
            $current->status = $target;
            $current->save();
            $decision = $this->record($current, $actor, $reason, $ack && $target === 'confirmed');
            InAppNotifications::record($current->user_id, 'reservation', (string) $current->id, $decision, $target);
            return $current;
        });
    }

    public function options(Room $room, CarbonImmutable $day): ?array
    {
        $policy = $room->policy;
        $hours = $room->floor?->building?->operating_hours_json[$day->dayOfWeekIso] ?? null;
        if (!$policy?->reservable
            || $policy->max_duration_minutes === null || $policy->advance_days === null || $policy->buffer_minutes === null
            || $policy->max_active_per_user === null || !isset($hours['open'], $hours['close'])
            || !is_string($hours['open']) || !is_string($hours['close'])
            || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $hours['open'])
            || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $hours['close'])) {
            return null;
        }
        $purposes = array_intersect_key(self::PURPOSES, array_flip($policy->allowed_purposes ?? []));
        if (!$purposes || $room->capacity < 1 || $policy->max_duration_minutes < 1 || $policy->max_active_per_user < 1
            || $hours['open'] >= $hours['close'] || $day->startOfDay()->gt(now('Asia/Jakarta')->startOfDay()->addDays($policy->advance_days))) {
            return null;
        }
        return ['id'=>(string)$room->id, 'name'=>$room->name, 'code'=>$room->code, 'building'=>$room->floor->building->name,
            'capacity'=>$room->capacity, 'purposes'=>$purposes, 'hours'=>$hours];
    }

    private function check(Room $room, int $owner, CarbonImmutable $start, CarbonImmutable $end, string $purpose, int $count): void
    {
        $fail = static fn ($message) => throw ValidationException::withMessages(['reservation'=>$message]);
        if ($start->isPast() || $end <= $start || !$start->isSameDay($end)) {
            $fail('Pilih rentang mendatang pada hari yang sama dalam WIB.');
        }
        $policy = $room->policy;
        $options = $this->options($room, $start);
        if (!$options || !isset($options['purposes'][$purpose])) {
            $fail('Kebijakan ruang atau jam operasional belum mengizinkan pengajuan ini.');
        }
        $hours = $options['hours'];
        if ($room->capacity === null || $count > $room->capacity || $start->format('H:i') < $hours['open']
            || $end->format('H:i') > $hours['close'] || $start->diffInMinutes($end) > $policy->max_duration_minutes
            || $start->startOfDay()->gt(now('Asia/Jakarta')->startOfDay()->addDays($policy->advance_days))) {
            $fail('Periksa kapasitas, durasi, tanggal, dan jam operasional ruang.');
        }
        if (Reservation::where('user_id',$owner)->where('status','confirmed')->where('ends_at','>',now('UTC'))->count() >= $policy->max_active_per_user) {
            $fail('Batas reservasi aktif pemohon sudah tercapai.');
        }
        $from = $start->subMinutes($policy->buffer_minutes);
        $until = $end->addMinutes($policy->buffer_minutes);
        if (!$from->isSameDay($start) || !$until->isSameDay($start)) {
            $fail('Rentang beserta jeda ruang harus berada dalam hari operasional yang sama.');
        }
        $free = app(ClassroomFinder::class)->withoutConflicts(ClassroomFinder::eligible()->whereKey($room->id), [
            'date'=>$start->toDateString(), 'start_time'=>$from->format('H:i'), 'end_time'=>$until->format('H:i'),
        ])->exists();
        if (!$free) {
            $fail('Ruang tidak memenuhi syarat atau berbenturan dengan jadwal, reservasi disetujui, atau penutupan.');
        }
    }

    private function record(Reservation $reservation, User $actor, ?string $reason, bool $ack): int
    {
        return DB::table('reservation_decisions')->insertGetId(['reservation_id'=>$reservation->id, 'actor_id'=>$actor->id,
            'status'=>$reservation->status, 'reason'=>$reason, 'coverage_acknowledged'=>$ack, 'created_at'=>now()]);
    }
}
