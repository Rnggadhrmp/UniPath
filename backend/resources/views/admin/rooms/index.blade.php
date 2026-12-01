@extends('layouts.admin-auth')

@section('title', 'Ruangan')

@section('content')
@include('admin.partials.shell-start')

<x-admin.page-heading title="Ruangan" description="Cari ruangan dan lihat lantai, status operasional, serta jumlah node navigasinya." />
<a class="admin-action admin-action-primary mt-3" href="{{ route('admin.rooms.create', array_intersect_key($filters, array_flip(['building_id', 'floor_id']))) }}">Tambah Ruangan</a>
@include('admin.partials.navigation-filters', ['filterRoute' => 'admin.rooms.index', 'resourceLabel' => 'ruangan', 'searchLabel' => 'Cari kode atau nama'])

@if ($rooms->isEmpty())
    <div class="admin-panel admin-empty mt-5">
        <strong>{{ $rooms->total() ? 'Tidak ada ruangan pada halaman ini.' : 'Tidak ada ruangan yang cocok dengan filter.' }}</strong>
        @unless ($rooms->total())
            <p class="mt-1">Ubah pencarian atau pilihan filter untuk melihat hasil lain.</p>
        @endunless
    </div>
@else
    <p id="petunjuk-tabel-ruangan" class="admin-table-caption mt-5 mb-2 xl:hidden">Geser tabel ke samping untuk melihat semua kolom.</p>
    <div role="region" aria-label="Daftar ruangan" aria-describedby="petunjuk-tabel-ruangan" tabindex="0" class="admin-panel admin-table-wrap xl:mt-5">
        <table class="admin-table admin-table-wide">
            <caption class="sr-only">Lokasi, status, dan node navigasi ruangan</caption>
            <thead>
                <tr>
                    <th scope="col">Ruangan</th>
                    <th scope="col">Gedung</th>
                    <th scope="col">Lantai</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="admin-number">Node navigasi</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rooms as $room)
                    @php($buildingCode = $room->floor?->building?->code)
                    <tr>
                        <th scope="row">{{ $room->name }}<div class="mt-1 font-normal text-slate-600">{{ $room->code }}</div></th>
                        <td>
                            {{ $buildingCode ?? '—' }}
                            @if (is_string($buildingCode) && str_starts_with($buildingCode, \App\Models\Building::LEGACY_NAVIGATION_PREFIX))
                                <span class="admin-table-caption block">Arsip · lokasi fisik belum diverifikasi</span>
                            @endif
                        </td>
                        <td>@include('admin.partials.floor-link', ['linkedFloor' => $room->floor])</td>
                        <td>
                            @include('admin.partials.badge', ['label' => $room->is_active ? 'Aktif' : 'Nonaktif', 'tone' => $room->is_active ? 'positive' : null])
                            <div class="mt-1 text-slate-700">{{ match ($room->operational_status) { 'open' => 'Terbuka', 'restricted' => 'Terbatas', 'closed' => 'Ditutup', default => 'Status operasional tidak diketahui' } }}</div>
                        </td>
                        <td class="admin-number">{{ $room->navigation_nodes_count }}</td>
                        <td>
                            @if ($room->floor?->building && ! $room->floor->building->isLegacyNavigationArchive())
                                <a class="admin-action" href="{{ route('admin.rooms.edit', $room) }}">Edit Ruangan</a>
                            @else
                                <span>Arsip</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="admin-table-caption mt-3">{{ $rooms->firstItem() }}–{{ $rooms->lastItem() }} dari {{ $rooms->total() }} ruangan</p>
@endif
{{ $rooms->onEachSide(1)->links('admin.partials.pagination', ['resourceLabel' => 'ruangan']) }}

@include('admin.partials.shell-end')
@endsection
