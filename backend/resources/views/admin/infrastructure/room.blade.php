@extends('layouts.admin-auth')

@php
    $editing = $room->exists;
    $title = $editing ? 'Edit ruangan' : 'Tambah ruangan';
    $value = static function ($key, $default = '') {
        $input = old($key, $default);
        return is_scalar($input) ? (string) $input : '';
    };
@endphp

@section('title', $title)

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root">
    <a class="ev-back-link" href="{{ route('admin.rooms.index') }}">← Kembali ke daftar ruangan</a>

    {{-- 1. Editorial Hero Banner --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Data Kampus · {{ $editing ? 'Edit Ruangan · '.$room->code : 'Tambah Ruangan' }}</p>
            <h1>{{ $title }}</h1>
            <p>{{ $editing ? 'Perbarui nama, jenis, kapasitas, dan deskripsi ruangan tanpa memindahkan gedung atau lantainya.' : 'Tambahkan inventaris ruangan baru pada gedung dan lantai non-arsip yang tersedia.' }}</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true">
                <path d="M12 52V18H56V10H108V26H168V52H118V34H74V52H12Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                <circle cx="74" cy="36" r="3" fill="currentColor" opacity="0.5" />
                <circle cx="148" cy="40" r="2.2" fill="currentColor" opacity="0.7" />
            </svg>
            <span class="dash-badge-dot {{ $editing && $room->is_active ? 'dash-badge-dot--positive' : '' }}">
                {{ $editing && $room->is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
    </header>

    {{-- 2. Two-Column Room Form + Inventory Rules Sidebar --}}
    <div class="ev-split-grid">
        <form method="POST" action="{{ $editing ? route('admin.rooms.update', $room) : route('admin.rooms.store') }}" class="dash-card">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            @if ($editing)
                <div class="cm-form-context-bar">
                    <span>{{ $room->floor->building->name }} · {{ $room->floor->label ?: 'Lantai '.$room->floor->floor_number }} · Kode {{ $room->code }}</span>
                    <span class="dash-badge-dot {{ $room->is_active ? 'dash-badge-dot--positive' : '' }}">
                        {{ $room->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
            @else
                <div class="cm-info-banner">
                    <strong>Entri baru disimpan sebagai inventaris nonaktif.</strong>
                    <p>Pilih gedung dan lantai yang sesuai. Jika lantai belum tersedia, tambahkan dari <a class="admin-link" href="{{ route('admin.buildings.index') }}">daftar gedung</a>.</p>
                </div>
            @endif

            <fieldset class="ev-form-section">
                <legend class="ev-form-legend">{{ $editing ? '01 · Identitas ruangan' : '01 · Lokasi dan identitas ruangan' }}</legend>
                <div class="ev-form-grid">
                    @unless ($editing)
                        <div class="ev-form-field">
                            <label for="building_id">Gedung *</label>
                            <select class="admin-field" id="building_id" name="building_id" @error('building_id') aria-invalid="true" aria-describedby="building_id-error" @enderror required>
                                <option value="">Pilih gedung</option>
                                @foreach ($buildings as $building)
                                    <option value="{{ $building->id }}" @selected($value('building_id', $selectedBuilding) === (string) $building->id)>{{ $building->name }}</option>
                                @endforeach
                            </select>
                            <p class="ev-field-help">Hanya gedung non-arsip (bukan SIM-*).</p>
                            @include('admin.buildings.field-error', ['name' => 'building_id'])
                        </div>

                        <div class="ev-form-field">
                            <label for="floor_id">Lantai *</label>
                            <select class="admin-field" id="floor_id" name="floor_id" @error('floor_id') aria-invalid="true" aria-describedby="floor_id-error" @enderror required>
                                <option value="">Pilih lantai</option>
                                @foreach ($buildings as $building)
                                    @if ($building->floors->isNotEmpty())
                                        <optgroup label="{{ $building->name }}">
                                            @foreach ($building->floors as $floor)
                                                <option value="{{ $floor->id }}" @selected($value('floor_id', $selectedFloor) === (string) $floor->id)>{{ $floor->floor_number }} · {{ $floor->label }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                @endforeach
                            </select>
                            <p class="ev-field-help">Dikelompokkan per gedung.</p>
                            @include('admin.buildings.field-error', ['name' => 'floor_id'])
                        </div>

                        <div class="ev-form-field ev-form-wide">
                            <label for="code">Kode ruangan *</label>
                            <input class="admin-field" id="code" name="code" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror maxlength="40" required value="{{ $value('code', '') }}" placeholder="Contoh: R-201">
                            <p class="ev-field-help">Maksimal 40 karakter dan harus unik pada lantai yang dipilih.</p>
                            @include('admin.buildings.field-error', ['name' => 'code'])
                        </div>
                    @endunless

                    <div class="ev-form-field ev-form-wide">
                        <label for="name">Nama ruangan *</label>
                        <input class="admin-field" id="name" name="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror maxlength="120" required value="{{ $value('name', $room->name) }}" placeholder="Contoh: Ruang Kuliah 201">
                        <p class="ev-field-help">Wajib diisi, maksimal 120 karakter.</p>
                        @include('admin.buildings.field-error', ['name' => 'name'])
                    </div>
                </div>
            </fieldset>

            <fieldset class="ev-form-section">
                <legend class="ev-form-legend">02 · Klasifikasi dan detail</legend>
                <div class="ev-form-grid">
                    <div class="ev-form-field">
                        <label for="room_type">Jenis ruangan *</label>
                        <select class="admin-field" id="room_type" name="room_type" @error('room_type') aria-invalid="true" aria-describedby="room_type-error" @enderror required>
                            <option value="">Pilih jenis</option>
                            @foreach (\App\Http\Requests\Admin\SaveInfrastructureRequest::ROOM_TYPES as $key => $label)
                                <option value="{{ $key }}" @selected($value('room_type', $room->room_type) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="ev-field-help">Pilih satu dari 5 klasifikasi resmi ruangan.</p>
                        @include('admin.buildings.field-error', ['name' => 'room_type'])
                    </div>

                    <div class="ev-form-field">
                        <label for="capacity">Kapasitas <span class="font-normal text-[var(--admin-muted)]">(opsional)</span></label>
                        <input class="admin-field" id="capacity" name="capacity" @error('capacity') aria-invalid="true" aria-describedby="capacity-error" @enderror type="number" min="0" max="65535" value="{{ $value('capacity', $room->capacity) }}" placeholder="Contoh: 40">
                        <p class="ev-field-help">Bilangan bulat 0 – 65.535 orang.</p>
                        @include('admin.buildings.field-error', ['name' => 'capacity'])
                    </div>

                    <div class="ev-form-field ev-form-wide">
                        <label for="description">Deskripsi <span class="font-normal text-[var(--admin-muted)]">(opsional)</span></label>
                        <textarea class="admin-field" id="description" name="description" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror rows="4" maxlength="10000" placeholder="Keterangan singkat fungsi ruangan atau perlengkapan utama (maksimal 10.000 karakter)...">{{ $value('description', $room->description) }}</textarea>
                        @include('admin.buildings.field-error', ['name' => 'description'])
                    </div>
                </div>
            </fieldset>

            <div class="ev-actions-bar">
                <button class="admin-action admin-action-primary" type="submit">Simpan</button>
                <a class="admin-action" href="{{ route('admin.rooms.index') }}">Batal</a>
            </div>
        </form>

        <aside class="dash-card" aria-label="Aturan inventaris ruangan">
            <div class="dash-card-header">
                <div>
                    <h2>Aturan inventaris ruangan</h2>
                    <p class="dash-card-sub">Ketentuan data ruangan di Laravel</p>
                </div>
            </div>

            <div class="ev-guide-tiles">
                <div class="ev-guide-tile">
                    <strong>Status awal nonaktif</strong>
                    <p>Setiap ruangan baru otomatis tersimpan sebagai inventaris nonaktif sebelum ditautkan dan diaktifkan pada lantai terkait.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>Kode unik per lantai</strong>
                    <p>Kode ruangan maksimal 40 karakter, tidak boleh duplikat pada lantai yang sama, dan bersifat tetap saat diedit.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>5 jenis ruangan resmi</strong>
                    <p>Ruang kelas, Laboratorium, Ruang dosen, Administrasi, atau Lainnya sesuai daftar jenis ruangan sistem.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>Gedung arsip ditolak</strong>
                    <p>Gedung berawalan SIM-* tidak muncul sebagai pilihan target dan tidak dapat menerima ruangan baru.</p>
                </div>
            </div>
        </aside>
    </div>
</div>

@include('admin.partials.shell-end')
@endsection
