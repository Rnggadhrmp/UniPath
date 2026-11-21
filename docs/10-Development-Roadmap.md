# UniPath — Development Roadmap v1.0

**Produk:** UniPath — Smart Campus Assistant  
**Tagline:** Find Your Way, Make Your Day.  
**Versi:** 1.0  
**Tanggal perencanaan:** 21 November 2026  
**Deadline:** Sabtu, 5 Desember 2026  
**Status:** Rencana kerja disetujui pada level requirement; **bukan laporan implementasi**  
**Lokasi repository:** `docs/10-Development-Roadmap.md`  
**Tim:** 2 developer; masing-masing 4–5 jam/hari; pengalaman intermediate; penggunaan AI dengan review manusia  
**Pendekatan:** parallel development berbasis kontrak API, pembagian hybrid, vertical slices, feature branches + pull requests  
**Prinsip:** Functional First · No Overengineering · No AI Slop · Maintainable Code · Security & Privacy

> **Kendali sumber:** Dokumen ini menjabarkan Requirement Baseline v1.0, BRD, PRD, SRS, System Architecture, ERD & Data Dictionary, Use Case Diagram, Activity Diagram, API Specification, dan UI/UX Design Guidelines v1.0. Jika ada perbedaan, jangan mengganti keputusan sumber secara diam-diam: catat dan sepakati perubahan. Seluruh deadline merupakan **target**, bukan bukti fitur telah selesai.

---

## Daftar isi

