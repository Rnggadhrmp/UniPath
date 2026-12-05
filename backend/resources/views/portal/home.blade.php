@extends('layouts.portal')

@section('content')
    <div class="home-edition">
        <div class="home-overview">
            <div class="home-atrium" aria-hidden="true"></div>
            <div class="home-wayfinding" aria-hidden="true"></div>
            <div class="home-overview-grid">
                <section class="home-intro" aria-labelledby="judul-beranda">
                    <p class="home-eyebrow">Portal layanan kampus FT UNP</p>
                    <h1 id="judul-beranda">Kampus Anda,<br> <span>terpetakan</span> dalam satu platform.</h1>
                    <p class="home-description">UniPath membantu mahasiswa Fakultas Teknik Universitas Negeri Padang menemukan gedung dan ruang, melihat agenda kampus, mengajukan peminjaman ruang, dan melaporkan fasilitas.</p>
                    <div class="home-actions">
                        <a class="button" href="#layanan">Jelajahi layanan <span aria-hidden="true">↓</span></a>
                        <a class="button home-action-secondary" href="{{ route('portal.locations.index') }}">Jelajahi Lokasi</a>
                    </div>
                    <dl class="home-metadata">
                        <div><dt>Gedung kampus</dt><dd>Data simulasi</dd></div>
                        <div><dt>Layanan terpadu</dt><dd>Satu akun mahasiswa</dd></div>
                        <div><dt>Navigasi gedung</dt><dd>Melalui aplikasi Android</dd></div>
                    </dl>
                </section>
                <figure class="home-preview">
                    <div class="home-preview-heading">
                        <div>
                            <p class="home-preview-title">Contoh Gedung A, Lantai 2</p>
                            <p>Pratinjau denah</p>
                        </div>
                        <p class="home-preview-badge">Ilustrasi</p>
                    </div>
                    <div class="home-preview-plan" aria-hidden="true">
                        <span class="home-preview-pin home-preview-origin">Anda di sini</span>
                        <span class="home-preview-pin home-preview-destination">Ruang A.204</span>
                    </div>
                    <figcaption>
                        <span>Denah simulasi, bukan denah resmi</span>
                        <span>Contoh jalur dalam gedung</span>
                    </figcaption>
                </figure>
            </div>
        </div>

        <div class="shell home-content">
            <section id="layanan" tabindex="-1" aria-labelledby="judul-layanan">
                <h2 id="judul-layanan">Layanan kampus</h2>
                <div class="home-service-grid">
                    <section aria-labelledby="layanan-publik">
                        <h3 id="layanan-publik">Untuk semua pengunjung</h3>
                        <p class="service-context">Bisa dibuka tanpa masuk.</p>
                        @include('portal.service-links', ['links' => [
                            ['Direktori lokasi', 'portal.locations.index', 'Cari gedung dan lihat informasi lokasi yang dipublikasikan.'],
                            ['Agenda kampus', 'portal.events.index', 'Lihat jadwal kegiatan yang sudah diterbitkan.'],
                            ['Barang hilang dan temuan', 'portal.lost-found.index', 'Telusuri laporan barang yang dipublikasikan.'],
                        ]])
                    </section>
                    <section aria-labelledby="layanan-mahasiswa">
                        <h3 id="layanan-mahasiswa">Untuk mahasiswa</h3>
                        <p class="service-context">Memerlukan sesi mahasiswa aktif.</p>
                        @include('portal.service-links', ['links' => [
                            ['Cari ruang tersedia', 'portal.classrooms.index', 'Temukan kandidat ruang kelas berdasarkan jadwal yang tercatat.'],
                            ['Laporkan masalah fasilitas', 'portal.reports.create', 'Kirim laporan dan pantau tindak lanjut dari akun Anda.'],
                            ['Riwayat reservasi', 'portal.reservations.index', 'Periksa status pengajuan ruang Anda.'],
                        ]])
                    </section>
                </div>
            </section>

            <section class="home-agenda" id="agenda" aria-labelledby="judul-agenda">
                <div class="home-agenda-heading">
                    <h2 id="judul-agenda">Agenda terdekat</h2>
                    <a class="event-action" href="{{ route('portal.events.index') }}">Semua agenda <span aria-hidden="true">↗</span></a>
                </div>
                @if ($events === null)
                    <p class="agenda-message">Agenda belum bisa dimuat. Silakan coba lagi nanti.</p>
                @elseif ($events->isEmpty())
                    <p class="agenda-message">Belum ada agenda mendatang yang dipublikasikan.</p>
                @else
                    <ul class="event-list campus-agenda">
                        @foreach ($events as $event)
                            @php($date = $event->starts_at->setTimezone(\App\Models\Event::TIMEZONE)->locale('id'))
                            <li class="event-row">
                                <time class="campus-agenda-date" datetime="{{ $date->toDateString() }}">
                                    <strong>{{ $date->day }}</strong>
                                    <span>{{ $date->translatedFormat('M Y') }}</span>
                                </time>
                                <div>
                                    <h3>{{ $event->title }}</h3>
                                    <p>@include('portal.events.time', ['agendaDateShown' => true])</p>
                                    @if ($event->location)
                                        <p>{{ $event->location }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="home-directory" aria-labelledby="judul-direktori">
                <div>
                    <h2 id="judul-direktori">Gedung dan ruang FT UNP</h2>
                    <p>Cari gedung berdasarkan nama atau kode, lalu buka informasi lantai dan ruang yang tersedia untuk publik.</p>
                </div>
                <a class="event-action" href="{{ route('portal.locations.index') }}">Buka direktori <span aria-hidden="true">↗</span></a>
            </section>

            <section class="home-android" id="android" tabindex="-1" aria-labelledby="judul-android">
                <div>
                    <p class="eyebrow">Khusus aplikasi Android</p>
                    <h2 id="judul-android">Navigasi di dalam gedung</h2>
                </div>
                <p>Gunakan UniPath Android untuk mencari rute antarruang, membuka denah 2D interaktif, dan memindai QR lokasi.</p>
            </section>
        </div>
    </div>
@endsection
