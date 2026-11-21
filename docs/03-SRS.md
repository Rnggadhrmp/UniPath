# Software Requirements Specification (SRS)

# UniPath — Smart Campus Assistant

> *Find Your Way, Make Your Day*

| Kontrol dokumen | Keterangan |
|---|---|
| ID dokumen | `UNIPATH-SRS-001` |
| Versi | `1.0` |
| Tanggal | 21 November 2026 |
| Status | **Baseline spesifikasi target; belum merupakan hasil implementasi/pengujian** |
| Produk | UniPath — Smart Campus Assistant |
| Penanggung jawab | Tim UniPath (2 developer) |
| Deadline proyek | 5 Desember 2026 |
| Acuan otoritatif | `UniPath_Requirement_Baseline_v1.0.md` (RB), §0–17 |
| Acuan bisnis | `UniPath_BRD_v1.0.md` (BRD), §1–16; `BR-01`–`BR-22`, `RULE-01`–`RULE-15` |
| Acuan produk | `UniPath_PRD_v1.0.md` (PRD), §1–14; `PR-001`–`PR-035`, `AC-xxx.n` |
| Klasifikasi | Spesifikasi kebutuhan perangkat lunak dan aturan penerimaan, bukan desain database/API final |

## Daftar isi

1. Pendahuluan dan konvensi
2. Lingkup sistem dan batas produk
3. Aktor, antarmuka, dan konteks operasi
4. Prioritas rilis dan dependensi
5. Functional Requirements (FR)
6. Non-Functional Requirements (NFR)
7. Business Rules (BRU)
8. System Constraints dan asumsi
9. Validation Rules
10. Error Handling dan status UI
11. Acceptance Criteria dan verification matrix
12. Requirement Traceability
13. Risiko, keputusan terbuka, dan perubahan
14. Petunjuk implementasi untuk AI coding tools
15. Riwayat versi

---

## 1. Pendahuluan dan konvensi

### 1.1 Tujuan dokumen

Dokumen ini menjabarkan perilaku yang **harus** dipenuhi perangkat lunak UniPath agar developer Flutter dan Laravel dapat bekerja secara paralel dengan kontrak perilaku yang konsisten. FR menjelaskan *apa yang sistem lakukan*, NFR menjelaskan *kualitas yang harus dijaga*, sementara perincian tabel, endpoint, payload, kode layanan, dan konfigurasi deployment berada dalam dokumen System Architecture, Database Design, dan API Specification. Tidak ada fitur baru yang ditambahkan di luar RB/BRD/PRD.

### 1.2 Urutan otoritas sumber

1. **RB v1.0**: keputusan final hasil 12 tahap requirement gathering dan prioritas MVP.
2. **BRD v1.0**: alasan kebutuhan bisnis (`BR-xx`) dan aturan (`RULE-xx`).
3. **PRD v1.0**: definisi produk, user story (`US-xxx`) dan acceptance criteria (`AC-xxx.n`).
4. **SRS v1.0**: penurunan perilaku teruji (`FR-xxx`, `NFR-xxx`, `VAL-xxx`, `ERR-xxx`, `AT-xxx`).

Jika terdapat konflik, jangan memilih diam-diam: tandai, rujuk sumber, catat keputusan serta dampak perubahan. Nomor `FR` tidak menggantikan nomor `PR`.

### 1.3 Makna istilah dan status

| Istilah | Definisi operasional |
|---|---|
| **Must** | Wajib untuk target MVP; kelulusan harus dibuktikan lewat pengujian. |
| **Should** | Target setelah Must stabil; jika belum dibuat, tandai *deferred*. |
| **Could** | Dikerjakan jika waktu memungkinkan; bukan prasyarat rilis MVP. |
| **Pending** | Kebutuhan tercatat tetapi prioritas khusus belum dikunci di RB; implementasi minimal terkait Must tetap berjalan. |
| **Won't (MVP)** | Tidak direncanakan untuk rilis 10 hari; bukan fitur yang hilang dari visi produk. |
| **Ketersediaan ruang** | Hasil perhitungan untuk **rentang waktu tertentu** dari jadwal, reservasi, penutupan, kebijakan, dan kondisi operasional; **bukan** deteksi kehadiran fisik. |
| **Posisi indoor** | Titik awal dari QR/manual; estimasi gerak PDR hanya jika fitur eksperimen tersedia. |
| **Data dummy** | Data demonstrasi buatan, bukan data atau denah lapangan yang terverifikasi. |

Semua acceptance criteria di dokumen ini berstatus **Belum diuji** sampai tersedia test report, perangkat/lingkungan, hasil aktual, dan bukti.

## 2. Lingkup sistem dan batas produk

### 2.1 Gambaran umum

UniPath menyediakan tiga layanan terintegrasi: **Campus Navigation**, **Smart Room Finder & Scheduling**, dan **Facility Reporting**. Flutter Android melayani pengunjung, mahasiswa dan dosen; Laravel Blade melayani admin. Backend Laravel menyediakan REST API JSON untuk mobile, menerapkan hak akses dan aturan server, dengan MySQL sebagai sumber data utama.

### 2.2 Cakupan studi kasus

- Studi kasus: Gedung Dekanat Lama (Lab. Terpadu), Fakultas Teknik UNP.
- Data demo: **1 gedung, 2 lantai, 12 ruangan**, area outdoor sekitar gedung; arsitektur mendukung penambahan gedung.
- Denah **simulasi tanpa survei langsung**; skala/dimensi demo harus konsisten; dilarang mengklaim denah ini cocok untuk rute nyata di gedung asli.
- Pengguna dummy: **30 mahasiswa, 5 dosen, 1 admin**; data historis **3 bulan**, termasuk data akademik, reservasi dan laporan.
- Sistem online; hosting online diutamakan dengan alternatif demo jaringan lokal (LAN).

### 2.3 Batas di luar MVP

AI assistant, iOS, SSO/integrasi sistem akademik nyata, pemetaan seluruh kampus, klaim akurasi navigasi indoor lapangan, AR, IoT, microservices, offline penuh, push notification, pelacakan background, histori koordinat GPS/PDR server, QR check-in/out reservasi, dan editor denah CAD tidak termasuk MVP. UniPath **bukan layanan darurat**.

## 3. Aktor, antarmuka, dan konteks operasi

### 3.1 Aktor dan otorisasi

| Aktor | Cara masuk | Hak utama | Larangan penting |
|---|---|---|---|
| Tamu | Tanpa login | Cari lokasi publik, informasi gedung publik, GPS/denah/QR dan navigasi | Tidak melihat detail jadwal akademik/room availability privat; tidak reservasi, laporan, atau akses profil |
| Mahasiswa, termasuk mahasiswa baru | NIM + password | Navigasi, Room Finder, reservasi, laporan, riwayat diri, fitur pendukung sesuai rilis | Tidak mengelola data admin atau mengakses data privat orang lain |
| Dosen | NIP + password | Layanan akademik dan fasilitas yang sepadan; jadwal berdasarkan identitas dosen jika tersedia | Tidak mengelola data admin atau mengakses data privat orang lain |
| Admin (juga petugas sarpras) | Session web | Akun/seeder, data akademik, gedung/denah/graf, ruangan, jadwal, reservasi, fasilitas, laporan, pengaturan | Hanya berdasarkan session dan izin server yang valid |

**Single Admin** berarti satu *jenis role* admin, tidak mesti hanya satu akun seumur sistem. Akun awal dibuat oleh admin/seeder; tidak ada registrasi mandiri, email verification atau SSO. Identitas pelapor hanya dapat dilihat pemilik laporan dan admin; pengguna akademik lain melihat ringkasan kondisi tanpa identitas atau foto privat.

### 3.2 Antarmuka eksternal

| Antarmuka | Peran dan batas |
|---|---|
| Flutter Android | UI pengguna, akses kamera/galeri, lokasi, sensor gerak (saat fitur aktif), Dijkstra dan visualisasi peta |
| Laravel Web | Session login admin, dashboard, CRUD data yang disepakati, pengelolaan operasional |
| Laravel REST JSON | API mobile; autentikasi token untuk operasi privat; response dan error konsisten; versi endpoint final ditentukan dokumen API |
| MySQL `unipath_db` | Master data, jadwal, reservasi, laporan, konfigurasi, audit/notifications bila fitur tersedia |
| Laravel Storage | File denah, foto, QR jika disimpan sebagai berkas; DB menyimpan path/metadata, bukan file BLOB |
| OpenStreetMap / tile / routing provider | Peta outdoor; penyedia *routing* dan kebijakan atribusi/akses **masih keputusan teknis terbuka** |
| Perangkat Android | GPS; kamera untuk QR dan bukti; accelerometer/gyroscope/arah untuk PDR eksperimental |

### 3.3 Gambaran arus data

```mermaid
flowchart LR
  Guest[Pengunjung] --> Flutter[Flutter Android]
  Academic[Mahasiswa / Dosen] --> Flutter
  Flutter -->|REST JSON| API[Laravel Backend]
  Admin[Admin] -->|Web session| Web[Laravel Blade]
  Web --> API
  API --> DB[(MySQL)]
  API --> Storage[(File Storage)]
  API -->|Data graf & denah| Flutter
  Flutter -->|GPS / QR / sensor| Navigation[Perhitungan rute di perangkat]
```

