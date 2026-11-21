# UniPath — Requirement Baseline v1.0

**Produk:** UniPath — Smart Campus Assistant  
**Tagline:** Find Your Way, Make Your Day  
**Tanggal baseline:** 21 November 2026  
**Deadline:** 5 Desember 2026  
**Status:** Requirement gathering 12/12 selesai; implementasi belum dinyatakan selesai.  
**Tim:** 2 developer, 4–5 jam per orang per hari, pengalaman intermediate.

## 0. Cara menggunakan dokumen

Dokumen ini adalah sumber acuan kebutuhan produk, bukan laporan hasil implementasi. Keputusan terbaru tahap 1–12 menggantikan rancangan awal dalam `UniPath_Rangkuman_Proyek.md` dan `Diskusi_Proyek_UniPath_2D.md` apabila bertentangan (misalnya platform web-only, lokasi gedung, survei dan autentikasi). Product Scope memuat keseluruhan kebutuhan yang disepakati; MVP Scope menentukan prioritas pengerjaan. Usulan teknis yang belum diputuskan ditandai sebagai usulan atau pending. Jangan mengklaim fitur selesai sebelum diuji. Perubahan baseline harus dicatat beserta alasan dan dampaknya.

## 1. Konsep dan tujuan produk (Final)

UniPath merupakan prototipe Smart Campus Assistant bertema pendidikan yang mengintegrasikan navigasi kampus, pencarian dan penjadwalan ruangan, serta pelaporan fasilitas. Target: bermanfaat, unik, mudah digunakan, visual matang dan memiliki nilai teknologi yang dapat dijelaskan kepada dosen.

- Campus Navigation: GPS outdoor, denah indoor 2D, graf Dijkstra, QR checkpoint, posisi manual dan PDR eksperimental.
- Smart Room Finder & Scheduling: informasi ketersediaan berdasarkan jadwal, reservasi dan kondisi operasional; membantu mencari kelas pengganti tanpa bentrok.
- Facility Reporting: laporan kerusakan, verifikasi, penanganan, pembaruan kondisi fasilitas dan dampak terhadap reservasi.
- Platform: aplikasi Flutter bagi pengguna; website Laravel bagi admin; satu backend REST API dan database MySQL.
- Studi kasus: Gedung Dekanat Lama (Lab. Terpadu), Fakultas Teknik UNP. Data dan denah simulasi, bukan representasi terverifikasi kondisi gedung.

## 2. Pengguna dan hak akses (Final)

| Aktor | Autentikasi | Hak akses |
|---|---|---|
| Pengunjung umum | Tanpa login | Navigasi, pencarian lokasi, scan QR dan informasi gedung publik |
| Mahasiswa (termasuk mahasiswa baru) | NIM + password | Navigasi, jadwal pribadi, room finder, reservasi sesuai kebijakan, laporan, riwayat sendiri, favorit dan notifikasi |
| Dosen | NIP + password | Layanan akademik dan fasilitas sebagaimana mahasiswa, jadwal berdasarkan identitas dosen |
| Admin | Session web | Pengelolaan sistem, akun, akademik, peta, reservasi, laporan, statistik dan konfigurasi |

Petugas sarana prasarana dirangkap admin; tidak ada role petugas terpisah. Single Admin berarti satu jenis role admin. Akun dummy dibuat melalui admin/seeder; tidak ada registrasi mandiri, verifikasi email atau SSO kampus pada MVP. Identitas pelapor privat, hanya admin dan pelapor sendiri dapat mengakses identitas terkait laporan. Pembatasan hak akses wajib diterapkan server-side, bukan hanya menyembunyikan menu.

## 3. Ruang lingkup pemetaan (Final)

