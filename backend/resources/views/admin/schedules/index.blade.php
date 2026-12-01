@extends('layouts.admin-auth')
@section('title', 'Jadwal Ruangan')
@section('content')
@include('admin.partials.shell-start')
<x-admin.page-heading title="Jadwal Ruangan" description="Kelola jadwal mingguan ruang kelas dalam waktu Indonesia barat." />
<div class="admin-dashboard-shortcuts mt-3 mb-4">
    <a class="admin-action admin-action-primary" href="{{ route('admin.schedules.create') }}">Tambah jadwal</a>
    <a class="admin-action" href="{{ route('admin.schedules.preview') }}">Cari kelas kosong</a>
</div>

@php($hasFilters = array_filter(request()->only(['building_id', 'room_id', 'day_of_week', 'time']), fn ($value) => $value !== null && $value !== ''))
<form class="admin-panel admin-filter admin-content-panel" method="get" action="{{ route('admin.schedules.index') }}">
    <fieldset>
        <legend class="events-filter-title">Filter jadwal</legend>
        <div class="admin-filter-fields">
            @foreach (['building_id' => ['Gedung', $rooms->pluck('floor.building.name', 'floor.building.id')], 'room_id' => ['Ruangan', $rooms->mapWithKeys(fn ($room) => [$room->id => $room->name.' · '.$room->code])], 'day_of_week' => ['Hari', \App\Services\ClassroomFinder::DAYS]] as $key => [$label, $choices])
                <label for="schedule-{{ $key }}">{{ $label }}
                    <select class="admin-field" id="schedule-{{ $key }}" name="{{ $key }}">
                        <option value="">Semua</option>
                        @foreach ($choices as $id => $name)
                            <option value="{{ $id }}" @selected(request($key) == $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <label for="schedule-time">Berlangsung pukul (WIB)
                <input class="admin-field" id="schedule-time" type="time" name="time" value="{{ request('time') }}">
            </label>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <button class="admin-action admin-action-primary" type="submit">Terapkan filter</button>
            @if ($hasFilters)
                <a class="admin-action" href="{{ route('admin.schedules.index') }}">Hapus filter</a>
            @endif
        </div>
    </fieldset>
</form>

<section class="admin-panel admin-content-panel mt-4" aria-labelledby="schedule-list-title">
    <header class="admin-panel-header">
        <div>
            <h2 id="schedule-list-title">Daftar jadwal</h2>
            <p class="admin-panel-meta">{{ number_format($schedules->total(), 0, ',', '.') }} jadwal ditemukan</p>
        </div>
    </header>

    @if ($schedules->isNotEmpty())
        <div class="admin-record-list">
            @foreach ($schedules as $entry)
                <article class="admin-record">
                    <div class="admin-record-main">
                        <div class="admin-record-heading">
                            <h3>{{ $entry->subject?->name ?? 'Mata kuliah tidak tersedia' }} · {{ $entry->room?->name ?? 'Ruang tidak tersedia' }}</h3>
                            @include('admin.partials.badge', ['label' => $entry->is_active ? 'Aktif' : 'Nonaktif', 'tone' => $entry->is_active ? 'positive' : null])
                        </div>
                        <p class="admin-record-meta">
                            <span>{{ $entry->room?->floor?->building?->name ?? 'Gedung tidak tersedia' }}</span>
                            <span>{{ \App\Services\ClassroomFinder::DAYS[$entry->day_of_week] ?? 'Hari tidak tersedia' }}, {{ substr($entry->start_time, 0, 5) }}–{{ substr($entry->end_time, 0, 5) }} WIB</span>
                            <span>{{ $entry->academicPeriod?->name ?? 'Periode akademik tidak tersedia' }}</span>
                        </p>
                    </div>
                    <div class="admin-record-actions">
                        <a class="admin-action" href="{{ route('admin.schedules.edit', $entry) }}">Edit jadwal</a>
                        <details class="admin-delete-details">
                            <summary class="admin-action">Hapus jadwal</summary>
                            <form method="post" action="{{ route('admin.schedules.destroy', $entry) }}" class="admin-delete-confirmation">
                                @csrf
                                @method('DELETE')
                                <label><input type="checkbox" name="confirm" value="1" required> Saya mengonfirmasi penghapusan jadwal ini.</label>
                                <button class="admin-action" type="submit">Hapus jadwal ini</button>
                            </form>
                        </details>
                    </div>
                </article>
            @endforeach
        </div>
    @elseif ($schedules->total())
        <div class="admin-record-empty">
            <strong>Tidak ada jadwal pada halaman ini.</strong>
            <p class="admin-table-caption mt-1">Gunakan navigasi halaman untuk melihat jadwal lainnya.</p>
        </div>
    @elseif ($hasFilters)
        <div class="admin-record-empty admin-empty">
            <strong>Tidak ada jadwal yang sesuai dengan filter.</strong>
            <p class="mt-1">Ubah pilihan filter atau tampilkan kembali semua jadwal.</p>
            <a class="admin-action mt-3" href="{{ route('admin.schedules.index') }}">Hapus filter</a>
        </div>
    @else
        <div class="admin-record-empty admin-empty">
            <strong>Belum ada jadwal ruangan.</strong>
            <p class="mt-1">Jadwal yang tercatat akan tampil di sini.</p>
            <a class="admin-action admin-action-primary mt-3" href="{{ route('admin.schedules.create') }}">Tambah jadwal</a>
        </div>
    @endif

    {{ $schedules->links('admin.partials.pagination', ['resourceLabel' => 'jadwal']) }}
</section>
@include('admin.partials.shell-end')
@endsection