Diagram konseptual, bukan rancangan deployment terperinci; backend dan website admin merupakan satu proyek Laravel.

## 4. Prioritas rilis dan dependensi

| Grup | PRD | Penerapan SRS |
|---|---|---|
| **Must** | `PR-001`–`PR-013` | FR utama; perlu lolos pengujian untuk klaim MVP terpenuhi |
| **Should** | `PR-014`–`PR-021` | FR pelengkap; diuji hanya jika sudah masuk rilis |
| **Could** | `PR-022`–`PR-033` | FR tambahan; tunda tanpa mengubah fungsi Must |
| **Pending priority** | `PR-034`–`PR-035` | Pencarian lokasi dasar dan riwayat diri Must tetap tersedia; versi universal/terpadu menunggu prioritas backlog |

**Ketergantungan minimum:** konfigurasi dan data graf terpublikasi → rute indoor; data akademik/jadwal/kebijakan → reservasi; inventaris/lokasi → laporan; laporan terverifikasi dan keputusan admin → pembatasan ruang; pembatasan ruang → perhitungan ketersediaan berikutnya. Fitur Should/Could tidak boleh menjadi ketergantungan wajib bagi alur Must.

## 5. Functional Requirements (FR)

Setiap baris menggunakan kata **harus** untuk perilaku wajib dalam prioritas yang tercantum; untuk Should/Could/Pending, kewajiban berlaku **apabila fitur disertakan dalam rilis**. Label *API* atau *UI* menunjukkan area verifikasi, bukan spesifikasi endpoint final.

### 5.1 Akses pengguna dan autentikasi — Must (`PR-001`, `BR-01`, `BR-11`)

| ID | Persyaratan fungsional | Verifikasi utama |
|---|---|---|
| FR-001 | Aplikasi harus memungkinkan pengunjung melanjutkan sebagai **tamu tanpa akun** dan mengakses hanya data navigasi publik. | Uji guest dan API privat |
| FR-002 | Backend harus mengautentikasi mahasiswa dengan NIM/password dan dosen dengan NIP/password dari akun dummy terdaftar. | Login sukses/gagal |
| FR-003 | Website admin harus mengautentikasi admin menggunakan session web; akses menu dan aksi admin memerlukan session serta role sesuai. | Uji admin/web |
| FR-004 | Sistem harus menolak kredensial salah/akun tidak aktif dan tidak mengungkap apakah NIM/NIP tertentu terdaftar melalui pesan login. | Uji negatif |
| FR-005 | Logout mobile harus mencabut token terkait; logout web harus mengakhiri session terkait. | Uji reuse token/session |
| FR-006 | Backend harus memeriksa autentikasi, role, dan **kepemilikan objek** untuk setiap operasi privat; pembatasan tidak boleh hanya berupa penyembunyian UI. | Uji akses silang |
| FR-007 | Sistem harus menyediakan akun awal melalui seeder/admin tanpa membuka registrasi mandiri. | Uji setup |

### 5.2 Navigasi outdoor dan pencarian lokasi dasar — Must (`PR-002`, `BR-02`)

| ID | Persyaratan fungsional | Verifikasi utama |
|---|---|---|
| FR-008 | Tamu dan pengguna login harus dapat menelusuri informasi lokasi/gedung publik yang **sudah dipublikasikan**, beserta pencarian tujuan publik. | Cari tujuan publik |
| FR-009 | Aplikasi harus menampilkan peta outdoor area sekitar gedung dengan OpenStreetMap/Flutter Map dan posisi GPS bila izin serta layanan lokasi tersedia. | Uji perangkat/izin |
| FR-010 | Ketika navigasi outdoor membutuhkan rute, aplikasi harus menampilkan petunjuk berdasarkan mekanisme routing **yang dipilih dan dikonfigurasi**, bukan menarik kesimpulan bahwa tile OSM menghasilkan rute. | Demo rute provider |
| FR-011 | Ketika izin lokasi ditolak, provider tidak tersedia, posisi gagal, atau tujuan di luar cakupan demo, aplikasi harus menampilkan penjelasan dan tidak menggambar rute palsu. | Uji fallback |
| FR-012 | Peralihan outdoor–indoor harus memerlukan konfirmasi pengguna atau QR, meskipun GPS menunjukkan posisi dekat gedung. | Uji transisi |

### 5.3 Denah, graf, rute indoor dan titik awal — Must (`PR-003`–`004`, `BR-02`)

| ID | Persyaratan fungsional | Verifikasi utama |
|---|---|---|
| FR-013 | Aplikasi harus menampilkan denah simulasi dua lantai, label ruangan/koridor/tangga/lift/pintu yang tersedia dan penanda **SIMULASI**. | Uji denah |
| FR-014 | Backend harus mengirim hanya data graf publik dari versi gedung/lantai **terpublikasi**, termasuk node, edge, arah, bobot nonnegatif, status aktif, dan konektor antarlantai. | Uji API graf |
| FR-015 | Flutter harus menghitung rute terpendek menggunakan **Dijkstra** atas edge yang aktif dan berbobot nonnegatif; edge satu arah harus dihormati. | Graf fixture jarak minimum |
| FR-016 | Navigasi harus memvisualisasikan garis rute, teks/panah arahan dan perkiraan jarak berdasarkan bobot graf. | Demo UI rute |
| FR-017 | Rute lintas lantai harus melalui edge tangga/lift yang valid; aplikasi tidak boleh mengubah lantai pengguna hanya berdasarkan GPS. | Graf lintas lantai |
| FR-018 | Pengguna harus dapat memilih titik awal/lantai secara manual dan mengonfirmasi perpindahan lantai. | Uji manual |
| FR-019 | QR checkpoint yang valid harus mengidentifikasi node dan lantai terkait; kode salah, nonaktif atau tidak dikenal tidak boleh mengubah posisi aktif. | Uji QR positif/negatif |
| FR-020 | Jika tidak ditemukan rute, tujuan tidak dapat dicapai, data graf gagal dimuat, atau edge nonaktif memutus jalur, aplikasi harus menampilkan keadaan yang aman dan jelas tanpa mengklaim pengguna telah sampai. | Graf tak terhubung |
| FR-021 | QR/manual harus tetap dapat memulai atau memperbaiki posisi **tanpa PDR**; QR tidak wajib dipindai terus-menerus. | Uji PDR dinonaktifkan |

### 5.4 Room Finder — Must (`PR-005`, `BR-04`)

| ID | Persyaratan fungsional | Verifikasi utama |
|---|---|---|
| FR-022 | Mahasiswa/dosen harus dapat menelusuri ruang kelas/laboratorium dalam bentuk daftar dan peta, dengan nama, gedung, lantai, kapasitas, foto jika ada, kondisi dan jadwal terkait. | Uji daftar/detail |
| FR-023 | Untuk tanggal dan interval yang diminta, backend harus menghitung ketersediaan dari jadwal aktif dan pengecualian, reservasi terkonfirmasi, penutupan, status operasional serta kebijakan yang relevan. | Fixture ruang tersedia/tidak |
| FR-024 | UI harus membedakan **tidak terjadwal**, **terjadwal**, **ditutup/dibatasi**, dan informasi kondisi fasilitas; hasilnya tidak boleh disebut okupansi fisik realtime. | Pemeriksaan label |
| FR-025 | Detail jadwal akademik dan room availability yang dibatasi harus menolak akses tamu di API walaupun endpoint ditebak langsung. | Uji guest API |

### 5.5 Validasi dan transaksi reservasi — Must (`PR-006`–`007`, `BR-05`–`06`)

| ID | Persyaratan fungsional | Verifikasi utama |
|---|---|---|
| FR-026 | Mahasiswa/dosen harus dapat mengajukan reservasi untuk tujuan **kelas pengganti, belajar kelompok, rapat, atau kegiatan akademik**, pada ruangan yang mengizinkan reservasi. | Uji semua tujuan |
| FR-027 | Form/API harus menampung tujuan, tanggal, waktu mulai/selesai, jumlah peserta, ruangan serta atribut mata kuliah/dosen/kelas **ketika relevan bagi tujuan**. | Validasi conditional |
| FR-028 | Backend harus memeriksa konflik interval ruang, dosen dan kelas yang relevan, termasuk jadwal kuliah berulang beserta pengecualian tanggal dan reservasi aktif. | Matriks konflik |
| FR-029 | Backend harus memeriksa kapasitas peserta, status operasional/pembatasan, penutupan, jam operasional, kebijakan per-ruangan dan batas jumlah/durasi/horizon sesuai konfigurasi admin yang berlaku. | Uji seluruh aturan |
| FR-030 | Konfirmasi harus bersifat otomatis **hanya setelah** validasi berhasil; permintaan gagal tidak boleh menyisakan reservasi terkonfirmasi atau perubahan parsial. | Uji valid/invalid |
| FR-031 | Operasi konfirmasi reservasi dan perubahan jadwal relevan harus menggunakan transaction + locking dan pemeriksaan ulang agar dua request bersamaan yang berkonflik tidak keduanya berhasil. | Test concurrency |
| FR-032 | Interval waktu harus dinilai bentrok bila `existing_start < requested_end AND existing_end > requested_start`; ujung yang bersentuhan tidak bentrok kecuali buffer kebijakan disetel. | Boundary test |
| FR-033 | Pemilik reservasi harus dapat melihat riwayatnya dan membatalkan reservasinya; admin boleh melihat/membatalkan semua; pengguna lain harus ditolak. | Uji ownership |
| FR-034 | Pembatalan harus memperbarui status dan membuat slot kembali tersedia jika tidak ada penghalang lain; transaksi historis tidak dihapus begitu saja. | Uji ketersediaan setelah cancel |
| FR-035 | Jika slot tidak memenuhi aturan, backend harus mengembalikan alasan kegagalan yang dapat dipahami UI, tanpa membocorkan informasi privat pengguna lain. | Uji error conflict |

