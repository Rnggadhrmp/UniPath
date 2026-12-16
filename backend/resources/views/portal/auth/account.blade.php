@extends('layouts.portal')

@section('title', 'Akun saya · UniPath')

@section('content')
    <x-portal.campus-motion />
    <div class="dash-v4">
        <header class="dv-profile">
            <div class="dv-identity">
                <x-portal.student-avatar :name="$name" />
                <p class="dv-label">Akun mahasiswa <strong>FT UNP</strong></p>
                <h1>Halo, {{ filled($name) ? $name : 'Mahasiswa' }}</h1>
            </div>
            <section class="dv-info" aria-labelledby="judul-profil">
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
                <a href="#layanan">Lihat layanan kampus @include('portal.events.partials.icon', ['name' => 'arrow-right'])</a>
            </section>
        </header>

        <section id="layanan" aria-labelledby="judul-tindakan">
            <h2 id="judul-tindakan">Akses cepat</h2>
            <div class="dv-services">
                <a class="dv-room" href="{{ route('portal.classrooms.index') }}">
                    <span class="dv-label">Ruang kelas</span>
                    <h3>Cari ruang tersedia</h3>
                    <p>Cek jadwal ruang sebelum mengajukan reservasi.</p>
                    <span>Cari ruang @include('portal.events.partials.icon', ['name' => 'arrow-right'])</span>
                </a>
                <a class="dv-location" href="{{ route('portal.locations.index') }}">
                    <h3>Direktori lokasi</h3>
                    <span>Lihat gedung @include('portal.events.partials.icon', ['name' => 'arrow-right'])</span>
                </a>
                <a class="dv-kit" href="{{ route('portal.reports.create') }}">
                    <h3>Lapor fasilitas</h3>
                    <span>Buat laporan @include('portal.events.partials.icon', ['name' => 'arrow-right'])</span>
                </a>
                <div class="dv-items">
                    <img src="{{ asset('branding/lost-found/tas.svg') }}" alt="">
                    <h3>Barang hilang &amp; ditemukan</h3>
                    <a href="{{ route('portal.lost-found.lost.create') }}">Laporkan barang hilang @include('portal.events.partials.icon', ['name' => 'arrow-right'])</a>
                    <a href="{{ route('portal.lost-found.found.create') }}">Laporkan barang ditemukan @include('portal.events.partials.icon', ['name' => 'arrow-right'])</a>
                </div>
            </div>
        </section>

        <div class="dv-personal">
            <section aria-labelledby="judul-riwayat">
                <h2 id="judul-riwayat">Riwayat saya</h2>
                <ul>
                    @foreach ([
                        ['Reservasi ruang', 'portal.reservations.index', 'M4 5h16v16H4zM8 3v4m8-4v4M4 10h16'],
                        ['Laporan fasilitas', 'portal.reports.index', 'M3 8h18v12H3zM8 8V4h8v4M3 13h18m-9-2v4'],
                        ['Laporan barang saya', 'portal.lost-found.mine', 'M4 8h16l1 13H3zM8 10V7a4 4 0 0 1 8 0v3'],
                        ['Klaim barang saya', 'portal.lost-found.claims', 'M12 2 3 6v6q0 6 9 10 9-4 9-10V6zM8 12l3 3 5-6'],
                    ] as [$label, $destination, $path])
                        <li>
                            <a href="{{ route($destination) }}">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                                {{ $label }}
                                @include('portal.events.partials.icon', ['name' => 'arrow-right', 'size' => 20])
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
            <div>
                <section class="dv-news" aria-labelledby="judul-pembaruan">
                    <h2 id="judul-pembaruan">Pembaruan Anda</h2>
                    @isset($notificationUnreadCount)
                        <p>{{ $notificationUnreadCount > 0 ? $notificationUnreadCount.' notifikasi belum dibaca.' : 'Tidak ada notifikasi yang belum dibaca.' }}</p>
                    @else
                        <p>Jumlah notifikasi belum tersedia.</p>
                    @endisset
                    <a href="{{ route('portal.notifications.index') }}">Buka notifikasi @include('portal.events.partials.icon', ['name' => 'arrow-right'])</a>
                </section>
            </div>
        </div>
    </div>
    <a class="loc-assistant-fab" href="{{ route('portal.assistant.index') }}" aria-label="Tanya Asisten Kampus">
        <span aria-hidden="true">Tanya Asisten Kampus</span>
    </a>
@endsection
