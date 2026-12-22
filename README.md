# UniPath — Your Campus Journey

Panduan kampus Fakultas Teknik Universitas Negeri Padang untuk Web dan Android. Temukan ruangan, ikuti petunjuk arah, dan pantau pengajuan layanan kampus dari satu akun.

[Pratinjau Android](#pratinjau-android-v4) · [Instalasi Web](#menjalankan-web-di-laptop-baru) · [Jalankan Android](#menjalankan-android) · [Panduan pameran](docs/final/PANDUAN-DEMO-UNIPATH.md) · [Arsitektur](docs/final/ARSITEKTUR-DAN-FITUR.md)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/preview/home-dark.png">
  <img src="docs/preview/home-light.png" width="100%" alt="Beranda UniPath Web dengan pencarian lokasi dan ilustrasi kampus FT UNP">
</picture>

[Beranda terang](docs/preview/home-light.png) · [Beranda gelap](docs/preview/home-dark.png)

## Pratinjau Android V4

**Menuju Laboratorium Multimedia FTK61.** Cari tujuan di Campus Explorer atau tanyakan lokasinya kepada Asisten Kampus. Buka detail ruangan untuk memulai simulasi berbasis foto.

| Jelajahi kampus | Tanya Asisten | Ikuti petunjuk | Tiba di FTK61 |
|:---:|:---:|:---:|:---:|
| <img src="backend/public/branding/android-showcase/explorer-light.webp" width="185" alt="Campus Explorer"> | <img src="backend/public/branding/android-showcase/assistant-dark.webp" width="185" alt="Asisten Kampus AI"> | <img src="backend/public/branding/android-showcase/stairs-light.webp" width="185" alt="Petunjuk arah di tangga"> | <img src="backend/public/branding/android-showcase/arrival-dark.webp" width="185" alt="Akhir simulasi di pintu laboratorium"> |

<details>
<summary><strong>Lihat layanan mahasiswa di Android</strong></summary>

| Cari ruang | Reservasi | Agenda kampus | Lost & Found |
|:---:|:---:|:---:|:---:|
| <img src="backend/public/branding/android-showcase/finder-light.webp" width="185" alt="Pencarian ruang kelas"> | <img src="backend/public/branding/android-showcase/reservation-dark.webp" width="185" alt="Reservasi ruangan"> | <img src="backend/public/branding/android-showcase/agenda-light.webp" width="185" alt="Kegiatan kampus"> | <img src="backend/public/branding/android-showcase/lost-dark.webp" width="185" alt="Barang hilang dan temuan"> |

</details>

## Layanan kampus

| Layanan | Yang bisa dilakukan |
|---|---|
| Campus Explorer | Cari gedung dan ruangan, buka foto, lalu periksa lantai, kapasitas, dan fasilitas. |
| Navigasi Android | Pilih titik awal secara manual atau pindai QR. Ikuti rute Dijkstra pada denah 2D atau coba simulasi AR berbasis foto menuju Laboratorium Multimedia FTK61. |
| Cari Ruang dan Reservasi | Tentukan tanggal, waktu WIB, kapasitas, dan gedung. Ajukan reservasi dan pantau keputusan melalui riwayat. |
| Agenda Kampus | Jelajahi acara, daftar jika tersedia, dan lihat kalender Android. Mahasiswa dapat mengajukan kegiatan melalui Web untuk ditinjau admin. |
| Lost & Found | Laporkan barang hilang atau temuan dengan hingga tiga foto, telusuri laporan terbit, dan ajukan klaim. Admin memilih foto yang boleh tampil ke publik. |
| Pelaporan fasilitas | Laporkan masalah di lokasi tertentu dan ikuti perkembangan penanganannya. |
| Asisten Kampus AI | Tanyakan lokasi atau agenda di Web dan Android. Asisten mencari jawaban secara lokal terlebih dahulu. Google Gemini hanya digunakan bila diperlukan dan izin pengguna masih berlaku. |
| Akun dan notifikasi | Kelola profil, buka riwayat pribadi, dan lihat perubahan status. Pemulihan akun mahasiswa menggunakan kode sekali pakai dari petugas. |

**Batas penggunaan.** Ketersediaan ruang mengikuti jadwal yang tercatat. Simulasi AR menggunakan delapan foto dan tidak melacak posisi fisik. Denah dan rute demonstrasi bersifat konseptual.

## Menjalankan Web di laptop baru

Gunakan PHP 8.3 yang kompatibel dengan Laravel 13, Composer, MySQL 8.4, Node.js dan npm. Contoh berikut menggunakan PowerShell dari direktori utama proyek.

```powershell
Set-Location backend
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
npm ci
npm run build
```

Jika Composer tidak menemukan `composer.json`, pastikan direktori aktif berisi **`artisan` dan `composer.json`**. Buat kunci dengan `php artisan key:generate` hanya untuk instalasi baru yang belum memiliki `APP_KEY`.

### Pilih satu cara menyiapkan database

**Instalasi kosong.** Buat database MySQL lokal baru, misalnya `unipath_db`. Di `backend/.env`, ubah koneksi bawaan SQLite menjadi `DB_CONNECTION=mysql`. Sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`. Jalankan `php artisan config:clear`, lalu `php artisan migrate` pada database kosong. Migrasi membuat struktur tabel. Akun dan data pameran perlu disiapkan terpisah.

**Paket pameran.** Salinan GitHub tidak menyertakan isi MySQL, akun, atau penyimpanan privat. Jika menerima paket transfer resmi, ekstrak di luar direktori publik dan ikuti `BACA-DULU.txt`. Impor `pameran.sql` hanya jika database tujuan belum ada. Salin aset pendukung, arahkan konfigurasi ke `unipath_exhibition`, lalu ikuti petunjuk pembuatan akun lokal. Jangan menjalankan reset atau seeder pada hasil impor.

Tombol **Coba Akun Demo** memerlukan lingkungan pameran yang diaktifkan secara khusus. Impor SQL saja tidak mengaktifkannya. Mesin pameran memakai MySQL terisolasi pada port `33511`. Pertahankan port MySQL proyek lain.

### Periksa koneksi dan jalankan server

```powershell
php artisan config:clear
php artisan migrate:status
php artisan serve
```

Buka [Beranda](http://127.0.0.1:8000/), [Masuk Mahasiswa](http://127.0.0.1:8000/masuk), atau [Masuk Admin](http://127.0.0.1:8000/admin/login). Jika server memakai port lain, ikuti alamat yang tercetak di terminal.

## Menjalankan Android

Gunakan Flutter dengan Dart SDK yang memenuhi `^3.13.2`. Buka terminal kedua dari direktori utama proyek. Untuk emulator Android dengan server Laravel di port 8000, jalankan perintah berikut.

```powershell
Set-Location mobile
flutter pub get
flutter devices
flutter run --flavor standard -t lib/main.dart --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

**HP pameran dengan Standard terpasang.** Aktifkan Apache, MySQL pameran, dan gateway USB sesuai [panduan demo](docs/final/PANDUAN-DEMO-UNIPATH.md). Hubungkan HP, izinkan debugging USB, lalu jalankan perintah berikut jika ADB tersedia di PATH.

```powershell
adb devices -l
adb -d reverse tcp:18083 tcp:18083
adb -d shell am start -n id.ac.unp.unipath/.MainActivity
```

Port `18083` melayani API Android. Port `18084` digunakan untuk pratinjau Web di Chrome HP. Mode pameran USB hanya tersedia pada build debug.

**Pilot** merupakan aplikasi terpisah untuk navigasi offline satu lantai. Untuk membuka kembali graf tersimpan, pilih berkas PNG denah asli dengan sidik SHA-256 yang cocok. PNG tersebut disediakan terpisah. Pertahankan data aplikasi Pilot saat memperbarui Standard.

## Pengujian

Gunakan lingkungan pengujian terisolasi. Jalankan dari direktori utama proyek.

```powershell
Set-Location backend
php artisan test
Set-Location ../mobile
flutter analyze
flutter test
```

Regresi terakhir yang tercatat sebelum pembaruan README mencakup **410 tes Laravel dengan 6.960 asersi** dan **294 tes Flutter**. Angka tersebut berasal dari pengujian lokal sebelumnya. Kesiapan demonstrasi lokal tidak menjamin kesiapan distribusi produksi.

## Dokumentasi pengembang

- [Backend Laravel dan Admin Web](docs/SETUP_BACKEND.md)
- [Flutter Standard dan Pilot](docs/SETUP_MOBILE.md)
- [Kontrak API](docs/08-API-Specification.md)
- [Operasi dan pemulihan](docs/final/OPERASI-DAN-PEMULIHAN.md)
- [Serah terima proyek](docs/final/HANDOVER.md)

## Kolaborasi dan keamanan

- Baca [AGENTS.md](AGENTS.md) sebelum mengubah perilaku atau skema.
- Periksa `git status` dan diff sebelum bekerja; jangan menimpa perubahan developer lain.
- Jangan commit `.env`, token, kunci signing, data pribadi, storage privat, log, dump database, atau artefak build.
- Gunakan akun dan database lokal yang terpisah. Jangan arahkan `.env` ke database operasional.
- Perubahan skema pada database berisi data memerlukan backup terverifikasi, baseline, review migrasi, dan persetujuan eksplisit.
- Laporan dan lampiran tetap privat; jangan membuat `storage:link` sebagai cara mengekspos berkas privat.
- Tidak ada lisensi proyek yang ditetapkan. Periksa lisensi dependency dan aset sebelum distribusi.
