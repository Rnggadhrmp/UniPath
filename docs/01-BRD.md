# Business Requirements Document (BRD)

# UniPath — Smart Campus Assistant

> Find Your Way, Make Your Day

## Kontrol dokumen

| Atribut | Keterangan |
|---|---|
| ID dokumen | UNIPATH-BRD-001 |
| Versi | 1.0 |
| Tanggal | 21 November 2026 |
| Status | Baseline kebutuhan bisnis; belum merupakan persetujuan eksternal atau bukti implementasi |
| Jenis proyek | Prototipe aplikasi pendidikan (Smart Campus) |
| Studi kasus | Gedung Dekanat Lama (Lab. Terpadu), Fakultas Teknik Universitas Negeri Padang (UNP) |
| Pemilik proyek | Tim pengembang UniPath (2 anggota) |
| Deadline | 5 Desember 2026 |
| Dokumen acuan | `UniPath_Requirement_Baseline_v1.0.md` |

## Daftar isi

1. Ringkasan eksekutif
2. Latar belakang dan permasalahan
3. Tujuan dan manfaat bisnis
4. Stakeholder dan pengguna
5. Ruang lingkup bisnis
6. Kebutuhan bisnis
7. Proses bisnis yang diusulkan
8. Aturan bisnis
9. Prioritas dan batas MVP
10. Kriteria keberhasilan
11. Batasan, asumsi dan dependensi
12. Risiko dan mitigasi
13. Rencana pelaksanaan dan deliverables
14. Tata kelola perubahan dan penerimaan
15. Ketertelusuran dan keputusan terbuka
16. Riwayat versi

---

## 1. Ringkasan eksekutif

UniPath adalah prototipe Smart Campus Assistant yang mengintegrasikan navigasi kampus, pencarian dan penjadwalan ruangan, serta pelaporan fasilitas dalam satu sistem. Produk ditujukan bagi mahasiswa, termasuk mahasiswa baru, dosen, dan pengunjung umum, dengan website khusus admin untuk pengelolaan layanan.

Tiga modul utama adalah **Campus Navigation**, **Smart Room Finder & Scheduling**, dan **Facility Reporting**. Integrasinya memungkinkan pengguna menemukan lokasi akademik, mengetahui ketersediaan ruangan berdasarkan jadwal dan kondisi operasional, serta melaporkan kerusakan yang dapat memengaruhi penggunaan ruangan setelah diverifikasi admin.

Proyek menggunakan satu gedung dengan dua lantai dan area sekitar sebagai studi kasus. Denah, akun, jadwal dan data operasional menggunakan simulasi. Prototipe tidak dimaksudkan sebagai layanan resmi UNP, peta gedung terverifikasi, maupun sistem siap produksi. Keberhasilan proyek diukur dari berfungsinya tiga alur inti secara terintegrasi, kualitas pengalaman pengguna, konsistensi data, dan kemampuan tim menjelaskan teknologi yang benar-benar digunakan.

## 2. Latar belakang dan permasalahan

Aktivitas akademik memerlukan informasi lokasi, jadwal ruangan dan kondisi fasilitas yang mudah diakses. UniPath dirancang untuk mengatasi kebutuhan tersebut melalui satu pintu layanan, khususnya pada situasi mahasiswa mencari kelas, menyusun kelas pengganti atau menemukan fasilitas yang tidak berfungsi.

Permasalahan berikut merupakan skenario kebutuhan yang dirumuskan dalam Requirement Baseline, bukan hasil survei atau temuan empiris mengenai UNP.

| ID | Permasalahan yang dituju | Dampak potensial |
|---|---|---|
| BP-01 | Pengguna belum mengenal lokasi ruangan atau jalur antarlantai | Kesulitan menemukan tujuan akademik |
| BP-02 | Informasi ketersediaan ruangan perlu mempertimbangkan beberapa jadwal sekaligus | Bentrok penggunaan ruangan, dosen atau kelas |
| BP-03 | Kelas pengganti memerlukan waktu dan ruangan yang sesuai | Pencarian alternatif secara manual menjadi kurang praktis |
| BP-04 | Kerusakan fasilitas memerlukan pelaporan, verifikasi dan pemantauan status | Pengguna kurang mengetahui kondisi fasilitas atau perkembangan penanganan |
| BP-05 | Informasi kondisi fasilitas dan reservasi perlu konsisten | Ruangan yang dibatasi berpotensi tetap dipilih pengguna |
| BP-06 | Pengelola memerlukan gambaran data layanan dan aktivitas | Sulit meninjau pola penggunaan ruangan dan pelaporan tanpa rekap yang terstruktur |

