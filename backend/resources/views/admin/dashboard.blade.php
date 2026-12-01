@extends('layouts.admin-auth')

@section('title', 'Ringkasan kampus')

@section('content')
@include('admin.partials.shell-start')

<header class="admin-heading admin-welcome">
    <div class="admin-welcome-top">
        <h1>Ringkasan kampus</h1>
        <p>Periksa hal yang memerlukan tindak lanjut, lalu lanjutkan ke pengelolaan kampus.</p>
        <nav class="admin-dashboard-shortcuts" aria-label="Akses cepat administrasi">
            <a class="admin-action" href="{{ route('admin.reports.index') }}">Pelaporan</a>
            <a class="admin-action" href="{{ route('admin.reservations.index') }}">Reservasi</a>
            <a class="admin-action" href="{{ route('admin.events.index') }}">Kegiatan</a>
            <a class="admin-action" href="{{ route('admin.buildings.index') }}">Gedung</a>
        </nav>
    </div>
    @unless ($unavailable ?? false)
        @php
            $metrics = [
                ['Lantai aktif', $counts['Lantai aktif'], 'floor', null, null],
                ['Ruang aktif', $counts['Ruang aktif'], 'room', 'admin.rooms.index', 'Daftar ruangan'],
                ['Checkpoint QR aktif', $counts['Checkpoint QR aktif'], 'qr', 'admin.qr-checkpoints.index', 'Daftar checkpoint'],
            ];
            $graph = [
                'Node aktif' => $counts['Node aktif'],
                'Jalur aktif' => $counts['Edge aktif'],
                'Checkpoint QR aktif' => $counts['Checkpoint QR aktif'],
            ];
            $graphScale = max(1, max($graph));
            $roomScale = max(1, (int) $floorsByRoomCount->max('active_rooms_count'));
            $otherBuildingStatuses = $statuses->except(['published', 'draft'])->sum();
        @endphp
        <div class="admin-summary">
            <dl class="admin-primary-metric">
                <div>
                    <dt>Total gedung</dt>
                    <dd class="admin-kpi-value">{{ number_format($statuses->sum(), 0, ',', '.') }}</dd>
                    <dd><a href="{{ route('admin.buildings.index') }}">Daftar gedung @include('admin.partials.icon', ['name' => 'arrow'])</a></dd>
                </div>
            </dl>
            <dl class="admin-summary-ledger" aria-label="Data navigasi aktif">
                @foreach ($metrics as [$label, $value, $icon, $routeName, $linkLabel])
                    <div>
                        <dt>@include('admin.partials.icon', ['name' => $icon]) <span>{{ $label }}</span></dt>
                        <dd class="admin-kpi-value">{{ number_format($value, 0, ',', '.') }}</dd>
                        @if ($routeName)
                            <dd><a class="admin-link" href="{{ route($routeName) }}">{{ $linkLabel }}</a></dd>
                        @endif
                    </div>
                @endforeach
            </dl>
        </div>
    @endunless
</header>

@if ($unavailable ?? false)
    <div role="alert" class="admin-message mt-5">
        <p class="font-semibold">Data ringkasan sementara tidak tersedia.</p>
        <a href="{{ route('admin.dashboard') }}" class="admin-action mt-3">Coba lagi</a>
    </div>
