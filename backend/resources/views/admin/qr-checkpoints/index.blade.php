@extends('layouts.admin-auth')

@section('title', 'Checkpoint QR')

@section('content')
@include('admin.partials.shell-start')

<x-admin.page-heading title="Checkpoint QR" description="Status menggambarkan konfigurasi checkpoint di sistem. Pemindaian QR fisik belum diverifikasi." />
@include('admin.partials.navigation-filters', ['filterRoute' => 'admin.qr-checkpoints.index', 'resourceLabel' => 'checkpoint QR', 'searchLabel' => 'Cari label atau lokasi'])

@if ($checkpoints->isEmpty())
    <div class="admin-panel admin-empty mt-5">
        <strong>{{ $checkpoints->total() ? 'Tidak ada checkpoint QR pada halaman ini.' : 'Tidak ada checkpoint yang cocok dengan filter.' }}</strong>
        @unless ($checkpoints->total())
            <p class="mt-1">Ubah pencarian atau pilihan filter untuk melihat hasil lain.</p>
        @endunless
    </div>
@else
    <p id="petunjuk-tabel-checkpoint" class="admin-table-caption mt-5 mb-2 xl:hidden">Geser tabel ke samping untuk melihat semua kolom.</p>
    <div role="region" aria-label="Daftar checkpoint QR" aria-describedby="petunjuk-tabel-checkpoint" tabindex="0" class="admin-panel admin-table-wrap xl:mt-5">
        <table class="admin-table admin-table-wide">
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
                    @php($buildingCode = $checkpoint->node?->floor?->building?->code)
                    <tr>
                        <th scope="row">{{ $checkpoint->label ?: 'Checkpoint tanpa label' }}</th>
                        <td>
                            {{ $buildingCode ?? '—' }}
                            @if (is_string($buildingCode) && str_starts_with($buildingCode, \App\Models\Building::LEGACY_NAVIGATION_PREFIX))
                                <span class="admin-table-caption block">Arsip · lokasi fisik belum diverifikasi</span>
                            @endif
                        </td>
                        <td>@include('admin.partials.floor-link', ['linkedFloor' => $checkpoint->node?->floor])</td>
                        <td>
                            @if ($checkpoint->node?->room)
                                <p>{{ $checkpoint->node->room->code }} · {{ $checkpoint->node->room->name }}</p>
                            @endif
                            <p class="text-slate-600">{{ $checkpoint->node?->code ?? 'Node tidak tersedia' }}@if ($checkpoint->node?->name) · {{ $checkpoint->node->name }} @endif</p>
                        </td>
                        <td>@include('admin.partials.badge', ['label' => $checkpoint->is_active ? 'Aktif' : 'Nonaktif', 'tone' => $checkpoint->is_active ? 'positive' : null])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="admin-table-caption mt-3">{{ $checkpoints->firstItem() }}–{{ $checkpoints->lastItem() }} dari {{ $checkpoints->total() }} checkpoint QR</p>
@endif
{{ $checkpoints->onEachSide(1)->links('admin.partials.pagination', ['resourceLabel' => 'checkpoint QR']) }}

@include('admin.partials.shell-end')
@endsection
