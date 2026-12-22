<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureStudentPortalSession;
use App\Http\Requests\LostFoundItemText;
use App\Models\LostFoundItem;
use App\Services\LostFoundWorkflow;
use App\Services\LostFoundMedia;
use App\Support\StudentSubmissionToken;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Validator as FormValidator;

final class StudentLostFoundSubmissionController extends Controller
{
    // Both types share the existing per-student counter, including during deployment.
    private const RATE_LIMIT_PREFIX = 'student-lost-item:';

    public function create(Request $request, string $reportType): Response
    {
        return $this->form($reportType, StudentSubmissionToken::issue($this->purpose($reportType), (string) $request->user('student')->id));
    }

    /** The session supplies the owner and the static route default supplies the report type. */
    public function store(Request $request, LostFoundWorkflow $workflow, string $reportType): Response|RedirectResponse|JsonResponse
    {
        $body = $request->request->all();
        $csrf = $body['_token'] ?? null;
        // The framework may accept the request's origin before checking the body token.
        if (! is_string($csrf) || $csrf === '' || ! hash_equals($request->session()->token() ?? '', $csrf)) {
            throw new TokenMismatchException;
        }

        $student = $request->user('student');
        $studentId = (string) $student->id;
        $rules = LostFoundItemText::rules() + LostFoundMedia::rules();
        $fields = array_intersect_key($body, $rules);
        if ($request->hasFile('photos') || isset($request->allFiles()['photos'])) {
            $fields['photos'] = $request->file('photos');
        }
        $token = $body['_submission'] ?? null;
        $purpose = $this->purpose($reportType);
        $submissionId = StudentSubmissionToken::submissionId($token, $purpose, $studentId);
        $formToken = $submissionId === null ? StudentSubmissionToken::issue($purpose, $studentId) : $token;

        $limiterKey = self::RATE_LIMIT_PREFIX.$studentId;
        if (RateLimiter::hit($limiterKey, 60) > 5) {
            return $this->form($reportType, $formToken, $fields, status: 429,
                error: 'Terlalu banyak percobaan. Tunggu sebentar, lalu kirim kembali.')
                ->header('Retry-After', (string) RateLimiter::availableIn($limiterKey));
        }

        $validator = Validator::make($fields, $rules, LostFoundItemText::messages() + [
            '*.string' => 'Kolom :attribute harus berupa teks.',
        ], LostFoundItemText::attributes());
        $validator->after(function (FormValidator $validator) use ($request, $body, $rules, $fields, $submissionId): void {
            LostFoundItemText::checkIncidentDate($validator, $fields['incident_date'] ?? null);

            if (array_diff_key($request->allFiles(), ['photos' => true]) !== [] || array_key_exists('photo', $body)) {
                $validator->errors()->add('form', 'Hapus lampiran yang tidak dikenali dan coba kembali.');
            } elseif (array_diff_key($body, $rules, ['_token' => true, '_submission' => true]) !== []) {
                $validator->errors()->add('form', 'Ada isian yang tidak dikenali. Gunakan kolom yang tersedia pada formulir ini.');
            }

            if ($submissionId === null) {
                $validator->errors()->add('form', 'Token pengiriman tidak berlaku. Periksa isian lalu kirim kembali dari formulir ini.');
            }
        });

        if ($validator->fails()) {
            return $this->form($reportType, $formToken, $fields, $validator->errors(), 422);
        }

        try {
            $item = app(LostFoundMedia::class)->submit($workflow, $student, $validator->validated() + ['type' => $reportType], $submissionId);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->form($reportType, $formToken, $fields, $e->validator->errors(), 422);
        } catch (AuthorizationException|ModelNotFoundException) {
            EnsureStudentPortalSession::revoke($request);

            return EnsureStudentPortalSession::unavailable();
        } catch (QueryException $exception) {
            // SQL exception messages can contain the student's report text or other bound values.
            Log::warning('Pengajuan Lost & Found melalui Student Web gagal disimpan.', ['sqlstate' => $exception->getCode()]);

            return $this->form($reportType, $token, $fields, status: 503,
                error: 'Penyimpanan laporan belum dapat dikonfirmasi. Coba kirim kembali dari formulir ini.');
        }

        if ($request->expectsJson()) {
            $request->session()->flash('submittedLostFoundItem', $item->public_id);

            return response()->json(['redirect' => route('portal.lost-found.mine.show', $item->public_id)]);
        }

        return redirect()->route('portal.lost-found.mine.show', $item->public_id, 303)
            ->with('submittedLostFoundItem', $item->public_id);
    }

    private function purpose(string $reportType): string
    {
        return 'student-'.$reportType.'-item';
    }

    /** Redisplay bounded field values only, without flashing user-provided data to the session. */
    private function form(string $reportType, string $token, array $fields = [], ?MessageBag $issues = null, int $status = 200, ?string $error = null): Response
    {
        $values = array_filter($fields, static fn ($value) => is_string($value) && mb_strlen($value) <= 5000);

        return response()->view('portal.lost-found.submit', [
            'token' => $token,
            'reportType' => $reportType,
            'values' => $values,
            'issues' => $issues ?? new MessageBag,
            'error' => $error,
            'categories' => LostFoundItem::CATEGORIES,
            'today' => now('Asia/Jakarta')->toDateString(),
        ], $status);
    }
}
