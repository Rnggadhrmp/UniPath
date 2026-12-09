# Arsitektur, fitur dan alur bisnis final

Rujukan keadaan aplikasi pada commit `35d4262`. Status pengujian dirinci di [QA dan keterbatasan](QA-DAN-KETERBATASAN.md). Dokumen ini mencatat kondisi implementasi; kebutuhan awal tetap tersedia dalam dokumen bernomor.

## Arsitektur yang berjalan

| Komponen | Tanggung jawab dan batas |
| --- | --- |
| Laravel, Apache Laragon dan MySQL | Laravel 13 menyediakan Blade dan REST JSON. MySQL pameran 8.4.3 di loopback menyimpan data terstruktur; Laravel Storage memisahkan media sesuai fungsinya. Backend menentukan identitas, hak akses, publikasi, konflik jadwal, reservasi, status laporan dan notifikasi. |
| Student Web | Beranda publik, direktori, agenda, Lost & Found, serta Asisten. Area privat memakai sesi mahasiswa dan CSRF. Blade/Vite menyajikan pengalaman responsif dengan Plus Jakarta Sans lokal, tema dan navbar Student Web. |
| Admin Web | Sesi Admin dan cakupan cookie terpisah dari Student Web pada browser yang sama. Admin aktif menangani data gedung/lantai/ruang, graf/publikasi, jadwal, kegiatan, reservasi, laporan dan moderasi barang/klaim. |
| Android Standard | Flutter/Riverpod, API `/api/v1`, tampilan Android dan autentikasi Sanctum untuk mahasiswa/dosen aktif. Akses tamu terbatas pada fitur publik. Build pameran memakai endpoint USB loopback dengan ruang lingkup token sesuai endpoint, terpisah dari endpoint pengembangan lainnya. |
| Android Pilot | Flavor terpisah untuk alat pengembangan graf dan fallback lokal satu lantai. PNG dipilih dari galeri dan satu slot snapshot divalidasi terhadap SHA-256 PNG. Editor lokal dan perhitungan rute bekerja tanpa server. Fungsi publik UniPath ditawarkan melalui Standard dan web. |
| Asisten Kampus | Laravel membaca aturan deterministik bahasa Indonesia, menangani konteks terbatas dalam sesi, memvalidasi parameter, lalu mencari fakta di basis data. Bila interpretasi eksternal diperlukan, pertanyaan tertunda memerlukan persetujuan eksplisit sebelum Gemini menerima payload yang diizinkan. |

Rujukan source: [rute web](../../backend/routes/web.php), [rute API](../../backend/routes/api.php), [cakupan sesi Laravel](../../backend/app/Http/Middleware/ScopePortalSession.php), [konfigurasi endpoint Android](../../mobile/lib/core/config/api_config.dart), dan [migration fisik](../../backend/database/migrations).

## Inventaris lintas platform

| Fitur | Student Web | Admin Web | Android Standard | Pilot |
| --- | --- | --- | --- | --- |
| Identitas dan akses | Login mahasiswa aktif, sesi, logout, layanan pribadi; pengunjung mengakses bagian publik | Login Admin aktif, area privat dan logout sendiri | Tamu publik; mahasiswa/dosen aktif memakai Sanctum | Editor lokal tanpa login server |
| Beranda, direktori, navigasi UI | Beranda publik, dashboard mahasiswa, tema, akun dan badge notifikasi; pencarian direktori dan detail lantai/ruang | Dashboard operasional, kelola gedung/lantai/ruang dan publikasi | Beranda tamu/akun, pencarian lokasi, intro gedung, tampilan lantai; tema sistem dengan fallback terang pada layar lama | Pemilihan PNG, editor titik dan sambungan |
| Navigasi indoor | Direktori dan petunjuk penggunaan Android | Unggah denah, editor graf dan pengecekan kesiapan publikasi | Dijkstra, QR/manual, pan/zoom, PNG, segmen lantai dan konfirmasi perpindahan | Perhitungan offline satu lantai |
| Ketersediaan | Cari berdasarkan tanggal/jam WIB, gedung, kapasitas; cakupan jadwal dan reset | Kelola jadwal, ruang dan status operasional | Cari ruang dengan peringatan cakupan jadwal | — |
| Reservasi | Ajukan, lihat riwayat/detail milik sendiri dan pembatalan yang diizinkan | Tinjau, setujui/tolak, lihat keputusan dan keterbatasan cakupan | Pengajuan, riwayat dan kelayakan pembatalan dari API | — |
| Laporan fasilitas | Pengajuan, detail/riwayat pemilik dan lampiran sesuai dukungan form | Pemeriksaan status dan lampiran berotorisasi; tindakan terhadap ruang sesuai kewenangan | Pengajuan, riwayat/detail sendiri, dukungan foto sesuai validasi | — |
| Lost & Found | Daftar publik/filter dengan reset yang mempertahankan tab, pengajuan laporan, riwayat sendiri dan detail klaim yang tersedia | Moderasi publikasi, klaim dan penyelesaian serah terima | Daftar publik, laporan, pengajuan klaim dan bukti privat sesuai aturan | — |
| Agenda | Daftar mendatang/lampau, detail/poster terpublikasi | Buat/kelola publikasi kegiatan dan poster | Daftar, kalender/filter, detail/poster/tautan yang tersedia | — |
| Notifikasi dan aktivitas | In-app, status baca per pemilik, badge dan riwayat akun | Perubahan status yang memenuhi aturan menghasilkan notifikasi | In-app, jumlah belum dibaca, profil dan aktivitas | — |
| Asisten Kampus | Lokasi/agenda publik; pencarian ruang bergantung otorisasi mahasiswa; jalur lokal dan integrasi Gemini bersyarat | — | — | — |