## 3. Tujuan dan manfaat bisnis

### 3.1 Tujuan

| ID | Tujuan bisnis | Hasil yang diharapkan |
|---|---|---|
| BO-01 | Mempermudah mobilitas pengguna | Pengguna dapat menemukan tujuan dan memperoleh petunjuk navigasi outdoor maupun indoor pada cakupan prototipe |
| BO-02 | Meningkatkan efisiensi penjadwalan ruangan | Ketersediaan dapat diperiksa dan reservasi yang tidak memenuhi aturan dapat ditolak |
| BO-03 | Mempermudah pelaporan fasilitas | Mahasiswa dan dosen dapat menyampaikan bukti kerusakan dan memantau penanganan laporan |
| BO-04 | Mengintegrasikan layanan kampus | Status operasional ruangan, jadwal, reservasi dan laporan digunakan secara konsisten |
| BO-05 | Mendukung pengelolaan dan pengambilan keputusan | Admin dapat mengelola data serta meninjau statistik dan analitik sesuai prioritas |
| BO-06 | Menghasilkan proyek pendidikan yang layak didemonstrasikan | Prototipe stabil, visual baik, terdokumentasi dan dapat dijelaskan oleh dua anggota tim |

### 3.2 Manfaat yang diharapkan

- Mahasiswa dan dosen: lebih mudah menemukan lokasi, memeriksa jadwal, mencari ruang alternatif dan melaporkan fasilitas.
- Mahasiswa baru dan pengunjung: akses navigasi tanpa kewajiban memiliki akun akademik bagi tamu.
- Admin: pengelolaan data, reservasi, laporan dan status fasilitas melalui dashboard terpusat.
- Tim pengembang dan dosen: demonstrasi pemanfaatan teknologi yang relevan dengan masalah pendidikan.

Manfaat tersebut adalah sasaran produk, bukan klaim penghematan waktu, peningkatan efisiensi terukur atau dampak yang telah terbukti. Baseline tidak menetapkan target persentase peningkatan maupun pengembalian investasi.

## 4. Stakeholder dan pengguna

| Stakeholder | Kepentingan | Peran dan batas akses |
|---|---|---|
| Mahasiswa, termasuk mahasiswa baru | Mobilitas, jadwal, ruang dan fasilitas | Login NIM; layanan akademik, reservasi sesuai kebijakan, laporan dan aktivitas pribadi |
| Dosen | Jadwal mengajar, ruang dan fasilitas | Login NIP; layanan akademik, reservasi, laporan dan jadwal sesuai identitas dosen |
| Pengunjung umum | Orientasi dan pencarian lokasi | Tanpa login; navigasi, pencarian lokasi, QR dan informasi gedung publik saja |
| Admin / fungsi sarana prasarana | Pengelolaan data dan layanan | Satu jenis role admin melalui website; verifikasi laporan, kebijakan reservasi, pengelolaan gedung dan data |
| Tim pengembang | Penyelesaian proyek dan mutu hasil | Dua anggota bekerja paralel, berkolaborasi pada integrasi, dokumentasi dan pengujian |
| Dosen pengampu | Penilaian proyek | Menerima demonstrasi dan penjelasan fitur serta teknologi; bukan role aplikasi |

Tidak ada role petugas sarana prasarana terpisah. Tidak diasumsikan adanya persetujuan, dukungan operasional atau integrasi resmi dari pihak pengelola UNP.

## 5. Ruang lingkup bisnis

### 5.1 Cakupan produk

| Domain | Cakupan |
|---|---|
| Navigasi | Peta outdoor GPS, denah indoor 2D, jalur terpendek lintas lantai, QR checkpoint, posisi manual, PDR eksperimental dan koreksi rute |
| Smart Room Finder & Scheduling | Informasi ruangan, jadwal, kapasitas, kondisi, pencarian kelas pengganti, validasi konflik, reservasi, pembatalan dan rekomendasi alternatif |
| Facility Reporting | Pelaporan lokasi manual/QR/denah, foto, verifikasi, urgensi, perkembangan status, dukungan laporan serupa, feedback dan pesan terkait laporan |
| Layanan pendukung | Jadwal pribadi, navigasi dari jadwal, pencarian universal, favorit, Smart QR, notifikasi dalam aplikasi, kalender akademik, pengumuman gedung, profil, kontak dan panduan |
| Administrasi | Pengelolaan akun dummy, akademik, gedung, denah, jalur, QR, inventaris, jadwal, reservasi, laporan, konfigurasi, statistik, analitik, export dan audit log |
| Pengalaman pengguna | Antarmuka mobile dan web yang konsisten, mudah digunakan, bilingual, light/dark/system, onboarding dan animasi ringan sesuai prioritas |

