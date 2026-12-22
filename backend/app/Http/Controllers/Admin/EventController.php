<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveEventRequest;
use App\Models\Building;
use App\Models\Event;
use App\Models\EventRegistrationSetting;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:180'],
            'category' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(array_keys(Event::STATUSES))],
        ], [
            'q.string' => 'Kata pencarian harus berupa teks.',
            'q.max' => 'Kata pencarian maksimal 180 karakter.',
            'category.string' => 'Kategori harus berupa teks.',
            'category.max' => 'Kategori maksimal 80 karakter.',
            'status.in' => 'Pilih status Draf atau Terbit.',
        ]);

        if ($validator->fails()) {
            return to_route('admin.events.index')->withErrors($validator);
        }

        $filters = $validator->validated();
        $categories = Event::query()->select('category')->distinct()->orderBy('category')->pluck('category');
        $query = Event::query();
        if (($search = $filters['q'] ?? '') !== '') {
            $query->where(fn (Builder $events) => $events
                ->whereLike('title', '%'.$search.'%')->orWhereLike('organizer', '%'.$search.'%'));
        }
        if (isset($filters['category'])) {
            $query->where('category', $filters['category']);
        }
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $events = $query->orderByDesc('starts_at')->orderByDesc('id')->paginate(12)->appends($filters);

        return view('admin.events.index', compact('events', 'categories', 'filters'));
    }

    public function create(): View
    {
        return $this->form(new Event(['status' => 'draft']));
    }

    public function store(SaveEventRequest $request): RedirectResponse
    {
        $data = $this->eventData($request);

        try {
            $event = DB::transaction(fn (): Event => Event::query()->create($data));
        } catch (Throwable $exception) {
            $this->deletePoster($data['poster_path'] ?? null);

            throw $exception;
        }

        return to_route('admin.events.show', $event)->with('status', 'Kegiatan berhasil ditambahkan.');
    }

    public function show(Event $event): View
    {
        return view('admin.events.show', ['event' => $event->load('building')]);
    }

    public function edit(Event $event): View
    {
        return $this->form($event);
    }

    public function update(SaveEventRequest $request, Event $event): RedirectResponse
    {
        $data = $this->eventData($request);
        try {
            $oldPoster = DB::transaction(function () use ($event, $data): ?string {
                $current = Event::query()->lockForUpdate()->findOrFail($event->id);
                $this->guardManaged($current);
                $oldPoster = isset($data['poster_path']) ? $current->poster_path : null;
                $current->update($data);

                return $oldPoster;
            });
        } catch (Throwable $exception) {
            $this->deletePoster($data['poster_path'] ?? null);

            throw $exception;
        }

        $this->deletePoster($oldPoster);

        return to_route('admin.events.show', $event)->with('status', 'Perubahan kegiatan berhasil disimpan.');
    }

    public function confirmDelete(Event $event): View
    {
        return view('admin.events.delete', compact('event'));
    }

    public function destroy(Event $event): RedirectResponse
    {
        $poster = DB::transaction(function () use ($event): ?string {
            $current = Event::query()->lockForUpdate()->findOrFail($event->id);
            $this->guardManaged($current);
            $current->delete();

            return $current->poster_path;
        });

        $this->deletePoster($poster);

        return to_route('admin.events.index')->with('status', 'Kegiatan berhasil dihapus.');
    }

    public function publication(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate(
            ['status' => ['required', Rule::in(array_keys(Event::STATUSES))]],
            ['status.required' => 'Pilih status publikasi.', 'status.in' => 'Pilih status Draf atau Terbit.'],
        );
        DB::transaction(function () use ($event, $data) {
            $current = Event::query()->lockForUpdate()->findOrFail($event->id);
            $this->guardManaged($current);
            $current->update($data);
        });

        return to_route('admin.events.show', $event)->with('status', 'Status publikasi berhasil diperbarui.');
    }

    private function guardManaged(Event $event): void
    {
        if (EventRegistrationSetting::enabled() && EventRegistrationSetting::whereKey($event->id)->exists()) {
            throw ValidationException::withMessages(['agenda' => 'Gunakan pengelolaan agenda yang telah diverifikasi.']);
        }
    }

    public function poster(Event $event): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($event->poster_path && $disk->exists($event->poster_path), 404, 'Poster kegiatan tidak ditemukan.');

        return $disk->response($event->poster_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function form(Event $event): View
    {
        $buildings = Building::query()->orderBy('name')->get(['id', 'name', 'code']);

        return view('admin.events.form', compact('event', 'buildings'));
    }

    private function eventData(SaveEventRequest $request): array
    {
        $data = $request->safe()->except('poster');
        foreach (['starts_at', 'ends_at'] as $field) {
            $data[$field] = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data[$field], Event::TIMEZONE)
                ->utc()->format('Y-m-d H:i:s');
        }

        if ($request->hasFile('poster')) {
            $path = $request->file('poster')->store('event-posters', 'local');
            if ($path === false) {
                throw ValidationException::withMessages(['poster' => 'Poster gagal disimpan. Silakan coba lagi.']);
            }
            $data['poster_path'] = $path;
        }

        return $data;
    }

    private function deletePoster(?string $path): void
    {
        if ($path === null) {
            return;
        }

        try {
            if (Event::query()->where('poster_path', $path)->exists()) {
                return;
            }

            if (! Storage::disk('local')->delete($path)) {
                logger()->warning('Poster kegiatan gagal dibersihkan.', ['path' => $path]);
            }
        } catch (Throwable $exception) {
            logger()->warning('Poster kegiatan dipertahankan karena status referensinya tidak dapat diverifikasi.', [
                'path' => $path,
                'exception' => $exception::class,
            ]);
        }
    }
}
