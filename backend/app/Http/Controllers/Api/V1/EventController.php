<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Support\PublicEventPoster;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:80'],
            'period' => ['nullable', 'in:upcoming,past'],
            'month' => ['nullable', 'date_format:Y-m', 'regex:/^[1-9][0-9]{3}-[0-9]{2}$/D'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:30'],
        ], ['month.date_format' => 'Gunakan bulan dalam format TTTT-BB.', 'month.regex' => 'Tahun kalender harus terdiri dari empat angka dan dimulai dari 1–9.',
            'q.string' => 'Kata kunci harus berupa teks.', 'q.max' => 'Kata kunci maksimal 120 karakter.']);

        $query = Event::query()->published()->with('building');
        if (($term = trim($filters['q'] ?? '')) !== '') {
            $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereRaw("(title LIKE ? ESCAPE '!' OR organizer LIKE ? ESCAPE '!' OR category LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!')",
                [$pattern, $pattern, $pattern, $pattern]);
        }
        if (isset($filters['category'])) {
            $query->where('category', $filters['category']);
        }
        if (isset($filters['month'])) {
            $start = CarbonImmutable::createFromFormat('!Y-m', $filters['month'], Event::TIMEZONE);
            $query->where('starts_at', '<', $start->addMonth()->utc())
                ->where('ends_at', '>', $start->utc());
        }
        $now = CarbonImmutable::now('UTC');
        if (($filters['period'] ?? null) === 'upcoming') {
            $query->where('ends_at', '>=', $now);
        } elseif (($filters['period'] ?? null) === 'past') {
            $query->where('ends_at', '<', $now);
        }

        $events = $query->orderBy('starts_at')->orderBy('id')->paginate(
            perPage: (int) ($filters['per_page'] ?? 15),
            page: (int) ($filters['page'] ?? 1),
        );

        return response()->json([
            'success' => true,
            'data' => $events->getCollection()->map(fn (Event $event): array => $this->eventData($event))->values(),
            'meta' => [
                'current_page' => $events->currentPage(),
                'per_page' => $events->perPage(),
                'total' => $events->total(),
                'last_page' => $events->lastPage(),
                'published_total' => Event::query()->published()->count(),
            ],
        ]);
    }

    public function categories(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Event::query()->published()->select('category')->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function show(string $publicId): JsonResponse
    {
        $event = Event::query()->published()->with('building')->where('public_id', $publicId)->firstOrFail();

        return response()->json(['success' => true, 'data' => $this->eventData($event, includeDescription: true) + $event->registrationDetails()]);
    }

    public function poster(string $publicId, PublicEventPoster $posters): StreamedResponse
    {
        $event = Event::query()->published()->where('public_id', $publicId)->firstOrFail();
        $poster = $posters->resolve($event->poster_path);
        abort_if($poster === null, 404);

        $stream = @fopen($poster['real_path'], 'rb');
        abort_if($stream === false, 404);

        return response()->stream(function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $poster['mime'],
            'Content-Length' => (string) $poster['size'],
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function eventData(Event $event, bool $includeDescription = false): array
    {
        $startsAt = CarbonImmutable::parse($event->starts_at)->utc();
        $endsAt = CarbonImmutable::parse($event->ends_at)->utc();
        $building = $event->building;

        return [
            'id' => $event->public_id,
            'title' => $event->title,
            'category' => $event->category,
            'organizer' => $event->organizer,
            ...($includeDescription ? ['description' => $event->description] : []),
            'starts_at' => $startsAt->toIso8601String(),
            'ends_at' => $endsAt->toIso8601String(),
            'starts_at_wib' => $startsAt->setTimezone(Event::TIMEZONE)->format('d-m-Y H:i'),
            'ends_at_wib' => $endsAt->setTimezone(Event::TIMEZONE)->format('d-m-Y H:i'),
            'location' => $event->location,
            'building' => $building && $building->isPubliclyNavigable() ? [
                'name' => $building->name,
                // Graph publication has additional integrity rules; this endpoint
                // does not claim that building navigation is ready.
                'navigation_available' => false,
            ] : null,
            'information_url' => $event->information_url,
            'poster_url' => $event->poster_path
                ? '/api/v1/events/'.$event->public_id.'/poster'
                : null,
        ];
    }
}
