# UniPath — Smart Campus Assistant

> **Find Your Way, Make Your Day.**

[![Project](https://img.shields.io/badge/project-UniPath-4F46E5)](#tentang-unipath) [![Version](https://img.shields.io/badge/document-v1.0-64748B)](#status-proyek) [![Status](https://img.shields.io/badge/implementation-planned-F59E0B)](#status-proyek) [![Platform](https://img.shields.io/badge/platform-Android%20%2B%20Web-6366F1)](#teknologi)

**Jenis proyek:** prototipe pendidikan / Smart Campus Assistant  
**Studi kasus:** Gedung Dekanat Lama (Lab. Terpadu), Fakultas Teknik, Universitas Negeri Padang — **denah dan data akademik simulasi**  
**Versi dokumen:** 1.0  
**Tanggal dokumen:** 21 November 2026  
**Target pengumpulan:** 5 Desember 2026  
**Tim:** 2 developer

> [!IMPORTANT]
> **Repository dan aplikasi masih dalam tahap perencanaan/implementasi.** README ini adalah *panduan setup yang direncanakan*, **bukan bukti bahwa kode, APK, API, migrasi, atau deployment sudah tersedia dan berhasil diuji**. Perintah yang memerlukan file seperti `artisan`, `pubspec.yaml`, atau migrations baru berlaku setelah aplikasi dibuat. Semua pengujian pada [Testing Documentation](docs/11-Testing-Documentation.md) masih **Not Run** sampai ada bukti eksekusi.

## Daftar isi

1. [Tentang UniPath](#tentang-unipath)
2. [Status proyek](#status-proyek)
3. [Fitur dan prioritas MVP](#fitur-dan-prioritas-mvp)
4. [Pengguna dan hak akses](#pengguna-dan-hak-akses)
5. [Teknologi](#teknologi)
6. [Arsitektur singkat](#arsitektur-singkat)
7. [Struktur repository](#struktur-repository)
8. [Prasyarat](#prasyarat)
9. [Setup Laravel dan database](#setup-laravel-dan-database)
10. [Setup Flutter Android](#setup-flutter-android)
11. [Integrasi REST API](#integrasi-rest-api)
12. [Menjalankan aplikasi](#menjalankan-aplikasi)
13. [Testing dan quality gates](#testing-dan-quality-gates)
14. [Kolaborasi dan kontribusi](#kolaborasi-dan-kontribusi)
15. [Dokumentasi proyek](#dokumentasi-proyek)
16. [Batasan dan keputusan terbuka](#batasan-dan-keputusan-terbuka)
17. [Roadmap dan deliverables](#roadmap-dan-deliverables)
18. [Lisensi dan atribusi](#lisensi-dan-atribusi)

---

## Tentang UniPath

**UniPath** adalah konsep aplikasi Android dan website administrasi untuk membantu civitas akademika menemukan lokasi, memeriksa dan memesan ruangan, serta melaporkan kerusakan fasilitas dalam satu sistem. Tiga modul inti saling terhubung:

- **Campus Navigation:** peta outdoor di sekitar gedung, denah 2D simulasi dua lantai, pencarian rute Dijkstra, titik awal melalui QR atau pilihan manual, dan navigasi lintas lantai.
- **Smart Room Finder & Scheduling:** informasi ruangan dan jadwal, pemeriksaan konflik jadwal ruangan/dosen/kelas, kebijakan ruangan, reservasi dan pembatalan.
- **Facility Reporting:** laporan kerusakan dengan foto, penanganan admin, privasi pelapor, serta pembaruan kondisi/penutupan ruangan yang memengaruhi ketersediaan reservasi.

Dashboard Laravel dipakai untuk mengelola data akademik simulasi, gedung, denah/graf, QR checkpoint, reservasi, laporan, serta statistik sesuai prioritas rilis. Aplikasi Flutter ditujukan bagi tamu, mahasiswa, dan dosen.

**Peringatan penggunaan:** seluruh denah, titik QR, data akademik, jadwal, dan identitas pada prototipe **dummy**. Informasi navigasi tidak boleh dianggap sebagai peta resmi atau panduan keselamatan gedung sebenarnya. Ketersediaan ruangan dihitung dari data jadwal/reservasi, bukan sensor kehadiran fisik.

## Status proyek

| Komponen | Status saat README dibuat |
|---|---|
| Requirement Gathering (12 tahap) | Selesai sebagai dokumen perencanaan |
| Requirement Baseline, BRD, PRD, SRS | Dokumen dirancang |
| Arsitektur, ERD, Use Case, Activity Diagram | Dokumen dirancang |
| API Contract, UI/UX Guidelines, Roadmap | Dokumen dirancang |
| Testing Documentation | Test plan tersedia; seluruh hasil **Not Run** |
| Source Flutter/Laravel, migrations, seeder, APK | **Belum diverifikasi terimplementasi** |
| Website admin online | Target rilis, **belum diverifikasi online** |

Perbarui tabel ini **hanya setelah ada commit, hasil uji, dan bukti rilis**. Jangan menampilkan badge CI/build passing jika pipeline belum ada.

## Fitur dan prioritas MVP

Prioritas mengikuti MoSCoW pada [Requirement Baseline](docs/00-Requirement-Baseline.md), [PRD](docs/02-PRD.md), dan [Roadmap](docs/10-Development-Roadmap.md).

| Prioritas | Cakupan |
|---|---|
| **Must Have** | Login mahasiswa/dosen/admin, Guest Mode; GPS outdoor, denah 2D dua lantai, Dijkstra, QR/manual positioning; Room Finder, validasi konflik, reservasi/pembatalan; laporan foto, alur penanganan admin, pembatasan ruangan; dashboard/admin map management; REST API, database dan keamanan dasar |
| **Should Have** | PDR eksperimental, map matching/rerouting, rekomendasi slot alternatif, jadwal pribadi, Schedule to Route, Smart QR kontekstual, notifikasi in-app, analitik dasar, dukungan laporan duplikat |
| **Could Have** | Tema dark/system, UI bilingual lengkap, kalender akademik lengkap, favorit, ekspor Excel/CSV, audit log, feedback/pesan laporan, pengumuman gedung, profil lengkap, onboarding, panduan/kontak |
| **Pending** | Universal Search lengkap dan halaman aktivitas terpadu (pencarian lokasi serta riwayat inti tetap mengikuti Must) |
| **Won't Have di MVP** | AI assistant, AR/IoT, iOS, integrasi/SSO akademik asli, pemetaan seluruh kampus, klaim akurasi PDR tervalidasi di lapangan |

Fitur Should/Could **tidak boleh memblokir** stabilitas tiga modul Must. PDR adalah eksperimen opsional, bukan satu-satunya cara navigasi indoor.

## Pengguna dan hak akses

| Peran | Akses utama |
|---|---|
| **Guest (tanpa login)** | Navigasi, pencarian lokasi publik, pemindaian QR checkpoint, informasi gedung published |
| **Mahasiswa / mahasiswa baru** | Navigasi, informasi ruangan/jadwal sesuai role, reservasi dan riwayat sendiri, laporan dan riwayat sendiri |
| **Dosen** | Navigasi, jadwal akademik dan reservasi, laporan fasilitas sesuai role |
| **Admin** | Website Laravel untuk pengelolaan akun, akademik, peta, ruang, reservasi, fasilitas, dan laporan |

Petugas sarana/prasarana **dirangkap Admin**; tidak ada akun petugas terpisah dalam baseline. Akun demo dibuat oleh admin/seeder: mahasiswa login dengan **NIM + password**, dosen **NIP + password**. Website admin memakai session. Tidak ada registrasi publik. Identitas pelapor hanya boleh dilihat pihak berwenang; ringkasan kerusakan tidak menampilkan data pelapor.

## Teknologi

**Versi berikut berasal dari informasi environment saat Requirement Gathering; belum diverifikasi terhadap komputer/repository terkini.**

| Lapisan | Stack / versi yang dilaporkan |
|---|---|
| Mobile | Flutter **3.47.2**, Dart **3.13.2**, Riverpod, feature-first + MVVM sederhana |
| Backend | Laravel **13.35.0**, PHP CLI **8.3.33**, modular monolith |
| Admin web | Laravel Blade, Tailwind CSS, Alpine.js |
| Database | MySQL **8.4.3** (`unipath_db`) |
| Local server | Laragon **8.7.0**, Apache **2.4.68** |
| API/auth | REST JSON `/api/v1`, Laravel Sanctum bearer token (mobile); session + CSRF (admin) |
| Peta/navigasi | OpenStreetMap + Flutter Map (outdoor), denah 2D (indoor), Dijkstra lokal, GPS, QR, PDR eksperimental |
| File | Laravel Storage untuk denah/foto; file privat dilayani melalui otorisasi |
| Dev/test | Git, GitHub, Composer, Node.js/npm, Android SDK, Postman, Laravel tests, Flutter tests |

Dependensi Flutter (`dio`, `flutter_map`, `mobile_scanner`, dll.) dan Laravel harus dipilih berdasarkan kebutuhan nyata serta diuji kompatibilitasnya. **Jangan menginstal seluruh daftar kandidat library sebelum digunakan**. Audit `pubspec.yaml`/lock, `composer.json`/lock, dan `package.json` dari proyek sebelumnya bila relevan.

## Arsitektur singkat

```mermaid
flowchart TB
    U[Guest / Mahasiswa / Dosen] --> F[Flutter Android]
    A[Admin] --> W[Laravel Blade Admin]
    F -->|REST JSON + Sanctum token| L[Laravel Modular Monolith]
    W -->|Session + CSRF| L
    L --> DB[(MySQL: unipath_db)]
    L --> ST[(Laravel Storage)]
    F --> N[Dijkstra / GPS / QR / PDR di perangkat]
```

**Laravel adalah sumber kebenaran** untuk akun, jadwal, status ruangan, reservasi, laporan, dan hak akses. **Flutter** menghitung rute dari graf published yang diterima API dan memproses sensor di perangkat. Aplikasi mobile **tidak terhubung langsung ke MySQL**. Rincian: [System Architecture](docs/04-System-Architecture.md).

## Struktur repository

Struktur **target** monorepo (bukan pernyataan bahwa seluruh direktori sudah tersedia):

```text
UniPath/
├── backend/                     # Laravel REST API + Blade admin
│   ├── app/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── tests/
│   ├── composer.json
│   └── .env.example             # template tanpa rahasia
├── mobile/                      # Flutter Android
│   ├── lib/
│   ├── assets/
│   ├── test/
│   └── pubspec.yaml
├── docs/
│   ├── 00-Requirement-Baseline.md
│   ├── 01-BRD.md
│   ├── 02-PRD.md
│   ├── 03-SRS.md
│   ├── 04-System-Architecture.md
│   ├── 05-Database-Design.md
│   ├── 06-Use-Case.md
│   ├── 07-Activity-Diagram.md
│   ├── 08-API-Specification.md
│   ├── 09-UI-UX-Guidelines.md
│   ├── 10-Development-Roadmap.md
│   └── 11-Testing-Documentation.md
├── design/
│   ├── references/
│   ├── branding/
│   ├── wireframes/
│   └── floor-plans/
├── .gitignore
└── README.md
```

Jika masih memakai nama dokumen asli versi `.md` dari pengumpulan, salin/rename ke path `docs/` **setelah memastikan tautan README cocok**. Komponen yang belum dibuat tidak perlu ditambahkan sebagai folder kosong tanpa alasan.

## Prasyarat

Sebelum menjalankan perintah:

1. **Git** dan akses ke repository UniPath.
2. **PHP 8.3.x** dan ekstensi yang dibutuhkan Laravel aktif; **Composer** terpasang.
3. **MySQL 8.4.x** aktif melalui Laragon atau instalasi setara; sebuah database bernama `unipath_db` dapat dibuat.
4. **Node.js + npm** untuk membangun aset Blade/Tailwind (jika Vite digunakan dalam proyek Laravel).
5. **Flutter + Dart SDK**, **Android SDK/Android Studio**, dan emulator/perangkat Android.
6. **Perangkat Android fisik** direkomendasikan untuk uji GPS, kamera QR, dan sensor gerak. Emulator tidak mewakili akurasi PDR fisik.
7. **Koneksi LAN** antara HP dan backend untuk demo lokal, atau backend HTTPS yang dapat diakses publik.

Cek environment:

```bash
php -v
composer --version
flutter --version
flutter doctor -v
node --version
npm --version
```

Jalankan `php artisan --version` dan `composer check-platform-reqs` **dari `backend/` setelah dependensi terpasang**. Samakan PHP yang dipakai terminal dengan PHP web server bila memakai Laragon/Apache. Detail versi aktual, ekstensi dan dependensi dicatat oleh kedua developer saat setup.

## Setup Laravel dan database

> Instruksi berikut adalah **prosedur target setelah `backend/` berisi proyek Laravel valid**, bukan log eksekusi yang telah berhasil.

### 1. Clone dan masuk backend

```bash
git clone <URL_REPOSITORY_GITHUB>
cd UniPath/backend
composer install
```

`<URL_REPOSITORY_GITHUB>` adalah placeholder; ganti dengan URL repository nyata setelah dibuat. **Jangan** menyalin tanda `<` dan `>` sebagai URL literal.

### 2. Buat file environment

**Windows PowerShell:**

```powershell
Copy-Item .env.example .env
```

**Linux/macOS/Git Bash:**

```bash
cp .env.example .env
```

Konfigurasi contoh lokal dalam `.env` (sesuaikan port, username, dan password yang benar pada lingkunganmu):

```dotenv
APP_NAME=UniPath
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=UTC

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=unipath_db
DB_USERNAME=<DB_USER_LOCAL>
DB_PASSWORD=<DB_PASSWORD_LOCAL>
```

**Catatan:** `APP_TIMEZONE` bergantung versi dan konfigurasi Laravel aktual; simpan waktu kejadian UTC dan gunakan `Asia/Jakarta` pada konversi serta jadwal akademik sesuai kontrak API. `APP_DEBUG=true` hanya untuk development. Jangan pernah commit `.env` atau credential nyata.

Buat database melalui MySQL/phpMyAdmin (jika belum ada):

```sql
CREATE DATABASE unipath_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Jangan menjalankan `CREATE DATABASE` berulang pada database yang sudah berisi data yang perlu dipertahankan.

### 3. Application key, asset build, dan Sanctum

```bash
php artisan key:generate
npm install
npm run build
```

Jika dependency Sanctum belum tercantum pada proyek, integrasikan **sesuai konfigurasi Laravel yang benar-benar digunakan** (misalnya melalui mekanisme `install:api` yang tersedia) dan pastikan tabel token serta middleware terkait sudah disiapkan. Jangan menjalankan installer berulang tanpa mengecek routes/migration existing.

### 4. Migration dan seeder

```bash
php artisan migrate
php artisan db:seed
```

Migration **baru bisa dijalankan setelah disusun dari** [ERD & Data Dictionary](docs/05-Database-Design.md). Seeder **baru bisa dijalankan setelah class seeder tersedia**. Target fixture simulasi:

| Entitas | Target |
|---|---:|
| Gedung | 1 |
| Lantai | 2 |
| Ruangan | 12 |
| Mahasiswa | 30 |
| Dosen | 5 |
| Admin | 1 |
| Histori demo | 3 bulan |

Tambahan: denah dummy, graf node–edge, QR, kelas/mata kuliah, jadwal, kondisi fasilitas, konflik reservasi, dan skenario laporan. **Tidak memakai identitas mahasiswa/dosen asli.** Buat username/password demo dari mekanisme yang aman dan bagikan secara privat kepada penguji; jangan menulis password seeder di README publik.

> [!CAUTION]
> `migrate:fresh`, `db:wipe`, dan seeding ulang dapat **menghapus data**. Gunakan hanya database demo/test yang sudah diidentifikasi dan dicadangkan. **Jangan** menjalankannya pada database produksi.

### 5. File storage

Foto bukti laporan/identitas pelapor harus dilindungi. **Jangan** menaruh foto bukti laporan pada disk `public` atau membuat URL `/storage/...` yang bisa dibuka tanpa login. Simpan path/metadata di DB dan layani file melalui controller/policy yang memverifikasi role atau ownership.

`php artisan storage:link` **bukan langkah wajib** untuk bukti laporan privat. Gunakan hanya jika ada aset nonprivat yang memang dirancang untuk dipublikasikan. Hak akses file dan persistence hosting wajib diuji sebelum rilis.

### 6. Jalankan backend dan website admin

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Dalam development, Laravel berada pada `http://127.0.0.1:8000`. URL dashboard admin, nama route dan halaman login **mengikuti implementasi**, tidak diasumsikan sudah tersedia. Jika memakai Laragon virtual host, gunakan host yang benar-benar dikonfigurasi. Untuk akses dari HP pada LAN, baca bagian [Integrasi REST API](#integrasi-rest-api).

## Setup Flutter Android

> Lakukan setelah `mobile/` berisi proyek Flutter yang sah dan file `pubspec.yaml` sudah tersedia.

```bash
cd mobile
flutter pub get
flutter analyze
flutter devices
flutter run
```

Library yang benar-benar digunakan dapat mencakup Riverpod, HTTP client (`dio`), Flutter Map, geolocator, pemindai QR, renderer SVG, image picker, dan secure storage. **Versi paket tidak dikunci dalam README**; gunakan manifest dan lockfile yang disetujui tim.

### Konfigurasi API base URL

Flutter perlu mengarah ke backend yang dapat dijangkau dari perangkat. Gunakan konfigurasi environment/build, bukan URL produksi yang ditanam langsung ke semua halaman. **Contoh rancangan**, perlu disesuaikan dengan kode Flutter yang dibuat:

```bash
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

`10.0.2.2` adalah host loopback khusus **Android Emulator** standar ketika backend berjalan di host. **HP fisik** harus memakai **IP LAN komputer backend** (misalnya `http://<IP_LAN_PC>:8000/api/v1`) dan Laravel perlu bind ke interface jaringan yang dapat diakses. Placeholder tidak boleh dipakai langsung.

Contoh server untuk **LAN tepercaya dan pengujian lokal saja**:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Batasi melalui firewall dan jangan mengekspos development server ke internet. Android mungkin memblokir HTTP cleartext: untuk produksi gunakan **HTTPS**; untuk pengujian HTTP LAN saja, konfigurasi kebijakan jaringan Android secara minimal, hanya pada debug build/host yang diperlukan, dan jangan mengizinkan cleartext global pada rilis.

### Izin perangkat dan navigasi

Rencanakan izin sesuai fitur aktif: **lokasi saat navigasi**, **kamera untuk scan QR**, **kamera/galeri saat membuat laporan**, dan sensor gerak untuk estimasi indoor. Ajukan izin pada konteks fitur, beri penjelasan yang jelas, dan tampilkan fallback saat ditolak. **Background location tidak termasuk kebutuhan MVP.**

Navigasi tetap harus dapat berjalan melalui **QR/manual + Dijkstra** apabila PDR gagal atau tidak diimplementasikan. PDR tidak boleh diklaim akurat tanpa uji lapangan.

### Build APK (setelah aplikasi siap)

```bash
flutter build apk --release --dart-define=API_BASE_URL=https://<DOMAIN_BACKEND>/api/v1
```

Perintah tersebut adalah contoh prosedur release. Ganti domain placeholder dengan alamat HTTPS yang benar dan pastikan setup signing, konfigurasi build, API, permission, dan release test telah dilakukan. Hasil APK **belum tersedia hanya karena perintah tercantum di README**.

## Integrasi REST API

Acuan wajib: [API Specification](docs/08-API-Specification.md). Kontrak versi 1.0 dirancang dengan konvensi:

- Prefix `/api/v1`, HTTP JSON, atribut `snake_case`.
- ID internal BIGINT direpresentasikan **sebagai string** dalam JSON.
- Tanggal waktu kejadian menggunakan ISO 8601 **UTC**; jadwal mingguan memakai konteks `Asia/Jakarta` (WIB).
- Klien mengirim `Authorization: Bearer <TOKEN>` untuk endpoint privat; Laravel memvalidasi token, role, dan ownership di server.
- Status umum: `200/201` berhasil, `401` tidak terautentikasi, `403` tidak berhak, `404` tidak ditemukan/tidak diungkap, `422` validasi gagal, `409` konflik jadwal/status, `429` pembatasan request, `500` kesalahan server tanpa stack trace publik.
- Response envelope `success`, `message`, `data` dan kode/objek error sesuai kontrak; list memakai `meta`/`links` untuk pagination.
- Foto laporan menggunakan `multipart/form-data` dan endpoint akses **privat**; tidak ada URL langsung ke storage publik untuk bukti.

**Endpoint inti yang direncanakan (belum otomatis ada):**

| Method | Path | Akses | Tujuan |
|---|---|---|---|
| POST | `/api/v1/auth/login` | Publik (kredensial) | Token login mahasiswa/dosen |
| GET | `/api/v1/auth/me` | Login | Profil autentikasi dasar |
| POST | `/api/v1/auth/logout` | Login | Revoke token |
| GET | `/api/v1/buildings` | Guest+ | Gedung published |
| GET | `/api/v1/buildings/{id}/graph` | Guest+ | Graf navigasi published |
| GET | `/api/v1/qr/{code}` | Guest+ | Posisi QR checkpoint valid |
| GET | `/api/v1/rooms` | Login | Daftar ruangan dan kondisi |
| GET | `/api/v1/rooms/{id}/availability` | Login | Ketersediaan menurut waktu |
| POST | `/api/v1/reservations` | Mahasiswa/dosen | Buat reservasi |
| GET | `/api/v1/reservations` | Mahasiswa/dosen | Riwayat milik sendiri |
| POST | `/api/v1/reservations/{id}/cancel` | Owner/admin sesuai boundary | Batalkan reservasi |
| POST | `/api/v1/reports` | Mahasiswa/dosen | Laporan foto |
| GET | `/api/v1/reports` | Login, terfilter | Daftar laporan sesuai role |
| GET | `/api/v1/reports/{id}/attachments/{attachment_id}` | Terotorisasi | Akses bukti privat |

**Admin Blade** menggunakan session/CSRF dalam aplikasi Laravel yang sama; rute web admin dan rute REST administrasi mengikuti [spesifikasi API](docs/08-API-Specification.md). Jangan menganggap endpoint admin dapat dipanggil oleh Guest.

**Reservasi atomik:** Laravel memvalidasi seluruh konflik (ruangan/dosen/kelas, kapasitas, room policy, jadwal, closure) **di dalam transaksi dan setelah locking yang tepat**. Jika POST timeout, klien **tidak boleh mengirim ulang secara buta**; rekonsiliasi berdasarkan status permintaan/reservasi sebagaimana kontrak API, lalu retry hanya bila aman. Detail teknis: [System Architecture](docs/04-System-Architecture.md), [ERD](docs/05-Database-Design.md), [API](docs/08-API-Specification.md).

### Checklist integrasi paralel

1. Kedua developer menyepakati fixture contoh request/response dan error **sebelum** membangun layar/API terkait.
2. Developer Laravel menyediakan endpoint + seeder + contoh respons + test kasus negatif.
3. Developer Flutter membuat model/HTTP client dari DTO; **jangan** mengambil langsung nama field DB yang tidak ada dalam API.
4. Uji slice end-to-end: login → navigasi → Room Finder → reservasi → laporan → verifikasi admin → status ruangan.
5. Perubahan payload atau enum dikomunikasikan melalui pull request, versi kontrak, dan test, bukan secara lisan saja.

## Menjalankan aplikasi

**Saat implementasi sudah tersedia:**

| Komponen | Direktori | Perintah/aksi |
|---|---|---|
| MySQL | Laragon/server lokal | Aktifkan layanan database |
| Laravel API + admin | `backend/` | `php artisan serve` atau virtual host Laragon |
| Flutter Android | `mobile/` | `flutter run --dart-define=API_BASE_URL=<URL_API_DAPAT_DIAKSES>` |
| Pengingat terjadwal (jika Should diimplementasikan) | `backend/` | Konfigurasi Laravel Scheduler sesuai environment |
| Demo LAN | PC dan HP | Uji koneksi fisik + firewall + IP yang benar |
| Demo online (preferred) | Hosting HTTPS | Deploy Laravel, MySQL, storage privat, pengujian ulang |

Pastikan alamat API benar untuk **browser laptop**, **emulator**, atau **HP fisik**. `localhost` di HP mengarah ke HP, bukan server Laravel di laptop. **Website online dan APK online belum boleh diklaim tersedia** sebelum URL/artefak berhasil diuji.

## Testing dan quality gates

Seluruh test case pada [Testing Documentation](docs/11-Testing-Documentation.md) saat dokumen dibuat berstatus **Not Run**. Target metode: manual/ujian perangkat Android, Postman, automated Laravel feature tests, Flutter unit/widget tests, integrasi dan UAT internal.

**Perintah kandidat setelah kode dan test tersedia:**

```bash
# backend/
php artisan test

# mobile/
flutter analyze
flutter test
```

Kriteria rilis minimum:

- [ ] Ketiga modul Must dapat dilalui end-to-end menggunakan data dari backend yang sama.
- [ ] Dijkstra benar untuk graf contoh, termasuk lintas lantai/edge nonaktif; QR invalid tidak mengganti posisi valid.
- [ ] Dua reservasi yang bentrok dan masuk serentak **tidak keduanya berhasil**; rollback tidak menyisakan data parsial.
- [ ] Guest atau akun lain tidak dapat membaca data privat, riwayat orang lain, atau foto laporan.
- [ ] Laporan baru tidak otomatis menutup ruangan; admin memverifikasi sebelum menetapkan closure.
- [ ] Upload file divalidasi; error jaringan/HTTP dan izin perangkat ditangani jelas.
- [ ] Admin tidak dapat menerbitkan graf yang tidak valid; API publik tidak menampilkan draft.
- [ ] APK bisa diinstal dan demo berjalan tanpa crash pada perangkat target.
- [ ] URL HTTPS online teruji **atau** fallback LAN berfungsi saat demo.
- [ ] Status uji Pass/Fail/Blocked/Deferred, bug log, commit, serta bukti uji dicatat secara faktual.

Jangan mengubah status test dari `Not Run` menjadi `Pass` tanpa hasil eksekusi; jangan klaim performa/akurasi dengan angka yang belum diukur.

## Kolaborasi dan kontribusi

Tim terdiri dari **dua developer** dengan pembagian **hybrid**:

| Developer 1 | Developer 2 | Bersama |
|---|---|---|
| Flutter, UI/UX, peta, GPS, QR, Dijkstra, integrasi mobile dan build APK | Laravel, database/seeder, auth/API, Smart Scheduling, Facility Reporting, admin web, deployment | Kontrak API, PR/code review, integration testing, dokumentasi, debugging, demo |

Alur Git disarankan:

```bash
git checkout main
git pull origin main
git checkout -b feature/<nama-fitur>
# implementasi dan test lokal
git add <file-yang-relevan>
git commit -m "feat: <deskripsi-singkat>"
git push -u origin feature/<nama-fitur>
```

Buat pull request ke `main`, lakukan review silang, dan pastikan perubahan API tidak melanggar kontrak bersama. Hindari commit `backend/.env`, password, access token, private key, file pengguna, log sensitif, dan build output besar. Pastikan `.gitignore` Flutter, Laravel, dan file sistem sudah benar **sebelum push pertama**.

**AI coding tools** boleh digunakan untuk coding, debugging, testing, dan dokumentasi, tetapi semua kode wajib diperiksa. Tugas tidak dianggap selesai jika hanya UI mockup, tanpa API, database, verifikasi akses, dan pengujian. Hindari perubahan dependensi besar atau penambahan fitur di luar baseline.

## Dokumentasi proyek

| Dokumen | Lokasi target | Fungsi |
|---|---|---|
| Requirement Baseline | [`docs/00-Requirement-Baseline.md`](docs/00-Requirement-Baseline.md) | Keputusan final 12 tahap |
| BRD | [`docs/01-BRD.md`](docs/01-BRD.md) | Masalah, stakeholder, tujuan bisnis |
| PRD | [`docs/02-PRD.md`](docs/02-PRD.md) | Fitur, user stories, MoSCoW |
| SRS | [`docs/03-SRS.md`](docs/03-SRS.md) | Functional/non-functional requirements |
| System Architecture | [`docs/04-System-Architecture.md`](docs/04-System-Architecture.md) | Modul, data flow, keamanan, deployment |
| ERD & Data Dictionary | [`docs/05-Database-Design.md`](docs/05-Database-Design.md) | Entitas, tipe data, constraint, seeder |
| Use Case | [`docs/06-Use-Case.md`](docs/06-Use-Case.md) | Aktor dan interaksi |
| Activity Diagram | [`docs/07-Activity-Diagram.md`](docs/07-Activity-Diagram.md) | Alur aktivitas dan error |
| API Specification | [`docs/08-API-Specification.md`](docs/08-API-Specification.md) | Kontrak REST Flutter–Laravel |
| UI/UX Guidelines | [`docs/09-UI-UX-Guidelines.md`](docs/09-UI-UX-Guidelines.md) | Token Indigo–Manrope, komponen dan UX |
| Development Roadmap | [`docs/10-Development-Roadmap.md`](docs/10-Development-Roadmap.md) | Backlog, timeline, milestone |
| Testing Documentation | [`docs/11-Testing-Documentation.md`](docs/11-Testing-Documentation.md) | Test plan, cases, evidence, release gate |

Urutan sumber utama: Requirement Baseline → BRD → PRD → SRS; dokumen turunan tidak boleh mengubah aturan bisnis tanpa keputusan tercatat. **Tautan relatif bekerja setelah dokumen disalin ke path yang ditentukan**.

## Batasan dan keputusan terbuka

**Batasan yang telah disepakati:**

- Denah dua lantai, node, QR, akun, jadwal, dan data laporan adalah **simulasi**, bukan data FT UNP yang divalidasi.
- GPS outdoor dibatasi pada area sekitar gedung; penyedia routing/tile harus memenuhi kebijakan penggunaan dan atribusi.
- PDR/auto-rerouting bersifat **Should Have eksperimental**, tanpa klaim akurasi di lingkungan nyata.
- Reservasi menampilkan ketersediaan berbasis data, bukan keberadaan orang nyata di ruangan.
- Tidak menyimpan histori koordinat perjalanan pengguna di server.
- Admin web online adalah **target**, sedangkan fallback LAN tetap disiapkan.
- Fitur Could dan Pending tidak wajib untuk penerimaan MVP.

**Keputusan implementasi yang masih perlu dikunci saat tiket terkait dikerjakan:**

| Topik | Status |
|---|---|
| Skala/dimensi denah dummy dan fixture graf | Belum diputuskan pada implementasi |
| Penyedia tile/routing outdoor dan atribusi | Belum dipilih final |
| Batas reservasi, jam operasional dan room policy detail | Konfigurabel; nilai konkret belum final |
| Mekanisme locking/retry/idempotency konkret | Harus diuji terhadap MySQL dan API |
| Batas ukuran/format foto serta private disk | Belum dikunci |
| Reservasi existing terdampak penutupan/perubahan jadwal | Tidak dibatalkan otomatis; prosedur perlu ditetapkan |
| Hosting online, domain, HTTPS, storage persisten, backup | Belum diverifikasi |
| Prioritas Universal Search penuh/Activity terpadu | Pending setelah Must stabil |
| Logo akhir dan token visual | Konsep disepakati; aset final dan kontras belum divalidasi |

Jika ada perubahan, sinkronkan **Requirement Baseline, SRS, API Specification, test cases, dan README** melalui pull request. Jangan menambahkan fitur hanya agar teknologi terlihat lebih canggih.

## Roadmap dan deliverables

**Target deadline: 5 Desember 2026**. [Roadmap lengkap](docs/10-Development-Roadmap.md) berisi backlog harian dan exit criteria.

| Milestone rencana | Tanggal |
|---|---|
| Foundation Ready | 22 November 2026 |
| Navigation Ready | 25 November 2026 |
| Scheduling Ready | 27 November 2026 |
| Reporting Ready | 29 November 2026 |
| Feature Freeze | 1 Desember 2026 |
| Release Candidate | 3 Desember 2026 |
| Final Submission | 5 Desember 2026 |

**Deliverables yang ditargetkan:** APK Android, source Flutter, source Laravel, MySQL migrations & seeder, repository GitHub, dokumentasi proyek, serta website admin online bila deployment berhasil. Presentasi dosen membagi penjelasan **fitur** dan **teknologi**; keduanya harus mampu memahami hasil implementasi yang dibantu AI.

## Lisensi dan atribusi

Belum ada lisensi open-source yang ditetapkan. **Jangan menambahkan badge atau pernyataan lisensi MIT/Apache tanpa keputusan tim.** Saat menggunakan peta, ikon, font, atau aset pihak ketiga, patuhi lisensi dan atribusi masing-masing. OpenStreetMap dan tile provider memiliki ketentuan yang perlu diperiksa sebelum publikasi. Denah dummy dan identitas sampel tidak boleh dipresentasikan sebagai data resmi kampus.

---

**Prinsip pengembangan:** Functional First · No Overengineering · No AI Slop · User-Centered Design · Maintainable Code · Security & Privacy.  
**Status README:** dokumentasi rencana awal — perbarui setelah implementasi dan test benar-benar terjadi.