### 5.2 Cakupan geografis dan data

Satu gedung studi kasus, dua lantai, 12 ruangan dummy dan area outdoor sekitar gedung. Lokasi mencakup tangga, ruang kelas, laboratorium, ruang dosen, lift, pintu masuk/keluar dan ruang administrasi. Pelaporan juga mendukung area umum yang relevan. Struktur pengelolaan dirancang agar gedung lain dapat ditambahkan kemudian tanpa menjadikan pemetaan seluruh kampus sebagai kewajiban MVP.

Data awal: 30 mahasiswa, 5 dosen, 1 admin, data akademik, graf, QR, inventaris dan tiga bulan histori simulasi. Seluruh identitas dan denah bersifat dummy; jumlah data lainnya mengikuti skenario demonstrasi.

### 5.3 Di luar ruang lingkup MVP

AI Smart Assistant, iOS, integrasi akademik UNP asli, pemetaan seluruh kampus serta validasi akurasi navigasi indoor di lapangan. Tidak ada kebutuhan AR, IoT, microservices, registrasi mandiri, SSO, pelacakan lokasi background, riwayat perjalanan server, mode offline penuh, push notification, QR check-in/out reservasi atau editor CAD lengkap. Aplikasi bukan layanan tanggap darurat.

## 6. Kebutuhan bisnis

ID berikut digunakan untuk ketertelusuran ke PRD, SRS dan pengujian. Prioritas mengikuti baseline; kebutuhan yang mencakup beberapa prioritas dipecah berdasarkan hasil bisnis, bukan jumlah layar atau tabel.

| ID | Kebutuhan bisnis | Tujuan | Prioritas |
|---|---|---|---|
| BR-01 | Menyediakan akses tamu dan akun akademik/admin dengan pembatasan layanan sesuai peran | BO-01, BO-06 | Must |
| BR-02 | Memungkinkan pengguna menemukan lokasi outdoor sekitar gedung dan tujuan indoor pada dua lantai melalui petunjuk rute, QR dan posisi manual | BO-01 | Must |
| BR-03 | Memungkinkan admin mengelola dan mempublikasikan gedung, denah dan jalur yang telah divalidasi | BO-01, BO-05 | Must |
| BR-04 | Menyediakan informasi ketersediaan, jadwal, kapasitas dan kondisi ruangan yang relevan untuk pemilihan ruang | BO-02, BO-04 | Must |
| BR-05 | Memungkinkan mahasiswa/dosen melakukan reservasi dan pembatalan sesuai kebijakan, tanpa konflik ruangan, dosen atau kelas yang relevan | BO-02 | Must |
| BR-06 | Memungkinkan admin meninjau reservasi, mengatur batas dan kebijakan penggunaan serta membatasi ruangan | BO-02, BO-05 | Must |
| BR-07 | Memungkinkan mahasiswa/dosen melaporkan masalah fasilitas dengan lokasi, deskripsi dan minimal satu foto | BO-03 | Must |
| BR-08 | Memungkinkan admin memverifikasi, menentukan urgensi dan menangani laporan serta menjaga riwayat status | BO-03, BO-05 | Must |
| BR-09 | Menjaga konsistensi kondisi fasilitas, pembatasan ruangan dan ketersediaan reservasi berdasarkan keputusan admin | BO-02, BO-04 | Must |
| BR-10 | Menyediakan dashboard pengelolaan data pengguna, akademik, gedung, fasilitas dan layanan | BO-05 | Must |
| BR-11 | Menjaga privasi, keamanan akses, integritas data dan konsistensi pertukaran data antarmodul | BO-04, BO-06 | Must |
| BR-12 | Menyediakan estimasi perpindahan indoor eksperimental dan koreksi rute dengan alternatif QR/manual | BO-01 | Should |
| BR-13 | Memberikan rekomendasi waktu/ruangan alternatif yang memenuhi aturan reservasi | BO-02 | Should |
| BR-14 | Menyediakan jadwal pribadi berdasarkan kelas/dosen serta akses navigasi langsung dari jadwal | BO-01, BO-04 | Should |
| BR-15 | Menampilkan konteks layanan ketika QR lokasi dipindai sesuai hak akses | BO-01, BO-04 | Should |
| BR-16 | Menyampaikan informasi perubahan layanan dan pengingat melalui notifikasi dalam aplikasi | BO-03, BO-04 | Should |
| BR-17 | Memungkinkan pengguna mendukung laporan aktif serupa dan menambahkan bukti | BO-03 | Should |
| BR-18 | Menyediakan analitik dasar penggunaan ruangan dan pelaporan fasilitas | BO-05 | Should |
| BR-19 | Menyediakan kalender lengkap, favorit, pengumuman, profil lengkap, kontak dan panduan | BO-01, BO-04 | Could |
| BR-20 | Menyediakan feedback penyelesaian dan komunikasi admin terkait laporan | BO-03 | Could |
| BR-21 | Menyediakan export Excel/CSV dan audit aktivitas penting | BO-05 | Could |
| BR-22 | Menyediakan bahasa Inggris, dark/system theme, onboarding dan penyempurnaan animasi | BO-06 | Could |

