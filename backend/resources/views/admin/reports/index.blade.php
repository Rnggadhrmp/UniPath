@extends('layouts.admin-auth')
@section('title', 'Pelaporan Kampus')
@section('content')
@include('admin.partials.shell-start')
<x-admin.page-heading title="Pelaporan Kampus" description="Tinjau laporan fasilitas yang masuk dan catat tindak lanjutnya." />

@php($hasFilters = array_filter($filters, fn ($value) => $value !== null && $value !== ''))
<form method="get" action="{{ route('admin.reports.index') }}" class="admin-panel admin-filter admin-content-panel mt-4">
    <fieldset>
        <legend class="events-filter-title">Cari dan filter laporan</legend>
        <div class="admin-filter-fields">
            <label for="report-q">Cari laporan
                <input class="admin-field" id="report-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="160" placeholder="Judul atau uraian">
            </label>
            <label for="report-status">Status
                <select class="admin-field" id="report-status" name="status">
                    <option value="">Semua status</option>
                    @foreach ($labels as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label for="report-category">Kategori
                <select class="admin-field" id="report-category" name="category">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $id => $name)
                        <option value="{{ $id }}" @selected(($filters['category'] ?? '') == $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <label for="report-building">Gedung
                <select class="admin-field" id="report-building" name="building">
                    <option value="">Semua gedung</option>
                    @foreach ($buildings as $id => $name)
                        <option value="{{ $id }}" @selected(($filters['building'] ?? '') == $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <label for="report-date">Tanggal pengajuan (WIB)
                <input class="admin-field" id="report-date" type="date" name="date" value="{{ $filters['date'] ?? '' }}">
            </label>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <button class="admin-action admin-action-primary" type="submit">Terapkan filter</button>
            @if ($hasFilters)
                <a class="admin-action" href="{{ route('admin.reports.index') }}">Hapus filter</a>
            @endif
        </div>
    </fieldset>
</form>

<section class="admin-panel admin-content-panel mt-4" aria-labelledby="report-list-title">
    <header class="admin-panel-header">
        <div>
            <h2 id="report-list-title">Daftar laporan</h2>
            <p class="admin-panel-meta">{{ number_format($reports->total(), 0, ',', '.') }} laporan ditemukan</p>
        </div>
    </header>

    @if ($reports->isNotEmpty())
        <div class="admin-record-list">
            @foreach ($reports as $report)
                <article class="admin-record">
                    <div class="admin-record-main">
                        <div class="admin-record-heading">
                            <h3><a class="admin-link" href="{{ route('admin.reports.show', $report) }}">{{ $report->title }}</a></h3>
                            @include('admin.partials.badge', [
                                'label' => $labels[$report->status] ?? 'Status lain',
                                'tone' => match ($report->status) {
                                    'pending_verification', 'verified', 'in_repair' => 'warning',
                                    'completed' => 'positive',
                                    default => null,
                                },
                            ])
                        </div>
                        <p class="admin-record-meta">
                            <span>{{ $report->category?->name ?? 'Kategori tidak tersedia' }}</span>
                            <time datetime="{{ $report->created_at->toIso8601String() }}">{{ $report->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</time>
                            <span>{{ $report->room?->name ?? $report->location_detail ?? $report->building?->name ?? 'Lokasi belum dirinci' }}</span>
                        </p>
                    </div>
                    <div class="admin-record-actions">
                        @if ($attachment = $report->attachments->first())
                            <img class="admin-record-thumbnail" src="{{ route('admin.reports.attachments.show', [$report, $attachment]) }}" alt="Lampiran laporan: {{ $report->title }}" width="80" height="64" loading="lazy">
                        @endif
                        <a class="admin-action" href="{{ route('admin.reports.show', $report) }}">Tinjau</a>
                    </div>
                </article>
            @endforeach
        </div>
    @elseif ($reports->total())
        <div class="admin-record-empty">
            <strong>Tidak ada laporan pada halaman ini.</strong>
            <p class="admin-table-caption mt-1">Gunakan navigasi halaman untuk melihat laporan lainnya.</p>
        </div>
    @elseif ($hasFilters)
        <div class="admin-record-empty admin-empty">
            <strong>Tidak ada laporan yang cocok dengan filter.</strong>
            <p class="mt-1">Ubah pilihan atau tampilkan kembali semua laporan.</p>
            <a class="admin-action mt-3" href="{{ route('admin.reports.index') }}">Hapus filter</a>
        </div>
    @else
        <div class="admin-record-empty admin-empty">
            <strong>Belum ada laporan masuk.</strong>
            <p class="mt-1">Laporan fasilitas akan tampil setelah diajukan.</p>
        </div>
    @endif

    {{ $reports->links('admin.partials.pagination', ['resourceLabel' => 'laporan']) }}
</section>
@include('admin.partials.shell-end')
@endsection
