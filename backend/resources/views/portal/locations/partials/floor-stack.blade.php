@php
    $rawFloors = collect($floors ?? [])->values();
    $maxSchematicBays = max(1, min(10, (int) ($maxSchematicBays ?? 6)));
    $showAnchors = (bool) ($showAnchors ?? true);

    $normalizedFloors = $rawFloors->map(function ($floor, int $index) use ($maxSchematicBays): array {
        $labelRaw = is_array($floor) ? ($floor['label'] ?? '') : ($floor->label ?? '');
        $label = is_string($labelRaw) && trim($labelRaw) !== ''
            ? trim($labelRaw)
            : 'Lantai '.($index + 1);

        $roomsRaw = is_array($floor) ? ($floor['rooms'] ?? []) : ($floor->rooms ?? []);
        $rooms = collect($roomsRaw)->map(function ($room): array {
            $codeRaw = is_array($room) ? ($room['code'] ?? '') : ($room->code ?? '');
            return [
                'code' => is_string($codeRaw) ? trim($codeRaw) : '',
            ];
        })->values();

        $roomCount = $rooms->count();

        return [
            'index' => $index + 1,
            'anchor' => 'lantai-'.($index + 1),
            'short_code' => 'L'.($index + 1),
            'label' => $label,
            'room_count' => $roomCount,
            'bays' => $rooms->take($maxSchematicBays),
            'extra_rooms' => max(0, $roomCount - $maxSchematicBays),
        ];
    });

    $floorCount = $normalizedFloors->count();
    $stackedFloors = $normalizedFloors->reverse()->values();
    $isDense = $floorCount > 6;
@endphp

<section @class(['loc-floor-card', 'loc-floor-stack-dense' => $isDense])
    aria-labelledby="loc-floor-stack-heading"
    data-loc-illustrative="true"
    data-loc-floor-count="{{ $floorCount }}">
    <header class="loc-floor-card-head">
        <div class="loc-floor-card-title-wrap">
            <svg class="loc-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" aria-hidden="true" focusable="false">
                <rect x="3.17" y="4.5" width="16.33" height="3" rx="0.75" stroke="currentColor" stroke-width="1.4" />
                <rect x="3.17" y="11.17" width="16.33" height="3" rx="0.75" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="1.4" />
                <rect x="3.17" y="17.83" width="16.33" height="3" rx="0.75" stroke="currentColor" stroke-width="1.4" />
            </svg>
            <h2 id="loc-floor-stack-heading" class="loc-floor-card-title">Penampang Struktur Lantai</h2>
        </div>
        <span class="loc-disclaimer-badge">ILUSTRATIF · BUKAN DENAH</span>
    </header>

    @if ($floorCount === 0)
        <p class="loc-floor-empty">Belum ada informasi lantai yang tersedia untuk publik.</p>
    @else
        <div class="loc-floor-canvas" aria-hidden="true">
            <p class="loc-floor-canvas-kicker">Struktur lantai (ilustratif · bukan denah faktual)</p>
            <div class="loc-floor-stack-body">
                <div class="loc-floor-stack-roof"></div>
                @foreach ($stackedFloors as $floorItem)
                    <div class="loc-floor-slab-row" data-loc-floor-order="{{ $floorItem['index'] }}">
                        <span class="loc-floor-spine-marker">
                            <span>{{ $floorItem['short_code'] }}</span>
                            <span class="loc-floor-spine-dot"></span>
                        </span>
                        <div class="loc-floor-slab">
                            <div class="loc-floor-slab-head">
                                <span class="loc-floor-slab-label">{{ $floorItem['label'] }}</span>
                                <span class="loc-floor-slab-count">{{ $floorItem['room_count'] }} ruang</span>
                            </div>
                            <div class="loc-floor-bays">
                                @if ($floorItem['room_count'] === 0)
                                    <span class="loc-floor-bay loc-floor-bay-empty">Belum ada ruang publik</span>
                                @else
                                    @foreach ($floorItem['bays'] as $bay)
                                        <span class="loc-floor-bay">{{ $bay['code'] !== '' ? $bay['code'] : 'Ruang' }}</span>
                                    @endforeach
                                    @if ($floorItem['extra_rooms'] > 0)
                                        <span class="loc-floor-bay loc-floor-bay-empty">+{{ $floorItem['extra_rooms'] }} ruang</span>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="loc-floor-canvas-note">Jumlah pelat mengikuti lantai publik · tanpa skala/geometri faktual</p>
        </div>

        @if ($showAnchors)
            <nav class="loc-floor-anchors" aria-label="Lompat ke lantai">
                <div class="loc-floor-anchors-head">
                    <span class="loc-floor-anchors-label">Tautan jangkar lantai</span>
                    <span class="loc-floor-anchors-count">{{ $floorCount }} lantai tersedia</span>
                </div>
                <ul class="loc-floor-anchor-list">
                    @foreach ($normalizedFloors as $floorItem)
                        <li>
                            <a class="loc-floor-anchor-link"
                                href="#{{ $floorItem['anchor'] }}"
                                @if ($floorItem['room_count'] === 0) data-loc-empty="true" @endif>
                                <span>{{ $floorItem['label'] }}</span>
                                <span class="loc-floor-anchor-meta">{{ $floorItem['room_count'] }} ruang</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="loc-floor-anchors-help">Seluruh lantai ditampilkan pada daftar utama; tautan jangkar menggulir ke bagian lantai terkait.</p>
            </nav>
        @endif
    @endif
</section>