**Kebutuhan lintas modul:** pencarian universal, riwayat reservasi/laporan/notifikasi, desain konsisten dan aksesibilitas merupakan Product Scope. Pencarian lokasi publik serta riwayat yang dibutuhkan untuk alur inti tidak boleh terhambat oleh pengembangan pencarian universal lengkap atau halaman aktivitas terpadu. Baseline tidak menetapkan prioritas tersendiri bagi setiap perluasan tersebut; rinciannya diturunkan dalam PRD tanpa memperluas Must Have.

### 6.1 Kebutuhan kualitas bisnis

- Antarmuka mudah dipahami, memiliki kontras baik, teks terbaca, target sentuh nyaman, pesan kesalahan jelas dan konfirmasi tindakan penting.
- Identitas visual Indigo, Manrope, konsep Education + Navigation Path dan tagline yang konsisten; hindari desain generik/AI slop. Logo dan token final belum ditetapkan.
- Prototipe harus stabil pada skenario demonstrasi, menjaga konsistensi mobile dan admin serta tidak mengekspos data privat.
- Struktur implementasi harus mudah dipelihara, dapat dijelaskan tim dan tidak menambah kompleksitas yang tidak diperlukan.

## 7. Proses bisnis yang diusulkan

Proses berikut merupakan alur target (to-be); bukan deskripsi sistem operasional kampus saat ini.

### 7.1 Navigasi kampus

1. Pengguna masuk sebagai tamu atau pengguna akademik, mencari tujuan yang tersedia sesuai hak akses.
2. Sistem menampilkan peta dan petunjuk outdoor jika diperlukan.
3. Saat memasuki gedung, pengguna mengonfirmasi transisi, memindai QR atau memilih posisi manual.
4. Sistem menampilkan rute indoor terpendek dan instruksi lintas lantai bila diperlukan.
5. Pengguna mengonfirmasi perpindahan lantai. Jika posisi perlu dikoreksi, QR atau pilihan manual tersedia; PDR digunakan apabila fitur eksperimental telah berhasil diimplementasikan.

### 7.2 Pemilihan ruangan dan reservasi

1. Mahasiswa/dosen menentukan ruangan, waktu dan tujuan penggunaan.
2. Sistem memperlihatkan jadwal, kapasitas dan kondisi operasional yang relevan.
3. Sistem memeriksa kebijakan ruangan, batas reservasi, jam operasional, kapasitas dan bentrok jadwal.
4. Apabila valid, permintaan masuk dengan status Diajukan. Admin meninjau, lalu menyetujui atau menolak. Ketersediaan diperiksa kembali saat persetujuan. Rekomendasi alternatif ditampilkan apabila fitur Should tersedia.
5. Pemilik atau admin dapat membatalkan reservasi. Notifikasi in-app diterbitkan apabila modul notifikasi tersedia.

### 7.3 Pelaporan dan penanganan fasilitas

1. Mahasiswa/dosen menentukan lokasi, kategori, deskripsi dan foto kerusakan.
2. Laporan masuk dalam status menunggu verifikasi. Jika fitur dukungan tersedia, pengguna dapat mendukung laporan aktif serupa.
3. Admin menilai bukti, menentukan urgensi dan memverifikasi atau menolak laporan dengan alasan.
4. Admin memperbarui status menjadi dalam perbaikan; bila diperlukan, admin membatasi atau menutup ruangan setelah verifikasi.
5. Kondisi operasional yang diperbarui diperhitungkan oleh Room Finder dan reservasi.
6. Admin menyelesaikan laporan dengan catatan wajib dan foto opsional. Feedback pengguna dan notifikasi mengikuti cakupan implementasi.

### 7.4 Pengelolaan dan publikasi gedung

Admin menyiapkan data gedung, lantai, denah, skala, ruangan, node, jalur dan QR sebagai draft. Setelah kelengkapan dan keterhubungan graf divalidasi, admin mempublikasikan gedung untuk pengguna aplikasi. Pengelolaan ini berfokus pada editor sederhana, bukan editor arsitektur lengkap.

