<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureStudentPortalSession;
use App\Http\Requests\ClassroomAvailabilityFilters;
use App\Services\CampusAssistant;
use App\Services\CampusIntentParser;
use App\Services\CampusIntentUnavailable;
use App\Services\CampusRoomQuestion;
use Carbon\CarbonImmutable;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

final class CampusAssistantController extends Controller
{
    private const ROOM_CONTEXT = 'assistant.room_context';

    private const TRANSCRIPT = 'assistant.transcript';

    public function __construct(private CampusIntentParser $intent) {}

    public function index(Request $request): Response
    {
        $tool = $request->query('mode');

        return $this->page($request, is_string($tool) && isset(CampusAssistant::TOOLS[$tool]) ? $tool : 'lokasi');
    }

    public function search(Request $request, CampusAssistant $assistant, string $tool): Response
    {
        return $this->perform($request, $assistant, $tool, $request->except('_token'));
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->session()->forget([self::ROOM_CONTEXT, self::TRANSCRIPT]);

        return redirect()->route('portal.assistant.index', status: 303);
    }

    public function ask(Request $request, CampusAssistant $assistant, CampusRoomQuestion $roomQuestion): Response
    {
        if (! $this->intent->available()) {
            return $this->page($request, 'lokasi', status: 503, intentMessage: 'Tanya Asisten sedang tidak tersedia.');
        }

        $input = $request->except('_token');
        $validation = Validator::make($input, ['question' => 'required|string|min:3|max:500', 'consent' => 'accepted']);
        if ($validation->fails() || array_diff_key($input, ['question' => true, 'consent' => true])) {
            return $this->page($request, 'lokasi', status: 422, intentMessage: 'Tulis pertanyaan 3–500 karakter dan setujui pemrosesan eksternal untuk mengirimnya.');
        }
        $question = $validation->validated()['question'];
        $withoutDates = preg_replace('/\b20\d{2}-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12]\d|3[01])\b/', ' ', $question);
        if (preg_match('/(?<!\d)(?:\d[ .()\-]*){8,}/u', $withoutDates) !== 0
            || preg_match('/[\w.+-]+@[\w.-]+\.[a-z]{2,}|\b(?:https?:\/\/|bearer\s+|sk-[a-z0-9]|AIza[\w-]+|token\s*[:=])|\b(?:kata\s+sandi|password|NIM|NIP|NIK|nama\s+(?:saya|lengkap)|(?:akun|laporan|profil)\s+saya|lampiran)\b/iu', $question) !== 0) {
            return $this->page($request, 'lokasi', status: 422, intentMessage: 'Hapus tautan, identitas, atau informasi rahasia dari pertanyaan.');
        }

        $lock = Cache::lock('campus-intent:'.hash('sha256', $request->session()->getId()), 20);
        if (! $lock->get()) {
            return $this->page($request, 'lokasi', status: 429, question: $question,
                intentMessage: 'Pertanyaan sebelumnya sedang diproses. Tunggu sebentar sebelum mencoba lagi.');
        }
        try {
            $now = CarbonImmutable::now('Asia/Jakarta');
            if ($this->canSearchRooms($request) && config('campus_assistant.provider') === 'gemini') {
                $response = $this->askAboutRooms($request, $assistant, $roomQuestion, $question, $now);
                if ($response !== null) {
                    return $response;
                }
            }
            if (! $this->reserveDailyRequest()) {
                return $this->page($request, 'lokasi', status: 429, intentMessage: 'Batas harian Tanya Asisten tercapai.');
            }

            $intent = $this->intent->interpret($question, $now, $this->canSearchRooms($request));
        } catch (CampusIntentUnavailable $exception) {
            $quotaReached = $exception->getCode() === 429;

            return $this->page($request, 'lokasi', status: $quotaReached ? 429 : 503, question: $question,
                intentMessage: $quotaReached
                    ? 'Kuota penyedia AI tercapai.'
                    : 'Tanya Asisten sedang tidak tersedia. Coba lagi nanti.');
        } finally {
            $lock->release();
        }
        if ($intent === null || ! isset(CampusAssistant::TOOLS[$intent['tool']])) {
            return $this->page($request, 'lokasi', status: 422, question: $question,
                intentMessage: 'Informasi pencarian belum lengkap atau pertanyaan di luar cakupan UniPath. Sebutkan nama lokasi, judul atau tanggal agenda, atau tanggal, waktu mulai, durasi, dan jumlah peserta untuk mencari ruang.');
        }
        $tool = $intent['tool'];
        if ($tool === 'ruang' && ! $this->canSearchRooms($request)) {
            return $this->page($request, 'ruang', status: 403, question: $question,
                intentMessage: 'Pencarian kandidat ruang memerlukan sesi mahasiswa aktif.');
        }

        return $this->perform($request, $assistant, $tool, $intent['arguments'], $question);
    }

