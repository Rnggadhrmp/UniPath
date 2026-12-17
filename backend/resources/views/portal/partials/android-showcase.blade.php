@php
    $screens = [
        ['explorer', 'Jelajahi Kampus', 'Cari gedung dan ruang berdasarkan nama atau kode di direktori kampus.'],
        ['stairs', 'Simulasi AR — Lab. Multimedia FTK61', 'Ikuti perjalanan otomatis melalui delapan foto asli kampus dengan panah bergerak. Simulasi ini tidak melacak posisi Anda.'],
        ['arrival', 'Kedatangan Lab. Multimedia', 'Kenali pintu laboratorium lewat penanda tujuan pada foto terakhir simulasi.'],
        ['finder', 'Cari Ruang', 'Masuk sebagai mahasiswa untuk mencari ruang sesuai jadwal dan kapasitas yang dibutuhkan.'],
        ['reservation', 'Ajukan Reservasi', 'Masuk sebagai mahasiswa, isi tujuan dan jumlah peserta, lalu ajukan reservasi untuk ditinjau admin.'],
        ['lost', 'Lost & Found', 'Telusuri barang hilang dan temuan. Masuk sebagai mahasiswa untuk melapor atau mengajukan klaim.'],
        ['agenda', 'Agenda Kampus', 'Lihat kegiatan kampus dalam daftar atau kalender. Periksa waktu dan lokasi setiap acara.'],
        ['assistant', 'Asisten Kampus AI', 'Tanyakan lokasi atau agenda lewat saran pertanyaan. Pencarian ruang memerlukan akun mahasiswa.'],
    ];
    $initial = 1;
    $base = asset('branding/android-showcase');
@endphp
<section class="android-showcase" id="android" aria-labelledby="judul-android" aria-roledescription="karusel">
    <p class="as-tag">UniPath &nbsp; / &nbsp; Android</p>
    <h2 id="judul-android">Kampus dalam <span>genggamanmu.</span></h2>
    <p>Jelajahi kampus, temukan ruangan, dan akses berbagai layanan melalui aplikasi UniPath.</p>

    <div class="as-stage">
        <div class="as-phone">
            <div class="as-screen">
                <picture>
                    <source media="(prefers-color-scheme: dark)" srcset="{{ $base }}/stairs-dark.webp">
                    <img src="{{ $base }}/stairs-light.webp" alt="Panduan panah pada foto tangga menuju Lab. Multimedia FTK61" loading="lazy" decoding="async" fetchpriority="low">
                </picture>
            </div>
        </div>
    </div>
    <div class="as-copy" aria-live="polite" aria-atomic="true">
        @foreach ($screens as [$key, $title, $description])
            <div data-light="{{ $base }}/{{ $key }}-light.webp" data-dark="{{ $base }}/{{ $key }}-dark.webp"
                 @if ($loop->index !== $initial) hidden @endif>
                <h3>{{ $title }}</h3>
                <p>{{ $description }}</p>
            </div>
        @endforeach
    </div>
    <div class="as-controls" hidden>
        <button type="button" class="as-arrow" aria-label="Fitur sebelumnya">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H4m7-7-7 7"/></svg>
        </button>
        <div class="as-dots">
            @foreach ($screens as [$key, $title])
                <button type="button" aria-label="{{ $loop->iteration }} dari {{ $loop->count }} · {{ $title }}"
                        aria-current="{{ $loop->index === $initial ? 'true' : 'false' }}"></button>
            @endforeach
        </div>
        <button type="button" class="as-arrow" aria-label="Fitur berikutnya">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12H20m-7-7 7 7"/></svg>
        </button>
    </div>
    <details>
        <summary>Informasi ketersediaan</summary>
        <p>Navigasi interaktif dalam gedung hanya tersedia di aplikasi Android. Simulasi foto FTK61 tersedia dalam mode pameran. Belum tersedia tautan unduh resmi di portal ini.</p>
    </details>
</section>
@vite('resources/js/android-showcase.js')