### 7.5 Integrasi layanan

```mermaid
flowchart TD
    A[Pengguna mencari tujuan] --> B[Navigasi]
    B --> C[Temukan masalah fasilitas]
    C --> D[Laporan dengan bukti]
    D --> E[Verifikasi admin]
    E --> F[Perbarui kondisi atau pembatasan ruang]
    F --> G[Periksa ketersediaan ruangan]
    G --> H[Validasi reservasi]
    H -->|Memenuhi aturan| I[Reservasi dikonfirmasi]
    H -->|Tidak memenuhi aturan| J[Penolakan atau alternatif jika tersedia]
    I --> K[Navigasi ke tujuan baru]
```

Diagram merupakan ilustrasi keterhubungan layanan, bukan urutan wajib setiap aktivitas pengguna.

## 8. Aturan bisnis

| ID | Aturan |
|---|---|
| RULE-01 | Tamu hanya memperoleh layanan navigasi dan informasi publik; layanan akademik serta fasilitas memerlukan autentikasi dan otorisasi server. |
| RULE-02 | Akun awal menggunakan data dummy melalui seeder/admin; mahasiswa baru mengikuti role mahasiswa, petugas sarpras dirangkap admin. |
| RULE-03 | Denah simulasi tidak digunakan sebagai panduan rute nyata; perpindahan lantai memerlukan konfirmasi manual. |
| RULE-04 | Gedung baru harus melalui draft, validasi kelengkapan/keterhubungan graf, dan publikasi admin. Jalur nonaktif tidak digunakan. |
| RULE-05 | Reservasi diperbolehkan untuk mahasiswa dan dosen jika kebijakan per ruangan mengizinkan; tujuan mencakup kelas pengganti, belajar kelompok, rapat dan kegiatan akademik. |
| RULE-06 | Reservasi memeriksa konflik ruangan, dosen dan kelas jika relevan, kapasitas, jam operasional, penutupan dan batas pengguna; persetujuan Admin memerlukan pemeriksaan ulang syarat yang diterapkan. Konfirmasi otomatis merupakan rancangan awal, digantikan dengan persetujuan Admin pada alur yang berjalan. |
| RULE-07 | Pemesanan bersamaan tidak boleh menghasilkan reservasi yang saling bertentangan. Pembatalan hanya oleh pemilik atau admin. |
| RULE-08 | Status ketersediaan didasarkan pada jadwal, reservasi dan kondisi operasional, bukan deteksi kehadiran fisik. |
| RULE-09 | Laporan memerlukan lokasi, kategori, deskripsi dan minimal satu foto; urgensi ditetapkan admin. |
| RULE-10 | Status laporan: menunggu verifikasi, diverifikasi, dalam perbaikan, selesai; tersedia opsi ditolak dengan alasan. Catatan penyelesaian wajib, foto perbaikan opsional. |
| RULE-11 | Identitas pelapor dan bukti privat dilindungi; pengguna akademik lain hanya melihat ringkasan kondisi tanpa identitas pelapor. |
| RULE-12 | Laporan yang belum diverifikasi tidak otomatis menutup ruangan. Pembatasan atau penutupan ditetapkan admin setelah verifikasi. |
| RULE-13 | Jika fitur dukungan tersedia, satu akun tidak boleh memberi dukungan berulang pada laporan yang sama. |
| RULE-14 | Notifikasi in-app tidak menjanjikan pemberitahuan ketika aplikasi ditutup. Riwayat koordinat perjalanan tidak disimpan di server. |
| RULE-15 | Untuk kerusakan atau kondisi berbahaya, pengguna diarahkan menghubungi petugas langsung; UniPath bukan layanan darurat. |

Kategori laporan: AC dan ventilasi, proyektor, komputer, meja dan kursi, listrik dan lampu, toilet dan sanitasi, kerusakan bangunan, keamanan fasilitas.

Nilai batas reservasi, pengecualian jadwal dan penanganan reservasi aktif saat penutupan belum ditetapkan secara final; jangan menggunakan nilai contoh sebagai kebijakan yang sudah disetujui.

## 9. Prioritas dan batas MVP

