@extends('layouts.admin-auth')

@section('title', $event->title)

@section('content')
@include('admin.partials.shell-start')

<div class="ev-root">
    <a href="{{ route('admin.events.index') }}" class="ev-back-link">
        <span aria-hidden="true">←</span>
        <span>Kembali ke daftar kegiatan</span>
    </a>

    {{-- 1. Editorial Hero Banner --}}
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Layanan · Detail kegiatan</p>
            <h1>{{ $event->title }}</h1>
            <p>{{ $event->category }} · Tinjau informasi kegiatan, jadwal WIB, dan status publikasi.</p>
        </div>
        <div class="ev-hero-actions">
            <svg class="dash-hero-motif" viewBox="0 0 184 64" fill="none" aria-hidden="true" focusable="false">
                <path d="M18 16H94M18 16V48H118M18 32H74V48M74 32H138M118 48H164" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" opacity="0.72"/>
                <circle cx="138" cy="32" r="3.5" stroke="currentColor" stroke-width="1.5" fill="none"/>
                <circle cx="164" cy="48" r="4" stroke="currentColor" stroke-width="1.5" fill="none"/>
            </svg>
            @php($managed = \App\Models\EventRegistrationSetting::enabled() && \App\Models\EventRegistrationSetting::find($event->id))
            @if($managed)
            <a class="admin-action" href="{{ route('admin.agenda.participants',$event->public_id) }}">Kelola kegiatan</a>
            @else
            <a class="admin-action admin-action-primary" href="{{ route('admin.events.edit', $event) }}">Edit kegiatan</a>
            @endif
        </div>
    </header>

    {{-- 2. Two-Column Asymmetric Detail Layout --}}
    <div class="ev-split-grid">
        <section class="dash-card" aria-labelledby="event-information">
            <div class="dash-card-head">
                <h2 id="event-information">Informasi kegiatan</h2>
                @include('admin.events.status')
            </div>
            <div class="ev-editorial-rule" aria-hidden="true"></div>

            @if ($event->poster_path)
                <div class="ev-poster-showcase">
                    <img src="{{ route('admin.events.poster', $event) }}" alt="Poster {{ $event->title }}">
                </div>
            @endif

            <dl class="ev-detail-meta">
                <div>
                    <dt>Penyelenggara</dt>
                    <dd>{{ $event->organizer }}</dd>
                </div>
                <div>
                    <dt>Lokasi</dt>
                    <dd>{{ $event->location }}</dd>
                </div>
                @foreach (['Mulai (WIB)' => $event->starts_at, 'Selesai (WIB)' => $event->ends_at] as $label => $time)
                    <div>
                        <dt>{{ $label }}</dt>
                        <dd>
                            <time datetime="{{ $time->toIso8601String() }}">
                                {{ $time->timezone(\App\Models\Event::TIMEZONE)->locale('id')->translatedFormat('d F Y, H:i') }} WIB
                            </time>
                        </dd>
                    </div>
                @endforeach
                @if ($event->building)
                    <div>
                        <dt>Gedung terkait</dt>
                        <dd>
                            <a class="dash-card-link" href="{{ route('admin.buildings.show', $event->building) }}">
                                {{ $event->building->name }} <span aria-hidden="true">→</span>
                            </a>
                        </dd>
                    </div>
                @endif
            </dl>

            <div class="ev-detail-desc">
                <h3>Deskripsi</h3>
                <p>{{ $event->description }}</p>
            </div>

            @if ($event->information_url)
                <div>
                    <a class="dash-card-link" href="{{ $event->information_url }}" rel="external">
                        Buka tautan pendaftaran atau informasi <span aria-hidden="true">→</span>
                    </a>
                </div>
            @endif
        </section>

        <aside class="ev-side-stack" aria-label="Pengaturan publikasi dan keamanan">
            @if($managed)
            <section class="dash-card"><h2>Status publikasi</h2><p>{{ $event->status==='published'?'Terbit setelah verifikasi':'Kegiatan dibatalkan' }}</p></section>
            @else
            <section class="dash-card" aria-labelledby="publication-card-title">
                <div class="dash-card-head">
                    <h2 id="publication-card-title">Status publikasi</h2>
                </div>
                <p class="dash-card-meta">
                    @if ($event->status === 'published')
                        Kegiatan tampil pada halaman Agenda Kampus publik. Gunakan tombol di bawah untuk mengembalikan ke draf.
                    @else
                        Kegiatan masih berstatus draf dan belum tampil di halaman publik. Terbitkan setelah data siap.
                    @endif
                </p>
                <form method="POST" action="{{ route('admin.events.publication', $event) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $event->status === 'published' ? 'draft' : 'published' }}">
                    <button class="admin-action {{ $event->status === 'published' ? '' : 'admin-action-primary' }} w-full" type="submit">
                        {{ $event->status === 'published' ? 'Kembalikan ke draf' : 'Terbitkan kegiatan' }}
                    </button>
                </form>
            </section>

            <section class="dash-card ev-danger-card" aria-labelledby="danger-card-title">
                <h2 id="danger-card-title" class="ev-danger-heading">Tindakan &amp; keamanan</h2>
                <p class="dash-card-meta">
                    Penghapusan memindahkan Anda ke halaman konfirmasi eksplisit dan menghapus poster secara permanen.
                </p>
                <a class="admin-action ev-btn-danger w-full" href="{{ route('admin.events.confirm-delete', $event) }}">
                    Hapus kegiatan
                </a>
            </section>
        @endif
        </aside>
    </div>
</div>

@include('admin.partials.shell-end')
@endsection
