@extends('layouts.admin-auth')

@section('title', 'Reservasi Ruangan')

@php
    $hasFilters = (bool) array_filter(request()->only(['status', 'room', 'building', 'date']), fn ($value) => $value !== null && $value !== '');
    $rowCollection = $rows->getCollection();
    $pagePendingCount = $rowCollection->where('status', 'pending')->count();
    $pageReviewingCount = $rowCollection->where('status', 'reviewing')->count();
    $pageConfirmedCount = $rowCollection->where('status', 'confirmed')->count();
    $pageClosedCount = $rowCollection->whereIn('status', ['rejected', 'cancelled'])->count();
@endphp

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root res-root">
    {{-- 1. Editorial Hero Banner with Architectural Approval Motif --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Layanan · Reservasi Ruangan</p>
            <h1>Reservasi Ruangan</h1>
            <p>Tinjau pengajuan peminjaman ruang kelas berdasarkan jadwal penggunaan (WIB) dan alur persetujuan resmi.</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true">
                <rect x="14" y="10" width="112" height="44" rx="6" stroke="currentColor" stroke-width="1.4" />
                <path d="M14 23H126M52 23V54M88 23V54" stroke="currentColor" stroke-width="1.2" opacity="0.55" />
                <path d="M126 32H144" stroke="currentColor" stroke-width="1.4" stroke-dasharray="3 3" />
                <circle cx="158" cy="32" r="14" stroke="currentColor" stroke-width="1.5" fill="currentColor" fill-opacity="0.1" />
                <path d="M152 32.5L156 36.5L164.5 27.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <a class="admin-action shrink-0" href="{{ route('admin.schedules.preview') }}">Cari kelas kosong</a>
        </div>
    </header>

    {{-- 2. 4-Column Operational Summary Strip (Real Controller Data) --}}
    <section class="cm-summary-bar" aria-label="Ringkasan pengajuan reservasi">
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Total Pengajuan</p>
            <p class="cm-summary-val">{{ number_format($rows->total(), 0, ',', '.') }} reservasi</p>
            <p class="cm-summary-sub">Maks. {{ $rows->perPage() }} baris/halaman</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Perlu Tindakan</p>
            <p class="cm-summary-val">{{ $pagePendingCount }} diajukan · {{ $pageReviewingCount }} ditinjau</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Disetujui</p>
            <p class="cm-summary-val">{{ $pageConfirmedCount }} reservasi</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Ditolak / Dibatalkan</p>
            <p class="cm-summary-val">{{ $pageClosedCount }} reservasi</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
    </section>

    {{-- 3. Single-Row Editorial Filter Toolbar --}}
    <form method="get" action="{{ route('admin.reservations.index') }}" class="ev-filter-bar" aria-label="Cari dan filter pengajuan reservasi">
        <div class="cm-filter-row--4">
            <div class="ev-filter-field">
                <label for="reservation-status">Status</label>
                <select class="admin-field" id="reservation-status" name="status">
                    <option value="">Semua status</option>
                    @foreach (\App\Services\ReservationWorkflow::LABELS as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @include('admin.buildings.field-error', ['name' => 'status'])
            </div>

            <div class="ev-filter-field">
                <label for="reservation-room">Nama atau kode ruang</label>
                <input class="admin-field" id="reservation-room" type="search" name="room" value="{{ request('room') }}" maxlength="120" placeholder="Contoh: Kelas Cendana / A05">
                @include('admin.buildings.field-error', ['name' => 'room'])
            </div>

            <div class="ev-filter-field">
                <label for="reservation-building">Nama atau kode gedung</label>
                <input class="admin-field" id="reservation-building" type="search" name="building" value="{{ request('building') }}" maxlength="160" placeholder="Contoh: PUSAT-PAMERAN">
                @include('admin.buildings.field-error', ['name' => 'building'])
            </div>

            <div class="ev-filter-field">
                <label for="reservation-date">Tanggal penggunaan (WIB)</label>
                <input class="admin-field" id="reservation-date" type="date" name="date" value="{{ request('date') }}">
                @include('admin.buildings.field-error', ['name' => 'date'])
            </div>

            <div class="ev-filter-actions">
                <button class="admin-action admin-action-primary" type="submit">Terapkan filter</button>
                @if ($hasFilters)
                    <a class="admin-action" href="{{ route('admin.reservations.index') }}">Hapus filter</a>
                @endif
            </div>
        </div>
    </form>

    {{-- 4. Editorial Reservation Queue Table Card --}}
    <section class="dash-card" aria-labelledby="reservation-list-title">
        <div class="dash-card-header">
            <div>
                <h2 id="reservation-list-title">Daftar pengajuan</h2>
            </div>
            <p class="dash-card-sub">{{ number_format($rows->total(), 0, ',', '.') }} reservasi ditemukan · Diurutkan dari waktu penggunaan terbaru</p>
        </div>

        <div class="ev-editorial-rule" aria-hidden="true"></div>

        @if ($rows->isNotEmpty())
            <div role="region" aria-label="Daftar pengajuan reservasi" tabindex="0" class="cm-table-wrap">
                <table class="cm-table">
                    <caption class="sr-only">Pengajuan reservasi ruangan, pemohon, jadwal penggunaan WIB, status, dan tindakan peninjauan</caption>
                    <thead>
                        <tr>
                            <th scope="col">Pengajuan &amp; Ruang</th>
                            <th scope="col">Pemohon &amp; Keperluan</th>
                            <th scope="col">Waktu Penggunaan (WIB)</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php
                                $building = $row->room?->floor?->building;
                                $startWib = $row->starts_at->timezone('Asia/Jakarta');
                                $endWib = $row->ends_at->timezone('Asia/Jakarta');
                                $isOpenQueue = in_array($row->status, ['pending', 'reviewing'], true);
                                $statusLabel = \App\Services\ReservationWorkflow::LABELS[$row->status] ?? 'Status lain';
                                $statusClass = match ($row->status) {
                                    'pending' => 'dash-badge-dot--warning',
                                    'reviewing' => 'res-badge--reviewing',
                                    'confirmed' => 'dash-badge-dot--positive',
                                    'rejected' => 'res-badge--danger',
                                    default => '',
                                };
                                $purposeLabel = \App\Services\ReservationWorkflow::PURPOSES[$row->purpose] ?? $row->purpose;
                            @endphp
                            <tr>
                                <th scope="row">
                                    <div class="res-entity-cell">
                                        <div class="res-date-box {{ $isOpenQueue ? 'res-date-box--active' : '' }}" aria-hidden="true">
                                            <span class="res-date-day">{{ $startWib->format('d') }}</span>
                                            <span class="res-date-month">{{ $startWib->locale('id')->translatedFormat('M') }}</span>
                                        </div>
                                        <div class="cm-entity-copy">
                                            <div>
                                                <a class="cm-cell-title" href="{{ route('admin.reservations.show', $row) }}">{{ \App\Services\ExhibitionDirectory::historicalName($row) ?? 'Ruang tidak tersedia' }}</a>
                                                <span class="res-id-tag">#{{ $row->id }}</span>
                                            </div>
                                            <div class="cm-cell-code">{{ $row->room?->code ?? '—' }} · {{ $building?->name ?? 'Gedung tidak tersedia' }}</div>
                                        </div>
                                    </div>
                                </th>
                                <td>
                                    <div class="res-requester-name">{{ $row->user?->name ?? 'Pemohon tidak tersedia' }}</div>
                                    <div class="res-meta-inline">
                                        <span>{{ $purposeLabel }}</span>
                                        <span>· {{ number_format($row->participant_count, 0, ',', '.') }} peserta</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="sch-slot-time">
                                        <time datetime="{{ $row->starts_at->toIso8601String() }}">{{ $startWib->format('H:i') }}</time>–<time datetime="{{ $row->ends_at->toIso8601String() }}">{{ $endWib->format('H:i') }} WIB</time>
                                    </div>
                                    <div class="sch-slot-day">{{ $startWib->locale('id')->translatedFormat('d M Y') }}</div>
                                </td>
                                <td>
                                    <span class="dash-badge-dot {{ $statusClass }}">{{ $statusLabel }}</span>
                                </td>
                                <td>
                                    <div class="cm-cell-actions">
                                        <a class="admin-action {{ $isOpenQueue ? 'admin-action-primary' : '' }}" href="{{ route('admin.reservations.show', $row) }}">
                                            {{ $isOpenQueue ? 'Tinjau pengajuan' : 'Lihat detail' }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ev-list-footer">
                <span>Menampilkan {{ $rows->firstItem() }}–{{ $rows->lastItem() }} dari {{ number_format($rows->total(), 0, ',', '.') }} reservasi</span>
                <div>{{ $rows->links('admin.partials.pagination', ['resourceLabel' => 'reservasi']) }}</div>
            </div>
        @elseif ($rows->total())
            <div class="admin-empty events-empty">
                <strong>Tidak ada reservasi pada halaman ini.</strong>
                <p class="mt-1">Gunakan navigasi halaman untuk melihat pengajuan lainnya.</p>
            </div>
            {{ $rows->links('admin.partials.pagination', ['resourceLabel' => 'reservasi']) }}
        @elseif ($hasFilters)
            <div class="admin-empty events-empty">
                <strong>Tidak ada reservasi yang sesuai dengan filter.</strong>
                <p class="mt-1">Ubah pilihan atau tampilkan kembali semua pengajuan.</p>
                <a class="admin-action mt-3" href="{{ route('admin.reservations.index') }}">Hapus filter</a>
            </div>
        @else
            <div class="admin-empty events-empty">
                <strong>Belum ada pengajuan reservasi.</strong>
                <p class="mt-1">Pengajuan yang masuk akan tampil di sini.</p>
            </div>
        @endif
    </section>
</div>

@include('admin.partials.shell-end')
@endsection
