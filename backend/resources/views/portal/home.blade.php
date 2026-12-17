@extends('layouts.portal')

@section('content')
    @include('portal.partials.pixel-welcome')
    <x-portal.campus-motion />
    <div class="hp-v4">
        <section class="hp-hero" aria-labelledby="judul-beranda">
            <div>
                <p class="hp-tag">UniPath &nbsp; / &nbsp; FT UNP</p>
                <h1 id="judul-beranda">Jelajahi kampus. <span>Temukan ruang.</span></h1>
                <p>Cari gedung, cek agenda, dan akses layanan mahasiswa bersama Asisten Kampus UniPath.</p>
                <div class="hp-actions">
                    <a href="{{ route('portal.locations.index') }}">Jelajahi lokasi</a>
                    <a href="#layanan">Lihat layanan</a>
                </div>
            </div>
            <figure>
                <div class="hp-campus">
                    <svg viewBox="0 0 700 476" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true">
                        <path stroke-dasharray="6 9" d="M30 166 240 51Q261 41 280 51L643 201Q692 224 650 248L383 409Q345 434 305 414L40 294Q-2 274 32 253L149 189"/>
                        <path d="M29 166 94 197M405 397 573 294"/>
                        <circle cx="30" cy="166" r="6"/><circle cx="383" cy="409" r="6"/>
                    </svg>
                    <a class="loc-assistant-fab" href="{{ route('portal.assistant.index') }}" aria-label="Tanya Asisten Kampus">
                        <span aria-hidden="true">Tanya Asisten Kampus</span>
                    </a>
                </div>
                <figcaption>Ilustrasi konseptual kampus</figcaption>
            </figure>
        </section>

        <section id="layanan" aria-labelledby="judul-layanan">
            <p class="hp-tag">Layanan kampus</p>
            <h2 id="judul-layanan">Mulai dari sini</h2>
            <div class="hp-public">
                <a class="hp-ai" href="{{ route('portal.assistant.index') }}">
                    <span class="hp-tag">Asisten Kampus &nbsp; / &nbsp; AI</span>
                    <h3>Tanya UniPath</h3>
                    <span>Contoh pertanyaan</span>
                    <span class="hp-question">Ada agenda apa hari ini? @include('portal.events.partials.icon', ['name' => 'arrow-right'])</span>
                    <strong>Buka Asisten Kampus @include('portal.events.partials.icon', ['name' => 'arrow-right'])</strong>
                </a>
                <div class="hp-directory">
                    <h3>Direktori gedung</h3>
                    <p>Cari gedung, lantai, dan ruang publik.</p>
                    <a href="{{ route('portal.locations.index') }}">Buka direktori @include('portal.events.partials.icon', ['name' => 'arrow-right'])</a>
                </div>
                <div class="hp-lost">
                    <h3>Barang hilang</h3>
                    <p>Telusuri laporan kehilangan dan temuan.</p>
                    <a href="{{ route('portal.lost-found.index') }}">Cari barang @include('portal.events.partials.icon', ['name' => 'arrow-right'])</a>
                    <img src="{{ asset('branding/lost-found/tas.svg') }}" alt="">
                </div>
            </div>

            <div class="hp-student">
                <div>
                    <p class="hp-tag">Khusus mahasiswa</p>
                    <h2>Layanan dengan akun</h2>
                    <a href="{{ route('portal.login') }}">Masuk ke akun @include('portal.events.partials.icon', ['name' => 'arrow-right'])</a>
                </div>
                <a href="{{ route('portal.classrooms.index') }}"><strong>Cari ruang kelas</strong>Cek jadwal dan kapasitas.</a>
                <a href="{{ route('portal.reservations.index') }}"><strong>Reservasi ruang</strong>Lihat riwayat pengajuan.</a>
                <a href="{{ route('portal.reports.create') }}"><strong>Lapor fasilitas</strong>Sampaikan kendala fasilitas.</a>
            </div>
        </section>

        <section class="hp-agenda" id="agenda" aria-labelledby="judul-agenda">
            <div>
                <p class="hp-tag">Agenda kampus</p>
                <h2 id="judul-agenda">Kegiatan terdekat</h2>
            </div>
            <a href="{{ route('portal.events.index') }}">Lihat semua agenda @include('portal.events.partials.icon', ['name' => 'arrow-right'])</a>
            @if ($events === null)
                <p class="hp-message">Agenda belum bisa dimuat. Silakan coba lagi nanti.</p>
            @elseif ($events->isEmpty())
                <p class="hp-message">Belum ada agenda mendatang yang dipublikasikan.</p>
            @else
                <ul class="hp-list">
                    @foreach ($events as $event)
                        @php($date = $event->starts_at->setTimezone(\App\Models\Event::TIMEZONE)->locale('id'))
                        <li class="hp-entry">
                            <time class="hp-date" datetime="{{ $date->toDateString() }}">
                                <strong>{{ $date->day }}</strong>
                                <span>{{ $date->translatedFormat('M Y') }}</span>
                            </time>
                            <h3>{{ $event->title }}</h3>
                            <div class="hp-schedule">
                                <p class="hp-time">@include('portal.events.time', ['agendaDateShown' => true])</p>
                                @if (filled($event->location))
                                    <p>{{ $event->location }}</p>
                                @endif
                            </div>
                            @if (filled($event->category))
                                <p class="hp-category">{{ $event->category }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="hp-android" id="android" aria-labelledby="judul-android">
            <div>
                <p class="hp-tag">UniPath &nbsp; / &nbsp; Android</p>
                <h2 id="judul-android">Navigasi gedung <span>di Android</span></h2>
                <p>Navigasi interaktif dalam gedung hanya tersedia di aplikasi Android. Lihat denah 2D, pindai QR lokasi, lalu ikuti rute ke ruang tujuan.</p>
                <p>Klaim kepemilikan barang juga tersedia di aplikasi.</p>
                <details>
                    <summary>Informasi ketersediaan</summary>
                    <p>Belum tersedia tautan unduh resmi di portal ini.</p>
                </details>
            </div>
            <figure><figcaption>Ilustrasi rute konseptual</figcaption></figure>
        </section>
    </div>
@endsection
