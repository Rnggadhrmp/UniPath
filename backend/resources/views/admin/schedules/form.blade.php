@extends('layouts.admin-auth')

@php
    $editing = $schedule->exists;
    $pageTitle = $editing ? 'Edit jadwal' : 'Tambah jadwal';
@endphp

@section('title', $pageTitle)

@section('content')
@include('admin.partials.shell-start')

<div class="cm-root sch-root">
    <a class="ev-back-link" href="{{ route('admin.schedules.index') }}">← Kembali ke daftar jadwal ruangan</a>

    {{-- 1. Editorial Hero Banner --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Layanan · {{ $editing ? 'Edit Jadwal Ruangan' : 'Tambah Jadwal Ruangan' }}</p>
            <h1>{{ $pageTitle }}</h1>
            <p>Jadwal berulang setiap minggu dalam periode akademik yang dipilih. Semua waktu menggunakan WIB.</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true">
                <rect x="14" y="10" width="156" height="44" rx="6" stroke="currentColor" stroke-width="1.4" />
                <path d="M14 23H170M68 23V54M122 23V54" stroke="currentColor" stroke-width="1.2" opacity="0.55" />
                <rect x="24" y="30" width="34" height="12" rx="3" fill="currentColor" opacity="0.28" />
                <rect x="78" y="34" width="34" height="10" rx="3" fill="currentColor" opacity="0.22" />
            </svg>
            <span class="dash-badge-dot {{ $editing && $schedule->is_active ? 'dash-badge-dot--positive' : '' }}">
                {{ $editing ? ($schedule->is_active ? 'Aktif' : 'Nonaktif') : 'Jadwal baru' }}
            </span>
        </div>
    </header>

    {{-- 2. Two-Column Form + Conflict & Validation Rules Sidebar --}}
    <div class="ev-split-grid">
        <form class="dash-card" method="post" action="{{ $editing ? route('admin.schedules.update', $schedule) : route('admin.schedules.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            @if ($errors->any())
                <div class="cm-quiet-alert" role="alert">
                    <strong>Jadwal belum dapat disimpan.</strong> Periksa kolom yang ditandai merah di bawah, termasuk kemungkinan bentrok waktu pada ruangan dan periode yang dipilih.
                </div>
            @endif

            {{-- Section 01: Room & Academic Period --}}
            <fieldset class="ev-form-section">
                <legend class="ev-form-legend">01 · Ruangan &amp; periode akademik</legend>
                <div class="ev-form-grid">
                    @foreach (['room_id', 'academic_period_id'] as $key)
                        @php
                            [$label, $choices] = $options[$key];
                        @endphp
                        <div class="ev-form-field">
                            <label for="schedule-field-{{ $key }}">{{ $label }} *</label>
                            <select class="admin-field" id="schedule-field-{{ $key }}" name="{{ $key }}" required @error($key) aria-invalid="true" aria-describedby="{{ $key }}-error" @enderror>
                                <option value="">Pilih {{ strtolower($label) }}</option>
                                @foreach ($choices as $id => $text)
                                    <option value="{{ $id }}" @selected(old($key, $schedule->$key) == $id)>{{ $text }}</option>
                                @endforeach
                            </select>
                            @include('admin.buildings.field-error', ['name' => $key])
                        </div>
                    @endforeach
                </div>
            </fieldset>

            {{-- Section 02: Subject, Class & Lecturer --}}
            <fieldset class="ev-form-section">
                <legend class="ev-form-legend">02 · Mata kuliah &amp; pengajar</legend>
                <div class="ev-form-grid">
                    @foreach (['subject_id', 'class_id', 'lecturer_profile_id'] as $key)
                        @php
                            [$label, $choices] = $options[$key];
                            $optional = in_array($key, ['class_id', 'lecturer_profile_id'], true);
                        @endphp
                        <div class="ev-form-field {{ $key === 'subject_id' ? 'ev-form-wide' : '' }}">
                            <label for="schedule-field-{{ $key }}">
                                {{ $label }}@if ($optional) <span class="font-normal text-[var(--admin-muted)]">(opsional)</span>@else *@endif
                            </label>
                            <select class="admin-field" id="schedule-field-{{ $key }}" name="{{ $key }}" @required(! $optional) @error($key) aria-invalid="true" aria-describedby="{{ $key }}-error" @enderror>
                                <option value="">Pilih {{ strtolower($label) }}</option>
                                @foreach ($choices as $id => $text)
                                    <option value="{{ $id }}" @selected(old($key, $schedule->$key) == $id)>{{ $text }}</option>
                                @endforeach
                            </select>
                            @include('admin.buildings.field-error', ['name' => $key])
                        </div>
                    @endforeach
                </div>
            </fieldset>

            {{-- Section 03: Day & Weekly Time Slot (WIB) --}}
            <fieldset class="ev-form-section">
                <legend class="ev-form-legend">03 · Hari &amp; waktu berulang (WIB)</legend>
                <div class="sch-form-grid-3">
                    @php
                        [$dayLabel, $dayChoices] = $options['day_of_week'];
                    @endphp
                    <div class="ev-form-field">
                        <label for="schedule-field-day_of_week">{{ $dayLabel }} *</label>
                        <select class="admin-field" id="schedule-field-day_of_week" name="day_of_week" required @error('day_of_week') aria-invalid="true" aria-describedby="day_of_week-error" @enderror>
                            <option value="">Pilih {{ strtolower($dayLabel) }}</option>
                            @foreach ($dayChoices as $id => $text)
                                <option value="{{ $id }}" @selected(old('day_of_week', $schedule->day_of_week) == $id)>{{ $text }}</option>
                            @endforeach
                        </select>
                        @include('admin.buildings.field-error', ['name' => 'day_of_week'])
                    </div>

                    @foreach (['start_time' => 'Mulai', 'end_time' => 'Selesai'] as $key => $label)
                        <div class="ev-form-field">
                            <label for="schedule-field-{{ $key }}">{{ $label }} (WIB) *</label>
                            <input class="admin-field" id="schedule-field-{{ $key }}" type="time" name="{{ $key }}" value="{{ old($key, substr((string) ($schedule->$key ?? ''), 0, 5)) }}" required @error($key) aria-invalid="true" aria-describedby="{{ $key }}-error" @enderror>
                            @include('admin.buildings.field-error', ['name' => $key])
                        </div>
                    @endforeach
                </div>
                <p class="ev-field-help">Format 24 jam (WIB). Waktu selesai harus setelah waktu mulai dan tidak berbenturan dengan jadwal aktif lain pada ruangan yang sama.</p>
            </fieldset>

            <div class="ev-actions-bar">
                <button class="admin-action admin-action-primary" type="submit">Simpan jadwal</button>
                <a class="admin-action" href="{{ route('admin.schedules.index') }}">Batal</a>
            </div>
        </form>

        <aside class="dash-card" aria-label="Aturan penjadwalan dan bentrok">
            <div class="dash-card-header">
                <div>
                    <h2>Aturan penjadwalan</h2>
                    <p class="dash-card-sub">Validasi &amp; pencegahan bentrok Laravel</p>
                </div>
            </div>

            <div class="ev-guide-tiles">
                <div class="ev-guide-tile">
                    <strong>Deteksi bentrok otomatis</strong>
                    <p>Sistem memeriksa tumpang tindih jam pada ruangan dan hari yang sama pada periode akademik yang beririsan, termasuk jadwal pengganti.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>Inventaris ruang kelas resmi</strong>
                    <p>Hanya ruang bertipe ruang kelas dari gedung non-arsip (bukan SIM-*) yang dapat dipilih untuk penjadwalan.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>Proteksi pengecualian tanggal</strong>
                    <p>Jadwal yang telah memiliki catatan pengecualian tanggal (pembatalan/penggantian) tidak dapat diubah atau dihapus secara langsung.</p>
                </div>
                <div class="ev-guide-tile">
                    <strong>Zona waktu WIB</strong>
                    <p>Semua jam mulai dan selesai dicatat dalam WIB (Asia/Jakarta); jam selesai wajib lebih akhir dari jam mulai.</p>
                </div>
            </div>
        </aside>
    </div>
</div>

@include('admin.partials.shell-end')
@endsection
