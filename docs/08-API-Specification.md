# UniPath — REST API Specification v1.0

**Produk:** UniPath — Smart Campus Assistant  
**Dokumen:** API Specification / Kontrak integrasi Flutter–Laravel  
**Versi:** 1.0 (rancangan implementasi)  
**Tanggal:** 21 November 2026  
**Status:** Siap menjadi acuan pengembangan; endpoint belum diklaim sudah diimplementasikan  
**Sumber kebenaran:** Requirement Baseline v1.0 → BRD v1.0 → PRD v1.0 → SRS v1.0 → System Architecture v1.0 → ERD & Data Dictionary v1.0 → Use Case v1.0 → Activity Diagram v1.0.

> **Aturan pembacaan:** Endpoint, DTO, nama field, kode kesalahan, dan default teknis di dokumen ini adalah **rancangan kontrak API v1.0** agar dua developer bisa bekerja paralel. Ini bukan perubahan Product Scope. Jika bertentangan dengan aturan bisnis pada sumber acuan, aturan bisnis tersebut lebih tinggi. Parameter yang belum dikonfirmasi pengguna dicatat dalam *Open Decisions* dan tidak boleh diperlakukan sebagai nilai produksi final. Kebutuhan Should/Could hanya diaktifkan jika modulnya benar-benar dikerjakan.

## Daftar isi

