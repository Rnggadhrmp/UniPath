# UniPath — Testing Documentation v1.0

**Produk:** UniPath — Smart Campus Assistant  
**Jenis dokumen:** Test Plan, Test Cases, Verification & Release Acceptance  
**Versi dokumen:** 1.0  
**Tanggal penyusunan:** 21 November 2026  
**Target rilis/pengumpulan:** 5 Desember 2026  
**Lokasi repository:** `docs/11-Testing-Documentation.md`  
**Status:** **Test design only — semua test case berstatus `Not Run`; tidak ada klaim pengujian telah dilakukan.**  
**Tim:** Developer 1 (Flutter/UI), Developer 2 (Laravel/database); verifikasi silang bersama.

> **Acuan terkontrol:** `UniPath_Requirement_Baseline_v1.0.md`, `UniPath_BRD_v1.0.md`, `UniPath_PRD_v1.0.md`, `UniPath_SRS_v1.0.md`, `UniPath_System_Architecture_v1.0.md`, `UniPath_ERD_Data_Dictionary_v1.0.md`, `UniPath_Use_Case_Diagram_v1.0.md`, `UniPath_Activity_Diagram_v1.0.md`, `UniPath_API_Specification_v1.0.md`, `UniPath_UI_UX_Design_Guidelines_v1.0.md`, dan `UniPath_Development_Roadmap_v1.0.md`. Ini dokumen perencanaan uji, bukan hasil QA. Keputusan terbuka tidak boleh diisi diam-diam dengan default produksi.

## Daftar isi

1. Tujuan dan batas pengujian
2. Strategi, tingkat, dan metode
3. Lingkungan, data dummy, dan persiapan
4. Konvensi test case dan status
5. Matriks test case — Must Have
6. Matriks test case — Should/Could/Pending
7. Prosedur kritis dan dataset pengujian
8. API contract dan pengujian otomatis
9. Security & privacy testing
10. Integration, UAT internal, dan demo runbook
11. Performance, reliability, dan usability checks
12. Entry/exit criteria, milestone, dan release gates
13. Template eksekusi dan evidence
14. Template bug report dan retest
15. Release acceptance checklist
16. Traceability, risiko, dan keputusan terbuka
17. Panduan eksekusi bagi developer dan AI coding tools
18. Riwayat versi

---

## 1. Tujuan dan batas pengujian

### 1.1 Tujuan

- Memverifikasi bahwa ketiga modul **Must** (Campus Navigation, Smart Room Finder & Scheduling, Facility Reporting) berjalan **end-to-end** antara Flutter, Laravel, MySQL, dan storage.
- Menjaga aturan otorisasi peran, kepemilikan data, privasi identitas/foto pelapor, dan integritas perubahan status.
- Membuktikan reservasi bersamaan yang bentrok **tidak sama-sama terkonfirmasi** dan error/rollback tidak membuat data parsial.
- Memastikan denah simulasi, GPS, QR/manual, dan Dijkstra memberi rute yang benar berdasar graf; tidak mengklaim denah sesuai kondisi nyata.
- Menjaga APK Android dan web admin dapat didemonstrasikan melalui hosting HTTPS bila berhasil, atau LAN fallback yang sudah diuji.
- Memisahkan hasil uji nyata (`Pass`, `Fail`, `Blocked`) dari rancangan pengujian (`Not Run`) serta fitur yang sah ditunda (`Deferred`).

### 1.2 Ruang lingkup dan prioritas

| Kategori | Lingkup yang diuji | Gate rilis |
|---|---|---|
| **Must** | `FR-001`–`FR-063`; `AT-001`–`AT-018` SRS; web admin, REST, database, QR/Dijkstra, booking, laporan, privasi | Wajib untuk klaim MVP tercapai |
| **Should** | `FR-064`–`FR-073`: PDR eksperimental, alternatif jadwal, jadwal pribadi, smart QR, notifikasi, support, analytics | Hanya jika benar-benar masuk build yang diuji |
| **Could** | `FR-074`–`FR-085`: kalender, favorit, profil lanjutan, export, audit, bilingual/dark/onboarding, dst. | Jika dirilis, jalankan kasus relevan |
| **Pending** | `FR-086`–`FR-087`: pencarian universal lengkap dan aktivitas terpadu | Tunggu prioritas/keputusan; pencarian lokasi dan riwayat dasar tetap Must |
| **Di luar MVP** | iOS, AR, IoT, SSO kampus, AI assistant, offline penuh, klaim akurasi PDR nyata | Tidak diuji sebagai kriteria penerimaan MVP |

**Aturan cakupan:** test case pada dokumen ini bukan bukti fitur tersedia. PDR/Should/Could tidak boleh menghalangi pengujian rute QR/manual Must. Pengujian pengunjung umum hanya mengakses navigasi dan informasi lokasi publik.

## 2. Strategi, tingkat, dan metode

| Level / metode | Fokus | Owner utama | Peralatan kandidat |
|---|---|---|---|
| Unit test | Dijkstra, predicate overlap, recurring/exception, status transition, input validation | D1 untuk Flutter; D2 untuk backend | Flutter test, PHPUnit/Pest |
| API / contract test | URL/metode, Sanctum, DTO, role, HTTP, envelope JSON, multipart, pagination | D2 + review D1 | Postman + automated Laravel feature tests |
| Database integration | FK, UNIQUE, CHECK, referential actions, rollback, locks InnoDB | D2 | MySQL 8.4, Laravel feature tests |
| Mobile widget/manual | QR, GPS permission, route UI, form, loading/error/empty | D1 | Android fisik/emulator |
| Admin web | Session, CSRF, CRUD, draft/validate/publish, dashboard | D2 | Browser desktop |
| End-to-end vertical slice | UI → REST → MySQL/storage → UI, lintas modul | Keduanya | Android + admin web |
| Security negative | Guest vs logged-in, ownership, file private, forged status, malicious uploads | Keduanya | Postman, browser, inspeksi log |
| Concurrency | Dua permintaan paralel menuju slot sama, writer jadwal/closure | D2 + saksi D1 | Dua klien terpisah; database asli |
| UAT internal | Alur demo, keterbacaan, kemampuan penggunaan | Keduanya saling menguji | Checklist UAT |
| Smoke/release | APK instalasi, API/web, seeder, LAN fallback | Keduanya | Perangkat demo target |

**Urutan hemat waktu:** API/test otomatis kritis → satu slice terhubung → regresi kasus Must → uji gagal/recovery → polish/UI → smoke rilis. Tidak perlu mengadopsi framework E2E baru jika manual runbook sudah cukup dan terulang secara konsisten.

## 3. Lingkungan, data dummy, dan persiapan

### 3.1 Matriks lingkungan

| Lingkungan | Konfigurasi target | Cara verifikasi |
|---|---|---|
| Local backend | Laravel 13, PHP CLI dilaporkan 8.3.33, Laragon/Apache, MySQL 8.4.3 | Simpan output `php -v`, `php artisan --version`, driver DB dan ekstensi aktif |
| Database test | `unipath_db` atau database test terpisah; **jangan** menjalankan reset seeder pada data non-test | Identitas DB/backup sebelum reset |
| Android | Flutter 3.47.2 / Dart 3.13.2 yang dilaporkan; minimal 1 perangkat fisik untuk GPS/QR | `flutter doctor -v`, model/OS, versi APK |
| Admin browser | Browser desktop, session/CSRF | Nama/versi browser dan URL |
| LAN fallback | Android dan server di jaringan Wi-Fi sama; IP backend dapat diakses | Uji login/API/file dengan HP, bukan hanya browser laptop |
| Hosting preferred | HTTPS, file private, koneksi DB, migration dan konfigurasi rilis | Smoke test ulang setelah deploy |

Versi adalah **versi yang dilaporkan oleh tim**, bukan hasil inspeksi penguji. Base URL, port, build number, dan perangkat aktual ditulis saat test execution.

### 3.2 Fixture minimal yang harus ada

