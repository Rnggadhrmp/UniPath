# Setup backend Laravel

> Untuk instalasi pameran yang sudah berisi data, gunakan [startup dan pemulihan final](final/OPERASI-DAN-PEMULIHAN.md). Langkah pada halaman ini hanya untuk development baru.

Panduan ini untuk workstation lokal dan **database lokal baru yang kosong**. Jangan menyalin kredensial atau mengarahkan konfigurasi ke database operasional.

## Prasyarat

Manifest saat ini meminta PHP `^8.3` dan Laravel `^13.0`; versi paket persis dikunci di `composer.lock`. Lingkungan yang terakhir dipakai untuk pemeriksaan source adalah PHP 8.3.33 dan Composer 2.10.2. Backend menggunakan Node/npm untuk build Admin Web; lingkungan validasi memakai Node 22.23.2 dan npm 10.9.8.

Ekstensi PHP yang diperlukan mencakup driver PDO untuk database yang dipilih. Pemeriksaan lingkungan terakhir memiliki `pdo_mysql` dan `pdo_sqlite`. Lingkungan database pengembangan yang digunakan sebelumnya adalah MySQL 8.4.3; versi server tidak dipatok oleh manifest aplikasi. Untuk memakai MySQL, sediakan server lokal dan database kosong khusus UniPath. Konfigurasi Laravel juga memiliki driver SQLite; `backend/.env.example` saat ini memilih SQLite. Migrasi database kosong dengan SQLite tidak divalidasi ulang dalam panduan ini; MySQL lokal tersendiri lebih dekat dengan lingkungan pengembangan yang pernah digunakan.

## Instalasi dependency dan konfigurasi

Di PowerShell:

```powershell
Set-Location D:\laragon\www\UniPath\backend
composer install
npm ci
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
npm run build
```

Jangan menjalankan `composer run setup` pada database yang sudah ada. Script itu memasang dependency, membuat `.env` bila belum ada, membuat APP_KEY, lalu menjalankan `php artisan migrate --force` dan build asset. Jangan mengedit atau menyalin `.env` operasional. File `.env` lokal harus tetap di luar Git.

Edit `.env` lokal untuk menetapkan `APP_URL` dan koneksi database baru. Pilihan dari `.env.example` adalah SQLite. Untuk MySQL, gunakan nama database lokal yang baru, host lokal, user berhak minimum, dan kata sandi milik workstation:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost/UniPath/backend/public
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=unipath_local
DB_USERNAME=<user_database_lokal>
DB_PASSWORD=<kata_sandi_lokal>
```

Buat `unipath_local` sendiri di server MySQL lokal dan berikan akses hanya pada database tersebut. Jangan gunakan nama/akun database operasional. Jangan menaruh nilai rahasia dalam dokumentasi, terminal bersama, Git, atau tiket.

Default `.env.example` juga menggunakan penyimpanan session, cache, dan queue berbasis database. Migration awal mencakup tabel pendukung tersebut. Sesuaikan konfigurasi hanya untuk workstation lokal dan jangan mengubah konfigurasi server bersama tanpa review.

## Skema lokal baru

Migration source berada di `database/migrations/`. Setelah memeriksa kembali `DB_DATABASE`, pastikan target benar-benar database baru dan kosong, lalu jalankan:

```powershell
php artisan migrate:status
php artisan migrate
```

Kedua perintah tersebut menghubungi database yang dipilih pada `.env`. Jalankan hanya setelah memastikan target adalah database development baru; jangan jalankan terhadap database yang berisi data untuk sekadar melihat status.

Repository memiliki `DatabaseSeeder` yang memanggil `UniPathSimulationSeeder`. Seeder itu secara eksplisit membuat fixture sintetis untuk pengguna, jadwal, gedung, ruang, rute, laporan, dan berkas privat; ia bukan data FT UNP hasil survei dan bukan kebutuhan setup. **Jangan jalankan `db:seed` atau seeder itu pada database operasional.** Untuk pengembangan yang memerlukan akun awal, ikuti prosedur provisioning lokal yang disetujui tim. Migration saja tidak menyediakan akun login.

Pada database yang sudah berisi data, jangan menjalankan migration secara buta. Periksa identitas server/database dan migration ledger, review `up()` serta `down()`, siapkan backup penuh yang keterbacaan, checksum, dan ACL-nya telah diverifikasi, catat baseline data, lalu minta persetujuan sebelum perubahan skema. Migration yang tercatat pada database lain tidak berarti target ini sudah atau belum menjalankannya. Hindari `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`, dan seeder pada database berisi data.

## Menjalankan backend dan Admin Web

Pada Laragon dengan repository di `D:\laragon\www\UniPath`, Apache dapat menyajikan folder `backend/public`. URL lokal yang digunakan pengembangan adalah:

- Admin login: `http://localhost/UniPath/backend/public/admin/login`
- Health route: `http://localhost/UniPath/backend/public/up`
- API publik kegiatan: `http://localhost/UniPath/backend/public/api/v1/events`

