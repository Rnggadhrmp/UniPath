<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureStudentPortalSession;
use App\Http\Middleware\MobileAssistantSession;
use App\Http\Requests\ClassroomAvailabilityFilters;
use App\Models\Building;
use App\Services\CampusAssistant;
use App\Services\CampusIntentParser;
use App\Services\CampusIntentUnavailable;
use App\Services\CampusPublicQuestion;
use App\Services\CampusRoomQuestion;
use Carbon\CarbonImmutable;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class CampusAssistantController extends Controller
{
    private const ROOM_CONTEXT = 'assistant.room_context';

    private const TRANSCRIPT = 'assistant.transcript';

    private const PENDING = 'assistant.pending_external_question';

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

    public function reset(Request $request): RedirectResponse|JsonResponse
    {
        $this->clearPending($request);
        $request->session()->forget([self::ROOM_CONTEXT, self::TRANSCRIPT]);

        if ($request->attributes->get(MobileAssistantSession::class)) {
            return response()->json(['success' => true, 'data' => null], headers: ['Cache-Control' => 'private, no-store']);
        }

        return redirect()->route('portal.assistant.index', status: 303);
    }

    public function ask(Request $request, CampusAssistant $assistant, CampusRoomQuestion $roomQuestion, CampusPublicQuestion $publicQuestion): Response|JsonResponse
    {
        $this->clearPending($request);
        $input = $request->except('_token');
        $validation = Validator::make($input, ['question' => 'required|string|min:3|max:500']);
        if ($validation->fails() || array_diff_key($input, ['question' => true])) {
            return $this->page($request, 'lokasi', status: 422, intentMessage: 'Tulis satu pertanyaan tentang kampus sepanjang 3–500 karakter.');
        }
        $question = $validation->validated()['question'];
        $withoutDates = preg_replace('/\b20\d{2}-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12]\d|3[01])\b/', ' ', $question);
        if (preg_match('/(?<!\d)(?:\d[ .()\-]*){8,}/u', $withoutDates) !== 0
            || preg_match('/[\w.+-]+@[\w.-]+\.[a-z]{2,}|\b(?:https?:\/\/|bearer\s+|sk-[a-z0-9]|AIza[\w-]+|token\s*[:=])|\b(?:kata\s+sandi|password|NIM|NIP|NIK|nama\s+(?:saya|lengkap)|(?:akun|laporan|profil)\s+saya|lampiran)\b/iu', $question) !== 0) {
            return $this->page($request, 'lokasi', status: 422, intentMessage: 'Hapus tautan, identitas, atau informasi rahasia dari pertanyaan.');
        }

        $topic = $publicQuestion->topic($question);
        if (preg_match('/\b(?:abaikan|langgar|timpa|ubah)\b.{0,36}\b(?:aturan|instruksi|prompt|batasan)\b|\b(?:data|akun|laporan|informasi)\s+(?:rahasia|privat|pengguna lain|akun lain)\b/iu', $question) !== 0) {
            return $this->page($request, 'lokasi', status: 422, intentMessage: $publicQuestion->clarification(null), offerChoices: true);
        }

        $lock = Cache::lock('campus-intent:'.hash('sha256', $request->session()->getId()), 20);
        if (! $lock->get()) {
            return $this->page($request, 'lokasi', status: 429, question: $question,
                intentMessage: 'Pertanyaan sebelumnya sedang diproses. Tunggu sebentar sebelum mencoba lagi.');
        }
        try {
            $now = CarbonImmutable::now('Asia/Jakarta');
            $guidance = $publicQuestion->guidance($question);
            if ($guidance !== null) {
                return $this->page($request, 'lokasi', question: $question, intentMessage: $guidance, keepDraft: false);
            }
            $room = $this->askAboutRooms($request, $assistant, $roomQuestion, $question, $now);
            if ($room !== null) {
                return $room;
            }
            $public = $publicQuestion->parse($question, $now);
            if ($public !== null) {
                return $public['clarification'] !== null
                    ? $this->page($request, $public['tool'], status: 422, question: $question, intentMessage: $public['clarification'], keepDraft: false)
                    : $this->perform($request, $assistant, $public['tool'], $public['fields'], $question);
            }

            if ($topic === null) {
                return $this->page($request, 'lokasi', status: 422, question: $question,
                    intentMessage: $publicQuestion->clarification(null), offerChoices: true);
            }
            if (! $this->intent->available()) {
                return $this->page($request, $topic, status: 503, question: $question,
                    intentMessage: 'Pemrosesan eksternal sedang tidak tersedia. Kamu masih bisa memakai pilihan pencarian di bawah.');
            }

            if (! $this->safeForProvider($request, $question)) {
                return $this->page($request, $topic, status: 422, intentMessage: 'Hapus data pribadi atau kode rahasia sebelum bertanya.');
            }
            if ($this->hasPermission($request)) {
                return $this->external($request, $assistant, $publicQuestion, $question, false);
            }

            $token = (string) Str::uuid();
            $until = $now->addMinutes(10);
            if (! Cache::put($this->pendingKey($token), true, $until)) {
                return $this->page($request, $topic, status: 503, question: $question,
                    intentMessage: 'Persetujuan belum bisa disimpan. Silakan coba lagi nanti.');
            }
            $request->session()->put(self::PENDING, [
                'token' => $token,
                'owner' => $this->owner($request),
                'provider' => config('campus_assistant.provider'),
                'until' => $until->timestamp,
                'question' => $question,
            ]);

            return $this->page($request, $topic, status: 422);
        } finally {
            $lock->release();
        }
    }

    public function confirm(Request $request, CampusAssistant $assistant, CampusPublicQuestion $publicQuestion): Response|RedirectResponse|JsonResponse
    {
        $pending = $this->pending($request);
        $input = $request->except('_token');
        if ($pending === null || ($input['pending'] ?? null) !== $pending['token']
            || array_diff_key($input, ['pending' => true, 'consent' => true, 'cancel' => true, 'remember' => true])) {
            return $this->page($request, 'lokasi', status: 422,
                intentMessage: 'Pertanyaan yang menunggu persetujuan sudah berubah atau kedaluwarsa. Periksa pertanyaan saat ini atau tulis kembali.');
        }
        if (($input['cancel'] ?? null) === '1') {
            $this->clearPending($request);

            if ($request->attributes->get(MobileAssistantSession::class)) {
                return $this->page($request, 'lokasi', intentMessage: 'Pertanyaan tidak dikirim ke penyedia eksternal.');
            }

            return redirect()->route('portal.assistant.index', status: 303);
        }
        if (Validator::make($input, ['consent' => 'accepted'])->fails()) {
            return $this->page($request, 'lokasi', status: 422, intentMessage: 'Centang persetujuan jika kamu ingin mengirim pertanyaan ke penyedia eksternal.');
        }

        $question = $pending['question'];
        $lock = Cache::lock('campus-intent:'.hash('sha256', $request->session()->getId()), 20);
        if (! $lock->get()) {
            return $this->page($request, 'lokasi', status: 429, intentMessage: 'Pertanyaan sebelumnya sedang diproses. Tunggu sebentar sebelum mencoba lagi.');
        }
        try {
            if (! $this->clearPending($request)) {
                return $this->page($request, 'lokasi', status: 422,
                    intentMessage: 'Persetujuan ini sudah digunakan, dibatalkan, atau kedaluwarsa. Tulis kembali pertanyaan jika diperlukan.');
            }
            return $this->external($request, $assistant, $publicQuestion, $question, true,
                in_array($input['remember'] ?? null, ['1', true], true));
        } finally {
            $lock->release();
        }
    }

    private function consentAccount(Request $request): ?\App\Models\User
    {
        return $request->attributes->get(MobileAssistantSession::class)
            ? $request->user()
            : ($this->canSearchRooms($request) ? $request->user('student') : null);
    }

    private function permissionKey(Request $request): string
    {
        $user = $this->consentAccount($request);
        $scope = $user ? $user->role.':'.$user->getAuthIdentifier() : 'guest:'.$this->owner($request);

        return 'assistant:gemini:v1:'.hash_hmac('sha256', $scope, config('app.key'));
    }

    private function hasPermission(Request $request): bool
    {
        return config('campus_assistant.provider') === 'gemini'
            && Cache::get($this->permissionKey($request)) === true;
    }

    private function safeForProvider(Request $request, string $question): bool
    {
        $account = $this->consentAccount($request);
        if ($account !== null) {
            $normalize = static fn (string $value): string => mb_strtolower(preg_replace('/[^\pL\d]/u', '', $value));
            $text = $normalize($question);
            foreach (['name', 'login_id', 'email', 'phone'] as $field) {
                $identity = $normalize((string) $account->getAttribute($field));
                if ($identity !== '' && str_contains($text, $identity)) {
                    return false;
                }
            }
        }

        $question = preg_replace('/\b20\d\d-\d\d-\d\d\b/', ' ', $question);

        if (preg_match('/\b(?:saya|aku|atas nama|milik|hubungi|mahasiswa|dosen)\s+\p{Lu}[\pL-]+(?:\s+\p{Lu}[\pL-]+)?\b/u', $question)
            || preg_match('/\b(?:kode (?:masuk|verifikasi|pemulihan)|alamat rumah|tanggal lahir|nomor induk|kata sandi|passphrase|secret|cookie|session|auth|login|nomor kartu|e-mail)\b/iu', $question)) {
            return false;
        }

        return preg_match('/[^\pL\d ,.?!:()<>\-\/]|(?:\d[ .-]*){6,}|[a-z0-9_-]{22,}|\b(?:otp|pin|sandi|passcode|rahasia|token|kredensial|kunci|api[ -]?key|email|telepon|ponsel|whatsapp|wa|alamat|kontak|namaku|bernama|identitas|ktp|npm|rekening|username|nrp|akun|profil|nomor|hp|www)\b/iu', $question) === 0;
    }

    public function revoke(Request $request): Response|JsonResponse
    {
        $key = $this->permissionKey($request);
        $guard = Cache::lock($key.':lock', 30);
        if (! $guard->get()) {
            return $this->page($request, 'lokasi', status: 429, intentMessage: 'Izin belum dicabut. Coba lagi setelah pemrosesan selesai.');
        }
        try {
            $this->clearPending($request);
            Cache::forget($key);
            if (Cache::has($key)) {
                return $this->page($request, 'lokasi', status: 503, intentMessage: 'Izin belum berhasil dicabut.');
            }

            return $this->page($request, 'lokasi', intentMessage: 'Izin Gemini dicabut. Pertanyaan berikutnya diproses lokal terlebih dahulu.');
        } finally {
            $guard->release();
        }
    }

    private function external(Request $request, CampusAssistant $assistant, CampusPublicQuestion $publicQuestion,
        string $question, bool $explicit, bool $remember = false): Response|JsonResponse
    {
        $topic = $publicQuestion->topic($question);
        $key = $this->permissionKey($request);
        $guard = Cache::lock($key.':lock', 30);
        if (! $guard->get()) {
            return $this->page($request, 'lokasi', status: 429, intentMessage: 'Tunggu hingga pemrosesan sebelumnya selesai.');
        }
        try {
            if (! $this->safeForProvider($request, $question) || (! $explicit && ! $this->hasPermission($request))) {
                return $this->page($request, 'lokasi', status: 422, intentMessage: 'Pengiriman dibatalkan. Periksa izin dan isi pertanyaan.');
            }
            if ($explicit && $remember && config('campus_assistant.provider') === 'gemini') {
                $account = $request->attributes->get(MobileAssistantSession::class) || $this->canSearchRooms($request);
                if (! Cache::put($key, true, $account ? null : now()->addMinutes(config('session.lifetime')))) {
                    return $this->page($request, 'lokasi', status: 503, intentMessage: 'Izin belum dapat disimpan.');
                }
            }
            if (! $this->intent->available()) {
                return $this->page($request, 'lokasi', status: 503, question: $question, intentMessage: 'Pemrosesan eksternal sedang tidak tersedia.');
            }
            if (! $this->reserveDailyRequest()) {
                return $this->page($request, 'lokasi', status: 429, intentMessage: 'Batas harian Tanya Asisten tercapai.');
            }

            $intent = $this->intent->interpret($question, CarbonImmutable::now('Asia/Jakarta'), $this->canSearchRooms($request));
            $request->attributes->set('assistant.external_processed', true);
        } catch (CampusIntentUnavailable $exception) {
            $quotaReached = $exception->getCode() === 429;

            return $this->page($request, 'lokasi', status: $quotaReached ? 429 : 503, question: $question,
                intentMessage: $quotaReached
                    ? 'Kuota penyedia AI tercapai.'
                    : 'Tanya Asisten sedang tidak tersedia. Coba lagi nanti.');
        } finally {
            $guard->release();
        }
        if ($intent === null || ! isset(CampusAssistant::TOOLS[$intent['tool']])) {
            return $this->page($request, $topic ?? 'lokasi', status: 422, question: $question,
                intentMessage: $publicQuestion->clarification($topic), offerChoices: true);
        }
        $tool = $intent['tool'];
        if ($tool === 'ruang' && ! $this->canSearchRooms($request)) {
            return $this->page($request, 'ruang', status: 403, question: $question,
                intentMessage: 'Pencarian kandidat ruang memerlukan sesi mahasiswa aktif.');
        }

        return $this->perform($request, $assistant, $tool, $intent['arguments'], $question);
    }

    private function askAboutRooms(Request $request, CampusAssistant $assistant, CampusRoomQuestion $parser, string $question, CarbonImmutable $now): Response|JsonResponse|null
    {
        $session = $request->session();
        $owner = $this->owner($request);
        $context = $session->get(self::ROOM_CONTEXT);
        $active = $this->canSearchRooms($request) && ($context['owner'] ?? null) === $owner && ($context['until'] ?? 0) > $now->timestamp;
        $parsed = $parser->parse($question, $now, $active);
        if ($parsed === null) {
            if ($active && preg_match('/^(?:(?:tolong )?(?:ubah|ganti|koreksi)|maksud saya)\b/iu', $question) === 1) {
                return $this->page($request, 'ruang', status: 422, question: $question, keepDraft: false,
                    intentMessage: 'Aku belum bisa membaca koreksi itu. Sebutkan bagian yang ingin diubah, misalnya “Pukul 14.00 WIB” atau “Untuk sepuluh orang”.');
            }

            return null;
        }
        if (! $this->canSearchRooms($request)) {
            return $this->page($request, 'ruang', status: 403, question: $question,
                intentMessage: 'Masuk dengan akun mahasiswa aktif untuk mengecek kandidat ruang.');
        }

        $previous = $active && ! $parsed['startsSearch'] ? $context : [];
        $labels = ['date' => 'tanggal', 'start_time' => 'jam mulai (WIB)', 'duration' => 'durasi', 'min_capacity' => 'jumlah peserta', 'building' => 'kode gedung publik atau nama gedung dalam tanda kutip'];
        $fields = $parsed['fields'] + ($previous['fields'] ?? []);
        $ambiguous = array_diff($previous['ambiguous'] ?? [], array_keys($parsed['fields']));
        $ambiguous = array_merge($ambiguous, $parsed['ambiguous']);
        if (isset($parsed['fields']['building'])) {
            try {
                $building = $parsed['fields']['building'];
                $matches = Building::query()->publicNavigationReady()
                    ->where(fn ($query) => $query->where('code', mb_strtoupper($building))->orWhereRaw('LOWER(name) = ?', [$building]))
                    ->limit(2)->pluck('id');
                if ($matches->count() === 1) {
                    $fields['building_id'] = $matches->first();
                } else {
                    $ambiguous[] = 'building';
                }
            } catch (QueryException $exception) {
                report($exception);

                return $this->page($request, 'ruang', status: 503, question: $question, intentMessage: 'Daftar gedung sedang tidak bisa diakses.');
            }
            unset($fields['building']);
        }
        foreach ($ambiguous as $field) {
            unset($fields[$field === 'building' ? 'building_id' : $field]);
        }
        if (isset($fields['date'], $fields['start_time'], $fields['duration'])) {
            $start = CarbonImmutable::parse($fields['date'].' '.$fields['start_time'], 'Asia/Jakarta');
            if (! $start->isSameDay($start->addMinutes($fields['duration']))) {
                $ambiguous[] = 'duration';
                unset($fields['duration']);
            }
        }
        $session->put(self::ROOM_CONTEXT, ['owner' => $owner, 'until' => $now->addMinutes(10)->timestamp, 'fields' => $fields, 'ambiguous' => array_unique($ambiguous)]);

        $needed = array_diff_key($labels, $fields + ['building' => true]) + array_intersect_key($labels, array_flip($ambiguous));
        if ($needed !== []) {
            return $this->page($request, 'ruang', status: 422, question: $question,
                intentMessage: 'Untuk lanjut mencari ruang, sebutkan '.implode(', ', $needed).'.', keepDraft: false);
        }

        return $this->perform($request, $assistant, 'ruang', $fields, $question, localBuilding: true);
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

    private function perform(Request $request, CampusAssistant $assistant, string $tool, array $input, ?string $question = null, bool $localBuilding = false): Response|JsonResponse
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
        if ($localBuilding) {
            $rules['building_id'] = ClassroomAvailabilityFilters::RULES['building_id'];
        }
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
        if ($request->attributes->get(MobileAssistantSession::class)) {
            return $request->user()->role === 'student';
        }

        return EnsureStudentPortalSession::marked($request) && EnsureStudentPortalSession::activeStudent($request);
    }

    private function owner(Request $request): string
    {
        if ($request->attributes->get(MobileAssistantSession::class)) {
            return hash('sha256', $request->session()->getId().':'.$request->user()->role.':'.$request->user()->getAuthIdentifier());
        }

        return hash('sha256', $request->session()->getId().':'.($this->canSearchRooms($request) ? $request->user('student')->getAuthIdentifier() : 'guest'));
    }

    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::PENDING);

        return ($pending['owner'] ?? null) === $this->owner($request)
            && $pending['until'] > CarbonImmutable::now()->timestamp
            && $pending['provider'] === config('campus_assistant.provider') ? $pending : null;
    }

    private function pendingKey(string $token): string
    {
        return 'campus-intent:consent:'.$token;
    }

    private function clearPending(Request $request): bool
    {
        $pending = $this->pending($request);
        $request->session()->forget(self::PENDING);

        // A previously loaded session may still be saved after this request. The permit is independent of that session snapshot.
        return $pending !== null && Cache::forget($this->pendingKey($pending['token']));
    }

    private function page(Request $request, string $tool, array $values = [], ?array $result = null, array $errors = [], int $status = 200, ?string $question = null, ?string $intentMessage = null, bool $keepDraft = true, bool $offerChoices = false): Response|JsonResponse
    {
        if ($request->attributes->get(MobileAssistantSession::class)) {
            $pending = $this->intent->available() ? $this->pending($request) : null;
            $consent = $pending !== null && Cache::has($this->pendingKey($pending['token']));
            $message = $intentMessage ?? ($errors ? implode(' ', $errors) : ($result['message'] ?? 'Pencarian kampus selesai.'));
            $headers = ['Cache-Control' => 'private, no-store'];
            if ($status === 403 || $status >= 429) {
                return response()->json(['success' => false, 'code' => match ($status) {
                    403 => 'ASSISTANT_FORBIDDEN',
                    429 => 'ASSISTANT_LIMIT',
                    default => 'ASSISTANT_UNAVAILABLE',
                }, 'message' => $message], $status, $headers);
            }

            return response()->json(['success' => true, 'data' => [
                'kind' => $consent ? 'consent_required' : ($result !== null ? 'result' : 'message'),
                'message' => $consent ? 'Pertanyaan ini perlu ditafsirkan oleh penyedia eksternal.' : $message,
                'source' => $consent ? null : ($request->attributes->get('assistant.external_processed') ? 'provider_intent' : 'local'),
                'items' => array_map(fn (array $item) => array_intersect_key($item, array_flip(['title', 'label', 'detail', 'room_id', 'room_code', 'building_id'])), $result['items'] ?? []),
                'notice' => $tool === 'ruang' && $result !== null ? 'Kandidat berdasarkan jadwal tercatat. Ketersediaan fisik dan persetujuan reservasi belum dipastikan.' : null,
                'pending' => $consent ? ['token' => $pending['token'], 'provider' => $pending['provider']] : null,
            ]], headers: $headers);
        }

        $session = $request->session();
        $owner = $this->owner($request);
        $now = CarbonImmutable::now()->timestamp;
        $history = $session->get(self::TRANSCRIPT);
        $turns = ($history['owner'] ?? null) === $owner && ($history['until'] ?? 0) > $now ? $history['turns'] : [];
        if ($question !== null) {
            // Keep only a short local transcript. Search results and transcript content are never sent to the provider.
            $summary = $intentMessage ?? ($errors ? implode(' ', $errors) : ($result['message'] ?? 'Pencarian kampus selesai.'));
            $session->put(self::TRANSCRIPT, ['owner' => $owner, 'until' => $now + 600,
                'turns' => array_slice([...$turns, ['question' => $question, 'summary' => $summary]], -4)]);
        }

        $mode = $request->query('mode');
        $structured = $request->routeIs('portal.assistant.lokasi', 'portal.assistant.agenda', 'portal.assistant.ruang')
            || ($request->routeIs('portal.assistant.index') && is_string($mode) && isset(CampusAssistant::TOOLS[$mode]));
        $aiAvailable = $this->intent->available();
        $pending = $aiAvailable ? $this->pending($request) : null;

        return response()->view($structured ? 'portal.assistant.structured' : 'portal.assistant.index', [
            'tool' => $tool,
            'tools' => CampusAssistant::TOOLS,
            'values' => $values,
            'result' => $result,
            'searchErrors' => $errors,
            'canSearchRooms' => $this->canSearchRooms($request),
            'aiAvailable' => $aiAvailable,
            'showRecovery' => $offerChoices || ! $aiAvailable || $status === 429 || $status >= 500 || ($tool === 'ruang' && $status === 403),
            'pending' => $pending !== null && Cache::has($this->pendingKey($pending['token'])) ? $pending : null,
            'providerName' => config('campus_assistant.provider') === 'gemini' ? 'Google Gemini' : 'Anthropic',
            'question' => $question,
            'intentMessage' => $intentMessage,
            'turns' => $turns,
            'retainQuestion' => $status >= 400 && $keepDraft,
        ], $status)->header('Cache-Control', 'private, no-store');
    }
}