Klaim baru Lost & Found tersedia di Android. Student Web menyediakan akses riwayat/detail klaim dan laporan yang sudah ada. Belum ada panduan rute GPS outdoor, PDR operasional, Asisten Android native atau layanan LMS di jalur rilis ini.

## Alur bisnis dan algoritme

### Navigasi

Admin mengelola gedung, denah, simpul, sambungan, koneksi antarlantai dan publikasi. API memberikan data navigasi publik yang lolos aturan kesiapan. Android menetapkan asal dengan memilih simpul manual atau meresolusi checkpoint QR, lalu memakai [Dijkstra](../../mobile/lib/features/navigation/domain/dijkstra_service.dart). Algoritme memilih simpul aktif dengan biaya kumulatif terkecil, memperbarui kandidat tetangga melalui sambungan aktif sesuai arah, lalu merekonstruksi rute dan memisahkan segmen lantai. Antarmuka meminta konfirmasi perpindahan tampilan. Kasus tak terjangkau menghasilkan umpan balik kegagalan. Untuk denah konseptual, ringkasan pengguna menandai status simulasi dan tidak menggunakan angka meter sebagai hasil ukur.

Data PUSAT-PAMERAN yang dicek saat gladi memiliki dua lantai, 58 simpul dan 57 sambungan. Pilot memakai subset offline lima simpul/empat sambungan dari PNG Lantai 1, dengan biaya contoh berbasis jumlah sambungan. A01 dua sambungan dan A02 tiga. Graf dalam slot lokal dimuat melalui [penyimpanan graf Pilot](../../mobile/lib/features/navigation/data/pilot_graph_store.dart).

### Ketersediaan, reservasi dan notifikasi

Kandidat ruang dihitung dari jadwal yang tercatat, interval, kapasitas, kondisi operasional, serta aturan yang berlaku. UI menunjukkan cakupan jadwal agar pengguna bisa menilai ketidaklengkapan data. Jam input/tampilan memakai Asia/Jakarta; backend menangani waktu tersimpan dan pemeriksaan interval. Kandidat perlu dicek terhadap kondisi fisik.

[Alur reservasi](../../backend/app/Services/ReservationWorkflow.php) menyimpan pengajuan berstatus Diajukan. Pemilik aktif dapat membatalkan pada kondisi yang diizinkan saat Diajukan. Admin mengubah menjadi Ditinjau, kemudian Disetujui atau Ditolak. Scope kepemilikan diperiksa server-side. Transaksi dan penguncian melindungi pengajuan/keputusan; persetujuan memeriksa ulang konflik serta membutuhkan pengakuan keterbatasan cakupan jadwal. Riwayat keputusan dan notifikasi tercatat pada server. Membuka daftar/detail dan menandai baca adalah tindakan terpisah.

### Laporan, klaim dan agenda

Mahasiswa atau aktor mobile yang berwenang mengajukan laporan fasilitas dan melihat riwayat sendiri. Admin melakukan verifikasi dan tindak lanjut; ruang dipengaruhi melalui tindakan yang memang diotorisasi. Lampiran privat melalui rute terlindungi dengan validasi format/ukuran sesuai fitur. Untuk Lost & Found, Admin memproses publikasi dan klaim; bukti tidak ditampilkan pada daftar publik. Agenda publik mengikuti status publikasi dan data poster yang tersedia. Hindari menyamakan contoh status dan kalender demo dengan informasi kampus resmi.

### Asisten dan batas data