- **1 gedung simulasi**, **2 lantai**, **12 ruang**, graf published dan draft, QR aktif/nonaktif, node lintas lantai dengan konektor tangga/lift.
- **30 mahasiswa, 5 dosen, 1 admin** dari seeder, termasuk minimal dua mahasiswa berbeda (`STU_A`, `STU_B`), satu dosen (`LEC_A`), akun nonaktif dan kredensial salah.
- Akademik: program studi, kelas, mata kuliah, periode, jadwal mingguan dan tanggal pengecualian; 3 bulan histori simulasi bila diperlukan.
- Ruangan fixture: `ROOM_A` normal/tersedia, `ROOM_B` terjadwal, `ROOM_C` ditutup, `LAB_RESTRICTED`, `ROOM_UNREACHABLE` untuk pengujian graf (bisa berupa variasi fixture uji yang dipulihkan setelahnya).
- Reservasi: satu confirmed, satu cancelled, dua interval batas bersinggungan, satu dosen dan kelas yang dapat berbenturan lintas ruangan.
- Laporan: kategori delapan jenis, fasilitas milik ruangan, area umum `node_id`, foto awal valid, laporan pada setiap status, laporan dengan closure terkait dan closure lain yang masih aktif.
- Foto dummy tanpa data pribadi/EXIF sensitif. Token QR **acak dan simulatif**, bukan token autentikasi.

### 3.3 Preparasi dan isolasi

1. Checkout commit/tag target; catat hasil `git rev-parse --short HEAD` dan versi API; lakukan backup SQL dan siapkan rollback data test.
2. Gunakan seeder deterministik dan fixture yang bisa di-reset; **jangan gunakan data mahasiswa nyata**.
3. Siapkan dua token akun mahasiswa berbeda, satu dosen, dan session admin; jangan simpan token mentah pada screenshot/log/laporan.
4. Pastikan mode produksi tidak menampilkan stack trace; atur storage disk privat dan izin akses file.
5. Catat pengaturan numerik **yang memang sudah disetujui untuk lingkungan uji**: reservasi, upload foto, rate limit, waktu polling, ambang positioning jika tersedia; jangan klaim angka contoh sebagai nilai produk final.
6. Setelah tiap rangkaian yang memutasi data, rollback/reset fixture agar urutan uji tidak saling mengganggu.

## 4. Konvensi test case dan status

**Format per kasus:** `ID`, prioritas, jenis uji, area, `Precondition/Test Data`, `Steps`, `Expected Result`, `Traceability`, `Actual Result`, `Status`, `Evidence`, `Bug ID`, `Tester`, `Executed At`.

| Status | Arti dan penggunaannya |
|---|---|
| `Not Run` | Belum ada eksekusi; **status default seluruh kasus di v1.0** |
| `Pass` | Diuji pada build/lingkungan teridentifikasi, expected terpenuhi, evidence tersedia |
| `Fail` | Diuji dan hasil aktual berbeda; catat bug dan severity |
| `Blocked` | Tidak bisa dieksekusi karena dependency, lingkungan, atau data belum siap; catat blocker |
| `Deferred` | Fitur Should/Could/Pending secara sadar **tidak dimasukkan** dalam rilis; disetujui dan dicatat di release scope; tidak boleh dipakai menyembunyikan kegagalan Must |
| `Not Applicable` | Tidak relevan untuk build/kondisi yang terdokumentasi; butuh alasan dan persetujuan |

**Severity bug:** `Critical` (kebocoran privasi, booking ganda confirmed, data loss, akses admin tak sah), `High` (alur Must gagal), `Medium` (fungsi sebagian gagal atau fallback yang penting), `Low` (minor UI/copy). **Priority perbaikan** dapat berbeda dari severity tetapi harus diberi alasan.

---

## 5. Matriks test case — Must Have

Setiap baris menyatakan **satu test design**, bukan hasil. `Status awal = Not Run` untuk semua kasus; detail actual/evidence ditulis saat pengujian. `Fixture` merujuk akun/ruang uji di §3.2, tidak mengacu ke identitas asli.

| ID | Area / metode | Fixture / prasyarat | Langkah ringkas | Expected result | Traceability |
|---|---|---|---|---|---|

| **TC-AUTH-001** | Guest public (API+Flutter) | Belum login; gedung published | Masuk sebagai tamu; cari lokasi, buka gedung, QR publik | Navigasi/info publik dapat digunakan tanpa login; tidak muncul akses data privat | `FR-001,008,019; AT-001; AD-01` |

| **TC-AUTH-002** | Guest restriction (API) | Token kosong | GET rooms/availability, reservations, reports dan jadwal privat | 401/penolakan sesuai kontrak; tidak ada data privat | `FR-006,025,036; AT-001; BRU-001` |

| **TC-AUTH-003** | Student sign-in (API+Flutter) | STU_A aktif; NIM valid | POST auth/login; GET auth/me | 200 dan identitas student miliknya; token berfungsi | `FR-002; AT-002; API §6` |

| **TC-AUTH-004** | Lecturer sign-in (API+Flutter) | LEC_A aktif; NIP valid | Login dengan NIP dan password | Token dan role lecturer; tidak tertukar student | `FR-002; AT-002` |

| **TC-AUTH-005** | Invalid/inactive login (API) | NIM tidak dikenal, sandi salah, akun inactive | Uji login setiap input | Ditolak dengan pesan generik; tidak mengungkap keberadaan akun | `FR-004; NFR-001,006; AT-002` |

| **TC-AUTH-006** | Logout revocation (API) | Token aktif STU_A | POST logout lalu ulang GET auth/me memakai token lama | Token lama ditolak; tidak lagi mengakses endpoint privat | `FR-005; NFR-003; AT-002` |

| **TC-AUTH-007** | Admin web session (Web) | Admin aktif, session kosong | Login admin, buka dashboard, logout, coba kembali | Hanya session admin sah bisa akses; logout mengakhiri sesi | `FR-003,006; AT-002; API §3` |

| **TC-AUTH-008** | Role/ownership (API+Web) | STU_A, STU_B, lecturer, admin | Coba baca/batalkan booking dan laporan milik akun lain; akses route admin dari mobile | Ditolak tanpa isi privat; backend menjaga owner/role | `FR-006; NFR-002; AT-012,014` |

| **TC-AUTH-009** | No registration (API+UI) | Tanpa akun | Coba menemukan/POST endpoint registrasi publik | Tidak ada registrasi mandiri; akun dari seeder/admin | `FR-007; BRU-002` |

| **TC-NAV-001** | Public published visibility (API) | Gedung draft dan published | GET buildings, detail, graph, floorplan, pencarian | Hanya published tersedia; draft tidak bocor | `FR-008,014,058; AT-007` |

| **TC-NAV-002** | Outdoor GPS allowed (Android) | GPS aktif, provider/tile tersedia | Izinkan lokasi, buka peta sekitar gedung | Posisi GPS ditampilkan jika tersedia; hanya area cakupan demo | `FR-009; AT-003` |

| **TC-NAV-003** | GPS/network fallback (Android) | Tolak izin lokasi; coba lokasi disabled dan provider gagal | Buka navigasi outdoor; coba ulang | Ada pesan jelas, alternatif titik awal/manual sesuai konteks; tidak menggambar rute palsu | `FR-010,011; AT-003; NFR-013` |

| **TC-NAV-004** | Outdoor routing dependency (Android+Integration) | Routing provider yang benar-benar dikonfigurasi atau tidak tersedia | Minta rute ke gedung; matikan provider | Jika ada provider, petunjuk mengikuti respons; jika tidak, fallback dan tidak menyamakan tile OSM dengan routing | `FR-010,011; AT-003` |

| **TC-NAV-005** | Outdoor-to-indoor confirmation (Android) | Pengguna dekat pintu; belum scan QR | Picu transisi dari outdoor | Peralihan meminta konfirmasi/QR; GPS tidak memilih lantai otomatis | `FR-012,017; AT-003` |

| **TC-NAV-006** | Floorplan label & scope (Flutter) | Denah simulasi 2 lantai published | Buka dua lantai dan tujuan | Label SIMULASI, ruangan/tangga/lift terbaca; tidak dianggap denah resmi | `FR-013; NFR-017; AT-004` |

| **TC-NAV-007** | Graph DTO/validation (API) | Graph published valid, weighted directed edges | GET graph; periksa JSON, node/edge, graph_version | Struktur sesuai API §7; hanya node/edge aktif sah, bobot nonnegatif; tidak ada draft | `FR-014,059; AT-004` |

| **TC-NAV-008** | Dijkstra shortest path (Unit+Flutter) | Graf fixture dengan jalur pendek/panjang | Hitung A→D dan banding total bobot manual | Jalur minimum menurut bobot dan instruksi/distance cocok | `FR-015,016; AT-004` |

| **TC-NAV-009** | One-way & inactive edge (Unit) | Edge satu arah dan nonaktif | Hitung A→B, B→A; nonaktifkan edge | Arah dipatuhi; edge nonaktif tidak dipilih | `FR-015,020; AT-005` |

