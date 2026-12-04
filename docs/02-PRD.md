# Product Requirements Document (PRD)

# UniPath — Smart Campus Assistant

> Find Your Way, Make Your Day

| Kontrol dokumen | Keterangan |
|---|---|
| ID | UNIPATH-PRD-001 |
| Versi | 1.0 |
| Tanggal | 21 November 2026 |
| Status | Spesifikasi produk berdasarkan baseline; implementasi dan hasil uji belum dinyatakan selesai |
| Pemilik | Tim UniPath (2 developer) |
| Deadline | 5 Desember 2026 |
| Acuan utama | `UniPath_Requirement_Baseline_v1.0.md` (RB), §0–17 |
| Acuan bisnis | `UniPath_BRD_v1.0.md` (BRD), §1–16 |

## Daftar isi

1. Ringkasan dan visi produk
2. Tujuan dan indikator keberhasilan
3. Pengguna, persona dan hak akses
4. Ruang lingkup dan prioritas MoSCoW
5. User journey
6. Spesifikasi fitur dan acceptance criteria
7. Aturan lintas modul dan integrasi
8. Pengalaman pengguna dan struktur informasi
9. Kebutuhan kualitas dan batas teknis
10. Data demonstrasi
11. Strategi rilis dan penerimaan
12. Requirement traceability
13. Risiko, dependensi dan keputusan terbuka
14. Pengelolaan perubahan dan riwayat versi

---

## 1. Ringkasan dan visi produk

UniPath adalah prototipe Smart Campus Assistant bertema pendidikan yang mengintegrasikan **Campus Navigation**, **Smart Room Finder & Scheduling**, dan **Facility Reporting**. Aplikasi Flutter melayani mahasiswa, dosen dan tamu, sedangkan website Laravel melayani admin yang juga menjalankan fungsi sarana prasarana. Ketiganya menggunakan satu sumber data melalui backend Laravel dan MySQL.

Visi: membantu pengguna menemukan tujuan, memilih ruangan yang sesuai, serta melaporkan fasilitas melalui pengalaman yang sederhana, konsisten dan mudah dipahami. Nilai pembeda produk adalah integrasi antarlayanan, bukan sekadar menambah jumlah fitur atau teknologi.

Studi kasus adalah Gedung Dekanat Lama (Lab. Terpadu), Fakultas Teknik UNP, dengan dua lantai, 12 ruangan dummy dan area sekitar. Denah, identitas dan data operasional bersifat simulasi; bukan peta atau layanan resmi kampus. Tidak ada survei lapangan dan tidak ada klaim akurasi indoor nyata. Denah simulasi tidak boleh digunakan sebagai petunjuk rute di gedung asli.

**Cara membaca:** ID `PR-xxx` adalah kebutuhan produk; `US-xxx` adalah user story; `AC-xxx.n` adalah kriteria penerimaan fitur terkait. ID `BR-xx`, `BO-xx`, `RULE-xx` dan `AC-Bxx` tetap mengikuti BRD. Kriteria berikut bersifat target, bukan hasil uji. Detail implementasi, endpoint, skema dan algoritma akan diturunkan ke SRS dan desain teknis. RB menjadi sumber utama jika ditemukan konflik; perubahan harus dicatat.

## 2. Tujuan dan indikator keberhasilan

| Tujuan produk | Hasil yang dapat diamati pada demo | Acuan |
|---|---|---|
| Mobilitas lebih mudah | Tamu menemukan tujuan dan mendapat rute outdoor/indoor lintas lantai dengan QR/manual | BO-01, AC-B02 |
| Penjadwalan yang konsisten | Slot valid dapat dipesan; konflik dan kondisi ruang tidak memenuhi syarat ditolak | BO-02, AC-B03 |
| Pelaporan yang dapat ditelusuri | Pengguna mengirim bukti, admin menangani, pengguna melihat status | BO-03, AC-B04 |
| Integrasi layanan | Pembatasan ruang terverifikasi memengaruhi Room Finder dan reservasi | BO-04, AC-B05 |
| Pengelolaan yang terpusat | Admin mengelola data dan mempublikasikan graf valid; analitik bila tersedia | BO-05, AC-B06 |
| Prototipe layak demonstrasi | Akses aman, tiga alur inti stabil, visual konsisten, APK dan admin dapat dijalankan | BO-06, AC-B01, AC-B07–10 |

Keberhasilan ditentukan oleh kelulusan skenario Must dan Definition of Done, bukan jumlah unduhan, retensi, ROI atau persentase penghematan yang belum mempunyai data. Pengujian pengguna hanya internal; manfaat bisnis adalah sasaran, bukan hasil empiris.

## 3. Pengguna, persona dan hak akses

Persona berikut adalah persona berbasis peran dan skenario dari RB/BRD, bukan hasil wawancara atau identitas nyata.

| Persona | Kebutuhan utama | Hambatan yang dituju | Hasil yang diharapkan |
|---|---|---|---|
| Mahasiswa baru | Orientasi gedung dan menemukan kelas | Belum mengenal lokasi dan lantai | Mendapat petunjuk sederhana, QR/manual sebagai koreksi |
| Mahasiswa aktif | Mencari jadwal, kelas pengganti, ruang belajar dan melapor | Jadwal saling bertabrakan atau fasilitas bermasalah | Memilih slot sesuai aturan dan melihat riwayat pribadi |
| Dosen | Menemukan ruang mengajar dan jadwal pengganti | Konflik waktu mengajar, kelas dan ruang | Reservasi tervalidasi dan kondisi ruang diketahui |
| Pengunjung | Menemukan lokasi publik | Tidak memiliki akun akademik | Navigasi tanpa registrasi |
| Admin/sarpras | Mengelola peta, jadwal, reservasi dan laporan | Data layanan perlu konsisten | Perubahan data terpublikasi dan tercermin pada layanan |

Mahasiswa baru bukan role tambahan. Tamu tidak mempunyai akun wajib. Single Admin berarti satu jenis role admin, bukan pembatasan permanen jumlah akun.

| Kemampuan | Tamu | Mahasiswa/dosen | Admin web |
|---|---|---|---|
| Navigasi, cari lokasi, QR, informasi gedung publik | Ya | Ya | Kelola data |
| Jadwal akademik, kondisi fasilitas, room finder | Tidak | Ya, sesuai akses | Kelola |
| Reservasi/pembatalan | Tidak | Sesuai kebijakan; pembatalan milik sendiri | Lihat semua, tinjau, setujui/tolak, konfigurasi |
| Laporan dan bukti privat | Tidak | Laporan sendiri; ringkasan pengguna lain | Verifikasi, penanganan, bukti |
| Dukungan, feedback, pesan terkait laporan | Tidak | Sesuai laporan dan hak akses | Kelola/lihat sesuai kebutuhan |
| Notifikasi, favorit, profil, riwayat pribadi | Tidak | Ya sesuai cakupan rilis | Pengelolaan sistem terkait |
| Publikasi denah, akademik, inventaris, analitik | Tidak | Tidak | Ya |

