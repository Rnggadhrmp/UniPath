@extends('layouts.admin-auth')

@section('title', 'Cari kelas kosong')

@php
    $hasQuery = request()->hasAny(['date', 'start_time', 'end_time', 'min_capacity']);
    $resultCount = $result ? $result['data']->count() : 0;
@endphp

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root sch-root">
    <a class="ev-back-link" href="{{ route('admin.schedules.index') }}">← Kembali ke daftar jadwal ruangan</a>

    {{-- 1. Signature Deep Plum Hero Banner --}}
    <header class="cm-detail-hero">
        <div class="cm-detail-hero-copy">
            <p class="cm-detail-eyebrow">Layanan · Pratinjau Ketersediaan Ruang · WIB</p>
            <h1>Cari kelas kosong</h1>
            <p class="cm-detail-desc">Periksa bentrok jadwal pada tanggal dan waktu yang dipilih berdasarkan jadwal rutin tercatat, pengecualian, reservasi terkonfirmasi, dan penutupan ruangan.</p>
            <div class="cm-detail-pills">
                <span class="cm-hero-pill cm-hero-pill--positive">Zona waktu: Asia/Jakarta (WIB)</span>
                <span class="cm-hero-pill">Hanya ruang kelas publik aktif</span>
            </div>
        </div>
        <div class="cm-detail-hero-right">
            <svg class="cm-detail-schematic" viewBox="0 0 196 62" fill="none" aria-hidden="true">
                <rect x="12" y="8" width="172" height="46" rx="6" stroke="currentColor" stroke-width="1.4" />
                <path d="M12 22H184M68 22V54M128 22V54" stroke="currentColor" stroke-width="1.2" opacity="0.55" />
                <rect x="22" y="29" width="36" height="16" rx="4" stroke="#34d399" stroke-width="1.4" fill="rgb(52 211 153 / 0.14)" />
                <rect x="78" y="29" width="40" height="16" rx="4" stroke="currentColor" stroke-width="1.2" opacity="0.5" />
                <rect x="138" y="29" width="36" height="16" rx="4" stroke="#f6bd75" stroke-width="1.4" fill="rgb(246 189 117 / 0.14)" />
            </svg>
        </div>
    </header>

    {{-- 2. Availability Filter Toolbar --}}
    <form class="ev-filter-bar" method="get" action="{{ route('admin.schedules.preview') }}" aria-label="Filter pencarian kelas kosong">
        <div class="sch-preview-filter-row">
            <div class="ev-filter-field">
                <label for="preview-date">Tanggal *</label>
                <input class="admin-field" id="preview-date" type="date" name="date" value="{{ request('date') }}" required @error('date') aria-invalid="true" aria-describedby="date-error" @enderror>
                @include('admin.buildings.field-error', ['name' => 'date'])
            </div>
            <div class="ev-filter-field">
                <label for="preview-start_time">Mulai (WIB) *</label>
                <input class="admin-field" id="preview-start_time" type="time" name="start_time" value="{{ request('start_time') }}" required @error('start_time') aria-invalid="true" aria-describedby="start_time-error" @enderror>
                @include('admin.buildings.field-error', ['name' => 'start_time'])
            </div>
            <div class="ev-filter-field">
                <label for="preview-end_time">Selesai (WIB) *</label>
                <input class="admin-field" id="preview-end_time" type="time" name="end_time" value="{{ request('end_time') }}" required @error('end_time') aria-invalid="true" aria-describedby="end_time-error" @enderror>
                @include('admin.buildings.field-error', ['name' => 'end_time'])
            </div>
            <div class="ev-filter-field">
                <label for="preview-min_capacity">Kapasitas min. (opsional)</label>
                <input class="admin-field" id="preview-min_capacity" type="number" name="min_capacity" min="1" max="65535" placeholder="Contoh: 30" value="{{ request('min_capacity') }}" @error('min_capacity') aria-invalid="true" aria-describedby="min_capacity-error" @enderror>
                @include('admin.buildings.field-error', ['name' => 'min_capacity'])
            </div>
            <div class="ev-filter-actions">
                <button class="admin-action admin-action-primary" type="submit">Cari ruangan</button>
                @if ($hasQuery)
                    <a class="admin-action" href="{{ route('admin.schedules.preview') }}">Reset</a>
                @endif
            </div>
        </div>
    </form>

    @if ($result)
        {{-- 3A. 3-Column Real Coverage Summary Strip --}}
        <section class="sch-coverage-bar" aria-label="Ringkasan hasil pencarian">
            <div class="cm-summary-item">
                <p class="cm-summary-kicker">Kandidat Bebas Bentrok</p>
                <p class="cm-summary-val cm-summary-val--lg">{{ $resultCount }} ruangan</p>
                <p class="cm-summary-sub">{{ request('date') }} · {{ request('start_time') }}–{{ request('end_time') }} WIB</p>
            </div>
            <div class="cm-summary-item">
                <p class="cm-summary-kicker">Cakupan Data Jadwal</p>
                <p class="cm-summary-val cm-summary-val--lg">{{ $result['coverage']['with_schedule'] }} / {{ $result['coverage']['eligible'] }} ruang</p>
                <p class="cm-summary-sub">Ruang publik dengan jadwal periode ini</p>
            </div>
            <div class="cm-summary-item">
                <p class="cm-summary-kicker">Verifikasi Kelengkapan</p>
                <p class="cm-summary-val">Belum diverifikasi</p>
                <p class="cm-summary-sub">Kondisi fisik ruangan tetap perlu diperiksa</p>
            </div>
        </section>

        {{-- 3B. Coverage & Honesty Notice --}}
        <aside class="qr-readonly-banner" aria-label="Catatan cakupan data jadwal">
            <span class="qr-readonly-accent" aria-hidden="true"></span>
            <div class="qr-readonly-body">
                <strong>{{ $result['message'] }}</strong>
                <p>{{ $result['coverage']['with_schedule'] }} dari {{ $result['coverage']['eligible'] }} ruang memiliki data jadwal periode ini. Kelengkapan jadwal belum diverifikasi.</p>
            </div>
        </aside>

        {{-- 3C. Editorial Candidate Room Table --}}
        <section class="dash-card" aria-labelledby="availability-results-title">
            <div class="dash-card-header">
                <div>
                    <h2 id="availability-results-title">Hasil pencarian</h2>
                    <p class="dash-card-sub">Daftar kandidat ruang kelas tanpa bentrok jadwal tercatat</p>
                </div>
                <span class="dash-badge-dot {{ $resultCount > 0 ? 'dash-badge-dot--positive' : '' }}">
                    {{ $resultCount }} kandidat
                </span>
            </div>

            <div class="ev-editorial-rule" aria-hidden="true"></div>

            @if ($result['data']->isEmpty())
                <div class="admin-empty events-empty">
                    <strong>Tidak ada kandidat ruangan yang tampil.</strong>
                    <p class="mt-1">{{ $result['message'] }}</p>
                </div>
            @else
                <div role="region" aria-label="Daftar kandidat ruang kelas kosong" tabindex="0" class="cm-table-wrap">
                    <table class="cm-table">
                        <caption class="sr-only">Daftar kandidat ruang kelas bebas bentrok jadwal tercatat</caption>
                        <thead>
                            <tr>
                                <th scope="col">Ruangan</th>
                                <th scope="col">Gedung</th>
                                <th scope="col">Lantai</th>
                                <th scope="col">Status Tercatat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($result['data'] as $room)
                                <tr>
                                    <th scope="row">
                                        <div class="cm-entity-cell">
                                            <span class="cm-mono cm-mono--indigo" aria-hidden="true">RK</span>
                                            <div class="cm-entity-copy">
                                                <div class="cm-cell-title">{{ $room['name'] }}</div>
                                                @if (! empty($room['code']))
                                                    <div class="cm-cell-code">{{ $room['code'] }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </th>
                                    <td class="cm-cell-num">{{ $room['building'] }}</td>
                                    <td>{{ $room['floor'] }}</td>
                                    <td>
                                        <div class="qr-status-cell">
                                            <span class="dash-badge-dot dash-badge-dot--positive">{{ $room['status'] }}</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @else
        {{-- 3D. Idle Guidance Card (Before Search) --}}
        <section class="dash-card" aria-labelledby="availability-guide-title">
            <div class="dash-card-header">
                <div>
                    <h2 id="availability-guide-title">Cara kerja pratinjau ketersediaan</h2>
                    <p class="dash-card-sub">Pilih tanggal serta rentang waktu mulai dan selesai (WIB) di atas untuk memeriksa kandidat kelas kosong</p>
                </div>
            </div>

            <div class="ev-editorial-rule" aria-hidden="true"></div>

            <div class="sch-idle-grid">
                <div class="ev-guide-tile">
                    <strong>1 · Pemeriksaan bentrok jadwal</strong>
                    <p>Mengecualikan ruang yang memiliki jadwal mingguan aktif atau jadwal pengganti pada tanggal dan jam yang beririsan.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>2 · Reservasi &amp; penutupan</strong>
                    <p>Turut menyaring ruangan dengan reservasi terkonfirmasi maupun status penutupan ruangan aktif pada rentang waktu yang sama.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>3 · Transparansi cakupan data</strong>
                    <p>Hanya ruang kelas publik yang telah memiliki data jadwal pada periode berjalan yang dinilai; pemeriksaan fisik lapangan tetap diperlukan.</p>
                </div>
            </div>
        </section>
    @endif
</div>

@include('admin.partials.shell-end')
@endsection
