@extends('layouts.admin-auth')

@section('title', 'Ringkasan kampus')

@section('content')
@include('admin.partials.shell-start')

<div class="dash-root">
    {{-- 1. UniPath Editorial Hero Banner --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Pusat operasional · FT UNP</p>
            <h1>Ringkasan kampus</h1>
            <p>Periksa hal yang memerlukan tindak lanjut, lalu lanjutkan ke pengelolaan kampus.</p>
        </div>
        <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true" focusable="false">
            <path d="M12 48H52V28H88V14H128V44H170" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" opacity="0.72"/>
            <path d="M36 48V56H104V44" stroke="currentColor" stroke-width="1.2" stroke-dasharray="3 4" opacity="0.48"/>
            <circle cx="12" cy="48" r="4" fill="currentColor" opacity="0.85"/>
            <circle cx="88" cy="14" r="3.5" fill="currentColor" opacity="0.6"/>
            <circle cx="170" cy="44" r="4.5" stroke="currentColor" stroke-width="1.6" fill="none"/>
            <circle cx="170" cy="44" r="1.8" fill="currentColor"/>
        </svg>
    </header>

    {{-- 2. Quick Shortcuts Ribbon --}}
    <div class="dash-shortcuts-bar">
        <nav class="dash-shortcuts-nav" aria-label="Akses cepat administrasi">
            <span class="dash-shortcuts-label">Akses cepat:</span>
            <a class="dash-shortcut-pill" href="{{ route('admin.reports.index') }}">Pelaporan <span aria-hidden="true">→</span></a>
            <a class="dash-shortcut-pill" href="{{ route('admin.reservations.index') }}">Reservasi <span aria-hidden="true">→</span></a>
            <a class="dash-shortcut-pill" href="{{ route('admin.events.index') }}">Kegiatan <span aria-hidden="true">→</span></a>
            <a class="dash-shortcut-pill" href="{{ route('admin.buildings.index') }}">Gedung <span aria-hidden="true">→</span></a>
        </nav>
        <p class="dash-shortcuts-note">Status data tersimpan saat halaman dibuka</p>
    </div>

    @if ($unavailable ?? false)
        <div role="alert" class="admin-message">
            <p class="font-semibold">Data ringkasan sementara tidak tersedia.</p>
            <a href="{{ route('admin.dashboard') }}" class="admin-action mt-3">Coba lagi</a>
        </div>
    @else
        @php
            $totalBuildings = (int) $statuses->sum();
            $publishedBuildings = (int) $statuses->get('published', 0);
            $draftBuildings = (int) $statuses->get('draft', 0);
            $otherBuildingStatuses = (int) $statuses->except(['published', 'draft'])->sum();

            $activeFloors = (int) ($counts['Lantai aktif'] ?? 0);
            $activeRooms = (int) ($counts['Ruang aktif'] ?? 0);
            $activeNodes = (int) ($counts['Node aktif'] ?? 0);
            $activeEdges = (int) ($counts['Edge aktif'] ?? 0);
            $activeQr = (int) ($counts['Checkpoint QR aktif'] ?? 0);

            $navMax = max(1, $activeFloors, $activeRooms, $activeQr);
            $navMetrics = [
                ['label' => 'Lantai aktif', 'value' => $activeFloors, 'tone' => 'indigo', 'route' => route('admin.buildings.index'), 'link' => 'Via gedung'],
                ['label' => 'Ruang aktif', 'value' => $activeRooms, 'tone' => 'teal', 'route' => route('admin.rooms.index'), 'link' => 'Daftar ruangan'],
                ['label' => 'Checkpoint QR', 'value' => $activeQr, 'tone' => 'amber', 'route' => route('admin.qr-checkpoints.index'), 'link' => 'Daftar QR'],
            ];

            $pendingReservations = (int) $reservationFollowUp->get('pending', 0);
            $reviewingReservations = (int) $reservationFollowUp->get('reviewing', 0);
            $totalFollowUp = (int) $reportFollowUp + $pendingReservations + $reviewingReservations;

            $graph = [
                ['label' => 'Node aktif', 'value' => $activeNodes, 'tone' => 'indigo'],
                ['label' => 'Jalur aktif', 'value' => $activeEdges, 'tone' => 'teal'],
                ['label' => 'Checkpoint QR', 'value' => $activeQr, 'tone' => 'amber'],
            ];
            $graphTotal = $activeNodes + $activeEdges + $activeQr;
            $graphScale = max(1, $activeNodes, $activeEdges, $activeQr);
            $roomScale = max(1, (int) $floorsByRoomCount->max('active_rooms_count'));
        @endphp

        {{-- 3. Asymmetric Overview: Deep Plum Building Highlight + Active Navigation Data --}}
        <section class="dash-overview-grid" aria-label="Ringkasan inventaris dan navigasi">
            <article class="dash-plum-hero" aria-labelledby="plum-inventory-title">
                <div class="dash-plum-copy">
                    <div>
                        <p id="plum-inventory-title" class="dash-plum-eyebrow">01 · Inventaris gedung</p>
                        <p class="dash-plum-figure mt-2">{{ number_format($totalBuildings, 0, ',', '.') }} gedung</p>
                        <p class="dash-plum-desc mt-2">
                            Tercatat di direktori utama FT UNP.
                            @if ($otherBuildingStatuses > 0)
                                {{ number_format($otherBuildingStatuses, 0, ',', '.') }} gedung menyimpan status lain.
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('admin.buildings.index') }}" class="dash-plum-link">
                        <span>Daftar gedung</span>
                        <span aria-hidden="true">→</span>
                    </a>
                </div>
                <div class="dash-plum-visual">
                    <span class="dash-plum-pill">
                        <span class="dash-plum-pill-dot" aria-hidden="true"></span>
                        <span>{{ $publishedBuildings }} terbit · {{ $draftBuildings }} draf</span>
                    </span>
                    <svg class="dash-plum-schematic" viewBox="0 0 248 106" fill="none" aria-hidden="true" focusable="false">
                        <rect x="8" y="8" width="96" height="44" rx="4" stroke="#8B85F5" stroke-opacity="0.28" stroke-width="1"/>
                        <rect x="116" y="8" width="124" height="44" rx="4" stroke="#8B85F5" stroke-opacity="0.28" stroke-width="1"/>
                        <rect x="8" y="60" width="66" height="38" rx="4" stroke="#8B85F5" stroke-opacity="0.22" stroke-width="1"/>
                        <rect x="84" y="60" width="156" height="38" rx="4" stroke="#8B85F5" stroke-opacity="0.22" stroke-width="1"/>
                        <path d="M40 54H134V26H190" stroke="#9B94FF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="3 6"/>
                        <circle cx="40" cy="54" r="10" fill="#F6BD75" fill-opacity="0.22"/>
                        <circle cx="40" cy="54" r="4.5" fill="#F6BD75"/>
                        <circle cx="190" cy="26" r="11" fill="#5EE0B0" fill-opacity="0.22"/>
                        <circle cx="190" cy="26" r="5" fill="#5EE0B0"/>
                    </svg>
                </div>
            </article>

            <section class="dash-card" aria-labelledby="active-nav-title">
                <div class="dash-card-head">
                    <p id="active-nav-title" class="dash-card-kicker">02 · Data navigasi aktif</p>
                    <p class="dash-card-meta">Lantai, ruang &amp; QR</p>
                </div>
                <dl class="dash-metric-grid" aria-label="Statistik navigasi aktif">
                    @foreach ($navMetrics as $m)
                        @php
                            $pct = $m['value'] > 0 ? max(12, min(100, (int) round(100 * $m['value'] / $navMax))) : 0;
                        @endphp
                        <div class="dash-metric-tile">
                            <div>
                                <div class="dash-metric-accent dash-metric-accent--{{ $m['tone'] }}" aria-hidden="true"></div>
                                <dt class="dash-metric-label mt-2">{{ $m['label'] }}</dt>
                                <dd class="dash-metric-val mt-2">{{ number_format($m['value'], 0, ',', '.') }}</dd>
                            </div>
                            <div class="space-y-2.5">
                                <div class="dash-mini-track dash-mini-track--{{ $m['tone'] }}" aria-hidden="true">
                                    <span style="width: {{ $pct }}%"></span>
                                </div>
                                <dd class="m-0">
                                    <a href="{{ $m['route'] }}" class="dash-metric-link">{{ $m['link'] }} <span aria-hidden="true">→</span></a>
                                </dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </section>
        </section>

        {{-- 4. Balanced 2-Column Main Workspace (Zero Vertical Gap Between Cards) --}}
        <section class="dash-main-grid" aria-label="Tindak lanjut, publikasi, graf, dan inventaris kampus">
            <div class="dash-col-stack">
                <section class="dash-card" aria-labelledby="follow-up-title">
                    <div class="dash-card-head">
                        <h2 id="follow-up-title">Perlu tindak lanjut</h2>
                        <span class="dash-queue-pill">{{ number_format($totalFollowUp, 0, ',', '.') }} antrean aktif</span>
                    </div>
                    <ul class="dash-queue-list">
                        <li class="dash-queue-row">
                            <span class="dash-row-bar dash-row-bar--amber" aria-hidden="true"></span>
                            <span class="dash-monogram dash-monogram--amber" aria-hidden="true">LP</span>
                            <div class="dash-queue-copy">
                                <h3>Laporan menunggu verifikasi</h3>
                                <p>Periksa laporan fasilitas baru yang diajukan.</p>
                            </div>
                            <strong class="dash-queue-count">{{ number_format((int) $reportFollowUp, 0, ',', '.') }}</strong>
                            <a class="dash-queue-action" href="{{ route('admin.reports.index', ['status' => 'pending_verification']) }}">Buka laporan <span aria-hidden="true">→</span></a>
                        </li>
                        <li class="dash-queue-row">
                            <span class="dash-row-bar dash-row-bar--indigo" aria-hidden="true"></span>
                            <span class="dash-monogram dash-monogram--indigo" aria-hidden="true">RS</span>
                            <div class="dash-queue-copy">
                                <h3>Reservasi diajukan</h3>
                                <p>Permintaan peminjaman ruang yang belum ditinjau.</p>
                            </div>
                            <strong class="dash-queue-count">{{ number_format($pendingReservations, 0, ',', '.') }}</strong>
                            <a class="dash-queue-action" href="{{ route('admin.reservations.index', ['status' => 'pending']) }}">Buka pengajuan <span aria-hidden="true">→</span></a>
                        </li>
                        <li class="dash-queue-row">
                            <span class="dash-row-bar dash-row-bar--teal" aria-hidden="true"></span>
                            <span class="dash-monogram dash-monogram--teal" aria-hidden="true">TJ</span>
                            <div class="dash-queue-copy">
                                <h3>Reservasi ditinjau</h3>
                                <p>Permintaan aktif yang menunggu keputusan admin.</p>
                            </div>
                            <strong class="dash-queue-count">{{ number_format($reviewingReservations, 0, ',', '.') }}</strong>
                            <a class="dash-queue-action" href="{{ route('admin.reservations.index', ['status' => 'reviewing']) }}">Buka tinjauan <span aria-hidden="true">→</span></a>
                        </li>
                    </ul>
                </section>

                <section class="dash-card" aria-labelledby="buildings-title">
                    <div class="dash-card-head">
                        <h2 id="buildings-title">Inventaris gedung</h2>
                        <a href="{{ route('admin.buildings.index') }}" class="dash-card-link">Lihat semua <span class="sr-only">gedung</span><span aria-hidden="true">→</span></a>
                    </div>
                    @if ($buildings->isNotEmpty())
                        <ul class="dash-building-rows">
                            @foreach ($buildings as $building)
                                @php
                                    $words = preg_split('/\s+/u', trim((string) $building->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                    $mono = count($words) >= 2
                                        ? mb_strtoupper(mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1))
                                        : mb_strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9]/', '', (string) ($building->name ?: $building->code)) ?: 'GD', 0, 2));
                                    $monoTone = $building->status === 'published' ? 'emerald' : ($building->status === 'draft' ? 'amber' : 'neutral');
                                    $coordLabel = $building->hasValidCoordinates()
                                        ? ($building->hasVerifiedCoordinates() ? 'Koordinat terverifikasi' : 'Menunggu verifikasi')
                                        : 'Koordinat belum diisi';
                                @endphp
                                <li class="dash-building-row">
                                    <span class="dash-monogram dash-monogram--{{ $monoTone }}" aria-hidden="true">{{ $mono }}</span>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.buildings.show', $building) }}" class="dash-building-name">{{ $building->name }}</a>
                                        <p class="dash-building-meta">{{ $building->code }} · Graf v{{ $building->graph_version }} · {{ $coordLabel }}</p>
                                    </div>
                                    <div>
                                        @if ($building->status === 'published')
                                            <span class="admin-badge admin-badge-positive">Terbit</span>
                                        @elseif ($building->status === 'draft')
                                            <span class="admin-badge dash-badge-draft">Draf</span>
                                        @else
                                            <span class="admin-badge">Status lain</span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        @if ($totalBuildings > $buildings->count())
                            <p class="dash-card-meta">Menampilkan {{ $buildings->count() }} dari {{ number_format($totalBuildings, 0, ',', '.') }} gedung.</p>
                        @endif
                    @else
                        <p class="dash-empty">Belum ada gedung kampus dalam inventaris utama.</p>
                    @endif
                </section>
            </div>

            <div class="dash-col-stack">
                <section class="dash-card dash-events-card" aria-labelledby="event-publication-title">
                    <div class="dash-events-left">
                        <span class="dash-monogram dash-monogram--emerald" aria-hidden="true">AG</span>
                        <div class="min-w-0">
                            <p id="event-publication-title" class="dash-events-kicker">Publikasi kegiatan</p>
                            <p class="dash-events-value">{{ number_format((int) $publishedEvents, 0, ',', '.') }} kegiatan terbit</p>
                        </div>
                    </div>
                    <a class="dash-card-link" href="{{ route('admin.events.index', ['status' => 'published']) }}">Lihat terbit <span aria-hidden="true">→</span></a>
                </section>

                <section class="dash-card" aria-labelledby="graph-title">
                    <div class="dash-card-head">
                        <h2 id="graph-title">Komposisi graf navigasi</h2>
                        <p class="dash-card-meta">
                            @if ($graphTotal > 0)
                                Skala 0–{{ number_format($graphScale, 0, ',', '.') }} komponen
                            @else
                                0 komponen aktif
                            @endif
                        </p>
                    </div>
                    @if ($graphTotal > 0)
                        <ul class="dash-graph-cols">
                            @foreach ($graph as $col)
                                @php
                                    $hPct = $col['value'] > 0 ? max(12, min(100, (int) round(100 * $col['value'] / $graphScale))) : 8;
                                @endphp
                                <li class="dash-graph-col">
                                    <strong class="dash-graph-col-val">{{ number_format($col['value'], 0, ',', '.') }}</strong>
                                    <div class="dash-graph-bar-box" aria-hidden="true">
                                        <span class="dash-graph-bar dash-graph-bar--{{ $col['tone'] }}" style="height: {{ $hPct }}%"></span>
                                    </div>
                                    <span class="dash-graph-col-label">{{ $col['label'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="dash-empty">Belum ada komponen graf aktif yang tercatat.</p>
                    @endif
                    <p class="dash-graph-footnote">
                        Status QR menunjukkan konfigurasi checkpoint. Pemindaian fisik belum diverifikasi.
                    </p>
                </section>

                <section class="dash-card" aria-labelledby="coverage-title">
                    <div class="dash-card-head">
                        <h2 id="coverage-title">Ruang aktif per lantai</h2>
                        <p class="dash-card-meta">Hingga lima lantai aktif</p>
                    </div>
                    @if ($floorsByRoomCount->isNotEmpty())
                        <ul class="dash-floors-list">
                            @foreach ($floorsByRoomCount as $idx => $floor)
                                @php
                                    $roomCount = (int) $floor->active_rooms_count;
                                    $wPct = $roomCount > 0 ? max(8, min(100, (int) round(100 * $roomCount / $roomScale))) : 0;
                                @endphp
                                <li class="dash-floor-row">
                                    <div class="dash-floor-top">
                                        <a class="dash-floor-link" href="{{ route('admin.buildings.floors.show', ['building' => $floor->building_id, 'floor' => $floor->id]) }}">
                                            {{ $floor->building->code }} · {{ $floor->label ?: 'Lantai '.$floor->floor_number }}
                                        </a>
                                        <strong class="dash-floor-count">{{ number_format($roomCount, 0, ',', '.') }} ruang</strong>
                                    </div>
                                    <div class="dash-floor-track dash-floor-track--{{ $idx % 5 }}" aria-hidden="true">
                                        <span style="width: {{ $wPct }}%"></span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="dash-empty">Belum ada lantai aktif yang tercatat.</p>
                    @endif
                </section>
            </div>
        </section>
    @endif
</div>

@include('admin.partials.shell-end')
@endsection