- Satu gedung, dua lantai, 12 ruangan dummy dan area sekitar gedung; arsitektur data mendukung banyak gedung.
- Hybrid mapping: OpenStreetMap + Flutter Map untuk outdoor; denah 2D sendiri untuk indoor, minimalis (nama ruangan, pintu, koridor, tangga, lift).
- Jenis lokasi: tangga, ruang kelas, laboratorium, ruang dosen, lift, pintu masuk/keluar dan ruang administrasi.
- Denah dummy; tidak melakukan survei langsung. Skala dan dimensi ilustratif harus konsisten untuk pengujian jarak. Jangan mengarahkan orang ke rute nyata berdasarkan denah simulasi.
- Admin Level 2: tambah gedung, koordinat GPS, lantai, unggah denah, skala, ruangan; klik denah untuk membuat node, hubungkan edge melalui formulir.
- Publikasi: draft → validasi kelengkapan dan keterhubungan graf → publikasi oleh admin. QR pada pintu masuk, tangga, lift dan persimpangan strategis.
- Lokasi umum untuk laporan (misalnya koridor/toilet) dapat dimodelkan melalui node/lokasi fasilitas tanpa harus mengubah daftar 12 ruangan akademik.

## 4. Navigasi dan positioning (Final)

- Hybrid GPS outdoor dan PDR indoor eksperimental. Posisi awal melalui GPS, QR atau pilihan manual.
- Transisi outdoor–indoor semiotomatis: kedekatan dengan gedung memicu konfirmasi masuk, atau scan QR; jangan menyimpulkan lantai dari GPS.
- Perpindahan lantai dikonfirmasi manual. Graf memiliki edge lintas lantai untuk tangga/lift.
- Dijkstra dengan bobot jarak nonnegatif, mencari jalur terpendek; jalur nonaktif tidak digunakan. Flutter menghitung rute setelah menerima graf dari API.
- Petunjuk: garis rute, teks, panah dan estimasi jarak. Peta fullscreen, marker posisi estimasi.
- PDR: deteksi langkah, estimasi panjang langkah dan arah, integrasi perpindahan, map matching; QR/manual untuk koreksi. Rerouting otomatis berdasarkan estimasi setelah penyimpangan yang cukup, bukan setiap noise sensor. Ambang dan kalibrasi belum ditentukan.
- Online sebagai mode produk; tidak ada persyaratan offline penuh. Posisi GPS/PDR sementara di perangkat selama sesi, tidak disimpan sebagai riwayat koordinat server.
- QR tidak perlu dipindai terus-menerus; cukup untuk menentukan atau mengoreksi posisi. Jika PDR tidak stabil, navigasi QR/manual tetap berfungsi.
- Penyedia rute outdoor dan mekanisme tile/atribusi OSM perlu ditetapkan pada desain teknis; OSM sendiri bukan layanan routing.
- PDR bukan sistem lokasi presisi yang tervalidasi. Uji hanya di lingkungan demonstrasi dengan ukuran diketahui.

## 5. Smart Room Finder & Scheduling (Final)

Tujuan: menampilkan ketersediaan, jadwal, kondisi, ruang belajar dan membantu pencarian kelas pengganti. Data jadwal dummy dikelola admin secara manual. Tipe utama: kelas dan laboratorium. Tampilan daftar dan peta. Detail: nama, gedung, lantai, status, jadwal, kondisi, foto, kapasitas.

### Aturan reservasi

- Mahasiswa dan dosen dapat melakukan reservasi otomatis jika kebijakan ruangan mengizinkan. Kebijakan per ruangan, termasuk pembatasan laboratorium.
- Tujuan: kelas pengganti, belajar kelompok, rapat dan kegiatan akademik.
- Data reservasi: mata kuliah, nama/identitas dosen, kelas, jumlah mahasiswa, tanggal, waktu, tujuan. Atribut akademik disesuaikan dengan tujuan penggunaan; relasi ID dipakai untuk validasi.
- Validasi: bentrok ruangan, dosen dan kelas jika relevan; kapasitas, jam operasional, penutupan, kebijakan dan batas pengguna.
- Rekomendasi alternatif otomatis: waktu dan/atau ruangan lain yang memenuhi semua aturan; bukan AI.
- Pembatalan oleh pemilik atau admin; perubahan status/jadwal menghasilkan notifikasi bagi pihak terdampak.
- Batas reservasi dapat diatur admin (jumlah aktif, durasi, horizon pemesanan); nilai default belum final. Contoh terdahulu: 2 aktif, 180 menit, 7 hari, hanya usulan.
- Status operasional disimpan; ketersediaan untuk waktu tertentu dihitung dari jadwal, reservasi dan penutupan. Tidak mengklaim keberadaan fisik penghuni tanpa sensor.
- Interval dianggap bentrok jika `existing_start < requested_end AND existing_end > requested_start`. Slot yang bersentuhan pada batas waktu tidak bentrok kecuali kebijakan menentukan buffer.
- Backend adalah otoritas reservasi. Gunakan transaksi, locking atas sumber daya relevan (ruangan/dosen/kelas) dan pemeriksaan ulang sebelum commit agar tidak terjadi double booking, termasuk perubahan jadwal oleh admin.
- Jadwal mingguan berlaku dalam periode akademik; pengecualian tanggal menangani pembatalan/perubahan. Detail aturan pemindahan kelas dan dampak penutupan terhadap reservasi aktif perlu ditetapkan pada SRS.

