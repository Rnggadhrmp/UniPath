# UniPath

UniPath adalah aplikasi Smart Campus untuk Fakultas Teknik, Universitas Negeri Padang. Repository ini berisi backend Laravel untuk API dan Admin Web, serta aplikasi Flutter untuk Android.

## Fitur yang tersedia di source

- Navigasi gedung dan denah 2D berbasis Graph V2, pencarian kampus, lokasi QR, dan pengelolaan gedung/lantai/ruang.
- Kegiatan kampus: API kegiatan terpublikasi, daftar, detail, kalender, dan poster.
- Pelaporan kampus: pengiriman dan riwayat laporan milik pengguna; admin meninjau status.
- Pencarian ketersediaan ruang berdasarkan jadwal, reservasi, dan penutupan yang tercatat.
- Pengajuan reservasi ruang, keputusan admin, dan riwayat keputusan.
- Notifikasi dalam aplikasi yang dibuat oleh transisi laporan/reservasi.
- Profil dan aktivitas mahasiswa/dosen.
- Admin Web untuk infrastruktur, jadwal, kegiatan, laporan, reservasi, dan kesiapan navigasi.

Keberadaan fitur di source tidak membuktikan bahwa data kampus sudah lengkap atau alur produksi telah diuji menyeluruh. Gedung baru, rute, jadwal akademik, kegiatan, reservasi, serta notifikasi hanya tersedia bila data nyata telah dimasukkan dan diverifikasi oleh pihak berwenang. Status publikasi dan cakupan data harus ditampilkan apa adanya.

## Susunan repository

```text
backend/      Laravel API, Admin Web, migrations, dan aset frontend
mobile/       Flutter Android app dan tes
docs/         dokumentasi kebutuhan dan panduan tim
design/       aset desain, termasuk berkas denah yang perlu dinilai sumbernya
prompts/      prompt kerja yang tersimpan di repository
AGENTS.md     aturan kerja agen dan batas bisnis
```

## Teknologi

Versi paket dikunci di `backend/composer.lock`, `backend/package-lock.json`, dan `mobile/pubspec.lock`. Manifest meminta PHP `^8.3`, Laravel `^13.0`, Node/npm untuk Vite, serta Dart SDK `^3.13.2`. Lingkungan pengembangan yang dipakai untuk validasi terakhir: PHP 8.3.33, Composer 2.10.2, Node 22.23.2, npm 10.9.8, Flutter 3.47.2 / Dart 3.13.2, Gradle 9.3.1, AGP 9.1.0. Versi ini adalah catatan lingkungan yang diuji, bukan jaminan bahwa semua komputer sudah memasangnya.

## Mulai di lingkungan lokal

Ikuti panduan terpisah berikut, dan gunakan database lokal baru yang kosong:

- [Setup backend Laravel](docs/SETUP_BACKEND.md)
- [Setup aplikasi Android Flutter](docs/SETUP_MOBILE.md)
- [Serah terima tim, batasan data, dan QA](docs/TEAM_HANDOFF.md)

Jangan menjalankan migrasi pada database berisi data kampus hanya untuk menyiapkan workstation. Skrip Composer `setup` menjalankan `migrate --force`; gunakan langkah manual dalam panduan backend. Jangan jalankan seeder tanpa review khusus: seeder UniPath menghasilkan fixture sintetis dan bukan data survei kampus.

## Validasi terakhir yang tercatat

Pada branch lokal `codex/unipath-checkpoint`, source backend pernah lolos instalasi Composer dari lockfile, pemeriksaan sintaks PHP, daftar route, kompilasi Blade, dan build Vite. Aplikasi mobile terakhir lolos `flutter analyze --no-pub` dan **57/57 tes Flutter**. APK debug juga berhasil dibangun dari checkout sementara yang berisi source HEAD dan tiga perbaikan tes lokal. Instalasi bersih pada komputer lain dan verifikasi seluruh alur tulis terautentikasi belum dibuktikan. Lihat [TEAM_HANDOFF](docs/TEAM_HANDOFF.md) untuk batas verifikasi.

## Kolaborasi dan keamanan

- Baca [AGENTS.md](AGENTS.md) sebelum mengubah perilaku atau skema.
- Periksa `git status` dan diff sebelum bekerja; jangan menimpa perubahan developer lain.
- Jangan commit `.env`, token, kunci signing, data pribadi, storage privat, log, dump database, atau artefak build.
- Gunakan akun dan database lokal yang terpisah. Jangan arahkan `.env` ke database operasional.
- Perubahan skema pada database berisi data memerlukan backup terverifikasi, baseline, review migrasi, dan persetujuan eksplisit.
- Laporan dan lampiran tetap privat; jangan membuat `storage:link` sebagai cara mengekspos berkas privat.
- Tidak ada lisensi proyek yang ditetapkan. Periksa lisensi dependency dan aset sebelum distribusi.
