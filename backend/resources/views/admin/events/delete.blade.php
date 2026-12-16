@extends('layouts.admin-auth')

@section('title', 'Konfirmasi penghapusan kegiatan')

@section('content')
@include('admin.partials.shell-start')

@php
    $startWib = $event->starts_at->timezone(\App\Models\Event::TIMEZONE)->locale('id');
    $endWib = $event->ends_at->timezone(\App\Models\Event::TIMEZONE)->locale('id');
    $sameDay = $startWib->toDateString() === $endWib->toDateString();
    $scheduleText = $sameDay
        ? $startWib->translatedFormat('d F Y, H.i').'–'.$endWib->format('H.i').' WIB'
        : $startWib->translatedFormat('d M Y, H.i').' – '.$endWib->translatedFormat('d M Y, H.i').' WIB';
@endphp

<div class="ev-root">
    <a href="{{ route('admin.events.show', $event) }}" class="ev-back-link">
        <span aria-hidden="true">←</span>
        <span>Kembali ke detail kegiatan</span>
    </a>

    <div class="ev-delete-wrap">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Layanan · Konfirmasi penghapusan</p>
            <h1>Hapus kegiatan</h1>
            <p>Pastikan kembali identitas kegiatan sebelum menghapus data dan poster secara permanen.</p>
        </div>

        <section class="dash-card" aria-label="Konfirmasi penghapusan permanen">
            <div class="ev-delete-identity">
                <div class="min-w-0">
                    <h2>{{ $event->title }}</h2>
                    <p>{{ $event->category }} · {{ $event->organizer }}</p>
                    <p>{{ $scheduleText }} · {{ $event->location }}</p>
                </div>
                @include('admin.events.status')
            </div>

            <div class="ev-delete-warning" role="alert">
                <p>Kegiatan {{ $event->title }} dan posternya akan dihapus permanen.</p>
                <ul>
                    <li>Data kegiatan dihapus dari daftar Admin dan tidak lagi tampil di Web Publik.</li>
                    <li>Berkas poster yang terunggah akan dihapus permanen dari penyimpanan lokal.</li>
                    <li>Tindakan ini tidak dapat dibatalkan.</li>
                </ul>
            </div>

            <form class="ev-actions-bar" action="{{ route('admin.events.destroy', $event) }}" method="POST">
                @csrf
                @method('DELETE')
                <button class="admin-action ev-btn-danger" type="submit">Ya, hapus kegiatan</button>
                <a class="admin-action" href="{{ route('admin.events.show', $event) }}">Batal</a>
            </form>
        </section>
    </div>
</div>

@include('admin.partials.shell-end')
@endsection