## 6. Facility Reporting (Final)

Kategori: AC dan ventilasi; proyektor; komputer; meja dan kursi; listrik dan lampu; toilet dan sanitasi; kerusakan bangunan; keamanan fasilitas.

- Mahasiswa/dosen memilih lokasi manual, scan QR atau klik denah. Deskripsi dan minimal satu foto wajib. Mendukung lokasi ruang maupun area umum.
- Admin memeriksa bukti, menentukan urgensi, memverifikasi atau menolak dengan alasan.
- Status: menunggu verifikasi → diverifikasi → dalam perbaikan → selesai; opsi ditolak. Riwayat status dicatat.
- Pengguna lain yang login melihat ringkasan kondisi fasilitas tanpa identitas pelapor; foto bukti privat tidak otomatis dipublikasikan.
- Admin dapat membatasi/menutup ruangan setelah verifikasi. Laporan mentah tidak otomatis menutup ruangan. Kondisi inventaris dan ketersediaan terintegrasi.
- Laporan serupa yang aktif berdasarkan lokasi/fasilitas/kategori dapat didukung dan diberi bukti tambahan; hindari duplikasi dukungan oleh akun yang sama.
- Notifikasi setiap perubahan status. Feedback opsional: konfirmasi fasilitas kembali berfungsi. Catatan penyelesaian admin wajib, foto setelah perbaikan opsional.
- Admin dapat mengirim pesan terkait laporan dan melihat feedback. Usulan implementasi: pesan dalam detail laporan, bukan live chat.
- Laporan keamanan/kerusakan berbahaya harus mengarahkan pengguna untuk menghubungi petugas secara langsung; aplikasi bukan layanan tanggap darurat.

## 7. Integrasi dan fitur pendukung (Final)

- In-app Notification Center, tanpa FCM pada baseline. Pemicu: perubahan status laporan, perubahan jadwal ruangan, penutupan ruangan, konfirmasi/pembatalan reservasi, pengingat reservasi, permintaan feedback setelah perbaikan. Pengingat dapat menggunakan Laravel Scheduler; tidak mengklaim notifikasi saat aplikasi ditutup.
- Jadwal pribadi otomatis berdasarkan kelas mahasiswa atau identitas dosen; Schedule to Route langsung membuka navigasi tujuan.
- Universal Search untuk gedung, ruangan, fasilitas dan jadwal sesuai hak akses; guest hanya konten navigasi publik.
- Favorit ruangan/lokasi. Riwayat reservasi, laporan dan notifikasi, tanpa riwayat perjalanan GPS/PDR.
- Contextual Smart QR: posisi, informasi lokasi, pilihan navigasi dan layanan sesuai role. Tidak ada QR check-in/out reservasi pada baseline.
- Pengumuman khusus gedung/fasilitas; kalender kegiatan akademik, kontak layanan kampus dan panduan penggunaan.
- Profil: nama, NIM/NIP, prodi, kelas jika relevan, email, telepon, foto, ubah password dan preferensi notifikasi. Usulan: data akademik/identitas diubah admin; atribut pribadi dan preferensi oleh pengguna.
- AI smart assistant ditunda untuk pengembangan lanjutan.