| MoSCoW | Cakupan |
|---|---|
| Must Have | Login/guest; GPS outdoor, denah dua lantai, Dijkstra lintas lantai, QR/manual; Room Finder, validasi konflik, reservasi/pembatalan; laporan foto, penanganan admin, integrasi kondisi; dashboard dan pengelolaan data/peta; REST API, database dan keamanan dasar |
| Should Have | PDR eksperimental, map matching/rerouting, rekomendasi alternatif, jadwal pribadi, Schedule to Route, Smart QR kontekstual, notifikasi in-app, analitik dasar, dukungan laporan duplikat |
| Could Have | Dark/system, bahasa Inggris, kalender lengkap, favorit, export Excel/CSV, audit log, feedback, pesan laporan, pengumuman, profil lengkap, onboarding/animasi tambahan, kontak dan panduan |
| Won't Have (MVP) | AI assistant, iOS, integrasi akademik asli, pemetaan seluruh kampus, akurasi indoor tervalidasi lapangan |

Seluruh Product Scope tetap tercatat. Prioritas tiga modul inti seimbang. Apabila waktu terbatas, sederhanakan implementasi inti tanpa menghilangkan alur end-to-end, lalu tunda fitur tambahan. PDR tidak menjadi penghalang rilis MVP. Kualitas visual dasar dan keterbacaan tidak ditunda meskipun tema tambahan berada dalam Could Have.

## 10. Kriteria keberhasilan dan penerimaan bisnis

Kriteria berikut diturunkan dari Definition of Done baseline. Status awal seluruh kriteria adalah **belum diuji**. Tidak ada klaim hasil atau target statistik pengguna yang belum didukung data.

| ID | Kriteria penerimaan | Bukti yang diperlukan | Terkait |
|---|---|---|---|
| AC-B01 | Tamu, mahasiswa, dosen dan admin memperoleh akses yang sesuai; akses privat tanpa hak ditolak | Demo login/guest dan hasil pengujian akses API | BR-01, BR-11 |
| AC-B02 | Navigasi outdoor dan rute indoor lintas lantai dapat didemonstrasikan pada cakupan simulasi; QR valid/invalid, posisi manual, jalur tidak tersedia ditangani | Demo perangkat dan kasus uji navigasi | BR-02, BR-03 |
| AC-B03 | Ruangan yang memenuhi syarat dapat dipesan dan dibatalkan; bentrok, kapasitas kurang, kebijakan, penutupan dan pemesanan bersamaan ditangani | Kasus uji reservasi positif/negatif | BR-04–06 |
| AC-B04 | Laporan foto masuk, dapat diverifikasi/ditolak dan diproses hingga selesai dengan riwayat yang konsisten | Demo mobile/admin dan kasus uji laporan | BR-07–08 |
| AC-B05 | Pembatasan ruangan yang ditetapkan admin memengaruhi ketersediaan reservasi | Demo integrasi dan hasil pengujian | BR-09 |
| AC-B06 | Admin dapat mengelola data dan mempublikasikan denah yang valid | Demo dashboard dan kasus uji graf | BR-03, BR-10 |
| AC-B07 | Data privat dan token dilindungi, upload invalid ditolak dan repository bebas kredensial | Hasil pengujian keamanan dasar dan pemeriksaan repository | BR-11 |
| AC-B08 | Ketiga alur utama berjalan tanpa crash pada skenario demo; UI konsisten, terbaca, tidak overflow dan memiliki state yang jelas | Pengujian perangkat dan review visual internal | BO-06 |
| AC-B09 | APK dapat diinstal, admin dapat diakses, data dummy konsisten, dokumentasi sesuai hasil aktual | Build APK, demo online atau lokal, README dan laporan pengujian | BO-06 |
| AC-B10 | Kedua anggota dapat menjelaskan fitur serta teknologi yang benar-benar digunakan | Latihan dan demonstrasi kepada dosen | BO-06 |

Fitur Should/Could yang diimplementasikan harus diuji sesuai PRD/SRS. Fitur yang tidak selesai dicatat sebagai deferred, bukan dinyatakan lulus. Pengujian pengguna bersifat internal dan tidak dapat digunakan untuk mengklaim penerimaan institusional atau usability eksternal.

## 11. Batasan, asumsi dan dependensi

### 11.1 Batasan

- Deadline 5 Desember 2026; dua pengembang dengan kapasitas 4–5 jam/orang/hari. Target 10 hari development utama setara 80–100 person-hours, dengan sisa waktu untuk stabilisasi.
- Denah dan data dummy; tidak ada survei langsung atau validasi kondisi aktual gedung.
- Android-first, website admin, operasi produk online. Hosting online diutamakan; LAN disiapkan sebagai cadangan.
- Tidak ada anggaran finansial atau target penghematan biaya yang ditetapkan dalam baseline.

### 11.2 Asumsi dan dependensi

