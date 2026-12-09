# Panduan Demonstrasi Proyek UniPath

> **Pameran 18 Desember 2026:** gunakan [runbook pameran final](final/RUNBOOK-PAMERAN.md) dan [startup USB 18083](final/OPERASI-DAN-PEMULIHAN.md). Urutan di bawah merupakan panduan umum dan sebagian berasal dari fase pengembangan awal.

Panduan ini membantu tim memperlihatkan implementasi UniPath secara jelas tanpa mengubah data operasional. Isinya merujuk pada source dan hasil pemeriksaan yang tercatat hingga 1 Desember 2026. Kondisi data kampus dapat berubah; periksa ulang keadaan kosong atau status sebelum presentasi.

## Ringkasan sistem

UniPath adalah aplikasi Smart Campus untuk Fakultas Teknik, Universitas Negeri Padang. Sistem terdiri atas API, Student Web dan Admin Web Laravel serta Flutter Android Standard. Pilot menjadi cadangan navigasi lokal satu lantai. Backend menjadi sumber kebenaran autentikasi, hak akses, jadwal, reservasi, pelaporan dan publikasi data navigasi.

Komponen yang tersedia dalam kode sumber:

- Navigasi gedung dan denah 2D berbasis Graph V2, lokasi QR, serta pencarian kampus terpadu.
- Kegiatan kampus dan kalender dari kegiatan yang dipublikasikan.
- Pelaporan fasilitas, daftar dan riwayat laporan milik akun, serta tindak lanjut Admin.
- Pencarian kelas berdasarkan jadwal dan data konflik yang tercatat.
- Pengajuan reservasi ruang dan keputusan Admin.
- Notifikasi dalam aplikasi dari transisi laporan atau reservasi.
- Profil dan aktivitas akun mahasiswa/dosen.
- Admin Web untuk gedung, ruang, lantai, denah, jadwal, kegiatan, laporan, reservasi dan checkpoint.

### Teknologi utama

- Backend: PHP `^8.3`, Laravel `^13`, API JSON, Sanctum, Blade, dan aset Admin yang dibangun dengan Vite/Tailwind.
- Mobile: Flutter untuk Android, Dart SDK `^3.13.2`, Riverpod, dan penyimpanan token aman pada perangkat.
- Database: skema relasional melalui Laravel migrations; lingkungan pengembangan yang tercatat menggunakan MySQL. Jangan arahkan demonstrasi ke database operasional.
- Pengembangan lokal: Laragon/Apache untuk backend dan emulator Android atau perangkat fisik melalui ADB. Build release memerlukan HTTPS; HTTP hanya untuk konfigurasi debug lokal.

Source yang tersedia tidak berarti setiap alur tulis telah diuji menyeluruh atau semua data kampus telah dipublikasikan. Gunakan [daftar kesiapan QA](QA_DEMO_CHECKLIST.md) sebagai status bukti demonstrasi.

## Peran dan akses

| Peran | Akses demonstrasi | Batas penting |
|---|---|---|
| Tamu | Beranda, Jelajah, pencarian kampus, navigasi publik, kegiatan publik | Gedung harus memenuhi aturan publikasi; kegiatan harus berstatus terbit. Data publik terverifikasi saat ini belum tersedia untuk beberapa modul. |
| Mahasiswa/dosen | Setelah login dengan akun aktif: laporan sendiri, pencarian kelas, reservasi sendiri, notifikasi, profil dan aktivitas | Data yang terlihat harus berasal dari akun yang login. Login memakai akun yang telah disediakan; tidak ada registrasi publik. |
| Admin | Setelah login Admin Web: dashboard, daftar dan detail yang diizinkan, filter serta pengelolaan modul | Route internal dilindungi sesi web dan middleware Admin. Aksi perubahan memakai validasi, CSRF dan otorisasi server. |

Jangan menampilkan kata sandi, token, lampiran privat, atau identitas pemohon pada rekaman layar bersama. Admin Web dapat memuat identitas dan isi laporan yang bersifat privat.

## Urutan demonstrasi aplikasi Android

Gunakan perangkat Android dan build yang telah disiapkan tim. Untuk alur mahasiswa/dosen, minta pemegang akun masuk sendiri di perangkat. Jangan meminta atau menampilkan kredensial di chat, slide, atau rekaman.

Aplikasi umum memakai flavor `standard` (`id.ac.unp.unipath`) dengan entrypoint `lib/main.dart`; perintah build dan run lengkap ada di [Setup aplikasi Android](SETUP_MOBILE.md). Pilot navigasi satu lantai memakai flavor `pilot` (`id.ac.unp.unipath.pilot`) dan merupakan instalasi terpisah untuk uji internal. Pilot meminta PNG dari galeri, menyimpan anotasi hanya selama sesi layar, dan menampilkan biaya sebagai jumlah sambungan konseptual, bukan meter. Denah dan rute pilot belum diverifikasi sebagai kondisi gedung FT UNP.