## 8. Dashboard admin Laravel (Final)

Desain modern SaaS, sidebar responsif, tabel, kalender dan grafik. Single Admin.

- Statistik: jumlah pengguna, gedung/ruangan, ketersediaan ruangan, jumlah reservasi, reservasi hari ini, laporan aktif, laporan selesai, kondisi fasilitas.
- Akun dummy melalui seeder; admin mengelola akun yang tersedia. Data akademik (prodi, kelas, dosen, mata kuliah, mahasiswa, periode) melalui seeder dan dapat diedit. Tidak memerlukan import Excel pada MVP.
- Jadwal perkuliahan: tabel dan kalender. Kalender akademik: jadwal/reservasi otomatis ditambah kegiatan dari admin.
- Reservasi: lihat semua, batalkan, atur batas, kebijakan per ruangan, tutup reservasi sementara.
- Inventaris sederhana: nama, kode, jumlah, lokasi, kondisi; hybrid aset individual dan kelompok.
- Laporan: verifikasi/tolak, urgensi, perubahan status, bukti, jumlah pendukung, catatan perbaikan, feedback, pesan kepada pelapor.
- Analitik enam indikator: ruangan paling sering direservasi; jam penggunaan terpadat berdasarkan jadwal; kategori kerusakan terbanyak; ruangan dengan laporan terbanyak; persentase penyelesaian laporan; tren jumlah laporan.
- Export Excel/CSV; audit log aktivitas penting (publikasi, penutupan, perubahan jadwal, pembatalan).
- Pengaturan: batas reservasi, informasi aplikasi, kontak layanan kampus, jam operasional, kategori laporan, pengumuman gedung.
- Manajemen peta Level 2 sebagaimana tahap 3; tidak perlu editor CAD lengkap.

## 9. UI/UX dan brand (Final)

- Modern Minimalist + Smart Campus Dashboard + Map-Centric. User-Centered Design; visual matang, tidak generik/AI slop.
- Indigo Tech, font Manrope, konsep logo C (Education + Navigation Path), tagline Find Your Way, Make Your Day.
- Usulan token awal (bukan warna final): deep indigo #3730A3, primary #4F46E5, accent #A5B4FC, soft #EEF2FF, background #F8FAFC, surface #FFFFFF. Dark: #111827, #1F2937, #374151, #818CF8. Uji kontras sebelum penggunaan.
- Bahasa Indonesia/Inggris; light/dark/system dengan pilihan manual; konten admin dalam bahasa asal.
- Splash → onboarding tiga halaman saat pertama → welcome (login / lanjut sebagai tamu). Sesi berikutnya dapat langsung ke halaman sesuai status login (usulan).
- Beranda dashboard layanan, jadwal berikutnya, reservasi aktif dan shortcut. Bottom nav: Beranda | Peta | Ruangan | Aktivitas | Profil. Guest disederhanakan sesuai akses.
- Fullscreen map, instruksi minimalis, floor switch dan tindakan penting mudah dijangkau. Animasi ringan/transisi, skeleton loading, marker halus.
- Aksesibilitas: teks terbaca, target sentuh nyaman, kontras baik, ikon dengan teks, error jelas, ukuran teks mengikuti perangkat, penggunaan satu tangan, konfirmasi tindakan penting. Rekomendasi tambahan: status juga menggunakan label, bukan warna saja.
- Konsistensi logo, warna, tipografi dan komponen antara mobile dan web; layout disesuaikan platform.
- Hindari gradient/glassmorphism berlebihan, kartu bertumpuk tanpa fungsi, shadow berat, ikon dekoratif, microcopy promosi berlebihan. Gunakan spacing konsisten, hierarki alami, komponen reusable dan state loading/error/empty.
- Referensi PNG/SVG/link dari pengguna dapat ditambahkan kemudian tanpa mengubah tujuan produk. Desain dan logo final belum dibuat.

## 10. Teknologi dan arsitektur (Final)

