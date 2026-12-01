@extends('layouts.admin-auth')
@section('title', 'Reservasi Ruangan')
@section('content')
@include('admin.partials.shell-start')
<x-admin.page-heading title="Reservasi Ruangan" description="Tinjau pengajuan berdasarkan ruang dan waktu penggunaan." />

@php($hasFilters = array_filter(request()->only(['status', 'room', 'building', 'date']), fn ($value) => $value !== null && $value !== ''))
<form method="get" action="{{ route('admin.reservations.index') }}" class="admin-panel admin-filter admin-content-panel mt-4">
    <fieldset>
        <legend class="events-filter-title">Cari dan filter pengajuan</legend>
        <div class="admin-filter-fields">
            <label for="reservation-status">Status
                <select class="admin-field" id="reservation-status" name="status">
                    <option value="">Semua status</option>
                    @foreach (\App\Services\ReservationWorkflow::LABELS as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label for="reservation-room">Nama atau kode ruang
                <input class="admin-field" id="reservation-room" type="search" name="room" value="{{ request('room') }}" maxlength="120">
            </label>
            <label for="reservation-building">Nama atau kode gedung
                <input class="admin-field" id="reservation-building" type="search" name="building" value="{{ request('building') }}" maxlength="160">
            </label>
            <label for="reservation-date">Tanggal penggunaan (WIB)
                <input class="admin-field" id="reservation-date" type="date" name="date" value="{{ request('date') }}">
            </label>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <button class="admin-action admin-action-primary" type="submit">Terapkan filter</button>
            @if ($hasFilters)
                <a class="admin-action" href="{{ route('admin.reservations.index') }}">Hapus filter</a>
            @endif
        </div>
    </fieldset>
</form>

<section class="admin-panel admin-content-panel mt-4" aria-labelledby="reservation-list-title">
    <header class="admin-panel-header">
        <div>
            <h2 id="reservation-list-title">Daftar pengajuan</h2>
            <p class="admin-panel-meta">{{ number_format($rows->total(), 0, ',', '.') }} reservasi ditemukan</p>
        </div>
    </header>

    @if ($rows->isNotEmpty())
        <div class="admin-record-list">
            @foreach ($rows as $row)
                @php($building = $row->room?->floor?->building)
                <article class="admin-record">
                    <div class="admin-record-main">
                        <div class="admin-record-heading">
                            <h3><a class="admin-link" href="{{ route('admin.reservations.show', $row) }}">{{ $row->room?->name ?? 'Ruang tidak tersedia' }} · {{ $row->room?->code ?? '—' }}</a></h3>
                            @include('admin.partials.badge', [
                                'label' => \App\Services\ReservationWorkflow::LABELS[$row->status] ?? 'Status lain',
                                'tone' => in_array($row->status, ['pending', 'reviewing'], true) ? 'warning' : ($row->status === 'confirmed' ? 'positive' : null),
                            ])
                        </div>
                        <p class="admin-record-meta">
                            <span>{{ $building?->name ?? 'Gedung tidak tersedia' }}</span>
                            <span>{{ $row->user?->name ?? 'Pemohon tidak tersedia' }}</span>
                            <span>{{ \App\Services\ReservationWorkflow::PURPOSES[$row->purpose] ?? $row->purpose }}</span>
                        </p>
                        <p class="admin-record-meta">
                            <time datetime="{{ $row->starts_at->toIso8601String() }}">{{ $row->starts_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') }}, {{ $row->starts_at->timezone('Asia/Jakarta')->format('H:i') }}</time>–<time datetime="{{ $row->ends_at->toIso8601String() }}">{{ $row->ends_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</time>
                            <span>{{ number_format($row->participant_count, 0, ',', '.') }} peserta</span>
                        </p>
                    </div>
                    <div class="admin-record-actions">
                        <a class="admin-action" href="{{ route('admin.reservations.show', $row) }}">Tinjau pengajuan</a>
                    </div>
                </article>
            @endforeach
        </div>
    @elseif ($rows->total())
        <div class="admin-record-empty">
            <strong>Tidak ada reservasi pada halaman ini.</strong>
            <p class="admin-table-caption mt-1">Gunakan navigasi halaman untuk melihat pengajuan lainnya.</p>
        </div>
    @elseif ($hasFilters)
        <div class="admin-record-empty admin-empty">
            <strong>Tidak ada reservasi yang sesuai dengan filter.</strong>
            <p class="mt-1">Ubah pilihan atau tampilkan kembali semua pengajuan.</p>
            <a class="admin-action mt-3" href="{{ route('admin.reservations.index') }}">Hapus filter</a>
        </div>
    @else
        <div class="admin-record-empty admin-empty">
            <strong>Belum ada pengajuan reservasi.</strong>
            <p class="mt-1">Pengajuan yang masuk akan tampil di sini.</p>
        </div>
    @endif

    {{ $rows->links('admin.partials.pagination', ['resourceLabel' => 'reservasi']) }}
</section>
@include('admin.partials.shell-end')
@endsection