**Catatan keputusan terbuka:** angka maksimum reservasi aktif, durasi, horizon, jam operasional, granularitas dan buffer belum disepakati; implementasi harus mengambil nilai dari **konfigurasi eksplisit**, tidak menyamakan angka simulasi 2 reservasi/180 menit/7 hari dengan keputusan final. Penanganan reservasi **yang sudah terkonfirmasi** ketika ruangan ditutup atau jadwal berubah juga belum difinalisasi. Untuk MVP tidak boleh melakukan pembatalan otomatis tanpa aturan yang disetujui; tampilkan konflik ke admin untuk ditindaklanjuti dan dokumentasikan aturan setelah ditetapkan.

### 5.6 Pelaporan fasilitas — Must (`PR-008`, `BR-07`)

| ID | Persyaratan fungsional | Verifikasi utama |
|---|---|---|
| FR-036 | Hanya mahasiswa/dosen login yang boleh mengirim laporan; tamu tidak boleh membuat laporan. | Auth negative |
| FR-037 | Laporan harus mencakup lokasi valid (ruang atau area umum melalui pilihan manual/QR/denah), kategori yang dipilih, deskripsi, dan **minimal satu foto** yang valid. | Uji form & upload |
| FR-038 | Kategori awal harus meliputi: AC/ventilasi, proyektor, komputer, meja/kursi, listrik/lampu, toilet/sanitasi, kerusakan bangunan, keamanan fasilitas. | Uji kategori seed |
| FR-039 | Laporan lengkap baru harus berstatus **menunggu verifikasi** dan dapat dilihat kembali oleh pemilik bersama perkembangan statusnya. | Uji lifecycle awal |
| FR-040 | Pengguna akademik lain hanya boleh melihat **ringkasan kondisi** tanpa identitas pelapor atau bukti foto privat; bukti dapat dilihat pemilik/admin sesuai hak akses. | Uji private media/response |
| FR-041 | Saat kategori atau konteks menyiratkan kondisi berbahaya, UI harus menyampaikan agar pengguna **menghubungi petugas kampus secara langsung**, bukan menjanjikan respons darurat. | Uji safety message |

### 5.7 Tindak lanjut admin dan integrasi fasilitas — Must (`PR-009`–`010`, `BR-08`–`09`)

| ID | Persyaratan fungsional | Verifikasi utama |
|---|---|---|
| FR-042 | Admin harus dapat membaca laporan/bukti yang berhak, menetapkan urgensi, lalu memverifikasi atau menolak laporan dengan alasan penolakan. | Uji admin workflow |
| FR-043 | Sistem harus menegakkan urutan status `menunggu verifikasi → diverifikasi → dalam perbaikan → selesai`, dengan cabang `menunggu verifikasi → ditolak`; setiap transisi dicatat dengan waktu dan aktor. | Uji state machine |
| FR-044 | Untuk menyelesaikan laporan, admin harus mengisi **catatan penyelesaian**; foto perbaikan tidak wajib. | Uji selesai tanpa catatan |
| FR-045 | Hanya admin boleh mengubah urgensi, status penanganan, kondisi inventaris dan keputusan penutupan/pembatasan ruang. | Uji RBAC |
| FR-046 | Setelah verifikasi, admin harus dapat membatasi/menutup ruangan secara eksplisit; **laporan belum diverifikasi tidak otomatis** mengubah ketersediaan ruangan. | Uji verifikasi/penutupan |
| FR-047 | Room Finder dan validasi reservasi berikutnya harus memakai status operasional dan penutupan terbaru; menyelesaikan satu laporan tidak boleh menghapus pembatasan aktif lain secara tidak sengaja. | Uji integrasi silang |
| FR-048 | Informasi kondisi fasilitas harus dapat dikaitkan dengan inventaris/lokasi termasuk area umum, tanpa memaksa semua laporan mengacu pada ruang akademik. | Uji area umum |

### 5.8 Admin, akademik, jadwal, konfigurasi dan peta — Must (`PR-011`–`012`, `BR-03`, `BR-06`, `BR-10`)

| ID | Persyaratan fungsional | Verifikasi utama |
|---|---|---|
| FR-049 | Admin harus dapat mengelola akun yang tersedia dari seeder, data akademik (prodi, kelas, dosen, mata kuliah, periode), ruangan, inventaris dan informasi operasional yang diperlukan modul inti. | Uji CRUD data dasar |
| FR-050 | Admin harus dapat menambah/mengubah jadwal kuliah mingguan dalam periode akademik dan pengecualian tanggal, melalui tabel serta tampilan kalender jadwal bila implementasi UI mendukung. | Uji recurring/exception |
| FR-051 | Sistem harus menolak perubahan jadwal yang membuat konflik relevan menurut aturan yang sudah ditetapkan, atau menandainya sebagai konflik yang **harus diselesaikan** sebelum perubahan berlaku. | Uji update jadwal konflik |
| FR-052 | Admin harus dapat melihat seluruh reservasi, membatalkan reservasi, mengatur batas pengguna dan kebijakan per ruangan, serta mengelola penutupan sementara. | Uji admin control |
| FR-053 | Dashboard admin harus menampilkan statistik inti yang terpilih: jumlah pengguna, gedung/ruangan, status ketersediaan, jumlah reservasi, reservasi hari ini, laporan aktif/selesai dan kondisi fasilitas; data berasal dari sumber terkait. | Fixture dashboard |
| FR-054 | Admin harus dapat membuat gedung dan lantai, mengunggah denah, menentukan dimensi/skala dan ruangan, serta posisi geografis gedung. | Uji create draft |
| FR-055 | Pada editor peta level 2, klik di denah harus menghasilkan node dengan koordinat lokal terstandardisasi; edge dibuat/diedit melalui formulir, termasuk status, arah, jarak, jenis koneksi dan konektor antarlantai. | Uji klik dan edge |
| FR-056 | QR checkpoint harus memiliki kode unik acak dan merujuk node/lokasi yang valid; QR bukan token autentikasi. | Uji uniqueness |
| FR-057 | Gedung harus melalui **draft → validasi → publikasi**; validasi memeriksa data lantai/denah/skala, referensi node/edge valid dan keterhubungan rute sesuai cakupan destinasi. | Uji publish invalid/valid |
| FR-058 | Data draft, invalid atau belum dipublikasikan tidak boleh tampil sebagai rute navigasi publik; publikasi sah harus membuat data dapat dibaca oleh Flutter lewat API. | Uji draft visibility |
| FR-059 | Sistem harus menyimpan koordinat indoor X/Y ternormalisasi pada rentang `0–1` dan bobot edge bermeter dengan opsi koreksi manual; untuk edge lintas lantai tidak boleh memakai jarak proyeksi 2D saja. | Uji koordinat/bobot |

### 5.9 Kebutuhan lintas fungsi keamanan dan alur inti — Must (`PR-013`, `BR-11`)

| ID | Persyaratan fungsional | Verifikasi utama |
|---|---|---|
| FR-060 | Backend harus memvalidasi input, otorisasi dan file yang diterima meskipun UI sudah melakukan validasi; respons kesalahan tidak boleh menyertakan stack trace atau kredensial. | Uji API negatif |
| FR-061 | File bukti laporan privat harus disajikan hanya setelah pemeriksaan hak akses; file denah publik hanya dari gedung yang dipublikasikan. | Uji direct file URL |
| FR-062 | Sistem harus memberikan loading, empty state, pesan error dan konfirmasi untuk tindakan penting sehingga alur inti tidak gagal diam-diam. | Review UI |
| FR-063 | Fitur inti harus dapat didemonstrasikan memakai seed yang konsisten pada APK Android dan dashboard web; modul tambahan yang ditunda tidak boleh memblokir Must. | End-to-end demo |

### 5.10 Eksperimen navigasi dan penjadwalan — Should (`PR-014`–`017`)

