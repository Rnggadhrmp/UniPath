@extends('layouts.portal')

@section('title', 'Akun saya · UniPath')

@section('content')
    <div class="shell student-dashboard">
        <header class="student-welcome">
            <div>
                <p class="eyebrow">Akun saya · FT UNP</p>
                <h1>Halo, {{ $name }}</h1>
            </div>
            <section class="student-inbox" aria-labelledby="judul-pembaruan">
                <h2 id="judul-pembaruan">Pembaruan Anda</h2>
                @isset($notificationUnreadCount)
                    <p>{{ $notificationUnreadCount > 0 ? $notificationUnreadCount.' notifikasi belum dibaca.' : 'Tidak ada notifikasi yang belum dibaca.' }}</p>
                @else
                    <p>Jumlah notifikasi belum tersedia.</p>
                @endisset
                <a class="event-action" href="{{ route('portal.notifications.index') }}">Buka notifikasi <span aria-hidden="true">↗</span></a>
            </section>
        </header>

        <div class="student-dashboard-grid">
            <section aria-labelledby="judul-tindakan">
                <h2 id="judul-tindakan">Akses cepat</h2>
                @include('portal.service-links', ['links' => [
                    ['Cari ruang tersedia', 'portal.classrooms.index', 'Periksa kandidat ruang kelas untuk waktu yang Anda pilih.'],
                    ['Laporkan masalah fasilitas', 'portal.reports.create', 'Beri tahu petugas tentang kendala yang Anda temui.'],
                    ['Laporkan barang hilang', 'portal.lost-found.lost.create', 'Ajukan laporan barang yang belum Anda temukan.'],
                    ['Laporkan barang ditemukan', 'portal.lost-found.found.create', 'Laporkan temuan untuk ditinjau Admin.'],
                ]])
            </section>

            <section aria-labelledby="judul-riwayat">
                <h2 id="judul-riwayat">Riwayat saya</h2>
                @include('portal.service-links', ['links' => [
                    ['Riwayat laporan fasilitas', 'portal.reports.index'],
                    ['Riwayat reservasi', 'portal.reservations.index'],
                    ['Laporan barang saya', 'portal.lost-found.mine'],
                    ['Klaim barang saya', 'portal.lost-found.claims'],
                ]])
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