    private function askAboutRooms(Request $request, CampusAssistant $assistant, CampusRoomQuestion $parser, string $question, CarbonImmutable $now): ?Response
    {
        $session = $request->session();
        $owner = hash('sha256', $session->getId().':'.$request->user('student')->getAuthIdentifier());
        $context = $session->get(self::ROOM_CONTEXT);
        $active = ($context['owner'] ?? null) === $owner && ($context['until'] ?? 0) > $now->timestamp;
        $parsed = $parser->parse($question, $now, $active);
        $session->forget(self::ROOM_CONTEXT);
        if ($parsed === null) {
            return null;
        }

        $fields = $parsed['fields'] + ($active && ! $parsed['startsSearch'] ? $context['fields'] : []);
        $labels = ['date' => 'tanggal', 'start_time' => 'jam mulai (WIB)', 'duration' => 'durasi', 'min_capacity' => 'jumlah peserta'];
        $missing = array_diff_key($labels, $fields);
        if ($missing !== []) {
            $session->put(self::ROOM_CONTEXT, ['owner' => $owner, 'until' => $now->addMinutes(10)->timestamp, 'fields' => $fields]);

            return $this->page($request, 'ruang', status: 422, question: $question,
                intentMessage: 'Untuk mencari kandidat ruang, lengkapi '.implode(', ', $missing).'.', awaitingRoomDetails: true);
        }

        return $this->perform($request, $assistant, 'ruang', $fields, $question);
    }

    private function reserveDailyRequest(): bool
    {
        $day = CarbonImmutable::now('America/Los_Angeles')->startOfDay();
        $key = 'campus-intent:daily:'.$day->toDateString();
        try {
            $lock = Cache::lock($key.':lock', 10);
            if (! $lock->get()) {
                throw new CampusIntentUnavailable;
            }

            try {
                $used = (int) Cache::get($key, 0);
                if ($used >= (int) config('campus_assistant.daily_limit')) {
                    return false;
                }

                if (! Cache::put($key, $used + 1, $day->addDay())) {
                    throw new CampusIntentUnavailable;
                }

                return true;
            } finally {
                $lock->release();
            }
        } catch (Exception) {
            throw new CampusIntentUnavailable;
        }
    }

