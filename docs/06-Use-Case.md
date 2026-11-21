# UniPath — Use Case Diagram & Specification v1.0

**Nama produk:** UniPath — Smart Campus Assistant  
**Versi:** 1.0  
**Status:** Rancangan sesuai baseline, **belum diuji/diimplementasikan**  
**Tanggal:** 21 November 2026 (tanggal baseline)  
**Batas proyek:** Gedung Dekanat Lama (Lab. Terpadu) FT UNP; denah/data **simulasi**  
**Target MVP:** Prototipe Android Flutter dan dashboard admin Laravel; tiga modul inti seimbang  
**Deadline rencana:** 5 Desember 2026

> **Sumber otoritatif (berurutan):** `UniPath_Requirement_Baseline_v1.0.md`; `UniPath_BRD_v1.0.md`; `UniPath_PRD_v1.0.md`; `UniPath_SRS_v1.0.md`; `UniPath_System_Architecture_v1.0.md`; `UniPath_ERD_Data_Dictionary_v1.0.md`. Dokumen ini memvisualisasikan kebutuhan yang sudah ada, **bukan mengusulkan fitur baru**. Bila ada konflik, rujuk sumber dan buat revisi terkendali.

## Daftar isi

1. [Tujuan dan notasi](#1-tujuan-dan-notasi)
2. [Aktor dan batas sistem](#2-aktor-dan-batas-sistem)
3. [Diagram ringkasan sistem](#3-diagram-ringkasan-sistem)
4. [Use case akses dan navigasi](#4-use-case-akses-dan-navigasi)
5. [Use case Smart Room Finder & Scheduling](#5-use-case-smart-room-finder--scheduling)
6. [Use case Facility Reporting](#6-use-case-facility-reporting)
7. [Use case Dashboard Admin & Map Management](#7-use-case-dashboard-admin--map-management)
8. [Use case fitur Should/Could dan pending](#8-use-case-fitur-shouldcould-dan-pending)
9. [Katalog use case dan skenario inti](#9-katalog-use-case-dan-skenario-inti)
10. [Matriks hak akses](#10-matriks-hak-akses)
11. [Aturan relasi include/extend dan business rules](#11-aturan-relasi-includeextend-dan-business-rules)
12. [Matriks MoSCoW](#12-matriks-moscow)
13. [Requirement traceability](#13-requirement-traceability)
14. [Acceptance checklist dan batas pengujian](#14-acceptance-checklist-dan-batas-pengujian)
15. [Risiko, keputusan terbuka, dan kontrol perubahan](#15-risiko-keputusan-terbuka-dan-kontrol-perubahan)
16. [Cara render diagram dan riwayat versi](#16-cara-render-diagram-dan-riwayat-versi)

## 1. Tujuan dan notasi

Dokumen ini menggambarkan **interaksi aktor dengan sistem** (bukan urutan proses teknis atau struktur tabel). Diagram *kanonis* ditulis dalam **PlantUML Use Case** karena Mermaid belum menyediakan sintaks UML use case khusus yang setara. Diagram ringkasan juga tersedia dalam Mermaid `flowchart` untuk peninjauan cepat di editor Markdown; **diagram Mermaid adalah peta keterlibatan, bukan UML formal**.

| Notasi | Makna | Aturan penggunaan |
|---|---|---|
| Garis aktor—use case | Aktor memulai/berpartisipasi | Menunjukkan akses, bukan pemilik data |
| `<<include>>` | Perilaku wajib yang selalu dijalankan oleh use case pemanggil | Panah **dari** use case utama **ke** use case yang disertakan |
| `<<extend>>` | Perilaku opsional/kondisional pada extension point | Panah **dari** use case ekstensi **ke** use case dasar |
| Prasyarat autentikasi | Pengguna sudah login/berotorisasi | **Tidak** dimodelkan sebagai `include` login pada setiap use case |
| `[M]`, `[S]`, `[C]`, `[P]` | Must, Should, Could, Pending priority | Prioritas mengikuti PRD/SRS; [P] **bukan** Must |

**Batas sistem:** aplikasi Flutter, REST API Laravel, website admin Laravel dan data layanan termasuk dalam UniPath; sistem operasi Android, GPS, sensor, kamera, OSM/tile/routing luar, dan pengguna manusia adalah eksternal. Diagram tidak menyiratkan integrasi SSO kampus, IoT, AR, FCM atau layanan darurat.

## 2. Aktor dan batas sistem

| ID | Aktor | Kanal | Identitas & wewenang | Catatan |
|---|---|---|---|---|
| ACT-01 | **Tamu (Pengunjung umum)** | Flutter tanpa login | Lokasi/gedung publik, GPS outdoor, QR lokasi, denah indoor, rute Dijkstra, pemilihan posisi | **Tidak** melihat jadwal privat/ketersediaan akademik, membuat reservasi atau laporan |
| ACT-02 | **Mahasiswa** (termasuk mahasiswa baru) | Flutter; NIM/password | Hak tamu + Room Finder, reservasi, laporan dan riwayat sendiri; fitur lain sesuai prioritas rilis | Tidak bisa akses transaksi privat pengguna lain |
| ACT-03 | **Dosen** | Flutter; NIP/password | Hak layanan akademik/fasilitas setara mahasiswa; jadwal berdasarkan dosen bila Should tersedia | Tidak memiliki hak admin |
| ACT-04 | **Admin** (merangkap sarpras) | Website Laravel, session | Kelola data, peta, jadwal, reservasi, fasilitas/laporan, konfigurasi, dashboard | **Single role**, bukan berarti tepat satu akun selamanya |

**Pewarisan konseptual:** mahasiswa dan dosen boleh memakai fungsi publik yang sama seperti tamu, tetapi diagram tidak mengandalkan generalisasi UML aktor agar otorisasi mudah diaudit. Tidak ada aktor mandiri “Mahasiswa Baru” atau “Petugas Sarpras”. Tidak ada aktor eksternal yang mengakses DB langsung.

## 3. Diagram ringkasan sistem

Diagram Mermaid berikut memudahkan orientasi saat meninjau di GitHub. **Ini bukan diagram UML use case formal**; notasi PlantUML pada bagian setelahnya adalah sumber diagram yang kanonis.

```mermaid
flowchart LR
  G["Tamu"] --> NAV["Navigasi publik (Must)"]
  S["Mahasiswa"] --> NAV
  L["Dosen"] --> NAV
  S --> ROOM["Room Finder & Reservasi (Must)"]
  L --> ROOM
  S --> REP["Pelaporan fasilitas (Must)"]
  L --> REP
  A["Admin"] --> MAP["Manajemen peta & data (Must)"]
  A --> SCH["Kelola jadwal & reservasi (Must)"]
  A --> HANDLE["Verifikasi & penanganan laporan (Must)"]
  A --> DASH["Dashboard statistik (Must)"]
  NAV -. "QR kontekstual / PDR (Should)" .-> EXT["Fitur tambahan"]
  ROOM -. "Alternatif & jadwal pribadi (Should)" .-> EXT
  REP -. "Dukungan & notifikasi (Should)" .-> EXT
```

### Diagram PlantUML — konteks use case inti

```plantuml
@startuml
left to right direction
skinparam shadowing false
skinparam packageStyle rectangle
actor "Tamu" as Guest
actor "Mahasiswa" as Student
actor "Dosen" as Lecturer
actor "Admin / Sarpras" as Admin
rectangle "UniPath — MVP" {
 usecase "[M] Navigasi kampus" as UC_NAV
 usecase "[M] Cari & cek ruangan" as UC_ROOM
 usecase "[M] Reservasi / batalkan" as UC_RES
 usecase "[M] Buat & pantau laporan" as UC_REP
 usecase "[M] Kelola data & jadwal" as UC_MGMT
 usecase "[M] Kelola peta & QR" as UC_MAP
 usecase "[M] Tangani laporan & kondisi" as UC_HANDLE
 usecase "[M] Pantau statistik dasar" as UC_DASH
}
Guest -- UC_NAV
Student -- UC_NAV
Lecturer -- UC_NAV
Student -- UC_ROOM
Lecturer -- UC_ROOM
Student -- UC_RES
Lecturer -- UC_RES
Student -- UC_REP
Lecturer -- UC_REP
Admin -- UC_MGMT
Admin -- UC_MAP
Admin -- UC_HANDLE
Admin -- UC_DASH
@enduml
```

`[M]` mengacu pada **Must Have**; kasus rinci, batasan akses, dan dependensi tersedia pada bagian berikut.

## 4. Use case akses dan navigasi

### Diagram PlantUML (kanonis)

```plantuml
@startuml
left to right direction
skinparam shadowing false
actor "Tamu" as Guest
actor "Mahasiswa" as Student
actor "Dosen" as Lecturer
rectangle "UniPath — Akses dan Navigasi" {
 usecase "UC-001 [M]\nLogin akademik" as Login
 usecase "UC-002 [M]\nLogout" as Logout
 usecase "UC-003 [M]\nCari lokasi publik" as Search
 usecase "UC-004 [M]\nLihat peta outdoor & GPS" as Outdoor
 usecase "UC-005 [M]\nNavigasi indoor" as Indoor
 usecase "UC-006 [M]\nTentukan posisi manual" as Manual
 usecase "UC-007 [M]\nScan QR checkpoint" as Scan
 usecase "UC-008 [M]\nKonfirmasi lantai" as Floor
 usecase "UC-009 [M]\nHitung rute Dijkstra" as Route
}
Guest -- Search
Guest -- Outdoor
Guest -- Indoor
Guest -- Manual
Guest -- Scan
Student -- Login
Lecturer -- Login
Student -- Logout
Lecturer -- Logout
Student -- Search
Lecturer -- Search
Student -- Outdoor
Lecturer -- Outdoor
Student -- Indoor
Lecturer -- Indoor
Student -- Manual
Lecturer -- Manual
Student -- Scan
Lecturer -- Scan
Indoor ..> Route : <<include>>
Floor ..> Indoor : <<extend>>\n[ketika pindah lantai]
@enduml
```

**Aturan:** GPS **bukan** penentu lantai, posisi QR/manual tetap tersedia tanpa PDR, rute hanya memakai gedung/graf terpublikasi serta edge aktif. Denah dummy jelas diberi label **simulasi**, bukan arah fisik terverifikasi. Jika izin GPS ditolak, QR/manual tetap tersedia. PDR dan auto rerouting dipetakan dalam Should, bukan menjadi prasyarat UC-005.

## 5. Use case Smart Room Finder & Scheduling

```plantuml
@startuml
left to right direction
skinparam shadowing false
actor "Mahasiswa" as Student
actor "Dosen" as Lecturer
actor "Admin" as Admin
rectangle "UniPath — Room Finder & Reservasi" {
 usecase "UC-010 [M]
Cari ruangan & ketersediaan" as Find
 usecase "UC-011 [M]
Lihat detail ruangan" as Detail
 usecase "UC-012 [M]
Buat reservasi" as Book
 usecase "UC-013 [M]
Validasi konflik & kebijakan" as Validate
 usecase "UC-014 [M]
Konfirmasi reservasi atomik" as Commit
 usecase "UC-015 [M]
Batalkan reservasi" as Cancel
 usecase "UC-016 [M]
Lihat riwayat reservasi sendiri" as History
 usecase "UC-017 [M]
Kelola jadwal, kebijakan & penutupan" as AdminPolicy
 usecase "UC-018 [M]
Tinjau / batalkan reservasi" as AdminBook
}
Student -- Find
Lecturer -- Find
Student -- Detail
Lecturer -- Detail
Student -- Book
Lecturer -- Book
Student -- Cancel
Lecturer -- Cancel
Student -- History
Lecturer -- History
Admin -- AdminPolicy
Admin -- AdminBook
Book ..> Validate : <<include>>
Book ..> Commit : <<include>>
@enduml
```

`UC-014` merupakan perilaku server yang wajib pada jalur sukses `UC-012`; penolakan validasi berarti tidak ada commit. Ketika reservasi hendak dikonfirmasi, backend mengunci sumber daya konflik relevan dan **memeriksa ulang** sebelum commit. Validasi bentrok mencakup ruangan, dosen/kelas **jika relevan**, kapasitas, kebijakan per ruang, jam operasional, penutupan dan batas konfigurasi admin. Interval saling menyentuh bukan konflik tanpa buffer kebijakan. `UC-017` menyatukan pengelolaan akademik yang mendasari reservasi, tetapi tidak menyiratkan hak pengguna akademik mengubah jadwal.

## 6. Use case Facility Reporting

```plantuml
@startuml
left to right direction
skinparam shadowing false
actor "Mahasiswa" as Student
actor "Dosen" as Lecturer
actor "Admin / Sarpras" as Admin
rectangle "UniPath — Facility Reporting" {
 usecase "UC-019 [M]
Buat laporan fasilitas" as Submit
 usecase "UC-020 [M]
Pilih lokasi laporan" as Locate
 usecase "UC-021 [M]
Lampirkan foto bukti" as Photo
 usecase "UC-022 [M]
Pantau laporan pribadi" as Own
 usecase "UC-023 [M]
Lihat ringkasan kondisi" as Summary
 usecase "UC-024 [M]
Verifikasi / tolak laporan" as Verify
 usecase "UC-025 [M]
Ubah status penanganan" as Status
 usecase "UC-026 [M]
Catat riwayat status" as Audit
 usecase "UC-027 [M]
Tutup / batasi ruang" as Closure
 usecase "UC-028 [M]
Perbarui inventaris & kondisi" as Facility
}
Student -- Submit
Lecturer -- Submit
Student -- Own
Lecturer -- Own
Student -- Summary
Lecturer -- Summary
Admin -- Verify
Admin -- Status
Admin -- Closure
Admin -- Facility
Submit ..> Locate : <<include>>
Submit ..> Photo : <<include>>
Verify ..> Audit : <<include>>
Status ..> Audit : <<include>>
Closure ..> Verify : <<extend>>
[setelah verifikasi, bila diperlukan]
@enduml
```

**Catatan terhadap `<<extend>>`:** pembatasan ruang adalah keputusan admin setelah laporan diverifikasi; diagram menunjukkan kondisi yang membolehkan keputusan tersebut, **bukan** aksi otomatis tiap verifikasi. Secara penggunaan nyata admin dapat memulai tindakan pembatasan dari pengelolaan operasional tanpa selalu membuka proses verifikasi laporan yang sama; relasi ini menggambarkan skenario yang dipicu oleh laporan. Ketika kebutuhan UI dirinci, use case `UC-027` tetap independen untuk penutupan administratif. Tidak ada laporan mentah yang otomatis menutup ruang.

Pengguna lain yang login hanya melihat **ringkasan tanpa identitas dan foto privat**. Foto minimal satu wajib untuk laporan baru; kategori sesuai baseline. Status: `menunggu verifikasi → diverifikasi → dalam perbaikan → selesai` atau `menunggu verifikasi → ditolak` dengan alasan. Penyelesaian memerlukan catatan; tidak otomatis membuka penutupan lain yang masih berlaku. Laporan keamanan berbahaya menampilkan pesan menghubungi petugas langsung; UniPath bukan layanan darurat.

## 7. Use case Dashboard Admin & Map Management

```plantuml
@startuml
left to right direction
skinparam shadowing false
actor "Admin / Sarpras" as Admin
rectangle "UniPath — Admin Web (Must)" {
 usecase "UC-029 [M]
Login / logout admin" as Auth
 usecase "UC-030 [M]
Kelola akun & data akademik" as Academic
 usecase "UC-031 [M]
Kelola gedung, lantai & ruangan" as Building
 usecase "UC-032 [M]
Unggah denah & tentukan skala" as Floorplan
 usecase "UC-033 [M]
Kelola node/edge dari klik denah" as Graph
 usecase "UC-034 [M]
Kelola QR checkpoint" as QR
 usecase "UC-035 [M]
Publikasikan gedung" as Publish
 usecase "UC-036 [M]
Validasi kelengkapan & graf" as Validate
 usecase "UC-037 [M]
Kelola inventaris fasilitas" as Inventory
 usecase "UC-038 [M]
Pantau statistik dasar" as Dashboard
}
Admin -- Auth
Admin -- Academic
Admin -- Building
Admin -- Floorplan
Admin -- Graph
Admin -- QR
Admin -- Publish
Admin -- Inventory
Admin -- Dashboard
Publish ..> Validate : <<include>>
@enduml
```

**Batas publikasi:** objek draft atau graf invalid tidak boleh tersedia melalui API navigasi publik. Validasi memeriksa lantai, denah/skala, node/edge valid, keterhubungan destinasi dan konektor lintas lantai. `UC-033` adalah **Level 2**: klik denah untuk koordinat node, edge melalui formulir; **bukan** editor CAD/drag-and-drop lengkap. Admin juga menjalankan UC-017/018 dan UC-024–028 di kanal web.

## 8. Use case fitur Should/Could dan pending

### 8.1 Should Have — tidak memblokir MVP

```plantuml
@startuml
left to right direction
skinparam shadowing false
actor "Pengguna navigasi" as User
actor "Mahasiswa / Dosen" as Academic
actor "Admin" as Admin
rectangle "UniPath — Should Have" {
 usecase "UC-039 [S]
Estimasi PDR & map matching" as PDR
 usecase "UC-040 [S]
Auto rerouting" as Reroute
 usecase "UC-041 [S]
Rekomendasi jadwal/ruang alternatif" as Alt
 usecase "UC-042 [S]
Lihat jadwal pribadi" as Personal
 usecase "UC-043 [S]
Schedule to Route" as GoTo
 usecase "UC-044 [S]
QR kontekstual" as Context
 usecase "UC-045 [S]
Pusat notifikasi in-app" as Notif
 usecase "UC-046 [S]
Dukung laporan serupa" as Support
 usecase "UC-047 [S]
Lihat analitik enam indikator" as Analytics
 usecase "[M] Reservasi (referensi UC-012)" as Book
 usecase "[M] Navigasi indoor (referensi UC-005)" as Indoor
}
User -- PDR
User -- Reroute
User -- Context
Academic -- Alt
Academic -- Personal
Academic -- GoTo
Academic -- Notif
Academic -- Support
Admin -- Analytics
Alt ..> Book : <<extend>>
[jika konflik dan fitur tersedia]
Reroute ..> Indoor : <<extend>>
[deviasi cukup dan PDR tersedia]
GoTo ..> Indoor : <<extend>>
[akses dari jadwal]
@enduml
```

`<<extend>>` di sini adalah **visualisasi opsional kondisional**, tidak boleh dimaknai sebagai kewajiban implementasi Should sebelum fitur Must dapat berfungsi. Jadwal alternatif tetap harus divalidasi ulang ketika dipilih; PDR ditandai **estimasi eksperimental**, bukan navigasi presisi. Smart QR membatasi tindakan sesuai role dan QR tidak berfungsi sebagai kredensial login.

### 8.2 Could Have dan prioritas belum dikunci

```plantuml
@startuml
left to right direction
skinparam shadowing false
actor "Mahasiswa / Dosen" as Academic
actor "Admin" as Admin
actor "Semua pengguna" as All
rectangle "UniPath — Could / Pending" {
 usecase "UC-048 [C]
Kalender akademik lengkap" as Calendar
 usecase "UC-049 [C]
Favorit lokasi" as Fav
 usecase "UC-050 [C]
Pengumuman gedung" as Ann
 usecase "UC-051 [C]
Profil & preferensi lengkap" as Profile
 usecase "UC-052 [C]
Kontak & panduan" as Help
 usecase "UC-053 [C]
Feedback penyelesaian" as Feed
 usecase "UC-054 [C]
Pesan terkait laporan" as Msg
 usecase "UC-055 [C]
Export Excel / CSV" as Export
 usecase "UC-056 [C]
Audit log penting" as Audit
 usecase "UC-057 [C]
UI bilingual" as Lang
 usecase "UC-058 [C]
Tema light/dark/system" as Theme
 usecase "UC-059 [C]
Onboarding" as Onboard
 usecase "UC-060 [P]
Universal Search penuh" as Universal
 usecase "UC-061 [P]
Halaman aktivitas terpadu" as Activity
}
Academic -- Calendar
Academic -- Fav
Academic -- Profile
Academic -- Feed
Academic -- Msg
Academic -- Activity
Admin -- Ann
Admin -- Msg
Admin -- Export
Admin -- Audit
Admin -- Calendar
All -- Help
All -- Lang
All -- Theme
All -- Onboard
All -- Universal
@enduml
```

**Batas [P]:** Universal Search lengkap `PR-034` dan Aktivitas Terpadu `PR-035` **belum diberi prioritas** dalam baseline; hanya *search lokasi publik* dan *riwayat reservasi/laporan milik sendiri* merupakan Must. Pusat notifikasi bergantung pada UC-045 Should. Hak terhadap konten berlaku sesuai autentikasi dan kelayakan fitur di rilis; contoh visual di atas tidak membebaskan batas RBAC.

## 9. Katalog use case dan skenario inti

### 9.1 Katalog ringkas

| ID | Use case | Aktor | Kanal | Prasyarat utama | Hasil utama |
|---|---|---|---|---|---|
| UC-001 | Login akademik | Mahasiswa, Dosen | Flutter | Akun dummy aktif | Token sesuai role |
| UC-002 | Logout akademik | Mahasiswa, Dosen | Flutter | Token aktif | Token dicabut |
| UC-003 | Cari lokasi publik | Tamu, Mahasiswa, Dosen | Flutter | Data gedung terpublikasi | Lokasi ditemukan/empty state |
| UC-004 | Lihat GPS outdoor | Tamu, Mahasiswa, Dosen | Flutter | Izin lokasi bila perlu | Marker dan informasi/rute sesuai dukungan |
| UC-005 | Navigasi indoor | Tamu, Mahasiswa, Dosen | Flutter | Denah/graf publik | Rute atau pesan tidak ada jalur |
| UC-006 | Tetapkan posisi manual | Tamu, Mahasiswa, Dosen | Flutter | Node aktif | Posisi awal lokal |
| UC-007 | Scan QR checkpoint | Tamu, Mahasiswa, Dosen | Flutter | Izin kamera; QR valid | Koreksi node/lantai |
| UC-008 | Konfirmasi lantai | Tamu, Mahasiswa, Dosen | Flutter | Perpindahan melalui tangga/lift | Lantai diperbarui |
| UC-009 | Hitung Dijkstra | Sistem Flutter | Flutter | Graf & titik valid | Jalur terpendek edge aktif |
| UC-010 | Cari ketersediaan | Mahasiswa, Dosen | Flutter | Login | Daftar ketersediaan sesuai waktu |
| UC-011 | Lihat detail ruang | Mahasiswa, Dosen | Flutter | Login | Jadwal, kondisi, kapasitas, foto |
| UC-012 | Buat reservasi | Mahasiswa, Dosen | Flutter→Laravel | Login, kebijakan mengizinkan | Reservasi terkonfirmasi atau ditolak |
| UC-013 | Validasi bentrok | Backend | Laravel | Data jadwal/booking terkini | Lolos/gagal dengan alasan |
| UC-014 | Konfirmasi atomik | Backend | Laravel | Lock & validasi ulang | Booking committed satu kali |
| UC-015 | Batalkan reservasi | Pemilik, Admin | Flutter/web | Ownership atau admin | Status batal dan ketersediaan terbarui |
| UC-016 | Lihat riwayat reservasi | Mahasiswa, Dosen | Flutter | Login | Hanya booking sendiri |
| UC-017 | Kelola jadwal & kebijakan | Admin | Web | Session admin | Data aturan/jadwal valid |
| UC-018 | Tinjau/batalkan reservasi | Admin | Web | Session admin | Daftar semua dan pembatalan |
| UC-019 | Kirim laporan fasilitas | Mahasiswa, Dosen | Flutter→Laravel | Login; foto dan lokasi | Laporan menunggu verifikasi |
| UC-020 | Tentukan lokasi laporan | Mahasiswa, Dosen | Flutter | Manual/QR/denah tersedia | Lokasi terkait laporan |
| UC-021 | Lampirkan foto | Mahasiswa, Dosen | Flutter | Kamera/galeri + validasi | Minimal satu foto privat |
| UC-022 | Pantau laporan sendiri | Mahasiswa, Dosen | Flutter | Login | Status dan riwayat pelapor |
| UC-023 | Lihat ringkasan kondisi | Mahasiswa, Dosen | Flutter | Login | Ringkasan tanpa identitas/bukti privat |
| UC-024 | Verifikasi/tolak laporan | Admin | Web | Laporan menunggu | Verified/rejected dengan alasan |
| UC-025 | Proses status laporan | Admin | Web | Transisi sah | Riwayat dan status baru |
| UC-026 | Catat histori status | Backend | Laravel | Ada perubahan status | Audit transisi status |
| UC-027 | Batasi/tutup ruang | Admin | Web | Keputusan admin; bila dari laporan harus terverifikasi | Closure aktif |
| UC-028 | Perbarui kondisi fasilitas | Admin | Web | Aset/lokasi valid | Kondisi inventaris terkini |
| UC-029 | Login/logout admin | Admin | Web | Kredensial admin | Session aman berakhir/aktif |
| UC-030 | Kelola akun & akademik | Admin | Web | Session admin | Data dasar konsisten |
| UC-031 | Kelola gedung/lantai/ruang | Admin | Web | Session admin | Draft master lokasi |
| UC-032 | Unggah denah/skala | Admin | Web | Gedung/lantai ada | Denah simulasi valid |
| UC-033 | Kelola node/edge | Admin | Web | Denah tersedia | Graf validatable |
| UC-034 | Kelola QR checkpoint | Admin | Web | Node/lokasi valid | Kode unik checkpoint |
| UC-035 | Publikasikan gedung | Admin | Web | Draft lengkap | Gedung terpublikasi |
| UC-036 | Validasi publikasi | Backend | Laravel | Draft dan graf | Valid/gagal dengan rincian |
| UC-037 | Kelola inventaris | Admin | Web | Lokasi valid | Data fasilitas terpelihara |
| UC-038 | Pantau statistik dasar | Admin | Web | Session admin | KPI dari sumber data |

### 9.2 UC-005 — Navigasi indoor dua lantai (Must)

- **Pemicu:** pengguna membuka tujuan indoor di denah terpublikasi.
- **Alur utama:** (1) pilih tujuan; (2) tetapkan titik awal manual atau QR, atau posisi terkalibrasi; (3) Flutter mengunduh data graf publik; (4) Dijkstra mencari jalur minimum edge aktif; (5) UI menampilkan garis, panah, teks, estimasi jarak; (6) bila lintas lantai, pengguna mengonfirmasi perpindahan pada tangga/lift.
- **Alternatif:** QR tidak dikenal → posisi tidak berubah; tujuan tak terhubung → pesan tak ada rute; GPS ditolak → manual/QR; denah dummy → label simulasi.
- **Postcondition:** rute hanya bersifat tampilan/estimasi di perangkat; **tidak menyimpan histori GPS/PDR ke server**.
- **Sumber:** `PR-002–004`, `FR-008–021`, `BR-02`.

### 9.3 UC-012 — Reservasi ruang (Must)

- **Pemicu:** mahasiswa/dosen memilih slot sesuai tujuan penggunaan.
- **Prasyarat:** login; room policy memperbolehkan; data ruangan/jadwal/kelas/dosen relevan tersedia.
- **Alur utama:** (1) pilih ruangan, tanggal, waktu, tujuan, peserta, kelas/dosen/mata kuliah bila relevan; (2) backend memvalidasi format, kebijakan, kapasitas, jam operasional, closure serta konflik; (3) backend mengunci sumber daya relevan; (4) validasi ulang; (5) commit reservasi terkonfirmasi; (6) tampilkan hasil.
- **Alternatif:** bentrok salah satu sumber daya → ditolak dengan alasan; permintaan simultan untuk slot yang sama → maksimal satu berhasil; layanan tidak tersedia → jangan tampilkan sukses palsu. Rekomendasi alternatif adalah **Should** (`UC-041`).
- **Postcondition:** reservasi hanya ada jika transaksi commit; pemilik dapat melihat/membatalkan sesuai aturan.
- **Sumber:** `PR-005–007`, `FR-022–035`, `BR-04–06`.

### 9.4 UC-019 — Pelaporan fasilitas (Must)

- **Pemicu:** mahasiswa/dosen memilih fitur lapor.
- **Alur utama:** (1) pilih lokasi melalui manual/QR/denah (ruangan atau area umum); (2) pilih kategori; (3) isi deskripsi; (4) lampirkan **minimal satu foto**; (5) backend memvalidasi akses, lokasi, media; (6) simpan laporan status **menunggu verifikasi** dan bukti privat.
- **Alternatif:** foto/lokasi invalid → tidak tercatat; masalah berbahaya → tampilkan kontak petugas langsung, bukan janji layanan darurat.
- **Postcondition:** hanya pelapor/admin melihat identitas dan bukti privat; pengguna akademik lain hanya ringkasan yang diizinkan.
- **Sumber:** `PR-008`, `FR-036–041`, `BR-07`.

### 9.5 UC-024/025/027 — Verifikasi, penanganan, dampak reservasi (Must)

- **Pemicu:** admin membuka laporan menunggu verifikasi.
- **Alur utama:** (1) tinjau data dan bukti; (2) tetapkan urgensi; (3) verifikasi atau tolak dengan alasan; (4) bila diverifikasi, admin dapat menetapkan closure/batas ruang; (5) pindah `diverifikasi → dalam perbaikan → selesai`, dengan catatan selesai wajib; (6) Room Finder dan validasi booking berikutnya membaca status/closure terbaru.
- **Alternatif:** laporan ditolak → alasan wajib; status melompati tahap → ditolak; menutup ruangan tidak otomatis membatalkan booking lama tanpa aturan khusus (open decision).
- **Sumber:** `PR-009–010`, `FR-042–048`, `BR-08–09`.

### 9.6 UC-035 — Publikasi peta (Must)

- **Pemicu:** admin meminta publikasi gedung draft.
- **Alur utama:** (1) data gedung/lantai/ruangan, denah dan skala dilengkapi; (2) node dibuat dengan klik denah; (3) edge dan konektor lantai diatur; (4) QR checkpoint mengarah ke node valid; (5) validator memeriksa integritas dan keterhubungan; (6) hanya bila valid, gedung dipublikasikan untuk API navigasi Flutter.
- **Alternatif:** graf tidak terhubung/dimensi invalid → tetap draft, tampilkan kesalahan.
- **Sumber:** `PR-012`, `FR-054–059`, `BR-03`.

## 10. Matriks hak akses

**Legenda:** `✓` = diizinkan menurut scope, `—` = tidak berwenang, `S` = bila Should diimplementasikan, `C` = bila Could diimplementasikan, `P` = prioritas belum dikunci; `✓` tidak berarti kode sudah selesai. Kolom Mahasiswa mencakup mahasiswa baru.

| Use case / akses | Tamu | Mahasiswa | Dosen | Admin |
|---|:---:|:---:|:---:|:---:|
| Cari lokasi, info gedung publik, GPS, denah, QR, navigasi | ✓ | ✓ | ✓ | — |
| Login akademik NIM/NIP | — | ✓ | ✓ | — |
| Login website admin | — | — | — | ✓ |
| Room Finder, jadwal/detail/ketersediaan | — | ✓ | ✓ | ✓¹ |
| Buat reservasi | — | ✓ | ✓ | — |
| Batalkan reservasi milik sendiri | — | ✓ | ✓ | — |
| Lihat/batalkan semua reservasi | — | — | — | ✓ |
| Buat laporan dengan foto | — | ✓ | ✓ | — |
| Lihat riwayat laporan sendiri | — | ✓ | ✓ | — |
| Lihat ringkasan kondisi fasilitas | — | ✓ | ✓ | ✓ |
| Baca identitas/bukti privat laporan | — | Pemilik | Pemilik | ✓ |
| Verifikasi, urgensi, status dan penutupan | — | — | — | ✓ |
| CRUD data akademik, jadwal, inventaris | — | — | — | ✓ |
| Upload denah; node/edge; QR; publikasi | — | — | — | ✓ |
| Pantau statistik dashboard dasar | — | — | — | ✓ |
| PDR & rerouting otomatis | S | S | S | — |
| Lihat jadwal pribadi dan Schedule to Route | — | S | S | — |
| Rekomendasi jadwal/ruangan alternatif | — | S | S | — |
| QR kontekstual | S² | S | S | — |
| Notification Center | — | S | S | — |
| Dukung laporan serupa | — | S | S | — |
| Analitik enam indikator | — | — | — | S |
| Favorit, profil lengkap, kalender akademik | — | C | C | C³ |
| Feedback laporan selesai | — | C (pelapor) | C (pelapor) | — |
| Pesan terkait laporan | — | C (pelapor) | C (pelapor) | C |
| Pengumuman, export, audit log | — | C (baca⁴) | C (baca⁴) | C (kelola) |
| UI bilingual, tema, onboarding | C | C | C | C³ |
| Universal Search lengkap | P (publik) | P | P | — |
| Aktivitas terpadu | — | P | P | — |

¹ Admin boleh membaca data layanan melalui dashboard web, bukan memakai endpoint mobile privat sebagai pengguna akademik. ² Hanya aksi publik. ³ Hanya jika relevan dengan UI kanal admin; tidak mengharuskan seluruh fitur mobile dibuat di web. ⁴ Pengumuman boleh dibaca sesuai audiens, sedangkan export/audit tetap **admin saja**. Akses API diverifikasi di server, bukan hanya tampilan.

## 11. Aturan relasi include/extend dan business rules

### 11.1 Daftar relasi UML eksplisit

| Relasi | Tipe | Alasan | Kondisi |
|---|---|---|---|
| UC-005 → UC-009 | `include` | Perhitungan Dijkstra wajib untuk rute indoor | Memiliki graf/tujuan valid |
| UC-008 → UC-005 | `extend` | Konfirmasi lantai tidak selalu diperlukan | Saat benar-benar berpindah lantai |
| UC-012 → UC-013 | `include` | Semua booking wajib divalidasi | Setiap submit booking |
| UC-012 → UC-014 | `include` | Booking berhasil harus committed atomik | Setelah validasi awal, pada jalur sukses |
| UC-019 → UC-020 | `include` | Semua laporan harus memiliki lokasi | Setiap kirim laporan |
| UC-019 → UC-021 | `include` | Semua laporan wajib memiliki foto | Setiap kirim laporan |
| UC-024 → UC-026 | `include` | Transisi verifikasi/penolakan harus tercatat | Setiap ubah status |
| UC-025 → UC-026 | `include` | Status penanganan harus tercatat | Setiap ubah status |
| UC-035 → UC-036 | `include` | Publikasi harus lolos validasi | Setiap percobaan publish |
| UC-041 → UC-012 | `extend` | Alternatif hanya jika permintaan gagal, jika fitur aktif | Slot bentrok/tidak valid dan fitur Should ada |
| UC-040 → UC-005 | `extend` | Reroute kondisional | PDR deviasi melewati ambang yang ditetapkan |
| UC-043 → UC-005 | `extend` | Navigasi dapat dipicu langsung dari jadwal | Pengguna memilih “Navigasi” pada jadwal |

**Catatan semantik:** UML Use Case menyatakan tujuan/interaksi, bukan tiap fungsi kode. `include` bukan berarti backend harus mengekspos endpoint terpisah; beberapa sub-use-case adalah operasi internal wajib. Auth dan authorization diperlakukan sebagai prasyarat/pemeriksaan silang. Relasi `extend` hanya digunakan ketika perilaku kondisional masuk akal; tidak semua dependensi produk menjadi extend.

### 11.2 Business rules yang harus dihormati

| Aturan | Implikasi use case | Referensi |
|---|---|---|
| Guest navigation only | UC-003–009 publik; UC-010–028 akademik/admin privat | RB §2; BR-01; FR-001–007 |
| QR bukan login | UC-007/034 hanya memberi konteks lokasi | RB §4; FR-056 |
| Simulasi indoor | Rute simulasi tidak boleh dipromosikan sebagai panduan fisik nyata | RB §3–4; PR-003 |
| Reservasi hanya mahasiswa/dosen sesuai room policy | UC-012 dibatasi RBAC + kebijakan | RB §5; PR-006–007 |
| Conflict validation | Backend memeriksa ruangan/dosen/kelas jika relevan dan semua batas | FR-028–032 |
| Concurrent booking | Lock + recheck dalam transaction | FR-031; SAD §8 |
| Pembatalan | Hanya owner/admin | RB §5; PR-007 |
| Report photo required | UC-021 selalu disertakan UC-019 | RB §6; FR-036–041 |
| Privacy | Ringkasan tidak memperlihatkan pelapor/bukti privat | RB §2,§6; PR-008 |
| Admin verifies & prioritizes | Perubahan status/urgensi bukan hak pengguna akademik | PR-009; FR-042–045 |
| Closure decision | Laporan mentah tidak otomatis menutup room | PR-010; FR-046–047 |
| Publication gating | Draft/invalid tidak muncul sebagai rute publik | PR-012; FR-057–058 |
| Should/Could optional | Must tidak tergantung fitur yang ditunda | RB §12; FR-063 |

## 12. Matriks MoSCoW

| Kategori | Use case | Acuan utama | Catatan |
|---|---|---|---|
| **Must** | UC-001–038 | PR-001–013; FR-001–063 | Jalur inti: auth, navigasi, reservasi, laporan, admin, statistik dasar |
| **Should** | UC-039–047 | PR-014–021; FR-064–073 | PDR, alternatif, jadwal, QR kontekstual, notifikasi, dukungan, analitik |
| **Could** | UC-048–059 | PR-022–033; FR-074–085 | Fitur pengalaman tambahan dan administrasi lanjut |
| **Pending** | UC-060–061 | PR-034–035; FR-086–087 | Belum dinaikkan ke Must/Should/Could; fallback minimum tetap Must |
| **Won't MVP** | Tidak dimodelkan | RB §12; PRD §4 | AI assistant, iOS, integrasi akademik nyata, semua gedung, validasi presisi indoor |

**Peringatan scope:** Katalog UC-001–038 adalah pengelompokan tujuan pengguna; ia tidak berarti ada 38 endpoint ataupun 38 layar baru. Tujuan utamanya menjelaskan **perilaku yang sudah tercatat** di SRS. Timeline 10 hari dan 2 developer mengharuskan fokus pada tiga modul utama dan pengujian internal, tidak memaksa seluruh Should/Could selesai.

## 13. Requirement traceability

Traceability mengikuti matriks `SRS §12.1–12.2`. **ID acceptance criteria PRD mengikuti `AC-xxx` milik `PR-xxx`; test penerimaan SRS `AT-001–023`.** ID `UC-xxx` dibuat oleh dokumen ini sebagai penanda diagram, bukan pengganti ID PRD/SRS.

| Use case | BRD | PRD | SRS | MoSCoW | Hasil yang ditelusuri |
|---|---|---|---|---|---|
| UC-001–002 | BR-01 | PR-001 | FR-001–007 | Must | Login/logout dan RBAC |
| UC-003–004 | BR-02 | PR-002 | FR-008–012 | Must | Cari lokasi publik & outdoor |
| UC-005–009 | BR-02 | PR-003–004 | FR-013–021 | Must | Denah, Dijkstra, QR, manual, lintas lantai |
| UC-010–011 | BR-04 | PR-005 | FR-022–025 | Must | Room Finder |
| UC-012–016 | BR-05 | PR-006–007 | FR-026–035 | Must | Reservasi & riwayat |
| UC-017–018 | BR-06 | PR-011 | FR-049–053 | Must | Aturan/jadwal dan admin reservasi |
| UC-019–023 | BR-07 | PR-008 | FR-036–041 | Must | Laporan, bukti, riwayat, ringkasan |
| UC-024–026 | BR-08 | PR-009 | FR-042–045 | Must | Verifikasi dan penanganan |
| UC-027–028 | BR-09 | PR-010 | FR-046–048 | Must | Closure & kondisi |
| UC-029–030 | BR-10, BR-01 | PR-001, PR-011 | FR-001–007, FR-049–053 | Must | Login admin & data dasar |
| UC-031–036 | BR-03 | PR-012 | FR-054–059 | Must | Map management & publish |
| UC-037–038 | BR-10 | PR-011 | FR-049–053 | Must | Inventaris dan KPI |
| Lintas UC inti | BR-11 | PR-013 | FR-060–063; NFR-001–022 | Must | Keamanan, privasi, usability, integrasi |
| UC-039–040 | BR-12 | PR-014 | FR-064–065 | Should | PDR dan rerouting |
| UC-041 | BR-13 | PR-015 | FR-066 | Should | Alternatif reservasi |
| UC-042–043 | BR-14 | PR-016–017 | FR-067–068 | Should | Jadwal pribadi & route |
| UC-044 | BR-15 | PR-018 | FR-069 | Should | Smart QR |
| UC-045 | BR-16 | PR-019 | FR-070–071 | Should | In-app notification |
| UC-046 | BR-17 | PR-020 | FR-072 | Should | Dukungan laporan |
| UC-047 | BR-18 | PR-021 | FR-073 | Should | Analitik enam metrik |
| UC-048–052 | BR-19 | PR-022–026 | FR-074–078 | Could | Kalender, favorit, pengumuman, profil, bantuan |
| UC-053–054 | BR-20 | PR-027–028 | FR-079–080 | Could | Feedback & pesan |
| UC-055–056 | BR-21 | PR-029–030 | FR-081–082 | Could | Export & audit |
| UC-057–059 | BR-22 | PR-031–033 | FR-083–085 | Could | Bahasa, tema, onboarding |
| UC-060–061 | BRD §6 lintas modul | PR-034–035 | FR-086–087 | Pending | Universal Search & aktivitas terpadu |


### Penggunaan acceptance criteria dan database

- `UC-012–016`: `AC-006/007`, `AT-009–012`, dan domain `reservations`, `class_schedules`, `room_policies`, `room_closures` pada ERD.
- `UC-019–028`: `AC-008/009/010`, `AT-013–016`, dan `facility_reports`, `report_attachments`, `report_status_histories`, `facilities` dan `room_closures`.
- `UC-031–036`: `AC-012`, `AT-007`, `buildings`, `floors`, `rooms`, `navigation_nodes`, `navigation_edges`, `qr_checkpoints`.
- `UC-039–047`: acceptance Should dinilai **hanya jika** masuk implementasi.
- `UC-048–061`: acceptance Could/Pending **tidak** menjadi release gate Must kecuali perubahan prioritas disetujui.

**Aturan sumber:** ERD mencantumkan 23 tabel Must, 2 Should dan 8 Could; bukan 33 migration wajib di hari pertama. Use case tidak menambah entitas/tabel baru.

## 14. Acceptance checklist dan batas pengujian

Semua butir berikut **belum dinyatakan lulus**, hanya checklist rencana validasi sesuai PRD/SRS.

| ID | Skenario end-to-end | Harapan | Prioritas |
|---|---|---|---|
| UAT-UC-01 | Tamu membuka pencarian dan navigasi tanpa login | Akses publik berhasil; akses privat ditolak | Must |
| UAT-UC-02 | Mahasiswa/dosen login dengan NIM/NIP | Role dan token sesuai; kredensial salah ditolak | Must |
| UAT-UC-03 | QR checkpoint valid dan tidak valid | Valid mengatur node/lantai; invalid tidak mengubah posisi | Must |
| UAT-UC-04 | Jalur dari lantai 1 ke lantai 2 | Dijkstra lintas lantai memakai konektor, konfirmasi lantai | Must |
| UAT-UC-05 | Jalur indoor terputus atau edge nonaktif | Menampilkan no-route; tidak menciptakan jalur palsu | Must |
| UAT-UC-06 | Memilih ruangan pada jadwal terisi/ditutup | Ketersediaan sesuai interval/closure, bukan kehadiran fisik | Must |
| UAT-UC-07 | Booking bentrok ruang/dosen/kelas atau kapasitas | Ditolak dengan alasan relevan | Must |
| UAT-UC-08 | Dua permintaan booking simultan pada slot konflik | Maksimal satu berhasil | Must |
| UAT-UC-09 | Pembatalan reservasi | Pemilik/admin berhasil; orang lain ditolak | Must |
| UAT-UC-10 | Laporan tanpa foto | Ditolak oleh backend | Must |
| UAT-UC-11 | Laporan dengan lokasi area umum dan foto | Tersimpan privat menunggu verifikasi | Must |
| UAT-UC-12 | Verifikasi/penolakan dan status laporan | Alur status valid, penolakan beralasan, histori tersimpan | Must |
| UAT-UC-13 | Admin menutup ruang karena laporan terverifikasi | Room Finder dan booking baru memperhitungkan closure | Must |
| UAT-UC-14 | Admin publish graf invalid lalu valid | Invalid ditolak; valid terlihat API publik | Must |
| UAT-UC-15 | Akun lain membuka bukti foto privat | Ditolak walau mengetahui path/ID | Must |
| UAT-UC-16 | Sensor PDR menyimpang dan dikalibrasi QR | Marker estimasi, koreksi, fallback | Should |
| UAT-UC-17 | Slot booking bentrok | Alternatif valid atau empty state | Should |
| UAT-UC-18 | Laporan duplikat didukung dua kali akun sama | Dukungan kedua ditolak | Should |
| UAT-UC-19 | Dashboard analitik enam metrik | Konsisten dengan fixture, tanpa klaim okupansi fisik | Should |

Detail test data, test step, hasil aktual, status pass/fail, dan bukti ada pada dokumen Testing berikutnya. Pengujian pengguna saat ini **internal**; jangan mengklaim evaluasi usability eksternal.

## 15. Risiko, keputusan terbuka, dan kontrol perubahan

| Isu | Dampak pada use case | Penanganan sesuai baseline |
|---|---|---|
| Denah dummy tanpa survei | UC-005, UC-035 | Label simulasi; kalibrasi berskala ilustratif, jangan klaim rute nyata |
| PDR eksperimental | UC-039–040 | Should, fallback QR/manual Must; ambang dan cara kalibrasi belum final |
| Routing outdoor | UC-004 | OSM/tile bukan otomatis penyedia routing; mekanisme rute/atribusi ditentukan desain teknis |
| Aturan batas reservasi | UC-012–014, UC-017 | Jumlah aktif/durasi/horizon **configurable**; jangan hardcode usulan angka |
| Perubahan jadwal vs reservasi aktif | UC-017–018 | Konflik harus ditolak/diatasi; detail penanganan terdampak tetap keputusan terbuka |
| Closure vs booking yang telah terkonfirmasi | UC-027 | Kebijakan terhadap booking aktif belum final; jangan diam-diam membatalkan |
| Parameter upload bukti | UC-021 | Minimal satu foto wajib; batas ukuran/format ditentukan dengan validasi backend |
| Fitur pending prioritas | UC-060–061 | Jangan ubah menjadi Must tanpa change request |
| Perilaku akses tamu | Semua use case akademik | Guest hanya navigasi publik; tidak bocor jadwal privat |
| Keamanan konten | UC-019–028 | Bukti dan pelapor privat; aplikasi bukan pusat tanggap darurat |

**Kontrol perubahan:** setiap perubahan prioritas, aktor, aturan `include/extend` yang memengaruhi alur, atau hak akses harus menelusuri pembaruan ke Requirement Baseline → BRD → PRD → SRS → System Architecture → ERD → dokumen ini. Hindari fitur tambahan hanya karena memudahkan pembuatan diagram.

## 16. Cara render diagram dan riwayat versi

**PlantUML:** semua blok `plantuml` menggunakan bentuk standar `@startuml … @enduml`, `actor`, `rectangle`, `usecase`, dan relasi dengan label `<<include>>`/`<<extend>>`. Render melalui ekstensi PlantUML VS Code, plugin IDE, atau renderer PlantUML lokal. Markdown GitHub tidak otomatis menampilkan PlantUML sebagai gambar; blok sumber tetap terbaca.

**Mermaid:** blok ringkasan `mermaid` menampilkan hubungan aktor-modul di penampil Markdown/GitHub yang mendukung Mermaid. Mermaid tersebut **bukan** pengganti diagram UML formal.

**Catatan implementasi AI coding tools:** gunakan ID `UC` untuk menjelaskan pengalaman pengguna, `PR`/`FR` untuk kontrak perilaku, dan ERD untuk model data. Jangan menghasilkan controller, table, atau route baru hanya dari jumlah UC. Validasi backend, kontrol akses objek dan transaksi tetap mengikuti SRS/SAD. Jika Use Case dan SRS berbeda, **SRS mengatur perilaku fungsional** dan selisihnya harus didokumentasikan.

### Riwayat versi

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 21 November 2026 | Dokumen awal berdasarkan enam artefak final; UML use case Must/Should/Could/Pending, hak akses, relasi, skenario, traceability dan UAT |