Akses server harus menegakkan matriks ini. Login NIM untuk mahasiswa, NIP untuk dosen, session web untuk admin. Akun akademik dummy melalui seeder/admin; tidak ada registrasi mandiri atau SSO. Tamu tidak mendapat detail jadwal, kondisi fasilitas privat maupun layanan reservasi/laporan.

## 4. Ruang lingkup dan prioritas MoSCoW

| Prioritas | ID fitur | Cakupan |
|---|---|---|
| Must | PR-001–013 | Akses, navigasi GPS/indoor/QR/manual, room finder, reservasi, laporan, integrasi kondisi, admin dan keamanan |
| Should | PR-014–021 | PDR, koreksi rute, alternatif jadwal, jadwal pribadi, Schedule to Route, Smart QR, notifikasi, dukungan dan analitik |
| Could | PR-022–033 | Kalender lengkap, favorit, pengumuman, profil, kontak/panduan, feedback/pesan, export, audit, bahasa Inggris, tema dan onboarding/animasi |
| Belum diklasifikasikan secara eksplisit di RB | PR-034–035 | Universal Search lengkap dan halaman aktivitas terpadu; fungsi pencarian lokasi dan akses riwayat inti tetap Must melalui PR-002/007/008 |
| Won't (MVP) | — | AI assistant, iOS, integrasi akademik asli, pemetaan seluruh kampus, akurasi indoor tervalidasi lapangan |

Usulan penempatan PR-034–035 adalah setelah Must stabil; prioritas final perlu dikonfirmasi sebelum masuk backlog. Tidak mengubah klasifikasi RB. Desain dasar, aksesibilitas, penanganan kesalahan dan privasi tetap wajib, walaupun tema tambahan dan onboarding berada dalam Could.

Di luar kebutuhan: AR, IoT, microservices, editor CAD lengkap, offline penuh, push notification, QR check-in/out reservasi, pelacakan background atau penyimpanan riwayat koordinat server. UniPath bukan layanan tanggap darurat. Semua fitur Product Scope tetap tercatat apabila ditunda dari MVP.

## 5. User journey

Alur berikut adalah rancangan pengalaman target, bukan bukti aplikasi sudah tersedia. Langkah Should/Could hanya muncul jika diimplementasikan.

### J-01 — Tamu mencari lokasi

| Langkah | Interaksi | Respons produk |
|---|---|---|
| 1 | Buka aplikasi dan lanjut sebagai tamu | Beranda navigasi publik tanpa login |
| 2 | Cari gedung/ruangan | Hasil lokasi publik, informasi gedung |
| 3 | Pilih tujuan dan posisi awal | Peta outdoor/GPS atau pilihan manual yang sesuai |
| 4 | Konfirmasi masuk atau pindai QR | Denah lantai dan posisi awal indoor |
| 5 | Ikuti garis rute, teks dan panah | Petunjuk lintas lantai, konfirmasi lantai manual |
| 6 | Sampai tujuan atau koreksi posisi | Rute ditampilkan berdasarkan estimasi; QR/manual tersedia |

Jika izin tidak diberikan, gunakan alternatif yang tersedia. Jika graf tidak memiliki rute atau QR invalid, tampilkan pesan yang jelas. Denah berlabel simulasi. Fitur: PR-001–004; PR-014/018 jika tersedia.

### J-02 — Mahasiswa/dosen mencari kelas pengganti

| Langkah | Interaksi | Respons produk |
|---|---|---|
| 1 | Login akademik | Akses Room Finder |
| 2 | Tentukan tanggal, waktu, tujuan dan kebutuhan ruang | Daftar/peta ruang dan detail jadwal, kapasitas, kondisi |
| 3 | Pilih ruang; isi data kelas/dosen yang relevan | Pemeriksaan konflik, kebijakan, batas, penutupan dan jam operasional |
| 4 | Slot memenuhi aturan atau ditolak | Pengajuan Diajukan atau pesan validasi; Admin meninjau sebelum keputusan |
| 5 | Buka riwayat reservasi | Status sendiri, pembatalan oleh pemilik, navigasi ke ruang |

Jika slot berubah selama proses, backend memeriksa ulang ketika menyimpan. Tidak ada konfirmasi hanya berdasarkan tampilan slot sebelumnya. Fitur: PR-005–007/011; PR-015–017/019 bila tersedia.

### J-03 — Pelaporan fasilitas dan penyelesaian

| Langkah | Interaksi | Respons produk |
|---|---|---|
| 1 | Pilih fasilitas/lokasi manual, QR atau denah | Lokasi terkait terisi |
| 2 | Isi kategori, deskripsi, foto | Validasi data; dukungan laporan serupa bila tersedia |
| 3 | Kirim dan lihat riwayat | Status menunggu verifikasi |
| 4 | Admin memeriksa bukti dan urgensi | Verifikasi atau penolakan beralasan |
| 5 | Admin menangani masalah | Status perbaikan, kondisi inventaris dan pembatasan ruang jika diperlukan |
| 6 | Admin menyelesaikan dengan catatan | Status selesai; foto opsional; feedback/notifikasi jika tersedia |

Kondisi berbahaya mengarahkan pengguna menghubungi petugas langsung. Foto dan identitas tidak dipublikasikan kepada pengguna lain. Fitur: PR-008–010/013; PR-019/020/027/028 jika tersedia.

### J-04 — Admin mempublikasikan gedung

Admin login → menambah gedung dan koordinat → menambah lantai, denah, skala dan ruang → klik node → hubungkan edge melalui formulir → tetapkan QR strategis → validasi kelengkapan dan keterhubungan → publikasi → mobile memperoleh data publik. Jika validasi gagal, draft tidak dipublikasikan dan admin memperbaiki konfigurasi. Fitur: PR-012/013.

### J-05 — Pengalaman terpadu (skenario demo)

```mermaid
flowchart TD
    A[Login atau akses tamu] --> B[Cari tujuan dan navigasi]
    B --> C[Pengguna akademik menemukan kerusakan]
    C --> D[Kirim laporan dengan foto]
    D --> E[Admin verifikasi dan batasi ruang bila perlu]
    E --> F[Room Finder memperbarui ketersediaan]
    F --> G[Validasi reservasi ruang pengganti]
    G -->|Valid| H[Reservasi dikonfirmasi]
    G -->|Tidak valid| I[Alasan penolakan atau alternatif bila tersedia]
    H --> J[Navigasi ke ruang baru]
```

Jadwal pribadi, Schedule to Route, PDR, notifikasi dan statistik analitik dapat memperkaya demo jika tersedia. Alur inti tidak bergantung pada fitur opsional tersebut.

