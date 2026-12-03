@extends('layouts.portal')

@section('content')
    <section class="hero">
        <div class="shell hero-inner">
            <div>
                <p class="eyebrow">Fakultas Teknik Universitas Negeri Padang</p>
                <h1>Portal layanan kampus FT UNP</h1>
                <p class="intro">Lihat agenda kampus dan temukan layanan UniPath untuk kegiatan sehari-hari di fakultas.</p>
                <a class="button" href="#layanan">Jelajahi layanan <span aria-hidden="true">↓</span></a>
            </div>
            <aside class="android-panel" id="android" aria-labelledby="judul-android">
                <svg class="phone-icon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="12" y="3" width="24" height="42" rx="5"/>
                    <path d="M21 8h6m-5 31h4M18 29l4-7 4 3 4-9m-5 2 5-2 1 5"/>
                </svg>
                <p class="eyebrow">Khusus aplikasi Android</p>
                <h2 id="judul-android">Petunjuk arah di dalam gedung</h2>
                <p>Gunakan aplikasi UniPath Android untuk rute antarruang, denah 2D interaktif, dan pemindaian QR lokasi.</p>
            </aside>
        </div>
    </section>

    <div class="shell campus-content">
        <section id="layanan" aria-labelledby="judul-layanan">
            <p class="eyebrow">Direktori</p>
            <h2 id="judul-layanan">Layanan kampus</h2>
            <a class="featured-service" href="{{ route('portal.events.index') }}">
                <span>
                    <strong>Acara dan kalender</strong>
                    <span>Lihat kegiatan kampus yang sudah diterbitkan.</span>
                </span>
                <span class="service-arrow" aria-hidden="true">↗</span>
            </a>
            <a class="featured-service" href="{{ route('portal.locations.index') }}">
                <span>
                    <strong>Lokasi kampus</strong>
                    <span>Cari gedung dan lihat informasi lokasi yang sudah terbit.</span>
                </span>
                <span class="service-arrow" aria-hidden="true">↗</span>
            </a>
            <a class="featured-service" href="{{ route('portal.lost-found.index') }}">
                <span>
                    <strong>Barang hilang dan temuan</strong>
                    <span>Telusuri laporan barang yang sudah dipublikasikan.</span>
                </span>
                <span class="service-arrow" aria-hidden="true">↗</span>
            </a>
            <h3 class="directory-heading">Layanan di aplikasi Android</h3>
            <ul class="directory">
                <li><article><h4>Laporan fasilitas</h4><p>Laporkan kendala fasilitas dan pantau tindak lanjut.</p></article></li>
                <li><article><h4>Informasi dan reservasi ruangan</h4><p>Periksa ketersediaan ruang dan ajukan reservasi.</p></article></li>
                <li><article><h4>Notifikasi</h4><p>Lihat pembaruan terkait layanan yang kamu gunakan.</p></article></li>
                <li><article><h4>Profil pengguna</h4><p>Lihat informasi akun di aplikasi.</p></article></li>
            </ul>
        </section>

        <section class="agenda" id="agenda" aria-labelledby="judul-agenda">
            <p class="eyebrow">Kalender kampus</p>
            <h2 id="judul-agenda">Agenda terdekat</h2>
            @if ($events === null)
                <p class="agenda-message">Agenda belum bisa dimuat. Silakan coba lagi nanti.</p>
            @elseif ($events->isEmpty())
                <p class="agenda-message">Belum ada agenda mendatang yang dipublikasikan.</p>
            @else
                <ul class="event-list">
                    @foreach ($events as $event)
                        <li>
                            <p class="event-category">{{ $event->category }}</p>
                            <h3>{{ $event->title }}</h3>
                            <p>@include('portal.events.time')</p>
                            @if ($event->location)
                                <p>{{ $event->location }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            <a class="event-action" href="{{ route('portal.events.index') }}">Lihat daftar acara <span aria-hidden="true">↗</span></a>
        </section>
    </div>
@endsection