| Komponen | Baseline yang dilaporkan pengguna |
|---|---|
| Flutter Stable | 3.47.2 |
| Dart | 3.13.2 |
| Flutter DevTools | 2.60.0 |
| Laravel | 13.35.0 |
| PHP CLI | 8.3.33 (ZTS Visual C++ 2019 x64) |
| MySQL | 8.4.3 |
| Apache | 2.4.68 |
| Laragon | 8.7.0 |

Versi di atas adalah informasi lingkungan pengguna, bukan hasil pemeriksaan runtime dokumen ini. Verifikasi `flutter --version`, `php -v`, versi PHP Apache, `composer check-platform-reqs` dan dependensi sebelum instalasi; jika ada incompatibility, sesuaikan secara minimal dan catat keputusan.

- Client-server, satu backend Laravel modular monolith. Flutter feature-first + MVVM sederhana, Riverpod. Admin Blade + Tailwind CSS + Alpine.js; Chart.js/FullCalendar kandidat library.
- REST JSON, versioning `/api/v1` sebagai usulan. Sanctum token mobile dan session admin. Eloquent, Laravel Storage lokal (path pada DB), scheduler untuk pengingat.
- Flutter memproses GPS, QR, PDR, map matching, visualisasi denah dan Dijkstra; Laravel menyediakan graf dan menangani autentikasi, penjadwalan, reservasi, laporan, konfigurasi, notifikasi dan analitik.
- Refresh ketika membuka halaman/pull-to-refresh dan polling selektif saat aktif. Tanpa WebSocket sebagai kebutuhan dasar.
- Development lokal Laragon melalui LAN untuk HP, deployment online diutamakan, HTTPS; fallback demo lokal. Android-first, iOS lanjutan.
- GitHub monorepo (`mobile/`, `backend/`, `docs/`, `design/`), main + feature branches, PR dan review. Jangan commit `.env`, token atau kredensial.
- Kandidat paket Flutter: dio, flutter_riverpod, go_router, flutter_map, latlong2, geolocator, sensors_plus, flutter_compass, mobile_scanner, flutter_svg, image_picker, cached_network_image, flutter_secure_storage, shared_preferences, flutter_localizations, intl, table_calendar. Pilih hanya yang relevan; versi belum dikunci.
- Reuse dependensi proyek bencana sebelumnya jika relevan/kompatibel setelah memeriksa pubspec.yaml/lock, composer.json/lock, package.json dan struktur kode. Jangan menambah/mengganti paket tanpa alasan.
- Keamanan: password hashing, RBAC, token API, validasi backend, rate limiting, validasi upload, HTTPS, transaksi/locking reservasi, penyimpanan token aman; session/CSRF untuk admin. Bukti laporan melalui akses terotorisasi. Hak akses dan validasi tidak boleh hanya di UI.
- Izin perangkat: lokasi saat navigasi, kamera saat scan QR, kamera/galeri untuk foto, sensor gerak saat indoor (sesuai mekanisme OS). Tidak memerlukan lokasi background pada MVP.
- Pengujian: manual, Postman, automated tests pada fungsi penting.

## 11. Database dan data dummy (Final)

`unipath_db`, MySQL, English/snake_case, tabel plural, BIGINT unsigned auto increment, 3NF seperlunya. Satu users dengan profil mahasiswa/dosen terpisah; data akademik dinormalisasi. Foreign key, unique constraint, indexing relevan, soft delete untuk master penting, histori transaksi dipertahankan.

Jadwal mingguan berulang dalam periode akademik dengan pengecualian per tanggal. Waktu kejadian disimpan UTC, jadwal mingguan menggunakan konteks Asia/Jakarta dan ditampilkan WIB. File disimpan di Storage; DB menyimpan path dan metadata. Tidak menyimpan posisi perjalanan di server. Analitik dengan query agregasi, bukan tabel grafik. Backup SQL manual saat development dan otomatis berkala saat deployment (jika hosting mendukung, konfigurasi dan uji restore).

### Kandidat entitas (belum ERD fisik)

