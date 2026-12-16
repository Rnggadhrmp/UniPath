@extends('layouts.admin-auth')

@php
    $title = $event->exists ? 'Edit kegiatan' : 'Tambah kegiatan';
    $backRoute = $event->exists ? route('admin.events.show', $event) : route('admin.events.index');
    $backLabel = $event->exists ? 'Kembali ke detail kegiatan' : 'Kembali ke daftar kegiatan';
    $value = function (string $key, mixed $default = '') {
        $input = old($key, $default);

        return is_scalar($input) ? (string) $input : '';
    };
@endphp

@section('title', $title)

@section('content')
@include('admin.partials.shell-start')

<div class="ev-root">
    <a href="{{ $backRoute }}" class="ev-back-link">
        <span aria-hidden="true">←</span>
        <span>{{ $backLabel }}</span>
    </a>

    {{-- 1. Editorial Hero Banner --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Layanan · {{ $title }}</p>
            <h1>{{ $title }}</h1>
            <p>Lengkapi informasi kegiatan. Masukkan tanggal dan waktu dalam WIB (dikonversi ke UTC saat disimpan).</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true" focusable="false">
                <path d="M18 16H94M18 16V48H118M18 32H74V48M74 32H138M118 48H164" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" opacity="0.72"/>
                <circle cx="138" cy="32" r="3.5" stroke="currentColor" stroke-width="1.5" fill="none"/>
                <circle cx="164" cy="48" r="4" stroke="currentColor" stroke-width="1.5" fill="none"/>
            </svg>
            @include('admin.events.status')
        </div>
    </header>

    {{-- 2. Two-Column Form + Contextual Guidance --}}
    <div class="ev-split-grid">
        <form
            action="{{ $event->exists ? route('admin.events.update', $event) : route('admin.events.store') }}"
            method="POST"
            enctype="multipart/form-data"
            class="dash-card"
        >
            @csrf
            @if ($event->exists)
                @method('PUT')
            @endif

            <fieldset class="ev-form-section" aria-labelledby="event-details-title">
                <legend class="ev-form-legend" id="event-details-title">01 · Informasi kegiatan</legend>
                <div class="ev-form-grid">
                    <div class="ev-form-field ev-form-wide">
                        <label for="title">Nama kegiatan *</label>
                        <input class="admin-field" type="text" id="title" name="title" maxlength="180" value="{{ $value('title', $event->title) }}" required @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                        <p class="ev-field-help">Maksimal 180 karakter.</p>
                        @include('admin.events.field-error', ['name' => 'title'])
                    </div>
                    <div class="ev-form-field">
                        <label for="category">Kategori *</label>
                        <input class="admin-field" type="text" id="category" name="category" maxlength="80" value="{{ $value('category', $event->category) }}" required @error('category') aria-invalid="true" aria-describedby="category-error" @enderror>
                        @include('admin.events.field-error', ['name' => 'category'])
                    </div>
                    <div class="ev-form-field">
                        <label for="organizer">Penyelenggara *</label>
                        <input class="admin-field" type="text" id="organizer" name="organizer" maxlength="150" value="{{ $value('organizer', $event->organizer) }}" required @error('organizer') aria-invalid="true" aria-describedby="organizer-error" @enderror>
                        @include('admin.events.field-error', ['name' => 'organizer'])
                    </div>
                    <div class="ev-form-field ev-form-wide">
                        <label for="description">Deskripsi *</label>
                        <textarea class="admin-field" id="description" name="description" rows="5" maxlength="10000" required @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ $value('description', $event->description) }}</textarea>
                        @include('admin.events.field-error', ['name' => 'description'])
                    </div>
                </div>
            </fieldset>

            <fieldset class="ev-form-section" aria-labelledby="event-schedule-title">
                <legend class="ev-form-legend" id="event-schedule-title">02 · Jadwal dan lokasi (WIB)</legend>
                <p class="ev-field-help" id="event-time-help">Masukkan tanggal dan waktu dalam WIB. Format tampilan mengikuti bahasa browser dan dikonversi ke UTC saat disimpan.</p>
                <div class="ev-form-grid">
                    @foreach ([
                        ['starts_at', 'Waktu mulai', $event->starts_at?->timezone(\App\Models\Event::TIMEZONE)->format('Y-m-d\\TH:i')],
                        ['ends_at', 'Waktu selesai', $event->ends_at?->timezone(\App\Models\Event::TIMEZONE)->format('Y-m-d\\TH:i')],
                    ] as [$name, $label, $default])
                        <div class="ev-form-field">
                            <label for="{{ $name }}">{{ $label }} (WIB) *</label>
                            <input class="admin-field" type="datetime-local" id="{{ $name }}" name="{{ $name }}" value="{{ $value($name, $default) }}" required aria-describedby="event-time-help @error($name) {{ $name }}-error @enderror" @error($name) aria-invalid="true" @enderror>
                            @include('admin.events.field-error', ['name' => $name])
                        </div>
                    @endforeach
                    <div class="ev-form-field">
                        <label for="location">Lokasi *</label>
                        <input class="admin-field" type="text" id="location" name="location" maxlength="255" value="{{ $value('location', $event->location) }}" required @error('location') aria-invalid="true" aria-describedby="location-error" @enderror>
                        @include('admin.events.field-error', ['name' => 'location'])
                    </div>
                    <div class="ev-form-field">
                        <label for="building_id">Gedung terkait (opsional)</label>
                        <select class="admin-field" id="building_id" name="building_id" @error('building_id') aria-invalid="true" aria-describedby="building_id-error" @enderror>
                            <option value="">Tanpa gedung terkait</option>
                            @foreach ($buildings as $building)
                                <option value="{{ $building->id }}" @selected($value('building_id', $event->building_id) === (string) $building->id)>{{ $building->name }} · {{ $building->code }}</option>
                            @endforeach
                        </select>
                        @include('admin.events.field-error', ['name' => 'building_id'])
                    </div>
                </div>
            </fieldset>

            <fieldset class="ev-form-section" aria-labelledby="event-publication-title">
                <legend class="ev-form-legend" id="event-publication-title">03 · Poster dan publikasi</legend>
                <div class="ev-form-grid">
                    <div class="ev-form-field ev-form-wide" data-event-poster>
                        <label for="poster">{{ $event->poster_path ? 'Ganti poster kegiatan (opsional)' : 'Poster kegiatan (opsional)' }}</label>
                        <label for="poster" class="ev-upload-zone">
                            <input class="events-upload-input" id="poster" name="poster" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="poster-help poster-file-name @error('poster') poster-error @enderror" @error('poster') aria-invalid="true" @enderror data-event-poster-input>
                            <span class="ev-upload-btn" aria-hidden="true">Pilih gambar</span>
                            <span class="min-w-0">
                                <span class="events-upload-title">{{ $event->poster_path ? 'Ganti poster kegiatan (opsional)' : 'Pilih poster kegiatan (opsional)' }}</span>
                                <span class="events-upload-file" id="poster-file-name" aria-live="polite" data-event-poster-name>Belum ada berkas dipilih</span>
                            </span>
                        </label>
                        <p class="ev-field-help" id="poster-help">JPEG, PNG, atau WebP. Maksimal 4 MB, lebar &amp; tinggi masing-masing hingga 4.096 piksel.</p>
                        <div class="events-poster-preview" data-event-poster-preview hidden>
                            <img data-event-poster-image alt="Pratinjau poster yang dipilih">
                            <button class="admin-action" type="button" data-event-poster-clear>Hapus pilihan poster</button>
                        </div>
                        @include('admin.events.field-error', ['name' => 'poster'])
                    </div>
                    <div class="ev-form-field">
                        <label for="information_url">Tautan pendaftaran (opsional)</label>
                        <input class="admin-field" type="url" id="information_url" name="information_url" maxlength="2048" placeholder="https://..." value="{{ $value('information_url', $event->information_url) }}" @error('information_url') aria-invalid="true" aria-describedby="information_url-error" @enderror>
                        @include('admin.events.field-error', ['name' => 'information_url'])
                    </div>
                    <div class="ev-form-field">
                        <label for="status">Status publikasi *</label>
                        <select class="admin-field" id="status" name="status" required @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                            @foreach (\App\Models\Event::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected($value('status', $event->status) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('admin.events.field-error', ['name' => 'status'])
                    </div>
                </div>
            </fieldset>

            <div class="ev-actions-bar">
                <button class="admin-action admin-action-primary" type="submit">Simpan kegiatan</button>
                <a class="admin-action" href="{{ $backRoute }}">Batal</a>
            </div>
        </form>

        <aside class="ev-side-stack" aria-label="Poster saat ini dan ketentuan formulir">
            @if ($event->poster_path)
                <section class="dash-card" aria-labelledby="current-poster-title">
                    <div class="dash-card-head">
                        <h2 id="current-poster-title">Poster saat ini</h2>
                    </div>
                    <div class="ev-poster-showcase">
                        <img src="{{ route('admin.events.poster', $event) }}" alt="Poster saat ini untuk {{ $event->title }}">
                    </div>
                    <p class="dash-card-meta">Kosongkan pilihan berkas untuk tetap menggunakan poster saat ini.</p>
                </section>
            @endif

            <section class="dash-card" aria-labelledby="form-rules-title">
                <div class="dash-card-head">
                    <h2 id="form-rules-title">Ketentuan formulir</h2>
                </div>
                <div class="ev-guide-tiles">
                    <div class="ev-guide-tile">
                        <strong>Zona waktu WIB → UTC</strong>
                        <p>Input memakai waktu lokal WIB; server mengonversi otomatis ke UTC saat disimpan.</p>
                    </div>
                    <div class="ev-guide-tile">
                        <strong>Poster opsional (4 MB)</strong>
                        <p>Format JPEG, PNG, atau WebP hingga 4.096 × 4.096 piksel.</p>
                    </div>
                    <div class="ev-guide-tile">
                        <strong>Tanpa simpan otomatis</strong>
                        <p>Perubahan hanya disimpan setelah menekan tombol Simpan kegiatan.</p>
                    </div>
                </div>
            </section>
        </aside>
    </div>
</div>

@include('admin.partials.shell-end')
@endsection
