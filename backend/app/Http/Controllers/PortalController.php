<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Event;
use App\Services\NavigationReadiness;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PortalController extends Controller
{
    public function __invoke(Request $request): Response
    {
        try {
            $events = Event::query()->published()
                ->where('ends_at', '>=', now('UTC'))
                ->orderBy('starts_at')->orderBy('id')->limit(4)
                ->get(['title', 'starts_at', 'ends_at', 'location', 'category']);
        } catch (QueryException $exception) {
            report($exception);
            $events = null;
        }

        return $this->page($request, 'portal.home', ['events' => $events]);
    }

    public function events(Request $request): Response
    {
        $past = $request->query('periode') === 'lampau';
        $now = now('UTC');

        try {
            $query = Event::query()->published()->select([
                'public_id', 'title', 'organizer', 'starts_at', 'ends_at', 'location', 'category',
            ]);
            $direction = $past ? 'desc' : 'asc';
            $events = $query->where('ends_at', $past ? '<' : '>=', $now)
                ->orderBy($past ? 'ends_at' : 'starts_at', $direction)
                ->orderBy('id', $direction)
                ->simplePaginate(8);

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

    public function event(Request $request, string $publicId): Response
    {
        if (! Str::isUuid($publicId)) {
            return $this->page($request, 'portal.events.unavailable', [], 404);
        }

        try {
            $event = Event::query()->published()->where('public_id', $publicId)->first([
                'public_id', 'title', 'description', 'organizer', 'starts_at', 'ends_at', 'location', 'category', 'poster_path',
            ]);
        } catch (QueryException $exception) {
            report($exception);

            return $this->page($request, 'portal.events.unavailable', ['serviceUnavailable' => true], 503);
        }

        if (! $event) {
            return $this->page($request, 'portal.events.unavailable', [], 404);
        }

        $path = $event->poster_path;
        $hasPoster = is_string($path) && str_starts_with($path, 'event-posters/')
            && ! str_contains($path, '..') && Storage::disk('local')->exists($path);

        return $this->page($request, 'portal.events.show', [
            'event' => $event,
            'hasPoster' => $hasPoster,
            'now' => now('UTC'),
        ]);
    }

    public function locations(Request $request): Response
    {
        $input = $request->query('q', '');
        $term = is_string($input) ? trim($input) : '';
        if (! is_string($input) || mb_strlen($term) > 120) {
            return $this->page($request, 'portal.locations.index', [
                'buildings' => null, 'term' => '', 'invalidSearch' => true,
            ], 422);
        }

        try {
            $query = Building::query()->publicNavigationReady();
            if ($term !== '') {
                $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $query->whereRaw("(name LIKE ? ESCAPE '!' OR code LIKE ? ESCAPE '!')", [$pattern, $pattern]);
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

        return $this->page($request, 'portal.locations.index', compact('buildings', 'term'));
    }

    public function location(Request $request, string $code, NavigationReadiness $readiness): Response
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
                $rooms = $publication['publication_issues'] === []
                    ? $publication['nodes']->filter(fn ($node) => isset($publication['coverage']['reachable_node_ids'][$node->id]))
                        ->pluck('room')->unique('id')->sortBy([['name', 'asc'], ['code', 'asc']])->groupBy('floor_id')
                    : collect();

                return [
                    'building' => $building->only(['code', 'name', 'description']),
                    'floors' => $publication['floors']->map(fn ($floor): array => [
                        'label' => $floor->label ?: 'Lantai '.$floor->floor_number,
                        'rooms' => $rooms->get($floor->id, collect())->map->only(['name', 'code']),
                    ]),
                ];
            });
        } catch (QueryException $exception) {
            report($exception);

            return $this->page($request, 'portal.locations.unavailable', ['serviceUnavailable' => true], 503);
        }

        return $location
            ? $this->page($request, 'portal.locations.show', $location)
            : $this->page($request, 'portal.locations.unavailable', [], 404);
    }

    private function page(Request $request, string $view, array $data = [], int $status = 200): Response
    {
        $user = $request->user('web');

        return response()->view($view, $data + [
            'hasActiveSession' => (bool) $user?->is_active,
            'canAccessAdmin' => $user?->is_active && $user->role === 'admin',
        ], $status)->header('Cache-Control', 'private, no-store');
    }
}