| Domain | Tabel kandidat |
|---|---|
| Identity & Academic | users, student_profiles, lecturer_profiles, study_programs, classes, subjects, academic_periods |
| Mapping | buildings, floors, room_types, rooms, navigation_nodes, navigation_edges, qr_checkpoints |
| Scheduling | class_schedules, schedule_exceptions, reservations, room_policies, room_closures, academic_events |
| Facilities | facility_categories, facilities, report_categories, facility_reports, report_attachments, report_status_histories, report_supports, report_feedbacks, report_messages |
| Engagement | notifications, favorites, announcements, user_preferences |
| System | settings, audit_logs, campus_contacts |

36 kandidat tabel bisnis, belum termasuk tabel internal Laravel; bukan jumlah wajib. Gabungkan atau sederhanakan jika kebutuhan tetap terpenuhi. Jangan menambah tabel/atribut tanpa alasan. ERD dan data dictionary akan menentukan cardinality, nullable, constraints, index, dan kebijakan penghapusan.

- Node: floor_id, room_id opsional, code, x/y normalisasi 0–1, type, is_active. Simpan dimensi/skala denah untuk konversi koordinat ke meter.
- Edge: source_node_id, target_node_id, distance_meters, connection_type, is_bidirectional, is_active. Bobot otomatis dari skala dengan koreksi manual; edge lintas lantai menggunakan jarak yang sesuai, bukan selisih koordinat 2D saja.
- QR checkpoint: kode unik acak yang merujuk node, bukan token login.
- Inventaris hybrid: individual untuk aset penting, kelompok untuk aset umum. Status operasional ruangan tersimpan; ketersediaan temporal dihitung.
- Seeder: 1 gedung, 2 lantai, 12 ruangan, 30 mahasiswa, 5 dosen, 1 admin; 3 bulan data historis. Buat data graf, QR, prodi, kelas, mata kuliah, jadwal, inventaris, reservasi, laporan, kalender dan notifikasi. Jumlah entitas lainnya mengikuti kebutuhan demo; tidak menggunakan identitas nyata.
- Skenario seeder harus mencakup jadwal bentrok, ruangan bebas/ditutup, kapasitas kurang, laporan aktif/selesai, rute lintas lantai dan alternatif jika edge ditutup.

## 12. MVP, batasan, tim dan roadmap (Final)

Target: prototipe fungsional stabil; tiga modul seimbang; prioritas MoSCoW; development paralel berdasarkan API contract; AI untuk coding/debugging/testing/dokumentasi dengan review manusia. 10 hari development utama, 80–100 person-hours jika 4–5 jam/orang/hari. Selisih 14 hari dari 21 November sampai 5 Desember; gunakan sisa waktu untuk stabilisasi. Pengujian pengguna internal, bukan klaim usability test eksternal.

### Must Have — wajib untuk MVP

- Login mahasiswa/dosen/admin dan guest mode.
- GPS outdoor, denah dua lantai, Dijkstra lintas lantai, QR dan posisi manual.
- Room Finder, validasi konflik ruangan/dosen/kelas, reservasi/pembatalan.
- Facility Reporting dengan foto, penanganan admin, integrasi status fasilitas dan reservasi.
- Dashboard admin, pengelolaan data, gedung/denah/node/edge.
- REST API, database dan keamanan dasar.

### Should Have — setelah Must stabil

PDR eksperimental, map matching dan auto rerouting, rekomendasi jadwal alternatif, jadwal pribadi, Schedule to Route, Smart QR kontekstual, in-app notification, analitik dasar, dukungan laporan duplikat.

### Could Have — jika waktu cukup

Dark/system theme, bahasa Inggris, kalender akademik lengkap, favorit, export Excel/CSV, audit log, feedback dan pesan laporan, pengumuman, profil lengkap, onboarding/animasi tambahan, kontak layanan dan panduan. Semua tetap tercatat sebagai Product Scope.

### Won't Have pada MVP

AI assistant, iOS, integrasi data akademik UNP asli, pemetaan seluruh kampus, akurasi indoor tervalidasi lapangan. Tidak menambah IoT, AR atau microservices hanya untuk nilai teknologi.

### Pembagian pekerjaan (usulan pelaksanaan)

