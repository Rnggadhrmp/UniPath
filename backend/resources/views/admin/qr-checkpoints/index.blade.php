@extends('layouts.admin-auth')

@section('title', 'Checkpoint QR')

@php
    $checkpointCollection = $checkpoints->getCollection();
    $pageActiveCount = $checkpointCollection->where('is_active', true)->count();
    $pageInactiveCount = $checkpointCollection->count() - $pageActiveCount;
    $pageWithRoomCount = $checkpointCollection->filter(fn ($cp) => $cp->node?->room !== null)->count();
    $selectedFloor = isset($filters['floor_id']) ? $floors->firstWhere('id', $filters['floor_id']) : null;
    $selectedBuilding = $selectedFloor
        ? $buildings->firstWhere('id', $selectedFloor->building_id)
        : (isset($filters['building_id']) ? $buildings->firstWhere('id', $filters['building_id']) : null);
    $hasActiveFilters = filled($filters['q'] ?? null)
        || isset($filters['building_id'])
        || isset($filters['floor_id'])
        || isset($filters['status']);
    $tableHeading = $selectedFloor && $selectedBuilding
        ? 'Checkpoint QR di '.$selectedBuilding->name.' · '.($selectedFloor->label ?: 'Lantai '.$selectedFloor->floor_number)
        : 'Daftar konfigurasi checkpoint QR';