    private function perform(Request $request, CampusAssistant $assistant, string $tool, array $input, ?string $question = null): Response
    {
        $rules = match ($tool) {
            'lokasi' => ['q' => 'required|string|min:2|max:80'],
            'agenda' => ['q' => 'nullable|string|min:2|max:80', 'date' => 'nullable|prohibits:date_from,date_to|date_format:Y-m-d',
                'date_from' => 'nullable|required_with:date_to|date_format:Y-m-d',
                'date_to' => 'nullable|required_with:date_from|date_format:Y-m-d|after_or_equal:date_from'],
            'ruang' => [
                'date' => ClassroomAvailabilityFilters::RULES['date'],
                'start_time' => ClassroomAvailabilityFilters::RULES['start_time'],
                'end_time' => 'nullable|required_without:duration|prohibits:duration|date_format:H:i|after:start_time',
                'duration' => 'nullable|integer|min:1|max:1439',
                'min_capacity' => 'required|integer|min:1|max:65535',
            ],
        };
        $validator = Validator::make($input, $rules, [
            'q.required' => 'Masukkan nama atau kode lokasi.',
            'q.min' => 'Gunakan setidaknya dua karakter.',
            'q.max' => 'Gunakan paling banyak 80 karakter.',
            'end_time.required_without' => 'Isi jam selesai atau durasi.',
            'end_time.prohibits' => 'Pilih jam selesai atau durasi saja.',
            'min_capacity.required' => 'Masukkan jumlah peserta.',
            'date.prohibits' => 'Pilih satu tanggal atau rentang agenda.',
            'date_to.after_or_equal' => 'Tanggal akhir agenda harus sama atau setelah tanggal awal.',
        ] + ClassroomAvailabilityFilters::MESSAGES);
        $validator->after(function ($validator) use ($input, $rules, $tool): void {
            if (array_diff_key($input, $rules) !== []) {
                $validator->errors()->add('search', 'Permintaan memuat parameter yang tidak didukung.');
            }
            if ($tool === 'agenda' && $validator->errors()->isEmpty() && isset($input['date_from'], $input['date_to'])) {
                $from = CarbonImmutable::parse($input['date_from'], 'Asia/Jakarta');
                if ($from->addDays(30)->toDateString() < $input['date_to']) {
                    $validator->errors()->add('date_to', 'Rentang agenda maksimum 31 hari.');
                }
            }
            if ($tool === 'ruang' && $validator->errors()->isEmpty() && isset($input['duration'])) {
                $start = CarbonImmutable::parse($input['date'].' '.$input['start_time'], 'Asia/Jakarta');
                if (! $start->isSameDay($start->addMinutes((int) $input['duration']))) {
                    $validator->errors()->add('duration', 'Waktu selesai harus pada hari yang sama dalam WIB.');
                }
            }
        });

        if ($validator->fails()) {
            $values = $question === null ? array_filter(array_intersect_key($input, $rules), 'is_scalar') : [];

            return $this->page($request, $tool, $values, errors: $validator->errors()->all(), status: 422, question: $question);
        }

        $filters = $validator->validated();
        $values = $filters;
        if ($tool === 'ruang') {
            if (isset($filters['duration'])) {
                $filters['end_time'] = CarbonImmutable::parse($filters['date'].' '.$filters['start_time'], 'Asia/Jakarta')
                    ->addMinutes((int) $filters['duration'])->format('H:i');
            }
            unset($filters['duration']);
        }

        try {
            return $this->page($request, $tool, $values, $assistant->search($tool, $filters), question: $question);
        } catch (QueryException $exception) {
            report($exception);

            return $this->page($request, $tool, $values, errors: ['Data kampus sedang tidak dapat diakses. Silakan coba lagi.'], status: 503, question: $question);
        }
    }

    private function canSearchRooms(Request $request): bool
    {
        return EnsureStudentPortalSession::marked($request) && EnsureStudentPortalSession::activeStudent($request);
    }

    private function page(Request $request, string $tool, array $values = [], ?array $result = null, array $errors = [], int $status = 200, ?string $question = null, ?string $intentMessage = null, bool $awaitingRoomDetails = false): Response
    {
        $session = $request->session();
        $owner = hash('sha256', $session->getId().':'.($this->canSearchRooms($request) ? $request->user('student')->getAuthIdentifier() : 'guest'));
        $history = $session->get(self::TRANSCRIPT);
        $turns = ($history['owner'] ?? null) === $owner && ($history['until'] ?? 0) > time() ? $history['turns'] : [];
        if ($question !== null) {
            // Keep only a short local transcript. Search results and transcript content are never sent to the provider.
            $summary = $intentMessage ?? ($errors ? implode(' ', $errors) : ($result['message'] ?? 'Pencarian kampus selesai.'));
            $session->put(self::TRANSCRIPT, ['owner' => $owner, 'until' => time() + 600,
                'turns' => array_slice([...$turns, ['question' => $question, 'summary' => $summary]], -4)]);
        }

        $mode = $request->query('mode');
        $structured = $request->routeIs('portal.assistant.lokasi', 'portal.assistant.agenda', 'portal.assistant.ruang')
            || ($request->routeIs('portal.assistant.index') && is_string($mode) && isset(CampusAssistant::TOOLS[$mode]));
        $aiAvailable = $this->intent->available();

        return response()->view($structured ? 'portal.assistant.structured' : 'portal.assistant.index', [
            'tool' => $tool,
            'tools' => CampusAssistant::TOOLS,
            'values' => $values,
            'result' => $result,
            'searchErrors' => $errors,
            'canSearchRooms' => $this->canSearchRooms($request),
            'aiAvailable' => $aiAvailable,
            'showRecovery' => ! $aiAvailable || $status === 429 || $status >= 500 || ($tool === 'ruang' && $status === 403),
            'providerName' => config('campus_assistant.provider') === 'gemini' ? 'Google Gemini' : 'Anthropic',
            'question' => $question,
            'intentMessage' => $intentMessage,
            'turns' => $turns,
            'retainQuestion' => $status >= 400 && ! $awaitingRoomDetails,
        ], $status)->header('Cache-Control', 'private, no-store');
    }
}
