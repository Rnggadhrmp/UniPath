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
            <section class="home-services" id="layanan" aria-labelledby="judul-layanan">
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
                            @php($tag = $canOpenStudentServices || $icon === 'lost-found' ? 'a' : 'div')
                            <li>
                                <{{ $tag }} class="home-service-card home-service-row" @if ($tag === 'a') href="{{ route($destination) }}" @endif>
                                    <span class="home-service-icon home-service-icon-{{ $icon }}" aria-hidden="true"></span>
                                    <span class="home-service-row-copy">
                                        <strong>{{ $title }}</strong>
                                        <span>{{ $description }}</span>
                                    </span>
                                    @if ($tag === 'a')
                                        <span class="home-service-chevron" aria-hidden="true"></span>
                                    @endif
                                </{{ $tag }}>
                            </li>
                        @endforeach
                    </ul>
                    @if ($canOpenStudentServices)
                        <p class="home-service-reservation">
                            <a href="{{ route('portal.reservations.index') }}">Riwayat reservasi</a>
                            <span>Untuk mahasiswa</span>
                        </p>
                    @endif
                </div>
            </section>

            <section class="home-agenda home-preview-section" id="agenda" aria-labelledby="judul-agenda">
                <header class="home-preview-heading-row">
                    <div>
                        <p class="home-preview-eyebrow">Agenda</p>
                        <h2 id="judul-agenda">Agenda kampus terbaru</h2>
                        <p>Kegiatan berlangsung dan mendatang. Waktu ditampilkan dalam WIB.</p>
                    </div>
                    <a class="home-preview-link" href="{{ route('portal.events.index') }}">Lihat semua agenda <span aria-hidden="true">→</span></a>
                </header>
                @if ($events === null)
                    <p class="home-agenda-message">Agenda belum bisa dimuat. Silakan coba lagi nanti.</p>
                @elseif ($events->isEmpty())
                    <p class="home-agenda-message">Belum ada agenda mendatang yang dipublikasikan.</p>
                @else
                    <ul class="home-agenda-list">
                        @foreach ($events as $event)
                            @php($date = $event->starts_at->setTimezone(\App\Models\Event::TIMEZONE)->locale('id'))
                            <li class="home-agenda-entry">
                                <time class="home-agenda-date" datetime="{{ $date->toDateString() }}">
                                    <strong>{{ $date->day }}</strong>
                                    <span>{{ $date->translatedFormat('M Y') }}</span>
                                </time>
                                <h3>{{ $event->title }}</h3>
                                <div class="home-agenda-schedule">
                                    <p class="home-agenda-time">@include('portal.events.time', ['agendaDateShown' => true])</p>
                                    @if (filled($event->location))
                                        <p>{{ $event->location }}</p>
                                    @endif
                                </div>
                                @if (filled($event->category))
                                    <p class="home-agenda-category">{{ $event->category }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="home-directory home-preview-section" aria-labelledby="judul-direktori">
                <header class="home-preview-heading-row">
                    <div>
                        <p class="home-preview-eyebrow">Lokasi</p>
                        <h2 id="judul-direktori">Direktori gedung</h2>
                        <p>Telusuri gedung, lantai, dan ruang yang dipublikasikan. Gambar berikut adalah ilustrasi arsitektur.</p>
                    </div>
                    <a class="home-preview-link" href="{{ route('portal.locations.index') }}">Buka direktori <span aria-hidden="true">→</span></a>
                </header>
                <ul class="home-directory-list">
                    <li class="home-directory-feature">
                        <div class="home-directory-art home-directory-facade" aria-hidden="true"></div>
                        <h3>Cari gedung</h3>
                        <p>Gunakan nama atau kode gedung untuk mencari di direktori.</p>
                    </li>
                    <li class="home-directory-feature">
                        <div class="home-directory-art home-directory-roof" aria-hidden="true"></div>
                        <h3>Lihat informasi lantai</h3>
                        <p>Buka detail gedung untuk melihat daftar lantai yang ditampilkan.</p>
                    </li>
                    <li class="home-directory-feature">
                        <div class="home-directory-art home-directory-arch" aria-hidden="true"></div>
                        <h3>Temukan ruang</h3>
                        <p>Periksa nama dan kode ruang yang tersedia untuk publik.</p>
                    </li>
                </ul>
            </section>

            <section class="home-android" id="android" aria-labelledby="judul-android">
                <div class="home-android-copy">
                    <p class="eyebrow">Khusus aplikasi Android</p>
                    <h2 id="judul-android">Navigasi dalam gedung, langsung di ponsel Anda.</h2>
                    <p class="home-android-description">Gunakan UniPath Android untuk melihat denah lantai, mengikuti petunjuk rute, dan memindai QR lokasi di titik kontrol.</p>
                    <dl class="home-android-features">
                        <div>
                            <dt>Denah 2D per lantai</dt>
                            <dd>Lihat tata letak ruang.</dd>
                        </div>
                        <div>
                            <dt>Panduan rute</dt>
                            <dd>Ikuti petunjuk ke ruang tujuan.</dd>
                        </div>
                        <div>
                            <dt>Titik kontrol QR</dt>
                            <dd>Pindai kode untuk menyesuaikan posisi.</dd>
                        </div>
                        <div>
                            <dt>Klaim barang hilang</dt>
                            <dd>Ajukan klaim kepemilikan melalui aplikasi.</dd>
                        </div>
                    </dl>
                    <details class="home-android-availability">
                        <summary>Informasi ketersediaan</summary>
                        <p>Belum tersedia tautan unduh resmi di portal ini.</p>
                    </details>
                </div>
                <div class="home-android-phones" aria-hidden="true">
                    <div class="home-android-phone home-android-phone-floor">
                        <div class="home-android-screen">
                            <div class="home-android-screen-heading">
                                <strong>Pratinjau lantai</strong>
                            </div>
                            <div class="home-android-map"></div>
                        </div>
                    </div>
                    <div class="home-android-phone home-android-phone-route">
                        <div class="home-android-screen">
                            <div class="home-android-screen-heading">
                                <strong>Ilustrasi navigasi</strong>
                                <span>Contoh tampilan rute</span>
                            </div>
                            <div class="home-android-map"></div>
                            <p class="home-android-screen-note">Ilustrasi rute dalam gedung</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
