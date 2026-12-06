<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Event;
use Carbon\CarbonImmutable;

final class CampusAssistant
{
    public const TOOLS = ['lokasi' => 'Cari lokasi', 'ruang' => 'Cari ruang', 'agenda' => 'Cari agenda'];

    private const LIMIT = 5;

    public function __construct(
        private PublicCampusLocationSearch $locations,
        private ClassroomFinder $classrooms,
    ) {}

    /** Entry point for validated, authorized structured arguments, regardless of how intent is collected. */
    public function search(string $tool, array $filters): array
    {
        return match ($tool) {
            'lokasi' => $this->findLocations($filters['q']),
            'ruang' => $this->findRooms($filters),
            'agenda' => $this->findEvents($filters),
        };
    }

    private function findLocations(string $term): array
    {
        $matches = $this->locations->search($term, null, self::LIMIT);
        $codes = Building::query()->publicNavigationReady()
            ->whereIn('id', $matches->pluck('building_id'))->pluck('code', 'id');
        $items = $matches->filter(fn (array $item) => $codes->has($item['building_id']))
            ->map(fn (array $item) => [
                'title' => $item['name'],
                'label' => $item['type'] === 'room' ? 'Ruang' : 'Gedung',
                'detail' => implode(' · ', array_filter([$item['code'], $item['building_name'] ?? null, $item['floor_label'] ?? null])),
                'url' => route('portal.locations.show', $codes[$item['building_id']]),
                'action' => 'Lihat detail gedung',
            ])->all();

        return ['items' => $items, 'message' => $items ? null : 'Tidak ada lokasi publik yang cocok. Coba nama atau kode yang lebih singkat.'];
    }

    private function findRooms(array $filters): array
    {
        $result = $this->classrooms->search($filters);
        $capacities = ClassroomFinder::eligible()
            ->whereKey($result['data']->pluck('id')->all())->pluck('capacity', 'id');
        $items = $result['data']->filter(fn (array $room) => (int) $capacities->get($room['id']) >= $filters['min_capacity'])
            ->sortBy(fn (array $room) => (int) $capacities[$room['id']])
            ->take(self::LIMIT)->map(fn (array $room) => [
                'title' => $room['name'],
                'label' => 'Kandidat ruang',
                'detail' => "{$room['code']} · {$room['building']} · {$room['floor']} · Kapasitas tercatat {$capacities[$room['id']]} orang",
            ])->all();

        return [
            'items' => $items,
            'message' => $result['message'],
            'coverage' => $result['coverage'],
            'searchUrl' => route('portal.classrooms.index', $filters),
        ];
    }

    private function findEvents(array $filters): array
    {
        $start = $filters['date'] ?? $filters['date_from'] ?? null;
        $end = $filters['date'] ?? $filters['date_to'] ?? null;
        $from = $start === null ? null : CarbonImmutable::parse($start, Event::TIMEZONE)->startOfDay();
        $until = $end === null ? null : CarbonImmutable::parse($end, Event::TIMEZONE)->startOfDay()->addDay();
        $term = $filters['q'] ?? null;
        $pattern = $term === null ? null : '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $items = Event::query()->published()
            ->when($pattern !== null, fn ($query) => $query->whereRaw("title LIKE ? ESCAPE '!'", [$pattern]))
            ->where('ends_at', '>=', $from?->utc() ?? now('UTC'))
            ->when($until !== null, fn ($query) => $query->where('starts_at', '<', $until->utc()))
            ->orderBy('starts_at')->orderBy('id')->limit(self::LIMIT)
            ->get(['public_id', 'title', 'starts_at', 'ends_at', 'location'])
            ->map(fn (Event $event) => [
                'title' => $event->title,
                'label' => 'Agenda',
                'detail' => $event->starts_at->tz(Event::TIMEZONE)->format('d/m/Y H:i')
                    .' – '.$event->ends_at->tz(Event::TIMEZONE)->format('d/m/Y H:i').' WIB · '.$event->location,
                'url' => route('portal.events.show', $event->public_id),
                'action' => 'Lihat detail agenda',
            ])->all();

        return ['items' => $items, 'message' => $items ? null : 'Tidak ada agenda terbit yang cocok. Coba ubah judul atau tanggal.'];
    }
}
