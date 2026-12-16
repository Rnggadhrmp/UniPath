@extends('layouts.admin-auth')

@section('title', 'Jadwal Ruangan')

@php
    $hasFilters = (bool) array_filter(request()->only(['building_id', 'room_id', 'day_of_week', 'time']), fn ($value) => $value !== null && $value !== '');
    $scheduleCollection = $schedules->getCollection();
    $pageActiveCount = $scheduleCollection->where('is_active', true)->count();
    $pageInactiveCount = $scheduleCollection->count() - $pageActiveCount;
    $buildingChoices = $rooms
        ->filter(fn ($room) => $room->floor?->building !== null)
        ->mapWithKeys(fn ($room) => [$room->floor->building->id => $room->floor->building->name])
        ->sort();
    $roomChoices = $rooms->mapWithKeys(fn ($room) => [$room->id => $room->name.' · '.$room->code]);
    $dayShort = [1 => 'SEN', 2 => 'SEL', 3 => 'RAB', 4 => 'KAM', 5 => 'JUM', 6 => 'SAB', 7 => 'MIN'];
@endphp

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root sch-root">
    {{-- 1. Editorial Hero Banner with Architectural Schedule Motif --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Layanan · Jadwal Ruangan</p>
            <h1>Jadwal Ruangan</h1>
            <p>Kelola jadwal mingguan ruang kelas dalam waktu Indonesia barat (WIB).</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true">
                <rect x="14" y="10" width="156" height="44" rx="6" stroke="currentColor" stroke-width="1.4" />
                <path d="M14 23H170M58 23V54M114 23V54" stroke="currentColor" stroke-width="1.2" opacity="0.55" />
                <rect x="22" y="29" width="28" height="10" rx="3" fill="currentColor" opacity="0.22" />
                <rect x="66" y="34" width="40" height="12" rx="3" fill="currentColor" opacity="0.32" />
                <rect x="122" y="28" width="38" height="9" rx="3" fill="currentColor" opacity="0.22" />
                <circle cx="36" cy="16.5" r="2" fill="currentColor" />
                <circle cx="86" cy="16.5" r="2" fill="currentColor" opacity="0.65" />
                <circle cx="141" cy="16.5" r="2" fill="currentColor" opacity="0.65" />
            </svg>
            <div class="sch-hero-actions">
                <a class="admin-action shrink-0" href="{{ route('admin.schedules.preview') }}">Cari kelas kosong</a>
                <a class="admin-action admin-action-primary shrink-0" href="{{ route('admin.schedules.create') }}">Tambah jadwal</a>
            </div>
        </div>
    </header>

    {{-- 2. 4-Column Operational Summary Strip (Real Controller Data) --}}
    <section class="cm-summary-bar" aria-label="Ringkasan jadwal ruangan">
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Total Jadwal</p>
            <p class="cm-summary-val">{{ number_format($schedules->total(), 0, ',', '.') }} jadwal</p>
            <p class="cm-summary-sub">Maks. {{ $schedules->perPage() }} baris/halaman</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Status Aktif</p>
            <p class="cm-summary-val">{{ $pageActiveCount }} aktif · {{ $pageInactiveCount }} nonaktif</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Inventaris Kelas</p>
            <p class="cm-summary-val">{{ $rooms->count() }} ruang kelas</p>
            <p class="cm-summary-sub">Tipe ruang kelas non-arsip</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Zona Waktu</p>
            <p class="cm-summary-val">WIB (Asia/Jakarta)</p>
            <p class="cm-summary-sub">Berulang mingguan per periode</p>
        </div>
    </section>

    {{-- 3. Single-Row Editorial Filter Toolbar --}}
    <form class="ev-filter-bar" method="get" action="{{ route('admin.schedules.index') }}" aria-label="Filter jadwal">
        <div class="cm-filter-row--4">
            <div class="ev-filter-field">
                <label for="schedule-building_id">Gedung</label>
                <select class="admin-field" id="schedule-building_id" name="building_id">
                    <option value="">Semua gedung</option>
                    @foreach ($buildingChoices as $id => $name)
                        <option value="{{ $id }}" @selected(request('building_id') == $id)>{{ $name }}</option>
                    @endforeach
                </select>
                @include('admin.buildings.field-error', ['name' => 'building_id'])
            </div>

            <div class="ev-filter-field">
                <label for="schedule-room_id">Ruangan</label>
                <select class="admin-field" id="schedule-room_id" name="room_id">
                    <option value="">Semua ruangan</option>
                    @foreach ($roomChoices as $id => $name)
                        <option value="{{ $id }}" @selected(request('room_id') == $id)>{{ $name }}</option>
                    @endforeach
                </select>
                @include('admin.buildings.field-error', ['name' => 'room_id'])
            </div>

            <div class="ev-filter-field">
                <label for="schedule-day_of_week">Hari</label>
                <select class="admin-field" id="schedule-day_of_week" name="day_of_week">
                    <option value="">Semua hari</option>
                    @foreach (\App\Services\ClassroomFinder::DAYS as $id => $name)
                        <option value="{{ $id }}" @selected(request('day_of_week') == $id)>{{ $name }}</option>
                    @endforeach
                </select>
                @include('admin.buildings.field-error', ['name' => 'day_of_week'])
            </div>

            <div class="ev-filter-field">
                <label for="schedule-time">Berlangsung pukul (WIB)</label>
                <input class="admin-field" id="schedule-time" type="time" name="time" value="{{ request('time') }}">
                @include('admin.buildings.field-error', ['name' => 'time'])
            </div>

            <div class="ev-filter-actions">
                <button class="admin-action admin-action-primary" type="submit">Terapkan filter</button>
                @if ($hasFilters)
                    <a class="admin-action" href="{{ route('admin.schedules.index') }}">Hapus filter</a>
                @endif
            </div>
        </div>
    </form>

    {{-- 4. Editorial Schedule Table Card --}}
    <section class="dash-card" aria-labelledby="schedule-list-title">
        <div class="dash-card-header">
            <div>
                <h2 id="schedule-list-title">Daftar jadwal</h2>
            </div>
            <p class="dash-card-sub">{{ number_format($schedules->total(), 0, ',', '.') }} jadwal ditemukan · Diurutkan menurut hari &amp; waktu mulai</p>
        </div>

        <div class="ev-editorial-rule" aria-hidden="true"></div>

        @error('confirm')
            <div class="cm-quiet-alert" role="alert">{{ $message }}</div>
        @enderror

        @if ($schedules->isNotEmpty())
            <div role="region" aria-label="Daftar jadwal ruangan" tabindex="0" class="cm-table-wrap">
                <table class="cm-table">
                    <caption class="sr-only">Jadwal mingguan ruang kelas, mata kuliah, periode akademik, dan aksi pengelolaan</caption>
                    <thead>
                        <tr>
                            <th scope="col">Hari &amp; Waktu (WIB)</th>
                            <th scope="col">Mata Kuliah &amp; Periode</th>
                            <th scope="col">Ruangan &amp; Gedung</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($schedules as $entry)
                            @php
                                $dayIndex = (int) $entry->day_of_week;
                                $dayName = \App\Services\ClassroomFinder::DAYS[$dayIndex] ?? 'Hari tidak tersedia';
                                $dayAbbr = $dayShort[$dayIndex] ?? 'HR';
                                $dayTone = in_array($dayIndex, [1, 2, 3, 4, 5, 6, 7], true) ? $dayIndex : 7;
                            @endphp
                            <tr>
                                <th scope="row">
                                    <div class="sch-slot-cell">
                                        <span class="sch-day-tile sch-day-tile--{{ $dayTone }}" aria-hidden="true">{{ $dayAbbr }}</span>
                                        <div class="sch-slot-copy">
                                            <div class="sch-slot-time">{{ substr((string) $entry->start_time, 0, 5) }}–{{ substr((string) $entry->end_time, 0, 5) }} WIB</div>
                                            <div class="sch-slot-day">{{ $dayName }}</div>
                                        </div>
                                    </div>
                                </th>
                                <td>
                                    <div class="cm-cell-title">{{ $entry->subject?->name ?? 'Mata kuliah tidak tersedia' }}</div>
                                    <div class="cm-cell-code">{{ $entry->academicPeriod?->name ?? 'Periode akademik tidak tersedia' }}</div>
                                </td>
                                <td>
                                    <div class="cm-cell-title">{{ $entry->room?->name ?? 'Ruang tidak tersedia' }}</div>
                                    <div class="cm-cell-code">
                                        {{ $entry->room?->floor?->building?->name ?? 'Gedung tidak tersedia' }}@if ($entry->room?->floor?->label) · {{ $entry->room->floor->label }}@endif
                                    </div>
                                </td>
                                <td>
                                    <span class="dash-badge-dot {{ $entry->is_active ? 'dash-badge-dot--positive' : '' }}">
                                        {{ $entry->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="cm-cell-actions">
                                        <a class="admin-action" href="{{ route('admin.schedules.edit', $entry) }}">Edit jadwal</a>
                                        <details class="sch-delete-details">
                                            <summary class="admin-action">Hapus jadwal</summary>
                                            <form method="post" action="{{ route('admin.schedules.destroy', $entry) }}" class="sch-delete-popover">
                                                @csrf
                                                @method('DELETE')
                                                <label>
                                                    <input type="checkbox" name="confirm" value="1" required>
                                                    <span>Saya mengonfirmasi penghapusan jadwal ini.</span>
                                                </label>
                                                <button class="admin-action ev-btn-danger" type="submit">Hapus jadwal ini</button>
                                            </form>
                                        </details>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ev-list-footer">
                <span>Menampilkan {{ $schedules->firstItem() }}–{{ $schedules->lastItem() }} dari {{ number_format($schedules->total(), 0, ',', '.') }} jadwal</span>
                <div>{{ $schedules->links('admin.partials.pagination', ['resourceLabel' => 'jadwal']) }}</div>
            </div>
        @elseif ($schedules->total())
            <div class="admin-empty events-empty">
                <strong>Tidak ada jadwal pada halaman ini.</strong>
                <p class="mt-1">Gunakan navigasi halaman untuk melihat jadwal lainnya.</p>
            </div>
            {{ $schedules->links('admin.partials.pagination', ['resourceLabel' => 'jadwal']) }}
        @elseif ($hasFilters)
            <div class="admin-empty events-empty">
                <strong>Tidak ada jadwal yang sesuai dengan filter.</strong>
                <p class="mt-1">Ubah pilihan filter atau tampilkan kembali semua jadwal.</p>
                <a class="admin-action mt-3" href="{{ route('admin.schedules.index') }}">Hapus filter</a>
            </div>
        @else
            <div class="admin-empty events-empty">
                <strong>Belum ada jadwal ruangan.</strong>
                <p class="mt-1">Jadwal yang tercatat akan tampil di sini.</p>
                <a class="admin-action admin-action-primary mt-3" href="{{ route('admin.schedules.create') }}">Tambah jadwal</a>
            </div>
        @endif
    </section>
</div>

@include('admin.partials.shell-end')
@endsection