| ID | Persyaratan fungsional bersyarat | Verifikasi utama |
|---|---|---|
| FR-064 | Jika PDR diimplementasikan, Flutter harus memakai data sensor untuk memperkirakan langkah, jarak dan arah di area uji; posisi ditandai **estimasi eksperimental**, bukan posisi presisi. | Demo area uji |
| FR-065 | Jika map matching/rerouting diimplementasikan, proyeksi posisi harus mengikuti jalur yang sesuai dan reroute hanya setelah penyimpangan cukup, bukan setiap noise sensor; QR/manual mengoreksi estimasi. | Uji deviasi & fallback |
| FR-066 | Jika rekomendasi alternatif diimplementasikan, sistem harus mengusulkan waktu/ruangan yang memenuhi semua aturan yang relevan; kandidat diperiksa ulang saat reservasi dibuat. | Fixture rekomendasi |
| FR-067 | Jika jadwal pribadi diimplementasikan, mahasiswa harus melihat jadwal kelasnya dan dosen jadwal mengajarnya, termasuk pengecualian tanggal. | Uji akun/semester |
| FR-068 | Jika Schedule to Route diimplementasikan, aksi dari jadwal harus membuka navigasi dengan tujuan ruangan yang tepat atau menyatakan bila tujuan tidak tersedia. | Uji integrasi |

### 5.11 QR kontekstual, notifikasi, dukungan dan analitik — Should (`PR-018`–`021`)

| ID | Persyaratan fungsional bersyarat | Verifikasi utama |
|---|---|---|
| FR-069 | QR kontekstual harus menampilkan tindakan posisi/informasi/navigasi dan layanan sesuai role; tamu tetap hanya melihat tindakan publik. | Uji role action |
| FR-070 | In-app Notification Center harus menyimpan/menampilkan notifikasi privat yang relevan pada saat aplikasi aktif/dibuka; pemicu meliputi status laporan, perubahan jadwal, penutupan, reservasi, pembatalan, pengingat dan permintaan feedback sesuai alur yang tersedia. | Uji event recipient |
| FR-071 | Pengingat reservasi, bila diaktifkan, harus menggunakan mekanisme backend terjadwal; tidak menyatakan adanya push atau notifikasi saat aplikasi ditutup. | Uji scheduler |
| FR-072 | Dukungan laporan serupa harus berlaku pada laporan aktif dengan kecocokan lokasi/fasilitas/kategori; satu akun hanya sekali per laporan, dan tambahan bukti tetap privat. | Uji unique support |
| FR-073 | Admin analytics harus dapat menampilkan 6 indikator: ruang paling sering dipesan, jam penggunaan terpadat **berdasarkan jadwal**, kategori rusak terbanyak, ruang dengan laporan terbanyak, persentase penyelesaian, tren laporan. Semua nilai dari query data sumber dan memiliki empty state. | Uji fixture aggregate |

### 5.12 Fitur tambahan — Could (`PR-022`–`033`)

| ID | Persyaratan fungsional bersyarat | Verifikasi utama |
|---|---|---|
| FR-074 | Kalender akademik dapat menampilkan jadwal/reservasi otomatis dan kegiatan yang ditambahkan admin, sesuai hak akses. | Kalender fixture |
| FR-075 | Pengguna akademik dapat menambah/menghapus favorit ruang/lokasi miliknya sendiri. | Uji ownership |
| FR-076 | Admin dapat membuat pengumuman terkait gedung/fasilitas yang ditampilkan pada audiens sesuai hak akses. | Uji publish pengumuman |
| FR-077 | Pengguna dapat melihat profil lengkap; pengeditan atribut mengikuti kebijakan izin yang ditentukan, sementara NIM/NIP dan atribut akademik tidak boleh dapat dimanipulasi tanpa otorisasi. | Uji edit profil |
| FR-078 | Aplikasi dapat menampilkan kontak layanan dan panduan penggunaan dari konfigurasi admin, dengan label dummy bila informasi belum diverifikasi. | Uji konten |
| FR-079 | Pelapor dapat memberi feedback opsional pada laporan selesai; fitur ini tidak otomatis membuka kembali laporan. | Uji feedback |
| FR-080 | Admin dapat mengirim pesan terkait laporan yang hanya terlihat pihak berhak, tanpa membangun live chat umum. | Uji private message |
| FR-081 | Admin dapat mengekspor Excel/CSV untuk data yang disepakati; hanya admin yang berhak melakukan ekspor. | Uji file/role |
| FR-082 | Audit log dapat mencatat aktivitas penting (publikasi, penutupan, jadwal, pembatalan) dengan aktor, waktu, dan aksi; akses log terbatas ke admin. | Uji log aktivitas |
| FR-083 | UI dapat berganti Indonesia/Inggris; konten yang dimasukkan admin tetap pada bahasa asal dan tidak wajib diterjemahkan otomatis. | Uji localization |
| FR-084 | UI dapat memilih light/dark/system; semua status dan teks tetap dapat dibaca pada kedua tema. | Uji tema |
| FR-085 | Tiga layar onboarding dapat tampil pada penggunaan pertama menuju welcome page; animasi ringan tidak mengganggu interaksi. | Uji first-run |

### 5.13 Perluasan lintas modul — Prioritas belum dikunci (`PR-034`–`035`)

| ID | Persyaratan bersyarat | Batas minimal yang tetap Must |
|---|---|---|
| FR-086 | Universal Search, jika diprioritaskan, mencari gedung, ruangan, fasilitas, jadwal sesuai hak akses; hasil tamu tidak mencakup data privat. | Pencarian lokasi publik `FR-008` dan Room Finder `FR-022` |
| FR-087 | Halaman aktivitas terpadu, jika diprioritaskan, menggabungkan riwayat reservasi, laporan dan notifikasi akun terkait; tidak menyimpan histori koordinat atau QR. | Riwayat reservasi `FR-033` dan laporan `FR-039` tetap tersedia |

## 6. Non-Functional Requirements (NFR)

NFR berikut diturunkan dari PRD §9, BRD §6.1/§10 dan RB §9–13. **Tidak ada SLA, latency tetap, jumlah pengguna serentak atau angka akurasi PDR yang telah disetujui**; jangan mengarang metrik tersebut sebagai persyaratan final.

| ID | Area | Persyaratan dan cara penerimaan |
|---|---|---|
| NFR-001 | Keamanan autentikasi | Password harus berupa hash yang disediakan framework; tidak boleh tersimpan dalam bentuk plaintext atau tercantum di log. Uji DB/log. |
| NFR-002 | Otorisasi | Setiap API admin, objek privat dan aksi pemilik harus diperiksa backend; uji role/ownership pada endpoint yang relevan. |
| NFR-003 | Token & session | Token mobile disimpan aman pada perangkat; session admin memakai perlindungan session/CSRF; logout mengakhiri akses token/session terkait. |
| NFR-004 | Perlindungan data | Foto laporan dan data identitas pelapor tidak boleh terekspos melalui URL publik, payload tamu atau pengguna tak berhak. |
| NFR-005 | Transport | Deployment online harus menggunakan HTTPS; kredensial dan token tidak dikirim melalui koneksi publik tanpa enkripsi. |
| NFR-006 | Validasi & pembatasan | Backend harus memvalidasi semua input dan file serta menerapkan rate limiting pada akses yang sensitif, terutama login. Nilai limit ditetapkan saat API design. |
| NFR-007 | Integritas data | Relasi dan transaksi harus menjaga konsistensi; test konkurensi membuktikan tidak ada dua booking bertabrakan yang sama-sama berhasil. |
| NFR-008 | Privasi lokasi | Koordinat GPS/PDR hanya sementara di perangkat selama navigasi; tidak disimpan sebagai histori perjalanan di backend. |
| NFR-009 | Keandalan demo | Seluruh alur Must harus tidak crash pada perangkat uji dan keadaan gagal harus memiliki alternatif atau pesan yang jelas. |
| NFR-010 | Keterpahaman UI | Teks terbaca, label mendampingi ikon, kontras memadai, target sentuh nyaman, error jelas, font mengikuti ukuran perangkat, tindakan utama dapat dijangkau satu tangan dan tindakan penting meminta konfirmasi. |
| NFR-011 | Konsistensi visual | Indigo/Manrope dan konsep logo dipakai konsisten sesuai guideline final; tidak menambahkan efek visual berlebihan; mobile dan web punya identitas seragam dengan layout sesuai platform. |
| NFR-012 | Status UI | Loading, empty, error, invalid form dan keberhasilan harus dibedakan secara jelas; label status tidak boleh hanya mengandalkan warna. |
| NFR-013 | Ketersediaan jaringan | Aplikasi online harus menangani kehilangan koneksi, timeout dan refresh/polling selektif tanpa menjanjikan offline penuh atau realtime background. |
| NFR-014 | Maintainability | Struktur backend modular monolith dan Flutter feature-first + MVVM/Riverpod; modul terpisah secukupnya agar tim mampu menelusuri kode. |
| NFR-015 | Skalabilitas data | Model gedung/lantai/graf mendukung lebih dari satu gedung; tidak hardcode seluruh ruang dan node di aplikasi Flutter. |
| NFR-016 | Konsistensi waktu | Waktu kejadian tersimpan UTC; jadwal mingguan memakai zona Asia/Jakarta; UI menampilkan waktu lokal yang benar terutama pada konflik tanggal/waktu. |
| NFR-017 | Kejujuran simulasi | Denah dan data dummy jelas berlabel simulasi; PDR diberi label eksperimental; tidak ada klaim okupansi fisik atau akurasi terverifikasi. |
| NFR-018 | Kualitas rilis | APK Android dapat diinstal; web admin dan API tersedia untuk demo; seed/README konsisten dengan kode yang benar-benar diuji. |
| NFR-019 | Proses pengujian | Manual testing, Postman dan automated test untuk kasus kritis (auth, konflik reservasi, ownership) dengan hasil expected/actual dan bukti. |
| NFR-020 | Backup/restore | SQL backup manual tersedia selama development; backup terjadwal pada hosting jika didukung; lakukan uji restore sebelum mengklaim skenario pemulihan berjalan. |
| NFR-021 | Perubahan terkontrol | Kontrak API, skema dan desain tidak boleh diganti diam-diam; perubahan dicatat dan ditinjau via feature branch/pull request. |
| NFR-022 | Sumber daya perangkat | Izin lokasi/kamera/galeri/sensor diminta dalam konteks pemakaian; tidak meminta background location untuk MVP. |

