@extends('layouts.admin-auth')

@section('title', 'Gedung')

@section('content')
@include('admin.partials.shell-start')

<div class="flex flex-wrap items-start justify-between gap-4">
    <x-admin.page-heading title="Gedung" description="Kelola inventaris, status publikasi, koordinat, dan kesiapan data gedung." />
    <a class="admin-action admin-action-primary shrink-0" href="{{ route('admin.buildings.create') }}">Tambah Gedung</a>
</div>

<form action="{{ route('admin.buildings.index') }}" method="GET" class="admin-panel admin-content-panel admin-filter mt-5">
    <fieldset>
        <legend class="mb-3 font-semibold">Cari dan filter gedung</legend>
        <div class="admin-filter-fields">
            <label for="q">Nama atau kode
                <input class="admin-field" id="q" name="q" type="search" maxlength="160" value="{{ $filters['q'] ?? '' }}" placeholder="Contoh: FTK-ELEKTRONIKA">
            </label>
            <label for="status">Publikasi
                <select class="admin-field" id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Draf</option>
                    <option value="published" @selected(($filters['status'] ?? '') === 'published')>Terbit</option>
                </select>
            </label>
            <label for="coordinates">Koordinat
                <select class="admin-field" id="coordinates" name="coordinates">
                    <option value="">Semua status koordinat</option>
                    <option value="missing" @selected(($filters['coordinates'] ?? '') === 'missing')>Belum diisi</option>
                    <option value="pending" @selected(($filters['coordinates'] ?? '') === 'pending')>Menunggu verifikasi</option>
                    <option value="verified" @selected(($filters['coordinates'] ?? '') === 'verified')>Terverifikasi</option>
                </select>
            </label>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <button class="admin-action admin-action-primary" type="submit">Terapkan filter</button>
            @if (array_filter($filters, fn ($value) => $value !== null && $value !== ''))
                <a class="admin-action" href="{{ route('admin.buildings.index') }}">Hapus filter</a>
            @endif
        </div>
    </fieldset>
</form>

<section class="admin-panel admin-content-panel mt-5" aria-labelledby="building-list-title">
    <header class="admin-panel-header">
        <div>
            <h2 id="building-list-title">Inventaris gedung</h2>
            <p class="admin-panel-meta">{{ $buildings->total() }} gedung ditemukan · arsip SIM dipisahkan di bawah</p>
        </div>
    </header>

    @if ($buildings->isEmpty())
        <div class="admin-empty mt-3">
            <strong>{{ $buildings->total() ? 'Tidak ada gedung pada halaman ini.' : 'Belum ada gedung di inventaris utama.' }}</strong>
            @if ($buildings->total() === 0 && ! array_filter($filters, fn ($value) => $value !== null && $value !== ''))
                <p class="mt-1">Tambahkan gedung sebagai draf. Koordinat, lantai, dan peta dapat dilengkapi setelah diverifikasi.</p>
                <a class="admin-action admin-action-primary mt-3" href="{{ route('admin.buildings.create') }}">Tambah Gedung</a>
            @elseif (array_filter($filters, fn ($value) => $value !== null && $value !== ''))
                <p class="mt-1">Ubah kata pencarian atau filter, atau tampilkan kembali semua gedung.</p>
                <a class="admin-action mt-3" href="{{ route('admin.buildings.index') }}">Hapus filter</a>
            @endif
        </div>
    @else
        <p id="petunjuk-tabel-gedung" class="admin-table-caption mt-4 mb-2 lg:hidden">Geser tabel ke samping untuk melihat semua kolom.</p>
        <div role="region" aria-label="Daftar gedung" aria-describedby="petunjuk-tabel-gedung" tabindex="0" class="admin-table-wrap">
            <table class="admin-table admin-table-wide">
                <caption class="sr-only">Data gedung, publikasi, verifikasi koordinat, dan ringkasan navigasi</caption>
                <thead>
                    <tr>
                        <th scope="col">Gedung</th>
                        <th scope="col">Publikasi</th>
                        <th scope="col">Koordinat</th>
                        <th scope="col" class="admin-number">Versi graf</th>
                        <th scope="col" class="admin-number">Lantai aktif</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($buildings as $building)
                        <tr>
                            <th scope="row">
                                <a class="admin-link" href="{{ route('admin.buildings.show', $building) }}">{{ $building->name }}</a>
                                <div class="mt-1 font-normal text-slate-600">{{ $building->code }}</div>
                            </th>
                            <td>@include('admin.partials.badge', ['label' => $building->status === 'published' ? 'Terbit' : 'Draf', 'tone' => $building->status === 'published' ? 'positive' : null])</td>
                            <td>
                                @if (! $building->hasValidCoordinates())
                                    Belum diisi
                                @elseif (! $building->hasVerifiedCoordinates())
                                    Menunggu verifikasi
                                @else
                                    @include('admin.partials.badge', ['label' => 'Terverifikasi', 'tone' => 'positive'])
                                @endif
                            </td>
                            <td class="admin-number">{{ $building->graph_version }}</td>
                            <td class="admin-number">{{ $building->active_floors_count }}</td>
                            <td>
                                <div class="flex flex-wrap gap-2">
                                    <a class="admin-action" href="{{ route('admin.buildings.show', $building) }}">Detail</a>
                                    <a class="admin-action" href="{{ route('admin.buildings.edit', $building) }}">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    {{ $buildings->onEachSide(1)->links('admin.partials.pagination', ['resourceLabel' => 'gedung']) }}
</section>

@if ($archivedBuildings->isNotEmpty())
    <section class="admin-panel admin-content-panel mt-5" aria-labelledby="archived-building-title">
        <header class="admin-panel-header">
            <div>
                <h2 id="archived-building-title">Arsip navigasi</h2>
                <p class="admin-panel-meta">Kode SIM-* disimpan terpisah dan tidak dapat dikelola sebagai gedung fisik.</p>
            </div>
        </header>
        <ul class="mt-3 divide-y divide-[var(--admin-border)]">
            @foreach ($archivedBuildings as $building)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="min-w-0">
                        <strong>{{ $building->name }}</strong>
                        <p class="admin-table-caption mt-1">{{ $building->code }} · {{ $building->active_floors_count }} lantai aktif · status tersimpan {{ $building->status === 'published' ? 'terbit' : 'draf' }}</p>
                    </div>
                    <a class="admin-action" href="{{ route('admin.buildings.show', $building) }}">Lihat arsip</a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

@include('admin.partials.shell-end')
@endsection
