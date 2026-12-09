# Serah terima tim dan batas verifikasi

> Catatan ini berasal dari checkpoint historis. Untuk status implementasi, operasi dan QA pameran terbaru, gunakan [serah terima final](final/HANDOVER.md).

Dokumen ini merangkum kode dan validasi yang tercatat pada branch `codex/unipath-checkpoint`. Saat handoff ini disusun, branch tersebut berada pada HEAD `82e768b029041f7e246bdb1899d8b973d58696cf` dan berisi lima checkpoint lokal; `main` serta `origin/main` tetap pada `a602c2bde88e3b440f362a033cc57ea5eaa4bdb3`. Ini tidak menyatakan bahwa branch sudah dipush atau data produksi lengkap. Source tersedia untuk backend Laravel, Admin Web, dan Flutter Android; tidak semua alur diuji end-to-end.

## Komponen dalam source

| Bagian | Implementasi source | Ketergantungan operasional |
|---|---|---|
| Auth | Sanctum untuk API mobile; session/CSRF untuk Admin Web | Akun aktif dengan role yang sesuai; tidak ada registrasi publik |
| Navigasi kampus | Bangunan/lokasi publik, Graph V2, denah privat, QR, pencarian | Koordinat terverifikasi, lantai/ruang, denah nyata, graf terukur dan publikasi admin |
| Pencarian terpadu | Endpoint lokasi publik dan endpoint kegiatan | Hasil hanya berasal dari sumber yang lolos filter visibilitas |
| Kegiatan dan kalender | Admin CRUD, API kegiatan terpublikasi, list/detail/kalender Flutter, poster privat | Kegiatan sungguhan yang sudah dipublikasikan |
| Pelaporan | API milik pelapor, lampiran privat, riwayat status, Admin review | Kategori aktif, akun berwenang, penanganan admin yang sesungguhnya |
| Classroom Finder | API availability berbasis jadwal, pengecualian, reservasi/penutupan | Jadwal valid dan cakupan waktu yang diverifikasi; hasil tanpa konflik bukan bukti ruang kosong secara fisik |
| Reservasi | Request API, daftar/detail/pembatalan sesuai status, keputusan Admin dan history | Ruang/policy/jam operasional yang sah, konflik dicek ulang, keputusan admin nyata |
| Notifikasi | Private per-user API, read state, integrasi transisi workflow | Dibuat oleh transisi laporan/reservasi nyata; tidak ada backfill historis |
| Profil/aktivitas | Data akun dan aktivitas akun yang login | API terautentikasi dan hanya data milik pengguna |

Kelayakan publik ditentukan oleh aturan server. Jangan menganggap file denah saja membuat lantai dapat dinavigasi, atau daftar jadwal kosong membuktikan semua kelas tersedia.

## Status data yang memerlukan operator kampus

Sebelum menjanjikan layanan publik, pihak FT UNP perlu menyediakan dan memverifikasi:

- Koordinat serta profil gedung yang disetujui untuk publikasi.
- Daftar lantai, ruangan, kode dan jenis yang benar.
- Denah nyata yang orientasi dan skalanya diketahui, serta izin penggunaan berkas.
- Titik graph, edge, jarak hasil pengukuran, koneksi antar lantai dan asosiasi tujuan ruang yang diverifikasi.
- Jadwal akademik dan pengecualian untuk periode yang jelas, beserta cakupan data. UI harus tetap menyebut ketersediaan berdasarkan jadwal.
- Kegiatan kampus nyata, waktu, lokasi, kategori, penyelenggara dan poster yang diizinkan.
- Pengelola/admin aktif yang disediakan melalui prosedur provisioning yang disetujui.
- Pengujian keputusan reservasi/penolakan, transisi laporan, unggahan privat dan notifikasi pada lingkungan terisolasi dengan pengguna yang berwenang.

Source telah berisi modul-modul tersebut, tetapi keadaan data pada suatu database harus diverifikasi terpisah melalui proses berizin. Tidak ada laporan, jadwal, kegiatan, reservasi, atau notifikasi yang boleh dibuat hanya untuk mengisi tampilan.

## Bukti pengujian yang tersedia dan batasnya

Hasil terakhir yang tercatat pada 1 Desember 2026:

- Backend: dependency Composer dari lockfile pernah dipasang; pemeriksaan sintaks PHP, route Laravel, kompilasi Blade, dan build asset Vite pernah lolos.
- Mobile: `flutter analyze --no-pub` lulus dan **57/57 tes Flutter** lulus.
- Android: APK debug berhasil dibuat di checkout sementara dari tree yang ekuivalen dengan commit `82e768b` (HEAD `2f1827c` ditambah tiga perbaikan tes yang kini berada di commit tersebut), memakai Flutter 3.47.2 / Dart 3.13.2, Gradle 9.3.1, dan AGP 9.1.0. APK sementara tidak dipasang ke perangkat saat validasi clean-checkout.
- Build/check pada komputer pengembangan bukan bukti bahwa setup bersih pada komputer lain sudah berhasil.
- Beberapa operasi tulis—pengajuan/cancel reservasi, keputusan admin, transisi laporan dan notifikasi yang timbul sesudahnya—tidak dianggap lulus E2E hanya karena source/test tersedia. Jangan membuat operasi nyata untuk demo QA tanpa persetujuan terpisah.
- Kondisi publik gedung, jadwal, kegiatan dan notifikasi dapat berubah. Verifikasi ulang dari akun/lingkungan berizin sebelum menyatakan status terkini.