| Developer 1 | Developer 2 |
|---|---|
| Flutter, design system, UI, GPS/peta/Dijkstra/QR/PDR, integrasi API, build APK | Laravel, DB/seeder, API/auth, scheduling, reporting, website admin, analytics, deployment |

Bersama: kontrak API, dokumentasi, PR/review, debugging, integrasi, testing, visual polish. Pembagian hybrid memungkinkan saling membantu tanpa mengedit kode yang sama secara tidak terkoordinasi.

### Roadmap bertanggal

| Tanggal 2026 | Milestone |
|---|---|
| 21 Nov | Baseline dan persiapan dokumentasi |
| 22 Nov | Setup GitHub, proyek, DB dan design system |
| 23 Nov | Auth, seeder, API contract, UI foundation |
| 24 Nov | Denah, graf, QR |
| 25 Nov | Dijkstra, GPS, lintas lantai |
| 26 Nov | Room Finder, validasi jadwal |
| 27 Nov | Reservasi, alternatif/PDR jika inti stabil |
| 28 Nov | Reporting dan penanganan admin |
| 29 Nov | Integrasi, dashboard, notifikasi bila memungkinkan |
| 30 Nov | Analitik dasar dan penuntasan prioritas |
| 1 Des | Feature freeze, integration testing |
| 2 Des | Bug fixing, UI polish |
| 3 Des | Deployment, testing, APK |
| 4 Des | Dokumentasi, latihan demo |
| 5 Des | Pengumpulan |

Roadmap adalah target, bukan jaminan. Jika tertinggal, sederhanakan fitur inti tanpa menghilangkan alur end-to-end, tunda fitur tambahan. Hosting online preferred; demo LAN disiapkan sebagai cadangan. Jangan menambah fitur setelah feature freeze kecuali alasan kritis disepakati.

### Deliverables

APK Android, source Flutter, source Laravel, migration/database dan seeder, repository GitHub, dokumentasi sistem, website admin online (target dengan fallback lokal). Slide/video bukan deliverable yang dipilih, tetapi materi demo tetap dibutuhkan untuk penjelasan dosen.

### Demonstrasi dan penjelasan teknologi

Dosen meminta satu anggota menjelaskan fitur, satu anggota menjelaskan teknologi. Usulan skenario: login → cari kelas → GPS → QR/denah → Dijkstra lintas lantai → lapor fasilitas → admin verifikasi/tutup ruangan → cari ruangan pengganti → validasi konflik → reservasi → navigasi baru → statistik admin bila tersedia. Jika fitur Should belum tersedia, demo melalui fitur inti yang benar-benar berjalan.

Anggota fitur: masalah, pengguna, tiga modul dan integrasi. Anggota teknologi: Flutter/Dart, Laravel/REST, MySQL, graf/Dijkstra, GPS/QR, PDR jika diimplementasikan, interval conflict detection, transaksi/locking, auth/role, analitik jika diimplementasikan. Keduanya perlu memahami kode yang dibantu AI.

## 13. Definition of Done dan pengujian

- [ ] Tiga modul Must Have berjalan end-to-end; tidak crash pada skenario utama.
- [ ] Guest tidak dapat mengakses API privat; mahasiswa/dosen tidak dapat melihat laporan pribadi orang lain atau fungsi admin.
- [ ] QR valid/invalid, posisi manual, graf lintas lantai, edge tertutup, dan kondisi tidak ada rute ditangani.
- [ ] Konflik ruangan/dosen/kelas, kapasitas, kebijakan, jam operasional, penutupan dan pemesanan bersamaan diuji.
- [ ] Laporan dengan bukti, penolakan, perubahan status dan penutupan terverifikasi konsisten dengan modul ruangan.
- [ ] Upload invalid ditolak; token dan foto bukti terlindungi; tidak ada kredensial dalam Git.
- [ ] Visual konsisten, kontras dan target sentuh baik, layout tidak overflow, loading/error/empty state jelas.
- [ ] APK dapat diinstal pada perangkat target; dashboard dapat diakses; demo lokal diuji jika hosting gagal.
- [ ] Seeder konsisten, dokumentasi sesuai implementasi; keterbatasan dan fitur tertunda ditulis terbuka.
- [ ] Kedua anggota mampu menjelaskan teknologi yang benar-benar digunakan.

