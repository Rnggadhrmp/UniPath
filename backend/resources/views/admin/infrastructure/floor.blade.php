@extends('layouts.admin-auth')
@php
    $editing = $floor->exists;
    $title = $editing ? 'Edit lantai' : 'Tambah lantai';
    $value = static function ($key, $default = '') {
        $input = old($key, $default);
        return is_scalar($input) ? (string) $input : '';
    };
@endphp
@section('title', $title)
@section('content')
@include('admin.partials.shell-start')
@include('admin.partials.breadcrumb', ['crumbs' => [['Gedung', route('admin.buildings.index')], [$building->name, route('admin.buildings.show', $building)]], 'current' => $title])
<x-admin.page-heading :title="$title" />
<form method="POST" action="{{ $editing ? route('admin.buildings.floors.update', [$building, $floor]) : route('admin.buildings.floors.store', $building) }}" class="admin-panel admin-content-panel mt-5 grid gap-4">
    @csrf
    @if ($editing)
        @method('PUT')
    @else
        <p class="admin-notice">Entri baru disimpan sebagai inventaris nonaktif.</p>
    @endif
    @if ($editing)
        <p>Nomor lantai tetap: {{ $floor->floor_number }}</p>
    @else
        <div class="min-w-0">
    <label class="text-sm font-semibold" for="floor_number">Nomor lantai</label>
    <input class="admin-field" id="floor_number" name="floor_number" @error('floor_number') aria-invalid="true" aria-describedby="floor_number-error" @enderror type="number" min="1" max="32767" required value="{{ $value('floor_number', '') }}">
    @include('admin.buildings.field-error', ['name' => 'floor_number'])
</div>
    @endif
    <div class="min-w-0">
    <label class="text-sm font-semibold" for="label">Nama lantai</label>
    <input class="admin-field" id="label" name="label" @error('label') aria-invalid="true" aria-describedby="label-error" @enderror maxlength="60" required value="{{ $value('label', $floor->label) }}">
    @include('admin.buildings.field-error', ['name' => 'label'])
</div>
    <fieldset class="grid gap-3 rounded-xl border border-[var(--admin-border)] p-4 sm:grid-cols-2">
        <legend class="px-1 text-sm font-semibold">Dimensi denah fisik</legend>
        <p class="admin-filter-help sm:col-span-2">Isi hanya setelah ukuran denah/lantai diukur atau dikonfirmasi dari dokumen yang dapat dipercaya. Gunakan meter; kosongkan keduanya bila belum diketahui. Dimensi ini tidak mengaktifkan lantai atau memublikasikan navigasi.</p>
        <div class="min-w-0">
            <label class="text-sm font-semibold" for="width_m">Lebar denah (meter)</label>
            <input class="admin-field" id="width_m" name="width_m" type="number" inputmode="decimal" min="0.001" max="999999.999" step="0.001" value="{{ $value('width_m', $floor->width_m) }}" @error('width_m') aria-invalid="true" aria-describedby="width_m-error" @enderror>
            @include('admin.buildings.field-error', ['name' => 'width_m'])
        </div>
        <div class="min-w-0">
            <label class="text-sm font-semibold" for="height_m">Panjang denah (meter)</label>
            <input class="admin-field" id="height_m" name="height_m" type="number" inputmode="decimal" min="0.001" max="999999.999" step="0.001" value="{{ $value('height_m', $floor->height_m) }}" @error('height_m') aria-invalid="true" aria-describedby="height_m-error" @enderror>
            @include('admin.buildings.field-error', ['name' => 'height_m'])
        </div>
    </fieldset>
    <div class="flex flex-wrap gap-2">
        <button class="admin-action admin-action-primary" type="submit">Simpan</button>
        <a class="admin-action" href="{{ $editing ? route('admin.buildings.floors.show', [$building, $floor]) : route('admin.buildings.show', $building) }}">Batal</a>
    </div>
</form>
@include('admin.partials.shell-end')
@endsection
