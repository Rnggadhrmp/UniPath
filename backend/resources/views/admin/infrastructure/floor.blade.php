@extends('layouts.admin-auth')

@php
    $editing = $floor->exists;
    $title = $editing ? 'Edit lantai' : 'Tambah lantai';
    $backHref = $editing
        ? route('admin.buildings.floors.show', [$building, $floor])
        : route('admin.buildings.show', $building);
    $backLabel = $editing
        ? 'Kembali ke detail lantai '.$floor->floor_number
        : 'Kembali ke detail gedung '.$building->code;
    $dimensionsLocked = $editing && ($floor->is_active || $building->status !== 'draft' || $building->published_at !== null);
    $value = static function ($key, $default = '') {
        $input = old($key, $default);
        return is_scalar($input) ? (string) $input : '';
    };
@endphp

@section('title', $title)

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root">
    <a class="ev-back-link" href="{{ $backHref }}">← {{ $backLabel }}</a>

    {{-- 1. Editorial Hero Banner --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Data Kampus · {{ $editing ? 'Edit Lantai · '.$building->code : 'Tambah Lantai · '.$building->code }}</p>
            <h1>{{ $title }}</h1>
            <p>{{ $building->name }} · {{ $editing ? 'Perbarui nama lantai atau dimensi fisik pada lantai nonaktif.' : 'Tambahkan entri lantai baru sebagai inventaris nonaktif.' }}</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true">
                <rect x="12" y="10" width="160" height="44" rx="4" stroke="currentColor" stroke-width="1.5" />
                <path d="M62 10V54M122 10V54M62 32H122" stroke="currentColor" stroke-width="1.2" opacity="0.6" />
                <circle cx="92" cy="32" r="3" fill="currentColor" opacity="0.7" />
            </svg>
            <span class="dash-badge-dot {{ $editing && $floor->is_active ? 'dash-badge-dot--positive' : '' }}">
                {{ $editing && $floor->is_active ? 'Lantai aktif' : 'Lantai nonaktif' }}
            </span>
        </div>
    </header>

    {{-- 2. Two-Column Floor Form + Laravel Inventory Rules Sidebar --}}
    <div class="ev-split-grid">
        <form method="POST" action="{{ $editing ? route('admin.buildings.floors.update', [$building, $floor]) : route('admin.buildings.floors.store', $building) }}" class="dash-card">
            @csrf
            @if ($editing)
                @method('PUT')
            @else
                <div class="cm-info-banner">
                    <strong>Entri baru disimpan sebagai inventaris nonaktif.</strong>
                    <p>Aktivasi lantai dilakukan secara terpisah melalui halaman Detail Lantai setelah denah dan graf lokal siap.</p>
                </div>
            @endif

            <fieldset class="ev-form-section">
                <legend class="ev-form-legend">01 · Identitas lantai</legend>
                <div class="ev-form-grid">
                    @if ($editing)
                        <div class="ev-form-field">
                            <span class="text-[13.5px] font-bold text-[var(--admin-ink)]" id="floor-number-label">Nomor lantai (tetap)</span>
                            <p class="cm-readonly-field" aria-labelledby="floor-number-label">Nomor lantai tetap: {{ $floor->floor_number }}</p>
                            <p class="ev-field-help">Nomor lantai bersifat tetap setelah dibuat agar relasi ruangan &amp; graf terjaga.</p>
                        </div>
                    @else
                        <div class="ev-form-field">
                            <label for="floor_number">Nomor lantai *</label>
                            <input class="admin-field" id="floor_number" name="floor_number" @error('floor_number') aria-invalid="true" aria-describedby="floor_number-error" @enderror type="number" min="1" max="32767" required placeholder="Contoh: 1" value="{{ $value('floor_number', '') }}">
                            <p class="ev-field-help">Bilangan bulat 1–32.767; unik dalam satu gedung.</p>
                            @include('admin.buildings.field-error', ['name' => 'floor_number'])
                        </div>
                    @endif

                    <div class="ev-form-field">
                        <label for="label">Nama lantai *</label>
                        <input class="admin-field" id="label" name="label" @error('label') aria-invalid="true" aria-describedby="label-error" @enderror maxlength="60" required placeholder="Contoh: Lantai 1" value="{{ $value('label', $floor->label) }}">
                        <p class="ev-field-help">Wajib diisi · Maksimal 60 karakter.</p>
                        @include('admin.buildings.field-error', ['name' => 'label'])
                    </div>
                </div>
            </fieldset>

            <fieldset class="ev-form-section">
                <legend class="ev-form-legend">02 · Dimensi denah fisik (opsional)</legend>
                <p class="ev-field-help">Isi hanya setelah ukuran denah/lantai diukur atau dikonfirmasi dari dokumen yang dapat dipercaya. Gunakan meter; kosongkan keduanya bila belum diketahui. Dimensi ini tidak mengaktifkan lantai atau memublikasikan navigasi.</p>

                @if ($dimensionsLocked)
                    <div class="cm-quiet-warn">
                        <strong>Dimensi terkunci pada status saat ini.</strong> Dimensi hanya dapat diubah pada lantai nonaktif di gedung draf. Anda tetap dapat memperbarui nama lantai.
                    </div>
                @endif

                <div class="ev-form-grid">
                    <div class="ev-form-field">
                        <label for="width_m">Lebar denah (meter)</label>
                        <input class="admin-field" id="width_m" name="width_m" type="number" inputmode="decimal" min="0.001" max="999999.999" step="0.001" placeholder="Contoh: 36.000" value="{{ $value('width_m', $floor->width_m) }}" @error('width_m') aria-invalid="true" aria-describedby="width_m-error" @enderror>
                        <p class="ev-field-help">Lebih dari 0 hingga 999.999,999 m · maks. 3 desimal.</p>
                        @include('admin.buildings.field-error', ['name' => 'width_m'])
                    </div>
                    <div class="ev-form-field">
                        <label for="height_m">Panjang denah (meter)</label>
                        <input class="admin-field" id="height_m" name="height_m" type="number" inputmode="decimal" min="0.001" max="999999.999" step="0.001" placeholder="Contoh: 20.000" value="{{ $value('height_m', $floor->height_m) }}" @error('height_m') aria-invalid="true" aria-describedby="height_m-error" @enderror>
                        <p class="ev-field-help">Isi berpasangan dengan lebar atau kosongkan keduanya.</p>
                        @include('admin.buildings.field-error', ['name' => 'height_m'])
                    </div>
                </div>
            </fieldset>

            <div class="ev-actions-bar">
                <button class="admin-action admin-action-primary" type="submit">Simpan</button>
                <a class="admin-action" href="{{ $backHref }}">Batal</a>
            </div>
        </form>

        <aside class="dash-card" aria-label="Aturan inventaris lantai">
            <div class="dash-card-header">
                <div>
                    <h2>Aturan inventaris lantai</h2>
                    <p class="dash-card-sub">Ketentuan validasi Laravel</p>
                </div>
            </div>

            <div class="ev-guide-tiles">
                <div class="ev-guide-tile">
                    <strong>Status awal nonaktif</strong>
                    <p>Setiap lantai baru tersimpan nonaktif. Aktivasi dilakukan pada Detail Lantai setelah denah dan graf lokal memenuhi syarat.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>Nomor lantai unik &amp; tetap</strong>
                    <p>Nomor lantai harus unik dalam gedung yang sama dan terkunci saat Edit agar relasi ruangan dan node tidak berubah.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>Pasangan dimensi fisik</strong>
                    <p>Lebar dan panjang denah (meter, maks. 3 desimal) wajib diisi bersama-sama atau dikosongkan keduanya.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>Penguncian dimensi</strong>
                    <p>Dimensi fisik hanya dapat diubah ketika lantai berstatus nonaktif dan gedung masih berstatus draf.</p>
                </div>
            </div>
        </aside>
    </div>
</div>

@include('admin.partials.shell-end')
@endsection