### 1. Beranda sebagai tamu

1. Tampilkan beranda dan pintasan layanan.
2. Buka **Pencarian Kampus**. Jelaskan bahwa hasil berasal dari endpoint publik yang menerapkan aturan visibilitas server.
3. Buka **Navigasi Kampus** melalui Jelajah. Pada pemeriksaan terakhir, belum ada gedung publik dengan koordinat dan data navigasi terverifikasi; keadaan kosong bukan gangguan koneksi.
4. Buka **Kegiatan Kampus**, alihkan tampilan daftar dan kalender, lalu pilih bulan/tanggal. Belum ada kegiatan kampus yang dipublikasikan; karena itu belum ada penanda hari atau detail kegiatan nyata untuk ditampilkan.

Jangan mengisi kekosongan dengan gedung, ruang, poster, tanggal, atau saran pencarian yang dibuat untuk presentasi.

### 2. Login dan beranda akun

1. Dari layanan yang memerlukan akun, tunjukkan alur menuju layar login.
2. Pemegang akun mahasiswa/dosen yang berwenang memasukkan kredensial langsung pada ponsel.
3. Setelah berhasil, tunjukkan beranda akun, profil, aktivitas terbaru milik akun, dan lonceng notifikasi jika aman ditampilkan.

Jangan memakai akun orang lain atau membagikan token. GET API Sanctum yang terautentikasi dapat memperbarui metadata `last_used_at`; permintaan baca tidak dengan sendirinya berarti laporan atau reservasi baru dibuat.

### 3. Classroom Finder dan reservasi

1. Buka **Cari Kelas Kosong**, atur tanggal dan waktu yang valid, lalu jalankan pencarian baca-saja.
2. Tunjukkan penjelasan cakupan jadwal yang belum terverifikasi. Tidak adanya bentrok tercatat bukan bukti ruangan secara fisik kosong.
3. Buka **Reservasi Ruangan** dan tampilkan daftar serta detail hanya jika data itu memang milik akun yang masuk.
4. Bila formulir pengajuan ditampilkan, batasi demonstrasi pada pemeriksaan antarmuka dan validasi tanpa menekan kirim.

Jangan mengajukan, membatalkan, menyetujui, atau menolak reservasi selama demonstrasi baca-saja. Pengajuan dari Student Web dan Android masuk berstatus Diajukan. Admin meninjau sebelum menyetujui atau menolak. Mahasiswa dapat membatalkan pengajuan miliknya saat masih Diajukan. Untuk demo tulis yang diotorisasi, gunakan fixture terisolasi dan tunjukkan keputusan Admin, status pemilik, serta notifikasi.

### 4. Pelaporan, notifikasi, dan profil

1. Buka **Pelaporan Kampus** dan tampilkan hanya **Laporan Saya**, detail, serta riwayat milik akun yang login.
2. Lampiran historis yang tidak dapat ditampilkan harus memakai pesan fallback yang tersedia; jangan mengganti atau mengunggah ulang berkas untuk demonstrasi.
3. Buka **Notifikasi**. Pada pemeriksaan sebelumnya endpoint daftar dan jumlah belum dibaca merespons berhasil, sementara notifikasi belum dihasilkan oleh transisi nyata. Tampilkan isi aktual saat demonstrasi; bila kosong, jelaskan keadaan kosong tersebut.
4. Tunjukkan alasan penolakan atau catatan penyelesaian hanya melalui kolom pelapor yang disediakan di Android. Catatan internal Admin tetap privat.
5. Buka **Profil** dan **Aktivitas Saya** untuk memperlihatkan identitas dan aktivitas yang benar-benar dikembalikan bagi akun itu.

Jangan mengirim laporan, mengunggah foto, mengubah status, menandai notifikasi dibaca, atau memakai isi akun privat sebagai materi publik tanpa izin pemilik.

## Urutan demonstrasi Admin Web

Masuk menggunakan akun Admin yang telah disediakan melalui prosedur resmi. URL lokal yang digunakan untuk demonstrasi adalah `http://UniPath.test/backend/public/admin`; bila diarahkan ke login, gunakan form login normal. Jangan menebak kredensial atau melewati autentikasi.

Urutan baca-saja yang disarankan:

1. **Ringkasan** — jelaskan kartu tindak lanjut berdasarkan status laporan/reservasi tersimpan dan bagian publikasi kegiatan yang terpisah.
2. **Pelaporan Kampus** — buka daftar, periksa filter dan halaman kosong/hasil; hindari menampilkan identitas atau isi privat pada layar bersama.
3. **Reservasi Ruangan** — periksa daftar, filter status/ruang/gedung/tanggal, waktu WIB dan detail bila aman.
4. **Jadwal Ruangan** — tunjukkan filter gedung/ruang/hari/waktu, paginasi dan keadaan kosong.
5. **Kegiatan Kampus** — periksa daftar dan filter status. Jangan membuat kegiatan atau mengubah publikasi.
6. **Gedung** — tunjukkan inventaris dan status kesiapan yang tersimpan. Draf, koordinat belum terverifikasi, atau peta yang belum lengkap harus tetap disebut sesuai statusnya.