**Metrik uji nonfinal:** ukuran file maksimum, tipe MIME, rate limit, jeda polling, timeout, ambang rerouting, jumlah permintaan serentak, target kinerja dan angka aksesibilitas spesifik harus diisi melalui konfigurasi/test plan dan didokumentasikan sebagai keputusan, bukan diperlakukan sebagai nilai baseline yang sudah disepakati.

## 7. Business Rules (BRU)

Bagian ini **mempertahankan** aturan BRD `RULE-01`–`RULE-15`. `BRU` hanya memberi rujukan implementasi, bukan aturan bisnis baru.

| ID | Rujukan | Aturan yang harus ditegakkan | FR/NFR utama |
|---|---|---|---|
| BRU-001 | RULE-01 | Tamu hanya navigasi/info publik; layanan privat mensyaratkan login dan role. | FR-001/006/025, NFR-002 |
| BRU-002 | RULE-02 | Akun dummy dari admin/seeder; mahasiswa baru = mahasiswa; sarpras = admin. | FR-002/003/007 |
| BRU-003 | RULE-03 | Denah simulasi tidak digunakan sebagai panduan nyata; lantai memerlukan konfirmasi manual. | FR-013/017/018, NFR-017 |
| BRU-004 | RULE-04 | Draft harus divalidasi sebelum publish; edge nonaktif tidak dilalui. | FR-015/057/058 |
| BRU-005 | RULE-05 | Hanya mahasiswa/dosen dan ruangan yang diizinkan dapat membuat reservasi untuk tujuan yang ditetapkan. | FR-026/027 |
| BRU-006 | RULE-06 | Validasi konflik ruang/dosen/kelas relevan, kapasitas, jam, penutupan, kebijakan dan batas pengguna. | FR-028/029 |
| BRU-007 | RULE-07 | Booking bersamaan tidak boleh konflik; pembatalan hanya pemilik/admin. | FR-030–034, NFR-007 |
| BRU-008 | RULE-08 | Ketersediaan temporal dari jadwal/reservasi/kondisi, bukan sensor okupansi. | FR-023/024 |
| BRU-009 | RULE-09 | Laporan perlu lokasi, kategori, deskripsi, foto; urgensi oleh admin. | FR-037/038/042 |
| BRU-010 | RULE-10 | Status laporan terurut, penolakan beralasan, catatan selesai wajib, foto perbaikan opsional. | FR-043/044 |
| BRU-011 | RULE-11 | Identitas pelapor/bukti privat; pengguna lain ringkasan tanpa identitas. | FR-040/061, NFR-004 |
| BRU-012 | RULE-12 | Laporan mentah tidak otomatis menutup; pembatasan dilakukan admin sesudah verifikasi. | FR-046/047 |
| BRU-013 | RULE-13 | Jika support ada, satu akun maksimal satu dukungan per laporan. | FR-072 |
| BRU-014 | RULE-14 | In-app bukan push saat app ditutup; tidak menyimpan histori GPS/PDR server. | FR-070/071, NFR-008 |
| BRU-015 | RULE-15 | Kondisi berbahaya: arahkan pengguna menghubungi petugas; bukan emergency response. | FR-041 |

## 8. System Constraints dan asumsi

### 8.1 Constraint yang dikunci oleh RB

| ID | Constraint |
|---|---|
| CON-001 | Mobile **Flutter Android-first**, website admin **Laravel Blade/Tailwind/Alpine.js**; backend Laravel modular monolith, REST JSON, database MySQL. |
| CON-002 | State management Flutter **Riverpod**; feature-first + MVVM sederhana; Dijkstra/GPS/QR/PDR di Flutter; aturan reservasi/report di backend. |
| CON-003 | Sanctum token mobile dan session web; satu jenis role admin; data awal dummy tanpa registrasi mandiri. |
| CON-004 | Penyimpanan file melalui Laravel Storage; database memuat path/metadata. Bukti privat terlindungi. |
| CON-005 | Database `unipath_db`; English snake_case/plural, BIGINT primary key; normalisasi seperlunya, user+profil terpisah, jadwal mingguan+exception, soft delete bila relevan. |
| CON-006 | Koordinat indoor X/Y di `0–1`; jarak edge bermeter dengan opsi koreksi manual; edge antarlantai tidak dihitung hanya berdasarkan jarak 2D. |
| CON-007 | QR checkpoint berkode acak unik; tidak menjadi kredensial login. |
| CON-008 | Event timestamp UTC; jadwal kampus berulang dalam `Asia/Jakarta`; posisi perjalanan tidak disimpan server. |
| CON-009 | Target dua developer, 4–5 jam/orang/hari, prototipe 10 hari utama, deadline 5 Desember 2026; feature freeze target 1 Desember. |
| CON-010 | Hosting online **preferred**, LAN fallback; Android APK, source, seeder, dokumentasi dan repo GitHub sebagai keluaran. |
| CON-011 | UI hybrid minimalis/map-centric; indigo, Manrope, logo konsep C, tagline disepakati; referensi/token final belum dikunci. |

### 8.2 Runtime yang dilaporkan (bukan verifikasi instalasi)

| Komponen | Versi yang dilaporkan |
|---|---|
| Flutter / Dart / DevTools | 3.47.2 / 3.13.2 / 2.60.0 |
| Laravel / PHP CLI | 13.35.0 / 8.3.33 |
| MySQL / Apache / Laragon | 8.4.3 / 2.4.68 / 8.7.0 |

Sebelum coding, cek versi yang sebenarnya, ekstensi PHP dan dependensi dari proyek terdahulu; reuse hanya library relevan/kompatibel. SRS ini tidak menyatakan semua paket telah terpasang atau lulus uji.

### 8.3 Asumsi operasional

- Seeder menyediakan data akademik dan inventaris yang saling konsisten untuk skenario demo; bukan data asli UNP.
- Peta/tile/routing outdoor dan server hosting membutuhkan jaringan; ketersediaan penyedia luar tidak dijamin.
- Penentuan posisi indoor tidak mengandalkan GPS untuk memilih lantai.
- Backend menangani data terbaru sebagai sumber otoritatif meskipun Flutter menampilkan cache atau data sebelumnya.
- Data analitik adalah perhitungan agregasi dari data sumber; jumlah kandidat tabel RB tidak menjadi target wajib.

## 9. Validation Rules

Tabel validasi ini menyatakan **jenis pemeriksaan dan perilaku penolakan**, bukan menetapkan nilai angka yang belum diputuskan. Field/tabel/endpoint final harus diselaraskan dalam Database Design dan API Specification.