Asisten mencoba pola lokal sebelum melibatkan provider. Pertanyaan yang dikenal dapat menghasilkan hasil atau klarifikasi spesifik dengan konteks ruang yang terbatas pada sesi. Pertanyaan tertunda untuk jalur eksternal terikat pada sesi/pemilik, kedaluwarsa, dan memerlukan persetujuan satu kali. [Controller Asisten](../../backend/app/Http/Controllers/CampusAssistantController.php) dan [konfigurasi](../../backend/config/campus_assistant.php) mencakup validasi sebelum pemrosesan, intent terbatas, penyaringan data sensitif dan pembatasan. Backend mengeksekusi kueri; fakta kampus tetap berasal dari data UniPath. Default committed mematikan AI eksternal; konfigurasi lokal demo pernah aktif dengan Gemini dan batas aplikasi 100 percobaan per hari serta limiter lima permintaan per menit. Kuota provider dan penerimaan live versi saat ini memerlukan pembuktian terpisah. Saat gladi jalur yang dipakai sepenuhnya lokal.

## Rekonsiliasi dokumen

| Dokumen | Cara membaca pada baseline akhir |
| --- | --- |
| [Baseline](../00-Requirement-Baseline.md), [BRD](../01-BRD.md), [PRD](../02-PRD.md), [SRS](../03-SRS.md) | Rujukan tujuan, batas dan persyaratan. GPS outdoor tetap tercatat sebagai kebutuhan awal yang belum tersedia; PDR masih rancangan. Asisten Web merupakan perluasan yang disetujui belakangan. Status pameran GO berlaku bagi skenario indoor dan layanan yang diuji, bukan pernyataan semua Must telah selesai. |
| [Arsitektur](../04-System-Architecture.md) | Diagram rancangan menerangkan struktur awal. Student Web, pemisahan sesi, Pilot offline, USB gateway dan Asisten bersyarat dijelaskan pada dokumen final ini. |
| [ERD dan kamus data](../05-Database-Design.md) | Entitas Must/lanjutan adalah desain, bukan inventaris fisik. Untuk tabel aktual periksa migrations dan ledger instans lokal terverifikasi. Cadangan 389 memulihkan 39 tabel termasuk tabel infrastruktur. Catatan aktual mencakup `reservation_decisions`, `in_app_notifications`, riwayat Lost & Found, dan graf. |
| [Use case](../06-Use-Case.md), [activity diagram](../07-Activity-Diagram.md) | QR/manual, pencarian dan pelaporan adalah alur yang relevan untuk demo. Outdoor/PDR masih rancangan. AD-06 perlu dibaca bersama alur akhir Diajukan → Ditinjau → keputusan Admin; konflik diperiksa kembali saat persetujuan. |
| [API](../08-API-Specification.md) | Prioritas endpoint dan skema DTO terdokumentasi sebagai spesifikasi. Rute serta validator source adalah acuan perilaku akhir, terutama publikasi, peran, pagination dan metode HTTP. Asisten menggunakan rute web dengan sesi/CSRF; aplikasi Standard tidak memiliki API asisten native. |
| [UI/UX](../09-UI-UX-Guidelines.md), [design system](../../design/DESIGN_SYSTEM.md), [pemetaan Figma](../../design/FIGMA_TO_LARAVEL_MAPPING.md), [mobile](../12-Mobile-Design-System-and-Navigation.md) | Spesifikasi visual menjadi acuan, bukan daftar fitur yang telah dibuat. Portal akhir memakai Plus Jakarta Sans lokal dan kontrol tema; Android menjaga pola native dan fallback tema terang tertentu. Rancangan Manrope di panduan lama adalah rekam desain awal. |
| [Roadmap](../10-Development-Roadmap.md), [testing](../11-Testing-Documentation.md) | Backlog dan skenario rencana tidak dihitung sebagai hasil lulus. Catatan eksekusi terbaru tersedia di QA final. |
| [Mapping denah](../13-Simulation-Floorplan-Graph-Mapping.md), [QR](../14-QR-Navigation-and-Demo-Issuance.md), [penomoran simulasi](../15-Simulation-Student-Renumbering.md) | Model lama 12 ruang dan rencana input tidak menjadi ukuran dataset akhir. Fixture PUSAT-PAMERAN dan laporan perangkat membuktikan graf saat ini. Instruksi penerbitan data memerlukan persetujuan; operator demo memakai kartu yang ada. |
| [Admin auth](../14-Admin-Web-Authentication.md), [demo lama](../DEMO_GUIDE.md), [QA lama](../QA_DEMO_CHECKLIST.md), [serah terima tim](../TEAM_HANDOFF.md), handover lokal | Materi lama dipertahankan untuk riwayat. Login Admin dan mahasiswa independen serta reservasi #26 telah diuji pada jalur pameran. Runbook final mengatur operasi terkini. |