@endphp

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root">
    {{-- 1. Editorial Hero Banner with Wayfinding Route Motif --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Data Kampus · Checkpoint QR{{ $selectedFloor ? ' · Konteks Lantai' : '' }}</p>
            <h1>Checkpoint QR</h1>
            <p>Status menggambarkan konfigurasi checkpoint di sistem. Pemindaian QR fisik belum diverifikasi.</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true">
                <path d="M18 46H54V22H106V42H164" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M82 22V10M136 42V54" stroke="currentColor" stroke-width="1.3" stroke-dasharray="3 3" opacity="0.65" />
                <circle cx="18" cy="46" r="4" fill="currentColor" />
                <circle cx="82" cy="22" r="4.5" fill="currentColor" opacity="0.26" />
                <circle cx="82" cy="22" r="2.2" fill="currentColor" />
                <circle cx="164" cy="42" r="4.5" stroke="currentColor" stroke-width="1.6" fill="none" />
                <circle cx="164" cy="42" r="1.8" fill="currentColor" />
            </svg>
            <span class="dash-badge-dot dash-badge-dot--warning">Daftar baca-saja</span>
        </div>
    </header>

    {{-- 2. Read-Only & Physical QR Verification Callout --}}
    <aside class="qr-readonly-banner" aria-label="Keterangan tampilan baca-saja">
        <span class="qr-readonly-accent" aria-hidden="true"></span>
        <div class="qr-readonly-body">
            <strong>Tampilan daftar konfigurasi baca-saja · Pemindaian QR fisik belum diverifikasi</strong>
            <p>Token hash QR tidak ditampilkan. Pembuatan, pratinjau QR, unduh/cetak, dan penghapusan belum tersedia di Admin Web.</p>
        </div>
    </aside>

    {{-- 3. 4-Column Real Operational Summary Strip --}}
    <section class="cm-summary-bar" aria-label="Ringkasan konfigurasi checkpoint QR">
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Total Terdata</p>
            <p class="cm-summary-val">{{ $checkpoints->total() }} checkpoint</p>
            <p class="cm-summary-sub">Maks. {{ $checkpoints->perPage() }} baris/halaman</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Status Aktif</p>
            <p class="cm-summary-val">{{ $pageActiveCount }} aktif</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Status Nonaktif</p>
            <p class="cm-summary-val">{{ $pageInactiveCount }} nonaktif</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Terikat Ruangan</p>
            <p class="cm-summary-val">{{ $pageWithRoomCount }} checkpoint</p>
            <p class="cm-summary-sub">Node terkait ruang (halaman ini)</p>
        </div>
    </section>

    {{-- 4. Contextual Return Link & Single-Row Filter Toolbar --}}
    @include('admin.partials.navigation-filters', ['filterRoute' => 'admin.qr-checkpoints.index', 'resourceLabel' => 'checkpoint QR', 'searchLabel' => 'Cari label atau lokasi'])

    {{-- 5. Editorial QR Checkpoint Table Card --}}
    <section class="dash-card" aria-labelledby="qr-list-title">
        <div class="dash-card-header">
            <div>
                <h2 id="qr-list-title">{{ $tableHeading }}</h2>
            </div>
            <p class="dash-card-sub">Diurutkan menurut ID · Klik lantai untuk membuka Detail Lantai</p>
        </div>

        <div class="ev-editorial-rule" aria-hidden="true"></div>

        @if ($checkpoints->isEmpty())
            <div class="admin-empty events-empty">
                <strong>{{ $checkpoints->total() ? 'Tidak ada checkpoint QR pada halaman ini.' : 'Tidak ada checkpoint yang cocok dengan filter.' }}</strong>
                @unless ($checkpoints->total())
                    <p class="mt-1">Ubah pencarian atau pilihan filter untuk melihat hasil lain.</p>
                    @if ($hasActiveFilters)
                        <a class="admin-action mt-3" href="{{ route('admin.qr-checkpoints.index') }}">Hapus filter</a>
                    @endif
                @endunless
            </div>
        @else
            <div role="region" aria-label="Daftar checkpoint QR" tabindex="0" class="cm-table-wrap">
                <table class="cm-table">
                    <caption class="sr-only">Lokasi dan status konfigurasi checkpoint QR</caption>
                    <thead>
                        <tr>
                            <th scope="col">Checkpoint</th>
                            <th scope="col">Gedung</th>
                            <th scope="col">Lantai</th>
                            <th scope="col">Lokasi dan node</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($checkpoints as $checkpoint)
                            @php
                                $buildingCode = $checkpoint->node?->floor?->building?->code;
                                $isLegacy = is_string($buildingCode) && str_starts_with($buildingCode, \App\Models\Building::LEGACY_NAVIGATION_PREFIX);
                            @endphp
                            <tr>
                                <th scope="row">
                                    @if (filled($checkpoint->label))
                                        <span class="cm-cell-title">{{ $checkpoint->label }}</span>
                                    @else
                                        <span class="qr-label-muted">Checkpoint tanpa label</span>
                                    @endif
                                </th>
                                <td>
                                    <div class="cm-cell-num">{{ $buildingCode ?? '—' }}</div>
                                    @if ($isLegacy)
                                        <span class="cm-cell-code block">Arsip · lokasi fisik belum diverifikasi</span>
                                    @endif
                                </td>
                                <td class="cm-floor-anchor">
                                    @include('admin.partials.floor-link', ['linkedFloor' => $checkpoint->node?->floor])
                                </td>
                                <td>
                                    <div class="qr-location-stack">
                                        @if ($checkpoint->node?->room)
                                            <span class="qr-location-room">{{ $checkpoint->node->room->code }} · {{ $checkpoint->node->room->name }}</span>
                                        @endif
                                        <span class="qr-location-node">{{ $checkpoint->node?->code ?? 'Node tidak tersedia' }}@if ($checkpoint->node?->name) · {{ $checkpoint->node->name }}@endif</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="qr-status-cell">
                                        <span class="dash-badge-dot {{ $checkpoint->is_active ? 'dash-badge-dot--positive' : '' }}">
                                            {{ $checkpoint->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ev-list-footer">
                <span>{{ $checkpoints->firstItem() }}–{{ $checkpoints->lastItem() }} dari {{ $checkpoints->total() }} checkpoint QR</span>
                <div>{{ $checkpoints->onEachSide(1)->links('admin.partials.pagination', ['resourceLabel' => 'checkpoint QR']) }}</div>
            </div>
        @endif
    </section>
</div>

@include('admin.partials.shell-end')
@endsection
