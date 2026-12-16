@extends('layouts.admin-auth')

@section('title', 'Ruangan')

@php
    $roomCollection = $rooms->getCollection();
    $pageActiveOpen = $roomCollection->filter(fn ($r) => $r->is_active && $r->operational_status === 'open')->count();
    $pageRestrictedOrInactive = $roomCollection->count() - $pageActiveOpen;
    $pageLinkedNodes = $roomCollection->filter(fn ($r) => ($r->navigation_nodes_count ?? 0) > 0)->count();
@endphp

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root">
    {{-- 1. Editorial Hero Banner with Architectural Floorplan Motif --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Data Kampus · Manajemen Ruangan</p>
            <h1>Ruangan</h1>
            <p>Cari ruangan dan lihat lantai, status operasional, serta jumlah node navigasinya.</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true">
                <path d="M12 52V18H56V10H108V26H168V52H118V34H74V52H12Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                <path d="M36 18V36H74M108 26V40H148" stroke="currentColor" stroke-width="1.2" stroke-dasharray="3 3" opacity="0.65" />
                <circle cx="74" cy="36" r="4" fill="currentColor" opacity="0.28" />
                <circle cx="74" cy="36" r="2" fill="currentColor" />
                <circle cx="148" cy="40" r="2.2" fill="currentColor" opacity="0.7" />
            </svg>
            <a class="admin-action admin-action-primary shrink-0" href="{{ route('admin.rooms.create', array_intersect_key($filters, array_flip(['building_id', 'floor_id']))) }}">Tambah Ruangan</a>
        </div>
    </header>

    {{-- 2. 4-Column Operational Summary Strip (Real Controller Data) --}}
    <section class="cm-summary-bar" aria-label="Ringkasan ruangan kampus">
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Total Terdata</p>
            <p class="cm-summary-val">{{ $rooms->total() }} ruangan</p>
            <p class="cm-summary-sub">Maks. {{ $rooms->perPage() }} baris/halaman</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Aktif · Terbuka</p>
            <p class="cm-summary-val">{{ $pageActiveOpen }} ruangan</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Terbatas / Nonaktif</p>
            <p class="cm-summary-val">{{ $pageRestrictedOrInactive }} ruangan</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Terikat Node Graf</p>
            <p class="cm-summary-val">{{ $pageLinkedNodes }} ruangan</p>
            <p class="cm-summary-sub">Terhubung navigasi (halaman ini)</p>
        </div>
    </section>

    {{-- 3. Single-Row Navigation Filter Toolbar --}}
    @include('admin.partials.navigation-filters', ['filterRoute' => 'admin.rooms.index', 'resourceLabel' => 'ruangan', 'searchLabel' => 'Cari kode atau nama'])

    {{-- 4. Editorial Room Inventory Table Card --}}
    <section class="dash-card" aria-labelledby="room-list-title">
        <div class="dash-card-header">
            <div>
                <h2 id="room-list-title">Daftar ruangan kampus</h2>
            </div>
            <p class="dash-card-sub">Diurutkan menurut kode · klik lantai untuk Detail Lantai</p>
        </div>

        <div class="ev-editorial-rule" aria-hidden="true"></div>

        @if ($rooms->isEmpty())
            <div class="admin-empty events-empty">
                <strong>{{ $rooms->total() ? 'Tidak ada ruangan pada halaman ini.' : 'Tidak ada ruangan yang cocok dengan filter.' }}</strong>
                @unless ($rooms->total())
                    <p class="mt-1">Ubah pencarian atau pilihan filter untuk melihat hasil lain.</p>
                @endunless
            </div>
        @else
            <div role="region" aria-label="Daftar ruangan" tabindex="0" class="cm-table-wrap">
                <table class="cm-table">
                    <caption class="sr-only">Lokasi, status, dan node navigasi ruangan</caption>
                    <thead>
                        <tr>
                            <th scope="col">Ruangan</th>
                            <th scope="col">Gedung</th>
                            <th scope="col">Lantai</th>
                            <th scope="col">Status</th>
                            <th scope="col">Node navigasi</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rooms as $room)
                            @php
                                $buildingCode = $room->floor?->building?->code;
                                $isLegacy = is_string($buildingCode) && str_starts_with($buildingCode, \App\Models\Building::LEGACY_NAVIGATION_PREFIX);
                                $lowerName = mb_strtolower((string) $room->name);
                                [$monoText, $monoTone] = match (true) {
                                    $isLegacy => ['AR', 'cm-mono--slate'],
                                    $room->room_type === 'laboratory' || str_contains($lowerName, 'lab') => ['LB', 'cm-mono--sky'],
                                    $room->room_type === 'lecturer' || str_contains($lowerName, 'dosen') => ['RD', 'cm-mono--emerald'],
                                    $room->room_type === 'administration' || str_contains($lowerName, 'admin') || str_contains($lowerName, 'sidang') => ['AD', 'cm-mono--amber'],
                                    $room->room_type === 'classroom' || str_contains($lowerName, 'kelas') => ['RK', 'cm-mono--indigo'],
                                    str_contains($lowerName, 'diskusi') => ['DS', 'cm-mono--emerald'],
                                    str_contains($lowerName, 'presentasi') => ['PR', 'cm-mono--sky'],
                                    default => [strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $room->code) ?: 'RN', 0, 2)), 'cm-mono--indigo'],
                                };
                                $opLabel = match ($room->operational_status) {
                                    'open' => 'Terbuka',
                                    'restricted' => 'Terbatas',
                                    'closed' => 'Ditutup',
                                    default => 'Status operasional tidak diketahui',
                                };
                            @endphp
                            <tr>
                                <th scope="row">
                                    <div class="cm-entity-cell">
                                        <span class="cm-mono {{ $monoTone }}" aria-hidden="true">{{ $monoText }}</span>
                                        <div class="cm-entity-copy">
                                            <div class="cm-cell-title">{{ $room->name }}</div>
                                            <div class="cm-cell-code">{{ $room->code }}</div>
                                        </div>
                                    </div>
                                </th>
                                <td>
                                    <div class="cm-cell-num">{{ $buildingCode ?? '—' }}</div>
                                    @if ($isLegacy)
                                        <span class="cm-cell-code block">Arsip · lokasi fisik belum diverifikasi</span>
                                    @endif
                                </td>
                                <td class="cm-floor-anchor">
                                    @include('admin.partials.floor-link', ['linkedFloor' => $room->floor])
                                </td>
                                <td>
                                    <div class="cm-status-stack">
                                        <span class="dash-badge-dot {{ $room->is_active ? 'dash-badge-dot--positive' : '' }}">
                                            {{ $room->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                        <span class="cm-status-sub">{{ $opLabel }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="cm-node-pill">{{ $room->navigation_nodes_count }} node</span>
                                </td>
                                <td>
                                    <div class="cm-cell-actions">
                                        @if ($room->floor?->building && ! $room->floor->building->isLegacyNavigationArchive())
                                            <a class="admin-action" href="{{ route('admin.rooms.edit', $room) }}">Edit Ruangan</a>
                                        @else
                                            <span class="dash-badge-dot">Arsip · Baca saja</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ev-list-footer">
                <span>{{ $rooms->firstItem() }}–{{ $rooms->lastItem() }} dari {{ $rooms->total() }} ruangan</span>
                <div>{{ $rooms->onEachSide(1)->links('admin.partials.pagination', ['resourceLabel' => 'ruangan']) }}</div>
            </div>
        @endif
    </section>
</div>

@include('admin.partials.shell-end')
@endsection
