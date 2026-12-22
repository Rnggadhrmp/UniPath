@extends('layouts.admin-auth')

@section('title', 'Pelaporan Kampus')

@php
    $hasFilters = (bool) array_filter($filters, fn ($value) => $value !== null && $value !== '');
    $reportCollection = $reports->getCollection();
    $pagePendingCount = $reportCollection->where('status', 'pending_verification')->count();
    $pageInProgressCount = $reportCollection->whereIn('status', ['verified', 'in_repair'])->count();
    $pageCompletedCount = $reportCollection->where('status', 'completed')->count();
    $pageRejectedCount = $reportCollection->where('status', 'rejected')->count();
    $pageOpenCount = $pagePendingCount + $pageInProgressCount;
@endphp

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root rep-root">
    {{-- 1. Editorial Hero Banner with Facility Inspection Motif --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Moderasi · Pelaporan Fasilitas</p>
            <h1>Pelaporan Kampus</h1>
            <p>Tinjau laporan kondisi fasilitas kampus yang masuk, verifikasi bukti, dan catat tindak lanjut perbaikannya.</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true">
                <rect x="14" y="12" width="96" height="40" rx="6" stroke="currentColor" stroke-width="1.4" />
                <path d="M26 24H96M26 33H78M26 42H62" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" opacity="0.65" />
                <path d="M110 32H132" stroke="currentColor" stroke-width="1.3" stroke-dasharray="3 3" />
                <circle cx="152" cy="32" r="16" stroke="currentColor" stroke-width="1.5" fill="currentColor" fill-opacity="0.1" />
                <path d="M146 38L158 26M155 24.5C157 23.5 159.5 24 160.5 26C161.5 28 160.5 30 158.5 30.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            </svg>
            @if ($pageOpenCount > 0)
                <span class="dash-badge-dot dash-badge-dot--warning">{{ $pageOpenCount }} aktif di halaman ini</span>
            @else
                <span class="dash-badge-dot dash-badge-dot--positive">Semua tertangani</span>
            @endif
        </div>
    </header>

    {{-- 2. 4-Column Operational Summary Strip (Real Controller Data) --}}
    <section class="cm-summary-bar" aria-label="Ringkasan pelaporan fasilitas">
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Total Laporan</p>
            <p class="cm-summary-val">{{ number_format($reports->total(), 0, ',', '.') }} laporan</p>
            <p class="cm-summary-sub">Maks. {{ $reports->perPage() }} baris/halaman</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Perlu Tindak Lanjut</p>
            <p class="cm-summary-val">{{ $pagePendingCount }} diajukan · {{ $pageInProgressCount }} berjalan</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Selesai Ditangani</p>
            <p class="cm-summary-val">{{ $pageCompletedCount }} laporan</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Ditolak</p>
            <p class="cm-summary-val">{{ $pageRejectedCount }} laporan</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
    </section>

    {{-- 3. Editorial Filter Toolbar --}}
    <form method="get" action="{{ route('admin.reports.index') }}" class="ev-filter-bar" aria-label="Cari dan filter laporan fasilitas">
        <div class="rep-filter-row">
            <div class="ev-filter-field">
                <label for="report-q">Cari laporan</label>
                <input class="admin-field" id="report-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="160" placeholder="Judul atau uraian...">
                @include('admin.buildings.field-error', ['name' => 'q'])
            </div>

            <div class="ev-filter-field">
                <label for="report-status">Status</label>
                <select class="admin-field" id="report-status" name="status">
                    <option value="">Semua status</option>
                    @foreach ($labels as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @include('admin.buildings.field-error', ['name' => 'status'])
            </div>

            <div class="ev-filter-field">
                <label for="report-category">Kategori</label>
                <select class="admin-field" id="report-category" name="category">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $id => $name)
                        <option value="{{ $id }}" @selected(($filters['category'] ?? '') == $id)>{{ $name }}</option>
                    @endforeach
                </select>
                @include('admin.buildings.field-error', ['name' => 'category'])
            </div>

            <div class="ev-filter-field">
                <label for="report-building">Gedung</label>
                <select class="admin-field" id="report-building" name="building">
                    <option value="">Semua gedung</option>
                    @foreach ($buildings as $id => $name)
                        <option value="{{ $id }}" @selected(($filters['building'] ?? '') == $id)>{{ $name }}</option>
                    @endforeach
                </select>
                @include('admin.buildings.field-error', ['name' => 'building'])
            </div>

            <div class="ev-filter-field">
                <label for="report-date">Tanggal pengajuan (WIB)</label>
                <input class="admin-field" id="report-date" type="date" name="date" value="{{ $filters['date'] ?? '' }}">
                @include('admin.buildings.field-error', ['name' => 'date'])
            </div>

            <div class="ev-filter-actions">
                <button class="admin-action admin-action-primary" type="submit">Terapkan filter</button>
                @if ($hasFilters)
                    <a class="admin-action" href="{{ route('admin.reports.index') }}">Hapus filter</a>
                @endif
            </div>
        </div>
    </form>

    {{-- 4. Editorial Facility Report Table Card --}}
    <section class="dash-card" aria-labelledby="report-list-title">
        <div class="dash-card-header">
            <div>
                <h2 id="report-list-title">Daftar laporan</h2>
            </div>
            <p class="dash-card-sub">{{ number_format($reports->total(), 0, ',', '.') }} laporan ditemukan · Diurutkan dari pengajuan terbaru</p>
        </div>

        <div class="ev-editorial-rule" aria-hidden="true"></div>

        @if ($reports->isNotEmpty())
            <div role="region" aria-label="Daftar laporan fasilitas" tabindex="0" class="cm-table-wrap">
                <table class="cm-table">
                    <caption class="sr-only">Daftar laporan fasilitas, kategori, lokasi, waktu diajukan WIB, status, dan aksi peninjauan</caption>
                    <thead>
                        <tr>
                            <th scope="col">Laporan &amp; Bukti</th>
                            <th scope="col">Lokasi</th>
                            <th scope="col">Diajukan (WIB)</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $report)
                            @php
                                $attachment = $report->attachments->first();
                                $createdWib = $report->created_at->timezone('Asia/Jakarta');
                                $isOpen = in_array($report->status, ['pending_verification', 'verified', 'in_repair'], true);
                                $statusLabel = $labels[$report->status] ?? 'Status lain';
                                $statusClass = match ($report->status) {
                                    'pending_verification' => 'dash-badge-dot--warning',
                                    'verified' => 'res-badge--reviewing',
                                    'in_repair' => 'rep-badge--repair',
                                    'completed' => 'dash-badge-dot--positive',
                                    'rejected' => 'res-badge--danger',
                                    default => '',
                                };
                                $catName = $report->category?->name ?? 'Kategori tidak tersedia';
                                $catMono = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $catName) ?: 'LF', 0, 2));
                                $primaryLocation = \App\Services\ExhibitionDirectory::historicalName($report) ?? $report->location_detail ?? $report->building?->name ?? 'Lokasi belum dirinci';
                                $buildingName = $report->room?->floor?->building?->name ?? $report->building?->name;
                            @endphp
                            <tr>
                                <th scope="row">
                                    <div class="res-entity-cell">
                                        <div class="rep-thumb">
                                            @if ($attachment)
                                                <img src="{{ route('admin.reports.attachments.show', [$report, $attachment]) }}" alt="Lampiran laporan: {{ $report->title }}" width="54" height="48" loading="lazy">
                                            @else
                                                <span aria-hidden="true">{{ $catMono }}</span>
                                            @endif
                                        </div>
                                        <div class="cm-entity-copy">
                                            <div>
                                                <a class="cm-cell-title" href="{{ route('admin.reports.show', $report) }}">{{ $report->title }}</a>
                                                <span class="res-id-tag">#{{ $report->id }}</span>
                                            </div>
                                            <div class="cm-cell-code">{{ $catName }}@if ($report->attachments->count() > 0) · {{ $report->attachments->count() }} foto @endif</div>
                                        </div>
                                    </div>
                                </th>
                                <td>
                                    <div class="res-requester-name">{{ $primaryLocation }}</div>
                                    @if ($buildingName && $buildingName !== $primaryLocation)
                                        <div class="cm-cell-code">{{ $buildingName }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="sch-slot-time">
                                        <time datetime="{{ $report->created_at->toIso8601String() }}">{{ $createdWib->locale('id')->translatedFormat('d M Y') }}</time>
                                    </div>
                                    <div class="sch-slot-day">{{ $createdWib->format('H:i') }} WIB</div>
                                </td>
                                <td>
                                    <span class="dash-badge-dot {{ $statusClass }}">{{ $statusLabel }}</span>
                                </td>
                                <td>
                                    <div class="cm-cell-actions">
                                        <a class="admin-action {{ $isOpen ? 'admin-action-primary' : '' }}" href="{{ route('admin.reports.show', $report) }}">
                                            {{ $isOpen ? 'Tinjau' : 'Lihat detail' }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ev-list-footer">
                <span>Menampilkan {{ $reports->firstItem() }}–{{ $reports->lastItem() }} dari {{ number_format($reports->total(), 0, ',', '.') }} laporan</span>
                <div>{{ $reports->links('admin.partials.pagination', ['resourceLabel' => 'laporan']) }}</div>
            </div>
        @elseif ($reports->total())
            <div class="admin-empty events-empty">
                <strong>Tidak ada laporan pada halaman ini.</strong>
                <p class="mt-1">Gunakan navigasi halaman untuk melihat laporan lainnya.</p>
            </div>
            {{ $reports->links('admin.partials.pagination', ['resourceLabel' => 'laporan']) }}
        @elseif ($hasFilters)
            <div class="admin-empty events-empty">
                <strong>Tidak ada laporan yang cocok dengan filter.</strong>
                <p class="mt-1">Ubah pilihan atau tampilkan kembali semua laporan.</p>
                <a class="admin-action mt-3" href="{{ route('admin.reports.index') }}">Hapus filter</a>
            </div>
        @else
            <div class="admin-empty events-empty">
                <strong>Belum ada laporan masuk.</strong>
                <p class="mt-1">Laporan fasilitas akan tampil setelah diajukan.</p>
            </div>
        @endif
    </section>
</div>

@include('admin.partials.shell-end')
@endsection