## 6. Spesifikasi fitur, user stories dan acceptance criteria

Setiap baris menetapkan perilaku produk dan hasil yang dapat diuji. Kriteria menggunakan kondisi dan hasil yang diharapkan; detail test data, request/response dan hasil aktual berada dalam Testing Documentation. Semua kriteria berstatus **belum diuji**. Fitur opsional dinilai hanya jika masuk rilis; jika ditunda, catat deferred.

### 6.1 Must Have — akses dan navigasi

| ID / fitur | User story | Spesifikasi produk | Acceptance criteria |
|---|---|---|---|
| PR-001 Akses | US-001: Sebagai tamu atau pengguna akademik/admin, saya ingin masuk dengan hak yang sesuai agar dapat menggunakan layanan yang diizinkan. | Guest mode; NIM/password, NIP/password; admin web session; akun seeder; logout. | AC-001.1: Kredensial valid membuka layanan sesuai role; invalid ditolak. AC-001.2: Tamu dapat navigasi tanpa login tetapi API privat ditolak. AC-001.3: Logout mengakhiri akses sesi/token terkait; pengguna akademik tidak dapat menjalankan fungsi admin. |
| PR-002 Pencarian lokasi dan GPS outdoor | US-002: Sebagai pengunjung, saya ingin mencari lokasi dan melihat posisi outdoor agar dapat menuju gedung. | Informasi publik, peta OSM/Flutter Map, GPS saat navigasi, cakupan sekitar gedung, petunjuk rute outdoor sesuai mekanisme routing terpilih. | AC-002.1: Tujuan publik dapat dicari dan ditampilkan. AC-002.2: Posisi GPS dan petunjuk dalam cakupan ditampilkan jika layanan/izin tersedia. AC-002.3: Izin ditolak, jaringan gagal atau tujuan di luar cakupan ditangani tanpa crash dan tanpa rute palsu. |
| PR-003 Denah dan rute indoor | US-003: Sebagai pengguna, saya ingin melihat rute terpendek lintas lantai agar menemukan ruang tujuan. | Denah 2D minimalis dua lantai berlabel simulasi; Dijkstra client-side, garis, teks, panah, estimasi jarak, tangga/lift dan konfirmasi lantai manual. | AC-003.1: Graf uji menghasilkan rute berjarak minimum memakai edge aktif. AC-003.2: Rute lintas lantai melalui konektor yang valid dan lantai berubah setelah konfirmasi. AC-003.3: Edge nonaktif dikecualikan; jika tidak ada rute, tampilkan pesan. AC-003.4: Denah simulasi dan estimasi jarak ditandai jelas. |
| PR-004 Posisi awal dan checkpoint | US-004: Sebagai pengguna, saya ingin menetapkan atau mengoreksi posisi agar tidak bergantung pada GPS indoor. | GPS outdoor, scan QR strategis atau pilihan manual; transisi semiotomatis melalui konfirmasi kedekatan/QR. | AC-004.1: QR valid menetapkan node/lantai terkait; kode invalid tidak mengubah posisi. AC-004.2: Pilihan manual menetapkan titik yang valid. AC-004.3: GPS tidak dianggap penentu lantai; QR/manual tetap tersedia tanpa PDR. |

### 6.2 Must Have — Smart Room Finder & Scheduling

| ID / fitur | User story | Spesifikasi produk | Acceptance criteria |
|---|---|---|---|
| PR-005 Room Finder | US-005: Sebagai mahasiswa/dosen, saya ingin mengetahui ruang yang tersedia dan kondisinya agar memilih ruang yang cocok. | Daftar dan peta; kelas/lab; nama, gedung, lantai, kapasitas, foto, jadwal, kondisi; ketersediaan dihitung untuk waktu yang diminta. | AC-005.1: Ruang dan jadwal ditampilkan sesuai data. AC-005.2: Ruang terjadwal/ditutup dibedakan dari ruang yang tidak terjadwal. AC-005.3: UI tidak mengklaim okupansi fisik aktual; tamu tidak dapat mengakses detail akademik. |
| PR-006 Validasi reservasi | US-006: Sebagai mahasiswa/dosen, saya ingin slot diperiksa agar tidak terjadi konflik. | Validasi server atas ruang, dosen, kelas jika relevan, kapasitas, jam operasional, penutupan, kebijakan dan batas reservasi. | AC-006.1: Setiap konflik ruang/dosen/kelas relevan ditolak. AC-006.2: Kapasitas kurang, ruang ditutup, aturan atau batas terlanggar ditolak dengan alasan. AC-006.3: Interval bersentuhan tidak bentrok kecuali buffer dikonfigurasi. AC-006.4: Dua permintaan bersamaan yang bertentangan tidak keduanya berhasil. |
| PR-007 Reservasi dan pembatalan | US-007: Pengguna akademik mengajukan reservasi dan memantau keputusannya. | Student Web untuk mahasiswa aktif; API/Android untuk mahasiswa dan dosen aktif. Pengajuan valid menghasilkan Diajukan. Admin aktif meninjau dan menyetujui atau menolak. Pemilik hanya dapat membatalkan saat Diajukan. | AC-007.1: Input valid menghasilkan pengajuan Diajukan. AC-007.2: Input tidak valid ditolak. AC-007.3: Hanya pemilik dapat membatalkan saat Diajukan. AC-007.4: Riwayat dan notifikasi mencatat transisi; slot diblokir setelah disetujui. Konfirmasi otomatis adalah rancangan awal. |

### 6.3 Must Have — Facility Reporting

| ID / fitur | User story | Spesifikasi produk | Acceptance criteria |
|---|---|---|---|
| PR-008 Kirim dan pantau laporan | US-008: Sebagai mahasiswa/dosen, saya ingin melaporkan masalah dengan bukti dan memantau status agar mengetahui penanganannya. | Lokasi manual/QR/denah, termasuk area umum; kategori, deskripsi dan minimal satu foto; riwayat sendiri; ringkasan kondisi tanpa identitas. | AC-008.1: Laporan lengkap masuk menunggu verifikasi. AC-008.2: Lokasi/kategori/deskripsi/foto yang tidak memenuhi ketentuan ditolak. AC-008.3: Pengguna dapat melihat status sendiri; pengguna lain hanya ringkasan tanpa bukti privat. AC-008.4: Kondisi berbahaya menampilkan arahan menghubungi petugas langsung. |
| PR-009 Penanganan admin | US-009: Sebagai admin, saya ingin memverifikasi dan menangani laporan agar status fasilitas dapat dipertanggungjawabkan. | Bukti, urgensi admin, status, penolakan beralasan, histori, catatan penyelesaian wajib dan foto opsional. | AC-009.1: Admin dapat memverifikasi atau menolak dengan alasan. AC-009.2: Transisi diverifikasi → dalam perbaikan → selesai tercatat. AC-009.3: Penyelesaian tanpa catatan ditolak. AC-009.4: Pengguna biasa tidak dapat mengubah status penanganan. |
| PR-010 Integrasi kondisi ruang | US-010: Sebagai pengguna akademik, saya ingin mengetahui pembatasan ruang yang telah diverifikasi agar tidak memesan ruang yang tidak layak. | Admin memperbarui kondisi inventaris dan dapat menutup/membatasi ruang setelah verifikasi; perubahan digunakan oleh Room Finder dan validasi reservasi. | AC-010.1: Laporan mentah tidak otomatis menutup ruang. AC-010.2: Pembatasan terverifikasi memengaruhi hasil pencarian dan permintaan reservasi yang terkait. AC-010.3: Penyelesaian laporan tidak mengabaikan pembatasan aktif lain. Dampak pada reservasi yang sudah ada mengikuti keputusan terbuka. |