| ID | Objek / input | Validasi server yang diwajibkan | Jika tidak valid |
|---|---|---|---|
| VAL-001 | Kredensial | Identitas login sesuai role, password cocok, akun aktif, throttle berlaku | Tolak login, pesan generik |
| VAL-002 | Hak akses objek | Pengguna telah login bila perlu; role dan kepemilikan sesuai tindakan | Tolak akses (401/403 sesuai konteks) |
| VAL-003 | Lokasi/graf publik | Gedung diterbitkan, node/ruang/edge aktif dan konsisten, tidak mengungkap draft | Tolak atau sembunyikan dari publik |
| VAL-004 | Koordinat node | `x` dan `y` numerik dalam rentang `0 ≤ nilai ≤ 1`; lantai dan node referensi valid | Tolak penyimpanan node |
| VAL-005 | Edge | Node asal/tujuan ada; bobot numerik `≥ 0`, arah/jenis benar; lintas lantai melalui tangga/lift atau konektor yang dimodelkan | Tolak edge invalid/publish |
| VAL-006 | Publikasi gedung | Denah/skala/ruang, node dan edge lengkap untuk cakupan target; graf destinasi dapat dicapai sesuai aturan validasi | Tetap draft, laporkan alasan |
| VAL-007 | QR checkpoint | Kode acak unik, merujuk node/lokasi valid dan checkpoint aktif | Jangan ubah posisi; tampilkan invalid |
| VAL-008 | Jadwal mingguan | Hari, jam mulai sebelum akhir, periode dan relasi ruang/dosen/kelas valid; exception tanggal sesuai periode | Tolak simpan atau minta selesaikan konflik |
| VAL-009 | Permintaan reservasi | `start < end`, tanggal/waktu valid, room dan purpose sesuai pilihan, jumlah peserta positif; atribut akademik wajib jika konteks kelas memerlukannya | Tolak request, beri error per-field |
| VAL-010 | Konflik reservasi | Periksa overlap ruang/dosen/kelas relevan termasuk recurring+exceptions dan booking aktif | Tolak dengan alasan konflik |
| VAL-011 | Kebijakan reservasi | Kapasitas, operasional, jam buka, penutupan, kebijakan ruang dan batas aktif/durasi/horizon dari konfigurasi berlaku | Tolak dengan alasan kebijakan |
| VAL-012 | Konkurensi reservasi | Serialisasi/locking sumber daya relevan dan re-check dalam transaksi sebelum commit | Hanya satu request bentrok berhasil |
| VAL-013 | Pembatalan | Pemilik atau admin; status reservasi mengizinkan pembatalan | Tolak aksi tidak berhak/tidak valid |
| VAL-014 | Laporan | Lokasi valid termasuk area umum; kategori delapan pilihan; deskripsi tidak kosong; minimal satu foto | Tolak dengan pesan field/bukti |
| VAL-015 | Upload media | MIME/ekstensi/ukuran/jumlah mengikuti policy terkonfigurasi; tidak mempercayai filename klien; path privat untuk bukti | Tolak file invalid; bersihkan partial upload |
| VAL-016 | Transisi laporan | Status saat ini memungkinkan transisi yang diminta; admin berhak; penolakan punya alasan; selesai punya catatan | Tolak transisi/field tidak valid |
| VAL-017 | Pembatasan ruang | Hanya admin setelah laporan terverifikasi bila dikaitkan ke laporan; tidak menimpa pembatasan aktif lain | Tolak pembatasan tanpa otorisasi/validasi |
| VAL-018 | Dukungan laporan (Should) | Laporan masih aktif/layak, pengguna berhak, `(report_id, user_id)` unik | Tolak dukungan duplikat |
| VAL-019 | Pencarian/jadwal (opsional) | Filter hasil berdasarkan peran, pemilik, periode aktif, pengumuman publik/private | Jangan tampilkan data tak berhak |
| VAL-020 | Export/audit (Could) | Admin berhak, filter/data valid, hasil tak menyertakan akses di luar kewenangan | Tolak ekspor tak berhak |

**Aturan interval:** `existing_start < requested_end && existing_end > requested_start`. Contoh batas bersinggungan `09:00–10:00` dan `10:00–11:00` **tidak** bentrok tanpa buffer. Pastikan pemeriksaan memakai zona waktu yang konsisten, termasuk penanganan perbedaan hari pada data berulang.

**Contoh media dan angka bukan keputusan:** maksimal ukuran file, daftar MIME, paginasi, ambang GPS, langkah/reroute, rate limit, jumlah slot, durasi dan horizon reservasi perlu diputuskan dan dicatat; tidak boleh tersembunyi menjadi hardcoded default produksi.

## 10. Error Handling dan status UI

### 10.1 Prinsip penanganan

- Selalu bedakan **kesalahan input** (dapat diperbaiki pengguna), **otorisasi**, **konflik bisnis**, **data tidak ditemukan**, **gangguan jaringan/server**, dan **kegagalan layanan eksternal**.
- Backend memberi respons JSON konsisten dan pesan aman; UI menampilkan instruksi singkat yang relevan. Stack trace, query SQL, token dan identitas pihak lain tidak ditampilkan.
- Aksi gagal tidak dianggap berhasil. Permintaan data ulang tidak boleh membuat reservasi/laporan ganda tanpa penanganan state yang tepat.
- Saat server tidak dapat diakses, jangan mengklaim slot ruang/posisi/rute terbaru telah diverifikasi.
- Kode dan bentuk respons berikut adalah **konvensi kandidat untuk API Specification**, bukan endpoint/payload final yang telah disetujui.

### 10.2 Matriks kelas kesalahan

| ID | Kondisi | HTTP/API (usulan sesuai kasus) | Perilaku UI |
|---|---|---|---|
| ERR-001 | Token tidak ada/expired pada endpoint privat | 401 | Minta login; jangan tampilkan data privat |
| ERR-002 | Role atau kepemilikan objek tidak sesuai | 403 | Tampilkan akses ditolak; tidak mengekspos objek lain |
| ERR-003 | Login salah | 401/422 | Pesan login gagal generik; boleh coba lagi sesuai rate limit |
| ERR-004 | Validasi form gagal | 422 | Pesan per-field; pertahankan input aman untuk diperbaiki |
| ERR-005 | Slot reservasi bentrok/baru saja terisi | 409 | Jelaskan slot tidak tersedia, minta pilih ulang/alternatif jika tersedia |
| ERR-006 | Ruangan ditutup atau kebijakan melarang | 409/422 | Jelaskan pembatasan tanpa membuka data privat pihak lain |
| ERR-007 | Objek tidak ditemukan atau tidak dipublikasikan | 404 | Tampilkan tidak tersedia; arahkan ke pilihan lain |
| ERR-008 | QR salah/nonaktif | 404/422 | Pertahankan posisi lama; tawarkan scan ulang/manual |
| ERR-009 | Graf terputus/tidak ada rute | Respons domain terstruktur, bukan memaksa HTTP error | Tampilkan “rute tidak tersedia”, bukan rute imajiner |
| ERR-010 | Izin GPS/kamera/sensor tidak diberikan | Kesalahan perangkat | Jelaskan izin; sediakan posisi manual/alternatif jika relevan |
| ERR-011 | Timeout/jaringan/provider tile/routing | 5xx/timeout/service-unavailable sesuai sumber | Beri retry; jangan mengklaim GPS dan rute sudah pasti |
| ERR-012 | Upload invalid/terlalu besar | 422/413 sesuai ketentuan server | Sebut alasan, izinkan pilih foto lain |
| ERR-013 | Transisi status laporan tidak sah | 409/422 | Tampilkan status terbaru; minta refresh |
| ERR-014 | Dukungan laporan ganda (Should) | 409/422 | Tampilkan sudah mendukung, tanpa membuat duplikat |
| ERR-015 | Kesalahan server tak terduga | 500 | Pesan umum, dapat coba lagi; log aman di backend |
| ERR-016 | Session admin habis atau CSRF tidak valid | 401/419 sesuai mekanisme framework | Arahkan login ulang/refresh aman tanpa klaim penyimpanan berhasil |

### 10.3 Kontrak respons kandidat (untuk harmonisasi, belum final)

```json
{
  "success": false,
  "message": "Slot ruangan tidak tersedia untuk waktu yang dipilih.",
  "code": "RESERVATION_CONFLICT",
  "errors": {}
}
```

Contoh ini **bukan** skema API final; kunci, code, HTTP status, pagination dan idempotency harus dibekukan pada dokumen `API Specification` agar tidak berbeda antara Laravel dan Flutter.

### 10.4 Keadaan UI wajib untuk setiap alur Must

| Keadaan | Kebutuhan UX |
|---|---|
| Loading | Tampilkan progres; cegah tap berulang pada aksi menulis data |
| Empty | Jelaskan tidak ada gedung/ruangan/laporan/hasil; jangan tampilkan angka palsu |
| Validation | Sorot field keliru dan cara memperbaiki |
| Forbidden | Arahkan ke layanan yang berhak tanpa bocor data |
| Offline/server unavailable | Jelaskan data terbaru tidak dapat dimuat; retry bila aman |
| Conflict | Tampilkan alasan bisnis yang aman; jangan otomatis memaksa booking |
| Success | Konfirmasi hanya setelah backend sukses; tampilkan identitas transaksi bila ada |
| Destructive/critical action | Minta konfirmasi sebelum pembatalan/publikasi/pembatasan |

## 11. Acceptance Criteria dan verification matrix

### 11.1 Kriteria penerimaan MVP end-to-end

**Semua AT awalnya `Not Run`**. Matriks berikut mengacu ke AC PRD dan AC-B BRD; kasus teknis lebih rinci dibuka sebagai test case dalam Testing Documentation.