Navigasi daftar, pencarian dan filter adalah interaksi baca-saja. Hindari mengirim form atau menekan aksi berikut tanpa persetujuan terpisah dan lingkungan/data yang memang disiapkan untuk uji tulis:

- Membuat, mengedit, atau menghapus gedung, lantai, ruang, jadwal, kegiatan, laporan, atau reservasi.
- Mengubah status laporan; menyetujui/menolak reservasi; atau mengubah status publikasi kegiatan/gedung.
- Mengaktifkan lantai, menyimpan perubahan Graph V2, mengunggah denah/poster/lampiran, atau menghapus jadwal.
- Menandai notifikasi sebagai dibaca atau menjalankan tindakan lain yang mengubah state akun.

## Pemeriksaan browser responsif Admin

Login Admin sintetis dalam browser dan sesi independen dengan mahasiswa diperiksa pada reboot dan gladi. Daftar ukuran berikut dapat dipakai untuk pemeriksaan tambahan; hasil gladi tidak mencakup seluruh kombinasi viewport. Jangan simpan screenshot berisi nama pelapor, isi laporan, atau detail reservasi privat ke repository atau materi publik.

| Lebar | Periksa |
|---:|---|
| 1440 px | Sidebar, hierarki dashboard, kartu ringkasan, daftar dan filter. |
| 1024 px | Ruang konten setelah sidebar, pembungkusan kartu, keterbacaan daftar. |
| 768 px | Perilaku menu tablet, lebar filter, tombol aksi, dan scroll halaman. |
| 390 px | Menu seluler, tidak ada overflow horizontal, input dan tombol mudah disentuh, detail teks dapat dibaca. |

Pada tiap ukuran, periksa fokus keyboard, label input, judul semantik, penanda status yang tidak bergantung pada warna, filter setelah submit, serta navigasi kembali. Jangan menjalankan aksi konfirmasi destruktif.

## Cara menjelaskan keterbatasan data

- **Navigasi:** source Graph V2 tersedia, tetapi tanpa gedung/lantai/denah/graf nyata yang diverifikasi, jangan menjanjikan rute kampus yang akurat atau publik.
- **Kegiatan:** terdapat acara terpublikasi pada dataset pameran. Periksa tanggal dan posisi acara pada periode mendatang atau lampau.
- **Cari kelas:** hasil berbasis jadwal yang tercatat. Cakupan belum diverifikasi sehingga tidak ada klaim bahwa kelas pasti kosong.
- **Reservasi:** #26 adalah contoh sintetis yang telah diverifikasi dari pengajuan Android hingga keputusan Admin dan pembacaan hasil pada Student Web. Gunakan riwayat yang sudah disetujui.
- **Notifikasi:** keputusan #26 terbukti muncul pada Android dan Student Web. Pertahankan status belum dibaca saat peragaan baca-saja.
- **Admin Web:** browser terautentikasi dan alur demo terkait telah diperiksa. Batas cakupan tercatat pada [QA final](final/QA-DAN-KETERBATASAN.md).

Gunakan bahasa yang lugas: tunjukkan apa yang berjalan, sebutkan data yang belum tersedia, dan jelaskan tindakan nyata yang diperlukan sebelum layanan publik dijanjikan.

## Troubleshooting koneksi lokal

Rujuk [Setup backend](SETUP_BACKEND.md) dan [Setup mobile](SETUP_MOBILE.md) untuk langkah workstation lengkap. Periksa URL sesuai jenis perangkat:

- Android Emulator: `http://10.0.2.2/UniPath/backend/public/api/v1`.
- Android Standard untuk pameran: gunakan APK arsip, gateway loopback dan ADB reverse pada port 18083 dari [prosedur final](final/OPERASI-DAN-PEMULIHAN.md).

- Admin pada Laragon host: `http://UniPath.test/backend/public/admin`.

Jika terjadi error koneksi, cek status Apache/Laragon, URL API yang dikompilasi, koneksi USB dan hasil `adb reverse`. `10.0.2.2` hanya untuk emulator. HTTP cleartext hanya disiapkan untuk debug lokal; release mensyaratkan HTTPS. Respons 401 berarti sesi/token perlu login normal; 403 berarti role/otorisasi tidak mengizinkan akses. Empty state harus dibedakan dari error jaringan.

Jangan arahkan aplikasi ke database operasional, jalankan migration/seeder untuk menyiapkan demo, menonaktifkan otorisasi, atau mengekspos server development ke internet.