| **TC-NAV-010** | Unreachable destination (Unit+Flutter) | Graf dua komponen tanpa connector | Cari rute antar komponen | No-route state; tidak menampilkan rute fiktif atau arrival palsu | `FR-020; AT-005` |

| **TC-NAV-011** | Cross-floor valid connector (Unit+Flutter) | Node L1 dan L2 dengan stair/lift edge | Rute dari lantai 1 ke lantai 2 | Melewati connector valid; tidak melompat lantai | `FR-017,059; AT-004` |

| **TC-NAV-012** | Manual positioning (Flutter) | QR tidak tersedia; PDR off | Pilih titik dan lantai manual; hitung rute | Navigasi tersedia tanpa PDR | `FR-018,021; AT-006` |

| **TC-NAV-013** | QR valid (API+Flutter) | QR aktif mengarah ke node published | Scan checkpoint valid | Node, lantai, graph version terpetakan; titik awal diperbarui setelah sukses | `FR-019; AT-006; API §7.5` |

| **TC-NAV-014** | QR invalid/revoked (API+Flutter) | QR palsu, nonaktif, gedung draft | Scan masing-masing setelah posisi valid tersetel | 404 QR_NOT_FOUND sesuai kontrak; posisi sebelumnya tetap | `FR-019,021; AT-006` |

| **TC-NAV-015** | Floor change confirmation (Flutter) | Rute lintas lantai aktif | Simulasikan sampai connector, lanjutkan | Konfirmasi lantai manual; GPS tidak mengubah lantai | `FR-017,018; AT-006` |

| **TC-NAV-016** | Draft edit and publish (Web+API) | Admin dan gedung draft baru | Tambah floor/ruang/denah/node/edge; validate lalu publish | Draft tersembunyi; hanya konfigurasi valid bisa published | `FR-054–058; AT-007; AD-11` |

| **TC-NAV-017** | Invalid publication (Web+API) | Graf putus, edge invalid, dimensi/denah kosong | Panggil validate dan publish | Laporan issues; tidak published; data publik sebelumnya aman | `FR-055,057,058; AT-007` |

| **TC-NAV-018** | Normalized coordinates (Web+DB) | Editor klik dalam/luar denah | Buat node x/y valid dan coba <0 atau >1; cross-floor edge | Valid disimpan 0–1; out-of-range ditolak; bobot cross-floor tidak diproyeksi 2D saja | `FR-055,059; VAL-004,005` |

| **TC-NAV-019** | QR code uniqueness (DB+Web) | Dua checkpoint dibuat | Generate token dan simpan hash untuk masing-masing | Kode acak unik, QR bukan credential, tidak mengembalikan code_hash | `FR-056; CON-007` |

| **TC-ROOM-001** | Room list/detail (API+Flutter) | Ruang kelas/lab published | Login lalu GET rooms dan detail | Daftar, peta, kapasitas, kondisi/fasilitas dan label benar | `FR-022; AT-008` |

| **TC-ROOM-002** | Availability computed (API+Flutter) | Slot bebas, terjadwal, booked, closure | GET availability per interval | Status sesuai jadwal/reservasi/penutupan; bukan okupansi fisik | `FR-023,024; AT-008` |

| **TC-ROOM-003** | Recurring exceptions (API+DB) | Jadwal mingguan + exception tanggal | Periksa slot minggu normal dan tanggal exception | Penerapan occurrence/exception benar pada zona WIB | `FR-023,028,050; AT-010` |

| **TC-ROOM-004** | No guest schedule access (API) | Tanpa login | Akses room schedule/detail availability privat | Ditolak; tidak ada PII akademik | `FR-025; AT-001` |

| **TC-ROOM-005** | Room status labels (Flutter) | Ruang free, scheduled, closed, degraded | Periksa daftar dan detail untuk setiap kondisi | Label tidak terjadwal/terjadwal/ditutup atau dibatasi jelas; tanpa istilah sensor realtime | `FR-024; NFR-017` |

| **TC-RES-001** | Valid purposes & conditional fields (API+Flutter) | Empat tujuan reservasi; student dan lecturer | POST untuk kelas pengganti dan belajar kelompok, rapat, akademik | Field akademik diwajibkan hanya saat relevan; data server menyimpan tujuan | `FR-026,027; AT-009` |

| **TC-RES-002** | Invalid time/participant (API) | start=end; end<start; peserta 0 | POST kombinasi invalid | 422 dengan field errors; tidak ada booking | `FR-027,029; VAL-009; AT-009` |

| **TC-RES-003** | Room overlap (API) | Booking confirmed 10:00–11:00 | Booking 10:30–11:30 ruangan sama | 409 RESERVATION_CONFLICT; tidak menyimpan row confirmed | `FR-028,030; AT-010` |

| **TC-RES-004** | Lecturer/class overlap (API) | Dosen/kelas sama pada ruang berbeda | Pesan ruang lain tetapi dosen atau kelas overlap | Konflik relevan ditolak tanpa mengungkap detail pribadi | `FR-028; AT-010` |

| **TC-RES-005** | Adjacent intervals (API) | Slot 09:00–10:00; buffer 0 untuk fixture | Pesan 10:00–11:00 pada resource sama | Tidak bentrok pada batas bersinggungan ketika buffer=0 | `FR-028; AT-010; API §2.3` |

| **TC-RES-006** | Capacity/lab policy/operating hours (API) | Kapasitas tidak cukup; lab terbatas; di luar jam | POST tiap kasus | Permintaan tidak valid ditolak dengan reason yang aman | `FR-029; AT-009` |

| **TC-RES-007** | Closure check (API) | Closure aktif terkait ruangan | POST booking pada interval closure | Ditolak meski GET availability sebelumnya terlihat available | `FR-023,029,031; AT-009,016` |

| **TC-RES-008** | Configured limits (API+Web) | Admin menetapkan batas aktif/durasi/horizon pada env test | POST melebihi tiap batas | Backend menolak; nilainya berasal dari setting disetujui, bukan angka simulasi | `FR-029,052; AT-009` |

| **TC-RES-009** | Atomic concurrent booking (DB+API concurrent) | ROOM_A kosong; dua akun dan waktu sama | Kirim dua POST paralel barrier; ulangi setelah reset fixture | Pengajuan dapat sama-sama pending. Setelah persetujuan serentak maksimal satu confirmed; tanpa baris parsial | `FR-030,031; NFR-007; AT-011` |

| **TC-RES-010** | Race with schedule/closure writer (DB+API concurrent) | Booking bersamaan update jadwal/closure admin | Eksekusi transaksi serentak dan baca state akhir | Tidak ada perubahan terkonfirmasi yang diam-diam saling melanggar; konflik ditahan untuk admin | `FR-028,031,047,051; AD-07` |

| **TC-RES-011** | Rollback on exception (DB+API) | Simulasi kegagalan setelah lock sebelum commit | POST booking dengan fault injection di test env | Tidak ada partial booking, commit ganda, atau lock menggantung | `FR-030,031; AT-011` |

| **TC-RES-012** | Cancellation ownership (API+Web) | Booking milik STU_A; STU_B dan admin | STU_B cancel; STU_A cancel; admin cancel fixture lain | Hanya owner/admin berhasil; histori cancelled tetap ada | `FR-033,034; AT-012` |

| **TC-RES-013** | Repeat cancellation (API) | Booking sudah cancelled | POST cancel ulang | 409 INVALID_RESERVATION_STATE; tidak mengubah histori | `FR-034; API §9.4` |

| **TC-RES-014** | Timeout after POST (Flutter+API) | Server commit namun respons disimulasikan timeout | Putus sambungan setelah commit; UI memulihkan | UI tidak otomatis re-POST; memeriksa GET riwayat dan minta verifikasi | `FR-031,062; API §9.2` |

| **TC-RES-015** | Admin schedule changes (Web+DB) | Confirmed booking yang akan bentrok update jadwal | Admin ubah schedule, inspect conflict | Perubahan ditolak/ditandai untuk resolusi; tidak auto-cancel booking | `FR-051; AD-07` |

| **TC-REP-001** | Report with valid photo (API+Flutter) | STU_A; room valid; kategori valid; JPG/PNG sesuai policy | POST multipart lokasi, kategori, judul, deskripsi, foto | 201 pending_verification; initial attachment/history dibuat secara konsisten | `FR-036–039; AT-013` |

