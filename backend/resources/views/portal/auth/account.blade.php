@extends('layouts.portal')

@section('title', 'Akun saya · UniPath')

@section('content')
    <div class="shell student-dashboard">
        <header class="student-welcome">
            <div>
                <p class="eyebrow">Ringkasan akun · FT UNP</p>
                <h1>Halo, {{ $name }}</h1>
                <p class="student-welcome-copy">Akses layanan kampus dan riwayat Anda dari akun mahasiswa.</p>
            </div>
            <a class="event-action student-welcome-reservation" href="{{ route('portal.classrooms.index') }}">Cari ruang untuk reservasi <span aria-hidden="true">↗</span></a>
        </header>

        <section class="student-services" aria-labelledby="judul-tindakan">
            <h2 id="judul-tindakan" class="eyebrow">Akses cepat</h2>
            <div class="student-services-grid">
                <div class="student-featured">
                    <span class="student-service-icon student-service-room" aria-hidden="true"></span>
                    <div>
                        <h3>Cari ruang tersedia</h3>
                        <p>Periksa ketersediaan ruang kelas, lalu pilih ruang untuk mengajukan reservasi.</p>
                    </div>
                    <a class="student-service-link" href="{{ route('portal.classrooms.index') }}">Buka pencarian ruang <span aria-hidden="true">↗</span></a>
                </div>

                <a class="student-service student-service-link" href="{{ route('portal.locations.index') }}">
                    <span class="student-service-icon student-service-location" aria-hidden="true"></span>
                    <div><h3>Direktori Lokasi</h3><p>Lihat informasi gedung dan lantai yang dipublikasikan.</p></div>
                    <span class="student-service-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="student-service student-service-link" href="{{ route('portal.reports.create') }}">
                    <span class="student-service-icon student-service-facility" aria-hidden="true"></span>
                    <div><h3>Laporkan masalah fasilitas</h3><p>Beri tahu petugas tentang kendala fasilitas di kampus.</p></div>
                    <span class="student-service-arrow" aria-hidden="true">↗</span>
                </a>
                <div class="student-service student-service-lost">
                    <span class="student-service-icon student-service-items" aria-hidden="true"></span>
                    <div><h3>Barang Hilang &amp; Ditemukan</h3><p>Ajukan laporan barang hilang atau temuan Anda.</p></div>
                    <div class="student-service-actions">
                        <a class="student-service-link" href="{{ route('portal.lost-found.lost.create') }}">Laporkan barang hilang</a>
                        <a class="student-service-link" href="{{ route('portal.lost-found.found.create') }}">Laporkan barang ditemukan</a>
                    </div>
                </div>
            </div>
        </section>

        <div class="student-dashboard-grid">
            <section class="student-activity" aria-labelledby="judul-riwayat">
                <h2 id="judul-riwayat">Riwayat saya</h2>
                @include('portal.service-links', ['links' => [
                    ['Riwayat reservasi', 'portal.reservations.index'],
                    ['Riwayat laporan fasilitas', 'portal.reports.index'],
                    ['Laporan barang saya', 'portal.lost-found.mine'],
                    ['Klaim barang saya', 'portal.lost-found.claims'],
                ]])
            </section>
            <section class="student-inbox" aria-labelledby="judul-pembaruan">
                <h2 id="judul-pembaruan">Pembaruan Anda</h2>
                @isset($notificationUnreadCount)
                    <p>{{ $notificationUnreadCount > 0 ? $notificationUnreadCount.' notifikasi belum dibaca.' : 'Tidak ada notifikasi yang belum dibaca.' }}</p>
                @else
                    <p>Jumlah notifikasi belum tersedia.</p>
                @endisset
                <a class="event-action" href="{{ route('portal.notifications.index') }}">Buka notifikasi <span aria-hidden="true">↗</span></a>
            </section>
        </div>

        <section class="student-profile" aria-labelledby="judul-profil">
            <div>
                <h2 id="judul-profil">Informasi akun</h2>
                @if (filled($program) || filled($className))
                    <dl>
                        @if (filled($program))
                            <div><dt>Program studi</dt><dd>{{ $program }}</dd></div>
                        @endif
                        @if (filled($className))
                            <div><dt>Kelas</dt><dd>{{ $className }}</dd></div>
                        @endif
                    </dl>
                @else
                    <p>Program studi dan kelas belum tercatat pada akun Anda.</p>
                @endif
            </div>
            <a class="event-action" href="{{ route('portal.home') }}#layanan">Lihat layanan kampus <span aria-hidden="true">↗</span></a>
        </section>
    </div>
@endsection