1. [Tujuan, batas, dan arsitektur](#1-tujuan-batas-dan-arsitektur)
2. [Konvensi HTTP, JSON, waktu, dan ID](#2-konvensi-http-json-waktu-dan-id)
3. [Autentikasi, otorisasi, dan privasi](#3-autentikasi-otorisasi-dan-privasi)
4. [Matriks endpoint dan prioritas](#4-matriks-endpoint-dan-prioritas)
5. [DTO inti dan struktur payload](#5-dto-inti-dan-struktur-payload)
6. [Auth & profil dasar](#6-auth--profil-dasar)
7. [Navigasi publik, gedung, graf, QR](#7-navigasi-publik-gedung-graf-qr)
8. [Room Finder, jadwal, dan availability](#8-room-finder-jadwal-dan-availability)
9. [Reservasi atomik dan pembatalan](#9-reservasi-atomik-dan-pembatalan)
10. [Pelaporan fasilitas dan media privat](#10-pelaporan-fasilitas-dan-media-privat)
11. [REST admin dan publikasi peta](#11-rest-admin-dan-publikasi-peta)
12. [Should/Could: endpoint bersyarat](#12-shouldcould-endpoint-bersyarat)
13. [Validation Rules](#13-validation-rules)
14. [Error Handling dan kode HTTP](#14-error-handling-dan-kode-http)
15. [Pagination, filter, cache, dan sinkronisasi](#15-pagination-filter-cache-dan-sinkronisasi)
16. [Kontrak parallel development](#16-kontrak-parallel-development)
17. [Acceptance Testing dan traceability](#17-acceptance-testing-dan-traceability)
18. [Open decisions, risiko, dan perubahan kontrak](#18-open-decisions-risiko-dan-perubahan-kontrak)
19. [Riwayat versi](#19-riwayat-versi)

---

## 1. Tujuan, batas, dan arsitektur

Dokumen mendefinisikan kontrak komunikasi **Flutter Android** dengan **Laravel 13 (REST JSON)** serta permukaan administrasi yang dipakai **website Blade + session**. Backend tetap satu **modular monolith** dengan MySQL `unipath_db`, Laravel Storage lokal, dan konfigurasi deployment lokal/online. Tidak dibangun GraphQL, microservices, WebSocket, FCM, atau integrasi sistem akademik kampus pada MVP.

| Sistem | Tanggung jawab | Batas kepercayaan |
|---|---|---|
| Flutter | UI, GPS, sensor/PDR eksperimen, pemindaian QR, render denah, Dijkstra, cache sesi, state Riverpod | Tidak menentukan kebenaran booking atau izin mengakses laporan |
| REST API Laravel | Validasi request, login/token, role/ownership, pembacaan data publik terbit, reservasi atomik, laporan, DTO | Satu sumber kebenaran data bisnis |
| Website Blade admin | CRUD akademik, jadwal, gedung/graf, room policy, laporan, dashboard | Session+CSRF, hanya admin |
| MySQL | Relasi, indeks, transaksi dan row locks | Waktu kejadian UTC; waktu jadwal mingguan WIB |
| Laravel private storage | Foto bukti laporan dan file privat lain | Jangan membuat direct public URL |

**Kebijakan guest:** hanya navigasi, pencarian **lokasi** publik, QR checkpoint, dan informasi gedung yang telah diterbitkan. Endpoint detail jadwal, availability, laporan, reservasi, dan data akademik wajib diautentikasi. API publik tidak mengungkap gedung draft, data akun, foto bukti, dan riwayat pribadi.

**Diagram batas integrasi:**

```mermaid
flowchart LR
  F[Flutter Android] -->|HTTPS /api/v1 JSON + Bearer| API[Laravel API]
  B[Blade Admin] -->|HTTPS session + CSRF| ADM[Laravel Web Routes]
  API --> D[(MySQL unipath_db)]
  ADM --> D
  API --> P[(Private File Storage)]
  ADM --> P
  F -->|Dijkstra / GPS / QR / PDR lokal| N[Navigation Engine on Device]
```

> Diagram menunjukkan alur tanggung jawab, bukan bahwa implementasi sudah berjalan. Denah dan data graf publik diperoleh lewat API; rute indoor dihitung Flutter tanpa mengirim riwayat koordinat GPS/PDR ke server.

## 2. Konvensi HTTP, JSON, waktu, dan ID

| Aspek | Kontrak v1.0 |
|---|---|
| Prefix mobile | `/api/v1` |
| Format respons | `application/json; charset=utf-8` |
| Permintaan JSON | `Content-Type: application/json` dan `Accept: application/json` |
| Upload | `multipart/form-data` |
| Autentikasi API | `Authorization: Bearer <token>` (Sanctum personal access token), kecuali endpoint publik |
| Admin web | Session Laravel + CSRF; web form boleh Blade/POST/PATCH/DELETE; **tidak** menggunakan bearer token mobile |
| Penamaan | Field `snake_case`, enum berupa string, resources plural |
| Primary key | `BIGINT UNSIGNED` pada DB; representasi JSON **string desimal** agar aman bagi berbagai klien; query path menerima string ID numerik |
| Waktu kejadian | ISO 8601 UTC, misalnya `2026-11-25T03:00:00Z` |
| Hari dan jam recurring | `day_of_week` 1–7 (Senin–Minggu), `start_time`/`end_time` `HH:mm:ss`, `timezone: Asia/Jakarta` |
| Tanggal operasi jadwal | `YYYY-MM-DD` sebagai kalender lokal `Asia/Jakarta` |
| Null | Nilai JSON `null` hanya bila field nullable; field yang tidak tersedia menurut role lebih baik **dihilangkan** |
| Pagination | Query `page` dan `per_page`; rincian §15 |
| Versi graf | `graph_version` pada respons gedung/graf; invalidasi cache bila berubah |

### 2.1 Envelope sukses

**Objek tunggal:**

```json
{
  "success": true,
  "message": "Berhasil.",
  "data": { "id": "12", "name": "Laboratorium A" }
}
```

**Daftar dipaginasi:**

```json
{
  "success": true,
  "message": "Data berhasil diambil.",
  "data": [{ "id": "12", "name": "Laboratorium A" }],
  "meta": { "current_page": 1, "per_page": 20, "total": 1, "last_page": 1 },
  "links": { "next": null, "prev": null }
}
```

**Aksi tanpa body:** `204 No Content` hanya bila klien tidak perlu pesan; untuk tindakan penting UniPath (cancel, publish, transisi) gunakan `200` dengan status terbaru agar UI bisa langsung memperbarui state.

### 2.2 Envelope gagal (format tetap)

```json
{
  "success": false,
  "message": "Slot ruangan tidak tersedia untuk waktu tersebut.",
  "code": "RESERVATION_CONFLICT",
  "errors": {},
  "request_id": "req_demo_001"
}
```

- `code`: string stabil untuk logika Flutter; `message`: aman ditampilkan, dapat dilokalkan UI.
- `errors`: peta field ke array pesan pada `422`, `{}` untuk konflik non-field.
- `request_id`: ID korelasi untuk debugging; **opsional**, bukan ID akun/token; tidak membuka stack trace/SQL.
- Jangan gunakan `200` untuk error bisnis; jangan kirim `success: true` sebelum transaksi commit.

### 2.3 Date/time dan konflik interval

- Flutter mengirim `starts_at`/`ends_at` UTC untuk **reservasi tanggal tertentu**. UI menerima dan mengonversi waktu WIB untuk input/tampilan.
- Data `class_schedules` selalu berupa jadwal lokal mingguan, dengan periode akademik dan `schedule_exceptions`. Backend mengubah occurrence mingguan menjadi interval konkret UTC untuk tanggal permintaan.
- Bentrok: `existing_start < requested_end AND existing_end > requested_start`. Menyentuh batas tidak bentrok bila `buffer_minutes=0`; jika admin menetapkan buffer, server menggunakannya secara konsisten.
- Waktu/kapasitas/kebijakan **divalidasi ulang** pada POST meskipun GET availability sebelumnya menampilkan slot tersedia.

## 3. Autentikasi, otorisasi, dan privasi

### 3.1 Role dan login

| Role | Kredensial | Akses |
|---|---|---|
| `guest` | Tanpa akun/token | Informasi lokasi publik, navigasi, QR publik |
| `student` | NIM + password via `users.login_id` | Room Finder, jadwal, booking milik sendiri, laporan milik sendiri |
| `lecturer` | NIP + password via `users.login_id` | Hak akademik yang relevan dan fitur seperti mahasiswa |
| `admin` | Website Laravel session | Pengelolaan data dan operasi admin |

Mahasiswa baru tetap `student`; petugas sarpras dirangkap `admin`; tidak ada endpoint registrasi publik. Data awal dibuat dengan seeder. Web admin **tidak perlu** endpoint mobile-token `admin/login`.

### 3.2 Aturan autentikasi Laravel Sanctum

1. `POST /auth/login` menerima `login_id` dan `password`, bukan registrasi; backend memilih akun student/lecturer aktif; role admin ditolak pada jalur mobile.
2. Password diverifikasi dengan hash Laravel; respons gagal tidak mengungkap apakah NIM/NIP ada.
3. Token disimpan menggunakan `flutter_secure_storage`, tidak dicetak pada log, crash report, screenshot debug, maupun query string.
4. `POST /auth/logout` mencabut token saat ini. Token yang kedaluwarsa, sudah dicabut, atau terhubung ke akun nonaktif maupun terhapus ditolak. Setiap permintaan memakai peran akun saat itu. Token mobile baru berlaku 43.200 menit dari penerbitan secara bawaan (`UNIPATH_MOBILE_TOKEN_TTL_MINUTES`). Token lama tanpa tanggal kedaluwarsa tetap berlaku sesuai status akun dan pencabutan. Operator dapat menetapkan batas umur token lama dari tanggal penerbitan melalui `UNIPATH_MOBILE_LEGACY_TOKEN_TTL_MINUTES` setelah merencanakan transisi akun.
5. Login API memakai dua batas independen per menit. Batas bawaan 5 untuk identitas yang dinormalisasi dan 20 untuk IP (`UNIPATH_AUTH_LOGIN_ATTEMPTS_PER_MINUTE` dan `UNIPATH_AUTH_LOGIN_IP_ATTEMPTS_PER_MINUTE`). Pelampauan salah satu batas menghasilkan HTTP 429 dengan `Retry-After`. Konfigurasikan proxy tepercaya hanya untuk alamat proxy yang dikelola dan gunakan cache limiter bersama jika ada beberapa instans aplikasi.
6. Setiap request ber-token melakukan `auth:sanctum` **dan** pemeriksaan role, ownership, status objek, serta kontrol akses field.
7. Layanan admin pada route web harus memakai middleware auth/session/CSRF + authorization. Jangan memberi role admin akses semata-mata karena UI Flutter mengirim string `admin`.

### 3.3 Matriks hak akses resource

Keterangan: `R` baca, `C` buat, `U` ubah, `X` batalkan/transisi, `—` tidak boleh, `Own` hanya objek milik sendiri; akses admin via **Web** kecuali API eksplisit bertanda Admin di §11.

| Resource / tindakan | Guest | Student | Lecturer | Admin web |
|---|:---:|:---:|:---:|:---:|
| Gedung terbit, denah, graf, QR publik | R | R | R | R/C/U/publish |
| Pencarian lokasi publik | R | R | R | R |
| Jadwal ruang rinci / availability | — | R | R | R/C/U |
| Jadwal akademik pribadi (Should) | — | Own | Own | R/C/U |
| Reservasi buat | — | C | C | Atur/batalkan, bukan booking atas nama user pada MVP |
| Reservasi baca/batalkan | — | Own/X | Own/X | R/X semua |
| Kondisi fasilitas ringkasan | — | R | R | R/U |
| Laporan foto awal / lihat riwayat | — | C/Own | C/Own | R/U semua |
| Identitas pelapor dan foto bukti | — | Own | Own | R semua |
| Status/urgensi/closure | — | — | — | U/X |
| Dukung laporan duplikat (Should) | — | C | C | Kelola |
| Notifications (Should) | — | Own | Own | Kelola sumber event |
| Analytics (Should) | — | — | — | R |
| Master data, audit, export | — | — | — | Admin saja |

**Catatan privasi:** endpoint ringkasan kerusakan bagi pengguna login tidak pernah memuat `reporter_user_id`, identitas, lokasi file, atau bukti foto privat. Konten QR untuk tamu tidak mengungkap availability/jadwal.

## 4. Matriks endpoint dan prioritas

`Must` = kontrak wajib MVP. `Should`/`Could` = **bersyarat**, jangan mengaktifkan UI bila backend belum ada. `Pending` = prioritas belum dikunci menurut PRD/SRS. Semua path pada tabel diawali `/api/v1` kecuali route web admin `/admin`.

### 4.1 Public & mobile Must

| Method | Path | Akses | Fungsi | Rujukan |
|---|---|---|---|---|
| POST | `/auth/login` | Guest student/lecturer | Login token | FR-001–007 |
| POST | `/auth/logout` | Auth | Revoke token sendiri | FR-001–007 |
| GET | `/auth/me` | Auth | Identitas dan role token | FR-001–007 |
| GET | `/buildings` | Public | Daftar gedung terbit | FR-008–021 |
| GET | `/buildings/{building_id}` | Public | Gedung publik & lantai | FR-008–021 |
| GET | `/buildings/{building_id}/graph` | Public | Denah metadata, nodes, edges dan room destinations | FR-013–021 |
| GET | `/locations/search` | Public | Cari gedung/ruangan/lokasi publik | FR-008 |
| GET | `/qr/{code}` | Public | Resolusi token QR publik ke checkpoint | FR-017–019 |
| GET | `/rooms` | Auth akademik | Daftar ruang + filter | FR-022–025 |
| GET | `/rooms/{room_id}` | Auth akademik | Detail room, fasilitas ringkas | FR-022–025 |
| GET | `/rooms/{room_id}/schedule` | Auth akademik | Jadwal occurrence/tanggal | FR-022–025 |
| GET | `/rooms/{room_id}/availability` | Auth akademik | Ketersediaan slot waktu | FR-022–035 |
| GET | `/reservations` | Auth akademik | Riwayat milik sendiri | FR-033 |
| POST | `/reservations` | Auth akademik | Reservasi atomik | FR-026–032 |
| GET | `/reservations/{reservation_id}` | Owner | Detail milik sendiri | FR-033 |
| POST | `/reservations/{reservation_id}/cancel` | Owner | Batalkan reservasi | FR-034–035 |
| GET | `/report-categories` | Auth akademik | Kategori aktif | FR-036–041 |
| POST | `/reports` | Auth akademik | Laporan + minimal 1 foto | FR-036–041 |
| GET | `/reports` | Auth akademik | Riwayat laporan milik sendiri | FR-039 |
| GET | `/reports/{report_id}` | Owner | Detail/status/media milik sendiri | FR-039–041 |
| GET | `/reports/{report_id}/attachments/{attachment_id}` | Owner | Stream media privat yang diotorisasi | FR-061 |
| GET | `/facility-conditions` | Auth akademik | Ringkasan kondisi/penutupan tanpa PII | FR-040, FR-047 |

**Keputusan route:** `/reports` untuk mahasiswa/dosen hanya milik sendiri; ringkasan laporan lain **bukan** endpoint detail publik. `/facility-conditions` memisahkan DTO aman untuk dilihat sivitas akademika.

### 4.2 Admin via Laravel web (Must)

Route `/admin/...` di bawah menggunakan **session+CSRF**. Aksi HTML/Blade boleh mengembalikan redirect+flash alih-alih JSON. Bila dipakai AJAX oleh admin, handler harus mengembalikan envelope yang sama dan memeriksa session serta CSRF. Tidak memaksa pembuatan admin REST API kedua.

| Route kelompok | Operasi yang diperlukan | Status |
|---|---|---|
| `/admin/login`, `/admin/logout` | Session login/logout admin | Must |
| `/admin/dashboard` | Statistik inti | Must |
| `/admin/users`, `/admin/study-programs`, `/admin/classes`, `/admin/lecturers`, `/admin/subjects`, `/admin/academic-periods` | CRUD data seeder/master (penghapusan dibatasi relasi) | Must |
| `/admin/buildings`, `/admin/buildings/{id}/floors`, `/admin/floors/{id}/rooms` | Kelola gedung, lantai, denah, ruangan | Must |
| `/admin/floors/{id}/nodes`, `/admin/edges`, `/admin/qr-checkpoints` | Klik-node, edge, QR, validasi referensi | Must |
| `/admin/buildings/{id}/validate`, `/admin/buildings/{id}/publish` | Validasi dan terbitkan graf yang konsisten | Must |
| `/admin/room-policies`, `/admin/class-schedules`, `/admin/schedule-exceptions` | Kebijakan dan jadwal berulang | Must |
| `/admin/reservations`, `/admin/reservations/{id}/cancel`, `/admin/room-closures` | Kontrol booking/penutupan | Must |
| `/admin/facilities`, `/admin/report-categories`, `/admin/reports` | Inventaris, kategori, daftar laporan | Must |
| `/admin/reports/{id}/verify`, `.../reject`, `.../start-repair`, `.../complete` | Transisi laporan dan catatan | Must |

Route di atas **kelompok konseptual** website, bukan daftar lengkap kombinasi GET/POST/PATCH/DELETE di Laravel `web.php`. Untuk kolaborasi cukup sepakati URL halaman, method mutasi, dan DTO AJAX yang benar-benar digunakan; jangan membuat REST admin API terpisah bila tidak diperlukan.

### 4.3 Endpoint Should / Could / Pending

| Method | Path | Akses | Prioritas | Rujukan |
|---|---|---|---|---|
| GET | `/schedules/me` | Akademik | Should | FR-067 |
| GET | `/reservations/alternatives` | Akademik | Should | FR-066 |
| GET | `/notifications` | Akademik | Should | FR-070 |
| PATCH | `/notifications/{id}/read` | Owner | Should | FR-070 |
| POST | `/reports/{id}/supports` | Akademik | Should | FR-072 |
| GET | `/qr/{code}/context` | Public, role-filtered | Should | FR-069 |
| GET | `/admin/analytics` | Admin web | Should | FR-073 |
| GET | `/academic-events` | Auth akademik | Could | FR-074 |
| GET/POST/DELETE | `/favorites` | Akademik, owner | Could | FR-075 |
| GET | `/announcements` | Auth akademik | Could | FR-076 |
| GET/PATCH | `/profile` | Auth akademik, owner | Could | FR-077 |
| GET | `/campus-contacts`, `/help` | Sesuai publikasi | Could | FR-078 |
| POST | `/reports/{id}/feedback` | Owner | Could | FR-079 |
| GET | `/reports/{id}/messages` | Owner | Could | FR-080 |
| GET | `/admin/exports/{type}` | Admin web | Could | FR-081 |
| GET | `/admin/audit-logs` | Admin web | Could | FR-082 |
| GET | `/search` | Role filtered | Pending | FR-086 |
| GET | `/activities` | Owner | Pending | FR-087 |

**PDR, Dijkstra, map matching, dan Schedule-to-Route tidak memerlukan endpoint penghitung rute indoor.** Flutter memperoleh data graf/tujuan dari API publik; semua tracking berada pada perangkat. Konten bantuan dan preferensi tema/bahasa juga tidak membutuhkan endpoint baru bila dapat ditangani lokal.

## 5. DTO inti dan struktur payload

**DTO bukan representasi mentah Eloquent.** Seluruh respons dibuat lewat API Resources/Transformer eksplisit agar field privat tidak ikut terkirim akibat serialisasi relasi.

| DTO | Field minimum | Catatan |
|---|---|---|
| `UserSummary` | `id`, `role`, `name`, `login_id`, `program`, `class` | Hanya akun sendiri; `program`/`class` nullable sesuai role; tanpa hash |
| `BuildingPublic` | `id`, `code`, `name`, `description`, `latitude`, `longitude`, `graph_version`, `floors` | Hanya `published`; koordinat gedung contoh/simulasi diberi label |
| `FloorPublic` | `id`, `number`, `label`, `width_m`, `height_m`, `floorplan_url` | Denah hanya dari published; sumber URL terkontrol |
| `NodePublic` | `id`, `floor_id`, `room_id`, `name`, `type`, `x`, `y`, `active` | x/y normalized 0–1; tanpa internal edit metadata |
| `EdgePublic` | `id`, `source`, `target`, `distance_meters`, `connection_type`, `bidirectional`, `active` | Cross-floor melalui konektor yang valid |
| `RoomSummary` | `id`, `name`, `code`, `floor_id`, `type`, `capacity`, `operational_status` | `available` hanya bila query slot/tanggal jelas |
| `ScheduleOccurrence` | `id`, `date`, `starts_at`, `ends_at`, `room_id`, `subject`, `status` | Proyeksi recurring+exceptions; tanpa data pribadi pihak lain |
| `Reservation` | `id`, `room`, `purpose`, `starts_at`, `ends_at`, `participant_count`, `status` | Pemilik melihat tambahan data akademik terkait; tidak mengembalikan data pribadi pengguna lain |
| `ReportOwner` | `id`, `title`, `description`, `category`, `location`, `status`, `urgency`, `attachments`, `history` | Reporter sendiri; identitas miliknya tidak perlu disalin ke daftar publik |
| `FacilityCondition` | `location`, `category`, `condition`, `status_summary`, `is_restricted` | Tanpa `reporter_user_id`, foto bukti, nama, email, nomor kontak |

**Kebijakan penamaan DTO:** field model DB `node_type` dikirim menjadi `type` pada `NodePublic`; `x_normalized`→`x`, `y_normalized`→`y`. Perbedaan ini didokumentasikan agar Flutter **tidak** mengasumsikan JSON identik dengan kolom MySQL. Semua ID di JSON string.

## Asisten Kampus Android

Endpoint Standard memakai bearer token Sanctum dari login mobile. Akun mahasiswa aktif dapat mencari lokasi, agenda dan kandidat ruang. Akun dosen aktif dapat mencari lokasi dan agenda. Batas ruang di Asisten mengikuti kebijakan Asisten Web; endpoint ketersediaan kelas tersendiri tetap mempunyai aturan aksesnya sendiri.

| Endpoint | Kontrak |
| --- | --- |
| `POST /api/v1/assistant/ask` | Kirim `{"question":"Cari agenda 2026-12-18"}`. Pertanyaan yang dikenali lokal langsung diproses di Laravel. Maksimal 500 karakter. |
| `POST /api/v1/assistant/confirm` | Setelah respons `consent_required`, kirim `{"pending":"<token>","consent":true}` melalui tindakan eksplisit. Untuk menolak kirim `cancel:"1"` dengan token yang sama. Server mengambil pertanyaan dari konteks yang tertunda. |
| `DELETE /api/v1/assistant/conversation` | Hapus konteks dan batalkan izin yang tertunda untuk token ini. |

JSON `data` pada respons 200 berisi `kind` (`result`, `message`, atau `consent_required`), `message`, `source` (`local`, `provider_intent` atau null), `items` berisi judul, label dan detail, `notice`, serta `pending` bila diperlukan. Validasi pertanyaan atau klarifikasi yang dapat ditampilkan dalam chat memakai `message`. Sesi API tidak sah menerima 401, penolakan akses ruang 403, pembatasan 429 dan provider tidak tersedia 503.

Server menyimpan konteks sementara terenkripsi di cache selama sepuluh menit, terpisah menurut token dan dari sesi Web. Persetujuan eksternal bersifat sekali pakai dan kedaluwarsa dalam sepuluh menit. Klien tidak otomatis mengulang konfirmasi yang gagal. Permintaan ulang memerlukan pertanyaan dan persetujuan baru. Server memakai limiter dan kuota Asisten yang sama, memvalidasi maksud dan mengambil fakta dari data UniPath. Provider mendapat teks pertanyaan yang telah lolos pemeriksaan dan rujukan waktu, tanpa bearer token, riwayat percakapan atau hasil database. Kunci provider hanya berada di Laravel.

## 6. Auth & profil dasar

### 6.1 POST `/api/v1/auth/login` — Must

**Request:**

```json
{ "login_id": "24343045", "password": "<password_pengguna>" }
```

**Respons sukses `200`:**

```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "token_type": "Bearer",
    "access_token": "<TOKEN_ONLY_IN_REAL_RESPONSE>",
    "user": { "id": "2", "role": "student", "login_id": "24343045", "name": "Mahasiswa Demo", "program": "Informatika", "class": "IF-A" }
  }
}
```

Password di contoh **placeholder**; gunakan akun dummy dan hash password untuk demo. `access_token` hanya dikirim pada response login, bukan di endpoint lain. Kesalahan `401 INVALID_CREDENTIALS` atau `429 RATE_LIMITED`; role admin ditolak dengan pesan aman `403 MOBILE_LOGIN_FORBIDDEN`. Tidak mengembalikan status keberadaan user.

### 6.2 GET `/api/v1/auth/me` — Must

`Authorization: Bearer ...` → `200`:

```json
{
  "success": true,
  "message": "Profil aktif.",
  "data": { "id": "2", "role": "student", "login_id": "24343045", "name": "Mahasiswa Demo", "program": "Informatika", "class": "IF-A" }
}
```

`401 UNAUTHENTICATED` ketika token tidak valid. `login_id` dan data identitas hanya untuk akun pemilik.

### 6.3 POST `/api/v1/auth/logout` — Must

Token wajib. Revoke current token → `200` `{"success":true,"message":"Logout berhasil.","data":null}`. Bila token sudah dicabut → `401`. Klien menghapus token lokal meskipun koneksi bermasalah, lalu tidak mengakses private cached data tanpa login.

### 6.4 Profil lengkap — Could

`GET/PATCH /api/v1/profile` hanya pemilik. Field yang dapat diubah sendiri: `email`, `phone`, `avatar` (multipart), `password` (dengan `current_password`), dan preferensi UI jika diterapkan. `login_id`, `role`, `study_program`, `class` **bukan** field yang boleh ditulis pengguna. Implementasi detail hanya bila FR-077 diaktifkan.

## 7. Navigasi publik, gedung, graf, QR

### 7.1 GET `/api/v1/buildings` — Must

Query opsional `q`, `page`, `per_page`. Daftar gedung **hanya published**. Contoh `200`:

```json
{
  "success": true,
  "message": "Gedung tersedia.",
  "data": [{ "id": "1", "code": "FT-DEKANAT-LAMA", "name": "Gedung Dekanat Lama (Simulasi)", "latitude": -0.9001, "longitude": 100.3499, "graph_version": 1, "is_simulation": true }],
  "meta": { "current_page": 1, "per_page": 20, "total": 1, "last_page": 1 },
  "links": { "next": null, "prev": null }
}
```

Koordinat di atas **ilustratif**, bukan titik resmi/terverifikasi. Untuk seed jangan mengklaim rute atau gedung sebenarnya berdasarkan data contoh. `is_simulation` adalah label representasi agar UI tidak menyajikan data dummy sebagai kebenaran lapangan.

### 7.2 GET `/api/v1/buildings/{building_id}` — Must

```json
{
  "success": true,
  "message": "Detail gedung.",
  "data": {
    "id": "1", "name": "Gedung Dekanat Lama (Simulasi)", "status": "published", "graph_version": 1,
    "is_simulation": true,
    "floors": [
      { "id": "11", "number": 1, "label": "Lantai 1", "width_m": 36.0, "height_m": 20.0, "floorplan_url": "/api/v1/buildings/1/floors/11/floorplan" },
      { "id": "12", "number": 2, "label": "Lantai 2", "width_m": 36.0, "height_m": 20.0, "floorplan_url": "/api/v1/buildings/1/floors/12/floorplan" }
    ]
  }
}
```

**`GET /api/v1/buildings/{building_id}/floors/{floor_id}/floorplan`** — Must. Mengirim aset SVG/raster dari disk yang sesuai hanya jika bangunan dan lantai published (`200` binary dengan MIME benar, `404` bila draft/nonaktif). Endpoint ini sengaja eksplisit agar Flutter tidak menyusun URL dari `floorplan_path` internal. `floorplan_url` berupa path relatif pada host API yang sama; response binary menggunakan `Cache-Control: no-store` agar denah aktif tidak tertahan di cache setelah pembaruan metadata.

### 7.3 GET `/api/v1/buildings/{building_id}/graph` — Must

Satu graph seluruh lantai published, bukan hanya lantai terpilih, agar Dijkstra dapat melintasi lantai. Query opsional `?version=1` **tidak wajib**; gunakan `graph_version` respons untuk cache invalidation.

```json
{
  "success": true,
  "message": "Graf navigasi tersedia.",
  "data": {
    "building_id": "1", "graph_version": 3, "is_simulation": true,
    "floors": [
      { "id": "11", "number": 1, "label": "Lantai 1", "width_m": 36.0, "height_m": 20.0, "floorplan_url": "/api/v1/buildings/1/floors/11/floorplan" },
      { "id": "12", "number": 2, "label": "Lantai 2", "width_m": 36.0, "height_m": 20.0, "floorplan_url": "/api/v1/buildings/1/floors/12/floorplan" }
    ],
    "nodes": [
      { "id": "101", "floor_id": "11", "room_id": null, "name": "Pintu Masuk", "type": "entrance", "x": 0.10, "y": 0.50, "active": true },
      { "id": "102", "floor_id": "11", "room_id": "201", "name": "Lab A", "type": "room", "x": 0.38, "y": 0.50, "active": true },
      { "id": "103", "floor_id": "11", "room_id": null, "name": "Tangga L1", "type": "stairs", "x": 0.80, "y": 0.50, "active": true },
      { "id": "104", "floor_id": "12", "room_id": null, "name": "Tangga L2", "type": "stairs", "x": 0.80, "y": 0.50, "active": true }
    ],
    "edges": [
      { "id": "301", "source": "101", "target": "102", "distance_meters": 10.0, "connection_type": "corridor", "bidirectional": true, "active": true },
      { "id": "302", "source": "102", "target": "103", "distance_meters": 15.0, "connection_type": "corridor", "bidirectional": true, "active": true },
      { "id": "303", "source": "103", "target": "104", "distance_meters": 6.0, "connection_type": "stairs", "bidirectional": true, "active": true }
    ],
    "destinations": [{ "room_id": "201", "node_id": "102", "code": "FTK-002", "label": "Laboratorium Komputer", "floor_id": "11" }]
  }
}
```

**Invarian:** `x,y ∈ [0,1]`; `distance_meters > 0`; `source/target` mengacu nodes yang ada dan aktif; edge lintas lantai harus mewakili tangga/lift; jangan menggabungkan koridor dua lantai tanpa konektor. Jika graph tidak published → `404 GRAPH_NOT_PUBLISHED`. Jika graf published tidak dapat dipakai (kesalahan integritas yang lolos) → `503 GRAPH_UNAVAILABLE` dan server log, **bukan** mengirim graf parsial tanpa penjelasan. Saat Dijkstra tidak menemukan rute meskipun graf valid, itu **state navigasi di Flutter**, bukan otomatis HTTP 500.

### 7.4 GET `/api/v1/locations/search?q=lab&limit=10` — Must

- Guest hanya objek lokasi terbit (gedung, ruangan yang dapat dituju, area umum); tidak ada jadwal/availability.
- `q` trim dan minimum panjang diset di validator API; hasil tidak menyertakan PII.

```json
{
  "success": true,
  "message": "Hasil pencarian lokasi.",
  "data": [{ "type": "room", "id": "201", "code": "FTK-002", "name": "Laboratorium Komputer", "building_id": "1", "floor_id": "11", "destination_node_id": "102" }]
}
```

Hasil dibatasi `limit` agar respons pencarian ringkas; paginasi umum tidak diperlukan untuk autocomplete kecil.
Hasil lokasi room menyertakan `code` dan `name` langsung dari metadata ruang. Pada graph, destination juga menyertakan `code` dan `label` (nama ruang), sehingga klien tidak memetakan kode/nama fixture secara hardcoded.

### 7.5 GET `/api/v1/qr/{code}` — Must

`code` adalah **token QR acak yang dicetak** (bukan ID node dan bukan kredensial). Backend melakukan SHA-256 token dan mencari `qr_checkpoints.code_hash`, lalu memeriksa apakah checkpoint/node/gedung masih aktif dan published.

```json
{
  "success": true,
  "message": "Checkpoint dikenali.",
  "data": { "checkpoint_id": "501", "node_id": "103", "floor_id": "11", "building_id": "1", "label": "Tangga Lantai 1", "graph_version": 3, "is_simulation": true }
}
```

`404 QR_NOT_FOUND` untuk token tidak ada, tidak aktif atau berada pada gedung draft. **Jangan** mengembalikan `code_hash`, token lain, atau informasi reservasi kepada guest. Klien **tidak** membatalkan posisi sebelumnya saat QR gagal. Admin menghasilkan QR pada web; isi QR dapat berupa token yang scanner kirim ke endpoint ini. QR kontekstual tambahan hanya Should.

### 7.6 Batas navigasi tanpa endpoint tambahan

- `start_node_id` dan `destination_node_id` dipilih Flutter dari graph dan hasil QR/manual; Dijkstra berjalan **di perangkat**.
- GPS outdoor memakai izin perangkat; OpenStreetMap/Flutter Map untuk tile. **OpenStreetMap bukan layanan rute outdoor**; penyedia routing eksternal tetap keputusan terbuka, jangan invent endpoint routing milik UniPath.
- PDR, map matching dan rerouting (Should) dilakukan lokal; jangan POST riwayat langkah/heading/koordinat ke API.

## 8. Room Finder, jadwal, dan availability

Akses: student/lecturer. Admin menggunakan web. API tidak menyatakan okupansi aktual: `available` berarti **tersedia menurut jadwal, reservasi dan status operasional**, bukan gedung/ruangan benar-benar kosong secara fisik.

### 8.1 GET `/api/v1/rooms` — Must

Filter kandidat: `building_id`, `floor_id`, `room_type`, `q`, `page`, `per_page`. Hanya ruangan aktif pada gedung published untuk mobile; referensi `destination_node_id` bila tersedia. Tidak menyertakan jadwal akademik pribadi pengguna lain.

```json
{
  "success": true,
  "message": "Daftar ruangan.",
  "data": [{ "id": "201", "code": "LAB-A", "name": "Laboratorium A", "floor_id": "11", "room_type": "laboratory", "capacity": 30, "operational_status": "open", "destination_node_id": "102", "reservable": true }],
  "meta": { "current_page": 1, "per_page": 20, "total": 1, "last_page": 1 },
  "links": { "next": null, "prev": null }
}
```

`reservable` berarti policy dasar mengizinkan jenis ruangan; **bukan jaminan slot**.

### 8.2 GET `/api/v1/rooms/{room_id}` — Must

```json
{
  "success": true,
  "message": "Detail ruangan.",
  "data": {
    "id": "201", "name": "Laboratorium A", "code": "LAB-A", "room_type": "laboratory", "floor_id": "11", "building_id": "1", "capacity": 30,
    "operational_status": "open", "destination_node_id": "102", "reservable": true,
    "facilities": [{ "name": "Proyektor", "condition_status": "good" }],
    "condition_summary": "Tidak ada pembatasan aktif yang diketahui."
  }
}
```

### 8.3 GET `/api/v1/rooms/{room_id}/schedule?date=2026-11-25` — Must

Memproyeksikan `class_schedules` mingguan dan `schedule_exceptions` pada tanggal lokal WIB yang diminta. DTO tidak memuat NIM, email, nomor telepon, atau reservasi privat pihak lain.

```json
{
  "success": true,
  "message": "Jadwal ruangan.",
  "data": {
    "room_id": "201", "date": "2026-11-25", "timezone": "Asia/Jakarta",
    "occurrences": [{ "schedule_id": "81", "subject": "Pemrograman Web", "starts_at": "2026-11-25T03:00:00Z", "ends_at": "2026-11-25T04:40:00Z", "status": "scheduled" }]
  }
}
```

### 8.4 GET `/api/v1/rooms/{room_id}/availability?starts_at=...&ends_at=...&participant_count=...&purpose=...` — Must

Parameter `starts_at`,`ends_at` wajib (URL-encoded ISO 8601 UTC); `participant_count` integer positif, `purpose` salah satu allowlist. `subject_id`, `class_id`, `lecturer_profile_id` hanya dipakai jika tujuan memerlukan. Pemeriksaan mencakup room policy, jam gedung, capacity, operational_status, `room_closures`, recurrent schedule + exception, dan reservasi confirmed, serta bentrok dosen/kelas jika terkait. Hasil ini **advisory**; POST tetap mutasi atomik.

```json
{
  "success": true,
  "message": "Ketersediaan dihitung.",
  "data": {
    "room_id": "201", "starts_at": "2026-11-25T03:00:00Z", "ends_at": "2026-11-25T04:30:00Z",
    "available": false,
    "reason_codes": ["ROOM_SCHEDULE_CONFLICT"],
    "checked_at": "2026-11-21T08:00:00Z",
    "is_physical_occupancy": false
  }
}
```

`409` **tidak** dipakai untuk GET availability yang berhasil menghitung `available:false`; return `200` agar UI bisa menawarkan slot lain. `409` dipakai untuk konflik saat mutasi. Jangan tampilkan nama/identitas pihak yang sudah booking.

## 9. Reservasi atomik dan pembatalan

### 9.1 POST `/api/v1/reservations` — Pengajuan

API digunakan oleh mahasiswa dan dosen aktif melalui Sanctum. Pemilik berasal dari autentikasi. Kirim `room_id`, `date` (Y-m-d), `start_time` dan `end_time` (H:i WIB), `purpose` (`study_group`, `meeting`, atau `academic`, sesuai kebijakan ruang), serta `participant_count`. Respons 201 berisi `data.status: pending`, waktu ISO 8601 dengan offset WIB, dan `can_cancel: true`.

Klien Android dapat menambahkan `request_id` opsional berupa 32 digit heksadesimal huruf kecil. Pertahankan ID dan rincian yang sama saat mengulang permintaan yang sama. Server mengembalikan HTTP 200 dengan ID reservasi dan status terkini tanpa menulis keputusan kedua. ID yang sama dengan rincian berbeda menghasilkan 422. ID dibatasi per pemilik. Klien lama tanpa ID tetap diterima dan pengajuan identik yang masih aktif mengembalikan reservasi sebelumnya. Untuk pengajuan baru yang sah setelah pembatalan, gunakan ID baru.

Student Web memakai sesi mahasiswa dan CSRF melalui `GET/POST /cari-ruang/{room}/reservasi`. Hasil pencarian menunjukkan kandidat menurut data tercatat. Pengajuan pending belum memblokir slot atau memastikan ruangan kosong secara fisik. Kedua jalur memakai workflow yang sama.

### 9.2 Transaksi dan keputusan

Konfirmasi otomatis adalah rancangan awal. Alur saat ini adalah `pending → reviewing → confirmed/rejected`, atau `pending → cancelled`. Admin aktif yang berwenang melakukan peninjauan dan keputusan. Pada pengajuan dan persetujuan, workflow memeriksa ruang, kapasitas, interval, aturan ruang, jam operasional, jadwal mingguan, jadwal pengganti, penutupan, dan bentrok reservasi terkonfirmasi. Waktu reservasi disimpan sebagai UTC dan ditampilkan dalam WIB. Transisi mencatat keputusan dan notifikasi dalam transaksi yang sama.

Student Web membatasi percobaan pengajuan dan menahan duplikasi pengajuan identik. Setelah timeout pada Android, periksa riwayat sebelum mencoba ulang. Validasi konflik dosen/kelas lintas ruangan dan perilaku penguncian InnoDB tetap memerlukan verifikasi sesuai cakupan rilis.

### 9.3 GET `/api/v1/reservations` dan GET `/{id}` — Riwayat

Daftar dan detail hanya memuat reservasi pemilik. Detail milik akun lain mengembalikan 404. Student Web menyediakan daftar dan detail privat melalui `/riwayat-reservasi`.

### 9.4 PATCH `/api/v1/reservations/{id}/cancel` — Pembatalan

Pemilik aktif boleh membatalkan saat `pending`. API menerima alasan opsional dan mengembalikan status `cancelled`. Status lain menghasilkan 422. Student Web memakai POST `/riwayat-reservasi/{reference}/batal` setelah konfirmasi dan CSRF. Ulangan pembatalan oleh pemilik mengarah ke detail yang sama tanpa efek tambahan.

## 10. Pelaporan fasilitas dan media privat

### 10.1 GET `/api/v1/report-categories` — Must

Hanya kategori aktif yang dipilih (8 kategori seed): AC/ventilasi, proyektor, komputer, meja/kursi, listrik/lampu, toilet/sanitasi, kerusakan bangunan, keamanan fasilitas. Contoh `{ "data": [{"id":"1","code":"projector","name":"Proyektor"}] }` di dalam envelope sukses.

### 10.2 POST `/api/v1/reports` — Must, multipart

**Form-data:**

| Field | Tipe | Wajib | Aturan |
|---|---|:---:|---|
| `report_category_id` | ID | Ya | Kategori aktif |
| `title` | string | Ya | Tidak kosong; batas panjang sesuai ERD `VARCHAR(160)` |
| `description` | string | Ya | Tidak kosong |
| `room_id` | ID | Kondisional | Jika lokasi ruang, harus valid dan published |
| `node_id` | ID | Kondisional | Jika lokasi umum/titik denah, harus valid |
| `facility_id` | ID | Tidak | Jika inventaris terkait, harus cocok lokasi |
| `photos[]` | binary image | Ya | Minimal satu; MIME/ukuran/jumlah dibatasi konfigurasi yang belum final |

Lokasi harus memuat **setidaknya satu** dari `room_id`/`node_id`; keduanya boleh ada jika konsisten. `reporter_user_id`, `status`, `urgency`, `verified_by_user_id`, `resolution_note` **ditentukan server**, tidak dipercaya dari klien. `status` awal `pending_verification`; setiap laporan memiliki minimal satu attachment `initial` serta history awal.

**Respons `201`:**

```json
{
  "success": true,
  "message": "Laporan dikirim dan menunggu verifikasi.",
  "data": {
    "id": "7001", "title": "Proyektor tidak berfungsi", "category": {"id":"2","name":"Proyektor"},
    "location": {"room_id":"201","node_id":null,"label":"Laboratorium A"},
    "status": "pending_verification", "urgency": null,
    "attachments": [{"id":"8001","type":"initial","download_url":"/api/v1/reports/7001/attachments/8001"}],
    "created_at": "2026-11-21T08:15:00Z"
  }
}
```

**Penyimpanan atomik secara bisnis:** validasi semua file sebelum persist, simpan file pada private disk, buat report+attachments+history secara transaksional. Karena filesystem bukan bagian transaksi SQL, jika transaksi gagal, hapus file yang sudah diunggah; bila cleanup gagal, catat untuk cleanup aman. Jangan pernah menyimpan laporan sukses tanpa attachment awal yang diwajibkan.

### 10.3 GET `/api/v1/reports` — Must

Hanya milik sendiri (`reporter_user_id = auth user`). Filter `status`, `page`, `per_page`; metadata minimal `id,title,category,location,status,urgency,created_at`. Daftar tidak mencantumkan foto biner atau storage path.

### 10.4 GET `/api/v1/reports/{report_id}` — Must

Hanya owner. Menampilkan detail, `timeline` dari `report_status_histories`, foto private melalui endpoint unduh, `rejection_reason` hanya saat ditolak, `resolution_note` saat selesai. `404` bila tidak ada/tidak berhak. Contoh ringkas:

```json
{
  "success": true,
  "data": {
    "id": "7001", "title": "Proyektor tidak berfungsi", "description": "Tidak menyala saat digunakan.",
    "status": "in_repair", "category": "Peralatan",
    "location": {"building":"Gedung contoh","floor":"Lantai 1","room":"Laboratorium A","detail":null},
    "created_at": "2026-11-21T08:15:00Z",
    "rejection_reason": null,
    "resolution_note": null,
    "attachments": [{"id":8001,"url":"/api/v1/reports/7001/attachments/8001"}],
    "timeline": [
      {"status":"pending_verification","note":null,"at":"2026-11-21T08:15:00Z"},
      {"status":"verified","note":null,"at":"2026-11-21T08:30:00Z"},
      {"status":"in_repair","note":null,"at":"2026-11-21T09:00:00Z"}
    ]
  }
}
```

Catatan privasi implementasi: respons memakai `timeline` berisi `status`, `at`, dan `note: null`. Alasan penolakan dan catatan penyelesaian tetap tersedia melalui atribut khusus yang sesuai status. Riwayat Admin menyimpan catatan asli; catatan umum dan historis yang tidak terklasifikasi tidak ditampilkan ke pelapor. Student Web menampilkan status tanpa catatan internal.

### 10.5 GET `/api/v1/reports/{id}/attachments/{attachment_id}` — Must

- `auth:sanctum`, owner laporan (atau admin via endpoint web/private controller berbeda), attachment terikat **tepat** ke report yang diakses.
- Stream file dari disk privat; `Content-Type` MIME yang diizinkan, `Content-Disposition: inline`/attachment sesuai kebijakan, `Cache-Control: private, no-store` untuk bukti sensitif.
- Tidak pernah memberi `storage_path`, lokasi disk, atau direct public symlink; akses token/ownership diperiksa pada setiap request. `404` untuk objek yang tidak dapat diakses.
- Foto untuk admin memakai route web session terproteksi, bukan share token bearer Flutter.

### 10.6 GET `/api/v1/facility-conditions?room_id=201` — Must

Hanya akun mahasiswa/dosen aktif. Ringkasan kondisi inventory, penutupan saat ini, kategori masalah aktif—**tanpa** data laporan/identitas privat dan tanpa foto bukti:

```json
{
  "success": true,
  "message": "Ringkasan kondisi fasilitas.",
  "data": [{
    "location": {"room_id":"201","label":"Laboratorium A"},
    "condition": "maintenance", "status_summary": "Proyektor dalam perbaikan",
    "is_restricted": true, "reporter": null
  }]
}
```

`reporter` lebih baik **tidak ada** daripada `null` pada implementasi; disertakan di contoh hanya untuk menegaskan tidak ada data pelapor. Guest tidak dapat mengakses endpoint ini; guest yang scan QR hanya melihat lokasi/navigasi publik.

### 10.7 Admin menangani laporan (web Must)

| Aksi web | Validasi state | Efek |
|---|---|---|
| `POST /admin/reports/{id}/verify` | `pending_verification`; set `urgency` yang sah | Status `verified`, history, identitas admin |
| `POST /admin/reports/{id}/reject` | `pending_verification`; `reason` wajib | Status `rejected`, history |
| `POST /admin/reports/{id}/start-repair` | `verified` | Status `in_repair`, history |
| `POST /admin/reports/{id}/complete` | `in_repair`; `resolution_note` wajib | Status `completed`, `resolved_at`, history; foto perbaikan opsional |
| `POST /admin/room-closures` | Admin; laporan terkait harus verified bila `facility_report_id` diberikan | Buat restriction eksplisit, jangan tutup otomatis saat report dibuat |

`409 INVALID_REPORT_TRANSITION` untuk status yang tidak memungkinkan. Penanganan harus mencatat `actor_user_id` dan timestamp; closure lain yang aktif tidak boleh terhapus hanya karena satu laporan selesai. Jika Should notification aktif, event dibuat **sesudah commit**.

## 11. REST admin dan publikasi peta

**Keputusan desain:** website admin adalah Blade+Tailwind+Alpine, **bukan** client API bearer. Perlu kontrak aksi AJAX minimal untuk editor peta, tetapi tidak perlu duplikasi semua CRUD sebagai `/api/v1/admin/*`.

### 11.1 Draft gedung dan edit node

- Form create/edit building: `name`, `code`, `latitude`,`longitude`,`description`,`operating_hours_json`. Status default draft. Validasi koordinat (`-90..90`, `-180..180`) dan jam operasional bila booking akan aktif.
- Form floor upload: `floor_number`, `label`, `floorplan` (SVG/raster terverifikasi), `width_m`, `height_m`. Denah simulasi; jangan klaim ukuran riil.
- `POST /admin/floors/{floor_id}/nodes` (AJAX JSON dengan CSRF):

```json
{ "code": "N-04", "name": "Simpang Koridor", "node_type": "junction", "x_normalized": 0.430000, "y_normalized": 0.620000, "room_id": null }
```

`201` → `{ "success":true,"message":"Node ditambahkan.","data":{"id":"104","floor_id":"11","x_normalized":0.43,"y_normalized":0.62} }`.

- `POST /admin/edges`: `source_node_id`, `target_node_id`, `distance_meters`, `connection_type`, `is_bidirectional`, `distance_source`. `distance_source=auto` dihitung dari koordinat dan skala **untuk satu lantai**; edge lintas lantai perlu bobot nyata/simulasi yang masuk akal, tidak memakai rumus proyeksi 2D saja.
- QR admin dibuat menggunakan token acak panjang memadai, simpan `SHA-256(token)` pada `qr_checkpoints.code_hash`; jangan tampilkan nilai hash kepada mobile. Jika admin perlu cetak ulang token, mekanisme artefak cetak aman/rotasi masih open decision ERD (DB-OD-13).

### 11.2 `POST /admin/buildings/{id}/validate` — Must

Tidak menerbitkan. Memeriksa denah+skala, referensi ruangan/node/edge, arah dan bobot, konektor antarlantai, path untuk tujuan aktif, QR yang aktif. Hasil AJAX contoh:

```json
{
  "success": true,
  "message": "Validasi selesai.",
  "data": { "valid": false, "issues": [{"code":"GRAPH_DISCONNECTED","message":"Ruang 201 tidak terhubung dengan pintu masuk."}], "graph_version": 2 }
}
```

`200` + `valid:false` berarti validasi **berhasil dijalankan**, tetapi gedung belum memenuhi aturan. Kesalahan format request tetap `422`.

### 11.3 `POST /admin/buildings/{id}/publish` — Must

Admin session+CSRF. Wajib melakukan validasi ulang di server dan commit publikasi secara konsisten; `200`/redirect sukses dengan `status=published`, `published_at`, `graph_version` terbaru. Jika belum valid → `409 GRAPH_VALIDATION_FAILED` dan daftar issue aman untuk admin, **tidak** menaikkan versi publik.

**Konsistensi snapshot:** Flutter tidak boleh membaca setengah perubahan graf. Rekomendasi MVP: **blokir perubahan pada graf published** sampai perubahan dikerjakan pada draft yang tervalidasi atau perbarui data terkait melalui mekanisme transaksi/publish konsisten. Detail staging graf published belum final (DB-OD-11); hindari klaim versioning atomik penuh jika belum ada implementasi nyata.

### 11.4 Penjadwalan, kebijakan dan closure admin

- Pengelolaan `class_schedules` dan `schedule_exceptions` wajib memvalidasi weekday/waktu/academic period dan mencegah konflik yang tak terselesaikan. Perubahan yang bertabrakan dengan confirmed reservation **ditolak atau ditahan** untuk keputusan admin; bukan auto-cancel.
- `room_policies`: `reservable`, `allowed_purposes`, batas aktif/durasi/horizon, `buffer_minutes`; **ketika batas penting belum diisi, booking jangan diaktifkan secara diam-diam**.
- `room_closures`: interval UTC, jenis `closed|restricted`, `reason`, `created_by_user_id` dari session; jika terkait laporan harus sudah diverifikasi. Closure yang memengaruhi booking confirmed perlu ditangani admin, tidak diam-diam menghapus booking.
- Statistik dashboard via query agregasi, bukan tabel analytics baru.

## 12. Should/Could: endpoint bersyarat

Semua endpoint ini hanya dikodekan setelah Must Have stabil. Jika belum tersedia, Flutter menonaktifkan fitur terkait; bukan mengirim request yang secara diam-diam gagal.

### 12.1 Should

| Endpoint | Request utama | Respons / perlindungan |
|---|---|---|
| `GET /schedules/me?date=YYYY-MM-DD` | Tanggal WIB | Jadwal berdasarkan kelas mahasiswa/identitas dosen; occurrence termasuk exception; bukan jadwal orang lain |
| `GET /reservations/alternatives?...` | Room/purpose/participant/time dan ID akademik opsional | Array `[{"room_id":"202","starts_at":"...","ends_at":"..."}]`; **harus divalidasi ulang** saat POST |
| `GET /notifications?page=1` | Page | Notifikasi sendiri, tanpa push; daftar bisa kosong |
| `PATCH /notifications/{id}/read` | Tidak perlu body | Set `read_at` milik sendiri |
| `POST /reports/{id}/supports` | Opsional foto tambahan melalui upload terpisah jika dipilih | Unique (`facility_report_id`,`user_id`), hanya laporan aktif, `409 ALREADY_SUPPORTED` jika duplikat |
| `GET /qr/{code}/context` | Token QR | Guest hanya tindakan lokasi/navigasi; akun login memperoleh konteks sesuai role |
| `/admin/analytics` | Filter periode admin | Enam indikator data agregasi; jangan klaim occupancy fisik |

**Kontrak usulan notifikasi:** `{"id":"45","type":"reservation_confirmed","title":"Reservasi dikonfirmasi","body":"...","reference_type":"reservation","reference_id":"9001","read_at":null,"created_at":"...Z"}`. Penerima wajib dicek di backend; pengingat dapat dibuat scheduler. Polling hanya saat layar aktif, tidak bergantung pada FCM.

### 12.2 Could

- Favorit: `GET /favorites`, `POST /favorites {"room_id":"201"}`, `DELETE /favorites/{id}`; hanya milik sendiri.
- Kalender akademik: `GET /academic-events?from=...&to=...` termasuk kegiatan admin dan occurrence yang diperbolehkan.
- Announcements: `GET /announcements` hanya scope gedung/fasilitas yang sudah dipublikasikan kepada role terkait.
- Feedback: `POST /reports/{id}/feedback` hanya pemilik jika laporan completed; tidak otomatis reopen.
- Pesan laporan: `GET /reports/{id}/messages` hanya pemilik; admin membalas lewat web, bukan live chat.
- Export/audit via admin web session, filter aman, tanpa data privat di luar kewenangan.
- Lokal bahasa/tema: umumnya disimpan Flutter; tidak wajib membangun endpoint preference bila tidak diperlukan.

### 12.3 Pending

- `GET /search?q=...&type=...` untuk universal search lengkap harus role-aware; guest tetap hanya lokasi publik.
- `GET /activities` untuk gabungan booking/report/notifications milik sendiri, tidak menambahkan perjalanan GPS/QR ke server.
- Keduanya **belum disetujui menjadi Must/Should**; jangan mengubah backlog secara sepihak.

## 13. Validation Rules

Validasi Laravel **wajib**, meskipun UI Flutter/Blade sudah melakukan validasi. ID disandingkan dengan matriks `VAL-001`–`VAL-020` pada SRS; nilai angka yang belum final tetap policy/config.

| Ref | Endpoint / area | Validator backend dan sanitasi |
|---|---|---|
| VAL-001 | Login | `login_id` nonempty, password nonempty; akun aktif; password hash; throttle; pesan salah generik |
| VAL-002 | Semua privat | Auth+role+ownership; role dari DB, bukan body; 404 untuk objek milik user lain bila relevan |
| VAL-003 | Buildings/graph/locations | Hanya published/active dan referensi benar; draft tak bocor |
| VAL-004 | Node editor | `x_normalized`,`y_normalized` numeric `0..1`; floor valid |
| VAL-005 | Edge editor | ID node valid, `distance_meters >0`, connection type valid, cross-floor stairs/lift, larang self-loop tidak berguna |
| VAL-006 | Publish | Lantai, denah, skala, tujuan dan keterhubungan graf valid |
| VAL-007 | QR | Token acak unik dan checkpoint aktif/published; simpan hash token |
| VAL-008 | Schedule admin | Period, room, lecturer, class valid; weekday 1–7; start<end; exceptions within period |
| VAL-009 | Booking payload | Purpose allowlist, `starts_at<ends_at`, partisipan positif, ID akademik kondisional, UTC format |
| VAL-010 | Booking conflicts | Room + dosen + kelas relevan; recurring+exceptions + confirmed bookings; interval overlap |
| VAL-011 | Policy | Capacity, open/closed, operating hours, closure, reservable, purpose, active limits/duration/horizon |
| VAL-012 | Concurrency | Lock resource stabil, recheck dalam transaksi, commit tunggal |
| VAL-013 | Cancel | Pemilik aktif, status pending, alasan opsional pada API, audit cancelled_by dari server |
| VAL-014 | Report create | Kategori 8 pilihan aktif, deskripsi+judul, room/node valid, minimal 1 foto |
| VAL-015 | File | MIME benar+magic bytes, ukuran/jumlah/config policy, private storage, sanitized filename |
| VAL-016 | Report transitions | State machine sah; alasan reject wajib; resolution note wajib |
| VAL-017 | Closure | Admin saja, laporan terkait verified, jangan hapus closure lain saat resolve |
| VAL-018 | Support (Should) | Laporan masih aktif, unique user+report, bukti tambahan privat |
| VAL-019 | Search/calendar (Conditional) | Role-filtered, periode aktif, tidak bocorkan PII |
| VAL-020 | Export/audit (Could) | Admin saja, filter valid, data terbatas kewenangan |

### 13.1 Allowed values yang bersumber dari ERD

| Field | Nilai kontrak |
|---|---|
| `users.role` | `student`, `lecturer`, `admin` (`guest` bukan row `users`) |
| `buildings.status` | `draft`, `published` |
| `rooms.room_type` | `classroom`, `laboratory`, `lecturer`, `administration`, `other` |
| `rooms.operational_status` | `open`, `restricted`, `closed` |
| `navigation_nodes.node_type` | `corridor`, `room`, `entrance`, `stairs`, `lift`, `junction`, `area` |
| `navigation_edges.connection_type` | `corridor`, `stairs`, `lift`, `entrance` |
| `reservations.purpose` | `replacement_class`, `study_group`, `meeting`, `academic` |
| `reservations.status` | `pending`, `reviewing`, `confirmed`, `rejected`, `cancelled` |
| `facility_reports.status` | `pending_verification`, `verified`, `in_repair`, `completed`, `rejected` |
| `room_closures.restriction` | `closed`, `restricted` |
| `schedule_exceptions.action` | `cancel`, `replace` |
| `report_attachments.attachment_type` | `initial`, `additional`, `resolution` |

`urgency` tidak diberikan enum baru secara sepihak; admin menentukan allowlist saat implementasi dan mengikatnya pada kebijakan yang dicatat. Jangan memakai JSON contoh sebagai keputusan final untuk aturan severity.

### 13.2 Batas upload dan aturan belum final

MIME yang aman, batas ukuran/jumlah foto, interval polling, login rate limit, rentang pagination, expiry token, dan durasi slot **belum dikunci** dalam dokumen awal. API menggunakan nilai konfigurasi **yang didokumentasikan dan diuji**, bukan angka tersembunyi di kode atau klaim nilai contoh sebagai keputusan pengguna. Bila tidak ada kebijakan upload yang ditetapkan, jangan menerima file berukuran tidak terbatas.

## 14. Error Handling dan kode HTTP

### 14.1 Status HTTP

| HTTP | Makna dalam UniPath | Contoh kode |
|---|---|---|
| `200` | Read/update/aksi berhasil, termasuk `available:false` dan `valid:false` hasil evaluasi | — |
| `201` | Resource dibuat dan commit berhasil | — |
| `204` | Aksi berhasil tanpa body (hanya jika disepakati) | — |
| `400` | Request malformed/format nonparsable | `BAD_REQUEST` |
| `401` | Bearer tidak ada/invalid/expired; login salah | `UNAUTHENTICATED`, `INVALID_CREDENTIALS` |
| `403` | Auth ada tetapi role/policy tak berhak | `FORBIDDEN`, `ROOM_POLICY_FORBIDDEN` |
| `404` | Resource tidak tersedia/tidak diterbitkan/tidak berhak lihat owner object | `RESOURCE_NOT_FOUND`, `QR_NOT_FOUND` |
| `409` | Konflik bisnis/state | `RESERVATION_CONFLICT`, `ROOM_CLOSED`, `INVALID_REPORT_TRANSITION` |
| `413` | File terlalu besar di server/proxy | `UPLOAD_TOO_LARGE` |
| `415` | Unsupported content type | `UNSUPPORTED_MEDIA_TYPE` |
| `419` | CSRF/session admin (web Laravel) | `SESSION_EXPIRED` |
| `422` | Schema atau field input tidak valid | `VALIDATION_FAILED` |
| `429` | Rate limit | `RATE_LIMITED` |
| `500` | Kesalahan backend tak terduga | `INTERNAL_ERROR` |
| `503` | Ketergantungan/graf/locking sementara unavailable | `SERVICE_UNAVAILABLE`, `GRAPH_UNAVAILABLE` |

### 14.2 Kode domain stabil

| Code | Situasi | Aksi Flutter |
|---|---|---|
| `INVALID_CREDENTIALS` | Login gagal | Pesan generik, tidak menebak akun |
| `UNAUTHENTICATED` | Token invalid | Hapus state privat, login ulang |
| `FORBIDDEN` | Role tidak sesuai | Tampilkan akses ditolak |
| `VALIDATION_FAILED` | Data form invalid | Tampilkan `errors` per field |
| `RESOURCE_NOT_FOUND` | Data milik orang lain/nonexistent/draft | Halaman tidak tersedia |
| `GRAPH_NOT_PUBLISHED` | Data peta belum terbit | Kembali ke pilih gedung |
| `GRAPH_UNAVAILABLE` | Graf internal invalid/temporer | Jangan tampilkan rute imajiner |
| `QR_NOT_FOUND` | QR invalid/nonaktif | Pertahankan posisi lama, scan ulang/manual |
| `RESERVATION_CONFLICT` | Overlap jadwal/booking | Refresh slot, alternatif jika Should aktif |
| `ROOM_SCHEDULE_CONFLICT` | Alasan availability | Tampilkan tidak tersedia tanpa identitas pihak lain |
| `ROOM_CLOSED` | Closure/operational status | Pilih ruang/waktu lain |
| `RESERVATION_LIMIT_REACHED` | Batas booking aktif | Tampilkan kebijakan yang aktif |
| `INVALID_RESERVATION_STATE` | Pembatalan tidak sah | Refresh riwayat |
| `INVALID_REPORT_TRANSITION` | Transisi status tidak sah | Refresh laporan |
| `ALREADY_SUPPORTED` | Dukungan duplikat (Should) | Tampilkan status sudah mendukung |
| `GRAPH_VALIDATION_FAILED` | Publish tidak memenuhi validasi | Perbaiki issues admin |
| `UPLOAD_TOO_LARGE` | Upload melebihi batas | Pilih file lain |
| `RATE_LIMITED` | Terlalu banyak request | Tampilkan retry setelah batas aman |
| `INTERNAL_ERROR` | Kegagalan server | Retry aman, laporkan `request_id` |

### 14.3 Contoh error 422 dan 409

```json
{
  "success": false,
  "message": "Periksa kembali data reservasi.",
  "code": "VALIDATION_FAILED",
  "errors": {
    "participant_count": ["Jumlah peserta harus lebih dari 0."],
    "ends_at": ["Waktu selesai harus setelah waktu mulai."]
  }
}
```

```json
{
  "success": false,
  "message": "Slot telah digunakan atau bertabrakan dengan jadwal.",
  "code": "RESERVATION_CONFLICT",
  "errors": {}
}
```

**Larangan:** mengembalikan exception trace, SQL, path private storage, hash password, token, serta identitas pengguna lain pada semua error.

## 15. Pagination, filter, cache, dan sinkronisasi

### 15.1 Pagination standar daftar

- Endpoint list besar (`buildings`, `rooms`, `reservations`, `reports`, notifications jika aktif) mendukung `page>=1` dan `per_page>=1`; batas maksimum disepakati lewat config (usulan implementasi `20` default, `100` cap **bukan keputusan baseline**).
- Respons daftar selalu `data: []` bila kosong, dengan `meta` dan `links`; tidak memakai `404` untuk hasil pencarian kosong.
- Sorting selalu dari allowlist (`created_at`, `name`, tanggal yang relevan), bukan nama kolom SQL bebas dari klien.
- Filter tanggal ISO/`YYYY-MM-DD`, ID FK valid, `status` dari enum allowlist; jumlah hasil tidak dihitung dari data yang tak boleh dilihat pengguna.

### 15.2 Cache dan invalidasi

- Data peta statis dapat disimpan sementara pada sesi Flutter dengan `graph_version`; refresh jika versi berubah, jika pindah gedung, atau saat QR menunjuk versi baru.
- Setelah booking, cancel, report, verifikasi, closure, publish, atau update jadwal, invalidasi view terkait. Backend **otoritas final**; cached availability hanya indikasi.
- Pada halaman aktif, refresh saat masuk + pull-to-refresh; polling selektif hanya untuk fitur yang membutuhkan dan aktif. Tidak menjanjikan push saat aplikasi ditutup.
- Offline penuh tidak ditargetkan. Jika server tidak tersedia, UI menyatakan data mungkin usang dan tidak menawarkan booking offline.

### 15.3 Network resilience

| Request | Retry klien | Ketentuan |
|---|---|---|
| GET idempotent | Boleh retry terbatas | Tidak menduplikasi perubahan data |
| POST login | Retry dengan tindakan pengguna/throttle | Hindari spam login |
| POST reservation | **Jangan auto retry** setelah timeout ambigu | Re-fetch booking milik sendiri, klarifikasi status |
| POST report multipart | **Jangan auto retry** setelah timeout ambigu | Re-fetch riwayat laporan dan cari hasil pengiriman |
| POST cancel/status admin | Jangan auto retry tanpa state check | Refresh resource sebelum ulang |

## 16. Kontrak parallel development

### 16.1 Pembagian ownership tim

| Developer Flutter | Developer Laravel |
|---|---|
| Membangun `ApiClient` (Dio), `AuthRepository`, DTO typed, Riverpod providers | Mengimplementasikan routes/controllers/FormRequests/API Resources |
| UI onboarding/welcome, guest, maps, rooms, booking, report, loading/error | Auth Sanctum, role middleware, private file streaming, validation |
| GPS, scan QR, Dijkstra, PDR Should, floor selection | Seeder, graph publikasi, jadwal recurrence, booking locks, report workflow |
| Cek schema response, state invalidasi, timeout handling | Membuat contract fixtures, HTTP errors stabil, concurrency test |
| Integrasi API contract pada mock server | Menyediakan endpoint nyata satu per satu, test dengan Postman |

### 16.2 Integration milestones minimal

| Slice | Endpoint prioritas | Kriteria integrasi |
|---|---|---|
| I-01 Auth | login/me/logout | Student dan lecturer login, guest tetap bebas akses publik |
| I-02 Map | buildings/detail/graph/floorplan/search/QR | Flutter menggambar 2 lantai dan menghitung route dari graph |
| I-03 Room | rooms/detail/schedule/availability | Slot tersedia/tidak tersedia konsisten dengan seed |
| I-04 Booking | POST/GET/cancel | 1 request confirmed, duplikat bentrok ditolak atomik |
| I-05 Report | categories/create/list/detail/media/conditions | Minimal 1 foto privat; workflow admin terhubung |
| I-06 Admin | CRUD/publish/schedule/closures | Perubahan admin terbaca Flutter setelah refresh |
| I-07 Extras | Should dan Could terpilih | Tidak memblokir Must; aktif hanya setelah keduanya siap |

### 16.3 Shared contract fixtures (tanpa menambah fitur)

Simpan di `docs/api-contract/` dalam monorepo:

```text
UniPath/
├── backend/           # Laravel
├── mobile/            # Flutter
└── docs/
    ├── 08-API-Specification.md
    └── api-contract/
        ├── auth-login.success.json
        ├── buildings-graph.success.json
        ├── rooms-availability.unavailable.json
        ├── reservations-create.success.json
        ├── reservations-create.conflict.json
        ├── reports-create.success.json
        └── reports-detail.success.json
```

**Kontrak kerja:**

1. Ubah API Specification dahulu bila perlu mengubah path, required field, enum, status, atau struktur DTO; lakukan review dua anggota.
2. Flutter boleh membuat fake repository dari fixture yang sama dengan Laravel Resource/Test. Tidak membuat field fiktif berbeda pada masing-masing platform.
3. Laravel memverifikasi setiap respons dengan integration tests; Flutter melakukan DTO parsing tests dan UI state tests.
4. Sebelum merge, jalankan tes auth/ownership, availability/booking concurrency, report media, draft visibility, dan graph publish untuk slice yang diubah.
5. Simpan `.env` sebagai rahasia; repository hanya `.env.example` tanpa key/password/token sungguhan.

### 16.4 Minimal versioning/change policy

- Prefix `/api/v1` dipertahankan selama proyek; perubahan additive berupa optional field dengan default aman dapat dilakukan setelah review.
- Perubahan breaking (`status` enum berubah, field required berganti, penamaan ID, path, envelope) memerlukan pembaruan spec, fixtures, Flutter parser, Laravel test pada PR yang terkoordinasi.
- Tidak membangun sistem API gateway atau banyak versi sekaligus untuk prototipe.

## 17. Acceptance Testing dan traceability

### 17.1 Acceptance tests REST

| Test | Kondisi | Hasil yang wajib | Rujukan |
|---|---|---|---|
| API-AT-01 | Guest GET buildings/graph published | 200, tujuan publik saja | FR-008–021; AD-02/03 |
| API-AT-02 | Guest GET rooms availability | 401 | FR-022–025; UC hak akses |
| API-AT-03 | Student POST login kredensial benar | 200 token dan role student | FR-001–007; AD-01 |
| API-AT-04 | Role admin mencoba login mobile | 403; tidak mendapat token | BRD hak akses |
| API-AT-05 | QR invalid | 404; posisi Flutter tidak berubah | FR-017–019; AD-03 |
| API-AT-06 | Gedung draft GET graph | 404, tidak bocor edit | FR-057–058; AD-11 |
| API-AT-07 | Dijkstra pada graph terbit | Flutter menemukan path yang valid | FR-013–021; AD-03 |
| API-AT-08 | Query availability bentrok | 200 `available:false`, tanpa PII | FR-022–035; AD-05 |
| API-AT-09 | Dua POST booking overlap serentak | Tepat satu confirmed | FR-031; AD-06 |
| API-AT-10 | Booking dengan kelas/dosen bentrok | 409 dengan alasan aman | VAL-010; AD-06 |
| API-AT-11 | Booking ruangan closed/unconfigured | Ditolak, tidak ada confirmed row | VAL-011; AD-06 |
| API-AT-12 | Owner cancel booking | 200 cancelled, riwayat utuh | FR-034; AD-07 |
| API-AT-13 | Akses booking orang lain | 404 tanpa detail objek | VAL-002 |
| API-AT-14 | Create report tanpa foto | 422, tidak ada report valid tersimpan | FR-036–041; AD-09 |
| API-AT-15 | Create report satu foto valid | 201, file private, history awal | FR-036–041; AD-09 |
| API-AT-16 | Guest/akun lain buka foto bukti | 401/404, tidak ada public URL | FR-061 |
| API-AT-17 | Admin reject tanpa alasan | 422 | FR-042–044; AD-10 |
| API-AT-18 | Admin complete tanpa note | 422 | FR-044; AD-10 |
| API-AT-19 | Laporan pending dibuat | Tidak menutup room otomatis | FR-046–047; AD-10 |
| API-AT-20 | Admin publish graph invalid | 409; tidak publish | FR-057; AD-11 |
| API-AT-21 | Admin publish graph valid | Terlihat di API publik dengan `graph_version` baru | FR-057–059; AD-11 |
| API-AT-22 | Booking response timeout setelah commit | Flutter cek riwayat, tidak retry POST otomatis | SAD 10.2/10.4 |
| API-AT-23 | Supports sama dua kali (Should) | Kedua kali 409; unique terjaga | FR-072; AD-12 |
| API-AT-24 | Notifikasi user lain (Should) | Tidak bisa dibaca | FR-070; AD-12 |

### 17.2 Requirement traceability utama

| Business | Product | SRS | Use Case / Activity | API |
|---|---|---|---|---|
| Navigasi publik & indoor (`BR-02`) | `PR-002–004` | `FR-008–021` | `UC-005`, `AD-02/03` | `/buildings`, `/graph`, `/qr`, `/locations/search` |
| Reservasi konflik (`BR-05–06`) | `PR-005–007` | `FR-022–035` | `UC-012–016`, `AD-05–07` | `/rooms`, `/availability`, `/reservations` |
| Laporan privat (`BR-07–09`) | `PR-008–010` | `FR-036–048` | `UC-019`, `AD-09/10` | `/reports`, `/attachments`, `/facility-conditions` |
| Master data & graf admin (`BR-03/10`) | `PR-011–012` | `FR-049–059` | `UC-035`, `AD-11` | `/admin/...`, validate/publish |
| Keamanan (`BR-11`) | `PR-013` | `FR-060–063` | `AD-01`, semua workflow | Sanctum, role+owner, private streaming |
| PDR & rekomendasi (Should) | `PR-014–017` | `FR-064–068` | `AD-04/08` | Local Flutter + `/reservations/alternatives`, `/schedules/me` |
| QR kontekstual, notifikasi, dukungan, analitik (Should) | `PR-018–021` | `FR-069–073` | `AD-12` | `/qr/.../context`, `/notifications`, `/supports`, admin analytics |
| Fitur pelengkap (Could) | `PR-022–033` | `FR-074–085` | Use case Could | Conditional endpoints §12 |
| Universal search/aktivitas (Pending) | `PR-034–035` | `FR-086–087` | Use case Pending | `/search`, `/activities` belum diprioritaskan |

**Pengujian hanya mengklaim lulus setelah benar-benar dieksekusi.** Tabel ini adalah rencana verifikasi, bukan laporan hasil tes.

## 18. Open decisions, risiko, dan perubahan kontrak

| ID | Keputusan yang masih terbuka | Batas aman sementara |
|---|---|---|
| API-OD-01 | Hosting dan base URL produksi | Konfigurasikan lewat `.env`/build flavor, bukan hardcode IP Laravel dalam source |
| API-OD-02 | Batas `per_page`, polling, timeout, retry GET | Tetapkan tertulis di konfigurasi saat implementasi; nilai contoh bukan komitmen baseline |
| API-OD-03 | Upload MIME, jumlah, ukuran foto; batas server/proxy | Tidak unlimited; gunakan allowlist+private disk+validasi file |
| API-OD-04 | Konfigurasi batas booking, horizon, buffer, jam gedung | Block booking room sebelum policy valid, jangan pakai angka usulan sebagai default tersembunyi |
| API-OD-05 | Isolation level dan final lock order DB | Review dan tes concurrency pada MySQL 8.4 target |
| API-OD-06 | Dampak perubahan jadwal/closure terhadap booking confirmed | Jangan auto-cancel; tahan perubahan konflik untuk keputusan admin |
| API-OD-07 | Penyedia tile/routing outdoor dan atribusi OpenStreetMap | Jangan mengklaim outdoor route tanpa routing service valid |
| API-OD-08 | Lifetime Sanctum token, revoked devices, threshold rate limit | Kebijakan keamanan dikonfigurasi, didokumentasikan, diuji |
| API-OD-09 | `urgency` allowlist dan transisi lanjutan | Gunakan admin-only dan state machine 5 status yang sudah terkunci |
| API-OD-10 | Strategi published graph staging dan QR token reprint | Jangan expose draft atau mutate graph publik secara parsial |
| API-OD-11 | Prioritas Universal Search dan Activity Center | Tetap Pending seperti PRD/SRS, bukan auto Must |
| API-OD-12 | Format offline/demo jika backend tidak tersedia | Local LAN fallback; tidak mengubah MVP menjadi offline-first |
| API-OD-13 | Model versioning dokumen DTO/API fixtures | File fixture pada repo menjadi dasar mock bersama |
| API-OD-14 | Format `is_simulation`, `checked_at`, `request_id` sebagai field observabilitas | Merupakan konvensi API yang diusulkan untuk kejujuran demo/debug, bukan atribut fisik baru wajib di DB |

### 18.1 Pengendalian perubahan

Perubahan diajukan sebagai diff terhadap `docs/08-API-Specification.md`, diberi alasan dan FR/PR yang terdampak, disetujui kedua developer, kemudian serentak mengubah contract fixtures, handler Laravel, dan parser Flutter. Jika menambah fitur, harus melalui prioritas MoSCoW, bukan disisipkan di endpoint existing tanpa persetujuan.

### 18.2 Guardrail untuk AI coding tools

> Gunakan API Specification sebagai kontrak integrasi. Jangan mengubah role, prioritas MoSCoW, ERD, state machine laporan, aturan interval booking, atau privasi foto tanpa persetujuan. Jangan membuat controller CRUD ekstra hanya karena tabel ada. Implementasikan satu vertical slice dengan tests, periksa response envelope, dan jangan menganggap endpoint contoh sudah berfungsi tanpa pengujian. Jaga konsistensi antara Flutter DTO, Laravel API Resource, migrations, dan fixtures. Jangan memperkenalkan teknologi baru untuk masalah yang dapat diselesaikan dengan Laravel/Flutter bawaan.

## 19. Riwayat versi

| Versi | Tanggal | Deskripsi |
|---|---|---|
| 1.0 | 2026-11-21 | Spesifikasi REST API, access control, DTO, navigasi publik, availability, booking atomik, laporan privat, admin boundary, integrasi paralel, traceability, keputusan terbuka. |

---

**Penempatan file repository:** `UniPath/docs/08-API-Specification.md`.  
**Dokumen berikutnya:** `09-UI-UX-Guidelines.md` — mengacu pada identitas Indigo/Manrope, mobile fullscreen map, dashboard layanan dan referensi desain yang dipilih, tanpa AI slop.