| **TC-REP-002** | Photo required & bad data (API) | Tanpa foto, deskripsi kosong, kategori invalid, lokasi kosong | POST tiap variasi | 422; tidak ada report/attachment orphan | `FR-037,060; VAL-014,015; AT-013` |

| **TC-REP-003** | Public area location (API+Flutter) | Node koridor/toilet/tangga published | Buat report dengan node_id tanpa room_id | Laporan valid pada area umum; tidak memaksa room_id | `FR-037,048; AT-013` |

| **TC-REP-004** | Reporter ownership/privacy (API) | Report STU_A; akun STU_B; guest | GET detail/list milik orang lain; query/report ID guessed | Owner dapat akses; pihak lain hanya summary kondisi tanpa identitas/bukti | `FR-039,040,061; AT-014` |

| **TC-REP-005** | Private attachment (API+Storage) | Path foto report STU_A dan attachment id | Coba URL publik/storage langsung, GET attachment sebagai guest/STU_B/owner | Tidak ada URL publik; akses owner sah; pihak lain 401/404; MIME aman | `FR-040,061; NFR-004; AT-014,017` |

| **TC-REP-006** | Unsafe upload rejection (API) | File MIME keliru, file terlalu besar menurut policy test | Upload file dengan ekstensi palsu, ukuran over-limit | Ditolak, tidak tereksekusi, tidak ditaruh di public disk | `FR-037,060,061; AT-017` |

| **TC-REP-007** | Initial report no auto closure (API+DB) | Report baru pending | Buat report lalu GET availability | Ruangan tidak otomatis ditutup | `FR-046,047; AT-016` |

| **TC-REP-008** | Verify or reject (Web) | Report pending dan admin | Verify dengan urgensi sah, atau reject tanpa/dengan alasan | Verify valid → verified; reject tanpa alasan ditolak; histori tercatat | `FR-042,043; AT-015` |

| **TC-REP-009** | Repair transitions (Web) | Report verified, in_repair, completed | Coba status valid dan lompatan invalid | Hanya pending→verified→in_repair→completed atau pending→rejected; timestamp/actor tercatat | `FR-043,045; AT-015` |

| **TC-REP-010** | Completion note (Web) | Report in_repair | Complete tanpa note lalu dengan note, foto opsional | Tanpa note ditolak; dengan note selesai & history konsisten | `FR-044; AT-015` |

| **TC-REP-011** | Urgency restricted (API+Web) | Student mencoba submit urgency / status dalam multipart | Kirim forged urgency dan status; admin ubah urgency | Nilai dari client diabaikan/ditolak; hanya admin berwenang | `FR-042,045; AT-017` |

| **TC-REP-012** | Closure after verification (Web+API) | Report verified dan closed booking horizon | Admin tutup ruang, refresh availability dan POST booking | Status closed; booking baru ditolak; closure eksplisit saja | `FR-046,047; AT-016` |

| **TC-REP-013** | Independent closures (DB+Web) | Dua closure aktif pada ruang sama | Selesaikan satu report dan ubah closure terkait | Closure lain tetap aktif dan memblokir booking | `FR-047; AT-016` |

| **TC-REP-014** | Dangerous issue guidance (Flutter) | Kategori keamanan/kerusakan berbahaya | Pilih kategori dan buka detail/help | Arahan hubungi petugas kampus langsung; tidak menjanjikan respons darurat | `FR-041; BRU-015` |

| **TC-ADM-001** | Admin data & schedule (Web) | Seeder users/kelas/subject/schedule | Edit akun & data akademik, recurring schedule/exception | CRUD role sah; referensi valid, perubahan sesuai aturan konflik | `FR-049–051; AT-018` |

| **TC-ADM-002** | Admin controls & dashboard (Web) | Reservasi, laporan, users, rooms tersedia | Lihat statistik, cancel booking, ubah room policy dan closure | Angka ringkasan sesuai DB, kontrol admin konsisten | `FR-052,053; AT-018` |

| **TC-ADM-003** | XSS/CSRF/session (Web) | Session admin + input berbahaya | POST tanpa CSRF; expired session; render input HTML | 419/deny; input ter-escape; admin action terlindungi | `FR-003,060; NFR-002,003` |

| **TC-INT-001** | Three-module journey (E2E) | Seeder lengkap; Android+web admin terkoneksi | Navigasi QR→room finder→report foto→admin verify+closure→booking ruangan alternatif manual | Semua data konsisten; room closed unavailable; tidak crash | `FR-063; AT-018; INT-01` |

| **TC-INT-002** | Error states and UX (Flutter+Web) | API 401,404,409,422,500, timeout; data kosong | Injeksi respons tiap kelas dan cek layar | Loading/empty/error/success jelas, tindakan retry aman, tidak ada false success | `FR-062; NFR-009,010,012` |

| **TC-INT-003** | APK & LAN deployment (Smoke) | Build APK, laptop backend LAN, dua role | Install APK dan jalankan skenario must dengan URL LAN | APK membuka, API terjangkau dan web admin berjalan | `FR-063; NFR-018; REL-01` |

**Jumlah test case Must:** 68; **semuanya `Not Run`**. Kasus `TC-RES-009`–`TC-RES-011`, `TC-REP-004`–`TC-REP-006`, `TC-NAV-008`–`TC-NAV-014`, dan `TC-INT-001` berisiko tinggi dan harus mempunyai evidence konkret.

## 6. Matriks test case — Should, Could, dan Pending

Kasus berikut **tidak otomatis menjadi release gate**. Jika modul belum masuk build, beri status `Deferred` **hanya setelah** lingkup rilis ditetapkan. Jika sudah dirilis, jalankan dan simpan bukti seperti kasus Must.

| ID | Prioritas | Fitur | Skenario uji | Expected result | Traceability |
|---|---|---|---|---|---|

| **TC-SH-001** | Should | PDR langkah dan heading | Sensor perangkat + area uji | Posisi estimasi diberi label eksperimental, koreksi QR/manual tersedia | `FR-064; AT-019` |

| **TC-SH-002** | Should | Map matching reroute | Fixture deviasi kecil/besar | Tidak reroute saat noise kecil; ambang yang disetujui berlaku; fallback QR/manual | `FR-065; AT-019` |

| **TC-SH-003** | Should | Alternative time/room | Slot bentrok dengan alternatif valid/tidak valid | Rekomendasi memenuhi semua kebijakan; booking pilihan dicek ulang | `FR-066; AT-020` |

| **TC-SH-004** | Should | Personal schedules | Mahasiswa kelas A dan dosen A | Jadwal hanya milik pengguna dan exception diterapkan | `FR-067; AT-021` |

| **TC-SH-005** | Should | Schedule to Route | Schedule dengan room node valid/invalid | Membuka tujuan yang benar atau pesan tujuan tidak tersedia | `FR-068; AT-021` |

| **TC-SH-006** | Should | Contextual QR | Guest dan mahasiswa scan QR sama | Guest hanya navigasi publik; mahasiswa boleh melihat aksi privat yang berhak | `FR-069; AT-022` |

| **TC-SH-007** | Should | In-app notifications | Booking/report berubah, pengguna terkait | Tersedia saat buka/refesh app, privat, tidak diklaim push | `FR-070,071; AT-022` |

| **TC-SH-008** | Should | Report support uniqueness | Report aktif didukung dua kali akun sama | Maksimal satu support; detail bukti tetap privat | `FR-072; AT-022` |

| **TC-SH-009** | Should | Six analytics indicators | Fixture periode 3 bulan, nilai manual terhitung | Enam angka/graf sesuai aggregate, empty state aman | `FR-073; AT-022` |

| **TC-CO-001** | Could | Academic calendar | Event manual dan schedule | Agenda tampil menurut peran dan data yang sah | `FR-074; AT-023` |

| **TC-CO-002** | Could | Favorites | Dua akun dan dua lokasi | Tambah/hapus favorit hanya milik sendiri | `FR-075; AT-023` |

| **TC-CO-003** | Could | Announcements/contacts | Admin dan guest sesuai izin | Konten gedung/layanan sesuai audiens | `FR-076,078; AT-023` |

| **TC-CO-004** | Could | Profile advanced | Akun student dan lecturer | NIM/NIP/kelas tak bisa dimanipulasi tanpa admin | `FR-077; AT-023` |

| **TC-CO-005** | Could | Feedback/private messages | Report completed dan dua akun | Feedback opsional & pesan hanya pihak berhak | `FR-079,080; AT-023` |

| **TC-CO-006** | Could | Export and audit | Admin dan role bukan admin | CSV/Excel hanya admin; event audit penting tercatat bila modul aktif | `FR-081,082; AT-023` |