Route Admin yang dilindungi berada di bawah `/admin` dan memerlukan sesi web, CSRF, serta akun `admin` aktif. Login mobile menerima mahasiswa/dosen aktif; tidak ada registrasi publik. Source tidak menyediakan akun admin default atau alur provisioning akun pertama yang aman dan mandiri. Siapkan akun melalui prosedur lokal yang disetujui, jangan menebak kredensial atau menggunakan data contoh.

Untuk menjalankan server Artisan sebagai alternatif lokal, gunakan terminal terpisah:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Base URL API pada konfigurasi ini menjadi `http://127.0.0.1:8000/api/v1`. Server tersebut hanya untuk development lokal.

## File dan penyimpanan privat

`config/filesystems.php` menetapkan disk `local` di `storage/app/private`. Lampiran laporan, poster kegiatan dan denah dikelola melalui backend; route aplikasi mengalirkan berkas setelah pemeriksaan akses/status. Jangan menyalin berkas privat ke `public/`, jangan membuka direktori storage melalui Apache, dan jangan membuat `storage:link` untuk mengekspos berkas privat. `storage:link` hanya relevan bila ada kebutuhan terpisah untuk aset yang memang dirancang publik.

Pastikan proses PHP dapat menulis ke direktori `storage/` dan `bootstrap/cache/` pada instalasi lokal. Jangan mengubah ACL global atau mengendurkan izin pada folder yang tidak terkait.

## Route dan autentikasi penting

Route didefinisikan di `routes/api.php` dan `routes/web.php`.

- API mobile: `/api/v1/auth/login`, `/api/v1/auth/me`, `/api/v1/auth/logout`; API terproteksi memakai Sanctum, `account.active`, dan role `student`/`lecturer`.
- Data publik dibatasi oleh controller ke kegiatan terpublikasi serta gedung/lokasi/navigasi yang memenuhi aturan publikasi.
- Laporan, reservasi, ketersediaan kelas dan notifikasi menggunakan otorisasi sesuai pengguna/peran; GET terlindungi memerlukan token yang sah.
- Admin Web login memakai session Laravel di `/admin/login`; area internal memakai `auth:web` dan `admin.web` serta CSRF untuk permintaan mutasi.
- Lampiran laporan dan gambar denah bukan URL storage publik. Poster kegiatan memiliki route publik khusus yang memeriksa publikasi kegiatan.

Daftar route yang aktif dapat diperiksa setelah dependency dan konfigurasi lokal tersedia:

```powershell
php artisan route:list
```

Perintah itu memuat konfigurasi Laravel lokal. Jangan sertakan output yang mengandung data sensitif saat membagikannya.

## Batas setup

Setup di atas tidak memasukkan gedung, lantai, ruang, jadwal, kegiatan, laporan, reservasi, notifikasi, QR, atau akun. Fitur yang membutuhkan data tersebut akan menampilkan keadaan kosong atau meminta autentikasi sampai data yang sah tersedia.