Checklist ini belum menandakan pengujian selesai. Catat hasil aktual, perangkat, tanggal, expected/actual, status dan bukti pengujian pada dokumen Testing.

## 14. Dokumentasi dan struktur repository

```text
UniPath/
├── backend/
├── mobile/
├── design/
│   ├── references/
│   ├── branding/
│   ├── wireframes/
│   └── floor-plans/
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
├── .gitignore
└── README.md
```

BRD = masalah, tujuan bisnis, stakeholder dan batasan. PRD = visi produk, user journey, prioritas dan keberhasilan. SRS = functional/non-functional requirements, aturan bisnis, acceptance criteria. Architecture = komponen, aliran data, algoritma. Database = ERD/data dictionary. Use Case/Activity = aktor/alur. API = kontrak request/response/error/auth. UI/UX = tokens, komponen, referensi. Roadmap = backlog/dependensi/milestone. Testing = kasus dan hasil aktual. README = setup/run/demo. Hindari pengulangan berlebihan.

## 15. Open decisions dan asumsi teknis

Requirement gathering dinyatakan final; keputusan implementasi berikut belum dikunci dan tidak boleh dianggap sudah terbukti:

| Item | Tindak lanjut |
|---|---|
| Dependensi dan versi runtime | Periksa environment serta manifest proyek lama |
| Denah dummy dan skala | Gambar denah dua lantai, tetapkan node/edge dan checkpoint simulasi |
| Outdoor routing dan tile | Pilih mekanisme rute, atribusi dan kebijakan penyedia |
| PDR | Tetapkan metode langkah, heading, ambang map matching/reroute, uji/fallback |
| Aturan reservasi | Tetapkan default batas, slot, kebijakan lab, pengecualian kelas, dampak closure pada booking aktif |
| Data dan skema | ERD fisik, constraints, locking strategy, data seeder konsisten |
| API | Endpoint final, payload, pagination, error, authorization dan kontrak antar developer |
| Media dan notifikasi | Batas ukuran/tipe file, akses bukti, interval polling, waktu reminder |
| Visual | Logo final, referensi pengguna, tokens, wireframe, uji kontras |
| Deployment | Hosting, konfigurasi HTTPS, storage persisten, scheduler dan backup |

## 16. Pedoman untuk AI coding tools

1. Baca baseline dan dokumentasi modul sebelum mengubah kode. Jika terjadi konflik, laporkan; jangan diam-diam mengubah requirement.
2. Kerjakan Must terlebih dahulu. Jangan otomatis mengimplementasikan seluruh Product Scope.
3. Gunakan stack yang disepakati dan reuse dependensi relevan. Hindari overengineering, refactoring besar yang tidak diperlukan dan dependency tambahan tanpa kebutuhan.
4. Pertahankan struktur modular, konsistensi naming, kontrak API, validasi server, transaksi, privacy dan design system.
5. Untuk setiap fitur, buat skenario tes dan periksa hasilnya; jangan mengklaim berhasil tanpa eksekusi/pemeriksaan.
6. Jangan mengirim/commit rahasia, identitas nyata, atau foto pribadi ke repository. Semua data demo harus dummy.
7. Dokumentasikan perubahan, batasan, dan alasan teknis sehingga kedua developer dapat menjelaskan kode.
8. Prinsip: Functional First, User-Centered Design, No AI Slop, No Overengineering, Maintainable Code, Security & Privacy, Scalable by Design, Understand the Code.

## 17. Riwayat versi

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 21 November 2026 | Konsolidasi keputusan 12 tahap dan prioritas MVP; usulan teknis dipisahkan dari keputusan final. |

**Langkah berikutnya:** susun BRD berdasarkan baseline ini, dilanjutkan PRD, SRS dan desain teknis. Tidak perlu mengulang requirement gathering kecuali ada perubahan kebutuhan.
