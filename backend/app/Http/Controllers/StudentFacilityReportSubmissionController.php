<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureStudentPortalSession;
use App\Http\Requests\FacilityReportText;
use App\Models\ReportCategory;
use App\Services\FacilityReportSubmission;
use App\Support\StudentSubmissionToken;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\ValidationException;

final class StudentFacilityReportSubmissionController extends Controller
{
    private const PURPOSE = 'student-facility-report';

    public function create(Request $request): Response
    {
        return $this->form(StudentSubmissionToken::issue(self::PURPOSE, (string) $request->user('student')->id));
    }

    /** The student session supplies the owner. Only the four text form fields are passed to the workflow. */
    public function store(Request $request, FacilityReportSubmission $submission): Response|RedirectResponse
    {
        $body = $request->request->all();
        $csrf = $body['_token'] ?? null;
        // Require the body token even when Laravel has already accepted the request origin.
        if (! is_string($csrf) || $csrf === '' || ! hash_equals($request->session()->token() ?? '', $csrf)) {
            throw new TokenMismatchException;
        }

        $student = $request->user('student');
        $studentId = (string) $student->id;
        $rules = FacilityReportText::rules(manualLocationRequired: true);
        $fields = array_intersect_key($body, $rules);
        $token = $body['_submission'] ?? null;
        $id = StudentSubmissionToken::submissionId($token, self::PURPOSE, $studentId);
        $formToken = $id === null ? StudentSubmissionToken::issue(self::PURPOSE, $studentId) : $token;

        $limiterKey = self::PURPOSE.':'.$studentId;
        if (RateLimiter::hit($limiterKey, 60) > 5) {
            return $this->form($formToken, $fields, status: 429, error: 'Terlalu banyak percobaan. Tunggu sebentar, lalu kirim kembali.')
                ->header('Retry-After', (string) RateLimiter::availableIn($limiterKey));
        }

        $issues = new MessageBag;
        if ($id === null) {
            $issues->add('form', 'Token pengiriman tidak berlaku. Periksa isian, lalu kirim kembali dari formulir ini.');
        }
        if ($request->allFiles() !== [] || array_key_exists('photo', $body)) {
            $issues->add('form', 'Formulir ini hanya menerima teks. Hapus lampiran, lalu kirim kembali.');
        } elseif (array_diff_key($body, $rules, ['_token' => true, '_submission' => true]) !== []) {
            $issues->add('form', 'Ada isian yang tidak dikenali. Gunakan kolom yang tersedia pada formulir ini.');
        }
        if ($issues->any()) {
            return $this->form($formToken, $fields, $issues, 422);
        }

        try {
            $data = Validator::make($fields, $rules, [
                'required' => 'Isi :attribute.', 'string' => 'Kolom :attribute harus berupa teks.',
                'min' => 'Kolom :attribute minimal :min karakter.', 'max' => 'Kolom :attribute maksimal :max karakter.',
                'report_category_id.integer' => 'Pilih kategori yang tersedia.', 'report_category_id.exists' => 'Kategori laporan tidak ditemukan.',
            ], [
                'report_category_id' => 'kategori laporan', 'title' => 'judul laporan',
                'description' => 'deskripsi laporan', 'location_detail' => 'keterangan lokasi',
            ])->validate();

            $report = $submission->submit($student, $data, portalSubmissionId: $id);
        } catch (ValidationException $exception) {
            return $this->form($formToken, $fields, new MessageBag($exception->errors()), 422);
        } catch (AuthorizationException|ModelNotFoundException) {
            EnsureStudentPortalSession::revoke($request);

            return EnsureStudentPortalSession::unavailable();
        } catch (QueryException $exception) {
            // Query errors may include bound report text. Log only the database error code.
            Log::warning('Pengajuan fasilitas Student Web gagal disimpan.', ['sqlstate' => $exception->getCode()]);

            return $this->form($formToken, $fields, status: 503,
                error: 'Penyimpanan laporan belum dapat dikonfirmasi. Coba kirim kembali setelah layanan tersedia.');
        }

        return redirect()->route('portal.reports.show', $report->public_id, 303)
            ->with('submittedFacilityReport', $report->public_id);
    }

    /** Redisplay only bounded scalar fields and keep report text out of flashed session data. */
    private function form(string $token, array $fields = [], ?MessageBag $issues = null, int $status = 200, ?string $error = null): Response
    {
        try {
            $categories = ReportCategory::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id');
        } catch (QueryException $exception) {
            Log::warning('Kategori laporan fasilitas Student Web tidak dapat dimuat.', ['sqlstate' => $exception->getCode()]);

            return response()->view('portal.auth.unavailable', [
                'title' => 'Formulir laporan belum tersedia',
                'message' => 'Kategori laporan belum dapat dimuat. Coba kembali nanti.',
            ], 503);
        }

        return response()->view('portal.reports.submit', [
            'token' => $token,
            'categories' => $categories,
            'values' => array_filter($fields, static fn ($value) => (is_string($value) && mb_strlen($value) <= 5000) || is_int($value)),
            'issues' => $issues ?? new MessageBag,
            'error' => $error,
        ], $status);
    }
}