1. [Ringkasan dan tujuan delivery](#1-ringkasan-dan-tujuan-delivery)
2. [Kapasitas, asumsi, batasan](#2-kapasitas-asumsi-batasan)
3. [Prioritas MoSCoW dan aturan pemotongan scope](#3-prioritas-moscow-dan-aturan-pemotongan-scope)
4. [Backlog implementasi](#4-backlog-implementasi)
5. [Dependensi dan critical path](#5-dependensi-dan-critical-path)
6. [Vertical slices dan kontrak serah terima](#6-vertical-slices-dan-kontrak-serah-terima)
7. [Pembagian tanggung jawab dan kolaborasi](#7-pembagian-tanggung-jawab-dan-kolaborasi)
8. [Roadmap harian 21 November–5 Desember](#8-roadmap-harian-21-november5-desember)
9. [Milestone, exit criteria, dan feature freeze](#9-milestone-exit-criteria-dan-feature-freeze)
10. [Risiko, pemicu, dan mitigasi](#10-risiko-pemicu-dan-mitigasi)
11. [Fallback dan aturan pengambilan keputusan](#11-fallback-dan-aturan-pengambilan-keputusan)
12. [Definition of Ready dan Definition of Done](#12-definition-of-ready-dan-definition-of-done)
13. [Checklist hasil harian](#13-checklist-hasil-harian)
14. [Testing, demo, deployment, dan handover](#14-testing-demo-deployment-dan-handover)
15. [Traceability dan kontrol perubahan](#15-traceability-dan-kontrol-perubahan)
16. [Keputusan terbuka dan riwayat versi](#16-keputusan-terbuka-dan-riwayat-versi)

---

## 1. Ringkasan dan tujuan delivery

UniPath adalah prototipe pendidikan yang mengintegrasikan tiga modul **sama-sama penting**:

1. **Campus Navigation:** navigasi GPS area sekitar gedung, denah indoor dummy 2 lantai, graf Dijkstra, posisi awal/koreksi melalui QR atau manual, lintas lantai.
2. **Smart Room Finder & Scheduling:** informasi jadwal/kondisi ruangan berbasis data dummy, validasi bentrok ruangan/dosen/kelas, kebijakan ruangan, transaksi reservasi dan pembatalan.
3. **Facility Reporting:** pelaporan dengan foto, verifikasi dan tindak lanjut admin, status fasilitas/penutupan ruangan yang konsisten dengan reservasi.

**Target penerimaan:** APK Android dapat didemonstrasikan bersama website admin Laravel; ketiga alur inti berfungsi end-to-end dengan database dan API yang sama. **Target hosting online diutamakan**, tetapi demo LAN/lokal wajib siap sebagai cadangan. Denah dan identitas akademik adalah **data simulasi**; jangan menyatakan navigasi sesuai kondisi asli gedung.

**Out of scope MVP:** AI assistant, AR, IoT, iOS, SSO/integrasi akademik UNP asli, pemetaan seluruh kampus, jaminan akurasi PDR lapangan, offline penuh. PDR sendiri **Should Have eksperimental**, bukan prasyarat navigasi QR/manual.

**Kriteria utama:** stabil > sekadar lengkap; UI bersih beridentitas Indigo–Manrope > efek dekoratif; implementasi yang dapat dijelaskan dua anggota > kode AI tidak dipahami.

## 2. Kapasitas, asumsi, batasan

### 2.1 Kalender dan anggaran kerja

- Selisih kalender 21 November ke 5 Desember: **14 hari**. Masa kerja pada roadmap mencakup 21 November–4 Desember, dengan **5 Desember sebagai pengumpulan**.
- Sepuluh hari development utama dipusatkan pada **22 November–1 Desember**, dengan **1 Desember sebagai feature freeze** (tidak menerima fitur baru setelah fitur wajib diuji). Tanggal 2–4 Desember khusus hardening, deployment, dokumentasi dan latihan demo.
- Kapasitas rencana dasar: **2 × 4–5 jam × 10 hari = 80–100 person-hours** untuk development utama. Ini kapasitas bruto; diskusi, review, pengujian dan integrasi mengurangi waktu coding efektif.
- Tidak mengasumsikan kedua anggota tersedia tanpa hambatan; cek progres dan blocker setiap hari. Jika satu jalur tertunda, anggota lain membantu mengurangi blocker, bukan diam-diam menambah scope.

### 2.2 Batas proyek

| Aspek | Batas yang disetujui |
|---|---|
| Lokasi | Gedung Dekanat Lama (Lab. Terpadu) FT UNP **simulasi**, 2 lantai, 12 ruang dummy, area sekitar |
| Pengguna demo | 30 mahasiswa, 5 dosen, 1 admin melalui seeder |
| Data | 3 bulan riwayat simulasi untuk kebutuhan pengujian/analitik |
| Mobile | Flutter Android-first, Riverpod, feature-first + MVVM sederhana |
| Web/API | Laravel Modular Monolith; Blade + Tailwind + Alpine; REST JSON `/api/v1`, Sanctum/token mobile dan session admin |
| Database | MySQL `unipath_db`; 23 tabel bisnis Must, 2 Should, 8 Could sesuai ERD; tidak semua migration di hari pertama |
| GIS | OpenStreetMap/Flutter Map outdoor; denah 2D dan Dijkstra lokal pada perangkat |
| Deployment | Laragon lokal untuk development; hosting HTTPS preferred; LAN backup |
| UX | Indigo dan Manrope, peta fullscreen, lima tab mobile; penggunaan tema/bilingual/onboarding penuh berprioritas Could |
| Privasi | Tanpa simpan histori koordinat, identitas pelapor privat, foto di penyimpanan terotorisasi |

### 2.3 Asumsi rencana (bukan requirement baru)

- Kedua developer bisa menjalankan Flutter dan Laravel pada perangkat kerja serta memiliki minimal satu ponsel Android untuk pengujian.
- Kontrak API dan seed data yang sama digunakan bersama sejak hari 1–2.
- Komunikasi lokal HP ↔ backend dapat diatur melalui LAN; jika gagal, emulator atau mock fixture tetap memungkinkan UI berjalan sembari jaringan diperbaiki.
- Denah dummy tersedia dalam desain sederhana yang memiliki skala/ukuran konsisten; jangan menggunakan denah sebagai petunjuk keselamatan atau rute kampus nyata.
- Tidak ada persyaratan dosen di luar penjelasan fitur/teknologi yang telah disampaikan. Dokumen, presentasi dan demo harus sesuai implementasi faktual.

## 3. Prioritas MoSCoW dan aturan pemotongan scope

**Sumber prioritas:** PRD `PR-001`–`PR-035`, SRS `FR-001`–`FR-087`, Requirement Baseline §12. Label Must/Should/Could berlaku untuk **fitur**, bukan jumlah dokumen atau tabel.

| Tier | Product requirement | Status implementasi yang ditargetkan |
|---|---|---|
| **Must** | `PR-001`–`PR-013` | Semua alur inti dapat dipakai dan diuji |
| **Should** | `PR-014`–`PR-021` | Pilih setelah Must stabil, masing-masing memiliki fallback |
| **Could** | `PR-022`–`PR-033` | Tidak masuk critical path, hanya jika ada kapasitas |
| **Pending** | `PR-034`–`PR-035` | Universal Search lengkap dan Activity terpadu **belum diprioritaskan**; pencarian lokasi dan riwayat dasar tetap Must |
| **Won't in MVP** | AI assistant, iOS, AR, integrasi UNP asli, peta seluruh kampus, validasi akurasi indoor lapangan | Catat sebagai roadmap pengembangan, bukan deliverable rilis |

### 3.1 Aturan pengurangan scope

1. **Jangan memotong ketiga modul sampai hilang dari demo.** Jika perlu, sederhanakan tampilan/fitur pendukung di dalamnya tanpa menghapus proses wajib dan aturan integritas.
2. **Jangan pernah memotong** autentikasi/otorisasi server, perlindungan bukti privat, validasi bentrok, transaction/locking, pemeriksaan akses admin, dan label denah simulasi.
3. **Tunda PDR** sebelum mengorbankan QR/manual dan Dijkstra. PDR hanya dilanjutkan jika navigasi dasar lolos gate.
4. **Tunda export, dark/system mode, bilingual lengkap, onboarding, kalender lengkap, profil tambahan, pengumuman, analytics kaya** sebelum mengorbankan bug fixing atau UI inti.
5. **Tidak membuat implementasi palsu:** tombol demo tidak boleh mengklaim reservasi berhasil tanpa respons server; data “ruang kosong” harus berbasis jadwal, bukan occupancy sensor.

## 4. Backlog implementasi

**Kolom Owner:** **D1** = Flutter/UX; **D2** = Laravel/DB/Admin; **B** = dikerjakan bersama. Estimasi tidak dipatok dalam jam per tiket; sizing dilakukan daily planning berdasarkan total kapasitas. Status awal seluruh backlog **To do**, bukan pekerjaan yang telah selesai.

### 4.1 Foundation dan shared contract — Must

| ID | Backlog / acceptance target | Owner | Dependency | Sumber |
|---|---|---|---|---|
| FND-01 | Monorepo `mobile/`, `backend/`, `docs/`, `design/`; `.gitignore`, `.env.example`, branch workflow | B | — | Baseline §10, API §1 |
| FND-02 | Setup Flutter, Laravel, MySQL, build/test lokal; cek versi/dependensi aktual | B | FND-01 | Baseline §10 |
| FND-03 | Design tokens Indigo–Manrope, tombol/form/status/error reusable; skeleton layout mobile/admin | D1 + D2 | FND-02 | UI/UX §§3–7 |
| FND-04 | Kontrak API v1: response envelope, ID string, UTC, errors, auth, fixture JSON, ownership endpoint | B | FND-01 | API §§1–3 |
| FND-05 | Migration inti bertahap dan seeder konsisten (1 gedung, 2 lantai, 12 ruang; 30/5/1 akun) | D2 | FND-02 | ERD §§2–4, Seeder |
| FND-06 | Test harness: Postman collection/manual smoke + automated test untuk konflik/otorisasi | B | FND-02, FND-04 | SRS acceptance, API testing |

### 4.2 Authentication & authorization — Must

| ID | Backlog / acceptance target | Owner | Dependency | Sumber |
|---|---|---|---|---|
| AUTH-01 | Seeder akun dan profil, login NIM/NIP, Sanctum token mobile, logout, `/me` | D2 | FND-05 | PR-001; FR-001–007 |
| AUTH-02 | Laravel session admin, role dan ownership checks; no public register | D2 | AUTH-01 | PR-001; FR-003/006 |
| AUTH-03 | Flutter Welcome/Guest/Login, token secure storage, logout, error state | D1 | FND-03–04, AUTH-01 mock/live | PR-001 |
| AUTH-04 | Pengujian 401/403, akses lintas pemilik, logout/token revoke, guest tidak dapat membaca data privat | B | AUTH-01–03 | SRS security; API access matrix |

### 4.3 Campus Navigation — Must

| ID | Backlog / acceptance target | Owner | Dependency | Sumber |
|---|---|---|---|---|
| NAV-01 | CRUD admin gedung/lantai/ruang, upload denah & skala, draft/publish; seed graph dummy | D2 | FND-05 | PR-012; FR-055–059 |
| NAV-02 | Klik denah untuk node, form edge, bobot jarak; validasi graf dan larangan publish bila invalid | D2 | NAV-01 | PR-012; ERD graph |
| NAV-03 | API publik hanya published: gedung, lantai, denah, node, edge aktif, graph version, checkpoint | D2 | NAV-01–02, FND-04 | PR-002–004; API navigation |
| NAV-04 | Peta outdoor dan GPS area sekitar, posisi/izin/jaringan error, indikasi cakupan simulasi | D1 | FND-03, NAV-03 mock | PR-002 |
| NAV-05 | Render denah lantai, pilih tujuan, titik awal manual dan QR checkpoint; QR invalid tidak memindah posisi | D1 | NAV-03 mock/live | PR-003–004 |
| NAV-06 | Dijkstra on-device: bobot non-negatif, edge aktif, jalur lintas lantai, instruksi, no-route handling | D1 | NAV-05, graf valid | PR-003; FR-013–021 |
| NAV-07 | Transisi outdoor→indoor dengan konfirmasi; lantai tidak diambil dari GPS; ganti lantai manual | D1 | NAV-04–06 | PR-002–004 |
| NAV-08 | End-to-end guest, QR valid/invalid, jalur tertutup, lintas lantai, graph draft tak terlihat | B | NAV-01–07 | SRS tests; AD-02/03/11 |

### 4.4 Smart Room Finder & Scheduling — Must

| ID | Backlog / acceptance target | Owner | Dependency | Sumber |
|---|---|---|---|---|
| ROOM-01 | Seeder akademik: program studi, kelas, prodi, dosen, matakuliah, periode, jadwal berulang dan pengecualian | D2 | FND-05 | ERD Must tables |
| ROOM-02 | Admin daftar/table/calendar jadwal, edit dan filter; validasi slot jadwal | D2 | ROOM-01 | PR-011/012; FR-050–051 |
| ROOM-03 | API daftar/detail ruang, kondisi, kapasitas, jam jadwal, availability berdasarkan rentang waktu | D2 | ROOM-01–02, NAV-01 | PR-005 |
| ROOM-04 | Flutter Room Finder (list & map), detail, pilih rentang tanggal/jam, status yang jujur | D1 | ROOM-03 mock/live | PR-005 |
| ROOM-05 | Kebijakan per ruang dan batas reservasi terkonfigurasi; cek ruangan, dosen, kelas, kapasitas, operasional, closures | D2 | ROOM-01–03 | PR-006; FR-026–030 |
| ROOM-06 | Reservasi atomik: DB transaction + locking + cek ulang konflik + commit; owner/admin cancel & history | D2 | ROOM-05 | PR-007; FR-031–035 |
| ROOM-07 | Flutter formulir reservasi sesuai tujuan, hasil konflik jelas, cancel/riwayat; timeout tidak retry POST buta | D1 | ROOM-04, ROOM-06 mock/live | PR-006–007; API |
| ROOM-08 | Test overlapping room/lecturer/class, dua request paralel, policy lab, kapasitas dan unauthorized cancel | B | ROOM-05–07 | SRS; DB-005–009; AD-06 |

### 4.5 Facility Reporting & integrasi status — Must

| ID | Backlog / acceptance target | Owner | Dependency | Sumber |
|---|---|---|---|---|
| REP-01 | Seeder kategori, inventaris hybrid dan lokasi ruang/area umum; upload foto privat dan metadata | D2 | FND-05, NAV-01 | PR-008; ERD Must |
| REP-02 | API buat laporan wajib foto, kategori/lokasi, status & history; identitas owner dan admin privat | D2 | REP-01, AUTH-02 | PR-008–009; FR-036–041 |
| REP-03 | Admin verifikasi/tolak (alasan wajib), urgensi, perbaikan, selesai (catatan wajib) | D2 | REP-02 | PR-009/012; AD-10 |
| REP-04 | Dari laporan **terverifikasi**, admin boleh membuat closure; availability dan booking baru mengikuti closure | D2 | REP-03, ROOM-03/05 | PR-010/013; FR-046–047 |
| REP-05 | Flutter buat laporan + foto, lihat status/riwayat, upload/error/retry aman | D1 | REP-02 mock/live | PR-008–009 |
| REP-06 | Test 1 foto minimum, format invalid, akses bukti lain ditolak, transisi ilegal, closure tidak otomatis | B | REP-02–05 | SRS; DB-010–013 |

### 4.6 Admin & release integration — Must

| ID | Backlog / acceptance target | Owner | Dependency | Sumber |
|---|---|---|---|---|
| ADM-01 | Sidebar/dashboard ringkasan yang benar dari DB; akun seeder dikelola tanpa registrasi publik | D2 | AUTH-02, ROOM-01, REP-01 | PR-012–013 |
| ADM-02 | Admin kelola jadwal, kebijakan/penutupan ruangan, reservasi, laporan dan kondisi fasilitas | D2 | NAV-01–03, ROOM-02/06, REP-03/04 | PR-011–013 |
| INT-01 | Alur integrasi: report verified → closure → ruang tak tersedia → reservasi alternatif melalui pemilihan ruang/waktu | B | ROOM-08, REP-06 | PR-010/013; AD-07/10 |
| INT-02 | UI polish Must: loading/empty/error/success, bahasa microcopy utama, izin, konfirmasi aksi, visual konsisten | D1 + D2 | Semua UI inti | UI/UX §13–17 |
| REL-01 | Build APK debug/release untuk target demo, Laravel admin deploy HTTPS jika siap; LAN fallback teruji | B | INT-01/02 | Baseline §12 |

### 4.7 Should Have — antre setelah gate Must

| ID | Fitur | Owner | Dependency/gate | Fallback jika ditunda |
|---|---|---|---|---|
| SH-01 | PDR eksperimental langkah/heading dengan label akurasi & koreksi | D1 | NAV-08 pass | QR/manual tetap bekerja |
| SH-02 | Map matching dan reroute ambang | D1 | SH-01, NAV-06 | Reroute manual/hitung ulang setelah titik baru |
| SH-03 | Alternatif ruang/waktu otomatis | D2 + D1 | ROOM-08 | Tampilkan konflik; pengguna mencari slot lain manual |
| SH-04 | Jadwal pribadi + Schedule to Route | D1 + D2 | ROOM-01/03, NAV-06 | Cari lokasi dan jadwal terpisah |
| SH-05 | Smart QR kontekstual | D1 + D2 | NAV-05, ROOM-04, REP-05 | QR hanya koreksi posisi |
| SH-06 | Notifikasi in-app/pengingat | D2 + D1 | ROOM-06, REP-03 | Status terlihat pada riwayat/detail ketika refresh |
| SH-07 | Analitik agregasi dasar | D2 | ROOM-06, REP-03 dan seeder | Statistik overview inti tetap ada |
| SH-08 | Dukungan laporan duplikat | D2 + D1 | REP-06 | Pengguna dapat melihat laporan pribadi; laporan baru tetap tervalidasi |

### 4.8 Could Have — tidak ada alokasi wajib sebelum freeze

| ID | Kelompok | Ketergantungan |
|---|---|---|
| CO-01 | Tema dark/system, bilingual lengkap, onboarding, animasi pendukung | Design system dan seluruh layar Must stabil |
| CO-02 | Kalender akademik lengkap, favorit, profil detail | Jadwal/ruang/akun stabil |
| CO-03 | Pengumuman gedung, kontak/panduan | Admin + konten terverifikasi |
| CO-04 | Feedback dan pesan pelapor | Workflow laporan stabil |
| CO-05 | Excel/CSV export, audit log aksi penting | Admin dan data transaksi stabil |

**Pending:** `PR-034` Universal Search lengkap, `PR-035` halaman Activity terpadu. Tidak dimasukkan sebagai tiket implementasi sebelum keputusan prioritas baru; pencarian lokasi biasa dan riwayat milik sendiri tetap masuk Must.

## 5. Dependensi dan critical path

### 5.1 Diagram dependensi

```mermaid
flowchart LR
    SET[Setup & API contract] --> DB[Migration & Seeder]
    SET --> DS[Design system]
    DB --> AUTH[Auth + RBAC]
    DB --> MAP[Gedung, denah, graf, QR]
    DB --> SCH[Jadwal & kebijakan]
    AUTH --> REPORT[Laporan foto privat]
    AUTH --> BOOK[Reservasi atomik]
    MAP --> NAV[Flutter QR + Dijkstra]
    SCH --> AV[Room availability]
    AV --> BOOK
    DS --> UI[Flutter screens]
    UI --> NAV
    UI --> BOOK
    REPORT --> CLS[Admin verification & closure]
    CLS --> INT[Closure ↔ availability ↔ booking]
    BOOK --> INT
    NAV --> DEMO[Integrated demo]
    INT --> DEMO
    DEMO --> TEST[Freeze, test, polish]
    TEST --> REL[APK, hosting/LAN, submit]
```

### 5.2 Critical path dan kontrak serah-terima

1. **Setup → API fixture → migration/seed → auth**: bila tertunda, kedua platform sulit terintegrasi.
2. **Map data/publish → graph API → Flutter render → Dijkstra/QR**: harus ada satu graf dummy yang benar sebelum memperkaya editor.
3. **Schedule & policy → availability → transaction booking → client confirmation**: jangan membuat UI “sukses” tanpa server commit.
4. **Report upload & verify → admin closure → availability recalculation**: integrasi status fasilitas merupakan bukti ketiga modul benar-benar terhubung.
5. **E2E test → feature freeze → build/deployment → rehearsal**: jaga minimal tiga hari hardening sebelum pengumpulan.

**Dependency rule:** Flutter boleh memakai JSON fixture yang identik dengan API Spec sementara endpoint belum siap; tidak boleh membuat field/enum baru sendiri. Backend boleh memulai endpoint sebelum UI, tetapi dianggap selesai setelah respons/error diuji bersama.

## 6. Vertical slices dan kontrak serah terima

| Slice | Database & Laravel | Flutter / Admin UI | Demo/verifikasi | Gate |
|---|---|---|---|---|
| VS-0 Foundation | migrations minimum, seed, error envelope, role | navigation shell, theme, Dio/Riverpod setup | API health + fixture tampil | Kedua app berjalan |
| VS-1 Access | login/logout/me, token, RBAC, admin session | guest/login/logout, loading/errors | Guest → navigasi; user → fitur privat; role denied | 401/403/token revoke benar |
| VS-2 Navigation | published graph, QR lookup, map admin | GPS, denah, QR/manual, Dijkstra | QR → node → rute lintas lantai | Rute minimum, invalid/no-route, draft terlindungi |
| VS-3 Room & Booking | availability, policy, lock/recheck/commit | Room finder, form, riwayat, cancel | Dua booking konflik; hanya satu berhasil | Concurrency + role pass |
| VS-4 Facility | foto privat, status/history, closure | foto laporan, status, admin penanganan | Lapor → verifikasi → tutup ruang → booking baru gagal | Privacy + closure pass |
| VS-5 Release | summary admin, hosting/storage | Polish, APK Android | Demo lengkap HP + laptop | Acceptance suite & fallback |

**Handshake per slice:** (1) endpoint/fixture dibekukan; (2) D2 memberi success + validation + auth + conflict samples; (3) D1 membangun state UI; (4) uji di jaringan nyata; (5) perbaiki kontrak hanya melalui PR/dokumentasi; (6) tandai done setelah skenario positif dan negatif.

**Contoh protokol kontrak penting (sesuai API Spec):** ID dalam JSON berupa string desimal; tanggal instan ISO UTC; jadwal berulang menggunakan WIB/`Asia/Jakarta`; envelope `success/message/data`, error `code/errors`; endpoint privat pakai Sanctum; admin via session/CSRF. Jangan commit data rahasia. Untuk POST reservasi timeout, cari status server sebelum mengirim ulang agar tidak menggandakan booking.

## 7. Pembagian tanggung jawab dan kolaborasi

| Area | D1: Flutter/UX | D2: Laravel/DB/Admin | Pemeriksaan bersama |
|---|---|---|---|
| Bootstrap | `mobile/`, komponen UI | `backend/`, migrations | monorepo, env examples, workflow |
| Auth | guest, login, secure token | Sanctum, role, web session | login/logout/403 |
| Navigation | GPS, SVG/2D, QR, Dijkstra; PDR opsional | map CRUD, graph/QR API, publish | graph valid, no-route, lintas lantai |
| Scheduling | finder, form, riwayat | jadwal, overlap check, policy, locking | concurrency, capacity, policy |
| Reporting | foto, status | upload privat, verifikasi, closures | privacy, workflow, integration |
| Admin | review konsistensi UX | Blade CRUD/dashboard | data vs UI, statistik bukan mock |
| Deployment | APK, izin Android | hosting/LAN, storage, HTTPS | demo HP/laptop |
| Docs/tests | UI states & mobile test | API/data tests | acceptance results, demo walkthrough |

### 7.1 Rutinitas kerja ringan

- **Awal sesi (10 menit):** dua prioritas per orang, blocker, kontrak yang berubah.
- **Saat coding:** buat branch `feat/<slice>-<item>` atau `fix/<module>-<issue>`, PR kecil, satu pemilik utama file; hindari edit serentak pada file yang sama.
- **Akhir sesi (15–20 menit):** jalankan minimal satu smoke test, catat hasil/bug, gabungkan PR yang lolos, update papan backlog.
- **Dengan AI:** berikan referensi requirement ID + API contract + file relevan; minta perubahan terbatas; baca diff; cek dependency/keamanan; uji hasil. AI tidak berhak menetapkan requirement baru.
- **Jika konflik frontend/backend:** API Specification sebagai sumber payload; ERD sebagai sumber data; SRS sebagai sumber perilaku. Perubahan kontrak diusulkan dan disetujui oleh D1 & D2.

## 8. Roadmap harian 21 November–5 Desember

> Hari pembangunan inti bertumpang tindih untuk mendukung paralelisme. Kolom “exit” adalah hasil **yang harus dibuktikan** sebelum hari dianggap selesai; tidak menyatakan hasil sudah tercapai.

| Tanggal | Fokus D1 (Flutter/UX) | Fokus D2 (Laravel/DB/Admin) | Exit / artefak utama |
|---|---|---|---|
| **21 Nov** | Review UI/UX & daftar layar Must | Review ERD/API dan backlog | Baseline/BRD/PRD/SRS/arsitektur siap; backlog disepakati; owner dan risiko tercatat |
| **22 Nov** | Flutter setup, Riverpod, theme Manrope–Indigo, scaffold 5 tab | Laravel setup, MySQL, migrations tahap awal, seeder dasar | Kedua app boot; repo/branch; JSON fixtures & error format agreed |
| **23 Nov** | Guest/welcome/login berbasis fixture → live | Sanctum/mobile login, session admin, RBAC, akun dummy | Login/logout, 401/403, guest navigasi; HP ↔ server tersambung |
| **24 Nov** | Denah 2D dua lantai, layar tujuan, scanner QR/manual | Gedung/lantai/ruang, graph & QR seed, editor klik-node dasar | API published graph & checkpoint; UI render rute dummy |
| **25 Nov** | Dijkstra, lintas lantai, GPS area sekitar, fallback/no-route | Validasi graf, draft/publish; API graph lengkap | End-to-end navigasi QR/manual + Dijkstra, graph draft tersembunyi |
| **26 Nov** | Room Finder, detail, filter waktu, status dan state konflik | Academic schedules, exceptions, availability, policy | API & UI availability berdasarkan waktu; jadwal dummy dapat dilihat |
| **27 Nov** | Form reservasi/cancel/riwayat; uji live di HP | Validation room/dosen/kelas, locking+transaction, cancel/history | Reservasi atomik terbukti; test 2 request paralel pass |
| **28 Nov** | Form foto laporan, status/riwayat, private error states | Upload privat, report workflow, admin verification/closure | Laporan terbuat/ditangani; foto bukan URL publik; closure mengubah availability |
| **29 Nov** | Integrasi layar, microcopy, loading/empty/error | Admin CRUD vital, ringkasan/dashboard sumber data | Skenario navigation → report → closure → recheck booking berjalan |
| **30 Nov** | Stabilkan Must, perbaiki bug, uji perangkat | Perbaiki API/DB; jika stabil implementasi satu Should kecil | Must E2E stabil; daftar known issues & Should yang dipilih |
| **1 Des — Freeze** | End-to-end regresi Flutter dan penguncian UI | Regresi API, concurrency, access/privasi | **Feature freeze** setelah Must gate; PR fitur baru ditolak; backlog tersisa dipindahkan |
| **2 Des** | Accessibility dasar, layout, crash fixes, build smoke | Perbaiki bug serius, backup/restore, error handling | Zero blocker pada skenario demo utama; bug severity tinggi tertangani |
| **3 Des** | APK pada Android fisik, tes izin dan LAN | Hosting HTTPS preferred; storage/upload/CSRF; LAN backup | APK terinstal; admin online jika lolos atau fallback LAN teruji |
| **4 Des** | Uji usability internal, visual polish, rehearsal fitur | Dokumentasi as-built, penjelasan teknologi, rehearsal backend | Runbook demo, screenshot/evidence, dokumen sesuai implementasi |
| **5 Des** | Pengumpulan dan demo | Pengumpulan dan demo | APK/source/DB/docs terkumpul, situs admin atau fallback tersedia |

**Catatan realistis:** target “editor klik-node admin penuh”, “kalender admin”, dan “UI sangat polished” berpotensi menyita waktu. Selesaikan alur create/edit node dan validasi/publish yang benar lebih dulu, lalu poles UI. Dalam roadmap ini **PDR bukan pekerjaan wajib 27 November**; jika Must belum stabil, PDR dialihkan ke roadmap berikutnya.

### 8.1 Timeline Mermaid

```mermaid
gantt
    title UniPath v1.0 — Target hingga 5 Desember 2026
    dateFormat YYYY-MM-DD
    axisFormat %d/%m
    section Persiapan
    Baseline & planning           :2026-11-21, 1d
    Setup & shared contract       :2026-11-22, 2d
    section Must Have
    Auth + role                   :2026-11-23, 2d
    Map/QR/Dijkstra              :2026-11-24, 3d
    Room finder + booking        :2026-11-26, 3d
    Report + admin closure       :2026-11-28, 3d
    E2E integration              :2026-11-29, 2d
    section Quality & Release
    Feature freeze               :milestone, 2026-12-01, 0d
    Testing & visual polish      :2026-12-01, 3d
    APK + deployment/fallback    :2026-12-03, 2d
    Demo rehearsal               :2026-12-04, 1d
    Submission                   :milestone, 2026-12-05, 0d
```

## 9. Milestone, exit criteria, dan feature freeze

| Milestone | Target | Syarat lulus (terukur dan dapat didemokan) | Jika gagal |
|---|---|---|---|
| M0 — Foundation | 22 Nov | Flutter & Laravel berjalan; DB connect; fixtures disepakati; tidak ada secret di Git | Jangan lanjut banyak UI yang bergantung API; benahi fondasi |
| M1 — Access | 23 Nov | Guest/mahasiswa/dosen/admin jalur akses tepat; invalid login/401/403 diuji | Blocker: perbaiki RBAC/token |
| M2 — Navigation | 25 Nov | QR/manual → Dijkstra lintas lantai; edge nonaktif/no-route; draft tidak publik | PDR ditunda; minimal navigasi dasar diselesaikan |
| M3 — Scheduling | 27 Nov | Room availability dan booking/cancel; jadwal room/dosen/class overlap dicegah; concurrency 2-request diuji | Blocker: perbaiki locking dan aturan bisnis |
| M4 — Reporting | 29 Nov | Foto privat, transisi admin, verified closure memengaruhi slot baru | Hapus fitur Should dari sprint; fokus integrasi |
| M5 — Freeze | **1 Des** | Ketiga modul Must berfungsi di HP/laptop; blocker kritis terdaftar/ditangani; backlog dikunci | Freeze tetap berlaku untuk fitur tambahan, prioritas perbaikan blocker |
| M6 — Release candidate | 3 Des | APK dapat diinstal; server HTTPS atau LAN teruji; foto/penyimpanan berfungsi | Pakai LAN fallback; jangan klaim hosted |
| M7 — Submission | **5 Des** | Artefak utama diserahkan, demo siap, dokumentasi mencerminkan fitur nyata | Catat keterbatasan dengan jujur, presentasikan alur yang stabil |

### 9.1 Aturan feature freeze (1 Desember)

- **Dilarang:** menambah modul, dependency besar, merombak arsitektur, membuat ulang design system, mengubah skema/payload tanpa alasan blocking.
- **Diizinkan:** bug kritis/tinggi, security fix, data mismatch, regresi, koreksi copy dan layout, perbaikan build/hosting, dokumentasi fakta implementasi.
- **Keputusan pengecualian:** dibahas dua developer, dicatat risiko dan rollback; setiap perubahan dites ulang pada skenario utama.
- **No deceptive completeness:** fitur belum diuji tetap berstatus in progress/deferred; persentase progres berdasarkan acceptance evidence, bukan jumlah file.

## 10. Risiko, pemicu, dan mitigasi

| ID | Risiko (dampak) | Pemicu teramati | Mitigasi / fallback | Owner |
|---|---|---|---|---|
| R-01 | Scope melebihi 80–100 jam (tinggi) | Gate M2–M4 lewat target, backlog Must belum demoable | Stop Should/Could; satu alur lengkap per modul lebih dulu | B |
| R-02 | Flutter–Laravel berbeda payload (tinggi) | JSON/enum/ID berbeda, 422 tak terpetakan | API fixtures satu sumber, contract test & daily sync | B |
| R-03 | Double booking (tinggi) | 2 request paralel sama-sama sukses | Transaction + locking + recheck, tes concurrency | D2 |
| R-04 | Graf tidak valid / rute menyesatkan (tinggi) | Node terputus, edge antar-lantai salah, denah tanpa skala | Validasi publish, seeder graph deterministik, label simulasi, no-route | D2/D1 |
| R-05 | GPS/outdoor routing tidak dapat dipakai (sedang) | Izin ditolak, jaringan/tile gagal, rute tidak tersedia | Pesan izin/jaringan; pilihan titik awal/manual & cakupan jelas; jangan membuat garis jalan palsu | D1 |
| R-06 | PDR tidak stabil (tinggi) | Drift besar/kompas noise di device demo | Should; hentikan eksperimen, QR/manual sebagai fallback | D1 |
| R-07 | Foto privat bocor / upload gagal (tinggi) | Public storage URL terbuka, file invalid diterima | Private disk, server authorization, MIME/size validation dan negative tests | D2 |
| R-08 | Closure/jadwal tidak sinkron (tinggi) | Ruang ditutup tapi dapat dipesan | Status berasal server; recheck saat commit, refresh cache | D2 |
| R-09 | Hosting online gagal (sedang) | HTTPS/storage/scheduler/Laravel config tidak siap 3 Des | LAN demo cadangan dengan API base URL yang sudah dites | B |
| R-10 | AI menghasilkan kode tidak dipahami (tinggi) | Perubahan besar tanpa review, paket bertambah tanpa alasan | PR kecil, diff review, test; satu orang menjelaskan fitur dan satu menjelaskan teknologi | B |
| R-11 | Visual AI slop dan layout rusak (sedang) | Gradient/kartu dekoratif, UI overflow, teks kecil | Design tokens; screenshot review, empat/five core pages; states/accessibility | D1 |
| R-12 | Fitur selesai hanya di mock (tinggi) | UI menampilkan “sukses” tetapi DB tak berubah | Gate slice selalu melibatkan DB/API dan bukti live | B |
| R-13 | Data dummy tidak konsisten (sedang) | Booking/kelas tidak match, laporan tanpa lokasi | Seeder deterministik, reset test dan skenario positif/negatif | D2 |
| R-14 | Tidak siap menjelaskan teknologi (tinggi) | Kode sulit diterangkan saat rehearsal | Catatan teknis per slice dan latihan penjelasan dua anggota | B |

## 11. Fallback dan aturan pengambilan keputusan

| Kondisi | Lakukan | Jangan lakukan |
|---|---|---|
| PDR drift / tidak siap | QR/manual, Dijkstra tetap hidup | Klaim tracking indoor akurat |
| Lokasi GPS/jaringan gagal | Pesan kesalahan, opsi pilih lokasi; tetap batasi navigasi simulasi | Menggambar rute nyata yang tidak diverifikasi |
| Outdoor provider routing belum dipilih | Demo area sekitar dengan data/fitur yang sungguh tersedia dan jelaskan batasannya; sepakati provider sebelum implementasi routing | Menyatakan OSM otomatis menyediakan routing |
| Editor node visual belum polished | Gunakan click-node + form edge sederhana dengan validasi publish | Menghapus validasi graf atau publish data tidak terhubung |
| Alternatif otomatis belum siap | Room Finder manual + pesan konflik server | Membuat rekomendasi palsu |
| Notifikasi in-app belum siap | Riwayat/detail memuat status aktual via refresh | Klaim push notification aktif |
| Analytics belum siap | Dashboard Must menampilkan ringkasan akurat | Menampilkan angka dummy seolah data live tanpa label |
| Hosting gagal | APK ke Laravel di laptop melalui Wi-Fi/LAN yang diuji | Mengklaim website admin online |
| Tidak sempat dark mode/bilingual/onboarding | Satu light-mode beridentitas Indigo dengan teks utama bahasa Indonesia | Mengorbankan aksesibilitas atau error handling |
| Perubahan aktif mengganggu booking | Ikuti aturan operasional terbuka; cegah booking baru, perlakukan booking yang sudah ada secara eksplisit dan terdokumentasi | Batalkan reservasi aktif diam-diam |

**Urutan pemulihan ketika tertinggal:** (1) perbaiki blocker keamanan/integritas; (2) selesaikan slice navigasi dasar; (3) reservasi aman; (4) laporan→verifikasi→closure; (5) admin layar minimum; (6) visual polish; (7) Should; (8) Could.

## 12. Definition of Ready dan Definition of Done

### 12.1 Definition of Ready untuk mengambil tiket

- [ ] Tiket punya ID, owner, prioritas, scope yang jelas, minimal satu acceptance scenario.
- [ ] Requirement dirujuk ke PR/FR dan bila relevan API/ERD.
- [ ] Dependency (model/endpoint/fixture/layar) tersedia atau mock disepakati.
- [ ] Belum ada keputusan terbuka yang kritis untuk mulai tiket; jika ada, keputusan dicatat dulu.
- [ ] Tidak menambah library/role/tabel/fitur di luar baseline tanpa alasan.

### 12.2 Definition of Done per vertical slice

- [ ] Perilaku sesuai requirement dan hak akses server; tanpa tombol mati.
- [ ] Skema, API, dan UI cocok dengan kontrak; error/validation dipahami pengguna.
- [ ] Loading, empty, offline/jaringan, success dan retry ditangani sesuai kebutuhan.
- [ ] Skenario happy path, invalid input, unauthorized, dan konflik/failure utama telah diuji.
- [ ] Data tetap konsisten saat reload; transaksi penting ter-commit atau rollback dengan benar.
- [ ] Data pribadi/bukti tidak bocor; tidak ada credential/secrets dalam Git.
- [ ] UI konsisten Indigo–Manrope, tanpa overflow, target sentuh memadai; denah simulasi diberi label.
- [ ] PR direview developer lain; test/log hasil ditempel atau dirujuk.
- [ ] README/dokumentasi kontrak diperbarui jika ada perubahan nyata.

### 12.3 Definition of Done rilis MVP

- [ ] Guest bisa mencari lokasi, melihat peta publik, scan QR dan bernavigasi tanpa akun.
- [ ] Mahasiswa/dosen bisa login dan membuka Room Finder, memesan dan membatalkan booking milik sendiri.
- [ ] Backend mencegah room/lecturer/class overlap dan double booking bersamaan, mematuhi kapasitas & policy.
- [ ] Pengguna bisa mengirim laporan lengkap dengan foto; admin verifikasi/menangani dan closure mempengaruhi slot baru.
- [ ] Admin bisa login web serta mengelola data penting, peta dan graf draft/published; status laporan dan reservasi konsisten.
- [ ] Edge nonaktif, QR invalid, lintas lantai, no-route, penolakan izin lokasi, dan error jaringan tidak crash.
- [ ] APK dapat diinstal di Android demonstrasi; backend dapat diakses secara online atau LAN yang teruji.
- [ ] Data dummy konsisten; dokumen & demo tidak mengklaim kondisi gedung asli/akurasi PDR.
- [ ] Kedua developer dapat menjelaskan fitur dan teknologi yang benar-benar diimplementasikan.

## 13. Checklist hasil harian

Checklist berikut **belum dicentang** karena ini rencana kerja, bukan status pembangunan. Setiap sore isi hasil aktual, bukti uji, blocker, dan perubahan hari berikutnya.

### 21 November — Perencanaan
- [ ] Finalkan backlog dan ownership D1/D2.
- [ ] Tentukan slice Must yang harus didemonstrasikan; catat open decisions.
- [ ] Pastikan file dokumentasi, struktur folder, dan API Spec tersedia.
- **Bukti:** link issue/backlog dan catatan keputusan.

### 22 November — Setup
- [ ] Monorepo, Flutter dan Laravel berjalan di komputer masing-masing.
- [ ] Database tersambung; migration/seeder awal dieksekusi.
- [ ] Design tokens/komponen dasar mobile dan web dibuat.
- [ ] API fixtures + `.env.example` dibuat tanpa rahasia.
- **Bukti:** screenshot boot, commit hash, endpoint health/smoke.

### 23 November — Auth
- [ ] Guest mode, mahasiswa NIM/password dan dosen NIP/password bekerja.
- [ ] Admin session web serta akses role/owner terverifikasi.
- [ ] Login salah, token dicabut, 401/403 diuji.
- **Bukti:** Postman test dan video/screenshot alur login.

### 24 November — Denah dan QR
- [ ] Dua lantai/12 ruangan dummy terdata dengan denah skala ilustratif.
- [ ] Node, edge, QR dan API graph published tersedia.
- [ ] Flutter dapat menampilkan denah, posisi manual, dan QR valid/invalid.
- **Bukti:** fixture graph, QR demo, screenshot denah.

### 25 November — Dijkstra dan GPS
- [ ] Dijkstra rute minimum, lintas lantai, skip inactive edge, no-route.
- [ ] GPS outdoor area sekitar dengan izin/kegagalan yang jelas.
- [ ] Draft graph tidak tersedia di API publik; konfirmasi lantai benar.
- **Bukti:** test graph dan demonstrasi rute di perangkat.

### 26 November — Room Finder
- [ ] Seeder jadwal berulang, kelas/dosen, policy dan exception terhubung.
- [ ] API availability benar untuk rentang waktu, closure dan kapasitas.
- [ ] UI finder/detail memisahkan “tidak terjadwal” dari klaim okupansi nyata.
- **Bukti:** query/test data dan screenshot hasil filter.

### 27 November — Reservasi
- [ ] Booking, cancel owner/admin dan riwayat berjalan end-to-end.
- [ ] Conflict room/lecturer/class dicegah; transaksi/locking diuji paralel.
- [ ] Timeout/konflik/422 UI tidak memicu booking ganda.
- **Bukti:** concurrency test & rekaman booking dari HP.

### 28 November — Reporting
- [ ] Foto wajib, batas/mime dikonfigurasi dan storage privat.
- [ ] Admin verifikasi/tolak, status/perbaikan, alasan/catatan wajib.
- [ ] Closure baru mengikuti verifikasi admin dan menghalangi booking baru.
- **Bukti:** lampiran privat 403 bagi akun lain, report status/room availability.

### 29 November — Integrasi
- [ ] Demo gabungan: navigasi → laporan → admin closure → Room Finder/booking.
- [ ] Dashboard admin memakai data server, bukan angka hiasan.
- [ ] UI error, empty, loading dan konfirmasi aksi dicek.
- **Bukti:** satu rekaman alur end-to-end dengan hasil DB.

### 30 November — Penyelesaian Must
- [ ] Tutup blocker fitur inti dan fix kontrak yang tidak cocok.
- [ ] Tentukan Should yang benar-benar layak masuk rilis tanpa menggangu gate.
- [ ] Catat known issues, risiko dan item deferred.
- **Bukti:** hasil smoke suite dan backlog diprioritaskan ulang.

### 1 Desember — Feature freeze
- [ ] Eksekusi regression test dari lima/six vertical slices.
- [ ] Freeze dependensi, endpoint, schema dan UI Must kecuali perbaikan blocker.
- [ ] Catat keputusan release/deferral PDR dan Should lainnya.
- **Bukti:** checklist acceptance, tag/commit candidate, issue list.

### 2 Desember — Hardening
- [ ] Perbaiki crash, gagal login/upload, overflow, dan masalah akses/privasi.
- [ ] Uji data seeder reset dan backup/restore sederhana.
- [ ] Lakukan visual review anti-AI-slop pada layar utama.
- **Bukti:** hasil regresi dan screenshot final core flows.

### 3 Desember — Deploy & APK
- [ ] APK berhasil diinstal di Android demo; izin bekerja.
- [ ] Hosting HTTPS diuji jika tersedia; storage, API URL, konfigurasi admin diverifikasi.
- [ ] Uji LAN fallback end-to-end dengan laptop dan ponsel.
- **Bukti:** APK file, URL/foto demo jika berhasil, panduan backup LAN.

### 4 Desember — Dokumentasi & rehearsal
- [ ] Dokumentasi diselaraskan dengan fitur yang benar-benar ada.
- [ ] Demo runbook dan akun demo tanpa rahasia dipersiapkan.
- [ ] D1 dapat menjelaskan fitur; D2 teknologi (keduanya mengerti alur utama).
- [ ] Uji internal final tanpa menambahkan fitur.
- **Bukti:** daftar deliverable, rehearsal checklist, artefak testing.

### 5 Desember — Submission
- [ ] Serahkan APK Android, source Flutter dan Laravel, DB/seeder, repository GitHub, dokumentasi.
- [ ] Website admin online jika tersedia, jika tidak tunjukkan LAN fallback yang teruji secara jujur.
- [ ] Simpan release tag/commit hash dan daftar keterbatasan versi.
- **Bukti:** catatan pengumpulan dan materi demonstrasi final.

## 14. Testing, demo, deployment, dan handover

### 14.1 Test minimum sebelum fitur Must diklaim selesai

| ID | Skenario | Expected result |
|---|---|---|
| T-01 | Guest mengakses data publik dan endpoint privat | Publik berhasil; privat ditolak |
| T-02 | Login/logout mahasiswa, dosen, admin; akses beda role | Hanya role diizinkan; token revoke/session invalid |
| T-03 | QR valid vs invalid dan titik manual | Posisi berubah hanya untuk checkpoint/titik valid |
| T-04 | Graph lintas lantai, edge disable, tidak ada rute | Dijkstra benar, user informed, no crash |
| T-05 | GPS permission denied / network down | Alternatif/pesan jelas, bukan rute palsu |
| T-06 | Jadwal bentrok room/dosen/kelas | Booking ditolak, alasan tepat |
| T-07 | Dua booking paralel pada slot sama | Maksimal satu commit |
| T-08 | Kapasitas, policy lab, operating hours | Reservasi terlarang ditolak |
| T-09 | Foto laporan kosong/invalid/bukti akun lain | Validasi benar; foto/identitas privat |
| T-10 | Admin verifikasi laporan vs laporan mentah | Hanya keputusan terverifikasi dapat menutup room |
| T-11 | Room closure aktif selama slot permintaan | Booking baru ditolak; status UI sinkron |
| T-12 | Graph draft → validasi → published | Draft privat; invalid tak publish; published terlihat |
| T-13 | Timeout/reload setelah aksi penting | UI tidak melaporkan sukses palsu / tidak booking ganda |
| T-14 | Build APK dan akses admin melalui URL target/LAN | Demo stabil di HP/laptop |

> **Pemilik T-01–T-14:** D1 dan D2 bersama. Ini contoh suite minimum untuk roadmap; dokumen Testing Documentation nantinya menyimpan langkah rinci, data awal, bukti dan hasil *Pass/Fail*. Tidak mengklaim pengujian sudah dilakukan.

### 14.2 Demo runbook (alur inti)

1. **Tamu:** buka aplikasi tanpa login, lihat lokasi publik/gedung dan denah simulasi; tunjukkan QR/manual + Dijkstra lintas lantai.
2. **Mahasiswa:** login, temukan ruang, lihat jadwal/kondisi, ajukan reservasi yang tidak konflik.
3. **Buktikan kontrol:** coba slot yang bertentangan dan tunjukkan alasan penolakan.
4. **Laporan:** kirim foto kerusakan; admin verifikasi lalu buat closure.
5. **Integrasi:** availability berubah dan reservasi baru ditolak pada slot closure; pilih slot/ruang yang sesuai.
6. **Admin:** tunjukkan manajemen gedung draft/published, laporan, jadwal, reservasi, ringkasan dari database.
7. **Teknologi:** jelaskan pembagian Flutter/Laravel/MySQL, graph Dijkstra, token/session, interval conflict + locking, serta privacy. PDR/analytics hanya ditampilkan jika benar-benar ada.

### 14.3 Release handover

- APK Android yang dapat diinstal + catatan versi/build.
- Source `mobile/`, `backend/`; migration/seeder dan petunjuk setup DB.
- GitHub repository dan README langkah run lokal serta konfigurasi API base URL.
- Dokumentasi final, testing evidence, keputusan yang masih terbuka, known limitations, status deployment.
- Jangan sertakan `.env`, password produksi, token, file rahasia, data pengguna asli. Akun demo dibuat ulang melalui seeder atau kanal yang aman.

## 15. Traceability dan kontrol perubahan

| Roadmap IDs | Requirement utama | Dokumen teknis/aktivitas | Bukti rilis |
|---|---|---|---|
| FND/AUTH | `PR-001`; `FR-001–007` | API auth/access; AD-01 | T-01/02 |
| NAV | `PR-002–004`, `PR-012`; `FR-008–021`, `FR-055–059` | ERD graph; AD-02/03/11 | T-03/04/05/12 |
| ROOM | `PR-005–007`, `PR-011`; `FR-022–035`, `FR-050–051` | API reservation; AD-05/06/07 | T-06/07/08/13 |
| REP | `PR-008–010`, `PR-013`; `FR-036–048` | ERD report/closure; AD-09/10 | T-09/10/11 |
| ADM | `PR-011–013`; `FR-049–059` | Admin architecture; DB access | T-02/10/12 |
| SH | `PR-014–021`; `FR-064–073` | UI/UX + API extension | Uji hanya bila diimplementasikan |
| CO | `PR-022–033`; `FR-074–085` | UI/UX design tokens/optional modules | Uji hanya bila diimplementasikan |
| Pending | `PR-034–035`; `FR-086–087` | Keputusan prioritas terbuka | Tidak memblokir Must |

**Kontrol perubahan:** setiap tambahan scope harus mencatat (a) sumber dan alasan; (b) dampak tanggal/biaya; (c) perubahan API/DB/UI; (d) acceptance test; (e) persetujuan D1 & D2. Setelah 1 Desember, hanya perubahan yang memperbaiki blocker/regresi/keamanan dibenarkan.

## 16. Keputusan terbuka dan riwayat versi

### 16.1 Open implementation decisions

Keputusan berikut harus disepakati saat tiket terkait dimulai; **roadmap tidak diam-diam menetapkannya**:

| Keputusan | Diselesaikan paling lambat | Pemilik | Pengaruh |
|---|---|---|---|
| Audit dependensi proyek sebelumnya (`pubspec`, `composer`, `package`) | 22 Nov | B | Reuse library tanpa konflik |
| Tile provider/atribusi dan mekanisme routing outdoor | 24 Nov | D1/D2 | Navigasi GPS dan batas rute |
| Ukuran/skala denah dummy dan graph seed | 24 Nov | B | Dijkstra, konversi meter, QR |
| Konfigurasi reservasi (batas aktif, durasi, jam, lab policy, waktu minimum) | 26 Nov | D2 | Validasi & test case |
| Strategi locking aktual di MySQL dan retry/timeout request | 27 Nov | D2 | Concurrency safety |
| Tipe/ukuran upload, izin akses bukti | 28 Nov | D2 | Upload dan privasi |
| Perlakuan reservasi yang sudah ada saat closure/perubahan jadwal | 28 Nov | B | Notifikasi/proses admin; tidak cancel diam-diam |
| Gate apakah PDR/Should mendapat slot implementasi | 30 Nov | B | Risiko stabilitas MVP |
| Hosting, HTTPS, storage persisten, backup/scheduler | 2 Des | D2 | Rilis online atau LAN fallback |
| Logo final, tokens visual, dan hasil review referensi | 2 Des | D1 | Polish tanpa redesain besar |
| Prioritas `PR-034/035` | Setelah Must stabil | B | Hanya jika ada kapasitas |

### 16.2 Version history

| Versi | Tanggal | Perubahan | Status |
|---|---|---|---|
| 1.0 | 21 November 2026 | Roadmap MoSCoW, backlog Must/Should/Could, dependencies, vertical slices, ownership, timeline sampai 5 Desember, milestones, freeze, risks, fallbacks, DoD, checklist, traceability | Baseline rencana; belum ada hasil implementasi |

---

**Kesimpulan:** Keberhasilan UniPath v1.0 diukur melalui **tiga modul Must Have yang saling terhubung dan diuji**, aplikasi Android dan admin web yang dapat didemonstrasikan, serta dokumentasi yang sesuai keadaan sebenarnya. Nilai tambah seperti PDR, analitik, bilingual, dark mode dan fitur lain hanya masuk rilis setelah seluruh gate fungsional dan keamanan dasar terpenuhi.