Kategori laporan: AC dan ventilasi; proyektor; komputer; meja dan kursi; listrik dan lampu; toilet dan sanitasi; kerusakan bangunan; keamanan fasilitas.

### 6.4 Must Have — administrasi dan kualitas dasar

| ID / fitur | User story | Spesifikasi produk | Acceptance criteria |
|---|---|---|---|
| PR-011 Pengelolaan layanan | US-011: Sebagai admin, saya ingin mengelola data akademik, inventaris dan reservasi agar informasi layanan konsisten. | Dashboard dasar; pengelolaan akun seeder, data akademik, ruangan, jadwal mingguan dan pengecualian, inventaris hybrid; seluruh reservasi, kebijakan ruang, batas pengguna, penutupan sementara; pengaturan operasional terkait. | AC-011.1: Admin dapat mengelola data yang menjadi dasar layanan dan perubahan terbaca di mobile. AC-011.2: Perubahan jadwal tidak menciptakan konflik yang melanggar aturan. AC-011.3: Admin dapat meninjau/membatalkan reservasi dan mengubah batas/kebijakan. AC-011.4: Statistik dasar konsisten dengan data sumber. |
| PR-012 Dynamic Map Management | US-012: Sebagai admin, saya ingin mengelola denah dan graf tanpa mengubah kode Flutter agar lokasi dapat ditambah. | Level 2: gedung/koordinat, lantai, denah/skala, ruang; klik node, edge melalui formulir, QR strategis, draft-validasi-publikasi. | AC-012.1: Admin dapat menyimpan draft dan menentukan node/edge. AC-012.2: Graf tidak lengkap/tidak terhubung sesuai aturan validasi tidak dapat dipublikasikan. AC-012.3: Graf valid yang dipublikasikan dapat dibaca mobile. AC-012.4: Draft tidak muncul pada akses publik. |
| PR-013 Keamanan, integritas dan kualitas inti | US-013: Sebagai pengguna, saya ingin data dan layanan terlindungi serta aplikasi mudah digunakan agar dapat mempercayai prototipe. | API/DB konsisten, RBAC, password hashing, token aman, validasi upload, HTTPS online, session/CSRF, rate limiting, transaksi/locking, UI dasar konsisten dan dapat digunakan. | AC-013.1: Akses API tanpa hak dan akses objek privat pengguna lain ditolak. AC-013.2: Upload invalid ditolak; bukti privat hanya tersedia bagi pihak berhak. AC-013.3: Tidak ada kredensial di repository dan posisi perjalanan tidak tersimpan di server. AC-013.4: Tiga alur inti tidak crash pada skenario demo; tampilan tidak overflow, error/loading/empty jelas. AC-013.5: APK dapat diinstal, admin dapat diakses dan dokumentasi sesuai hasil aktual. |

### 6.5 Should Have

| ID / fitur | User story | Spesifikasi produk | Acceptance criteria |
|---|---|---|---|
| PR-014 PDR, map matching dan rerouting | US-014: Sebagai pengguna indoor, saya ingin melihat estimasi perpindahan agar tidak terus memilih posisi manual. | Deteksi langkah, estimasi panjang langkah/arah, koreksi ke jalur dan rerouting ketika deviasi memenuhi ambang; proses di perangkat. | AC-014.1: Pada area uji terukur, marker diperbarui berdasarkan estimasi gerak. AC-014.2: Penyimpangan yang memenuhi ambang memicu perhitungan ulang; noise kecil tidak terus memicu reroute. AC-014.3: QR/manual dapat mengoreksi posisi; label eksperimental jelas. Ambang dan metode uji belum dikunci. |
| PR-015 Rekomendasi alternatif | US-015: Sebagai pengguna akademik, saya ingin alternatif waktu/ruang ketika permintaan bentrok agar dapat menyusun kelas pengganti. | Rekomendasi berbasis aturan, bukan AI; semua kandidat diperiksa terhadap syarat reservasi. | AC-015.1: Kandidat memenuhi konflik, kapasitas, kondisi dan kebijakan relevan. AC-015.2: Jika tidak ada kandidat, tampilkan keadaan kosong; pemilihan alternatif tetap divalidasi ulang saat reservasi. |
| PR-016 Jadwal pribadi | US-016: Sebagai mahasiswa/dosen, saya ingin melihat jadwal saya tanpa memasukkan ulang data. | Jadwal berdasarkan kelas/identitas dosen, periode dan pengecualian tanggal. | AC-016.1: Jadwal sesuai akun dan periode. AC-016.2: Pengecualian tanggal tercermin pada tampilan. |
| PR-017 Schedule to Route | US-017: Sebagai pengguna akademik, saya ingin langsung menuju ruang dari jadwal. | Tombol navigasi dari detail jadwal ke tujuan ruang. | AC-017.1: Tujuan yang dibuka sesuai ruang jadwal; jika tujuan tidak tersedia, tampilkan pesan, bukan rute keliru. |
| PR-018 Smart QR kontekstual | US-018: Sebagai pengguna, saya ingin QR membuka konteks lokasi agar dapat memilih layanan yang relevan. | Posisi, info lokasi, navigasi, kondisi/pelaporan dan reservasi sesuai role. | AC-018.1: QR valid membuka lokasi terkait. AC-018.2: Tamu hanya memperoleh tindakan publik; pengguna akademik memperoleh tindakan yang diizinkan. |
| PR-019 In-app notification | US-019: Sebagai pengguna akademik, saya ingin mengetahui perubahan yang memengaruhi aktivitas saya. | Pusat notifikasi, histori dan pengingat; daftar pemicu di §7. | AC-019.1: Pemicu yang tersedia menghasilkan notifikasi bagi akun terdampak. AC-019.2: Notifikasi dapat dilihat saat aplikasi dibuka/diperbarui. AC-019.3: Notifikasi privat tidak dapat dibaca akun lain; tidak mengklaim push/background. |
| PR-020 Dukungan laporan | US-020: Sebagai pengguna akademik, saya ingin mendukung laporan serupa agar tidak membuat duplikasi yang tidak perlu. | Temukan laporan aktif berdasarkan lokasi/fasilitas/kategori; dukungan dan bukti tambahan; admin melihat jumlah pendukung. | AC-020.1: Laporan serupa aktif menawarkan dukungan. AC-020.2: Satu akun tidak dapat mendukung berulang. AC-020.3: Bukti tambahan terlindungi dan terkait laporan yang benar. |
| PR-021 Analitik dasar | US-021: Sebagai admin, saya ingin meninjau pola reservasi dan kerusakan agar dapat memahami aktivitas layanan. | Enam indikator sesuai §7; agregasi data sumber, tanpa ML. | AC-021.1: Nilai grafik cocok dengan fixture data uji. AC-021.2: Data kosong ditangani. AC-021.3: Jam terpadat dilabeli berdasarkan jadwal, bukan okupansi fisik. |

