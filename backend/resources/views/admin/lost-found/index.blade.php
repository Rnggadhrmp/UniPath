@extends('layouts.admin-auth')

@section('title', 'Barang Hilang & Temuan')

@php
    $hasFilters = (bool) array_filter($filters, fn ($value) => $value !== null && $value !== '');
    $itemCollection = $items->getCollection();
    $pageLostCount = $itemCollection->where('item_type', 'lost')->count();
    $pageFoundCount = $itemCollection->where('item_type', 'found')->count();
    $pageSubmittedCount = $itemCollection->where('status', 'submitted')->count();
    $pagePublishedCount = $itemCollection->where('status', 'published')->count();
    $pageClaimsTotal = (int) $itemCollection->sum('claims_count');
    $activeType = $filters['type'] ?? '';
    $baseFilterQuery = collect($filters)->except('type')->filter(fn ($v) => $v !== null && $v !== '')->all();
@endphp

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root lf-root">
    {{-- 1. Editorial Hero Banner with Wayfinding & Lost/Found Motif --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Moderasi · Barang Hilang &amp; Temuan</p>
            <h1>Barang Hilang dan Temuan</h1>
            <p>Moderasi laporan barang hilang maupun temuan, atur visibilitas publik, serta tinjau klaim kepemilikan yang diajukan mahasiswa atau dosen.</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true">
                <rect x="16" y="14" width="60" height="36" rx="6" stroke="currentColor" stroke-width="1.4" />
                <path d="M16 26H76M46 14V26" stroke="currentColor" stroke-width="1.2" opacity="0.6" />
                <path d="M76 32H112" stroke="currentColor" stroke-width="1.4" stroke-dasharray="3 3" />
                <circle cx="144" cy="30" r="15" stroke="currentColor" stroke-width="1.5" fill="currentColor" fill-opacity="0.1" />
                <path d="M155 41L166 52" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                <circle cx="144" cy="30" r="4" fill="currentColor" opacity="0.55" />
            </svg>
            @if ($pageSubmittedCount > 0)
                <span class="dash-badge-dot dash-badge-dot--warning">{{ $pageSubmittedCount }} menunggu moderasi</span>
            @else
                <span class="dash-badge-dot dash-badge-dot--positive">Antrean moderasi bersih</span>
            @endif
        </div>
    </header>

    {{-- 2. 4-Column Operational Summary Strip (Real Controller Data) --}}
    <section class="cm-summary-bar" aria-label="Ringkasan moderasi barang hilang dan temuan">
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Total Laporan</p>
            <p class="cm-summary-val">{{ number_format($items->total(), 0, ',', '.') }} laporan</p>
            <p class="cm-summary-sub">Maks. {{ $items->perPage() }} baris/halaman</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Komposisi Jenis</p>
            <p class="cm-summary-val">{{ $pageLostCount }} hilang · {{ $pageFoundCount }} temuan</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Status Moderasi</p>
            <p class="cm-summary-val">{{ $pageSubmittedCount }} diajukan · {{ $pagePublishedCount }} terbit</p>
            <p class="cm-summary-sub">Pada halaman ini</p>
        </div>
        <div class="cm-summary-item">
            <p class="cm-summary-kicker">Klaim Kepemilikan</p>
            <p class="cm-summary-val">{{ number_format($pageClaimsTotal, 0, ',', '.') }} klaim</p>
            <p class="cm-summary-sub">Tercatat pada halaman ini</p>
        </div>
    </section>

    {{-- 3. Single-Row Editorial Filter Toolbar --}}
    <form action="{{ route('admin.lost-found.index') }}" method="GET" class="ev-filter-bar" aria-label="Cari dan filter laporan barang">
        <div class="cm-filter-row--4">
            <div class="ev-filter-field">
                <label for="lost-found-q">Pencarian</label>
                <input class="admin-field" id="lost-found-q" name="q" type="search" maxlength="120" value="{{ $filters['q'] ?? '' }}" placeholder="Nama barang, lokasi, atau pelapor...">
                @include('admin.buildings.field-error', ['name' => 'q'])
            </div>

            <div class="ev-filter-field">
                <label for="lost-found-type">Jenis laporan</label>
                <select class="admin-field" id="lost-found-type" name="type">
                    <option value="">Semua jenis</option>
                    @foreach (\App\Models\LostFoundItem::TYPES as $key => $label)
                        <option value="{{ $key }}" @selected($activeType === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @include('admin.buildings.field-error', ['name' => 'type'])
            </div>

            <div class="ev-filter-field">
                <label for="lost-found-category">Kategori</label>
                <select class="admin-field" id="lost-found-category" name="category">
                    <option value="">Semua kategori</option>
                    @foreach (\App\Models\LostFoundItem::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['category'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @include('admin.buildings.field-error', ['name' => 'category'])
            </div>

            <div class="ev-filter-field">
                <label for="lost-found-status">Status</label>
                <select class="admin-field" id="lost-found-status" name="status">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\LostFoundItem::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @include('admin.buildings.field-error', ['name' => 'status'])
            </div>

            <div class="ev-filter-actions">
                <button class="admin-action admin-action-primary" type="submit">Terapkan filter</button>
                @if ($hasFilters)
                    <a class="admin-action" href="{{ route('admin.lost-found.index') }}">Hapus filter</a>
                @endif
            </div>
        </div>
    </form>

    {{-- 4. Editorial Lost & Found Moderation Table Card --}}
    <section class="dash-card" aria-labelledby="lost-found-list-title">
        <div class="dash-card-header">
            <div class="flex flex-wrap items-center gap-4">
                <div>
                    <h2 id="lost-found-list-title">Daftar laporan</h2>
                    <p class="dash-card-sub">{{ number_format($items->total(), 0, ',', '.') }} laporan ditemukan · Diurutkan dari pengajuan terbaru</p>
                </div>
            </div>

            {{-- Quick Visual Separation: All / Lost / Found --}}
            <nav class="lf-type-tabs" aria-label="Filter cepat jenis laporan">
                <a class="lf-type-tab {{ $activeType === '' ? 'lf-type-tab--active' : '' }}" href="{{ route('admin.lost-found.index', $baseFilterQuery) }}">Semua</a>
                <a class="lf-type-tab {{ $activeType === 'lost' ? 'lf-type-tab--active' : '' }}" href="{{ route('admin.lost-found.index', $baseFilterQuery + ['type' => 'lost']) }}">Barang hilang</a>
                <a class="lf-type-tab {{ $activeType === 'found' ? 'lf-type-tab--active' : '' }}" href="{{ route('admin.lost-found.index', $baseFilterQuery + ['type' => 'found']) }}">Barang temuan</a>
            </nav>
        </div>

        <div class="ev-editorial-rule" aria-hidden="true"></div>

        @if ($items->isNotEmpty())
            <div role="region" aria-label="Daftar laporan barang hilang dan temuan" tabindex="0" class="cm-table-wrap">
                <table class="cm-table">
                    <caption class="sr-only">Daftar laporan barang hilang dan temuan, pelapor, lokasi, klaim, status moderasi, dan aksi peninjauan</caption>
                    <thead>
                        <tr>
                            <th scope="col">Barang &amp; Jenis</th>
                            <th scope="col">Pelapor &amp; Lokasi</th>
                            <th scope="col">Klaim</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            @php
                                $isFound = $item->item_type === 'found';
                                $typeLabel = \App\Models\LostFoundItem::TYPES[$item->item_type] ?? 'Jenis lain';
                                $categoryLabel = \App\Models\LostFoundItem::CATEGORIES[$item->category] ?? $item->category;
                                $statusLabel = \App\Models\LostFoundItem::STATUSES[$item->status] ?? 'Status lain';
                                $statusClass = match ($item->status) {
                                    'submitted' => 'dash-badge-dot--warning',
                                    'published' => 'dash-badge-dot--positive',
                                    'resolved' => 'res-badge--reviewing',
                                    'rejected' => 'res-badge--danger',
                                    default => '',
                                };
                                $needsAttention = $item->status === 'submitted' || ($isFound && $item->status === 'published' && $item->claims_count > 0);
                                $createdWib = $item->created_at->timezone('Asia/Jakarta');
                            @endphp
                            <tr>
                                <th scope="row">
                                    <div class="cm-entity-cell">
                                        <span class="cm-mono {{ $isFound ? 'lf-mono--found' : 'lf-mono--lost' }}" aria-hidden="true">{{ $isFound ? 'BT' : 'BH' }}</span>
                                        <div class="cm-entity-copy">
                                            <div>
                                                <a class="cm-cell-title" href="{{ route('admin.lost-found.show', $item) }}">{{ $item->title }}</a>
                                            </div>
                                            <div class="mt-1 flex flex-wrap items-center gap-2">
                                                <span class="lf-type-pill {{ $isFound ? 'lf-type-pill--found' : 'lf-type-pill--lost' }}">{{ $typeLabel }}</span>
                                                <span class="cm-cell-code">{{ $categoryLabel }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </th>
                                <td>
                                    <div class="res-requester-name">{{ $item->reporter?->name ?? 'Pelapor tidak tersedia' }}</div>
                                    <div class="cm-cell-code">
                                        {{ $item->location_description }} · <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $createdWib->locale('id')->translatedFormat('d M Y, H:i') }} WIB</time>
                                    </div>
                                </td>
                                <td>
                                    @if ($isFound)
                                        <span class="cm-node-pill">{{ number_format($item->claims_count, 0, ',', '.') }} klaim</span>
                                    @else
                                        <span class="cm-status-sub">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="dash-badge-dot {{ $statusClass }}">{{ $statusLabel }}</span>
                                </td>
                                <td>
                                    <div class="cm-cell-actions">
                                        <a class="admin-action {{ $needsAttention ? 'admin-action-primary' : '' }}" href="{{ route('admin.lost-found.show', $item) }}">
                                            {{ $needsAttention ? 'Tinjau laporan' : 'Lihat detail' }}
                                        </a>
                                        @if ($item->status === 'published' && $item->gallery(false))
                                            <a class="admin-action" href="{{ route('admin.lost-found.show', $item) }}#kelola-foto">Kelola Foto</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ev-list-footer">
                <span>Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ number_format($items->total(), 0, ',', '.') }} laporan barang</span>
                <div>{{ $items->links('admin.partials.pagination', ['resourceLabel' => 'laporan barang']) }}</div>
            </div>
        @elseif ($items->total())
            <div class="admin-empty events-empty">
                <strong>Tidak ada laporan pada halaman ini.</strong>
                <p class="mt-1">Gunakan navigasi halaman untuk melihat laporan barang lainnya.</p>
            </div>
            {{ $items->links('admin.partials.pagination', ['resourceLabel' => 'laporan barang']) }}
        @elseif ($hasFilters)
            <div class="admin-empty events-empty">
                <strong>Tidak ada laporan yang cocok.</strong>
                <p class="mt-1">Ubah pencarian atau filter untuk melihat hasil lain.</p>
                <a class="admin-action mt-3" href="{{ route('admin.lost-found.index') }}">Hapus filter</a>
            </div>
        @else
            <div class="admin-empty events-empty">
                <strong>Belum ada laporan barang.</strong>
                <p class="mt-1">Laporan barang yang masuk akan tampil di sini setelah diajukan.</p>
            </div>
        @endif
    </section>
</div>

@include('admin.partials.shell-end')
@endsection