| **TC-CO-007** | Could | Localization/theme/onboarding | Dua bahasa dan light/dark/system | UI dapat dibaca, konten admin tidak diterjemah otomatis; onboarding pertama kali | `FR-083–085; AT-023` |

| **TC-PD-001** | Pending | Universal search | Keputusan prioritas belum dikunci | Jika diaktifkan hasil menurut role dan bukan data privat | `FR-086; AT-023` |

| **TC-PD-002** | Pending | Unified activity | Keputusan prioritas belum dikunci | Jika diaktifkan hanya riwayat pemilik; tanpa histori GPS/PDR | `FR-087; AT-023` |

**Jumlah kasus bersyarat:** 18. **Semua `Not Run` pada versi dokumen ini.** Fitur Should/Could yang tidak ada pada rilis tidak boleh digambarkan sebagai telah lulus uji.

## 7. Prosedur kritis dan dataset pengujian

### 7.1 Dijkstra: graf fixture yang dapat diverifikasi manual

Gunakan graf test tersendiri (bukan denah resmi) berikut:

```mermaid
flowchart LR
    A((A L1)) <-->|4 m| B((B L1))
    B <-->|3 m| C((C L1))
    A <-->|15 m| C
    C <-->|6 m tangga| D((D L2))
    D <-->|2 m| E((E L2))
    B -->|20 m satu arah| E
    F((F terisolasi))
```

| Skenario | Hasil yang harus dapat diperiksa |
|---|---|
| `A → C` | `A-B-C`, total 7 m (bukan edge langsung 15 m) |
| `A → E` | `A-B-C-D-E`, total 15 m (dibanding alternatif `A-B-E` = 24 m) |
| `E → B` | Tidak boleh memakai edge `B→E` secara terbalik; pilih jalur sah lain bila ada |
| `A → F` | Tidak ada rute, UI menampilkan state aman |
| Edge `B-C` dinonaktifkan | Jalur dihitung ulang tanpa `B-C` sesuai graf aktif |
| Edge `C-D` dihapus | Tidak ada jalan lintas lantai jika tak ada connector lain |

Catat: total jarak berlaku untuk fixture ini saja. Koordinat `x/y` tetap ternormalisasi `0–1`, bobot jarak tersimpan dalam meter. Dijkstra tidak mengandalkan fitur PDR.

### 7.2 Interval booking, jadwal mingguan, dan zona waktu

Gunakan tanggal lokal Asia/Jakarta dalam periode akademik test dan konversi booking ke UTC melalui backend. Jangan membandingkan string jam WIB mentah terhadap timestamp UTC.

| Kasus | Booking existing | Permintaan | Expected (jika buffer=0 pada fixture) |
|---|---|---|---|
| Overlap awal | 09.00–10.00 | 09.30–10.30 | Konflik |
| Overlap penuh | 09.00–11.00 | 09.30–10.00 | Konflik |
| Sama persis | 09.00–10.00 | 09.00–10.00 | Konflik |
| Boundary kanan | 09.00–10.00 | 10.00–11.00 | Tidak konflik waktu |
| Boundary kiri | 09.00–10.00 | 08.00–09.00 | Tidak konflik waktu |
| Dosen sama / ruang berbeda | 09.00–10.00 | 09.30–10.30 | Konflik **jika dosen relevan** |
| Kelas sama / ruang berbeda | 09.00–10.00 | 09.30–10.30 | Konflik **jika kelas relevan** |
| Recurring exception | Senin 09.00–10.00 | Tanggal Senin yang dibatalkan via exception | Slot mengikuti exception aktif |

**Predicate overlap:** `existing_start < requested_end && existing_end > requested_start`. Hasil di atas mengasumsikan fixture `buffer_minutes=0` **khusus pengujian**, bukan keputusan konfigurasi produksi. Pengujian tetap wajib untuk kapasitas, purpose, room policy, jam operasional, closure, dan horizon yang aktif.

### 7.3 Concurrency reservasi — prosedur reproduksi

**Pra-kondisi:** Persetujuan terpisah untuk MySQL/InnoDB disposable dan fixture sintetis. Jalankan dengan konfigurasi proses khusus, akun yang hanya memiliki akses ke schema uji, dan jalur jaringan yang tidak dapat menjangkau MySQL operasional. Tolak konfigurasi cache, DB_URL, serta read/write override. Cocokkan host, port, nama schema, akun, dan identitas instance dengan allowlist sebelum mutasi. Verifikasi engine, isolation level, indeks, dan zona sesi. Gunakan dua koneksi/akun berbeda dan reset fixture antar-iterasi.

1. Siapkan `STU_A` dan `STU_B` dengan validasi normal (keduanya boleh memesan ruang yang sama). Pastikan `GET availability` menunjukkan tersedia.
2. Gunakan barrier test: dua klien mengirim `POST /api/v1/reservations` sedekat mungkin pada saat yang sama; hindari menjalankan request berurutan.
3. Setelah kedua pengajuan pending, pindahkan keduanya ke Ditinjau. Jalankan dua persetujuan Admin dengan koneksi independen dan barrier. Pastikan maksimal satu confirmed pada interval yang bertabrakan, dan periksa riwayat serta notifikasi. Ulangi dengan balapan pembatalan pemilik dan transisi ke Ditinjau serta replay Student Web.
4. Ulangi setelah fixture di-reset dan tukarkan urutan akun; simpan timestamp, request correlation ID bila tersedia, jumlah booking, dan hasil respons **tanpa menyimpan bearer token**.
5. Jalankan fault injection di server setelah lock sebelum insert/commit → tidak boleh tersisa booking parsial.
6. Ulangi interleaving dengan admin mengubah jadwal/closure. Perubahan yang bentrok booking confirmed tidak boleh auto-cancel; tahan/flag agar admin menyelesaikan secara eksplisit.
7. Uji timeout setelah transaksi server commit: Flutter **tidak melakukan POST kedua secara otomatis**; GET riwayat lalu tampilkan hasil yang dapat diverifikasi.

**Kriteria lulus inti:** tidak ada dua booking confirmed yang bertabrakan pada room/lecturer/class relevan; tidak ada partial commit; lock ditutup; data UI sesuai DB. **Belum diuji; status Not Run.**

### 7.4 Laporan dan storage privat

1. Unggah laporan sah melalui multipart dengan satu foto yang lulus policy test dan lokasi `room_id` atau `node_id` yang valid.
2. Pastikan status `pending_verification`, riwayat status, metadata attachment, dan file private ada secara konsisten.
3. Coba tanpa foto, MIME palsu, ukuran melewati policy, deskripsi kosong, dan lokasi invalid; data parsial tidak tersisa.
4. Akses `GET /api/v1/reports/{id}/attachments/{attachment_id}` sebagai owner, guest, dan akun mahasiswa lain; akses publik langsung (`/storage/...`) juga dicoba.
5. Admin menolak tanpa alasan (harus gagal), verify dengan urgensi, start repair, complete tanpa note (harus gagal), lalu complete dengan catatan dan foto opsional.
6. Periksa bahwa laporan yang baru dikirim **tidak** menutup ruang; closure hanya setelah verifikasi dan tindakan admin eksplisit. Setelah laporan selesai, pembatasan aktif lain tetap berlaku.
7. Uji lokasi umum dan pelaporan masalah berbahaya; tampilkan arahan kontak petugas kampus, bukan klaim tanggap darurat.

### 7.5 Publikasi graf / QR

1. Buat satu gedung `draft` dengan dua lantai dan gambar simulasi; API publik harus menyembunyikannya.
2. Masukkan graf sengaja invalid: node orphan, edge lintas lantai tanpa connector, koordinat di luar `0–1`, destinasi tidak tersambung. Validasi memberi daftar issues dan menolak publish.
3. Perbaiki graf dan denah/skala, jalankan validate → publish; API graph mengirim data konsisten, `graph_version` berubah bila perubahan valid dipublikasikan.
4. Scan token QR aktif pada published node; valid. Lalu gunakan token palsu/revoked; tidak menggeser posisi terakhir di Flutter.
5. Disable edge, hitung rute baru; jika graf terputus, tampilkan no-route state.

---

## 8. API contract dan pengujian otomatis

### 8.1 Fokus contract assertions

