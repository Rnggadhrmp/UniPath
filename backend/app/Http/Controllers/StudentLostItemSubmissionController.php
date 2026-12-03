<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureStudentPortalSession;
use App\Http\Requests\LostFoundItemText;
use App\Models\LostFoundItem;
use App\Services\LostFoundWorkflow;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator as FormValidator;

final class StudentLostItemSubmissionController extends Controller
{
    private const TOKEN_PURPOSE = 'student-lost-item';

    public function create(Request $request): Response
    {
        return $this->form($this->issueToken((string) $request->user('web')->id));
    }

    /** Only the student session and the verified form token can supply owner and submission identity. */
    public function store(Request $request, LostFoundWorkflow $workflow): Response|RedirectResponse
    {
        $body = $request->request->all();
        $csrf = $body['_token'] ?? null;
        // The framework may accept the request's origin before checking the body token.
        if (! is_string($csrf) || $csrf === '' || ! hash_equals($request->session()->token() ?? '', $csrf)) {
            throw new TokenMismatchException;
        }

        $student = $request->user('web');
        $studentId = (string) $student->id;
        $rules = LostFoundItemText::rules();
        $fields = array_intersect_key($body, $rules);
        $token = $body['_submission'] ?? null;
        $submissionId = $this->submissionId($token, $studentId);

        $limiterKey = self::TOKEN_PURPOSE.':'.$studentId;
        if (RateLimiter::hit($limiterKey, 60) > 5) {
            return $this->form($submissionId === null ? $this->issueToken($studentId) : $token, $fields, status: 429,
                error: 'Terlalu banyak percobaan. Tunggu sebentar, lalu kirim kembali.')
                ->header('Retry-After', (string) RateLimiter::availableIn($limiterKey));
        }

        $validator = Validator::make($fields, $rules, LostFoundItemText::messages() + [
            '*.string' => 'Kolom :attribute harus berupa teks.',
        ], LostFoundItemText::attributes());
        $validator->after(function (FormValidator $validator) use ($request, $body, $rules, $fields, $submissionId): void {
            LostFoundItemText::checkIncidentDate($validator, $fields['incident_date'] ?? null);

            if ($request->allFiles() !== [] || array_key_exists('photo', $body)) {
                $validator->errors()->add('form', 'Formulir ini hanya menerima laporan teks. Hapus lampiran dan coba kembali.');
            } elseif (array_diff_key($body, $rules, ['_token' => true, '_submission' => true]) !== []) {
                $validator->errors()->add('form', 'Ada isian yang tidak dikenali. Gunakan kolom yang tersedia pada formulir ini.');
            }

            if ($submissionId === null) {
                $validator->errors()->add('form', 'Token pengiriman tidak berlaku. Periksa isian lalu kirim kembali dari formulir ini.');
            }
        });

        if ($validator->fails()) {
            return $this->form($submissionId === null ? $this->issueToken($studentId) : $token, $fields, $validator->errors(), 422);
        }

        try {
            $item = $workflow->submitItem($student, $validator->validated(), null, null, portalSubmissionId: $submissionId);
        } catch (AuthorizationException|ModelNotFoundException) {
            EnsureStudentPortalSession::revoke($request);

            return EnsureStudentPortalSession::unavailable();
        } catch (QueryException $exception) {
            // SQL exception messages can contain the student's report text or other bound values.
            Log::warning('Pengajuan barang hilang melalui Student Web gagal disimpan.', ['sqlstate' => $exception->getCode()]);

            return $this->form($token, $fields, status: 503,
                error: 'Penyimpanan laporan belum dapat dikonfirmasi. Coba kirim kembali dari formulir ini.');
        }

        return redirect()->route('portal.lost-found.mine.show', $item->public_id, 303)
            ->with('submittedLostItem', $item->public_id);
    }

    /** The encrypted token binds a random UUID to one student, operation, and validity window. */
    private function issueToken(string $studentId): string
    {
        return Crypt::encryptString(implode('|', [self::TOKEN_PURPOSE, $studentId, Str::uuid(), now()->addHours(2)->timestamp]));
    }

    private function submissionId(mixed $token, string $studentId): ?string
    {
        if (! is_string($token) || strlen($token) > 2048) {
            return null;
        }

        try {
            $parts = explode('|', Crypt::decryptString($token));
        } catch (DecryptException) {
            return null;
        }

        if (count($parts) !== 4) {
            return null;
        }

        [$purpose, $owner, $uuid, $expires] = $parts;

        return $purpose === self::TOKEN_PURPOSE && $owner === $studentId && Str::isUuid($uuid)
            && ctype_digit($expires) && (int) $expires > now()->timestamp ? $uuid : null;
    }

    /** Redisplay bounded field values only, without flashing user-provided data to the session. */
    private function form(string $token, array $fields = [], ?MessageBag $issues = null, int $status = 200, ?string $error = null): Response
    {
        $values = array_filter($fields, static fn ($value) => is_string($value) && mb_strlen($value) <= 5000);

        return response()->view('portal.lost-found.submit', [
            'token' => $token,
            'values' => $values,
            'issues' => $issues ?? new MessageBag,
            'error' => $error,
            'categories' => LostFoundItem::CATEGORIES,
            'today' => now('Asia/Jakarta')->toDateString(),
        ], $status);
    }
}
