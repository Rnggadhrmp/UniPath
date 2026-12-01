@extends('layouts.admin-auth')

@php($editing = $building->exists)
@section('title', $editing ? 'Edit gedung' : 'Tambah gedung')

@section('content')
@include('admin.partials.shell-start')
@include('admin.partials.breadcrumb', [
    'crumbs' => [['Ringkasan', route('admin.dashboard')], ['Gedung', route('admin.buildings.index')]],
    'current' => $editing ? $building->code : 'Tambah gedung',
])

<x-admin.page-heading :title="$editing ? 'Edit gedung' : 'Tambah gedung'" :description="$editing ? 'Perbarui metadata tanpa mengubah kode atau relasi lantai dan navigasi.' : 'Daftarkan gedung sebagai draf. Koordinat dan data navigasi dapat dilengkapi setelah diverifikasi.'" />

<form action="{{ $editing ? route('admin.buildings.update', $building) : route('admin.buildings.store') }}" method="POST" class="admin-panel admin-content-panel mt-5 grid gap-6">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <fieldset class="min-w-0 border-0 p-0">
        <legend class="w-full border-b border-[var(--admin-border)] pb-2 text-lg font-bold">Informasi gedung</legend>
        <div class="mt-4 grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2">
            @if ($editing)
                <div>
                    <span class="block text-sm font-semibold" id="code-label">Kode gedung</span>
                    <p class="admin-field mt-1 flex items-center bg-slate-50" aria-labelledby="code-label">{{ $building->code }}</p>
                    <p class="admin-filter-help mt-1">Kode bersifat tetap agar identitas dan relasi tersimpan tidak berubah.</p>
                </div>
            @else
                <div>
                    <label for="code" class="block text-sm font-semibold">Kode gedung</label>
                    <input class="admin-field" id="code" name="code" type="text" maxlength="30" value="{{ old('code') }}" autocomplete="off" required @error('code') aria-invalid="true" aria-describedby="code-help code-error" @enderror>
                    <p class="admin-filter-help mt-1" id="code-help">Huruf kapital, angka, dan tanda hubung; kode harus unik.</p>
                    @include('admin.buildings.field-error', ['name' => 'code'])
                </div>
            @endif
            <div>
                <label for="name" class="block text-sm font-semibold">Nama gedung</label>
                <input class="admin-field" id="name" name="name" type="text" maxlength="160" value="{{ old('name', $building->name) }}" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @include('admin.buildings.field-error', ['name' => 'name'])
            </div>
            <div class="md:col-span-2">
                <label for="description" class="block text-sm font-semibold">Deskripsi <span class="font-normal text-slate-600">(opsional)</span></label>
                <textarea class="admin-field min-h-32 resize-y" id="description" name="description" rows="4" maxlength="65535" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $building->description) }}</textarea>
                @include('admin.buildings.field-error', ['name' => 'description'])
            </div>
        </div>
    </fieldset>

    <fieldset class="min-w-0 border-0 p-0">
        <legend class="w-full border-b border-[var(--admin-border)] pb-2 text-lg font-bold">Koordinat lokasi</legend>
        <p class="admin-filter-help mt-2">Koordinat bersifat opsional untuk draf. Jika tersedia, catat pasangan latitude dan longitude pada titik referensi gedung yang disepakati, berdasarkan survei atau sumber lokasi kampus yang dapat dipercaya. Jangan mengisi perkiraan sebagai koordinat terverifikasi. Nilai yang dimasukkan belum diverifikasi dan tidak otomatis menerbitkan gedung.</p>
        <div class="mt-4 grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label for="latitude" class="block text-sm font-semibold">Latitude</label>
                <input class="admin-field" id="latitude" name="latitude" type="number" inputmode="decimal" step="0.0000001" min="-90" max="90" value="{{ old('latitude', $building->latitude) }}" aria-describedby="coordinate-help @error('latitude') latitude-error @enderror @error('longitude') longitude-error @enderror" @error('latitude') aria-invalid="true" @enderror @error('longitude') aria-invalid="true" @enderror>
                @include('admin.buildings.field-error', ['name' => 'latitude'])
            </div>
            <div>
                <label for="longitude" class="block text-sm font-semibold">Longitude</label>
                <input class="admin-field" id="longitude" name="longitude" type="number" inputmode="decimal" step="0.0000001" min="-180" max="180" value="{{ old('longitude', $building->longitude) }}" aria-describedby="coordinate-help @error('latitude') latitude-error @enderror @error('longitude') longitude-error @enderror" @error('latitude') aria-invalid="true" @enderror @error('longitude') aria-invalid="true" @enderror>
                @include('admin.buildings.field-error', ['name' => 'longitude'])
            </div>
            <p class="admin-filter-help md:col-span-2" id="coordinate-help">Latitude: -90 hingga 90. Longitude: -180 hingga 180. Maksimal 7 angka desimal. Perubahan koordinat membatalkan verifikasi sebelumnya.</p>
        </div>
    </fieldset>

    @if (! $editing)
        <p class="admin-notice">Gedung baru selalu disimpan sebagai draf. Penerbitan dan verifikasi koordinat dilakukan melalui langkah terpisah pada halaman detail.</p>
    @endif

    <div class="flex flex-wrap gap-2 border-t border-[var(--admin-border)] pt-4">
        <button class="admin-action admin-action-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan sebagai draf' }}</button>
        <a class="admin-action" href="{{ $editing ? route('admin.buildings.show', $building) : route('admin.buildings.index') }}">Batal</a>
    </div>
</form>

@include('admin.partials.shell-end')
@endsection