| ID | Asumsi/dependensi | Implikasi |
|---|---|---|
| DEP-01 | Perangkat Android, kamera, GPS dan sensor tersedia untuk pengujian yang relevan | Kemampuan perangkat dan izin perlu diperiksa; PDR tetap eksperimental |
| DEP-02 | Denah ilustratif, skala, graf dan QR disiapkan konsisten | Navigasi dan estimasi jarak bergantung pada data tersebut |
| DEP-03 | Data jadwal, inventaris dan reservasi dummy saling terhubung | Hasil validasi serta analitik bergantung pada integritas data |
| DEP-04 | Flutter/Laravel/MySQL dan dependensi kompatibel | Versi yang dilaporkan perlu diverifikasi saat setup; tidak diasumsikan telah diuji |
| DEP-05 | Kontrak API disepakati oleh kedua developer | Pekerjaan mobile dan backend dapat dilakukan paralel |
| DEP-06 | Layanan peta outdoor dan koneksi jaringan tersedia | Penyedia routing, tile, atribusi dan kebijakan belum dikunci |
| DEP-07 | Hosting mendukung kebutuhan aplikasi | HTTPS, storage persisten, scheduler dan backup perlu diperiksa; demo lokal sebagai fallback |

## 12. Risiko dan mitigasi

Penilaian berikut bersifat kualitatif berdasarkan ruang lingkup dan batasan baseline, bukan hasil pengukuran risiko lapangan.

| ID | Risiko | Penanganan |
|---|---|---|
| R-01 | Cakupan melebihi kapasitas dua anggota | MoSCoW, penuntasan tiga modul inti, feature freeze dan penundaan fitur opsional |
| R-02 | PDR tidak stabil atau drift sensor | Prioritaskan QR/manual, uji di lingkungan terukur, dokumentasikan batasan PDR |
| R-03 | Denah simulasi disalahartikan sebagai peta nyata | Label simulasi jelas; tidak mengarahkan pengguna di gedung nyata berdasarkan denah dummy |
| R-04 | Reservasi ganda atau data jadwal tidak konsisten | Validasi backend, transaksi, locking sumber daya dan pengujian concurrency |
| R-05 | Perubahan kondisi fasilitas tidak selaras dengan ketersediaan | Satu sumber status operasional, keputusan admin dan pengujian integrasi |
| R-06 | Kebocoran identitas, foto laporan atau token | Pembatasan akses server, penyimpanan privat, validasi upload, HTTPS dan pemeriksaan repository |
| R-07 | Integrasi mobile/backend terlambat | Kontrak API sejak awal, branch terpisah, PR dan pengujian integrasi bertahap |
| R-08 | Kegagalan hosting atau jaringan demo | Siapkan dan uji lingkungan LAN sebelum presentasi |
| R-09 | Kualitas UI tidak konsisten atau kode AI sulit dipahami | Design system, review manusia, hindari refactoring tidak perlu, latihan penjelasan teknologi |

## 13. Rencana pelaksanaan dan deliverables

### 13.1 Milestone

| Tanggal (2026) | Target |
|---|---|
| 21 Nov | Baseline dan dokumentasi awal |
| 22–23 Nov | Setup, design system, database, kontrak API, autentikasi |
| 24–25 Nov | Denah, graf, QR, GPS dan Dijkstra lintas lantai |
| 26–27 Nov | Room Finder, validasi jadwal, reservasi; alternatif/PDR jika inti stabil |
| 28–30 Nov | Pelaporan, penanganan admin, integrasi, dashboard dan fitur prioritas yang memungkinkan |
| 1 Des | Feature freeze dan integration testing |
| 2–3 Des | Bug fixing, UI polish, deployment, pengujian dan build APK |
| 4 Des | Finalisasi dokumentasi dan latihan demo |
| 5 Des | Pengumpulan |

Milestone merupakan target rencana, bukan jaminan penyelesaian. Rincian tugas, dependensi dan estimasi diturunkan ke Development Roadmap.

### 13.2 Pembagian tanggung jawab

Usulan pelaksanaan baseline: developer 1 berfokus pada Flutter, UI/UX dan navigasi; developer 2 berfokus pada Laravel, database, API, admin dan deployment. Keduanya bertanggung jawab atas kontrak API, integrasi, review, debugging, testing, dokumentasi dan penyempurnaan visual. Bantuan AI diperbolehkan untuk coding, debugging, testing dan dokumentasi dengan review manusia.

### 13.3 Hasil akhir proyek

