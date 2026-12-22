<?php

namespace App\Services;

use App\Http\Requests\SubmitEvent;
use App\Models\Event;
use App\Models\EventRegistrationSetting;
use App\Models\EventSubmission;
use App\Models\User;
use App\Support\PublicEventPoster;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class EventModeration
{
    public static function audit(User $actor, string $action, ?int $event = null, ?int $submission = null, ?int $registration = null, ?string $key = null, array $context = []): int
    {
        return DB::table('event_activity_log')->insertGetId(['actor_id' => $actor->id, 'action' => $action, 'event_id' => $event, 'submission_id' => $submission, 'registration_id' => $registration, 'request_id' => $key, 'context' => $context ? json_encode($context, JSON_THROW_ON_ERROR) : null, 'created_at' => now()]);
    }

    public static function ensure(bool $ok, string $message, string $key = 'agenda'): void
    {
        if (! $ok) {
            throw ValidationException::withMessages([$key => $message]);
        }
    }

    public function submit(SubmitEvent $request): EventSubmission
    {
        $actor = $request->user('student');
        $d = $request->submissionData();
        $raw = $request->file('poster')->get();
        $hash = hash('sha256', json_encode($d, JSON_THROW_ON_ERROR).$raw);
        $same = function () use ($actor, $d, $hash) {
            $s = $actor->eventSubmissions()->where('request_id', $d['request_id'])->first();
            self::ensure(! $s || hash_equals($s->payload_hash, $hash), 'Permintaan berbeda. Muat ulang formulir.');

            return $s;
        };
        if ($s = $same()) {
            return $s;
        }
        self::ensure(($d['closes_at'] ?? $d['ends_at']) > now('UTC')->toDateTimeString(), 'Periode sudah berakhir.', 'ends_at');
        $id = (string) Str::uuid();
        $path = "event-submissions/$id.webp";
        $im = @imagecreatefromstring($raw);
        self::ensure((bool) $im, 'Poster tidak dapat dibaca.', 'poster');
        imagepalettetotruecolor($im);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        ob_start();
        imagewebp($im, null, 86);
        $bytes = ob_get_clean();
        self::ensure(strlen($bytes) > 0 && strlen($bytes) <= 4194304 && @getimagesizefromstring($bytes) !== false, 'Kompres poster dan coba kembali.', 'poster');
        $d += ['student_id' => $actor->id, 'public_id' => $id, 'payload_hash' => $hash, 'poster_path' => $path,
            'fingerprint' => hash('sha256', Str::lower(Str::squish(implode('|', [$d['title'], $d['organizer'], $d['starts_at']]))))];
        $disk = Storage::disk('local');
        try {
            self::ensure($disk->put($path, $bytes), 'Gagal menyimpan poster.', 'poster');

            return DB::transaction(function () use ($actor, $d) {
                $s = EventSubmission::create($d);
                self::audit($actor, 'submitted', null, $s->id);

                return $s;
            });
        } catch (Throwable $e) {
            if (! EventSubmission::where('poster_path', $path)->exists()) {
                $disk->delete($path);
            }
            if ($e instanceof UniqueConstraintViolationException) {
                if ($s = $same()) {
                    return $s;
                }self::ensure(false, 'Kegiatan yang sama sudah diajukan.');
            }
            throw $e;
        }
    }

    public function decide(User $actor, string $uuid, bool $approve, ?string $reason): void
    {
        abort_unless($actor->role === 'admin' && $actor->is_active && ! $actor->trashed(), 403);
        $path = null;
        $disk = Storage::disk('local');
        try {
            DB::transaction(function () use ($actor, $uuid, $approve, $reason, &$path, $disk) {
                $s = EventSubmission::where('public_id', $uuid)->lockForUpdate()->firstOrFail();
                $status = $approve ? 'approved' : 'rejected';
                if ($s->status === $status) {
                    return;
                }
                self::ensure($s->status === 'pending', 'Pengajuan telah diputuskan.');
                if ($approve) {
                    self::ensure(($s->closes_at ?? $s->ends_at)->isFuture(), 'Periode kegiatan atau pendaftaran telah berakhir.');
                    self::ensure(! Event::where('title', $s->title)->where('starts_at', $s->starts_at)->where('organizer', $s->organizer)->exists(), 'Agenda sudah ada.');
                    $path = 'event-posters/'.Str::uuid().'.webp';
                    self::ensure($disk->copy($s->poster_path, $path) && app(PublicEventPoster::class)->isAvailable($path), 'Poster tidak dapat diterbitkan.');
                    $e = Event::create($s->only(['title', 'category', 'location', 'organizer', 'description', 'information_url', 'starts_at', 'ends_at']) + ['status' => 'published', 'poster_path' => $path]);
                    EventRegistrationSetting::create(['event_id' => $e->id] + $s->only(['mode', 'quota', 'opens_at', 'closes_at', 'allow_cancel', 'external_url']));
                    $s->event_id = $e->id;
                    $s->organizer_verified_at = now();
                } else {
                    self::ensure(filled($reason), 'Alasan penolakan wajib diisi.');
                    $s->rejection_reason = $reason;
                    $s->fingerprint = null;
                }
                $s->status = $status;
                $s->reviewed_by = $actor->id;
                $s->reviewed_at = now();
                $s->save();
                $id = self::audit($actor, $status, $s->event_id, $s->id);
                InAppNotifications::record($s->student_id, 'event_submission', $s->public_id, $id, $status);
            });
        } catch (Throwable $e) {
            if ($path && ! Event::where('poster_path',$path)->exists()) {
                $disk->delete($path);
            }throw $e;
        }
    }
}
