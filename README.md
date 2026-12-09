# UniPath

UniPath — Your Campus Journey adalah prototipe Smart Campus Assistant untuk Fakultas Teknik Universitas Negeri Padang. Satu backend Laravel melayani Student Web, Admin Web dan API untuk Flutter Android Standard. Flavor Pilot menjadi alat pengembangan dan cadangan navigasi offline satu lantai.

**Pameran 18 Desember 2026:** GO dengan startup manual MySQL pameran. Buka [serah terima final](docs/final/HANDOVER.md), [prosedur startup](docs/final/OPERASI-DAN-PEMULIHAN.md), atau [runbook presentasi](docs/final/RUNBOOK-PAMERAN.md).

## Fitur yang tersedia

- Navigasi gedung dan denah 2D berbasis Graph V2, pencarian kampus, lokasi QR, dan pengelolaan gedung/lantai/ruang.
- Kegiatan kampus: API kegiatan terpublikasi, daftar, detail, kalender, dan poster.
- Pelaporan kampus: pengiriman dan riwayat laporan milik pengguna; admin meninjau status.
- Pencarian ketersediaan ruang berdasarkan jadwal, reservasi, dan penutupan yang tercatat.
- Pengajuan reservasi ruang, keputusan admin, dan riwayat keputusan.
- Lost & Found dengan publikasi Admin dan pengajuan klaim pada Android.
- Notifikasi dalam aplikasi yang dibuat oleh transisi yang memenuhi aturan.
- Asisten Kampus Web dengan pencarian lokal dan pemrosesan Gemini bersyarat.
- Profil dan aktivitas mahasiswa/dosen.
- Admin Web untuk infrastruktur, jadwal, kegiatan, laporan, reservasi, dan kesiapan navigasi.

Pameran menggunakan data sintetis dan denah konseptual. Informasi ketersediaan mengikuti jadwal yang tercatat. Lihat [inventaris lintas platform](docs/final/ARSITEKTUR-DAN-FITUR.md) untuk batas setiap fitur.

## Susunan repository

```text
backend/      Laravel API, Student Web, Admin Web, migrations, dan aset frontend
mobile/       Flutter Android app dan tes
docs/         dokumentasi kebutuhan dan panduan tim
design/       aset desain, termasuk berkas denah yang perlu dinilai sumbernya
prompts/      prompt kerja yang tersimpan di repository
AGENTS.md     aturan kerja agen dan batas bisnis
```

## Teknologi

Versi paket dikunci di `backend/composer.lock`, `backend/package-lock.json`, dan `mobile/pubspec.lock`. Manifest meminta PHP `^8.3`, Laravel `^13.0`, Node/npm untuk Vite, serta Dart SDK `^3.13.2`. Lingkungan pengembangan yang dipakai untuk validasi terakhir: PHP 8.3.33, Composer 2.10.2, Node 22.23.2, npm 10.9.8, Flutter 3.47.2 / Dart 3.13.2, Gradle 9.3.1, AGP 9.1.0. Versi ini adalah catatan lingkungan yang diuji, bukan jaminan bahwa semua komputer sudah memasangnya.

## Mulai di lingkungan lokal

Untuk mesin pameran, ikuti [prosedur startup yang sudah diverifikasi](docs/final/OPERASI-DAN-PEMULIHAN.md). Untuk checkout pengembangan baru, gunakan database lokal baru yang kosong dan ikuti panduan berikut:

- [Setup backend Laravel](docs/SETUP_BACKEND.md)
- [Setup aplikasi Android Flutter](docs/SETUP_MOBILE.md)
- [Serah terima tim, batasan data, dan QA](docs/TEAM_HANDOFF.md)

Jangan menjalankan migrasi pada database berisi data kampus hanya untuk menyiapkan workstation. Skrip Composer `setup` menjalankan `migrate --force`; gunakan langkah manual dalam panduan backend. Jangan jalankan seeder tanpa review khusus: seeder UniPath menghasilkan fixture sintetis dan bukan data survei kampus.

## Validasi terakhir yang tercatat

Checkpoint aplikasi final mencatat 189 tes Flutter lulus dan 57 tes Laravel terfokus dengan 768 asersi. Bukti fisik dan gladi membuktikan jalur demo tertentu, termasuk riwayat #26 dan Pilot offline. Suite Laravel menyeluruh, kompatibilitas migrasi SQLite dan penerimaan Gemini live final memiliki batas yang dicatat di [QA final](docs/final/QA-DAN-KETERBATASAN.md).

## Kolaborasi dan keamanan

- Baca [AGENTS.md](AGENTS.md) sebelum mengubah perilaku atau skema.
- Periksa `git status` dan diff sebelum bekerja; jangan menimpa perubahan developer lain.
- Jangan commit `.env`, token, kunci signing, data pribadi, storage privat, log, dump database, atau artefak build.
- Gunakan akun dan database lokal yang terpisah. Jangan arahkan `.env` ke database operasional.
- Perubahan skema pada database berisi data memerlukan backup terverifikasi, baseline, review migrasi, dan persetujuan eksplisit.
- Laporan dan lampiran tetap privat; jangan membuat `storage:link` sebagai cara mengekspos berkas privat.
- Tidak ada lisensi proyek yang ditetapkan. Periksa lisensi dependency dan aset sebelum distribusi.
