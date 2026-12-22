<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration as Participant;
use App\Models\EventRegistrationSetting as Settings;
use App\Models\User;
use App\Services\EventModeration as Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventParticipation
{
    private function notify(User $actor, Participant $p, ?string $key = null): void
    {
        $id = Log::audit($actor, $p->status, $p->event_id, null, $p->id, $key);
        InAppNotifications::record($p->student_id, 'event_reg', $p->public_id, $id, $p->status);
    }

    public function change(User $actor, string $uuid, string $key, bool $cancel = false): Participant
    {
        abort_unless($actor->role === 'student' && $actor->is_active && ! $actor->trashed(), 403);

        return DB::transaction(function () use ($actor, $uuid, $key, $cancel) {
            $query = Event::query();
            if ($cancel) {
                $query->whereKey($actor->eventRegistrations()->where('public_id', $uuid)->firstOrFail()->event_id);
            } else {
                $query->where('public_id', $uuid);
            }
            $e = $query->lockForUpdate()->firstOrFail();
            $s = Settings::whereKey($e->id)->lockForUpdate()->firstOrFail();
            $p = $actor->eventRegistrations()->where('event_id', $e->id)->lockForUpdate()->first();
            $action = $cancel ? 'cancelled_by_student' : 'registered';
            $old = DB::table('event_activity_log')->where(['actor_id' => $actor->id, 'request_id' => $key])->lockForUpdate()->first();
            if ($old) {
                Log::ensure($p && $old->registration_id === $p->id && $old->action === $action, 'Kode permintaan telah dipakai.');

                return $p;
            }
            Log::ensure($e->status === 'published' && ! $s->cancelled_at && $s->mode === 'internal', 'Pendaftaran tidak tersedia.');
            if ($p?->status === $action) {
                Log::audit($actor, $action, $e->id, null, $p->id, $key, ['noop' => true]);

                return $p;
            }
            Log::ensure($s->windowOpen() && $e->starts_at->isFuture(), 'Pendaftaran belum dibuka atau sudah berakhir.');
            if ($cancel) {
                Log::ensure($s->allow_cancel && $p?->status === 'registered', 'Pembatalan tidak diizinkan.');
                $p->cancelled_at = now();
            } else {
                Log::ensure(! $p || ($s->allow_cancel && $p->status === 'cancelled_by_student'), 'Tidak dapat mendaftar kembali.');
                Log::ensure($s->active()->count() < $s->quota, 'Kuota peserta sudah penuh.');
                $p ??= new Participant(['event_id' => $e->id, 'student_id' => $actor->id, 'public_id' => (string) Str::uuid()]);
                $p->registered_at = now();
                $p->cancelled_at = null;
            }
            $p->status = $action;
            $p->save();
            $this->notify($actor, $p, $key);

            return $p;
        }, 3);
    }

    public function manage(User $admin, string $uuid, ?int $quota, string $reason): void
    {
        abort_unless($admin->role === 'admin' && $admin->is_active && ! $admin->trashed(), 403);
        DB::transaction(function () use ($admin, $uuid, $quota, $reason) {
            $e = Event::where('public_id', $uuid)->lockForUpdate()->firstOrFail();
            $s = Settings::whereKey($e->id)->lockForUpdate()->firstOrFail();
            if (! $quota && $s->cancelled_at) {
                return;
            }
            Log::ensure(! $s->cancelled_at && $e->ends_at->isFuture(), 'Kegiatan sudah berakhir atau dibatalkan.');
            if ($quota) {
                Log::ensure($s->mode === 'internal' && $s->closes_at->isFuture() && $quota >= $s->active()->count(), 'Kuota tidak boleh di bawah jumlah peserta atau diubah setelah penutupan.');
                if ($quota === $s->quota) {
                    return;
                }
                Log::audit($admin, 'quota', $e->id, context: ['before' => $s->quota, 'after' => $quota, 'reason' => $reason]);
                $s->quota = $quota;
                $s->save();

                return;
            }
            $s->update(['cancelled_at' => now(), 'cancelled_by' => $admin->id, 'cancellation_reason' => $reason]);
            $e->update(['status' => 'draft']);
            Log::audit($admin, 'event_cancelled', $e->id);
            $s->active()->lockForUpdate()->chunkById(100, function ($rows) use ($admin) {
                foreach ($rows as $p) {
                    $p->update(['status' => 'cancelled_by_event', 'cancelled_at' => now()]);
                    $this->notify($admin, $p);
                }
            });
        }, 3);
    }

    public static function present(Participant $p): array
    {
        $e = $p->event;
        $s = Settings::findOrFail($e->id);

        return ['id' => $p->public_id, 'event_id' => $e->public_id, 'title' => $e->title, 'location' => $e->location, 'starts_at' => $e->starts_at->toIso8601String(), 'ends_at' => $e->ends_at->toIso8601String(), 'status' => $p->status, 'label' => Participant::LABEL[$p->status], 'registered_at' => $p->registered_at->toIso8601String(), 'cancelled_at' => $p->cancelled_at?->toIso8601String(), 'reason' => $s->cancellation_reason, 'can_cancel' => $p->status === 'registered' && $s->allow_cancel && $s->windowOpen(), 'can_register' => $p->status === 'cancelled_by_student' && $s->allow_cancel && $s->windowOpen() && $s->active()->count() < $s->quota];
    }
}
