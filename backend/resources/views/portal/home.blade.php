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
            <section class="home-services" id="layanan" tabindex="-1" aria-labelledby="judul-layanan">
                <header class="home-services-heading">
                    <div>
                        <p class="home-services-eyebrow">Layanan</p>
                        <h2 id="judul-layanan">Temukan yang Anda butuhkan</h2>
                    </div>
                    <p class="home-services-intro">Empat layanan untuk aktivitas kampus pengunjung dan mahasiswa.</p>
                </header>
                <div class="home-service-grid">
                    <a class="home-service-card home-service-feature" href="{{ route('portal.locations.index') }}">
                        <span class="home-service-category">Direktori kampus</span>
                        <span class="home-service-feature-copy">
                            <strong>Lokasi Kampus</strong>
                            <span>Cari gedung, lantai, dan ruang di lingkungan FT UNP yang informasinya tersedia untuk publik.</span>
                        </span>
                        <span class="home-service-feature-action">Buka direktori lokasi</span>
                    </a>
                    <ul class="home-service-list">
                        @foreach ([
                            ['room', 'Cari Ruang', 'Periksa ketersediaan berdasarkan jadwal tercatat. Perlu akun mahasiswa.', 'portal.classrooms.index'],
                            ['facility', 'Lapor Fasilitas', 'Laporkan kerusakan fasilitas kampus dengan akun mahasiswa.', 'portal.reports.create'],
                            ['lost-found', 'Barang Hilang & Ditemukan', 'Lihat barang yang dipublikasikan dan akses layanan pelaporan.', 'portal.lost-found.index'],
                        ] as [$icon, $title, $description, $destination])
                            <li>
                                <a class="home-service-card home-service-row" href="{{ route($destination) }}">
                                    <span class="home-service-icon home-service-icon-{{ $icon }}" aria-hidden="true"></span>
                                    <span class="home-service-row-copy">
                                        <strong>{{ $title }}</strong>
                                        <span>{{ $description }}</span>
                                    </span>
                                    <span class="home-service-chevron" aria-hidden="true"></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <p class="home-service-reservation">
                        <a href="{{ route('portal.reservations.index') }}">Riwayat reservasi</a>
                        <span>Untuk mahasiswa</span>
                    </p>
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
