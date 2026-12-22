<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitEvent;
use App\Models\Event;
use App\Models\EventRegistration as Participant;
use App\Models\EventRegistrationSetting as Settings;
use App\Models\EventSubmission as Submission;
use App\Services\EventModeration as Moderation;
use App\Services\EventParticipation as Participation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EventWorkflowController extends Controller
{
    private function page(Request $r, string $screen, string $heading, array $data = [])
    {
        $admin = $r->routeIs('admin.*');

        return response()->view('event-workflow.page', compact('screen', 'heading', 'admin') + $data)->header('Cache-Control', 'private, no-store');
    }

    public function form(Request $r)
    {
        return $this->page($r, 'form', 'Ajukan Agenda');
    }

    public function submit(SubmitEvent $r, Moderation $service)
    {
        $s = $service->submit($r);

        return to_route('agenda.submission', $s->public_id)->with('status', 'Pengajuan diterima. Pantau hasil verifikasi di sini.');
    }

    public function submissions(Request $r)
    {
        $admin = $r->routeIs('admin.*');
        $q = $admin ? Submission::query() : $r->user('student')->eventSubmissions();
        $count = $admin ? Submission::whereStatus('pending')->count() : null;
        if ($admin) {
            $r->boolean('history') ? $q->where('status', '!=', 'pending') : $q->whereStatus('pending');
        }
        if ($r->routeIs('agenda.manage')) {
            $q->whereStatus('approved');
        }
        $rows = $q->with('event')->latest('id')->paginate(10)->withQueryString();

        return $this->page($r, 'submissions', $admin ? 'Verifikasi agenda' : ($r->routeIs('agenda.manage') ? 'Kelola Event Saya' : 'Riwayat pengajuan'), compact('rows', 'count'));
    }

    private function owned(Request $r, string $uuid): Submission
    {
        return ($r->routeIs('admin.*') ? Submission::query() : $r->user('student')->eventSubmissions())->where('public_id', $uuid)->firstOrFail();
    }

    public function submission(Request $r, string $uuid)
    {
        $s = $this->owned($r, $uuid);

        return $this->page($r, 'review', $r->routeIs('admin.*') ? 'Tinjau pengajuan' : 'Detail pengajuan', compact('s'));
    }

    public function poster(Request $r, string $uuid)
    {
        $s = $this->owned($r, $uuid);
        $disk = Storage::disk('local');
        $path = 'event-submissions/'.$s->public_id.'.webp';
        abort_unless($path === $s->poster_path && $disk->exists($path) && ! is_link($disk->path($path)) && ! is_link($disk->path('event-submissions')), 404);

        return $disk->response($path, null, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function decide(Request $r, string $uuid, Moderation $service)
    {
        $yes = $r->routeIs('admin.agenda.approve');
        $r->validate($yes ? ['verified' => 'accepted', 'rules_checked' => 'accepted'] : ['reason' => 'required|string|max:1000'], ['verified.accepted' => 'Periksa mandat penyelenggara.', 'rules_checked.accepted' => 'Periksa metode pendaftaran dan informasi publik.', 'reason.required' => 'Alasan penolakan wajib diisi.']);
        $service->decide($r->user('admin'), $uuid, $yes, $yes ? null : $r->reason);

        return to_route('admin.agenda.submission', $uuid)->with('status', 'Keputusan tersimpan.');
    }

    public function confirm(Request $r, string $uuid)
    {
        $event = Event::published()->where('public_id', $uuid)->firstOrFail();
        $settings = Settings::whereKey($event->id)->whereMode('internal')->firstOrFail();
        $p = $r->user('student')->eventRegistrations()->where('event_id', $event->id)->first();
        if ($p && $p->status !== 'cancelled_by_student') {
            return to_route('agenda.registration', $p->public_id);
        }

        return $this->page($r, 'confirmation', 'Konfirmasi pendaftaran', compact('event', 'settings'));
    }

    public function change(Request $r, string $uuid, Participation $service)
    {
        $cancel = $r->routeIs('*.cancel');
        $d = $r->validate(['request_id' => 'required|uuid', 'confirm' => 'accepted'], ['confirm.accepted' => 'Konfirmasi tindakan Anda terlebih dahulu.']);
        $api = $r->is('api/*');
        $p = $service->change($api ? $r->user() : $r->user('student'), $uuid, $d['request_id'], $cancel);
        if ($api) {
            return $this->json(Participation::present($p));
        }

        return to_route('agenda.registration', $p->public_id)->with('status', 'Status pendaftaran: '.Participant::LABEL[$p->status]);
    }

    private function json($data, array $meta = [])
    {
        return response()->json(['success' => true, 'data' => $data, 'meta' => $meta])->header('Cache-Control', 'private, no-store');
    }

    public function mine(Request $r, string $uuid)
    {
        $event = Event::published()->where('public_id', $uuid)->firstOrFail();
        $p = $r->user()->eventRegistrations()->where('event_id', $event->id)->first();

        return $this->json(['registration' => $p ? Participation::present($p) : null]);
    }

    public function registrations(Request $r)
    {
        $api = $r->is('api/*');
        $q = ($api ? $r->user() : $r->user('student'))->eventRegistrations()->with('event')->latest('updated_at')->latest('id');
        $rows = $q->paginate(10);
        if ($api) {
            return $this->json($rows->getCollection()->map(fn ($p) => Participation::present($p)), ['last_page' => $rows->lastPage()]);
        }

        return $this->page($r, 'registrations', 'Event Saya', compact('rows'));
    }

    public function registration(Request $r, string $uuid)
    {
        $api = $r->is('api/*');
        $p = ($api ? $r->user() : $r->user('student'))->eventRegistrations()->where('public_id', $uuid)->firstOrFail();
        $info = Participation::present($p);
        if ($api) {
            return $this->json($info);
        }
        $history = DB::table('event_activity_log')->where('registration_id', $p->id)->whereNull('context')->orderByDesc('id')->get(['action', 'created_at']);

        return $this->page($r, 'registration', 'Detail pendaftaran', compact('info', 'p', 'history'));
    }

    public function participants(Request $r, string $uuid)
    {
        $admin = $r->routeIs('admin.*');
        $actor = $r->user($admin ? 'admin' : 'student');
        $event = Event::where('public_id', $uuid)->firstOrFail();
        $settings = Settings::findOrFail($event->id);
        if (! $admin) {
            $s = $actor->eventSubmissions()->where('event_id', $event->id)->firstOrFail();
            abort_unless($s->controls($actor) && $settings->mode === 'internal', 404);
        }
        $q = Participant::where('event_id', $event->id)->with('student:id,name');
        if ($r->routeIs('*.csv')) {
            abort_unless($settings->mode === 'internal', 404);
            $r->validate(['confirm' => 'accepted']);
            $records = $q->whereStatus('registered')->orderBy('id')->get();
            Moderation::audit($actor, 'csv', $event->id, context: ['rows' => $records->count()]);

            return response()->streamDownload(function () use ($records) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Kode pendaftaran', 'Nama', 'Status'], ',', '"', '');
                foreach ($records as $p) {
                    $name = preg_replace('/[\p{C}\p{Z}]+/u', ' ', $p->student?->name ?? '');
                    if (preg_match('/^\s*[=+@-]/u', $name)) {
                        $name = "'".$name;
                    }
                    fputcsv($out, [$p->public_id, $name, Participant::LABEL[$p->status]], ',', '"', '');
                }
                fclose($out);
            }, 'peserta.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
        }
        $r->validate(['q' => 'nullable|string|max:80']);
        $cancelled = (clone $q)->whereStatus('cancelled_by_student')->count();
        if ($r->filled('q')) {
            $q->whereHas('student', fn ($s) => $s->where('name', 'like', '%'.$r->q.'%'));
        }
        $rows = $q->latest('id')->paginate(10)->withQueryString();

        return $this->page($r, 'participants', $admin ? 'Peserta kegiatan' : 'Kelola Event Saya', compact('event', 'settings', 'rows', 'cancelled'));
    }

    public function manage(Request $r, string $uuid, Participation $service)
    {
        $quota = $r->routeIs('admin.agenda.quota');
        $d = $r->validate(['reason' => 'required|string|max:1000'] + ($quota ? ['quota' => 'required|integer|min:1|max:2147483647'] : ['confirm' => 'accepted']));
        $service->manage($r->user('admin'),$uuid,$d['quota'] ?? null,$d['reason']);

        return to_route('admin.agenda.participants',$uuid)->with('status','Perubahan tersimpan.');
    }
}