## Disiplin database dan perubahan skema

1. Jangan memakai database bersama/operasional untuk setup, seed, widget test, atau percobaan.
2. Untuk local development, gunakan database baru dengan nama dan user terpisah; pastikan nilai `.env` sebelum perintah apa pun yang membuka DB.
3. `php artisan migrate` hanya untuk database lokal baru yang kosong. Jangan jalankan `composer run setup` karena ia memigrasikan otomatis.
4. Seeder `UniPathSimulationSeeder` memasukkan fixture sintetis dan berkas terkait; jangan jalankan pada data kampus operasional atau presentasikan hasilnya sebagai survei nyata.
5. Sebelum migrasi database berisi data: review migration source dan rollback, verifikasi host/port/schema serta identitas server, buat backup penuh di lokasi privat, validasi dump/checksum/ACL, catat count/fingerprint baseline, isolasi satu migration bila disetujui, lalu minta persetujuan eksplisit.
6. Setelah migrasi, cocokkan schema, foreign key, index, ledger dan baseline. Jika gagal sebagian, hentikan dan laporkan kondisi aktual; jangan jalankan rollback luas.
7. Migration yang sudah pernah diterapkan di satu database tidak boleh dijalankan ulang secara membabi buta pada database lain. Jangan memakai `migrate:fresh`, `migrate:refresh`, `migrate:reset`, atau `db:wipe` pada database berisi data.

## QA manual aman

Gunakan backend/database development terpisah dan akun yang memang disediakan untuk QA. GET Sanctum yang valid dapat memperbarui metadata `last_used_at`; hal itu berbeda dari perubahan record operasional. Jangan menguji dengan mengubah data.

### Tamu

- Buka Home, pencarian kampus, navigasi, kegiatan dan kalender.
- Pastikan hanya lokasi yang lolos aturan publikasi dan kegiatan terpublikasi yang tampil.
- Periksa empty state dan error jaringan secara terpisah.
- Pastikan layanan pribadi meminta login; jangan menganggap hasil gedung/ruang adalah bukti ketersediaan kelas.

### Mahasiswa/dosen yang berwenang

- Login melalui alur aplikasi yang normal; jangan berbagi token/kata sandi di tiket atau chat.
- Periksa profil, Laporan Saya, detail/riwayat milik sendiri, Reservasi Saya, detail historis, notifikasi dan pencarian ketersediaan.
- Periksa jadwal data-coverage warning serta keadaan tanpa reservasi/notifikasi.
- Uji form dan validasi tanpa submit. Jangan upload, submit, cancel, approve/reject, mark-as-read, mengubah jadwal, atau memicu status transisi pada data nyata tanpa persetujuan eksplisit.
- Pastikan logout menghapus tampilan/cached state pengguna sebelumnya.

### Admin

- Gunakan akun admin lokal yang disediakan secara aman; source tidak mendefinisikan kredensial default atau registrasi publik.
- Periksa daftar, detail, filter, validasi dan status readiness tanpa mengubah data bersama.
- Tindakan publikasi, aktivasi lantai, keputusan reservasi dan perubahan status laporan merupakan operasi tulis: lakukan hanya pada fixture lokal terisolasi atau setelah persetujuan khusus.

## Kolaborasi dua developer

- Developer mobile memiliki fokus pada Flutter, navigasi, state, API client, aksesibilitas dan build Android.
- Developer backend memiliki fokus pada Laravel, API, database, otorisasi dan Admin Web.
- Perubahan kontrak bersama harus ditinjau pada `docs/08-API-Specification.md` dan source aktual (route, request, response), lalu kedua sisi diperiksa bersama.
- Sebelum mulai: catat branch/HEAD, `git status`, file yang disentuh dan data/lingkungan yang akan dipakai. Setelahnya, review diff, test relevan, secret, dan status Git.
- Jangan stage seluruh repository secara membabi buta. Jangan commit `.env`, token, keystore, `local.properties`, storage, logs, cache, APK, SQL dump atau data privat.
- File `.agents/`, `skills-lock.json`, dan `design/references/` adalah material development/desain lokal yang bukan prasyarat aplikasi; jangan memasukkannya tanpa tinjauan dan alasan khusus.

## Pekerjaan lanjutan yang perlu keputusan tim

- Proses aman dan dapat diulang untuk provisioning admin awal pada database development baru.
- Proses pengadaan serta verifikasi data lapangan dan pemilik persetujuan publikasi gedung/denah.
- Cakupan/jadwal data resmi dan pernyataan layanan apa yang boleh disebut “tersedia”.
- Akun serta lingkungan terisolasi untuk uji tulis E2E tanpa memakai database operasional.
- Clean setup/build pada workstation kedua, termasuk dependency network, Android SDK/licenses, dan konfigurasi device.
- Release signing Android dan API HTTPS produksi sebelum distribusi release.
