@extends('layouts.admin-auth')

@section('title', 'Barang Hilang & Temuan')

@section('content')
@include('admin.partials.shell-start')

<x-admin.page-heading title="Barang Hilang dan Temuan" description="Moderasi laporan barang dan tinjau klaim kepemilikan yang diajukan mahasiswa atau dosen." />

<form action="{{ route('admin.lost-found.index') }}" method="GET" class="admin-panel admin-content-panel mt-4">
    <fieldset>
        <legend class="events-filter-title">Cari dan filter laporan</legend>
        <div class="admin-filter-fields">
            <label for="lost-found-q">Pencarian
                <input class="admin-field" id="lost-found-q" name="q" type="search" maxlength="120" value="{{ $filters['q'] ?? '' }}" placeholder="Nama barang, lokasi, atau pelapor">
            </label>
            <label for="lost-found-type">Jenis laporan
                <select class="admin-field" id="lost-found-type" name="type">
                    <option value="">Semua jenis</option>
                    @foreach (\App\Models\LostFoundItem::TYPES as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['type'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label for="lost-found-category">Kategori
                <select class="admin-field" id="lost-found-category" name="category">
                    <option value="">Semua kategori</option>
                    @foreach (\App\Models\LostFoundItem::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['category'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label for="lost-found-status">Status
                <select class="admin-field" id="lost-found-status" name="status">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\LostFoundItem::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <button class="admin-action admin-action-primary" type="submit">Terapkan filter</button>
            @if (array_filter($filters, fn ($value) => $value !== null && $value !== ''))
                <a class="admin-action" href="{{ route('admin.lost-found.index') }}">Hapus filter</a>
            @endif
        </div>
    </fieldset>
</form>

<section class="admin-panel admin-content-panel mt-4" aria-labelledby="lost-found-list-title">
    <header class="admin-panel-header">
        <div>
            <h2 id="lost-found-list-title">Daftar laporan</h2>
            <p class="admin-panel-meta">{{ number_format($items->total(), 0, ',', '.') }} laporan ditemukan</p>
        </div>
    </header>

    @if ($items->isNotEmpty())
        <div class="admin-record-list">
            @foreach ($items as $item)
                <article class="admin-record">
                    <div class="admin-record-main">
                        <div class="admin-record-heading">
                            <h3><a class="admin-link" href="{{ route('admin.lost-found.show', $item) }}">{{ $item->title }}</a></h3>
                            @include('admin.partials.badge', [
                                'label' => \App\Models\LostFoundItem::STATUSES[$item->status] ?? 'Status lain',
                                'tone' => $item->status === 'published' ? 'positive' : (in_array($item->status, ['submitted'], true) ? 'warning' : null),
                            ])
                        </div>
                        <p class="admin-record-meta">
                            <span>{{ \App\Models\LostFoundItem::TYPES[$item->item_type] ?? 'Jenis lain' }}</span>
                            <span>{{ \App\Models\LostFoundItem::CATEGORIES[$item->category] ?? $item->category }}</span>
                            <span>{{ $item->reporter?->name ?? 'Pelapor tidak tersedia' }}</span>
                            <span>{{ number_format($item->claims_count, 0, ',', '.') }} klaim</span>
                        </p>
                        <p class="mt-1 text-sm">{{ $item->location_description }} · <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</time></p>
                    </div>
                    <div class="admin-record-actions">
                        <a class="admin-action" href="{{ route('admin.lost-found.show', $item) }}">Tinjau laporan</a>
                    </div>
                </article>
            @endforeach
        </div>
    @elseif ($items->total())
        <p class="admin-empty mt-3">Tidak ada laporan pada halaman ini.</p>
    @elseif (array_filter($filters, fn ($value) => $value !== null && $value !== ''))
        <div class="admin-empty mt-3"><strong>Tidak ada laporan yang cocok.</strong><p class="mt-1">Ubah pencarian atau filter untuk melihat hasil lain.</p></div>
    @else
        <div class="admin-empty mt-3"><strong>Belum ada laporan barang.</strong><p class="mt-1">Laporan barang yang masuk akan tampil di sini setelah diajukan.</p></div>
    @endif

    {{ $items->links('admin.partials.pagination', ['resourceLabel' => 'laporan barang']) }}
</section>

@include('admin.partials.shell-end')
@endsection