| Bagian | Assertion minimal |
|---|---|
| Envelope JSON | Sukses mempunyai `success:true`, `message`, `data`; gagal `success:false`, `message`, `code`, `errors` sesuai API §2 |
| ID dan waktu | ID dipancarkan sebagai string desimal; waktu kejadian ISO 8601 UTC; tanggal jadwal lokal sesuai `Asia/Jakarta` |
| Public/privat | Guest hanya buildings/graph/floorplan/locations search/QR publik; endpoint akademik dan report ditolak |
| HTTP | 200 GET/action, 201 create, 401 auth, 403 role, 404 tidak ditemukan/tidak berhak sesuai kontrak, 409 konflik/status, 422 validasi, 419 CSRF web, 5xx kegagalan server |
| Booking | 201 `confirmed` hanya sesudah transaction; 409 `RESERVATION_CONFLICT`; cancel sudah cancelled 409 `INVALID_RESERVATION_STATE` |
| Media | `multipart/form-data` untuk laporan; endpoint download menguji ownership dan attachment benar-benar milik report |
| Navigation | graph lengkap multi-floor; `graph_version`, edge direction, weight, `is_simulation`, QR response tidak mengekspos hash |
| List | `page`, `per_page`, `meta`, `links` untuk resource paginated; filter tidak mengubah ownership |
| Admin | AJAX node `POST /admin/floors/{floor_id}/nodes`, validate/publish web session+CSRF |

**Endpoint yang dirujuk:** `POST /api/v1/auth/login`, `GET /auth/me`, `POST /auth/logout`, `GET /buildings`, `/buildings/{id}`, `/buildings/{id}/graph`, `/buildings/{id}/floors/{floor_id}/floorplan`, `/locations/search`, `/qr/{code}`, `/rooms`, `/rooms/{id}`, `/rooms/{id}/schedule`, `/rooms/{id}/availability`, `POST/GET /reservations`, `POST /reservations/{id}/cancel`, `GET /report-categories`, `POST/GET /reports`, `GET /reports/{id}`, `/reports/{id}/attachments/{attachment_id}`, `/facility-conditions`, serta aksi web admin pada spesifikasi API. Semua path mobile di atas memakai prefix **`/api/v1`**.

### 8.2 Laravel feature tests prioritas

```text
Tests/Feature/
  Auth/                    # login, logout, roles, owner
  Navigation/              # published graph, QR, floorplan
  Reservation/             # validation, overlap, concurrency, cancellation
  Reporting/               # required photos, private media, transitions
  Admin/                   # session, policy, closure, draft/publish
```

Kumpulan tersebut adalah **rekomendasi penataan test file**, bukan kelas/file yang telah dibuat. Khusus concurrency, pakai DB MySQL/InnoDB dan dua koneksi nyata; test berbasis SQLite in-memory yang menjalankan transaksi sequential tidak cukup untuk membuktikannya.

### 8.3 Flutter tests prioritas

```text
test/
  navigation/shortest_path_test.dart
  navigation/graph_direction_test.dart
  navigation/no_route_test.dart
  reservation/form_validation_test.dart
  reservation/timeout_reconciliation_test.dart
  reporting/report_form_test.dart
  shared/api_error_state_test.dart
```

Test Flutter menggunakan fixture kontrak API tanpa menyalin aturan bisnis server sebagai sumber kebenaran kedua. Snapshot/visual QA cukup lewat perangkat demo bila automation UI kompleks belum feasible.

### 8.4 Koleksi Postman minimal

Kelompok folder: **Auth**, **Public Navigation**, **Room Finder**, **Reservations**, **Reports & Private Media**, **Admin Web (separate session flow)**, **Negative / Security**. Variabel contoh: `base_url`, `student_token`, `lecturer_token`, `room_id`, `report_id`, `qr_code`; token hanya di local environment/secret vault, **bukan** GitHub public environment atau screenshot. Simpan contoh respons yang dianonimkan untuk contract review D1–D2.

---

## 9. Security & privacy testing

| Area | Serangan atau kesalahan yang disimulasikan | Hasil wajib |
|---|---|---|
| Authentication | Password salah, akun inactive, token revoked | Tidak mengungkap akun; akses ditolak |
| Authentication rate-limit | Percobaan login berulang sesuai policy yang dikonfigurasi | Rate limiting aktif; angka limit terdokumentasi saat eksekusi |
| Broken access control | Mahasiswa lain mengganti ID booking/report atau attachment | Bukan owner ditolak, tanpa konten privat |
| Privilege escalation | Mobile token `student` dipakai ke route admin; `role=admin` dipalsukan di JSON | Tidak memberi hak admin |
| Mass assignment | Client mengirim `reporter_user_id`, `status`, `urgency`, `verified_by_user_id` | Server menentukan sendiri; forged input tidak mengubah data |
| Private file exposure | Coba URL path fisik private, guessed attachment ID, nested resource ID tidak cocok | Tidak dapat mengunduh tanpa otorisasi |
| Unsafe upload | MIME palsu, ukuran di atas policy, nama file traversal, SVG/script bila tidak diizinkan | Ditolak/ditangani aman; tidak bisa dieksekusi dari host |
| Web security | CSRF pada aksi admin, expired session, HTML/script berbahaya pada text input | Ditolak/escaped; tidak menjalankan script |
| Transport | Online tanpa HTTPS, mixed content | Deployment online tidak dinyatakan siap rilis |
| Secrets | Audit source, `.env`, Flutter build config, Postman collection, console/log | Tidak ada password/token/key privat ter-commit/terekspos |
| Location privacy | Navigasi GPS/PDR beberapa menit; periksa API log dan database | Tidak menyimpan histori koordinat perjalanan di backend |
| QR security | QR token palsu, node draft, code_hash exposure | Tidak mengubah posisi; hash/token lain tidak keluar |

Pengujian dilakukan hanya pada lingkungan proyek yang sah. Catat evidence dalam bentuk aman: redaksi kredensial/token, identitas dummy saja, dan tidak lampirkan foto privat mentah jika tidak diperlukan.

## 10. Integration, UAT internal, dan demo runbook

### 10.1 Rangkaian integrasi wajib

1. Guest membuka lokasi published → GPS atau titik awal manual → QR valid → Dijkstra ke ruang lantai berbeda; QR invalid/no-route ditangani.
2. Student login → Room Finder memilih tanggal/jam → booking valid → dapat melihat riwayat miliknya → cancel oleh owner; student lain tidak dapat cancel.
3. Student membuat laporan foto → admin verify → admin membuat closure → availability berubah → booking berikutnya ditolak → alternatif ruang dipilih manual pada MVP.
4. Admin membuat/edit gedung simulasi draft, node dan edge → validasi → publikasi → Flutter me-refresh graph version.
5. Ulangi pada APK terpasang dan web admin via LAN, bukan sekadar unit test atau Postman.

### 10.2 UAT internal — peran silang

**Peserta:** D1 menguji fitur backend/admin milik D2; D2 menguji alur Flutter milik D1; pengujian internal saja sesuai Tahap 12. Untuk tiap skenario, catat keberhasilan, kebingungan pengguna, langkah yang tidak jelas, waktu pengujian sebagai observasi, dan temuan UI. Tidak menyatakan uji kepada 3–5 mahasiswa luar tim telah dilakukan.

| UAT ID | Tugas pengguna | Kriteria dapat diterima | Traceability |
|---|---|---|---|
| UAT-01 | Guest menemukan Lab A dan masuk navigasi indoor dari QR | Tamu bisa menyelesaikan tanpa login dan tanpa PDR | FR-001,008–021 |
| UAT-02 | Mahasiswa melihat ruang tersedia pada jam tertentu | Status dan batas operasional bisa dipahami | FR-022–025 |
| UAT-03 | Mahasiswa membuat dan membatalkan reservasi | Pesan validasi/konfirmasi jelas, histori konsisten | FR-026–034 |
| UAT-04 | Mahasiswa melaporkan kerusakan dengan foto | Form mudah dilengkapi; status pending terlihat | FR-036–041 |
| UAT-05 | Admin memverifikasi lalu menutup ruang | Tidak bisa menutup otomatis saat report awal; booking baru terpengaruh | FR-042–047 |
| UAT-06 | Admin mempublikasikan peta dua lantai | Pesan validasi graf terbaca; Flutter melihat perubahan setelah publish | FR-054–059 |
| UAT-07 | User mengalami error jaringan dan QR salah | Tidak ada false-success; fallback/penjelasan terbaca | FR-011,019,020,062 |

### 10.3 Demo runbook untuk dosen