| ID | Skenario / prasyarat | Hasil yang diharapkan | Terkait | Prioritas |
|---|---|---|---|---|
| AT-001 | Tamu membuka aplikasi dan menelusuri lokasi publik | Navigasi tersedia tanpa login; API akademik privat ditolak | AC-001.2, AC-B01, FR-001/006 | Must |
| AT-002 | Login NIM/NIP valid, salah dan logout | Role benar, login salah ditolak, token/session yang dicabut tidak bisa dipakai lagi | AC-001.1–3, FR-002–005 | Must |
| AT-003 | GPS izin diberikan/ditolak dan provider unavailable | Posisi/rute dalam cakupan bila tersedia; fallback jelas jika tidak | AC-002.1–3, FR-008–012 | Must |
| AT-004 | Graf dua lantai, dua kandidat rute dengan bobot berbeda | Dijkstra memilih total bobot terkecil dengan edge aktif dan lintas lantai valid | AC-003.1–2, FR-013–017 | Must |
| AT-005 | Edge yang dibutuhkan ditutup, tujuan tak dapat dijangkau | Rute nonaktif tidak dilalui, UI menunjukkan tidak ada rute | AC-003.3, FR-015/020 | Must |
| AT-006 | Scan QR valid, QR palsu, pilih posisi manual, konfirmasi lantai | QR valid menyetel node; yang salah tidak mengubah posisi; manual berjalan tanpa PDR | AC-004.1–3, FR-018–021 | Must |
| AT-007 | Admin menambahkan gedung/floor/node/edge sebagai draft lalu publish | Draft tersembunyi; publish ditolak saat graf invalid; publish valid muncul pada API publik | AC-012.1–4, FR-054–059 | Must |
| AT-008 | Room Finder memilih waktu kosong, terjadwal dan ditutup | Status sesuai data jadwal/operasional; tidak mengklaim okupansi fisik | AC-005.1–3, FR-022–025 | Must |
| AT-009 | Booking valid, kapasitas kurang, lab terbatas, jam di luar operasional | Hanya kasus valid dikonfirmasi, sisanya ditolak dengan alasan | AC-006.2, AC-007.1–2, FR-026–030 | Must |
| AT-010 | Bentrok pada ruang/dosen/kelas termasuk recurring exception dan ujung bersentuhan | Bentrok relevan ditolak; pertemuan di batas tidak bentrok tanpa buffer | AC-006.1/3, FR-028/032 | Must |
| AT-011 | Dua request berbarengan untuk slot ruang yang sama | Tidak keduanya terkonfirmasi; tidak ada perubahan parsial | AC-006.4, FR-030/031 | Must |
| AT-012 | Pemilik, pihak lain dan admin membatalkan reservasi | Hanya pemilik/admin berhasil; availability diperbarui tanpa menghapus histori | AC-007.3–4, FR-033/034 | Must |
| AT-013 | Pengguna mengirim laporan lengkap/tanpa foto/kategori salah/area umum | Yang lengkap masuk menunggu verifikasi; invalid ditolak; area umum valid | AC-008.1–2, FR-036–039/048 | Must |
| AT-014 | Akun lain melihat laporan/URL foto langsung | Hanya ringkasan tanpa identitas/foto privat; pemilik/admin sesuai hak boleh melihat | AC-008.3, AC-013.1–2, FR-040/061 | Must |
| AT-015 | Admin verifikasi, tolak tanpa alasan, alur perbaikan, selesai tanpa catatan | State valid/histori benar; penolakan tanpa alasan & selesai tanpa catatan ditolak | AC-009.1–4, FR-042–045 | Must |
| AT-016 | Laporan masuk lalu admin verifikasi dan tutup ruang | Laporan baru tidak menutup; keputusan admin membatasi booking berikutnya; closure lain tetap dihormati | AC-010.1–3, FR-046/047 | Must |
| AT-017 | Input upload invalid dan API admin tanpa izin | Backend menolak; tidak mengungkap bukti/kredensial atau stack trace | AC-013.1–3, FR-060/061 | Must |
| AT-018 | Demo APK, admin dashboard dan tiga alur terintegrasi | Tidak crash pada skenario utama; status/loading/error jelas; data konsisten | AC-013.4–5, AC-B08–10, FR-062/063 | Must |
| AT-019 | PDR berjalan pada area uji, drift dan koreksi QR/manual | Posisi estimasi diberi label; koreksi tersedia; noise kecil tidak mereroute terus-menerus | AC-014.1–3, FR-064/065 | Should |
| AT-020 | Slot penuh dengan beberapa alternatif dan kondisi berubah | Hanya alternatif valid; tetap divalidasi ulang saat pilih | AC-015.1–2, FR-066 | Should |
| AT-021 | Jadwal mahasiswa/dosen dan navigasi dari jadwal | Jadwal sesuai pengguna/exception, tujuan rute sesuai ruang | AC-016/017, FR-067/068 | Should |
| AT-022 | QR kontekstual, notifikasi, support dan analitik dengan fixture | Role tidak bocor; notifikasi privat; support unik; grafik cocok data sumber | AC-018–021, FR-069–073 | Should |
| AT-023 | Fitur Could/Pending dipilih masuk rilis | Kriteria `AC-022`–`AC-035` yang relevan diuji; yang ditunda berstatus Deferred | FR-074–087 | Could/Pending |

### 11.2 Kriteria rilis dan Definition of Done

- Seluruh `FR-001`–`FR-063` dan `AT-001`–`AT-018` **ditargetkan** terpenuhi untuk menyatakan MVP Must lulus; jika ada gap, statusnya **Fail/Blocked/Deferred dengan alasan**, bukan dianggap otomatis lulus.
- `FR-064`–`FR-087` hanya menjadi release gate jika fitur tersebut benar-benar dimasukkan dalam rilis; fitur pending butuh persetujuan prioritas.
- Pemeriksaan keamanan mencakup hak akses lintas akun, validasi upload, token/session, transaksi reservasi dan rahasia pada repository.
- Pengujian dilakukan dengan data dummy yang mendukung kasus negatif dan positif, perangkat Android target, backend web, dan jaringan LAN fallback.
- Bukti actual result, tanggal, versi build, perangkat, jaringan, tester dan screenshot/log aman dicatat di Testing Documentation; SRS tidak mengarang hasil uji.
- Visual baseline harus konsisten, terbaca, tidak overflow, status/error jelas; penerimaan didasarkan pada pemeriksaan nyata, bukan jumlah fitur atau hiasan.

### 11.3 Format test case yang disarankan

```text
Test Case ID   : TC-RES-001
Reference      : FR-031, AT-011, AC-006.4
Precondition   : Akun A/B valid; room & interval sama; slot awal kosong
Action         : Kirim dua reservasi hampir bersamaan
Expected       : Maksimal satu reservasi terkonfirmasi
Actual         : <isi setelah dijalankan>
Status         : Not Run / Pass / Fail / Blocked / Deferred
Evidence       : <screenshot/log sanitized dan versi build>
```

## 12. Requirement Traceability

### 12.1 Matriks BRD → PRD → SRS

Semua `BR-01`–`BR-22` terpetakan ke FR, sedangkan `PR-034`–`PR-035` tetap diberi status pending priority. Rentang ID inklusif. AC PRD yang relevan mengikuti nomor PR masing-masing, bukan digantikan oleh AT.

| BRD | Prioritas BRD | PRD / user story | SRS FR | Acceptance basis |
|---|---|---|---|---|
| BR-01 | Must | PR-001 / US-001 | FR-001–007 | AC-001, AT-001–002 |
| BR-02 | Must | PR-002–004 / US-002–004 | FR-008–021 | AC-002–004, AT-003–006 |
| BR-03 | Must | PR-012 / US-012 | FR-054–059 | AC-012, AT-007 |
| BR-04 | Must | PR-005 / US-005 | FR-022–025 | AC-005, AT-008 |
| BR-05 | Must | PR-006–007 / US-006–007 | FR-026–035 | AC-006–007, AT-009–012 |
| BR-06 | Must | PR-011 / US-011 | FR-049–053 | AC-011, AT-009/012 |
| BR-07 | Must | PR-008 / US-008 | FR-036–041 | AC-008, AT-013–014 |
| BR-08 | Must | PR-009 / US-009 | FR-042–045 | AC-009, AT-015 |
| BR-09 | Must | PR-010 / US-010 | FR-046–048 | AC-010, AT-016 |
| BR-10 | Must | PR-011–012 / US-011–012 | FR-049–059 | AC-011–012, AT-007/018 |
| BR-11 | Must | PR-001/006/013 | FR-006/028–032/060–063; NFR-001–008 | AC-013, AT-011/014/017–018 |
| BR-12 | Should | PR-014 / US-014 | FR-064–065 | AC-014, AT-019 |
| BR-13 | Should | PR-015 / US-015 | FR-066 | AC-015, AT-020 |
| BR-14 | Should | PR-016–017 / US-016–017 | FR-067–068 | AC-016–017, AT-021 |
| BR-15 | Should | PR-018 / US-018 | FR-069 | AC-018, AT-022 |
| BR-16 | Should | PR-019 / US-019 | FR-070–071 | AC-019, AT-022 |
| BR-17 | Should | PR-020 / US-020 | FR-072 | AC-020, AT-022 |
| BR-18 | Should | PR-021 / US-021 | FR-073 | AC-021, AT-022 |
| BR-19 | Could | PR-022–026 / US-022–026 | FR-074–078 | AC-022–026, AT-023 |
| BR-20 | Could | PR-027–028 / US-027–028 | FR-079–080 | AC-027–028, AT-023 |
| BR-21 | Could | PR-029–030 / US-029–030 | FR-081–082 | AC-029–030, AT-023 |
| BR-22 | Could | PR-031–033 / US-031–033 | FR-083–085 | AC-031–033, AT-023 |
| Kebutuhan lintas modul BRD §6 | Pending untuk perluasan | PR-034–035 / US-034–035 | FR-086–087 | AC-034–035, AT-023 |

### 12.2 Matriks tiap PRD → FR

