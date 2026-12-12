@extends('layouts.portal')

@section('title')
    {{ $building['name'] }} · Lokasi kampus · UniPath
@endsection

@section('content')
    @php
        $floorCollection = collect($floors ?? [])->values();
        $floorCount = $floorCollection->count();
        $roomCount = $floorCollection->sum(fn ($floor): int => collect($floor['rooms'] ?? [])->count());
        $hasDescription = filled($building['description'] ?? null);
    @endphp

    <article class="location-edition location-edition-show loc-v3">
        <div class="loc-v3-shell">
            <header class="loc-detail-masthead">
                <div class="loc-detail-masthead-main">
                    <div class="loc-detail-breadcrumb">
                        <a class="loc-back-link" href="{{ route('portal.locations.index') }}">
                            <span aria-hidden="true">←</span> Kembali ke daftar gedung
                        </a>
                        <span class="loc-crumb-sep" aria-hidden="true">/</span>
                        <span class="loc-crumb-code">Kode gedung {{ $building['code'] }}</span>
                    </div>

                    <div class="loc-detail-title-row">
                        <h1>{{ $building['name'] }}</h1>
                        <span class="loc-code-pill" aria-hidden="true">{{ $building['code'] }}</span>
                    </div>

                    @if ($hasDescription)
                        <p class="loc-detail-desc">{{ $building['description'] }}</p>
                    @endif
                </div>

                <dl class="loc-detail-stats" aria-label="Ringkasan publik gedung">
                    <div class="loc-stat-item">
                        <dt>Terpublikasi publik</dt>
                        <dd>{{ $floorCount }} Lantai</dd>
                    </div>
                    <div class="loc-stat-item">
                        <dt>Nama &amp; kode ruang</dt>
                        <dd>{{ $roomCount }} Ruang</dd>
                    </div>
                    <div class="loc-stat-item">
                        <dt>Rute publik</dt>
                        <dd>/lokasi/{{ $building['code'] }}</dd>
                    </div>
                </dl>
            </header>

            <div @class(['loc-detail-workspace', 'loc-detail-workspace-no-anchors' => $floorCount === 0])>
                @if ($floorCount > 0)
                    <nav class="loc-detail-anchors" aria-label="Lompat ke lantai">
                        <div class="loc-floor-anchors-head">
                            <span class="loc-floor-anchors-label">Tautan jangkar lantai</span>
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
                        <p class="loc-floor-anchors-help">Seluruh lantai ditampilkan pada daftar utama; tautan jangkar menggulir ke bagian lantai terkait.</p>
                    </nav>
                @endif

                <section class="loc-detail-directory" aria-labelledby="daftar-lantai">
                    <div class="loc-pane-subheader">
                        <div class="loc-pane-heading-group">
                            <h2 id="daftar-lantai">Lantai dan ruang</h2>
                            <span class="loc-pane-count">{{ $floorCount }} lantai · {{ $roomCount }} ruang terpublikasi · Urut abjad</span>
                        </div>
                        <p class="loc-pane-disclaimer">Atribut publik: Nama ruang &amp; kode ruang</p>
                    </div>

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
                                                <span class="loc-floor-tag" aria-hidden="true">L{{ $loop->iteration }}</span>
                                                <h3>{{ $floor['label'] }}</h3>
                                                <span class="loc-floor-room-count">· {{ $floorRoomsCount }} ruang terpublikasi</span>
                                            </div>
                                            <span class="loc-floor-anchor-id" aria-hidden="true">#lantai-{{ $loop->iteration }}</span>
                                        </header>

                                        @if ($floorRoomsCount === 0)
                                            <p class="loc-floor-rooms-empty">Belum ada informasi ruang yang tersedia untuk publik di lantai ini.</p>
                                        @else
                                            <ul class="loc-room-grid">
                                                @foreach ($floorRooms as $room)
                                                    <li class="loc-room-row">
                                                        <div class="loc-room-name-wrap">
                                                            <span class="loc-room-index" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                                                            <strong class="loc-room-name">{{ $room['name'] }}</strong>
                                                        </div>
                                                        <span class="loc-room-code">{{ $room['code'] }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>

                <div class="loc-detail-stack-area">
                    @include('portal.locations.partials.floor-stack', [
                        'floors' => $floorCollection,
                        'showAnchors' => false,
                    ])
                </div>

                <div class="loc-detail-android-area">
                    @include('portal.locations.android', ['context' => 'detail'])
                </div>
            </div>
        </div>
    </article>
@endsection
