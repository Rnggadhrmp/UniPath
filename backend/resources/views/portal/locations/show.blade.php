@extends('layouts.portal')

@section('title')
    {{ $building['name'] }} · Lokasi kampus · UniPath
@endsection

@section('content')
    <x-portal.campus-motion />
    @php
        $floorCollection = collect($floors ?? [])->values();
        $directory = $floorCollection->flatMap(fn ($floor) => $floor['rooms'] ?? [])->pluck('directory')->filter();
        $floorCount = $floorCollection->count();
        $roomCount = $floorCollection->sum(fn ($floor): int => collect($floor['rooms'] ?? [])->count());
        $query = request()->query();
        $returnQuery = [];
        if (is_string($query['q'] ?? null) && mb_strlen($query['q']) <= 120 && trim($query['q']) !== '') {
            $returnQuery['q'] = trim($query['q']);
        }
        $page = filter_var($query['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
        if ($page !== false) {
            $returnQuery['page'] = $page;
        }
        $hasDescription = filled($building['description'] ?? null);
    @endphp

    <article class="location-edition location-edition-show loc-v4">
        <div class="loc-v4-shell">
            <header class="loc-detail-masthead">
                <div class="loc-detail-masthead-main">
                    <div class="loc-detail-breadcrumb">
                        <x-portal.back-link :href="route('portal.locations.index', $returnQuery)">Kembali ke daftar gedung</x-portal.back-link>
                        <span class="loc-crumb-code">{{ $directory->isNotEmpty() ? 'Kode simulasi' : 'Kode gedung' }} {{ $building['code'] }}</span>
                    </div>

                    <div class="loc-detail-title-row">
                        <h1>{{ $building['name'] }}</h1>
                    </div>

                    @if ($hasDescription)
                        <p class="loc-detail-desc">{{ $building['description'] }}</p>
                    @endif
                </div>

                <dl class="loc-detail-stats" aria-label="Ringkasan publik gedung">
                    <div class="loc-stat-item">
                        <dt>Lantai terpublikasi</dt>
                        <dd>{{ $floorCount }} Lantai</dd>
                    </div>
                    <div class="loc-stat-item">
                        <dt>Ruang terpublikasi</dt>
                        <dd>{{ $roomCount }} Ruang</dd>
                    </div>
                    <div class="loc-stat-item">
                        <dt>Rute publik</dt>
                        <dd>/lokasi/{{ $building['code'] }}</dd>
                    </div>
                </dl>
                <div class="loc-detail-stack-area">
                    @include('portal.locations.partials.floor-stack', [
                        'floors' => $floorCollection,
                        'showAnchors' => false,
                    ])
                </div>
            </header>

            <div @class(['loc-detail-workspace', 'loc-detail-workspace-no-anchors' => $floorCount === 0])>
                @if ($floorCount > 0)
                    <nav class="loc-detail-anchors" aria-label="Lompat ke lantai">
                        <div class="loc-floor-anchors-head">
                            <span class="loc-floor-anchors-label">Lompat ke lantai</span>
                            <span class="loc-floor-anchors-count">{{ $floorCount }} lantai tersedia</span>
                        </div>
                        <ul class="loc-floor-anchor-list">
                            @foreach ($floorCollection as $floor)
                                @php
                                    $floorRoomsCount = collect($floor['rooms'] ?? [])->count();
                                @endphp
                                <li>
                                    <a class="loc-floor-anchor-link"
                                        href="#lantai-{{ $loop->iteration }}"
                                        @if ($floorRoomsCount === 0) data-loc-empty="true" @endif>
                                        <span>{{ $floor['label'] }}</span>
                                        <span class="loc-floor-anchor-meta">{{ $floorRoomsCount }} ruang</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endif

                <section class="loc-detail-directory" aria-labelledby="daftar-lantai">
                    <div class="loc-pane-subheader">
                        <div class="loc-pane-heading-group">
                            <h2 id="daftar-lantai">Lantai dan ruang</h2>
                            <span class="loc-pane-count">{{ $floorCount }} lantai · {{ $roomCount }} ruang terpublikasi · Urut abjad</span>
                        </div>
                        <p class="loc-pane-disclaimer">@if($directory->isNotEmpty()) Denah simulasi · Bukan petunjuk arah fisik @else Atribut publik: Nama ruang &amp; kode ruang @endif</p>
                    </div>

                    @if($directory->isNotEmpty())
                        <div class="ft-filters" hidden>
                            <label>Cari ruang<input type="search" value="{{ isset($returnQuery['q']) && !str_contains(mb_strtolower($building['name'].' '.$building['code']), mb_strtolower($returnQuery['q'])) ? $returnQuery['q'] : '' }}" placeholder="Nama atau kode ruang" maxlength="120"></label>
                            <label>Kategori<select>
                                <option value="">Semua kategori</option>
                                <option value="featured">Tujuan utama</option>
                                @foreach($directory->pluck('category')->unique() as $category)
                                    <option>{{ $category }}</option>
                                @endforeach
                            </select></label>
                            <output aria-live="polite"></output>
                        </div>
                    @endif
                    <div class="loc-detail-directory-body">
                        @if ($floorCount === 0)
                            <div class="loc-state-panel loc-state-empty" role="status">
                                <p class="loc-state-title">Belum ada daftar lantai publik</p>
                                <p>Belum ada informasi lantai yang tersedia untuk publik.</p>
                            </div>
                        @else
                            <ul class="loc-floor-sections">
                                @foreach ($floorCollection as $floor)
                                    @php
                                        $floorRooms = collect($floor['rooms'] ?? [])->values();
                                        $floorRoomsCount = $floorRooms->count();
                                    @endphp
                                    <li id="lantai-{{ $loop->iteration }}" class="loc-floor-section">
                                        <header class="loc-floor-section-head">
                                            <div class="loc-floor-section-title">
                                                <h3>{{ $floor['label'] }}</h3>
                                                <span class="loc-floor-room-count">· {{ $floorRoomsCount }} ruang terpublikasi</span>
                                            </div>
                                        </header>

                                        @if ($floorRoomsCount === 0)
                                            <p class="loc-floor-rooms-empty">Belum ada informasi ruang yang tersedia untuk publik di lantai ini.</p>
                                        @else
                                            <ul class="loc-room-grid">
                                                @foreach ($floorRooms as $room)
                                                    @isset($room['directory'])
                                                        @include('portal.locations.room', ['info' => $room['directory']])
                                                    @else
                                                    <li class="loc-room-row">
                                                        <div class="loc-room-name-wrap">
                                                            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round">
                                                                <path d="M3 23V3h16v20M1 23h22M7 22V6l9-2v18M13 14h1"/>
                                                            </svg>
                                                            <strong class="loc-room-name">{{ $room['name'] }}</strong>
                                                        </div>
                                                        <span class="loc-room-code">{{ $room['code'] }}</span>
                                                    </li>
                                                    @endisset
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>

                <div class="loc-detail-android-area">
                    @include('portal.locations.android')
                    @include('portal.partials.android-demo')
                </div>
            </div>
        </div>
    </article>
@endsection
