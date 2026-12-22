<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureStudentPortalSession;
use App\Models\Building;
use App\Models\Event;
use App\Models\LostFoundItem;
use App\Services\NavigationReadiness;
use App\Support\PublicEventPoster;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PortalController extends Controller
{
    private const PUBLIC_LOST_FOUND_FIELDS = [
        'public_id', 'item_type', 'category', 'title', 'location_description', 'incident_date',
    ];

    public function __invoke(Request $request): Response|RedirectResponse
    {
        if (EnsureStudentPortalSession::valid($request)) {
            return redirect()->route('portal.account')->header('Cache-Control', 'private, no-store');
        }

        try {
            $events = Event::query()->published()
                ->where('ends_at', '>=', now('UTC'))
                ->orderBy('starts_at')->orderBy('id')->limit(4)
                ->get(['title', 'starts_at', 'ends_at', 'location', 'category']);
        } catch (QueryException $exception) {
            report($exception);
            $events = null;
        }

        $preview = null;
        try {
            if (\App\Services\LostFoundMedia::enabled()) {
                $preview = LostFoundItem::publiclyAvailable()->whereNotNull('item_media')
                    ->latest('id')->select(['public_id', 'item_media'])->cursor()
                    ->first(fn ($report) => (bool) $report->gallery());
            }
        } catch (QueryException $exception) {
            report($exception);
        }

        return $this->page($request, 'portal.home', ['events' => $events, 'preview' => $preview]);
    }

    public function events(Request $request, PublicEventPoster $posters): Response
    {
        $past = $request->query('periode') === 'lampau';
        $now = now('UTC');

        try {
            $query = Event::query()->published()->select([
                'public_id', 'title', 'organizer', 'starts_at', 'ends_at', 'location', 'category', 'poster_path',
            ]);
            $direction = $past ? 'desc' : 'asc';
            $events = $query->where('ends_at', $past ? '<' : '>=', $now)
                ->orderBy($past ? 'ends_at' : 'starts_at', $direction)
                ->orderBy('id', $direction)
                ->simplePaginate(8);

            $events->getCollection()->each(function (Event $event) use ($posters): void {
                $event->setAttribute('has_poster', $posters->isAvailable($event->poster_path));
                unset($event->poster_path);
            });

            if ($past) {
                $events->appends(['periode' => 'lampau']);
            }
        } catch (QueryException $exception) {
            report($exception);

            return $this->page($request, 'portal.events.index', [
                'events' => null, 'past' => $past, 'now' => $now,
            ], 503);
        }

        return $this->page($request, 'portal.events.index', [
            'events' => $events,
            'past' => $past,
            'now' => $now,
        ]);
    }

    public function event(Request $request, string $publicId, PublicEventPoster $posters): Response
    {
        if (! Str::isUuid($publicId)) {
            return $this->page($request, 'portal.events.unavailable', [], 404);
        }

        try {
            $event = Event::query()->published()->where('public_id', $publicId)->first([
                'id', 'public_id', 'title', 'description', 'organizer', 'starts_at', 'ends_at', 'location', 'category', 'poster_path',
            ]);
        } catch (QueryException $exception) {
            report($exception);

            return $this->page($request, 'portal.events.unavailable', ['serviceUnavailable' => true], 503);
        }

        if (! $event) {
            return $this->page($request, 'portal.events.unavailable', [], 404);
        }

        $hasPoster = $posters->isAvailable($event->poster_path);
        unset($event->poster_path);

        $rules = $event->registrationDetails()['registration'] ?? null;
        $personal = null;
        if (($rules['mode'] ?? null) === 'internal' && EnsureStudentPortalSession::valid($request)) {
            $personal = $request->user('student')->eventRegistrations()->whereEventId($event->id)->whereStatus('registered')->first();
        }

        return $this->page($request, 'portal.events.show', [
            'rules' => $rules,
            'personal' => $personal,
            'event' => $event,
            'hasPoster' => $hasPoster,
            'now' => now('UTC'),
        ]);
    }

    public function locations(Request $request): Response
    {
        $input = $request->query('q', '');
        $term = is_string($input) ? trim($input) : '';
        $invalidSearch = ! is_string($input) || mb_strlen($term) > 120;
        $invalidPage = Validator::make($request->query(), ['page' => 'sometimes|required|integer|min:1'])->fails();
        if ($invalidSearch || $invalidPage) {
            return $this->page($request, 'portal.locations.index', [
                'buildings' => null,
                'term' => $invalidSearch ? '' : $term,
                'invalidSearch' => $invalidSearch,
                'invalidPage' => $invalidPage,
            ], 422);
        }

        try {
            $matches = collect();
            $query = Building::query()->publicNavigationReady();
            if ($term !== '') {
                $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $query->whereRaw("(name LIKE ? ESCAPE '!' OR code LIKE ? ESCAPE '!')", [$pattern, $pattern]);
                // Reuse the published, reachable room scope. Never match a private room by name.
                if (! (clone $query)->exists() && Building::query()->publicNavigationReady()
                    ->where('code', Building::EXHIBITION_NAVIGATION_CODE)->where('name', \App\Services\ExhibitionDirectory::NAME)->exists()) {
                    $matches = app(\App\Services\PublicCampusLocationSearch::class)->search($term, 'room', 36);
                    $query = Building::query()->publicNavigationReady()->whereIn('id', $matches->pluck('building_id'));
                }
            }

            $buildings = $query->orderBy('name')->orderBy('id')->simplePaginate(8, ['code', 'name']);
            if ($term !== '') {
                $buildings->appends(['q' => $term]);
            }
        } catch (QueryException $exception) {
            report($exception);

            return $this->page($request, 'portal.locations.index', [
                'buildings' => null, 'term' => $term,
            ], 503);
        }

        return $this->page($request, 'portal.locations.index', compact('buildings', 'term', 'matches'));
    }

    public function location(Request $request, string $code, NavigationReadiness $readiness, ?string $roomId = null): Response
    {
        if (strlen($code) > 30 || ! preg_match('/\A[A-Z0-9]+(?:-[A-Z0-9]+)*\z/', $code)) {
            return $this->page($request, 'portal.locations.unavailable', [], 404);
        }

        try {
            $location = DB::transaction(function () use ($code, $readiness): ?array {
                $building = Building::query()->publicNavigationReady()->where('code', $code)
                    ->first(['id', 'code', 'name', 'description']);
                if (! $building) {
                    return null;
                }

                $publication = $readiness->inspect($building);
                if ($building->code === Building::EXHIBITION_NAVIGATION_CODE) {
                    $publication['nodes']->loadMissing('room.policy');
                }
                $rooms = $publication['publication_issues'] === []
                    ? $publication['nodes']->filter(fn ($node) => isset($publication['coverage']['reachable_node_ids'][$node->id]))
                        ->pluck('room')->unique('id')->sortBy([['name', 'asc'], ['code', 'asc']])->groupBy('floor_id')
                    : collect();

                return [
                    'building' => $building->only(['code', 'name', 'description']),
                    'floors' => $publication['floors']->map(fn ($floor): array => [
                        'label' => $floor->label ?: 'Lantai '.$floor->floor_number,
                        'rooms' => $rooms->get($floor->id, collect())->map(fn ($room) =>
                            $room->only(['id', 'name', 'code']) + \App\Services\ExhibitionDirectory::details($building, $room)),
                    ]),
                ];
            });
        } catch (QueryException $exception) {
            report($exception);

            return $this->page($request, 'portal.locations.unavailable', ['serviceUnavailable' => true], 503);
        }

        if ($roomId !== null && $location) {
            foreach ($location['floors'] as $floor) {
                foreach ($floor['rooms'] as $room) {
                    if ((string) $room['id'] === $roomId) {
                        return $this->page($request, 'portal.locations.detail', [
                            'building' => $location['building'], 'floor' => $floor,
                            'room' => $room, 'info' => $room['directory'] ?? null,
                            'related' => collect($floor['rooms'])->filter(fn ($other) =>
                                $other['id'] !== $room['id'] && isset($other['directory'])
                                && $other['directory']['category'] === ($room['directory']['category'] ?? null)
                            )->take(2),
                        ]);
                    }
                }
            }

            return $this->page($request, 'portal.locations.unavailable', [], 404);
        }

        return $location
            ? $this->page($request, 'portal.locations.show', $location)
            : $this->page($request, 'portal.locations.unavailable', [], 404);
    }

    private function itemColumns(): array
    {
        return \App\Services\LostFoundMedia::enabled()
            ? [...self::PUBLIC_LOST_FOUND_FIELDS, 'item_media']
            : self::PUBLIC_LOST_FOUND_FIELDS;
    }

    public function lostFoundItems(Request $request): Response
    {
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:80'],
            'type' => ['nullable', 'string', Rule::in(array_keys(LostFoundItem::TYPES))],
            'category' => ['nullable', 'string', Rule::in(array_keys(LostFoundItem::CATEGORIES))],
            'page' => ['sometimes', 'required', 'integer', 'min:1'],
        ], [
            'q.string' => 'Kata kunci harus berupa teks.',
            'q.max' => 'Kata kunci paling banyak 80 karakter.',
            'type.string' => 'Pilih satu jenis barang.',
            'type.in' => 'Jenis barang yang dipilih tidak tersedia.',
            'category.string' => 'Pilih satu kategori barang.',
            'category.in' => 'Kategori yang dipilih tidak tersedia.',
            'page' => 'Nomor halaman harus berupa bilangan bulat minimal satu.',
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            $type = $request->query('type');
            $tab = ! $errors->has('type') && filled($type) ? ['type' => $type] : [];

            return $this->page($request, 'portal.lost-found.index', [
                'items' => null, 'filters' => $tab, 'filterErrors' => $errors,
            ], 422);
        }

        $filters = array_filter($validator->safe()->only(['q', 'type', 'category']), fn ($value) => $value !== null && $value !== '');

        try {
            $query = LostFoundItem::query()->publiclyAvailable();
            if (isset($filters['q'])) {
                $pattern = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $query->whereRaw("(title LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!' OR location_description LIKE ? ESCAPE '!')", array_fill(0, 3, $pattern));
            }
            if (isset($filters['type'])) {
                $query->where('item_type', $filters['type']);
            }
            if (isset($filters['category'])) {
                $query->where('category', $filters['category']);
            }
            $items = $query->orderByDesc('created_at')->orderByDesc('id')
                ->simplePaginate(8, $this->itemColumns())->appends($filters);
        } catch (QueryException $exception) {
            report($exception);

            return $this->page($request, 'portal.lost-found.index', ['items' => null, 'filters' => $filters], 503);
        }

        return $this->page($request, 'portal.lost-found.index', compact('items', 'filters'));
    }

    public function lostFoundItem(Request $request, string $publicId): Response
    {
        if (! Str::isUuid($publicId)) {
            return $this->page($request, 'portal.lost-found.unavailable', [], 404);
        }

        try {
            $item = LostFoundItem::query()->publiclyAvailable()->where('public_id', $publicId)
                ->first([...$this->itemColumns(), 'description']);
        } catch (QueryException $exception) {
            report($exception);

            return $this->page($request, 'portal.lost-found.unavailable', ['serviceUnavailable' => true], 503);
        }

        return $item
            ? $this->page($request, 'portal.lost-found.show', ['item' => $item])
            : $this->page($request, 'portal.lost-found.unavailable', [], 404);
    }

    private function page(Request $request, string $view, array $data = [], int $status = 200): Response
    {
        return response()->view($view, $data + [
            'canOpenStudentServices' => ! $request->user('student')
                || EnsureStudentPortalSession::valid($request),
        ], $status)->header('Cache-Control', 'private, no-store');
    }
}
