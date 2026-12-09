# Daftar Periksa QA Demonstrasi UniPath

> Checklist di bawah merekam QA 1 Desember. Untuk pameran gunakan [runbook final](final/RUNBOOK-PAMERAN.md), [startup USB 18083](final/OPERASI-DAN-PEMULIHAN.md) dan [bukti final](final/QA-DAN-KETERBATASAN.md).

Gunakan daftar ini sebelum dan selama demonstrasi. Catatan status di bawah merujuk pada bukti yang tersedia sampai 1 Desember 2026, bukan hasil pemeriksaan langsung baru. Periksa ulang informasi yang dapat berubah saat presentasi.

## Arti status

- **PASS (LULUS)** — ada bukti pemeriksaan sebelumnya untuk ruang lingkup yang disebut.
- **NOT YET VERIFIED (BELUM TERVERIFIKASI)** — source atau UI tersedia, tetapi pemeriksaan yang diperlukan belum dibuktikan.
- **BLOCKED BY REAL DATA (TERBATAS DATA KAMPUS NYATA)** — alur UI tersedia, namun data nyata yang diperlukan belum tersedia/terverifikasi untuk demo bermakna.
- Kotak kosong adalah tugas pemeriksa untuk sesi demonstrasi saat ini; jangan mencentangnya hanya karena source tersedia.

## Bukti yang sudah tercatat

- [x] **PASS — Flutter:** `flutter analyze --no-pub` lulus dan 57/57 tes Flutter lulus pada pemeriksaan sebelumnya.
- [x] **PASS — Android:** build debug pernah dibuat dan aplikasi pernah dipasang/dijalankan pada RMX2001.
- [x] **PASS — Alur baca-saja mahasiswa/dosen:** daftar/detail/riwayat laporan milik akun, pencarian kelas dan peringatan cakupan, daftar/detail reservasi historis, navigasi kalender bulan/tanggal, profil/aktivitas, serta daftar/jumlah notifikasi pernah diperiksa pada perangkat atau melalui API sebagaimana tercatat di serah terima.
- [x] **PASS — Kode backend:** PHP, route, Blade dan Vite pernah lolos pemeriksaan.
- [ ] **NOT YET VERIFIED — Admin browser:** belum ada bukti pada arsip 1 Desember; pascareboot 389 dan gladi 390 kemudian membuktikan sesi independen.
- [ ] **NOT YET VERIFIED — Alur tulis end-to-end:** pengiriman laporan, unggah foto, keputusan reservasi dan notifikasi yang timbul dari transisi belum diuji lengkap. Integrasi reservasi #26 kemudian lulus pada Prompt 385; cakupan unggah media fisik akhir tetap terbatas.

## Sebelum presentasi

- [ ] Konfirmasi branch/build yang akan didemonstrasikan dan pastikan APK berasal dari source yang telah ditinjau.
- [ ] Pastikan backend lokal berjalan pada host dan port yang benar.
- [ ] Pastikan perangkat diotorisasi dan gunakan gateway loopback serta reverse 18083 sesuai [operasi final](final/OPERASI-DAN-PEMULIHAN.md).
- [ ] Pastikan `API_BASE_URL` build debug sesuai target perangkat; jangan gunakan `10.0.2.2` pada ponsel fisik.
- [ ] Siapkan akun mahasiswa/dosen dan akun Admin yang disediakan resmi. Jangan menaruh kredensial di catatan bersama atau chat.
- [ ] Minta pemilik akun masuk sendiri pada perangkat. Jangan gunakan akun orang lain.
- [ ] Tutup notifikasi sistem yang dapat menampilkan data pribadi; jangan membersihkan atau menandai notifikasi UniPath sebagai dibaca untuk membuat layar kosong.
- [ ] Siapkan narasi untuk empty state kegiatan, navigasi dan notifikasi. Jangan membuat data agar tampilan terlihat penuh.
- [ ] Siapkan rekaman layar tanpa nama, detail laporan, identitas pemohon, token, atau lampiran privat.

## Alur mahasiswa/dosen