| PRD | FR terkait | Prioritas |
|---|---|---|
| PR-001 | FR-001–007 | Must |
| PR-002 | FR-008–012 | Must |
| PR-003 | FR-013–017, FR-020 | Must |
| PR-004 | FR-018–021 | Must |
| PR-005 | FR-022–025 | Must |
| PR-006 | FR-028–032, FR-035 | Must |
| PR-007 | FR-026–027, FR-030, FR-033–034 | Must |
| PR-008 | FR-036–041 | Must |
| PR-009 | FR-042–045 | Must |
| PR-010 | FR-046–048 | Must |
| PR-011 | FR-049–053 | Must |
| PR-012 | FR-054–059 | Must |
| PR-013 | FR-006, FR-060–063; NFR-001–022 sesuai cakupan | Must |
| PR-014 | FR-064–065 | Should |
| PR-015 | FR-066 | Should |
| PR-016 | FR-067 | Should |
| PR-017 | FR-068 | Should |
| PR-018 | FR-069 | Should |
| PR-019 | FR-070–071 | Should |
| PR-020 | FR-072 | Should |
| PR-021 | FR-073 | Should |
| PR-022 | FR-074 | Could |
| PR-023 | FR-075 | Could |
| PR-024 | FR-076 | Could |
| PR-025 | FR-077 | Could |
| PR-026 | FR-078 | Could |
| PR-027 | FR-079 | Could |
| PR-028 | FR-080 | Could |
| PR-029 | FR-081 | Could |
| PR-030 | FR-082 | Could |
| PR-031 | FR-083 | Could |
| PR-032 | FR-084 | Could |
| PR-033 | FR-085 | Could |
| PR-034 | FR-086 | Pending priority |
| PR-035 | FR-087 | Pending priority |

### 12.3 NFR → sumber

| NFR | Sumber utama |
|---|---|
| NFR-001–008 | RB §2/10–11, BR-11, PR-013/§9, AC-013 |
| NFR-009–013 | RB §4/9/13, BRD §6.1/§10, PRD §8–9 |
| NFR-014–016 | RB §10–11, PRD §9 |
| NFR-017 | RB §3–4, BRD RULE-03/08, PRD §1/9 |
| NFR-018–021 | RB §12–16, BRD §10–14, PRD §11/14 |
| NFR-022 | RB §10, PRD §9 |

### 12.4 Aturan bisnis BRD → aturan SRS

`RULE-01`–`RULE-15` ↔ `BRU-001`–`BRU-015` secara berurutan. Tidak ada perubahan aturan lintas dokumen.

## 13. Risiko, keputusan terbuka, dan perubahan

### 13.1 Ketidakpastian yang harus diselesaikan sebelum mengunci desain fisik/API

| ID | Keputusan yang **belum final** | Dokumen/tempat penyelesaian | Ketergantungan |
|---|---|---|---|
| OD-01 | Nilai batas reservasi, horizon, durasi, jam buka, kebijakan lab, granularitas/buffer | System Config / API / acceptance fixture | FR-029/032 |
| OD-02 | Perubahan kelas dan dampak penutupan ruang terhadap reservasi **yang sudah ada** | Aturan bisnis tambahan dengan persetujuan tim | FR-047/051 |
| OD-03 | Gambar denah simulasi, skala, node/edge dan checkpoint | Database Design / desain denah | FR-013–021, FR-054–059 |
| OD-04 | Penyedia outdoor routing, tile dan atribusi | System Architecture | FR-009–011 |
| OD-05 | Formula langkah/heading PDR, threshold map matching/rerouting dan cara menguji | Navigasi design/testing (Should) | FR-064–065 |
| OD-06 | Jumlah/ukuran/tipe file dan akses storage untuk foto | API Specification / storage policy | FR-037/061, VAL-015 |
| OD-07 | Response schema, pagination, token expiry, throttling dan polling | API Specification | FR-006/060/070, ERR-001–016 |
| OD-08 | Profil edit, waktu reminder, filter analytics, definisi denominator | PRD backlog/SRS revision bila disetujui | FR-070/073/077 |
| OD-09 | ERD fisik, foreign key/index, mekanisme locking dan backup deployment | Database Design / Architecture | FR-028–031, NFR-007/020 |
| OD-10 | Hosting HTTPS, persistent storage, scheduler; versi paket lama yang bisa dipakai ulang | Setup/README/Deployment Plan | NFR-005/018 |
| OD-11 | Logo final, token warna, wireframe dan referensi visual | UI/UX Guidelines | NFR-010–012 |
| OD-12 | Prioritas PR-034/035 dan cakupan kalender admin yang tidak menghambat Must | Product backlog dan kesepakatan tim | FR-086–087 |

**Aturan pengelolaan keputusan:** SRS ini boleh mendeskripsikan *validasi berdasarkan konfigurasi*, tetapi tidak boleh mengisi nilai yang belum diputuskan dan menyebutnya final. Jika sebuah nilai operasional wajib tersedia untuk pengujian, catat sebagai **nilai konfigurasi demo sementara**, sumber persetujuan, tanggal, dan pengaruhnya pada acceptance test.

### 13.2 Risiko dan mitigasi

| Risiko | Dampak | Mitigasi berdasarkan sumber |
|---|---|---|
| Cakupan 3 modul + waktu pendek | Alur inti tidak selesai | MoSCoW, kontrak API, feature freeze, Should/Could deferred |
| PDR drift dan denah dummy | Navigasi menyesatkan | Label simulasi/eksperimental, QR/manual, uji di area terukur |
| Double booking | Data dan jadwal tidak konsisten | Locking dan re-check server dalam transaksi, concurrency test |
| Perubahan status fasilitas | Room Finder menampilkan status keliru | Satu sumber status operasional + pembatasan admin |
| Kebocoran identitas/foto | Risiko privasi | Role/ownership backend, storage privat, test akses silang |
| Gangguan provider dan hosting | Demo terputus | Error/fallback, LAN demo, verifikasi layanan sebelum presentasi |
| Integrasi Flutter/Laravel terlambat | UI tidak sesuai response API | Kontrak API dibekukan, fixture bersama dan tes integrasi |
| UI terkesan generik/tidak konsisten | Kualitas visual kurang | Design tokens, referensi pengguna, review visual, tanpa efek dekoratif berlebihan |

### 13.3 Kontrol perubahan

Setiap permintaan perubahan mencatat: `(ID perubahan, sumber, FR/PR/BR terdampak, alasan, perubahan prioritas, dampak jadwal, dampak DB/API/UI, penanggung jawab, keputusan, tanggal, status uji)`. Jangan langsung mengubah FR Must atau membuat aturan reservasi baru hanya karena AI menghasilkan kode yang demikian.

## 14. Panduan implementasi untuk AI coding tools

1. **Baca sumber** RB, BRD, PRD dan SRS terlebih dahulu; implementasikan hanya FR yang dipilih pada backlog rilis.
2. **Mulai dari Must:** FR-001–063. Jangan membuat fitur Should/Could sebagai dependency wajib.
3. **Pisahkan tanggung jawab:** Flutter menangani tampilan/navigasi lokal; Laravel memvalidasi bisnis/akses serta mengelola data.
4. **Freeze API contract** sebelum frontend dan backend coding paralel; tentukan bentuk request/response/error dan referensi schema di dokumen API.
5. **Database seperlunya:** buat skema 3NF yang mendukung FR nyata; jangan memaksakan 36 kandidat tabel; gunakan migration/seeder dan constraint relevan.
6. **Uji pada tiap vertical slice:** auth, graf, ketersediaan, concurrency reservasi, laporan, status/closure, owner/admin media.
7. **Tidak ada klaim palsu:** data/denah dummy diberi label, PDR eksperimental, online admin hanya diklaim setelah deploy dan akses diuji.
8. **Keamanan:** jangan commit `.env`, secret, identitas nyata, foto pribadi, token; jangan mengekspos bukti privat melalui public storage.
9. **Hindari AI slop dan overengineering:** gunakan Manrope/indigo dengan visual natural, komponen reusable, penanganan state; tidak perlu menambah mikroservis, chatbot atau dependensi yang tidak diminta.
10. **Sebelum menyerahkan modul:** tunjukkan FR/AC/AT terkait, perubahan kode/migration, cara uji, hasil aktual, known issues dan status selesai/deferred.

### 14.1 Urutan implementasi yang disarankan (bukan penambahan scope)

```text
Data demo & auth ──┬─> Gedung/denah/graf -> QR/manual -> Dijkstra -> GPS
                   ├─> Akademik/ruangan/jadwal -> validasi -> reservasi
                   └─> Fasilitas/laporan -> admin workflow -> room closure
                                       \___________________________/
                                         Integration Testing
```

Target feature freeze: **1 Desember 2026**, stabilisasi 2–4 Desember, pengumpulan 5 Desember; perubahan milestone hanya jika tim menyetujuinya.

## 15. Riwayat versi

| Versi | Tanggal | Ringkasan |
|---|---|---|
| 1.0 | 21 November 2026 | SRS pertama diturunkan dari RB/BRD/PRD v1.0: 87 FR, 22 NFR, 15 aturan bisnis, 20 validasi, 16 kategori error, 23 acceptance tests, dan traceability 22 BRD serta 35 PRD. Belum ada hasil pengujian aktual. |

---

**Status akhir dokumen:** *Siap menjadi baseline penyusunan System Architecture, ERD/Data Dictionary, API Specification, dan test cases.* Dokumen tidak menyatakan aplikasi sudah dibuat, diuji atau berhasil dideploy. Keputusan teknis yang belum terkunci harus diproses melalui dokumen terkait dan kontrol perubahan, bukan ditambahkan tanpa persetujuan.