### 6.6 Could Have

| ID / fitur | User story | Spesifikasi produk | Acceptance criteria |
|---|---|---|---|
| PR-022 Kalender akademik | US-022: Sebagai pengguna akademik, saya ingin melihat jadwal dan kegiatan dalam kalender. | Jadwal/reservasi otomatis ditambah kegiatan admin; admin memiliki tampilan tabel dan kalender jadwal sesuai cakupan rilis. | AC-022.1: Kegiatan, jadwal dan reservasi yang relevan muncul pada tanggal benar; perubahan admin tercermin. |
| PR-023 Favorit | US-023: Sebagai pengguna akademik, saya ingin menyimpan lokasi agar mudah ditemukan kembali. | Tambah/hapus favorit ruang/lokasi pribadi. | AC-023.1: Favorit tersimpan untuk akun terkait dan dapat dihapus; tidak membuka data yang tidak berhak. |
| PR-024 Pengumuman gedung | US-024: Sebagai pengguna akademik, saya ingin membaca informasi operasional gedung. | Pengumuman gedung/fasilitas oleh admin. | AC-024.1: Pengumuman admin tampil pada layanan yang berhak setelah pembaruan data. |
| PR-025 Profil lengkap | US-025: Sebagai pengguna akademik, saya ingin melihat dan mengelola profil serta preferensi saya. | Nama, NIM/NIP, prodi, kelas jika relevan, foto, email, telepon, ubah password dan preferensi notifikasi. | AC-025.1: Data akun sendiri tampil sesuai role. AC-025.2: Perubahan atribut yang diizinkan tersimpan; atribut akademik dilindungi sesuai aturan edit final. |
| PR-026 Kontak dan panduan | US-026: Sebagai pengguna akademik, saya ingin mengetahui cara memakai aplikasi dan menghubungi layanan kampus. | Panduan dan kontak yang dikelola admin. | AC-026.1: Informasi yang dikonfigurasi dapat dibaca; kontak dummy ditandai jika belum valid. |
| PR-027 Feedback penyelesaian | US-027: Sebagai pelapor, saya ingin mengonfirmasi apakah fasilitas berfungsi kembali. | Feedback opsional pada laporan selesai; admin melihat tanggapan. | AC-027.1: Pelapor dapat memberikan konfirmasi pada laporan yang memenuhi syarat; admin dapat melihatnya. |
| PR-028 Pesan laporan | US-028: Sebagai admin/pelapor, saya ingin informasi tambahan terkait laporan tersedia dalam konteksnya. | Admin mengirim pesan terkait laporan; usulan detail laporan, bukan live chat. | AC-028.1: Pesan admin tersedia untuk pelapor yang tepat dan tidak terlihat pengguna lain. |
| PR-029 Export | US-029: Sebagai admin, saya ingin mengunduh data untuk rekap. | Excel/CSV sesuai cakupan data yang disepakati. | AC-029.1: File dapat dibuka dan data sesuai sumber; akses hanya admin. |
| PR-030 Audit log | US-030: Sebagai admin, saya ingin menelusuri perubahan penting. | Publikasi gedung, penutupan ruang, perubahan jadwal dan pembatalan. | AC-030.1: Perubahan penting menghasilkan catatan aksi, pelaku dan waktu yang dapat ditinjau admin. |
| PR-031 Bahasa Inggris | US-031: Sebagai pengguna, saya ingin memilih bahasa antarmuka. | Bahasa Indonesia/Inggris; konten admin tetap bahasa asal. | AC-031.1: Label antarmuka berubah sesuai pilihan; konten asli tidak diterjemahkan otomatis. |
| PR-032 Tema visual | US-032: Sebagai pengguna, saya ingin memilih tema yang nyaman. | Light, dark, system dan pilihan manual. | AC-032.1: Tema sesuai pilihan/perangkat; teks, ikon dan status tetap terbaca. |
| PR-033 Onboarding dan animasi tambahan | US-033: Sebagai pengguna baru, saya ingin mengenali fitur sebelum memakai aplikasi. | Tiga halaman pengenalan pertama kali, transisi ringan dan animasi fungsional. | AC-033.1: Onboarding muncul pada penggunaan pertama dan berakhir di welcome. AC-033.2: Animasi tidak mengganggu keterbacaan atau alur utama. |

### 6.7 Perluasan lintas modul — prioritas belum dikunci

| ID / fitur | User story | Spesifikasi produk | Acceptance criteria |
|---|---|---|---|
| PR-034 Universal Search | US-034: Sebagai pengguna, saya ingin mencari objek yang relevan dari satu tempat. | Gedung, ruangan, fasilitas dan jadwal sesuai hak akses. | AC-034.1: Hasil sesuai kata kunci dan role; pencarian tamu tidak membocorkan data akademik atau fasilitas privat. |
| PR-035 Aktivitas terpadu | US-035: Sebagai pengguna akademik, saya ingin melihat riwayat aktivitas dari satu halaman. | Riwayat reservasi, laporan dan notifikasi; tanpa riwayat koordinat atau scan QR. | AC-035.1: Riwayat akun sendiri tampil konsisten dengan data sumber; fitur notifikasi mengikuti ketersediaan PR-019. |

Pencarian lokasi dasar PR-002 dan riwayat transaksi inti PR-007/008 tidak bergantung pada penyelesaian PR-034/035.

## 7. Aturan lintas modul dan integrasi

### 7.1 Reservasi dan kalender