- [ ] **Tamu — Beranda/Jelajah:** tampilkan layanan publik tanpa mengklaim hasil lokasi yang belum tersedia.
- [ ] **Tamu — Pencarian Kampus:** jalankan pencarian dan bedakan hasil kosong dari error koneksi.
- [ ] **Tamu — Kegiatan Kampus:** alihkan Daftar/Kalender, pilih tanggal. **BLOCKED BY REAL DATA:** belum ada kegiatan terbit pada pemeriksaan terakhir; tanpa penanda atau detail nyata yang dapat ditampilkan.
- [ ] **Login:** buka alur login normal dan biarkan pemegang akun memasukkan kredensial langsung di perangkat.
- [ ] **Navigasi:** **BLOCKED BY REAL DATA:** belum ada gedung publik dengan koordinat/data navigasi terverifikasi pada pemeriksaan terakhir. Jangan menyebut rute lapangan telah akurat.
- [ ] **Cari Kelas Kosong:** lakukan pencarian GET yang valid. **BLOCKED BY REAL DATA:** cakupan jadwal belum diverifikasi; sampaikan batasnya dan hindari klaim ruang kosong secara fisik.
- [ ] **Reservasi Ruangan:** lihat Reservasi Saya dan detail hanya milik akun yang login, jika ada. Gunakan riwayat #26 sebagai contoh alur persetujuan yang dibuktikan pada Prompt 385. Form boleh ditampilkan tanpa mengirim pengajuan.
- [ ] **Pelaporan Kampus:** lihat laporan sendiri, detail dan timeline. Jangan membuat laporan atau mengunggah berkas.
- [ ] **Notifikasi:** tampilkan jumlah/daftar aktual dan tunjukkan persetujuan #26. Pertahankan status belum dibaca.
- [ ] **Profil/Aktivitas:** tunjukkan data akun dan aktivitas yang benar-benar dikembalikan untuk akun tersebut.
- [ ] Pastikan tidak ada aksi kirim, pembatalan, perubahan status, upload, atau tandai-dibaca yang dijalankan.

## Alur Admin Web

- [ ] Minta Admin masuk melalui form resmi di `http://UniPath.test/backend/public/admin`.
- [ ] Dashboard: cek label metrik dan tautan; bandingkan dengan status yang benar-benar terlihat pada sistem saat sesi.
- [ ] Pelaporan Kampus: buka daftar dan gunakan filter baca-saja; lindungi informasi pribadi.
- [ ] Reservasi Ruangan: buka daftar dan filter baca-saja; hindari keputusan atau pembatalan.
- [ ] Jadwal Ruangan: gunakan filter gedung/ruang/hari/waktu; jangan hapus atau mengedit jadwal.
- [ ] Kegiatan Kampus: periksa daftar/filter; jangan membuat atau menerbitkan kegiatan.
- [ ] Gedung: periksa status draf/publikasi, koordinat dan kesiapan; jangan mengubah verifikasi, aktivasi, Graph V2, atau publikasi.
- [ ] Pertahankan operasi baca-saja. Semua pengiriman form atau tindakan tulis memerlukan persetujuan terpisah untuk data dan lingkungan yang disiapkan.

### Ukuran browser

- [ ] **1440 px:** sidebar, dashboard, daftar dan filter tidak terpotong.
- [ ] **1024 px:** hierarki konten dan kartu tetap terbaca dengan sidebar.
- [ ] **768 px:** menu tablet, filter, scroll serta tombol aksi dapat digunakan.
- [ ] **390 px:** tidak ada overflow horizontal; input, teks, fokus, dan target sentuh tetap jelas.
- [ ] Periksa urutan keyboard, fokus, label form, judul halaman, badge status dan paginasi.
- [ ] Jangan simpan atau membagikan screenshot yang memuat informasi kampus privat.

Bukti gladi mencakup sesi Admin terautentikasi. Matriks empat ukuran di atas tetap merupakan daftar pemeriksaan tambahan.

## Batas tindakan tulis

Jangan melakukan tindakan berikut sebagai bagian demonstrasi baca-saja:

- Membuat/mengubah/menghapus data gedung, lantai, ruang, jadwal, kegiatan, laporan, atau reservasi.
- Mengunggah lampiran, poster, atau denah.
- Mengaktifkan lantai atau menerbitkan gedung/kegiatan.
- Mengubah status laporan, memutuskan reservasi, atau membatalkan pengajuan.
- Menandai satu atau semua notifikasi dibaca.

Tindakan tersebut memerlukan persetujuan terpisah dan lingkungan/data yang memang disiapkan untuk pengujian.

## Troubleshooting singkat

- **API tidak tersambung:** periksa Laravel, gateway 18083, dan mapping USB dari panduan final. Endpoint emulator berlaku untuk development.
- **401:** sesi login tidak ada/kedaluwarsa; masuk kembali melalui layar normal.
- **403:** akun tidak memiliki role atau izin yang dibutuhkan.
- **Daftar kosong:** cocokkan dengan status data nyata; jangan isi data palsu.
- **Admin gagal login:** gunakan prosedur provisioning akun yang disetujui. Source tidak menyediakan kredensial Admin bawaan.
- **HTTPS:** konfigurasi HTTP hanya untuk debug lokal; release harus menggunakan HTTPS.

Lihat [Panduan demonstrasi](DEMO_GUIDE.md), [Setup backend](SETUP_BACKEND.md), [Setup mobile](SETUP_MOBILE.md), dan [Serah terima tim](TEAM_HANDOFF.md) untuk penjelasan lengkap.
