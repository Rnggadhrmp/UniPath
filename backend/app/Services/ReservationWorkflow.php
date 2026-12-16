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
    public const LABELS = ['pending' => 'Diajukan', 'reviewing' => 'Ditinjau', 'confirmed' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'];

    public const PURPOSES = ['study_group' => 'Belajar kelompok', 'meeting' => 'Pertemuan', 'academic' => 'Kegiatan akademik'];

    public static function next(string $status): array
    {
        return match ($status) {
            'pending' => ['reviewing', 'cancelled'],
            'reviewing' => ['confirmed', 'rejected'],
            default => [],
        };
    }

    /** Recheck the academic actor under the same lock that serializes their booking requests. */
    public function submit(User $user, array $data, ?int $portalBaselineId = null, bool $mobile = false): Reservation
    {
        return DB::transaction(function () use ($user, $data, $portalBaselineId, $mobile) {
            $requester = User::whereKey($user->id)->lockForUpdate()->first();
            abort_unless($this->isActiveAcademic($requester), 403);
            abort_if($portalBaselineId !== null && $requester->role !== 'student', 403);

            $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            $start = CarbonImmutable::parse($data['date'].' '.$data['start_time'], 'Asia/Jakarta');
            $end = CarbonImmutable::parse($data['date'].' '.$data['end_time'], 'Asia/Jakarta');
            $mobileKey = $mobile ? ($data['request_id'] ?? null) : null;
            if ($mobile || $portalBaselineId !== null) {
                $matching = $requester->reservations()->where('room_id', $data['room_id'])
                    ->where('starts_at', $start->utc())->where('ends_at', $end->utc())
                    ->where('purpose', $data['purpose'])->where('participant_count', $data['participant_count']);
            }
            if ($mobileKey !== null) {
                $existing = $requester->reservations()->where('mobile_request_key', $mobileKey)->first();
                if ($existing) {
                    if (! (clone $matching)->whereKey($existing->id)->exists()) {
                        throw ValidationException::withMessages(['request_id' => 'ID pengajuan sudah digunakan untuk rincian reservasi lain.']);
                    }

                    return $existing;
                }
            }

            if ($mobile) {
                // The user lock serializes identical requests; the room lock precedes the first snapshot read.
                $duplicate = (clone $matching)->whereIn('status', ['pending', 'reviewing', 'confirmed'])
                    ->orderBy('id')->first();
                if ($duplicate) {
                    if ($mobileKey === null) {
                        return $duplicate;
                    }

                    throw ValidationException::withMessages(['reservation' => 'Pengajuan yang sama masih aktif. Lihat riwayat reservasi Anda.']);
                }
            }

            if ($portalBaselineId !== null) {
                // An identical request created after the form was issued is a replay, even after cancellation.
                $existing = (clone $matching)->where('id', '>', $portalBaselineId)->orderBy('id')->first();
                if ($existing) {
                    return $existing;
                }
                if ($matching->whereIn('status', ['pending', 'reviewing', 'confirmed'])->exists()) {
                    throw ValidationException::withMessages(['reservation' => 'Pengajuan yang sama masih aktif. Lihat riwayat reservasi Anda.']);
                }
            }

            $this->check($room, $requester->id, $start, $end, $data['purpose'], $data['participant_count']);
            $record = new Reservation([
                'room_id' => $room->id, 'user_id' => $requester->id, 'purpose' => $data['purpose'],
                'participant_count' => $data['participant_count'], 'status' => 'pending',
                'starts_at' => $start->utc(), 'ends_at' => $end->utc(),
            ]);
            if ($mobileKey !== null) {
                $record->mobile_request_key = $mobileKey;
            }
            $record->save();
            $this->record($record, $requester, null, false);

            return $record;
        });
    }

    public function transition(Reservation $reservation, User $actor, string $target, ?string $reason, bool $ack, bool $studentPortal = false): Reservation
    {
        return DB::transaction(function () use ($reservation, $actor, $target, $reason, $ack, $studentPortal) {
            // Lock both accounts in ID order before the room and reservation.
            $users = User::whereKey([$reservation->user_id, $actor->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $currentActor = $users->get($actor->id);
            abort_unless($currentActor?->is_active, 403);
            abort_if($studentPortal && ($target !== 'cancelled' || $currentActor->role !== 'student'), 403);
            abort_unless($users->has($reservation->user_id), 404);

            $room = Room::withTrashed()->whereKey($reservation->room_id)->lockForUpdate()->firstOrFail();
            $current = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            // Ownership and role must be checked against persisted state before evaluating transitions.
            if ($target === 'cancelled') {
                abort_unless($currentActor->id === (int) $current->user_id, 404);
                abort_unless($this->isActiveAcademic($currentActor), 403);
                if ($studentPortal && $current->status === 'cancelled') {
                    return $current;
                }
            } else {
                abort_unless($currentActor->role === 'admin' && $currentActor->id !== (int) $current->user_id, 403);
            }

            if (! in_array($target, self::next($current->status), true)) {
                throw ValidationException::withMessages(['status' => 'Status sudah berubah atau tindakan tidak diizinkan.']);
            }
            if ($target === 'cancelled') {
                $current->cancelled_at = now();
                $current->cancelled_by_user_id = $currentActor->id;
                $current->cancellation_reason = $reason;
            }
            if ($target === 'confirmed') {
                if (! $ack) {
                    throw ValidationException::withMessages(['coverage' => 'Konfirmasikan keterbatasan cakupan jadwal.']);
                }
                $this->check($room, $current->user_id, $current->starts_at->toImmutable()->setTimezone('Asia/Jakarta'),
                    $current->ends_at->toImmutable()->setTimezone('Asia/Jakarta'), $current->purpose, $current->participant_count);
            }
            $current->status = $target;
            $current->save();
            $decision = $this->record($current, $currentActor, $reason, $ack && $target === 'confirmed');
            InAppNotifications::record($current->user_id, 'reservation', (string) $current->id, $decision, $target);

            return $current;
        });
    }

    private function isActiveAcademic(?User $user): bool
    {
        return $user?->is_active && in_array($user->role, ['student', 'lecturer'], true);
    }

    public function options(Room $room, CarbonImmutable $day): ?array
    {
        $policy = $room->policy;
        $hours = $room->floor?->building?->operating_hours_json[$day->dayOfWeekIso] ?? null;
        if (! $policy?->reservable
            || $policy->max_duration_minutes === null || $policy->advance_days === null || $policy->buffer_minutes === null
            || $policy->max_active_per_user === null || ! isset($hours['open'], $hours['close'])
            || ! is_string($hours['open']) || ! is_string($hours['close'])
            || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $hours['open'])
            || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $hours['close'])) {
            return null;
        }
        $purposes = array_intersect_key(self::PURPOSES, array_flip($policy->allowed_purposes ?? []));
        if (! $purposes || $room->capacity < 1 || $policy->max_duration_minutes < 1 || $policy->max_active_per_user < 1
            || $hours['open'] >= $hours['close'] || $day->startOfDay()->gt(now('Asia/Jakarta')->startOfDay()->addDays($policy->advance_days))) {
            return null;
        }

        return ['id' => (string) $room->id, 'name' => $room->name, 'code' => $room->code, 'building' => $room->floor->building->name,
            'capacity' => $room->capacity, 'purposes' => $purposes, 'hours' => $hours];
    }

    private function check(Room $room, int $owner, CarbonImmutable $start, CarbonImmutable $end, string $purpose, int $count): void
    {
        $fail = static fn ($message) => throw ValidationException::withMessages(['reservation' => $message]);
        if ($start->isPast() || $end <= $start || ! $start->isSameDay($end)) {
            $fail('Pilih rentang mendatang pada hari yang sama dalam WIB.');
        }
        $policy = $room->policy;
        $options = $this->options($room, $start);
        if (! $options || ! isset($options['purposes'][$purpose])) {
            $fail('Kebijakan ruang atau jam operasional belum mengizinkan pengajuan ini.');
        }
        $hours = $options['hours'];
        if ($room->capacity === null || $count > $room->capacity || $start->format('H:i') < $hours['open']
            || $end->format('H:i') > $hours['close'] || $start->diffInMinutes($end) > $policy->max_duration_minutes
            || $start->startOfDay()->gt(now('Asia/Jakarta')->startOfDay()->addDays($policy->advance_days))) {
            $fail('Periksa kapasitas, durasi, tanggal, dan jam operasional ruang.');
        }
        if (Reservation::where('user_id', $owner)->where('status', 'confirmed')->where('ends_at', '>', now('UTC'))->count() >= $policy->max_active_per_user) {
            $fail('Batas reservasi aktif pemohon sudah tercapai.');
        }
        $from = $start->subMinutes($policy->buffer_minutes);
        $until = $end->addMinutes($policy->buffer_minutes);
        if (! $from->isSameDay($start) || ! $until->isSameDay($start)) {
            $fail('Rentang beserta jeda ruang harus berada dalam hari operasional yang sama.');
        }
        $free = app(ClassroomFinder::class)->withoutConflicts(ClassroomFinder::eligible()->whereKey($room->id), [
            'date' => $start->toDateString(), 'start_time' => $from->format('H:i'), 'end_time' => $until->format('H:i'),
        ])->exists();
        if (! $free) {
            $fail('Ruang tidak memenuhi syarat atau berbenturan dengan jadwal, reservasi disetujui, atau penutupan.');
        }
    }

    private function record(Reservation $reservation, User $actor, ?string $reason, bool $ack): int
    {
        return DB::table('reservation_decisions')->insertGetId(['reservation_id' => $reservation->id, 'actor_id' => $actor->id,
            'status' => $reservation->status, 'reason' => $reason, 'coverage_acknowledged' => $ack, 'created_at' => now()]);
    }
}