- Jadwal kuliah berulang mingguan dalam periode akademik, dengan pengecualian tanggal. Kelas pengganti dan reservasi satu kali menggunakan tanggal spesifik.
- Konflik interval: `existing_start < requested_end AND existing_end > requested_start`. Pemeriksaan mencakup ruang, dosen dan kelas relevan. Untuk tujuan nonkelas, atribut akademik hanya digunakan jika relevan. Backend memeriksa ulang secara transaksional, termasuk perubahan jadwal admin.
- Batas jumlah reservasi aktif, durasi, horizon, kebijakan lab, jam operasional dan kapasitas diterapkan sesuai konfigurasi. Nilai 2 reservasi, 180 menit, 7 hari pernah disebut sebagai contoh, bukan nilai final.
- Status operasional disimpan, ketersediaan temporal dihitung; pembatasan setelah verifikasi memengaruhi pemesanan baru sesuai cakupan pembatasan. Kebijakan untuk booking aktif yang terdampak belum diputuskan.

### 7.2 Laporan dan privasi

```mermaid
stateDiagram-v2
    [*] --> Menunggu_verifikasi
    Menunggu_verifikasi --> Diverifikasi
    Menunggu_verifikasi --> Ditolak: Alasan penolakan
    Diverifikasi --> Dalam_perbaikan
    Dalam_perbaikan --> Selesai: Catatan wajib
    Selesai --> [*]
    Ditolak --> [*]
```

Tidak ada status reopen yang disepakati. Feedback merupakan konfirmasi opsional, bukan rating atau pembukaan ulang otomatis. Bukti privat hanya diakses pemilik yang berhak dan admin; dukungan serta bukti tambahan tidak mengubah kepemilikan laporan. Urgensi ditetapkan admin. Laporan tidak otomatis menutup ruang.

### 7.3 Notifikasi (Should)

| Pemicu | Penerima yang relevan | Perilaku |
|---|---|---|
| Perubahan status laporan | Pelapor | Status terbaru dapat dibuka |
| Perubahan jadwal ruang | Pengguna akademik terdampak | Informasi perubahan |
| Penutupan ruang | Pengguna terdampak | Informasi pembatasan |
| Konfirmasi reservasi | Pemilik reservasi | Konfirmasi dan rujukan reservasi |
| Pembatalan reservasi | Pemilik/pihak terdampak | Informasi pembatalan |
| Pengingat reservasi | Pemilik | Pengingat tersedia in-app sesuai waktu yang nanti ditetapkan |
| Permintaan feedback | Pelapor | Ajakan konfirmasi setelah selesai apabila PR-027 tersedia |

Pesan admin dapat muncul dalam konteks laporan; notifikasi pesan bukan pemicu tambahan yang telah dikunci. Preferensi notifikasi mengikuti cakupan fitur profil dan aturan yang akan dirinci di SRS. Tidak ada push notification, FCM atau jaminan notifikasi ketika aplikasi ditutup.

### 7.4 Dashboard, konfigurasi dan analitik

Dashboard admin menampilkan jumlah pengguna, gedung dan ruangan, status ketersediaan, total reservasi, reservasi hari ini, laporan aktif, laporan selesai, kondisi fasilitas. Semua statistik bersumber dari data yang sama dengan layanan operasional. Pengaturan admin mencakup batas reservasi, informasi aplikasi, kontak layanan, jam operasional, kategori laporan dan pengumuman; implementasinya mengikuti prioritas modul terkait.

| Indikator analitik (PR-021) | Definisi produk / usulan pengukuran |
|---|---|
| Ruang paling sering direservasi | Jumlah reservasi per ruang pada periode terpilih |
| Jam penggunaan terpadat | Jumlah atau durasi penggunaan terjadwal per interval; bukan sensor kehadiran |
| Kategori kerusakan terbanyak | Jumlah laporan per kategori |
| Ruang dengan laporan terbanyak | Jumlah laporan yang terkait dengan ruang |
| Persentase penyelesaian laporan | Jumlah laporan selesai dibagi jumlah laporan dalam cakupan yang ditentukan, dikali 100% |
| Tren laporan kerusakan | Jumlah laporan menurut periode waktu |

Definisi filter, status reservasi yang dihitung, perlakuan laporan ditolak dan batas periode perlu disepakati pada SRS agar agregasi konsisten. Jika penyebut nol, tampilkan keadaan tidak ada data. Tidak memerlukan tabel grafik khusus.

## 8. Pengalaman pengguna dan struktur informasi

### 8.1 Arah visual

Modern Minimalist + Smart Campus Dashboard + Map-Centric; Indigo Tech, Manrope, konsep logo C (Education + Navigation Path), tagline Find Your Way, Make Your Day. Mobile dan admin berbagi identitas dengan layout sesuai platform. Logo final, token visual, wireframe dan referensi belum dikunci.

Gunakan hierarki alami, ruang yang konsisten, warna indigo proporsional, ikon fungsional, komponen reusable, state loading/error/empty. Hindari gradient/glassmorphism berat, kartu bertumpuk tanpa fungsi, dekorasi berlebihan dan microcopy promosi. Referensi PNG/SVG/link dapat digunakan ketika tersedia.

### 8.2 Struktur mobile target

| Area | Isi dan tindakan |
|---|---|
| Splash / welcome | Login atau lanjut sebagai tamu; onboarding pertama kali jika tersedia |
| Beranda | Shortcut layanan; jadwal berikutnya dan reservasi aktif jika tersedia |
| Peta | Fullscreen, cari lokasi, GPS/QR/manual, pilih lantai, instruksi dan koreksi posisi |
| Ruangan | Daftar/peta, detail, ketersediaan, reservasi dan alternatif jika tersedia |
| Aktivitas | Riwayat reservasi/laporan/notifikasi, mengikuti prioritas fitur |
| Profil | Identitas dasar dan logout; profil lengkap dan preferensi jika tersedia |
| Laporan | Entry dari shortcut/detail lokasi, formulir foto, detail dan riwayat laporan |

Bottom navigation target: Beranda, Peta, Ruangan, Aktivitas, Profil. Guest disederhanakan dan hanya menampilkan layanan publik. Apabila halaman aktivitas terpadu tertunda, riwayat inti tetap tersedia dari modul masing-masing. Bahasa Indonesia dan light mode adalah dasar MVP; Inggris dan dark/system mengikuti Could. Konten admin tetap dalam bahasa asal.

### 8.3 Struktur web admin target

Sidebar responsif dengan Dashboard; Pengguna dan Akademik; Gedung/Lantai/Ruangan; Denah/Node/Edge/QR; Jadwal dan Reservasi; Inventaris/Laporan; Kalender dan Pengumuman; Analitik/Export/Audit; Pengaturan. Menu opsional mengikuti cakupan rilis, bukan halaman kosong yang mengklaim fitur selesai. Admin mengelola data awal dari seeder, tanpa impor Excel wajib.

### 8.4 Aksesibilitas dan feedback interaksi

