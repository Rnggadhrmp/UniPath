@extends('layouts.admin-auth')

@section('title', 'Gedung')

@php
    $hasActiveFilters = (bool) array_filter($filters, fn ($value) => $value !== null && $value !== '');
    $pageCollection = $buildings->getCollection();
    $pagePublishedCount = $pageCollection->where('status', 'published')->count();
    $pageDraftCount = $pageCollection->count() - $pagePublishedCount;
    $pageVerifiedCount = $pageCollection->filter(fn ($b) => $b->hasVerifiedCoordinates())->count();
    $pageUnverifiedCount = $pageCollection->count() - $pageVerifiedCount;
@endphp

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root">
    {{-- 1. Editorial Hero Banner with Architectural Floorplan Motif --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Data Kampus · Manajemen Gedung</p>
            <h1>Gedung</h1>
            <p>Kelola inventaris, status publikasi, koordinat, dan kesiapan data gedung.</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true">
                <path d="M12 52V18H56V10H108V26H168V52H118V34H74V52H12Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                <path d="M36 18V36H74M108 26V40H148" stroke="currentColor" stroke-width="1.2" stroke-dasharray="3 3" opacity="0.65" />
                <circle cx="56" cy="36" r="4" fill="currentColor" opacity="0.28" />
                <circle cx="56" cy="36" r="2" fill="currentColor" />
                <circle cx="108" cy="26" r="2.2" fill="currentColor" opacity="0.7" />
                <circle cx="148" cy="40" r="2.2" fill="currentColor" opacity="0.7" />
            </svg>
            <a class="admin-action admin-action-primary shrink-0" href="{{ route('admin.buildings.create') }}">Tambah Gedung</a>
        </div>
    </header>

    {{-- 2. 4-Column Operational Summary Strip (Real Controller Data) --}}
    <section class="cm-summary-bar" aria-label="Ringkasan inventaris gedung">
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Inventaris Utama</p>
            <p class="cm-summary-val">{{ $buildings->total() }} gedung</p>
            <p class="cm-summary-sub">Maks. {{ $buildings->perPage() }} baris/halaman</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Status Terbit</p>
            <p class="cm-summary-val">{{ $pagePublishedCount }} terbit · {{ $pageDraftCount }} draf</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Verifikasi Koordinat</p>
            <p class="cm-summary-val">{{ $pageVerifiedCount }} terverifikasi</p>
            <p class="cm-summary-sub">{{ $pageUnverifiedCount }} menunggu atau belum diisi</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Arsip SIM-*</p>
            <p class="cm-summary-val">{{ $archivedBuildings->count() }} arsip</p>
            <p class="cm-summary-sub">Terpisah · baca saja</p>
        </div>
    </section>

    {{-- 3. Single-Row Editorial Filter Toolbar --}}
    <form action="{{ route('admin.buildings.index') }}" method="GET" class="ev-filter-bar" aria-label="Cari dan filter gedung">
        <div class="cm-filter-row--3">
            <div class="ev-filter-field">
                <label for="q">Nama atau kode</label>
                <input class="admin-field" id="q" name="q" type="search" maxlength="160" value="{{ $filters['q'] ?? '' }}" placeholder="Contoh: FTK-ELEKTRONIKA">
            </div>
            <div class="ev-filter-field">
                <label for="status">Publikasi</label>
                <select class="admin-field" id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Draf</option>
                    <option value="published" @selected(($filters['status'] ?? '') === 'published')>Terbit</option>
                </select>
            </div>
            <div class="ev-filter-field">
                <label for="coordinates">Koordinat</label>
                <select class="admin-field" id="coordinates" name="coordinates">
                    <option value="">Semua status koordinat</option>
                    <option value="missing" @selected(($filters['coordinates'] ?? '') === 'missing')>Belum diisi</option>
                    <option value="pending" @selected(($filters['coordinates'] ?? '') === 'pending')>Menunggu verifikasi</option>
                    <option value="verified" @selected(($filters['coordinates'] ?? '') === 'verified')>Terverifikasi</option>
                </select>
            </div>
            <div class="ev-filter-actions">
                <button class="admin-action admin-action-primary" type="submit">Terapkan filter</button>
                @if ($hasActiveFilters)
                    <a class="admin-action" href="{{ route('admin.buildings.index') }}">Hapus filter</a>
                @endif
            </div>
        </div>
    </form>

    {{-- 4. Editorial Building Inventory Table Card --}}
    <section class="dash-card" aria-labelledby="building-list-title">
        <div class="dash-card-header">
            <div>
                <h2 id="building-list-title">Inventaris gedung</h2>
            </div>
            <p class="dash-card-sub">{{ $buildings->total() }} gedung ditemukan · arsip SIM dipisahkan di bawah</p>
        </div>

        <div class="ev-editorial-rule" aria-hidden="true"></div>

        @if ($buildings->isEmpty())
            <div class="admin-empty events-empty">
                <strong>{{ $buildings->total() ? 'Tidak ada gedung pada halaman ini.' : 'Belum ada gedung di inventaris utama.' }}</strong>
                @if ($buildings->total() === 0 && ! $hasActiveFilters)
                    <p class="mt-1">Tambahkan gedung sebagai draf. Koordinat, lantai, dan peta dapat dilengkapi setelah diverifikasi.</p>
                    <a class="admin-action admin-action-primary mt-3" href="{{ route('admin.buildings.create') }}">Tambah Gedung</a>
                @elseif ($hasActiveFilters)
                    <p class="mt-1">Ubah kata pencarian atau filter, atau tampilkan kembali semua gedung.</p>
                    <a class="admin-action mt-3" href="{{ route('admin.buildings.index') }}">Hapus filter</a>
                @endif
            </div>
        @else
            <div role="region" aria-label="Daftar gedung" tabindex="0" class="cm-table-wrap">
                <table class="cm-table">
                    <caption class="sr-only">Data gedung, publikasi, verifikasi koordinat, dan ringkasan navigasi</caption>
                    <thead>
                        <tr>
                            <th scope="col">Gedung</th>
                            <th scope="col">Publikasi</th>
                            <th scope="col">Koordinat</th>
                            <th scope="col">Graf</th>
                            <th scope="col">Lantai</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($buildings as $building)
                            <tr>
                                <th scope="row">
                                    <a class="cm-cell-title" href="{{ route('admin.buildings.show', $building) }}">{{ $building->name }}</a>
                                    <div class="cm-cell-code">{{ $building->code }}</div>
                                </th>
                                <td>
                                    @if ($building->status === 'published')
                                        <span class="dash-badge-dot dash-badge-dot--positive">Terbit</span>
                                    @else
                                        <span class="dash-badge-dot">Draf</span>
                                    @endif
                                </td>
                                <td>
                                    @if (! $building->hasValidCoordinates())
                                        <span class="dash-badge-dot">Belum diisi</span>
                                    @elseif (! $building->hasVerifiedCoordinates())
                                        <span class="dash-badge-dot dash-badge-dot--warning">Menunggu verifikasi</span>
                                    @else
                                        <span class="dash-badge-dot dash-badge-dot--positive">Terverifikasi</span>
                                    @endif
                                </td>
                                <td class="cm-cell-num">v{{ $building->graph_version }}</td>
                                <td class="cm-cell-num">{{ $building->active_floors_count }} lantai</td>
                                <td>
                                    <div class="cm-cell-actions">
                                        <a class="admin-action" href="{{ route('admin.buildings.edit', $building) }}">Edit</a>
                                        <a class="ev-detail-link" href="{{ route('admin.buildings.show', $building) }}">Detail →</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ev-list-footer">
                <span>Menampilkan {{ $buildings->firstItem() }}–{{ $buildings->lastItem() }} dari {{ $buildings->total() }} gedung</span>
                <div>{{ $buildings->onEachSide(1)->links('admin.partials.pagination', ['resourceLabel' => 'gedung']) }}</div>
            </div>
        @endif
    </section>

    {{-- 5. Separate Read-Only Archive Section (SIM-*) --}}
    @if ($archivedBuildings->isNotEmpty())
        <section class="cm-archive-card" aria-labelledby="archived-building-title">
            <div class="dash-card-header">
                <div>
                    <h2 id="archived-building-title">Arsip navigasi (SIM-*)</h2>
                    <p class="dash-card-sub">Kode SIM-* disimpan terpisah dan tidak dapat dikelola sebagai gedung fisik.</p>
                </div>
                <span class="dash-badge-dot">{{ $archivedBuildings->count() }} arsip</span>
            </div>

            <ul class="cm-archive-list">
                @foreach ($archivedBuildings as $building)
                    <li class="cm-archive-row">
                        <div class="min-w-0">
                            <strong class="cm-cell-title">{{ $building->name }}</strong>
                            <p class="cm-cell-code">{{ $building->code }} · {{ $building->active_floors_count }} lantai aktif · status tersimpan {{ $building->status === 'published' ? 'terbit' : 'draf' }}</p>
                        </div>
                        <a class="admin-action" href="{{ route('admin.buildings.show', $building) }}">Lihat arsip</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>

@include('admin.partials.shell-end')
@endsection
