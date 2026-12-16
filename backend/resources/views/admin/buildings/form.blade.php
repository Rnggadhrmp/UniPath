@extends('layouts.admin-auth')

@php
    $editing = $building->exists;
    $pageTitle = $editing ? 'Edit gedung' : 'Tambah gedung';
    $backHref = $editing ? route('admin.buildings.show', $building) : route('admin.buildings.index');
    $backLabel = $editing ? 'Kembali ke detail gedung '.$building->code : 'Kembali ke daftar gedung';
@endphp

@section('title', $pageTitle)

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root">
    <a class="ev-back-link" href="{{ $backHref }}">← {{ $backLabel }}</a>

    {{-- 1. Editorial Hero Banner --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Data Kampus · {{ $editing ? 'Edit Gedung · '.$building->code : 'Tambah Gedung' }}</p>
            <h1>{{ $pageTitle }}</h1>
            <p>{{ $editing ? 'Perbarui metadata tanpa mengubah kode atau relasi lantai dan navigasi.' : 'Daftarkan gedung sebagai draf. Koordinat dan data navigasi dapat dilengkapi setelah diverifikasi.' }}</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true">
                <path d="M12 52V18H56V10H108V26H168V52H118V34H74V52H12Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                <circle cx="56" cy="36" r="3" fill="currentColor" opacity="0.5" />
                <circle cx="108" cy="26" r="2.2" fill="currentColor" opacity="0.7" />
            </svg>
            <span class="dash-badge-dot {{ $editing && $building->status === 'published' ? 'dash-badge-dot--positive' : '' }}">
                {{ $editing && $building->status === 'published' ? 'Terbit' : 'Draf' }}
            </span>
        </div>
    </header>

    {{-- 2. Two-Column Form + Laravel Validation Rules Sidebar --}}
    <div class="ev-split-grid">
        <form action="{{ $editing ? route('admin.buildings.update', $building) : route('admin.buildings.store') }}" method="POST" class="dash-card">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <fieldset class="ev-form-section">
                <legend class="ev-form-legend">01 · Informasi gedung</legend>
                <div class="ev-form-grid">
                    @if ($editing)
                        <div class="ev-form-field">
                            <span class="text-[13.5px] font-bold text-[var(--admin-ink)]" id="code-label">Kode gedung (tetap)</span>
                            <p class="cm-readonly-field" aria-labelledby="code-label">{{ $building->code }}</p>
                            <p class="ev-field-help">Kode bersifat tetap agar identitas dan relasi tersimpan tidak berubah.</p>
                        </div>
                    @else
                        <div class="ev-form-field">
                            <label for="code">Kode gedung *</label>
                            <input class="admin-field" id="code" name="code" type="text" maxlength="30" value="{{ old('code') }}" autocomplete="off" required placeholder="Contoh: FTK-ELEKTRONIKA" @error('code') aria-invalid="true" aria-describedby="code-help code-error" @enderror>
                            <p class="ev-field-help" id="code-help">Huruf kapital, angka, dan tanda hubung; kode harus unik.</p>
                            @include('admin.buildings.field-error', ['name' => 'code'])
                        </div>
                    @endif

                    <div class="ev-form-field">
                        <label for="name">Nama gedung *</label>
                        <input class="admin-field" id="name" name="name" type="text" maxlength="160" value="{{ old('name', $building->name) }}" required placeholder="Masukkan nama resmi gedung" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                        <p class="ev-field-help">Wajib diisi, maksimal 160 karakter.</p>
                        @include('admin.buildings.field-error', ['name' => 'name'])
                    </div>

                    <div class="ev-form-field ev-form-wide">
                        <label for="description">Deskripsi <span class="font-normal text-[var(--admin-muted)]">(opsional)</span></label>
                        <textarea class="admin-field" id="description" name="description" rows="4" maxlength="65535" placeholder="Catatan singkat fungsi atau keterangan gedung (maksimal 65.535 karakter)..." @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $building->description) }}</textarea>
                        @include('admin.buildings.field-error', ['name' => 'description'])
                    </div>
                </div>
            </fieldset>

            <fieldset class="ev-form-section">
                <legend class="ev-form-legend">02 · Koordinat lokasi (opsional untuk draf)</legend>
                <p class="ev-field-help">Koordinat bersifat opsional untuk draf. Jika tersedia, catat pasangan latitude dan longitude pada titik referensi gedung yang disepakati, berdasarkan survei atau sumber lokasi kampus yang dapat dipercaya. Jangan mengisi perkiraan sebagai koordinat terverifikasi. Nilai yang dimasukkan belum diverifikasi dan tidak otomatis menerbitkan gedung.</p>
                <div class="ev-form-grid">
                    <div class="ev-form-field">
                        <label for="latitude">Latitude</label>
                        <input class="admin-field" id="latitude" name="latitude" type="number" inputmode="decimal" step="0.0000001" min="-90" max="90" value="{{ old('latitude', $building->latitude) }}" placeholder="-0.8972500" aria-describedby="coordinate-help @error('latitude') latitude-error @enderror @error('longitude') longitude-error @enderror" @error('latitude') aria-invalid="true" @enderror @error('longitude') aria-invalid="true" @enderror>
                        <p class="ev-field-help">Rentang -90 hingga 90 (maks. 7 desimal).</p>
                        @include('admin.buildings.field-error', ['name' => 'latitude'])
                    </div>
                    <div class="ev-form-field">
                        <label for="longitude">Longitude</label>
                        <input class="admin-field" id="longitude" name="longitude" type="number" inputmode="decimal" step="0.0000001" min="-180" max="180" value="{{ old('longitude', $building->longitude) }}" placeholder="100.3501200" aria-describedby="coordinate-help @error('latitude') latitude-error @enderror @error('longitude') longitude-error @enderror" @error('latitude') aria-invalid="true" @enderror @error('longitude') aria-invalid="true" @enderror>
                        <p class="ev-field-help">Rentang -180 hingga 180 (maks. 7 desimal).</p>
                        @include('admin.buildings.field-error', ['name' => 'longitude'])
                    </div>
                    <p class="ev-field-help ev-form-wide" id="coordinate-help">Latitude dan longitude harus diisi bersama-sama. Perubahan koordinat otomatis membatalkan verifikasi sebelumnya.</p>
                </div>
            </fieldset>

            @if (! $editing)
                <div class="cm-info-banner">
                    <strong>Gedung baru selalu disimpan sebagai draf.</strong>
                    <p>Penerbitan dan verifikasi koordinat dilakukan melalui langkah terpisah pada halaman detail gedung.</p>
                </div>
            @endif

            <div class="ev-actions-bar">
                <button class="admin-action admin-action-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan sebagai draf' }}</button>
                <a class="admin-action" href="{{ $backHref }}">Batal</a>
            </div>
        </form>

        <aside class="dash-card" aria-label="Aturan validasi Laravel">
            <div class="dash-card-header">
                <div>
                    <h2>Aturan validasi Laravel</h2>
                    <p class="dash-card-sub">Ketentuan penyimpanan profil gedung</p>
                </div>
            </div>

            <div class="ev-guide-tiles">
                <div class="ev-guide-tile">
                    <strong>Kode tetap pada Edit</strong>
                    <p>Saat Tambah: huruf kapital, angka, tanda hubung (maks. 30 karakter, menolak awalan SIM-*). Saat Edit: kode dikunci agar relasi tetap konsisten.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>Reset verifikasi koordinat</strong>
                    <p>Mengubah nilai latitude atau longitude otomatis membatalkan catatan verifikasi koordinat sebelumnya hingga diperiksa ulang.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>Penerbitan terpisah</strong>
                    <p>Gedung baru selalu berstatus draf; verifikasi koordinat dan publikasi navigasi dilakukan melalui halaman Detail Gedung.</p>
                </div>
            </div>
        </aside>
    </div>
</div>

@include('admin.partials.shell-end')
@endsection