**Fitur:** satu anggota menjelaskan masalah/fitur; **teknologi:** anggota lain menjelaskan Flutter, Laravel, MySQL, REST, Dijkstra, QR, transaction/locking dan privasi foto. Jalur demo: login student → navigasi → room finder → laporan foto → admin verifikasi/closure → booking ruang lain → statistik ringkas. Perlihatkan label simulasi. Jangan demo PDR sebagai akurat/production-ready.

---

## 11. Performance, reliability, dan usability checks

**Tidak ada target p95/latency/beban resmi yang dikunci oleh Requirement Baseline.** Oleh karena itu, bagian ini berisi pemeriksaan terukur sebagai bukti pengamatan, bukan janji SLA baru.

| Check ID | Pengamatan yang dilakukan | Cara ukur & bukti | Kriteria evaluasi |
|---|---|---|---|
| PERF-01 | Login dan GET resource inti | Jalankan beberapa kali pada LAN dan catat durasi, status HTTP, ukuran respons | Tidak timeout/gagal pada skenario demo; nilai aktual dilaporkan tanpa memaksakan SLA |
| PERF-02 | Room availability dan overlap query | Data fixture 12 ruangan; catat query time dan hasil | Hasil benar; tidak terjadi query error/duplikasi yang mengganggu demo |
| PERF-03 | Dijkstra graf simulasi dua lantai | Jalankan kasus A→E berulang; catat waktu dan hasil | Rute selalu benar, UI tidak freeze secara nyata pada perangkat demo |
| PERF-04 | Upload satu foto sesuai policy | Jaringan LAN dan koneksi online jika ada; catat ukuran dan waktu | Upload sah berhasil; error aman pada koneksi terputus; tidak ada file orphan |
| PERF-05 | Dua reservasi serentak | Two-client barrier dengan DB test MySQL | Invariant atomik terpenuhi, tanpa deadlock yang tidak ditangani |
| PERF-06 | UI navigasi bergerak / rendering denah | Android fisik dan layar target | Tidak crash, tidak overflow, kontrol tetap responsif |
| PERF-07 | Admin daftar/report/dashboard | Refresh dan filter data fixture | Angka konsisten dan halaman dapat dipakai tanpa error |
| PERF-08 | Koneksi putus/pulih | Putus LAN/API saat GET, upload, POST booking | UI memperlihatkan state tepat; tidak mengirim POST booking ganda |
| PERF-09 | Battery/sensor (Should jika PDR aktif) | Observasi sesi uji singkat pada Android | Tidak memaksakan background tracking, sensor berhenti saat tidak dipakai |
| UX-01 | Font scaling dan kontras | Uji ukuran teks Android diperbesar, light mode Must | Teks terbaca; tombol dapat disentuh; status tidak hanya warna |
| UX-02 | Penggunaan satu tangan | Uji alur penting pada perangkat demo | Navigasi utama, tombol QR, pilihan rute dan submit tidak tersembunyi |
| UX-03 | Konfirmasi tindakan penting | Cancel booking, publish map, reject report/closure | Dialog/konfirmasi jelas; tidak ada aksi destruktif tak disengaja |

Jika tim ingin menetapkan ambang angka internal (misalnya waktu respons target), dokumentasikan sebagai **QA target yang disepakati kemudian**, jangan mengubahnya secara diam-diam menjadi requirement sumber.

## 12. Entry/exit criteria, milestone, dan release gates

### 12.1 Entry criteria pengujian slice

- Requirement dan contoh kontrak JSON yang relevan telah disepakati; kode build/commit jelas.
- DB fixture/migration tersedia, data simulasi dapat dipulihkan.
- Android atau browser dapat mengakses endpoint API yang dipakai oleh slice.
- Tes bisa dijalankan tanpa data akun nyata dan tanpa menyebarkan secrets.

### 12.2 Gate harian mengikuti Development Roadmap

| Target tanggal | Gate QA/hasil yang harus tersedia |
|---|---|
| 22 Nov | Setup backend+Flutter; baseline migration/seeder, konfigurasi test dan API fixture |
| 23 Nov | Auth login/guest/role/session dan negative access awal |
| 24 Nov | Draft map editor/QR API dan fixture graf publik-vs-draft |
| 25 Nov | Dijkstra, cross-floor, QR invalid, outdoor fallback |
| 26 Nov | Room availability, recurring schedules, room status |
| 27 Nov | Konflik dosen/kelas/ruang dan concurrency MySQL dua klien |
| 28 Nov | Report photo/private access, admin transition, closure |
| 29 Nov | Demo integrasi tiga modul dengan Android + admin web |
| 30 Nov | Perbaikan regresi kasus Must, audit secrets dan UX inti |
| **1 Des** | **Feature freeze**; tidak menambahkan fitur baru tanpa kontrol perubahan |
| 2 Des | Retest/bug fixing, UI accessibility/error states |
| 3 Des | APK + hosting HTTPS jika tersedia, LAN fallback smoke |
| 4 Des | Final regression, dokumen actual results, latihan presentasi |
| **5 Des** | **Submission** hanya dengan status QA faktual |

### 12.3 Release acceptance gate

1. Semua `AT-001`–`AT-018` SRS mempunyai rekaman eksekusi **Pass** untuk klaim Must terpenuhi; kasus `Fail`/`Blocked` harus dipaparkan sebagai gap, bukan dianggap lolos.
2. Tidak ada bug `Critical`/`High` yang belum diselesaikan pada alur Must apabila rilis diklaim stabil; bila terpaksa diserahkan, ungkapkan keterbatasannya.
3. Reservasi atomik **terbukti pada MySQL** melalui test paralel; foto privat/ownership/admin role terbukti lewat negative test.
4. QR/manual dan Dijkstra dapat berjalan tanpa PDR; gedung draft tidak bocor; label simulasi tampil.
5. APK target bisa diinstal; website admin dan backend bisa diakses lewat lingkungan demo; LAN fallback teruji.
6. Test evidence, bug log, known limitations, versi APK/commit/seeder dan README sesuai kondisi implementasi.
7. Should/Could hanya dievaluasi jika masuk build; fitur ditunda diberi status `Deferred` dengan alasan tanpa mengubah requirement final.

---

## 13. Template eksekusi dan evidence

### 13.1 Test execution record — duplikasi untuk tiap kasus

```markdown
#### Execution Record — TC-RES-009
- Build/commit: <isi saat eksekusi>
- Tanggal/jam (WIB): <isi saat eksekusi>
- Tester: <D1/D2>
- Environment: <Android/Browser/Laravel/MySQL, alamat demo disamarkan bila perlu>
- Fixture: <ROOM_A; STU_A; STU_B; kondisi sebelum test>
- Steps executed: <urutan langkah aktual>
- Expected result: Tepat satu reservasi confirmed pada slot overlap
- Actual result: <belum ada; isi setelah eksekusi>
- Status: Not Run
- Evidence: <path screenshot/log query anonim, belum ada>
- Bug ID: <jika Fail>
- Notes: <jika ada>
```

### 13.2 Test run summary

| Run ID | Date | Build commit | Env | Total planned | Pass | Fail | Blocked | Deferred | Not Run | Owner |
|---|---|---|---|---:|---:|---:|---:|---:|---:|---|
| RUN-001 | *Belum dijalankan* | — | — | — | 0 | 0 | 0 | 0 | — | — |

Rumus contoh: `executed = Pass + Fail + Blocked`; `pass rate (executed) = Pass / (Pass + Fail)` jika denominator > 0, **bukan** 100% saat semua belum diuji. Deferred dilaporkan terpisah dan tidak menaikkan kelulusan Must.

### 13.3 Evidence naming dan penyimpanan

```text
qa/
  results/           # result log tanpa token/password
  screenshots/       # potongan UI anonim, redaksi data privat
  api/               # sample JSON response sanitized
  db/                # query hasil assertion dengan identitas dummy
  releases/          # laporan smoke APK dan website
```

Bukti disimpan pada folder terbatas bila memuat informasi sensitif; jangan commit `.env`, token asli, foto privat, atau backup DB yang belum disanitasi ke repository publik.

## 14. Template bug report dan retest

```markdown
### BUG-XXX — <judul singkat>
- Severity: Critical | High | Medium | Low
- Priority: P0 | P1 | P2 | P3
- Status: Open | In Progress | Ready for Retest | Resolved | Reopened
- Related test: TC-...
- Related requirement: FR-... / NFR-... / API §...
- Build/commit: ...
- Environment/device: ...
- Preconditions: ...
- Steps to reproduce:
  1. ...
  2. ...
- Expected: ...
- Actual: ...
- Reproduction frequency: ... / ...
- Evidence (sanitized): ...
- Root cause (setelah investigasi): ...
- Fix commit / PR: ...
- Retest result / tester / date: Not Run / ... / ...
```