Teks terbaca, target sentuh nyaman, kontras baik, ikon disertai teks, pesan kesalahan jelas, teks mengikuti pengaturan perangkat, penggunaan satu tangan dan konfirmasi tindakan penting. Status sebaiknya juga memakai label, bukan hanya warna. Kesalahan jaringan tidak boleh ditampilkan sebagai keberhasilan transaksi. Desain final diturunkan ke UI/UX Design Guidelines dan direview pada perangkat target.

## 9. Kebutuhan kualitas dan batas teknis

| ID | Kebutuhan produk lintas fitur | Pemeriksaan penerimaan |
|---|---|---|
| Q-01 | Functional First; tiga alur inti terintegrasi | Demo end-to-end tanpa crash pada skenario utama |
| Q-02 | Konsistensi visual, aksesibilitas dan feedback | Review internal light mode dan fitur tema jika tersedia; uji layout pada perangkat target |
| Q-03 | Privasi dan keamanan sejak awal | Uji role, kepemilikan objek, upload, token, session dan secret repository |
| Q-04 | Integritas dan konsistensi data | Uji pembaruan data, konflik interval, concurrency dan status operasional |
| Q-05 | Online dengan penanganan koneksi | Refresh/polling selektif saat aktif; error jelas ketika tidak dapat mengakses server |
| Q-06 | Maintainability dan skalabilitas seperlunya | Review modularitas, kontrak API, kemampuan menambah gedung melalui admin |
| Q-07 | Transparansi simulasi dan keterbatasan | Label denah dummy/PDR eksperimental; tidak mengklaim occupancy fisik atau akurasi terverifikasi |
| Q-08 | Release dan pemahaman tim | APK terinstal, admin berjalan, seeder konsisten, dokumentasi dan demo sesuai fitur nyata |

Tidak ada target latency, SLA, jumlah pengguna simultan atau angka akurasi yang telah disepakati. Nilai kuantitatif baru hanya ditetapkan bila diperlukan untuk pengujian dan disetujui tim.

Batas teknis mengikuti RB §10–11: Laravel modular monolith, Flutter feature-first/MVVM/Riverpod, Blade/Tailwind/Alpine, REST JSON, Sanctum mobile dan session web, MySQL, Storage lokal, GPS/QR/Dijkstra/PDR di perangkat; reservasi dan laporan di backend. Koordinat posisi pengguna hanya sementara di perangkat. Android-first, online preferred dengan LAN fallback. Izin lokasi, kamera/galeri dan sensor hanya ketika diperlukan. Versi yang dilaporkan pengguna dan pilihan paket perlu diverifikasi saat setup; tidak ada klaim telah diuji. Reuse library lama hanya jika relevan dan kompatibel.

## 10. Data demonstrasi

| Data | Baseline |
|---|---|
| Gedung/lantai/ruangan | 1 / 2 / 12 dummy |
| Akun | 30 mahasiswa, 5 dosen, 1 admin |
| Data historis | 3 bulan |
| Data akademik | Prodi, kelas, mata kuliah, periode, jadwal mingguan dan pengecualian yang diperlukan |
| Pemetaan | Denah, skala, node, edge, QR checkpoint |
| Layanan | Inventaris, reservasi, laporan, kalender, notifikasi |

Data lain mengikuti kebutuhan skenario; tidak menggunakan identitas nyata. Seeder perlu menyediakan kasus slot bebas, bentrok ruang/dosen/kelas, kapasitas kurang, ruang ditutup, laporan aktif/selesai, graf lintas lantai dan edge nonaktif. Jumlah tabel kandidat RB bukan jumlah wajib. Data analytics menggunakan query agregasi; detail skema dan fixture ditetapkan pada ERD/Data Dictionary.

## 11. Strategi rilis dan penerimaan

Tim dua orang, intermediate, 4–5 jam/orang/hari; development utama 10 hari (80–100 person-hours), sisa waktu stabilisasi. Backend dan mobile paralel berdasarkan kontrak API, monorepo, feature branch dan pull request. Usulan pembagian: developer 1 mobile/UI/navigasi/APK; developer 2 backend/API/database/admin/deployment; keduanya integrasi, review, testing dan dokumentasi. AI digunakan dengan review manusia.

| Tanggal 2026 | Milestone target |
|---|---|
| 21–23 Nov | Dokumentasi awal, setup, design system, seeder, auth, kontrak API |
| 24–25 Nov | Denah, graf, QR, GPS, Dijkstra lintas lantai |
| 26–27 Nov | Room Finder, reservasi/validasi; alternatif dan PDR hanya setelah inti stabil |
| 28–30 Nov | Pelaporan, admin, integrasi, fitur prioritas jika memungkinkan |
| 1 Des | Feature freeze, integration testing |
| 2–3 Des | Bug fixing, visual polish, deployment, testing dan APK |
| 4 Des | Dokumentasi dan latihan presentasi |
| 5 Des | Pengumpulan |

### Release gate

- Seluruh Must dan AC-B01–10 lulus pada cakupan prototipe, atau kekurangan dicatat secara eksplisit sebagai gap terhadap target (bukan lulus).
- Should/Could yang masuk rilis diuji; yang belum selesai ditandai deferred.
- Uji manual, Postman dan automated tests pada fungsi kritis, terutama otorisasi dan reservasi. Catat expected/actual, perangkat, tanggal, status dan bukti.
- Deployment online diutamakan; demo LAN diuji sebagai cadangan. Final deliverables: APK, source Flutter/Laravel, migration/database dan seeder, GitHub, dokumentasi, website admin online sebagai target.
- Satu anggota menjelaskan fitur, satu teknologi yang benar-benar diimplementasikan. Slide/video tidak menjadi deliverable wajib.

Jika terjadi keterlambatan, sederhanakan implementasi inti tanpa menghilangkan alur utama, tunda fitur tambahan dan pertahankan keamanan serta visual dasar. Jangan menambah fitur setelah feature freeze tanpa keputusan kritis yang dicatat.

## 12. Requirement traceability

Matriks ini menghubungkan sumber bisnis ke seluruh requirement produk, user story dan acceptance criteria. Rentang ID bersifat inklusif. ID teknis SRS dan test case aktual belum ditetapkan; gunakan ID PR/AC ini sebagai referensi ketika menyusunnya.

