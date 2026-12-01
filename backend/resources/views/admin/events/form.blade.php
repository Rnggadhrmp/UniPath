@extends('layouts.admin-auth')

@php
    $title = $event->exists ? 'Edit kegiatan' : 'Tambah kegiatan';
    $value = function (string $key, mixed $default = '') {
        $input = old($key, $default);

        return is_scalar($input) ? (string) $input : '';
    };
@endphp

@section('title', $title)

@section('content')
@include('admin.partials.shell-start')
@include('admin.partials.breadcrumb', ['crumbs' => [['Kegiatan Kampus', route('admin.events.index')]], 'current' => $title])
<x-admin.page-heading :title="$title" description="Lengkapi informasi kegiatan. Masukkan tanggal dan waktu dalam WIB." />

<form action="{{ $event->exists ? route('admin.events.update', $event) : route('admin.events.store') }}" method="POST" enctype="multipart/form-data" class="admin-panel admin-content-panel events-form">
    @csrf
    @if ($event->exists)
        @method('PUT')
    @endif

    <fieldset class="events-form-section" aria-labelledby="event-details-title">
        <legend id="event-details-title">Informasi kegiatan</legend>
        <div class="events-form-grid">
            <div>
                <label for="title">Nama kegiatan</label>
                <input class="admin-field" type="text" id="title" name="title" maxlength="180" value="{{ $value('title', $event->title) }}" required @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                @include('admin.events.field-error', ['name' => 'title'])
            </div>
            <div>
                <label for="category">Kategori</label>
                <input class="admin-field" type="text" id="category" name="category" maxlength="80" value="{{ $value('category', $event->category) }}" required @error('category') aria-invalid="true" aria-describedby="category-error" @enderror>
                @include('admin.events.field-error', ['name' => 'category'])
            </div>
            <div>
                <label for="organizer">Penyelenggara</label>
                <input class="admin-field" type="text" id="organizer" name="organizer" maxlength="150" value="{{ $value('organizer', $event->organizer) }}" required @error('organizer') aria-invalid="true" aria-describedby="organizer-error" @enderror>
                @include('admin.events.field-error', ['name' => 'organizer'])
            </div>
            <div class="events-form-wide">
                <label for="description">Deskripsi</label>
                <textarea class="admin-field" id="description" name="description" rows="5" maxlength="10000" required @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ $value('description', $event->description) }}</textarea>
                @include('admin.events.field-error', ['name' => 'description'])
            </div>
        </div>
    </fieldset>

    <fieldset class="events-form-section" aria-labelledby="event-schedule-title">
        <legend id="event-schedule-title">Jadwal dan lokasi</legend>
        <p class="admin-filter-help events-form-help" id="event-time-help">Masukkan tanggal dan waktu dalam WIB. Format yang terlihat mengikuti pengaturan bahasa browser. Waktu dikonversi ke UTC saat disimpan.</p>
        <div class="events-form-grid">
            @foreach ([
                ['starts_at', 'Waktu mulai', $event->starts_at?->timezone(\App\Models\Event::TIMEZONE)->format('Y-m-d\\TH:i')],
                ['ends_at', 'Waktu selesai', $event->ends_at?->timezone(\App\Models\Event::TIMEZONE)->format('Y-m-d\\TH:i')],
            ] as [$name, $label, $default])
                <div>
                    <label for="{{ $name }}">{{ $label }} (WIB)</label>
                    <input class="admin-field" type="datetime-local" id="{{ $name }}" name="{{ $name }}" value="{{ $value($name, $default) }}" required aria-describedby="event-time-help @error($name) {{ $name }}-error @enderror" @error($name) aria-invalid="true" @enderror>
                    @include('admin.events.field-error', ['name' => $name])
                </div>
            @endforeach
            <div>
                <label for="location">Lokasi</label>
                <input class="admin-field" type="text" id="location" name="location" maxlength="255" value="{{ $value('location', $event->location) }}" required @error('location') aria-invalid="true" aria-describedby="location-error" @enderror>
                @include('admin.events.field-error', ['name' => 'location'])
            </div>
            <div>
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

    <fieldset class="events-form-section" aria-labelledby="event-publication-title">
        <legend id="event-publication-title">Poster dan publikasi</legend>
        <div class="events-form-grid">
            <div class="events-form-wide" data-event-poster>
                <label for="poster">{{ $event->poster_path ? 'Ganti poster (opsional)' : 'Poster kegiatan (opsional)' }}</label>
                @if ($event->poster_path)
                    <div class="events-poster-current">
                        <img src="{{ route('admin.events.poster', $event) }}" alt="Poster saat ini untuk {{ $event->title }}" width="120" height="150">
                        <p class="admin-filter-help">Poster saat ini. Kosongkan pilihan berkas untuk tetap menggunakannya.</p>
                    </div>
                @endif
                <label for="poster" class="events-upload-control">
                    <input class="events-upload-input" id="poster" name="poster" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="poster-help poster-file-name @error('poster') poster-error @enderror" @error('poster') aria-invalid="true" @enderror data-event-poster-input>
                    <span class="events-upload-action" aria-hidden="true">Pilih gambar</span>
                    <span class="min-w-0">
                        <span class="events-upload-title">Pilih poster kegiatan</span>
                        <span class="events-upload-file" id="poster-file-name" aria-live="polite" data-event-poster-name>Belum ada berkas dipilih</span>
                    </span>
                </label>
                <p class="admin-filter-help mt-2" id="poster-help">JPEG, PNG, atau WebP. Maksimal 4 MB, dengan lebar dan tinggi masing-masing hingga 4.096 piksel.</p>
                <div class="events-poster-preview" data-event-poster-preview hidden>
                    <img data-event-poster-image alt="Pratinjau poster yang dipilih">
                    <button class="admin-action" type="button" data-event-poster-clear>Hapus pilihan poster</button>
                </div>
                @include('admin.events.field-error', ['name' => 'poster'])
            </div>
            <div>
                <label for="information_url">Tautan pendaftaran atau informasi (opsional)</label>
                <input class="admin-field" type="url" id="information_url" name="information_url" maxlength="2048" value="{{ $value('information_url', $event->information_url) }}" @error('information_url') aria-invalid="true" aria-describedby="information_url-error" @enderror>
                @include('admin.events.field-error', ['name' => 'information_url'])
            </div>
            <div>
                <label for="status">Status publikasi</label>
                <select class="admin-field" id="status" name="status" required @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                    @foreach (\App\Models\Event::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($value('status', $event->status) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @include('admin.events.field-error', ['name' => 'status'])
            </div>
        </div>
    </fieldset>

    <div class="events-form-actions">
        <button class="admin-action admin-action-primary" type="submit">Simpan kegiatan</button>
        <a class="admin-action" href="{{ $event->exists ? route('admin.events.show', $event) : route('admin.events.index') }}">Batal</a>
    </div>
</form>

@include('admin.partials.shell-end')
@endsection