@else

    <section class="admin-section admin-follow-up-section" aria-labelledby="follow-up-title">
        <header class="admin-section-heading">
            <div>
                <h2 id="follow-up-title">Perlu tindak lanjut</h2>
                <p class="admin-table-caption">Jumlah dihitung dari status data yang tersimpan saat halaman dibuka.</p>
            </div>
        </header>
        <ul class="admin-follow-ups">
            <li class="admin-follow-up">
                <div>
                    <h3>Laporan menunggu verifikasi</h3>
                    <p>Periksa laporan yang baru diajukan.</p>
                </div>
                <strong class="admin-follow-up-count">{{ number_format($reportFollowUp, 0, ',', '.') }}</strong>
                <a class="admin-link" href="{{ route('admin.reports.index', ['status' => 'pending_verification']) }}">Buka laporan</a>
            </li>
            <li class="admin-follow-up">
                <div>
                    <h3>Reservasi diajukan</h3>
                    <p>Permintaan yang belum masuk tahap tinjauan.</p>
                </div>
                <strong class="admin-follow-up-count">{{ number_format((int) $reservationFollowUp->get('pending', 0), 0, ',', '.') }}</strong>
                <a class="admin-link" href="{{ route('admin.reservations.index', ['status' => 'pending']) }}">Buka pengajuan</a>
            </li>
            <li class="admin-follow-up">
                <div>
                    <h3>Reservasi ditinjau</h3>
                    <p>Permintaan yang menunggu keputusan admin.</p>
                </div>
                <strong class="admin-follow-up-count">{{ number_format((int) $reservationFollowUp->get('reviewing', 0), 0, ',', '.') }}</strong>
                <a class="admin-link" href="{{ route('admin.reservations.index', ['status' => 'reviewing']) }}">Buka tinjauan</a>
            </li>
        </ul>
    </section>

    <section class="admin-section admin-follow-up-section" aria-labelledby="event-publication-title">
        <header class="admin-section-heading">
            <div>
                <h2 id="event-publication-title">Publikasi kegiatan</h2>
                <p class="admin-table-caption">Jumlah kegiatan yang saat ini berstatus terbit.</p>
            </div>
        </header>
        <ul class="admin-follow-ups">
            <li class="admin-follow-up">
                <div>
                    <h3>Kegiatan terbit</h3>
                    <p>Status publikasi tersimpan pada data kegiatan.</p>
                </div>
                <strong class="admin-follow-up-count">{{ number_format($publishedEvents, 0, ',', '.') }}</strong>
                <a class="admin-link" href="{{ route('admin.events.index', ['status' => 'published']) }}">Lihat kegiatan terbit</a>
            </li>
        </ul>
    </section>

    <section class="admin-dashboard" aria-labelledby="campus-navigation-title">
        <h2 id="campus-navigation-title" class="admin-module-title">Inventaris dan navigasi</h2>
        <div class="admin-dashboard-columns">
            <div class="admin-dashboard-stack">
                <x-admin.panel title="Inventaris gedung" heading-id="buildings-title" :subsection="true">
                    <x-slot:trailing>
                        <a href="{{ route('admin.buildings.index') }}" class="admin-link inline-flex min-h-11 items-center gap-1 text-sm">Lihat semua <span class="sr-only">gedung</span>@include('admin.partials.icon', ['name' => 'arrow'])</a>
                    </x-slot:trailing>
                    <ul class="admin-building-list">
                        @forelse ($buildings as $building)
                            <li>
                                <span class="admin-data-icon">@include('admin.partials.icon', ['name' => 'building'])</span>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.buildings.show', $building) }}" class="admin-link">{{ $building->name }}</a>
                                    <p class="admin-table-caption mt-1">{{ $building->code }} · Versi graf {{ $building->graph_version }}</p>
                                    <p class="admin-table-caption mt-1">Koordinat: {{ $building->hasValidCoordinates() ? ($building->hasVerifiedCoordinates() ? 'terverifikasi' : 'menunggu verifikasi') : 'belum diisi' }}</p>
                                </div>
                                <div class="admin-building-status">
                                    @include('admin.partials.badge', [
                                        'label' => ['published' => 'Terbit', 'draft' => 'Draf'][$building->status] ?? 'Status lain',
                                        'tone' => $building->status === 'published' ? 'positive' : null,
                                    ])
                                </div>
                            </li>
                        @empty
                            <li class="admin-dashboard-empty">Belum ada gedung yang tercatat.</li>
                        @endforelse
                    </ul>
                    @if ($statuses->sum() > $buildings->count())
                        <p class="admin-table-caption mt-3">Menampilkan {{ $buildings->count() }} dari {{ $statuses->sum() }} gedung.</p>
                    @endif
                </x-admin.panel>

                <x-admin.panel title="Ruang aktif per lantai" heading-id="coverage-title" :subsection="true">
                    <x-slot:meta>Hingga lima lantai aktif, diurutkan menurut jumlah ruang.</x-slot:meta>
                    @if ($floorsByRoomCount->isNotEmpty())
                        <div class="admin-graph-scale">
                            <span>Skala ruang aktif</span><span>0–{{ number_format($roomScale, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <ul class="admin-coverage-list">
                        @forelse ($floorsByRoomCount as $floor)
                            @php($roomCount = (int) $floor->active_rooms_count)
                            <li>
                                <span class="admin-data-icon">@include('admin.partials.icon', ['name' => 'floor'])</span>
                                <div class="min-w-0">
                                    <a class="admin-link text-sm" href="{{ route('admin.buildings.floors.show', ['building' => $floor->building_id, 'floor' => $floor->id]) }}">{{ $floor->building->code }} · {{ $floor->label ?: 'Lantai '.$floor->floor_number }}</a>
                                    <div class="admin-coverage-track" aria-hidden="true">
                                        <span style="width: {{ 100 * $roomCount / $roomScale }}%"></span>
                                    </div>
                                </div>
                                <strong class="tabular-nums">{{ $roomCount }} <span class="sr-only">ruang aktif</span></strong>
                            </li>
                        @empty
                            <li class="admin-dashboard-empty">Belum ada lantai aktif yang tercatat.</li>
                        @endforelse
                    </ul>
                </x-admin.panel>
            </div>
            <aside class="admin-insights" aria-label="Analitik navigasi kampus">
                <x-admin.panel class="admin-graph-panel" title="Komposisi graf navigasi" heading-id="graph-title" :subsection="true">
                    <x-slot:meta>Bandingkan jumlah komponen aktif pada skala yang sama.</x-slot:meta>
                    @if (array_sum($graph) > 0)
                    <div class="admin-graph-scale" aria-hidden="true">
                        <span>Skala</span><span>0–{{ number_format($graphScale, 0, ',', '.') }}</span>
                    </div>
                    <ul class="admin-graph">
                        @foreach ($graph as $label => $count)
                            <li class="admin-graph-column">
                                <span class="admin-graph-label">{{ $label }}</span>
                                <strong class="admin-graph-count">{{ number_format($count, 0, ',', '.') }}</strong>
                                <div class="admin-graph-track" aria-hidden="true">
                                    <span style="height: {{ 100 * $count / $graphScale }}%"></span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    @else
                        <p class="admin-table-caption mt-3">Belum ada komponen graf aktif yang tercatat.</p>
                    @endif
                </x-admin.panel>
                <x-admin.panel class="admin-publication" title="Publikasi gedung" heading-id="publication-title" :subsection="true">
                    <dl class="admin-publication-counts" aria-label="{{ $statuses->get('published', 0) }} terbit · {{ $statuses->get('draft', 0) }} draf">
                        <div><dt>Terbit</dt><dd>{{ $statuses->get('published', 0) }}</dd></div>
                        <div><dt>Draf</dt><dd>{{ $statuses->get('draft', 0) }}</dd></div>
                    </dl>
                    @if ($otherBuildingStatuses > 0)
                        <p class="admin-table-caption">{{ number_format($otherBuildingStatuses, 0, ',', '.') }} gedung menyimpan status lain. Periksa daftar gedung.</p>
                    @endif
                    <p class="admin-table-caption">Status QR menunjukkan konfigurasi checkpoint. Pemindaian fisik belum diverifikasi.</p>
                    <a href="{{ route('admin.qr-checkpoints.index') }}" class="admin-link inline-flex min-h-11 items-center gap-1 text-sm">Buka checkpoint QR @include('admin.partials.icon', ['name' => 'arrow'])</a>
                </x-admin.panel>
            </aside>
        </div>
    </section>
@endif

@include('admin.partials.shell-end')
@endsection