**Aturan bug lifecycle:** bug hanya `Resolved` setelah retest pada commit yang memperbaiki; regresi sekitar modul yang berubah wajib dijalankan. Jangan menutup issue hanya karena AI mengatakan patch seharusnya berhasil.

## 15. Release acceptance checklist

**Seluruh kotak awalnya kosong.** Isi hanya setelah pengujian pada build rilis dan evidence tersedia.

### Functional & integration
- [ ] Guest membuka peta/QR publik dan tidak memperoleh akses akademik privat (`TC-AUTH-001/002`).
- [ ] Login NIM/NIP, logout, session admin, dan pemeriksaan owner/role lulus (`TC-AUTH-003`–`008`).
- [ ] Denah simulasi dua lantai, QR/manual, Dijkstra, edge satu arah, no-route dan cross-floor lulus (`TC-NAV-*`).
- [ ] Gedung draft tidak terlihat publik; validasi graf dan publish telah diuji (`TC-NAV-016/017`).
- [ ] Room Finder/availability benar untuk recurring/exception/closure (`TC-ROOM-*`).
- [ ] Reservasi atomik pada MySQL terbukti dua request paralel (`TC-RES-009/010/011`).
- [ ] Booking owner cancel dan retry-timeout aman (`TC-RES-012/013/014`).
- [ ] Laporan satu foto wajib, area umum, status lifecycle dan akses foto privat lulus (`TC-REP-*`).
- [ ] Report verified → closure admin → room unavailable → booking baru ditolak (`TC-INT-001`).

### Security, quality & deployment
- [ ] Tidak ada secrets pada repository dan log; autentikasi, CSRF, validasi upload lulus.
- [ ] Loading, empty, invalid input, error jaringan dan konfirmasi penting diuji.
- [ ] UI Indigo/Manrope konsisten dan denah dummy diberi label simulasi.
- [ ] Tidak ada crash pada perjalanan demo Android dan dashboard Laravel.
- [ ] APK dapat diinstal serta membuka API; fallback LAN telah diuji.
- [ ] Hosting online menggunakan HTTPS jika berhasil; jika belum, status preferred dan fallback dilaporkan jujur.
- [ ] QA matrix dan bug log diisi hasil aktual, bukan asumsi.
- [ ] Semua `AT-001`–`AT-018` tercakup dengan evidence atau gap eksplisit.
- [ ] Dokumentasi, seed, source dan versi build sesuai artefak yang diserahkan.

**Keputusan akhir release:** `Accepted / Accepted with documented limitations / Not accepted` — ditetapkan reviewer **setelah** eksekusi, tidak diisi dalam versi perencanaan.

## 16. Traceability, risiko, dan keputusan terbuka

### 16.1 Keterlacakan utama

| SRS acceptance | Area test terkait | Scope |
|---|---|---|
| `AT-001`–`AT-002` | `TC-AUTH-001`–`009` | Guest, login, role, logout |
| `AT-003`–`AT-007` | `TC-NAV-001`–`019` | Outdoor, graph, QR, Dijkstra, publish |
| `AT-008` | `TC-ROOM-001`–`005` | Room Finder dan availability |
| `AT-009`–`AT-012` | `TC-RES-001`–`015` | Booking, concurrency, cancel |
| `AT-013`–`AT-017` | `TC-REP-001`–`014`, `TC-ADM-003` | Reporting, privacy, admin closure, upload |
| `AT-018` | `TC-ADM-001`–`002`, `TC-INT-001`–`003` | E2E MVP, admin, APK |
| `AT-019`–`AT-022` | `TC-SH-001`–`009` | Should jika ada |
| `AT-023` | `TC-CO-001`–`007`, `TC-PD-001`–`002` | Could/Pending jika ada |

Matriks langkah per kasus pada §5–§6 memuat rujukan `FR`, `NFR`, `BRU`, `AT`, `AD`, atau bagian API yang relevan. **Ketercakupan requirement bukan hasil kelulusan uji**; satu FR dapat diuji oleh beberapa kasus, dan satu kasus bisa menguji beberapa FR.

### 16.2 Risiko dan mitigasi

| Risiko | Dampak pada QA | Mitigasi |
|---|---|---|
| Backend/mobile belum terintegrasi pada milestone | Test E2E blocked | Mock fixtures sementara; segera uji dengan API nyata sebelum diklaim Pass |
| Perangkat fisik/sensor tidak tersedia | GPS/QR/PDR tidak dapat diverifikasi secara realistis | Uji emulator untuk logic, tandai device-specific Blocked dan cari perangkat untuk demo |
| PDR drift tinggi | Demo posisi tidak stabil | PDR Should, label estimasi; fallback QR/manual |
| DB locking diuji hanya sequential/SQLite | Double booking lolos test palsu | Dua koneksi dan DB MySQL/InnoDB test |
| Upload privat salah konfigurasi saat deploy | Kebocoran foto | Security negative test di hosting dan LAN; tidak publish sebelum lulus |
| Seed salah/inkonsisten | Test false negative | Seeder deterministik, checksum fixture/snapshot |
| Provider routing/tile tidak tersedia | Outdoor tidak bisa memberi arah | Fallback jelas; jangan tampilkan rute palsu |
| Scope creep | Must tidak selesai | Feature freeze 1 Des; tunda Should/Could berdasarkan MoSCoW |
| Uji hanya happy path | Error kritis di demo | Prioritaskan negative/privacy/concurrency dari §5 |

### 16.3 Keputusan terbuka yang bukan ditetapkan oleh testing

- Parameter numerik batas reservasi (jumlah/durasi/horizon), jam operasional, granularitas dan buffer; skenario uji menggunakan policy fixture yang **dicatat**.
- Kebijakan ukuran/MIME/jumlah foto, rate limit, page size default, serta ambang retry/polling dan timeouts final.
- Provider rute outdoor/izin atribusi tile dan endpoint terkait; harus dikonfirmasi sebelum mengklaim outdoor routing berjalan.
- Penanganan booking confirmed yang terdampak jadwal atau closure: tidak boleh auto-cancel tanpa persetujuan.
- Mekanisme QR printable token/rotasi, idempotency key (opsional) dan konfigurasi MySQL locking akhir.
- Perangkat Android/API min SDK, alamat hosting/SSL, font/warna final dan keputusan implementasi Should/Could.

### 16.4 Pengendalian perubahan

Jika hasil coding berbeda dari SRS/API/ERD, buka issue perubahan → jelaskan konsekuensi → sepakati update sumber → perbarui testcase terkait. Jangan memodifikasi expected result untuk menyesuaikan bug tanpa revisi requirement yang sah.

## 17. Panduan eksekusi bagi developer dan AI coding tools

1. **Baca dokumen sumber:** SRS untuk FR/NFR/AT; API Specification untuk endpoint/DTO/status; ERD untuk kolom/constraint; Activity Diagram untuk cabang; Roadmap untuk milestone.
2. Pilih satu vertical slice Must dan daftar test case ID yang relevan. AI boleh membuat skeleton test, namun **tidak** boleh menandai Pass tanpa eksekusi nyata.
3. Developer 2 menangani Laravel/API/DB feature tests; developer 1 menangani Flutter unit/widget/manual; pengujian lintas kepemilikan dilakukan bersama.
4. Jangan memperkenalkan framework baru atau penyimpanan data lain hanya demi automation. Prioritaskan test otomatis untuk auth, transaction/concurrency dan ownership, sementara UX diverifikasi manual.
5. Semua output pengujian menyimpan environment, commit, actual result, evidence dan status; jangan mengarang angka waktu respons, coverage, atau jumlah defect.
6. Pada akhir hari, laporkan `Pass / Fail / Blocked / Deferred / Not Run` per requirement dengan alasan dan link bug yang aman.

## 18. Riwayat versi

| Versi | Tanggal | Perubahan | Status |
|---|---|---|---|
| 1.0 | 21 November 2026 | Dokumen rencana pengujian awal berdasarkan sumber final UniPath, test cases, acceptance, template eksekusi, bug log, release checklist | Test design only / Not Run |

---

**Penegasan:** dokumen ini tidak menyatakan source code, API, database, APK, deployment, atau test cases telah dijalankan. Setiap keberhasilan harus dibuktikan setelah implementasi.