| Deliverable | Ketentuan |
|---|---|
| APK Android | Dapat diinstal dan menjalankan alur MVP |
| Source code Flutter | Implementasi aplikasi mobile |
| Source code Laravel | Backend REST API dan website admin |
| Database dan seeder | Migration, relasi dan data simulasi konsisten |
| Repository GitHub | Monorepo dengan riwayat perubahan |
| Dokumentasi sistem | Baseline, BRD, PRD, SRS, arsitektur, ERD/data dictionary, use case, activity, API, UI/UX, roadmap, testing dan README |
| Website admin online | Target deployment; demo lokal sebagai cadangan apabila hosting gagal |

Slide dan video tidak ditetapkan sebagai deliverable wajib, tetapi materi demonstrasi dan penjelasan teknologi tetap dipersiapkan. Satu anggota menjelaskan fitur, satu anggota menjelaskan teknologi yang diimplementasikan; keduanya memahami sistem.

## 14. Tata kelola perubahan dan penerimaan

Requirement Baseline merupakan sumber acuan utama; BRD menerjemahkannya ke kebutuhan bisnis. PRD, SRS dan desain teknis tidak boleh menambah atau mengubah kebutuhan tanpa alasan yang dicatat. Perubahan perlu mencantumkan kebutuhan terdampak, alasan, dampak scope/waktu/risiko dan keputusan tim; perubahan kritis setelah feature freeze harus disepakati.

Penerimaan internal dilakukan berdasarkan kriteria pada bagian 10 dan bukti hasil pengujian aktual. Peran dosen adalah penilai akademik; dokumen ini tidak menyatakan persetujuan dosen atau institusi yang belum diperoleh.

## 15. Ketertelusuran dan keputusan terbuka

| Sumber Requirement Baseline | Bagian BRD terkait |
|---|---|
| §1 Konsep dan tujuan | 1–3, 5–6 |
| §2 Pengguna dan hak akses | 4, BR-01, RULE-01–02 |
| §3–4 Pemetaan dan navigasi | BR-02–03, BR-12, 7.1, 7.4, RULE-03–04 |
| §5 Smart Scheduling | BR-04–06, BR-13, 7.2, RULE-05–08 |
| §6 Facility Reporting | BR-07–09, BR-17, BR-20, 7.3, RULE-09–13, RULE-15 |
| §7–8 Integrasi dan admin | BR-10, BR-14–21, 7.5, RULE-14 |
| §9 UI/UX | BR-22, 6.1, AC-B08 |
| §10–11 Teknologi dan database | BR-11, 5.2, 11–12 |
| §12 MVP dan roadmap | 9, 11, 13 |
| §13 Definition of Done | 10, 14 |
| §14–17 Dokumentasi, keputusan terbuka, AI dan versi | 13–16 |

Keputusan implementasi berikut tetap terbuka sesuai baseline dan ditindaklanjuti pada dokumen terkait, bukan diputuskan diam-diam melalui BRD:

| Keputusan terbuka | Dokumen tindak lanjut |
|---|---|
| Nilai batas reservasi, kebijakan lab, slot, pengecualian kelas, dampak penutupan terhadap booking aktif | PRD/SRS |
| Rincian prioritas fitur pendukung yang belum diklasifikasikan secara spesifik | PRD |
| Denah dummy, skala, titik, jalur, checkpoint, mekanisme routing outdoor dan atribusi tile | System Architecture / Database Design |
| Kalibrasi PDR dan ambang koreksi/reroute | System Architecture / Testing |
| Skema fisik, constraint, locking dan seed final | ERD & Data Dictionary |
| Kontrak endpoint, validasi, media, polling dan waktu pengingat | SRS / API Specification |
| Kompatibilitas runtime serta paket yang relevan dari proyek terdahulu | System Architecture / README |
| Identitas logo, token final, wireframe dan referensi visual | UI/UX Design Guidelines |
| Pemilihan hosting, HTTPS, backup, scheduler dan storage | Development Roadmap / README |

Dokumen lanjutan pertama adalah PRD, yang akan mendetailkan kebutuhan produk, user journey, prioritas implementasi dan kriteria keberhasilan fitur tanpa mengganti tujuan bisnis di sini.

## 16. Riwayat versi

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 21 November 2026 | Penyusunan kebutuhan bisnis berdasarkan Requirement Baseline v1.0; pemisahan Product Scope dan MVP, aturan bisnis, risiko, penerimaan dan ketertelusuran. |

---

**Sumber utama:** `UniPath_Requirement_Baseline_v1.0.md`, tanggal 21 November 2026, §0–17. Dokumen ini tidak menggunakan klaim survei, data operasional kampus asli, atau sumber eksternal. ID kebutuhan, risiko dan kriteria penerimaan merupakan pengorganisasian turunan dari baseline untuk keperluan dokumentasi, bukan penambahan fitur.