| BRD | RB § | PR / US (nomor sama) | AC fitur (prefix) | Journey / kriteria bisnis |
|---|---|---|---|---|
| BR-01 | 2, 10 | 001 | AC-001 | J-01, AC-B01 |
| BR-02 | 3–4 | 002–004 | AC-002–004 | J-01, AC-B02 |
| BR-03 | 3–4 | 012 | AC-012 | J-04, AC-B02, AC-B06 |
| BR-04 | 5 | 005 | AC-005 | J-02, AC-B03 |
| BR-05 | 5 | 006–007 | AC-006–007 | J-02, AC-B03 |
| BR-06 | 5, 8 | 011 | AC-011 | J-02, AC-B03 |
| BR-07 | 6 | 008 | AC-008 | J-03, AC-B04 |
| BR-08 | 6, 8 | 009 | AC-009 | J-03, AC-B04 |
| BR-09 | 5–6 | 010 | AC-010 | J-03/J-05, AC-B05 |
| BR-10 | 8 | 011–012 | AC-011–012 | J-04, AC-B06 |
| BR-11 | 2, 10–11 | 001, 006, 013 | AC-001/006/013 | AC-B01, AC-B07 |
| BR-12 | 4 | 014 | AC-014 | J-01 |
| BR-13 | 5 | 015 | AC-015 | J-02 |
| BR-14 | 7 | 016–017 | AC-016–017 | J-02/J-05 |
| BR-15 | 7 | 018 | AC-018 | J-01/J-03 |
| BR-16 | 7 | 019 | AC-019 | J-02/J-03 |
| BR-17 | 6 | 020 | AC-020 | J-03 |
| BR-18 | 8 | 021 | AC-021 | BO-05 |
| BR-19 | 7–8 | 022–026 | AC-022–026 | BO-01, BO-04 |
| BR-20 | 6, 8 | 027–028 | AC-027–028 | J-03 |
| BR-21 | 8 | 029–030 | AC-029–030 | BO-05 |
| BR-22 | 9 | 031–033 | AC-031–033 | BO-06, AC-B08 |
| Lintas modul BRD §6/6.1 | 7, 9 | 034–035 | AC-034–035 | BO-01, BO-04 |
| BO-06 / BRD §6.1, §10 | 9–14, 16 | 013; Q-01–08 | AC-013; release gate | AC-B08–10 |

### Matriks aturan bisnis

| Aturan BRD | Requirement produk penegak |
|---|---|
| RULE-01–02 | PR-001, PR-013, PR-018, PR-034 |
| RULE-03–04 | PR-002–004, PR-012 |
| RULE-05–08 | PR-005–007, PR-010–011, PR-015 |
| RULE-09–12 | PR-008–010, PR-013 |
| RULE-13 | PR-020 |
| RULE-14 | PR-013–014, PR-019, PR-035 |
| RULE-15 | PR-008 |

Contoh alur keterlacakan: `BR-05 → PR-006 → AC-006.4 → SRS (ID kelak) → test case concurrency (ID kelak) → bukti aktual`. Jangan menciptakan ID SRS atau hasil pengujian yang belum ada.

## 13. Risiko, dependensi dan keputusan terbuka

Risiko mengikuti BRD R-01–09: cakupan berlebih, drift PDR, denah dummy disalahartikan, reservasi ganda, ketidaksinkronan fasilitas, kebocoran data, keterlambatan integrasi, kegagalan hosting dan desain/kode tidak konsisten. Mitigasi: MoSCoW, fallback QR/manual, label simulasi, validasi transaksional, status operasional tunggal, akses server, API contract, demo LAN dan design system/review manusia.

Dependensi utama (BRD DEP-01–07): perangkat Android dan sensor, data denah/skala/graf/QR, seeder akademik/fasilitas, runtime kompatibel, kontrak API, provider peta/jaringan, hosting yang mendukung HTTPS/storage/scheduler/backup.

| ID | Keputusan belum dikunci | Dampak dan tindak lanjut |
|---|---|---|
| OD-01 | Batas aktif, durasi, horizon, jam operasional, kebijakan lab, granularitas slot/buffer | PR-006/007/011/015; SRS menetapkan aturan/config awal |
| OD-02 | Pengecualian kelas, pemindahan jadwal dan penutupan terhadap reservasi aktif | PR-006/010/011/016; SRS, jangan otomatis membatalkan tanpa aturan |
| OD-03 | Denah/skala/graf/QR simulasi, routing outdoor, tile dan atribusi | PR-002–004/012; System Architecture dan desain data |
| OD-04 | Metode kalibrasi PDR, heading, ambang reroute dan skenario uji | PR-014; desain teknis/testing; fallback tetap tersedia |
| OD-05 | Prioritas Universal Search dan aktivitas terpadu; prioritas rinci tampilan kalender admin | PR-022/034/035; tim menyepakati backlog tanpa menghambat Must |
| OD-06 | Hak edit atribut profil, preferensi notifikasi, waktu reminder dan penerima detail | PR-019/025; SRS; data akademik admin-only masih usulan baseline |
| OD-07 | Validasi media (tipe/ukuran), endpoint, pagination, error dan polling | PR-008/013/019; SRS & API Specification |
| OD-08 | Definisi filter analitik, denominator, status yang dihitung dan cakupan export | PR-021/029; SRS dan Data Dictionary |
| OD-09 | Skema fisik, indeks, locking strategy, seed dan backup/restore | Database Design/System Architecture |
| OD-10 | Versi runtime dan paket kompatibel dari proyek terdahulu | Setup, System Architecture, README |
| OD-11 | Logo final, design tokens, referensi visual dan wireframe | UI/UX Guidelines |
| OD-12 | Hosting, HTTPS, storage persisten, scheduler dan backup | Roadmap/README; LAN fallback |

Keputusan terbuka tidak membatalkan requirement gathering tahap 1–12. Ini merupakan rincian produk/implementasi yang perlu diputuskan saat menurunkan spesifikasi, bukan fitur tambahan atau kebijakan yang sudah disetujui.

## 14. Pengelolaan perubahan dan riwayat versi

RB adalah single source of truth; BRD menetapkan kebutuhan bisnis; PRD menerjemahkan kebutuhan menjadi pengalaman dan perilaku produk. Berikutnya SRS mendetailkan FR/NFR, business rules dan acceptance criteria teknis; Architecture, Database Design, Use Case, Activity, API, UI/UX, Roadmap, Testing dan README mengikuti sesuai kebutuhan.

Perubahan mencatat ID terdampak, alasan, dampak scope/waktu/risiko, keputusan tim dan status. AI coding tools harus membaca dokumen acuan, menghindari perubahan kontrak atau refactoring besar tanpa alasan, menjaga privasi dan menguji perubahan sebelum menyatakan selesai. Tidak menambah fitur di luar baseline hanya untuk mengikuti tren teknologi.

| Versi | Tanggal | Catatan |
|---|---|---|
| 1.0 | 21 November 2026 | PRD pertama berdasarkan RB dan BRD v1.0: persona, journey, 35 kebutuhan produk, user stories, MoSCoW, acceptance criteria, kualitas, rilis dan traceability |

**Sumber:** `UniPath_Requirement_Baseline_v1.0.md` §0–17 dan `UniPath_BRD_v1.0.md` §1–16. Persona, ID fitur, user stories dan kriteria penerimaan adalah elaborasi dokumentasi atas kebutuhan yang disepakati, bukan temuan riset pengguna atau fitur baru. Usulan dan keputusan terbuka dibedakan dari keputusan final.
