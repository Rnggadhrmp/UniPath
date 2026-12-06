<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClassroomAvailabilityFilters;
use App\Models\Room;
use App\Services\ClassroomFinder;
use App\Services\ReservationWorkflow;
use App\Support\StudentReservationToken;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class StudentReservationOperationController
{
    private const FORM_FIELDS = ['date', 'start_time', 'end_time', 'purpose', 'participant_count'];

    public function create(Request $request, string $room): Response
    {
        $room = $this->positiveId($room);
        if ($room === null) {
            return $this->unavailable();
        }

        try {
            $candidate = $this->publicRoom($room);
            $token = $candidate ? $this->issueToken($request, $room) : null;
        } catch (QueryException $exception) {
            return $this->unavailable($exception);
        }

        return $candidate
            ? $this->form($candidate, $token, Arr::only($request->query(), self::FORM_FIELDS))
            : $this->unavailable();
    }

    public function store(Request $request, string $room, ReservationWorkflow $workflow): Response|RedirectResponse
    {
        $body = $this->verifiedBody($request);
        $room = $this->positiveId($room);
        if ($room === null) {
            return $this->unavailable();
        }

        $student = $request->user('student');
        $pendingToken = $body['_submission'] ?? null;
        $baseline = StudentReservationToken::baseline($pendingToken, $student->id, $room);
        $input = Arr::only($body, self::FORM_FIELDS);
        $limiter = 'student-reservation-submit:'.$student->id;
        if (RateLimiter::hit($limiter, 60) > 5) {
            return $this->rateLimited($limiter);
        }

        try {
            $candidate = $this->publicRoom($room);
            if (! $candidate) {
                return $this->unavailable();
            }
            $token = $baseline === null ? $this->issueToken($request, $room) : $pendingToken;
        } catch (QueryException $exception) {
            return $this->unavailable($exception);
        }

        $validator = Validator::make($input, Arr::only(ClassroomAvailabilityFilters::RULES, ['date', 'start_time', 'end_time']) + [
            'purpose' => ['required', Rule::in(array_keys(ReservationWorkflow::PURPOSES))],
            'participant_count' => 'required|integer|between:1,65535',
        ], [
            'purpose.required' => 'Pilih tujuan pengajuan.',
            'purpose.in' => 'Tujuan kegiatan tidak tersedia.',
            'participant_count.required' => 'Masukkan jumlah peserta.',
            'participant_count.integer' => 'Jumlah peserta harus berupa bilangan bulat.',
            'participant_count.between' => 'Jumlah peserta harus antara 1 dan 65.535.',
        ] + ClassroomAvailabilityFilters::MESSAGES);
        $issues = $validator->errors();
        if ($baseline === null) {
            $issues->add('form', 'Formulir sudah kedaluwarsa atau tidak cocok. Periksa isian dan kirim kembali.');
        }
        if (array_diff(array_keys($body), [...self::FORM_FIELDS, '_token', '_submission']) || $request->allFiles()) {
            $issues->add('form', 'Gunakan hanya isian yang tersedia pada formulir reservasi.');
        }
        if ($issues->any()) {
            return $this->form($candidate, $token, $input, $issues, 422);
        }

        try {
            $reservation = $workflow->submit($student, $validator->validated() + ['room_id' => $room], $baseline);
        } catch (ValidationException $exception) {
            return $this->form($candidate, $token, $input, new MessageBag($exception->errors()), 422);
        } catch (QueryException $exception) {
            Log::warning('Pengajuan reservasi Student Web gagal disimpan.', ['sqlstate' => $exception->getCode()]);

            return $this->form($candidate, $token, $input, new MessageBag([
                'form' => 'Pengajuan belum dapat dikonfirmasi. Coba kirim ulang formulir ini.',
            ]), 503);
        } catch (ModelNotFoundException) {
            return $this->unavailable();
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() === 403) {
                return $this->unavailable(status: 403);
            }

            throw $exception;
        }

        return redirect()->route('portal.reservations.show', $reservation->id, 303)
            ->with('reservationFeedback', [
                'id' => $reservation->id,
                'message' => $reservation->wasRecentlyCreated
                    ? 'Pengajuan tersimpan dan menunggu peninjauan Admin.'
                    : 'Pengajuan yang sama sudah tercatat. Lihat status terbarunya di sini.',
            ]);
    }

    public function confirmCancellation(Request $request, string $reference): Response|RedirectResponse
    {
        $reference = $this->positiveId($reference);
        if ($reference === null) {
            return $this->unavailable();
        }

        try {
            $reservation = $request->user('student')->reservations()->find($reference);
        } catch (QueryException $exception) {
            return $this->unavailable($exception);
        }

        if (! $reservation) {
            return $this->unavailable();
        }
        if (! in_array('cancelled', ReservationWorkflow::next($reservation->status), true)) {
            return redirect()->route('portal.reservations.show', $reference);
        }

        return response()->view('portal.reservations.cancel', compact('reservation'));
    }

    public function cancel(Request $request, string $reference, ReservationWorkflow $workflow): Response|RedirectResponse
    {
        $body = $this->verifiedBody($request);
        $reference = $this->positiveId($reference);
        if ($reference === null) {
            return $this->unavailable();
        }

        $student = $request->user('student');
        $limiter = 'student-reservation-cancel:'.$student->id;
        if (RateLimiter::hit($limiter, 60) > 5) {
            return $this->rateLimited($limiter);
        }

        try {
            $reservation = $student->reservations()->find($reference);
            if (! $reservation) {
                return $this->unavailable();
            }
            Validator::make($body, ['confirmation' => 'accepted'], [
                'confirmation.accepted' => 'Konfirmasi pembatalan sebelum melanjutkan.',
            ])->validate();
            $reservation = $workflow->transition($reservation, $student, 'cancelled', null, false, studentPortal: true);
        } catch (ValidationException $exception) {
            return response()->view('portal.reservations.cancel', [
                'reservation' => $reservation,
                'error' => collect($exception->errors())->flatten()->first(),
                'transitionRejected' => array_key_exists('status', $exception->errors()),
            ], 422);
        } catch (QueryException $exception) {
            return $this->unavailable($exception);
        } catch (ModelNotFoundException) {
            return $this->unavailable();
        } catch (HttpExceptionInterface $exception) {
            if (in_array($exception->getStatusCode(), [403, 404], true)) {
                return $this->unavailable(status: $exception->getStatusCode());
            }

            throw $exception;
        }

        return redirect()->route('portal.reservations.show', $reservation->id, 303)
            ->with('reservationFeedback', ['id' => $reservation->id, 'message' => 'Reservasi dibatalkan.']);
    }

    /** Require the explicit form token even if the origin already passed Laravel's CSRF check. */
    private function verifiedBody(Request $request): array
    {
        $body = $request->request->all();
        $token = $body['_token'] ?? null;
        if (! is_string($token) || $token === '' || ! hash_equals($request->session()->token() ?? '', $token)) {
            throw new TokenMismatchException;
        }

        return $body;
    }

    private function publicRoom(int $roomId): ?Room
    {
        return ClassroomFinder::eligible()->with('policy')->whereHas('policy', fn ($query) => $query->where('reservable', true))
            ->find($roomId);
    }

    private function positiveId(string $reference): ?int
    {
        $id = filter_var($reference, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id !== false && (string) $id === $reference ? $id : null;
    }

    private function issueToken(Request $request, int $room): string
    {
        $student = $request->user('student');

        return StudentReservationToken::issue($student->id, $room, (int) $student->reservations()->max('id'));
    }

    private function form(Room $room, string $token, array $input, ?MessageBag $issues = null, int $status = 200): Response
    {
        $values = array_filter($input, static fn ($value) => is_int($value) || (is_string($value) && mb_strlen($value) <= 40));
        $purposes = array_intersect_key(ReservationWorkflow::PURPOSES, array_flip($room->policy?->allowed_purposes ?? []));

        return response()->view('portal.reservations.submit', [
            'room' => $room, 'token' => $token, 'values' => $values, 'purposes' => $purposes,
            'issues' => $issues ?? new MessageBag,
        ], $status);
    }

    private function unavailable(?QueryException $exception = null, int $status = 404): Response
    {
        if ($exception) {
            Log::warning('Layanan reservasi Student Web tidak tersedia.', ['sqlstate' => $exception->getCode()]);
            $status = 503;
        }

        return response()->view('portal.reservations.unavailable', ['serviceUnavailable' => $status === 503], $status);
    }

    private function rateLimited(string $key): Response
    {
        return response()->view('portal.auth.unavailable', [
            'title' => 'Terlalu banyak percobaan',
            'message' => 'Tunggu sebentar sebelum mencoba kembali.',
        ], 429)->header('Retry-After', (string) RateLimiter::availableIn($key));
    }
}
