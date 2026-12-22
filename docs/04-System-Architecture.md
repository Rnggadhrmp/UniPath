# System Architecture Document (SAD)
# UniPath — Smart Campus Assistant

| Metadata | Nilai |
|---|---|
| Dokumen | System Architecture UniPath |
| Versi | 1.0 |
| Tanggal | 21 November 2026 |
| Status | **Rancangan arsitektur; belum menjadi bukti implementasi/pengujian** |
| Produk | UniPath — *Find Your Way, Make Your Day* |
| Target | Prototipe Android dan web admin, 5 Desember 2026 |
| Basis | Requirement Baseline v1.0, BRD v1.0, PRD v1.0, SRS v1.0 |
| Lokasi pada repository | `docs/04-System-Architecture.md` |

> **Batas dokumen:** menjelaskan struktur dan keputusan arsitektural, *bukan* ERD fisik atau kontrak endpoint final. Diagram di sini adalah rancangan target. Tidak ada klaim bahwa modul, hosting, akurasi PDR, maupun pengujian sudah selesai.

## Daftar isi

1. [Tujuan, landasan, dan aturan desain](#1-tujuan-landasan-dan-aturan-desain)
2. [Konteks, cakupan, dan arsitektur tingkat tinggi](#2-konteks-cakupan-dan-arsitektur-tingkat-tinggi)
3. [Component diagram dan batas modul](#3-component-diagram-dan-batas-modul)
4. [Pembagian tanggung jawab Flutter–Laravel](#4-pembagian-tanggung-jawab-flutterlaravel)
5. [Data flow dan kepemilikan data](#5-data-flow-dan-kepemilikan-data)
6. [Sequence diagram alur utama](#6-sequence-diagram-alur-utama)
7. [Desain navigasi outdoor, indoor, QR, dan PDR](#7-desain-navigasi-outdoor-indoor-qr-dan-pdr)
8. [Smart Scheduling dan konsistensi reservasi](#8-smart-scheduling-dan-konsistensi-reservasi)
9. [Facility Reporting dan integrasi operasional](#9-facility-reporting-dan-integrasi-operasional)
10. [Integrasi REST API dan sinkronisasi](#10-integrasi-rest-api-dan-sinkronisasi)
11. [Keamanan, privasi, dan otorisasi](#11-keamanan-privasi-dan-otorisasi)
12. [Deployment topology dan operasi](#12-deployment-topology-dan-operasi)
13. [Struktur kode dan koordinasi tim](#13-struktur-kode-dan-koordinasi-tim)
14. [Technical decisions (ADR ringkas)](#14-technical-decisions-adr-ringkas)
15. [Risiko, asumsi, dan keputusan terbuka](#15-risiko-asumsi-dan-keputusan-terbuka)
16. [Verification plan dan keterlacakan requirement](#16-verification-plan-dan-keterlacakan-requirement)
17. [Riwayat versi dan referensi](#17-riwayat-versi-dan-referensi)

---

## 1. Tujuan, landasan, dan aturan desain

### 1.1 Tujuan

Dokumen ini menjadi acuan bersama bagi dua developer dan AI coding tools untuk menetapkan batas tanggung jawab kode, aliran data, dependensi, keamanan, deployment, serta cara kerja fitur inti. Target **MVP** ialah tiga modul yang berfungsi secara seimbang:

- **Campus Navigation:** GPS outdoor sekitar satu gedung; denah 2D dua lantai; rute Dijkstra; titik awal manual/QR; navigasi lintas lantai.
- **Smart Room Finder & Scheduling:** informasi ruangan, ketersediaan berdasarkan interval, validasi konflik, reservasi dan pembatalan.
- **Facility Reporting:** laporan dengan bukti foto, verifikasi dan penanganan admin, integrasi pembatasan penggunaan ruangan.

PDR, rekomendasi slot alternatif, notifikasi, analitik lanjutan, dan fitur pendukung mengikuti prioritas MoSCoW sumber. Keberadaannya dalam diagram **tidak** mengubah statusnya menjadi wajib MVP.

### 1.2 Sumber dan prioritas interpretasi

1. `UniPath_Requirement_Baseline_v1.0.md` — keputusan 12 tahap, prioritas dan batasan.
2. `UniPath_BRD_v1.0.md` — kebutuhan dan aturan bisnis, `BR-01`–`BR-22`, `RULE-01`–`RULE-15`.
3. `UniPath_PRD_v1.0.md` — kebutuhan produk `PR-001`–`PR-035`, user story dan acceptance criteria.
4. `UniPath_SRS_v1.0.md` — `FR-001`–`FR-087`, `NFR-001`–`NFR-022`, aturan validasi/error dan open decisions.

Jika rancangan teknis perlu memilih sesuatu yang belum diputuskan di sumber, pilihannya ditulis **kandidat**, **belum final**, atau **perlu keputusan**, bukan diam-diam menjadi requirement baru. Skema/kontrak terperinci dibakukan pada Database Design dan API Specification.

### 1.3 Prinsip arsitektur

- **Modular Monolith:** satu Laravel application, satu MySQL database, batas modul jelas tanpa microservices atau broker pesan.
- **Client-side navigation; server-authoritative business rules:** sensor dan graf Dijkstra di Flutter; otorisasi, jadwal, reservasi dan status fasilitas di Laravel.
- **Single source of truth:** jadwal + reservasi + closure + operasional menentukan availability; status fisik real-time **tidak** diasumsikan.
- **Online-first:** tidak ada offline penuh; jaringan gagal memiliki pesan dan fallback aman.
- **Security/privacy by design:** data laporan privat, hak akses diverifikasi di server; tidak merekam histori koordinat GPS/PDR.
- **No overengineering / functional first / no AI slop:** implementasi minimum yang memenuhi SRS, visual konsisten dan mudah dipahami.
- **Simulasi eksplisit:** denah dan dataset tidak mewakili kondisi nyata Gedung Dekanat Lama FT UNP; navigasi tidak boleh dijanjikan aman untuk penggunaan nyata.

## 2. Konteks, cakupan, dan arsitektur tingkat tinggi

### 2.1 Konteks operasional

| Elemen | Peran |
|---|---|
| Pengunjung umum | Akses informasi gedung/lokasi terpublikasi, pencarian navigasi publik, GPS, QR dan denah tanpa login |
| Mahasiswa/mahasiswa baru | Login NIM; jadwal, ruang, reservasi, laporan milik sendiri, layanan akademik sesuai prioritas rilis |
| Dosen | Login NIP; layanan akademik/fasilitas dan jadwal mengajar sesuai prioritas rilis |
| Admin (merangkap sarpras) | Session website; master data, pemetaan, kebijakan ruang, jadwal, reservasi, penanganan laporan, status operasional |
| Perangkat Android | GPS, kamera, galeri dan sensor untuk fungsi yang diaktifkan; tanpa permintaan lokasi background |
| Provider peta/routing | Tile peta outdoor dan routing jalan kaki bila layanan yang sah telah dipilih; **OSM tidak otomatis memberi API routing** |

Studi kasus: satu gedung simulasi dua lantai dengan 12 ruangan dummy, beserta sekitar pintu masuk. Model data tidak di-hardcode menjadi satu gedung. PDR bersifat eksperimental dan termasuk **Should Have**.

### 2.2 System context diagram

```mermaid
flowchart LR
  G[Pengunjung umum] --> M[Flutter Android]
  S[Mahasiswa / dosen] --> M
  A[Admin] --> W[Laravel Blade Web]
  M <-->|HTTPS / REST JSON| L[Laravel App]
  W <-->|Session / internal request| L
  L <-->|SQL transaction| D[(MySQL unipath_db)]
  L <-->|file access| F[(Laravel Storage)]
  M <-->|tile / route requests, jika dikonfigurasi| P[Provider peta / routing outdoor]
  M <-->|GPS / kamera / sensor| H[Perangkat Android]
```

**Catatan:** `Laravel Blade Web` berjalan sebagai bagian dari aplikasi Laravel **yang sama**; diagram memisahkan perspektif UI dari kode backend, bukan dua service berbeda. Tidak ada koneksi langsung Flutter ke MySQL. Integrasi provider outdoor tidak boleh mengirim identitas akademik dan harus mengikuti kebijakan akses/atribusi penyedia.

### 2.3 Architecture overview

```mermaid
flowchart TB
  subgraph Clients[Presentation / Device]
    Mobile[Flutter Android\nRiverpod + feature-first / MVVM]
    AdminUI[Laravel Blade\nTailwind + Alpine.js]
  end
  subgraph Server[Laravel Modular Monolith]
    Gate[Authentication / Authorization / Validation]
    Nav[Building & Map Management]
    Sched[Academic & Room Scheduling]
    Report[Facility Reporting]
    Notify[Notifications / Scheduler (Should)]
    Analytic[Analytics (Should)]
    AdminSvc[Admin Management]
  end
  subgraph Persistence[Persistence]
    SQL[(MySQL)]
    Files[(Storage: denah, media)]
  end
  Mobile -->|JSON / token untuk privat| Gate
  AdminUI -->|Web session| Gate
  Gate --> Nav
  Gate --> Sched
  Gate --> Report
  Gate --> AdminSvc
  Sched -. events internal .-> Notify
  Report -. events internal .-> Notify
  AdminSvc --> Analytic
  Nav --> SQL
  Sched --> SQL
  Report --> SQL
  AdminSvc --> SQL
  Notify --> SQL
  Analytic --> SQL
  Nav --> Files
  Report --> Files
```

Garis putus-putus menandakan integrasi internal opsional sesuai Should Have. Tidak ada server terpisah untuk tiap modul.

## 3. Component diagram dan batas modul

### 3.1 Komponen Flutter

```mermaid
flowchart TB
  UI[Views & reusable widgets]
  VM[Riverpod providers / ViewModels]
  Repo[Repositories / DTO parsers]
  Net[Shared HTTP client / auth state]
  Map[Navigation engine\nDijkstra + graph model]
  Pos[Position adapters\nGPS / QR / manual]
  PDR[PDR + map matching (Should)]
  Cache[Preferences / secure token storage]
  UI --> VM
  VM --> Repo
  Repo --> Net
  VM --> Map
  VM --> Pos
  Pos -. sensor input .-> PDR
  PDR -. estimated position .-> Map
  VM --> Cache
  Net --> API[Laravel REST API]
```

**Batas utama:** widget tidak mengeksekusi SQL, menyimpan kredensial, atau menjadi sumber keputusan booking. ViewModel mengatur state `loading / success / empty / error`; repository mengubah respons API menjadi model dan hasil domain. Navigation engine menggunakan graf terpublikasi dari API; perhitungan lokal tidak memberi otorisasi server.

### 3.2 Komponen Laravel

| Modul logis | Tanggung jawab | Sifat |
|---|---|---|
| Authentication & User | Login NIM/NIP, token Sanctum, session admin, policy/ownership, akun seed | Must |
| Building & Navigation Data | Gedung/lantai/ruangan, denah, node/edge, QR, draft/validasi/publikasi | Must |
| Academic & Scheduling | Program studi/kelas/dosen/mata kuliah, periode, jadwal berulang & exception, availability | Must |
| Reservations | Policies, conflict checking, transaksi dan locking, cancel | Must |
| Facility & Reporting | Inventaris, laporan/foto privat, status history, urgensi, closure | Must |
| Admin Dashboard | CRUD, statistik inti terpilih, konfigurasi | Must |
| Alternatives | Rekomendasi waktu/ruang valid, re-check saat booking | Should |
| PDR support | **Tidak** memproses sensor di server; hanya graf/metadata yang sudah ada | Should (di Flutter) |
| Notifications | In-app notifications, reminder via scheduler bila masuk rilis | Should |
| Analytics | Query agregasi enam indikator yang disepakati | Should |
| Favorite / Announcement / Calendar / Export / Audit | Sesuai fitur yang dipilih | Could |

Modul ini dapat diwujudkan dengan controller, Form Request, service/domain action, Eloquent model dan Policy/Middleware Laravel. **Tidak wajib** membuat repository pattern, domain bus, event sourcing, atau lapisan abstraksi tambahan untuk semua operasi CRUD.

### 3.3 Dependensi antar-modul

```mermaid
flowchart LR
  B[Building / Room] --> N[Published Navigation]
  B --> S[Academic / Schedule]
  S --> R[Reservation]
  B --> F[Facility Reporting]
  F --> C[Verified Closure / Operational State]
  C --> A[Availability Query]
  S --> A
  R --> A
  A --> R
  R -. jika fitur aktif .-> T[In-app Notification]
  F -. jika fitur aktif .-> T
  R -. agregasi .-> X[Analytics]
  F -. agregasi .-> X
```

`Availability Query` adalah **perhitungan domain**, bukan tabel status baru. Pemisahan pembacaan dan penulisan harus mencegah circular call yang sulit ditelusuri; gunakan service validasi bersama untuk availability/booking dan transaction boundary untuk perubahan.

## 4. Pembagian tanggung jawab Flutter–Laravel

| Kemampuan | Flutter | Laravel / web admin |
|---|---|---|
| Login | Form, menyimpan token dengan aman, state sesi | Verifikasi NIM/NIP, hash password, token Sanctum/session, otorisasi |
| Informasi gedung | Render data publik, search tujuan | Menyediakan data terpublikasi dan membatasi field publik |
| Outdoor GPS | Minta izin, baca lokasi foreground dan render marker | Menyimpan koordinat tujuan gedung, bukan histori tracking |
| Outdoor route | Tampilkan route hasil provider yang dipilih; fallback gagal | Konfigurasi provider bila dibutuhkan; tidak menganggap tile OSM sebagai routing |
| Denah indoor | Render SVG/denah, posisi dan arahan, cache sesi | Admin unggah/validasi/publish; API graf/denah terpublikasi |
| Dijkstra | Kalkulasi jalur aktif berbobot nonnegatif, reroute manual/perubahan | CRUD node/edge dan validasi graf sebelum publish |
| QR positioning | Scan kode dan update posisi **hanya setelah validasi** | Resolve checkpoint aktif ke node dan lantai terpublikasi |
| PDR (Should) | Sensor, estimasi langkah/heading, map matching, fallback | Tidak menyimpan telemetry perjalanan; sediakan graf tetap |
| Room Finder | Filter interval, tampilkan status dan kondisi | Hitung availability dari jadwal/booking/closure/kebijakan |
| Reservasi | Form, state dan pesan konflik | Validasi final, locking, commit/cancel dan autorisasi pemilik |
| Pelaporan | Ambil foto, pilih lokasi, submit, lihat milik sendiri | Validasi upload, simpan privat, state machine, status operasional |
| Analitik | Tidak diperlukan untuk MVP | Dashboard agregasi data, enam indikator (Should) |
| Notifikasi (Should) | Pusat notifikasi saat aplikasi dibuka/aktif | Tulis event penerima, scheduler reminder bila digunakan |
| Penyimpanan | Token aman, preferensi & posisi sesi | MySQL, path metadata, media privat dan denah publik |

## 5. Data flow dan kepemilikan data

### 5.1 Klasifikasi sumber kebenaran

| Data | Sumber kebenaran | Konsumen | Keterbatasan |
|---|---|---|---|
| User, role, profil akademik | MySQL via Laravel | Flutter/admin | Data demo; field privat tidak untuk tamu |
| Gedung/lantai/graf **published** | Laravel/MySQL + denah file | Flutter | Draft tidak boleh tampil sebagai rute publik |
| Posisi GPS/PDR selama navigasi | Perangkat Flutter | Engine navigasi lokal | Tidak disimpan sebagai histori lokasi di backend |
| QR checkpoint | MySQL, kode acak, terkait node valid | Flutter via API | Bukan rahasia/token auth |
| Jadwal mingguan dan exceptions | MySQL/admin | Room Finder / Reservasi / jadwal diri | Waktu lokal Asia/Jakarta; tanggal insiden UTC |
| Reservasi | MySQL (transaction server) | Flutter/admin | Cache UI tidak menentukan booking berhasil |
| Status operasional + closure | MySQL/admin | Availability dan UI | Laporan mentah tidak otomatis menutup ruang |
| Laporan, status history, bukti | MySQL + Storage privat | Pemilik/admin; ringkasan terproteksi bagi civitas | Foto/identitas tidak masuk ringkasan umum |
| Statistik dashboard | Query dari sumber transaksi | Admin | Bukan indikator okupansi fisik |

### 5.2 Data flow: navigasi

```mermaid
flowchart LR
  Admin[Admin] -->|Buat draft; upload denah; node/edge/QR| Publish[Validation & Publish]
  Publish --> DB[(Published graph + metadata)]
  DB -->|Data/versi graf publik| Mobile[Flutter]
  Phone[GPS / QR / posisi manual] -->|Titik awal| Engine[Local Dijkstra]
  Mobile --> Engine
  Engine -->|Jalur, instruksi dan estimasi jarak| Screen[Map UI]
  Phone -. sensor jika PDR aktif .-> Match[PDR / map matching]
  Match -. posisi estimasi .-> Engine
```

Tidak ada payload histori posisi yang dikirim ke server untuk analitik. Data graf untuk tamu menggunakan endpoint publik terkontrol.

### 5.3 Data flow: reservasi

```mermaid
flowchart LR
  User[Mahasiswa / dosen] --> Form[Flutter request slot]
  Form -->|Token + input| Auth[Laravel auth/validation]
  Auth --> Availability[Schedule + exceptions + policy + closure + capacity]
  Availability --> Transaction[Lock & recheck in DB transaction]
  Transaction --> DB[(Reservation persisted)]
  DB --> Response[Confirmation or conflict response]
  Response --> User
```

### 5.4 Data flow: fasilitas

```mermaid
flowchart LR
  Reporter[Pelapor] -->|Lokasi + deskripsi + foto| Intake[Laravel report intake]
  Intake --> DB[(Report + private photo path)]
  Admin[Admin] -->|Verify / urgency / status| Manage[Reporting workflow]
  Manage --> DB
  Manage -->|Explicit closure decision after verify| Closure[Room closure / restriction]
  Closure --> Availability[Room availability]
  DB -->|Ringkasan tanpa identitas/foto privat| Students[Civitas login lainnya]
```

## 6. Sequence diagram alur utama

### 6.1 Login dan akses role

```mermaid
sequenceDiagram
  actor User as Mahasiswa/Dosen
  participant F as Flutter
  participant L as Laravel Auth
  participant D as MySQL
  User->>F: NIM atau NIP + password
  F->>L: Login JSON (HTTPS)
  L->>D: Cari akun aktif + role
  D-->>L: Akun + password hash
  L->>L: Verifikasi hash, rate limit, role
  alt Kredensial sah
    L-->>F: Token Sanctum + profil minimal
    F->>F: Simpan token pada secure storage
    F-->>User: Buka layanan sesuai role
  else Salah / tidak aktif
    L-->>F: 401/422 pesan generik
    F-->>User: Gagal login tanpa bocorkan akun
  end
```

Admin memakai session cookie+CSRF Laravel, **bukan** token mobile yang sama. Tamu melewati login dan hanya dapat mengakses API publik.

### 6.2 Publikasi gedung, pembacaan graf, navigasi QR

```mermaid
sequenceDiagram
  actor Admin
  participant Web as Laravel Admin Web
  participant Map as Map Management
  participant DB as MySQL / Storage
  actor Person as Pengguna
  participant App as Flutter
  participant Engine as Dijkstra lokal
  Admin->>Web: Buat draft gedung/lantai/denah
  Web->>Map: Simpan data & node klik denah/edge/QR
  Map->>DB: Persist draft + file
  Admin->>Web: Validasi dan publikasi
  Web->>Map: Validasi skala, relasi, bobot, keterhubungan
  alt Valid
    Map->>DB: Commit status published + versi
  else Tidak valid
    Map-->>Web: Daftar kesalahan, tetap draft
  end
  Person->>App: Cari tujuan publik
  App->>Map: Ambil gedung/graf published
  Map->>DB: Baca data terpublikasi
  DB-->>App: Denah, node, edge, lantai, versi
  Person->>App: Scan QR atau pilih titik awal manual
  opt Scan QR
    App->>Map: Resolve QR checkpoint
    Map-->>App: Node + lantai aktif atau error
  end
  App->>Engine: Graf + titik awal + tujuan
  Engine-->>App: Rute terpendek / tidak ada rute
  App-->>Person: Garis/panah/teks/jarak; label SIMULASI
```

Dalam implementasi, Flutter memanggil **API** Laravel (bukan kelas internal `Map Management` secara langsung); diagram mempersingkat boundary tersebut. Perpindahan lantai tetap memerlukan konfirmasi manual.

### 6.3 Reservasi dan konflik paralel

```mermaid
sequenceDiagram
  actor U1 as Pengguna A
  actor U2 as Pengguna B
  participant API as Laravel Reservation API
  participant DB as MySQL
  U1->>API: POST reservasi slot X
  U2->>API: POST reservasi slot X
  API->>DB: Begin transaction A; lock sumber daya konflik
  DB-->>API: Lock diperoleh A
  API->>DB: Baca ulang jadwal, exceptions, booking, closure, policy, kapasitas
  alt A valid
    API->>DB: Insert booking terkonfirmasi; commit A
    API-->>U1: Berhasil
  else A tidak valid
    API->>DB: Rollback A
    API-->>U1: Konflik/validasi
  end
  Note over API,DB: B menunggu lock yang sama atau mendapat retry sesuai kebijakan
  API->>DB: Begin transaction B; lock sumber daya sama
  API->>DB: Baca ulang seluruh aturan sesudah lock
  alt B kini bentrok dengan A
    API->>DB: Rollback B
    API-->>U2: 409 slot tidak tersedia
  else B valid pada state terkini
    API->>DB: Insert; commit B
    API-->>U2: Berhasil
  end
```

Diagram menjelaskan **prinsip serialisasi**, bukan klaim bahwa dua HTTP request diproses berurutan otomatis. Implementasi wajib menggunakan urutan lock konsisten pada sumber daya relevan dan *recheck* di dalam transaksi. Tentukan bentuk lock konkret pada Database Design; locking hanya baris booking yang sudah ada tidak cukup ketika slot awal kosong. Perubahan jadwal dan penutupan yang dapat berbenturan harus mengikuti boundary konsistensi yang sama. Uji konkurensi harus membuktikan kedua permintaan bertentangan tidak sama-sama berhasil.

### 6.4 Pelaporan, verifikasi, penutupan ruangan, dan pengaruhnya

```mermaid
sequenceDiagram
  actor Student as Mahasiswa/Dosen
  participant F as Flutter
  participant API as Laravel Reporting
  participant DB as MySQL / private Storage
  actor Admin
  participant Web as Admin Web
  participant R as Room Availability
  Student->>F: Pilih lokasi + kategori + deskripsi + foto
  F->>API: Upload authenticated
  API->>API: Periksa role, file, lokasi, fields
  API->>DB: Simpan laporan pending + bukti privat
  API-->>F: Laporan menunggu verifikasi
  Admin->>Web: Buka laporan
  Web->>API: Verifikasi/urgensi atau tolak+alasan
  API->>DB: Transisi sah + status history
  opt Setelah diverifikasi, admin menutup/membatasi ruangan
    Admin->>Web: Tetapkan closure eksplisit
    Web->>API: Ubah status operasional/closure
    API->>DB: Commit closure
    API-->>R: Data closure tersedia untuk query berikutnya
  end
  Student->>F: Cari slot ruangan
  F->>R: Permintaan availability via API
  R->>DB: Baca jadwal+reservasi+closure
  R-->>F: Status terbaru
  Admin->>Web: Selesaikan laporan + catatan wajib
  Web->>API: Ubah status
  API->>DB: Simpan history; tidak otomatis hapus closure lain
  API-->>F: Status laporan baru saat refresh
```

Status wajib: `menunggu verifikasi → diverifikasi → dalam perbaikan → selesai` atau `menunggu verifikasi → ditolak` (dengan alasan). Jika ada banyak alasan closure, menyelesaikan satu laporan **tidak boleh** membuka ruang secara tidak sengaja. Penyelesaian booking terkonfirmasi yang terdampak closure masih menunggu keputusan bisnis dan **tidak boleh** dibatalkan otomatis.

### 6.5 Jadwal berulang dan pencarian kelas pengganti

```mermaid
sequenceDiagram
  actor User as Mahasiswa / Dosen
  participant UI as Flutter Room Finder
  participant API as Laravel Scheduling
  participant DB as MySQL
  User->>UI: Pilih kelas pengganti, kelas/dosen, tanggal, slot
  UI->>API: Request ketersediaan (read only)
  API->>DB: Jadwal mingguan periode + exception tanggal
  API->>DB: Reservasi aktif + room closures + policies
  API->>API: Cek overlap ruang + dosen + kelas + kapasitas
  API-->>UI: Status slot + alasan aman
  opt Alternatif otomatis masuk rilis (Should)
    UI->>API: Minta kandidat waktu/ruangan
    API->>API: Saring dengan aturan relevan
    API-->>UI: Kandidat valid pada saat pengecekan
  end
  User->>UI: Konfirmasi pilihan
  UI->>API: POST reservasi
  API->>DB: Transaction + lock + recheck
  API-->>UI: Konfirmasi atau konflik baru
```

Ketersediaan yang ditampilkan ketika browsing bersifat *snapshot*, bukan jaminan slot tetap tersedia saat transaksi.

## 7. Desain navigasi outdoor, indoor, QR, dan PDR

### 7.1 Pipeline outdoor (Must)

1. Ambil izin **foreground location** saat pengguna memulai navigasi; jika ditolak, jelaskan keterbatasan dan sediakan pemilihan posisi alternatif yang relevan.
2. Render tile peta sesuai penyedia yang sah dan atribusi; geolokasi GPS pada area sekitar gedung.
3. Pengguna memilih tujuan publik (misalnya pintu masuk). Jika rute pejalan kaki dibutuhkan, gunakan provider routing/layanan yang **dipilih secara eksplisit**. Tile OpenStreetMap **bukan** algoritma routing.
4. Jika provider, izin atau jaringan gagal, tampilkan kegagalan tanpa menggambar route palsu; peta/tujuan yang masih tersedia dapat tetap ditampilkan.
5. Saat mendekati pintu masuk, tampilkan **prompt konfirmasi** pindah indoor atau tawarkan QR. GPS tidak menentukan lantai.

**Keputusan terbuka:** provider routing, kebijakan tile, atribusi dan batas pemakaian. Tidak perlu menambah server routing sendiri selama provider sah memenuhi cakupan demo. Bila belum ada provider, jangan klaim outdoor turn-by-turn telah tersedia.

### 7.2 Pipeline indoor (Must)

```mermaid
flowchart TD
  A[Pilih gedung published & tujuan] --> B[Fetch floorplan + graph version]
  B --> C{Graf valid & tujuan dikenal?}
  C -- tidak --> D[Error/empty state; tidak ada rute]
  C -- ya --> E[QR valid atau posisi awal manual]
  E --> F[Konfirmasi lantai]
  F --> G[Dijkstra pada edge aktif]
  G --> H{Tujuan dapat dicapai?}
  H -- tidak --> D
  H -- ya --> I[Garis rute, panah, teks, jarak]
  I --> J{Berpindah lantai?}
  J -- ya --> K[Konfirmasi manual lantai baru]
  J -- tidak --> L[Lanjut panduan]
  K --> L
  L --> M[QR/manual koreksi posisi atau hitung rute ulang]
```

**Data graf minimum:** node (`id`, `floor_id`, `type`, `x`, `y`, optional room/reference, `is_active`) dan edge (`source_node_id`, `target_node_id`, `distance_meters >= 0`, `is_bidirectional`, `connection_type`, `is_active`) serta metadata denah dan konektor lintas lantai. Koordinat `x/y` ternormalisasi pada `[0,1]`, bobot dinyatakan meter. Untuk tangga/lift, bobot memakai estimasi lintas lantai yang didefinisikan admin—tidak dihitung sebagai jarak garis lurus 2D antarlantai.

**Pseudocode engine** (ilustratif, bukan implementasi final):

```text
shortestPath(graph, start, target):
    if start/target absent: return invalid_target
    allowedEdges = active, nonnegative edges with active endpoint
    expand undirected edges both ways; keep directed edges one way
    run Dijkstra (priority queue) across floors through connector edges
    if unreachable: return no_route
    return ordered node/edge path + sum(distance_meters)
```

**Validasi publikasi:** gedung/lantai/denah/skalanya lengkap; node/edge valid dan aktif sesuai cakupan; seluruh tujuan yang diklaim terjangkau memiliki jalur; konektor lintas lantai tidak mengarah ke objek hilang; file published dapat diambil. Sebuah gedung yang gagal validasi tetap draft, bukan 'published dengan warning'.

**Versi data:** atribut versi/revisi graf atau penanda perubahan merupakan **usulan teknis minimal** untuk memastikan klien tidak mencampur node versi lama dan baru. Nama kolom/format versi ditentukan dalam API Specification/Database Design. Jika versi berganti selama navigasi, pengguna diminta refresh graf sebelum reroute; jangan menggunakan ID yang tidak sinkron.

### 7.3 QR positioning (Must) dan Smart QR (Should)

- Kode acak unik terhubung ke checkpoint aktif/node dan lantai; tidak mengandung identitas atau autentikasi.
- Scan QR → resolve di backend → pastikan gedung published, checkpoint aktif, node/lantai sah → konfirmasi/tetapkan posisi awal.
- QR salah, inactive, expired/deleted (bila berlaku), atau bukan milik graf yang sedang aktif → **jangan mengubah posisi lama**; tampilkan retry/manual.
- QR cukup dipindai di pintu masuk, tangga, lift atau persimpangan strategis; bukan setiap beberapa meter.
- **Should:** setelah scan tampilkan aksi kontekstual lokasi, rute, detail ruang dan pelaporan sesuai role. Tamu hanya mendapat informasi/navigasi publik.

### 7.4 PDR dan map matching (Should / eksperimental)

```mermaid
flowchart LR
  Sensors[Accelerometer / gyroscope / arah] --> Steps[Deteksi langkah]
  Steps --> Distance[Estimasi panjang langkah & jarak]
  Sensors --> Heading[Estimasi heading]
  Distance --> Integrate[Integrasi perpindahan]
  Heading --> Integrate
  Integrate --> Match[Map matching ke koridor/graf]
  Match --> Est[Marker posisi ESTIMASI]
  QR[Scan QR / posisi manual] --> Correct[Koreksi / reset estimasi]
  Correct --> Est
  Est --> Reroute{Deviasi cukup?}
  Reroute -- ya --> Dijkstra[Dijkstra ulang]
  Reroute -- tidak --> Keep[Pertahankan rute]
```

PDR tidak menghasilkan posisi absolut tanpa titik awal, dapat *drift*, membutuhkan kalibrasi area uji dan tidak digunakan untuk menyimpulkan lantai. Threshold langkah/heading, map matching dan reroute **belum final**; tetapkan dan uji terpisah, tidak mengarang angka akurasi. Bila PDR gagal, matikan estimasi otomatis dan kembali ke QR/manual; Must tidak bergantung pada PDR. Tidak ada unggah sensor trail atau riwayat GPS ke server.

### 7.5 Batas keselamatan simulasi

Denah dummy, graf, skala, pintu, lift dan tangga hanya data demonstrasi. UI menampilkan label **SIMULASI** dan penjelasan bahwa rute tidak diverifikasi untuk keadaan gedung asli. Keterangan rute diturunkan dari graf yang ada, bukan klaim lokasi aktual.

## 8. Smart Scheduling dan konsistensi reservasi

### 8.1 Aturan availability yang dihitung server

Masukan: `room`, `date`, `start/end`, `purpose`, `participants`, relasi `lecturer/class/subject` jika tujuan mengharuskan. Pada interval lokal **Asia/Jakarta**, cek seluruh kondisi:

1. Ruangan, kapasitas, status operasional dan kebijakan per-room mengizinkan tujuan tersebut.
2. Waktu berada dalam jam operasional dan batas durasi/horizon/jumlah aktif **konfigurasi admin**; nilai contoh tidak boleh di-hardcode sebagai default final.
3. Slot tidak tumpang tindih dengan jadwal mingguan **yang berlaku pada semester/periode akademik**, sesudah menerapkan pengecualian tanggal; jadwal dengan status pembatalan efektif tidak dihitung aktif.
4. Slot tidak tumpang tindih dengan reservasi aktif untuk ruangan yang sama.
5. Jika konteks kelas pengganti melibatkan dosen/kelas: bentrok dosen dan kelas juga harus dicek terhadap jadwal relevan dan booking lain. Tujuan nonpengajaran tidak harus memiliki relasi dosen/mata kuliah/kelas.
6. Tidak ada penutupan atau pembatasan sah yang mencakup interval/ruang tersebut.

Gunakan interval setengah terbuka `[start, end)` dan predikat:

```text
existing_start < requested_end AND existing_end > requested_start
```

Boundary bersentuhan tidak bentrok jika tidak ada buffer kebijakan. Waktu dibuat/diperbarui disimpan UTC; jadwal mingguan dievaluasi berdasarkan waktu lokal Asia/Jakarta. Representasi tanggal dan timezone dibakukan di API Specification.

### 8.2 Transaction boundary dan locking

```mermaid
flowchart TD
  A[Request booking authenticated] --> B[Validation format/role/purpose]
  B --> C[BEGIN TRANSACTION]
  C --> D[Ambil lock sumber daya konflik dengan urutan konsisten]
  D --> E[Re-query jadwal / reservasi / closure / policy / kapasitas]
  E --> F{Semua aturan valid?}
  F -- Tidak --> G[ROLLBACK; error conflict/validation]
  F -- Ya --> H[Insert booking confirmed]
  H --> I[COMMIT]
  I --> J[Response success]
```

**Kandidat strategi:** row-level locking atas *resource anchor* yang selalu ada (mis. baris ruangan dan sumber daya dosen/kelas terkait) memakai `SELECT ... FOR UPDATE` dalam transaksi; urutan lock deterministik agar mengurangi deadlock. Jangan mengandalkan `SELECT` booking yang belum ada sebagai satu-satunya lock. Alternatif strategi locking harus dipilih pada ERD/implementasi dan diuji terhadap MySQL yang digunakan. Transaction sejenis dibutuhkan ketika admin mengubah jadwal/closure yang dapat mengubah ketersediaan.

**Bukan keputusan final:** skema locking rinci, tingkat isolasi, strategi retry/deadlock, dan model pembatalan terhadap booking aktif yang terkena perubahan jadwal/closure. Tetapkan di Database Design/API, lalu lakukan concurrency test. Jangan membatalkan reservasi terdampak secara otomatis sebelum aturan disetujui.

### 8.3 Rekomendasi alternatif (Should)

Hanya saat fitur diaktifkan: Laravel menghitung kandidat slot/ruang memakai aturan yang sama dengan availability, memberi urutan yang dapat dijelaskan (misalnya waktu/ruangan relevan), lalu **memvalidasi ulang** pada POST booking. Tidak memakai AI, tidak menjamin slot tetap tersedia sejak daftar kandidat dibuka.

### 8.4 Pembatalan dan perubahan admin

Pemilik booking atau admin dapat membatalkan; status berubah, history dipertahankan; slot kembali tersedia **jika** tidak ada penghalang lain. Jadwal admin yang baru tidak boleh diam-diam melewati validasi konflik. Bila perubahan jadwal/closure berdampak pada reservasi aktif, sistem harus mendeteksi konflik dan mengarahkannya kepada admin untuk tindakan eksplisit, sambil menunggu finalisasi kebijakan.

## 9. Facility Reporting dan integrasi operasional

### 9.1 Domain model minimum

Laporan memiliki pelapor, lokasi (room **atau** area umum), kategori, deskripsi, foto privat minimal satu, urgency oleh admin, status dan status history. Inventaris dapat berupa unit bernomor atau kelompok berjumlah; tidak harus tiap laporan terikat unit inventaris jika kerusakan bangunan/area umum.

### 9.2 State machine

```mermaid
stateDiagram-v2
  [*] --> MenungguVerifikasi
  MenungguVerifikasi --> Diverifikasi: admin verifikasi + urgency
  MenungguVerifikasi --> Ditolak: admin tolak + alasan
  Diverifikasi --> DalamPerbaikan: admin mulai
  DalamPerbaikan --> Selesai: admin selesai + catatan wajib
  Selesai --> [*]
  Ditolak --> [*]
```

Transisi yang tidak sah ditolak; setiap perubahan status menyimpan waktu/aktor, ditampilkan pada riwayat pemilik; bila notifikasi (Should) aktif, penerima memperoleh pemberitahuan *in-app*.

### 9.3 Closure dan availability

- Laporan baru/aktif **bukan** alasan otomatis untuk menutup ruang.
- Setelah **verifikasi**, admin boleh membuat pembatasan/penutupan eksplisit. Perubahan tersebut merupakan fakta operasional yang diperiksa setiap request availability/booking.
- Perubahan status inventaris atau closure tidak mengungkap identitas pelapor.
- Menyelesaikan satu laporan **tidak** menghapus closure lain atau membuka ruangan otomatis apabila masih ada alasan penutupan.
- Laporan tentang keselamatan/keamanan menampilkan instruksi menghubungi petugas kampus; UniPath bukan sistem tanggap darurat.

### 9.4 Duplikasi dan komunikasi (opsional menurut prioritas)

- **Should — dukungan laporan:** cari laporan aktif dengan lokasi/fasilitas/kategori serupa, lakukan unique support `(report_id, user_id)` dan izinkan bukti tambahan dengan akses privat.
- **Could — pesan:** pertukaran pesan terikat ID laporan dan role/ownership, bukan live chat umum.
- **Could — feedback:** konfirmasi perbaikan setelah selesai, tanpa otomatis membuka ulang laporan.

## 10. Integrasi REST API dan sinkronisasi

### 10.1 Boundary API

REST JSON mobile dan web session admin masuk ke **satu Laravel**. `/api/v1` merupakan **usulan prefix**, belum kontrak final. API Specification akan menetapkan method, path, query, payload, status, pagination, ownership, contoh kesalahan dan versioning.

| API group kandidat | Akses | Tujuan | SRS |
|---|---|---|---|
| Auth login/logout/me | User login | Token, session mobile | FR-002–006 |
| Buildings/floors/graph/QR | Public, **published only** | Navigasi, posisi, tujuan publik | FR-008, FR-013–021 |
| Rooms availability / schedules | Mahasiswa/dosen | Ketersediaan waktu, data akademik terbatas | FR-022–025 |
| Reservations | Mahasiswa/dosen; admin via web | Booking/cancel/history | FR-026–035 |
| Facility reports & media | Auth + ownership/admin | Upload, status, pengelolaan privat | FR-036–048 |
| Admin management | Session admin | CRUD, publish, policies, closure, dashboard | FR-049–059 |
| Notifications/alternatives/analytics | Should, jika aktif | Pemicu dan tampilan fitur pendukung | FR-064–073 |

Tidak semua grup harus menjadi endpoint berbeda untuk setiap operasi CRUD; desain final menghindari endpoint yang tidak punya kebutuhan nyata.

### 10.2 Prinsip request/response

- Semua request privat memiliki token bearer yang valid dari Flutter atau session+CSRF admin sesuai konteks.
- Laravel memeriksa auth, role, ownership, izin lokasi data, input, dan aturan domain pada **setiap** aksi.
- 401 untuk autentikasi gagal/belum login; 403 untuk tidak berhak; 404 untuk data tidak tersedia/tersembunyi; 422 untuk validasi; 409 untuk konflik state/booking, sesuai hasil harmonisasi final API.
- Error payload harus berisi pesan ringkas dan kode yang stabil untuk UI; format berikut **contoh kandidat**, bukan kontrak terkunci:

```json
{
  "success": false,
  "message": "Slot ruangan tidak tersedia untuk waktu yang dipilih.",
  "code": "RESERVATION_CONFLICT",
  "errors": {}
}
```

- Jangan mengirim stack trace, password hash, token, email/telepon pelapor, jalur penyimpanan privat maupun data dosen/kelas pengguna lain yang tidak perlu.
- Jika terjadi timeout setelah POST reservasi, Flutter menampilkan status tidak pasti dan mengarahkan pengguna untuk memeriksa riwayat. API menerima ID pengajuan opsional untuk mengembalikan hasil permintaan yang sama tanpa menulis keputusan kedua. Indeks unik per pemilik mendukung perlindungan ini di dalam transaksi reservasi.

### 10.3 Sinkronisasi data

- Refresh pada masuk halaman dan *pull-to-refresh* untuk data yang berubah.
- Polling selektif hanya ketika halaman terkait aktif dan fitur membutuhkan pembaruan; interval dan pagination belum final.
- Tidak ada WebSocket, full offline cache atau push notification sebagai keharusan MVP.
- Setelah mutasi berhasil, invalidasi cache UI terkait (availability, booking history, report status, dashboard bila aktif). Kalau mutasi gagal, jangan tampilkan status berhasil secara optimistis tanpa konfirmasi server.
- Jadwal/peringatan/notification center yang masuk rilis diproses backend dan dilihat pengguna saat aplikasi terbuka atau refresh; tidak mengklaim notifikasi saat aplikasi ditutup.

### 10.4 Failure handling utama

| Kegagalan | Perilaku minimum |
|---|---|
| Token invalid/kedaluwarsa | Akses privat ditolak, bersihkan state aman, minta login ulang |
| Guest mencoba endpoint privat | Tolak server-side, tanpa bocor data |
| API timeout atau 5xx | Retry terkontrol untuk GET, state error jelas untuk mutasi |
| Graf belum published / tidak valid | Tidak ada rute; jangan memakai data draft |
| QR tidak dikenal | Pertahankan posisi awal sebelumnya, tawarkan scan ulang/manual |
| Izin GPS/sensor/kamera ditolak | Jelaskan alasan izin/fallback bila tersedia |
| Outdoor routing unavailable | Tidak menampilkan route buatan/palsu |
| Slot baru saja diambil | 409; refresh slot dan pilih ulang |
| Upload tidak valid | 422/413; file tidak disimpan sebagai laporan lengkap |
| Transisi status salah | 409/422, tampilkan status terkini |
| Admin session/CSRF invalid | Ditolak; login ulang/refresh aman |

Rincian lengkap merujuk `ERR-001`–`ERR-016`, `VAL-001`–`VAL-020` pada SRS.

## 11. Keamanan, privasi, dan otorisasi

### 11.1 Trust boundaries

```mermaid
flowchart LR
  Device[Android / untrusted input] -->|HTTPS, token| Edge[Laravel boundary]
  Browser[Admin browser] -->|HTTPS, session + CSRF| Edge
  Edge --> Gate[Auth / role / ownership / validation / rate limit]
  Gate --> Business[Business services / transactions]
  Business --> SQL[(DB)]
  Business --> Media[(Private media)]
  Public[Guest requests] --> Gate
```

**Prinsip:** tidak ada role yang sah hanya karena tombol UI disembunyikan, parameter `user_id` yang dikirim klien, atau karena QR telah dipindai. Semua identitas berotoritas diambil dari token/session server, semua resource diperiksa di Laravel.

### 11.2 Authentication dan authorization

- **Mahasiswa:** NIM + password; **dosen:** NIP + password; akun seeded dan dapat dikelola admin.
- **Admin:** Laravel session pada Blade, CSRF protection, role admin; tidak memakai endpoint token publik untuk admin web secara default.
- **Mobile:** Sanctum personal access token; token disimpan dengan `flutter_secure_storage` atau penyimpanan aman ekuivalen, bukan plaintext preferences.
- Hash password memakai fasilitas framework. Login sensitif perlu rate limiting; besaran limit dan expiry token pada API/konfigurasi deployment.
- Matikan/nonaktifkan akun secara server-side; logout token mencabut token terkait; logout web mengakhiri sesi terkait.

### 11.3 Matrix akses data penting

| Objek/aksi | Guest | Mahasiswa/dosen | Admin |
|---|---|---|---|
| Published building, floorplan, graph, public QR | Baca | Baca | Kelola + baca |
| Draft map dan publikasi | — | — | CRUD, validasi, publish |
| Jadwal privat / room availability | — | Baca sesuai izin | Kelola |
| Buat/batalkan reservasi | — | Buat, lihat/batalkan **sendiri** | Lihat/batalkan semua |
| Buat dan lihat laporan | — | Buat dan lihat **sendiri** | Kelola semua |
| Ringkasan kondisi fasilitas | — | Baca tanpa identitas/foto privat | Baca/kelola |
| Bukti laporan privat | — | Hanya milik sendiri bila diizinkan | Akses untuk penanganan |
| Closure, urgensi, laporan status, akademik | — | — | Kelola |
| Analytics, export, audit | — | — | Sesuai prioritas rilis |

Pengecualian privacy lebih ketat untuk bukti tambahan pada fitur dukungan laporan; hak akses diatur sesuai SRS, bukan otomatis terbuka untuk semua pendukung.

### 11.4 File storage, media dan input

- Simpan foto bukti laporan pada **private disk** atau jalur tanpa akses web langsung; akses melalui controller terotorisasi. File profile dan denah bisa memiliki kebijakan lain, tetapi denah publik hanya gedung published.
- Gunakan allowlist MIME/extension, batas ukuran/jumlah file, nama acak, dan pemeriksaan file yang sesuai; angka dan format masih OD-06.
- Database menyimpan path/metadata, bukan BLOB; URL privat tidak dikirim kepada pihak tidak berhak.
- Validasi input Laravel Form Request/server-side, termasuk numeric coordinates, foreign key, waktu, status, dan transisi.
- Jangan menaruh `.env`, credential, token, file demo sensitif pada repo GitHub.

### 11.5 Privasi dan kejujuran data

- Koordinat GPS/PDR **hanya sesi perangkat**; jangan mengumpulkan histori perjalanan ke backend, analytics, atau log aplikasi.
- Identitas pelapor terlihat hanya bagi pemilik/admin. Ringkasan fasilitas tidak berisi `reporter_id`, identitas, atau foto privat.
- Kontak kampus, foto gedung dan denah simulasi harus diberi konteks dummy sampai diverifikasi.
- Simpan timestamp kejadian dalam UTC; interpretasi jadwal lokal memakai `Asia/Jakarta`.

## 12. Deployment topology dan operasi

### 12.1 Development lokal (Laragon + Android melalui Wi-Fi)

```mermaid
flowchart LR
  subgraph LAN[Wi-Fi / jaringan lokal yang sama]
    Phone[Android device\nFlutter APK debug/release demo]
    PC[PC development\nLaragon + Apache + PHP + Laravel]
    DB[(MySQL lokal)]
    FS[(Laravel Storage lokal)]
    Browser[Admin browser]
  end
  Phone -->|HTTP LAN hanya untuk dev; hostname/IP PC| PC
  Browser -->|Session web| PC
  PC --> DB
  PC --> FS
```

**Aturan demo lokal:** gunakan alamat LAN komputer, bukan `localhost` pada Android fisik; set API base URL melalui konfigurasi build/environment. Periksa firewall dan keterjangkauan LAN. HTTP tanpa TLS hanya untuk lingkungan development terisolasi yang dipahami tim—jangan membawa token produksi melalui HTTP publik; untuk demo online gunakan HTTPS.

### 12.2 Deployment online target + fallback

```mermaid
flowchart TB
  Phone[Android Flutter] -->|HTTPS REST| Host[HTTPS web host / reverse proxy]
  Admin[Admin browser] -->|HTTPS session| Host
  Host --> Laravel[Laravel app: Blade + API]
  Laravel --> DB[(MySQL)]
  Laravel --> Storage[(Persistent Storage)]
  Schedule[Scheduler runner, jika fitur reminder aktif] -. execute .-> Laravel
  Backup[Backup job / verified export] -. DB backup .-> DB
```

Keduanya adalah **opsi target**, bukan hosting yang sudah dipilih. Admin web dan API satu aplikasi Laravel. Hosting harus menyediakan PHP/ekstensi yang kompatibel, database MySQL, storage file **persisten**, penanganan upload privat, HTTPS, izin direktori yang benar, dan scheduler bila reminder Should masuk rilis. Pastikan `APP_DEBUG=false`, secret disimpan dalam environment dan backup dilindungi; dokumentasikan pemulihan.

### 12.3 Fallback dan batas layanan

- Online deployment **preferred**; demo LAN fallback disiapkan sebagai kondisi penerimaan rilis.
- Jika provider tile/routing terganggu, indoor demo berbasis denah/QR/manual yang sudah ada tetap dapat dipresentasikan jika API lokal hidup. Jangan mengklaim outdoor routing tanpa provider aktif.
- Tidak ada SLA/availability/kapasitas concurrency yang dikunci dalam sumber; uji pada perangkat dan jaringan demo, dokumentasikan hasil, tanpa menyebut angka hasil uji yang belum ada.
- Pastikan build APK, migrasi/seeder, session admin, private media dan transaksi booking diuji pada lingkungan tujuan.

## 13. Struktur kode dan koordinasi tim

### 13.1 Monorepo

```text
UniPath/
├── mobile/
│   ├── lib/
│   │   ├── app/                 # router, theme, localization (jika masuk rilis)
│   │   ├── core/                # network, storage, shared errors/widgets
│   │   └── features/            # authentication, navigation, rooms,
│   │                           # reservations, reporting, admin-independent UI
│   ├── assets/                  # published sample visuals / local fixtures bila diperlukan
│   └── test/
├── backend/
│   ├── app/Http/               # Controllers, Requests, Middleware
│   ├── app/Models/
│   ├── app/Services/           # Domain services yang memerlukan business rules
│   ├── app/Policies/
│   ├── database/migrations/
│   ├── database/seeders/
│   ├── routes/api.php
│   ├── routes/web.php
│   ├── resources/views/        # Blade
│   └── tests/
├── design/                     # references, branding, wireframes, denah dummy
├── docs/                       # baseline → testing
├── .gitignore
└── README.md
```

Struktur internal hanya contoh implementasi minimal; jangan menambah lapisan untuk setiap file tanpa kebutuhan. Dependensi `pubspec.yaml`, `composer.json`, `package.json` proyek sebelumnya diperiksa **sebelum** memutuskan paket tambahan; reuse hanya yang relevan dan kompatibel.

### 13.2 Parallel development melalui kontrak

| Tahap | Developer 1 (Flutter/UI) | Developer 2 (Laravel/DB) | Komitmen bersama |
|---|---|---|---|
| Fondasi | Theme tokens, route, login UI, HTTP adapter | Migration/seeder, auth, draft API | Freeze payload fixture minimum |
| Navigasi | Floorplan renderer, Dijkstra, QR/GPS | Publish map + published graph/QR endpoints | ID graf/koordinat dan error bersama |
| Ruang | Room Finder dan form booking | Availability + locking reservation | Conflict fixture dan integration test |
| Pelaporan | Form foto, status/riwayat | Private storage, report workflow/closure | Privacy test dan status transition |
| Stabilisasi | UX polish, APK, device test | Hosting, admin, DB backup, tests | E2E demo, review, dokumentasi |

GitHub: `main` + feature branches, pull request dan review silang. Catat perubahan kontrak API dalam dokumen sebelum mengubah keduanya secara paralel. AI-generated code wajib direview dan diuji, bukan dianggap otomatis sesuai SRS.

## 14. Technical decisions (ADR ringkas)

| ID | Keputusan / status | Alasan dan trade-off | Rujukan |
|---|---|---|---|
| ADR-001 | **Diputuskan:** Laravel modular monolith, MySQL tunggal | Cepat untuk tim kecil, transaksi lintas modul sederhana; pembagian internal tetap disiplin | RB §10; SRS NFR-014 |
| ADR-002 | **Diputuskan:** Flutter feature-first, MVVM sederhana, Riverpod | Modular per fitur tanpa Clean Architecture berlapis yang berat | RB §10 |
| ADR-003 | **Diputuskan:** REST JSON; Sanctum mobile + session web admin | Satu backend dengan dua jenis klien dan mekanisme auth berbeda | RB §2/10; SRS FR-001–007 |
| ADR-004 | **Diputuskan:** Navigation engine di Flutter | Interaksi sensor/visualisasi responsif; sumber graf di server published | RB §4/10; FR-013–021 |
| ADR-005 | **Diputuskan:** Server-authoritative reservasi, transaction + locking | Menghindari race condition; butuh desain locking dan concurrency test | RB §5; FR-028–032 |
| ADR-006 | **Diputuskan:** Local Laravel Storage, path di DB | Sederhana untuk prototipe; perlu private media, storage persistent di hosting | RB §10/11; FR-061 |
| ADR-007 | **Diputuskan:** Hybrid status ruang (operasional stored, availability computed) | Hindari status `available` yang cepat basi | RB §5/11; FR-023–024 |
| ADR-008 | **Diputuskan:** QR code unik acak→checkpoint/node | Tidak memaparkan ID sebagai payload terpercaya; QR bukan auth token | RB §3/11; FR-019/056 |
| ADR-009 | **Diputuskan:** PDR Should; QR/manual Must | Risiko sensor/drift tidak memblokir navigasi inti | RB §4/12; FR-064–065 |
| ADR-010 | **Diputuskan:** In-app notification & polling selektif (Should) | Tidak menambah FCM/WebSocket untuk MVP | RB §7/10; FR-070–071 |
| ADR-011 | **Diputuskan:** UTC timestamps, jadwal mingguan Asia/Jakarta | Konsistensi tanggal/interval lintas klien | RB §11; NFR-016 |
| ADR-012 | **Diputuskan:** Denah dummy berlabel SIMULASI | Tidak ada survei, klaim rute riil tidak dibenarkan | RB §3/4; FR-013 |
| ADR-013 | **Diputuskan:** Monorepo & parallel development berbasis API contract | Mengurangi konflik integrasi dan memudahkan review | RB §10/12 |
| ADR-014 | **Belum final:** provider tile/routing outdoor dan atribusi | Butuh verifikasi syarat layanan; OSM bukan API routing | SRS OD-04 |
| ADR-015 | **Belum final:** locking implementation, isolation/deadlock, konflik booking terdampak closure | Mempengaruhi integritas data, perlu keputusan DB/API | SRS OD-02/09 |
| ADR-016 | **Belum final:** endpoint/schema respons, polling dan media limits | Ditentukan bersama di API Specification sebelum implementasi final | SRS OD-06/07 |
| ADR-017 | **Belum final:** formulasi kalibrasi PDR dan ambang reroute | Ditentukan hanya saat Should mulai dikerjakan | SRS OD-05 |
| ADR-018 | **Belum final:** hosting, runtime package versions, persistent storage | Verifikasi lingkungan lokal dan kebutuhan produksi | SRS OD-10 |

**Makna status:** *Diputuskan* = sudah tercantum dalam kebutuhan sumber. *Belum final* = kandidat arsitektural dan pekerjaan lanjutan, tidak boleh disebut konfirmasi pengguna.

## 15. Risiko, asumsi, dan keputusan terbuka

### 15.1 Risiko dan mitigasi

| Risiko | Dampak | Mitigasi praktis |
|---|---|---|
| 2 developer, 10 hari utama, banyak fitur | Modul inti tidak selesai | Prioritas Must, vertical slices minimum di dalam parallel work, freeze 1 Desember |
| Denah dummy & PDR drift | Rute menyesatkan | Label simulasi, QR/manual, uji area diketahui, jangan klaim akurasi |
| Tile/routing provider belum ditentukan | Rute outdoor mungkin tidak tersedia | Putuskan lebih awal dan uji layanan; tampilkan kegagalan aman |
| Concurrent booking/admin changes | Double booking | Deterministic locks + recheck, concurrency tests |
| Kebocoran foto pelapor | Pelanggaran privasi | Private storage, policy, direct URL tests |
| Closure berbenturan dengan booking aktif | Jadwal tidak konsisten | Deteksi konflik dan eskalasi admin; jangan auto-cancel tanpa aturan |
| API berubah saat kerja paralel | Rework dua platform | Kontrak dan fixture disepakati, PR review sebelum merge |
| Hosting online gagal | Demo terhambat | Siapkan server LAN dan APK teruji lebih dahulu |
| UI generik/berlebihan | Pengalaman pengguna kurang baik | Indigo secukupnya, Manrope, clean components, review referensi asli |

### 15.2 Keputusan terbuka dari SRS

| Referensi | Area | Output yang diperlukan |
|---|---|---|
| OD-01 | Default kebijakan reservasi (batas aktif, durasi, horizon, operasional, buffer) | Nilai konfigurasi **berlabel demo sementara** yang disetujui tim |
| OD-02 | Dampak perubahan kelas/closure terhadap booking terkonfirmasi | Aturan operasional eksplisit, tanpa auto-cancel diam-diam |
| OD-03 | Denah, skala, node, edge dan QR untuk demo | Dataset + denah simulasi dua lantai yang konsisten |
| OD-04 | Outdoor tile dan routing provider | Provider, kebijakan penggunaan/atribusi dan fallback |
| OD-05 | Sensor/step/heading, map matching dan threshold | Eksperimen terukur jika Should dikerjakan |
| OD-06 | Jenis/ukuran/jumlah file & akses foto | Kebijakan upload dan private access |
| OD-07 | API schema/endpoint/token/polling | Kontrak Flutter–Laravel yang dibekukan |
| OD-08 | Profil, pengingat, definisi perhitungan analytics | Hanya jika fitur terkait masuk rilis |
| OD-09 | ERD fisik, FK/index, locking/isolation, backup | Database Design dan test plan |
| OD-10 | Hosting, scheduler, storage persistent, dependency versions | Deploy plan dan manifest terverifikasi |
| OD-11 | Logo/tokens/wireframe final | UI/UX Guidelines, berdasarkan referensi pengguna |
| OD-12 | Prioritas universal search/aktivitas terpadu | Product backlog, tidak menggeser Must |

### 15.3 Yang **bukan** keputusan/fitur UniPath v1.0

Microservices, IoT, AR, AI chatbot MVP, integrasi SIAKAD asli, pelacakan lokasi di server, okupansi fisik real-time, offline routing penuh, cloud storage wajib, GPS indoor akurat, iOS MVP, WebSocket wajib, atau FCM wajib.

## 16. Verification plan dan keterlacakan requirement

### 16.1 Arsitektur → requirement

| Concern arsitektur | Referensi PRD | Referensi SRS | Bukti verifikasi yang harus dibuat |
|---|---|---|---|
| Role/guest/auth | PR-001, PR-013 | FR-001–007; NFR-001–006 | Login, logout, 401/403, cross-user access |
| Outdoor GPS/routing | PR-002 | FR-008–012; NFR-013/017 | GPS permission, valid provider, failure/fallback |
| Published map + Dijkstra + QR | PR-003/004/012 | FR-013–021, 054–059 | Draft isolation, graf valid, lintas lantai, invalid QR, no route |
| Room availability | PR-005 | FR-022–025 | Recurring+exception, closure, policy, role |
| Reservation | PR-006/007 | FR-026–035; NFR-007/016 | Conflict matrix, concurrency, cancel, boundary |
| Facility Reporting | PR-008/009/010 | FR-036–048; NFR-004 | Photo+auth, status history, closure integration, private access |
| Admin management/dashboard | PR-011/012 | FR-049–059 | CRUD seeded, schedule edit, publish validation, metric fixture |
| PDR/map matching | PR-014 | FR-064–065 | Demo experimental and fallback (jika diimplementasikan) |
| Alternatives and personal schedule | PR-015–017 | FR-066–068 | Candidate recheck, schedule routing (jika masuk rilis) |
| Smart QR, notifications, support, analytics | PR-018–021 | FR-069–073 | Role QR, event recipient, support unique, aggregate fixture |
| Could features | PR-022–033 | FR-074–085 | Hanya fitur yang benar-benar diaktifkan pada rilis |
| Pending priority | PR-034/035 | FR-086/087 | Jangan mengklaim sudah MVP tanpa keputusan backlog |

### 16.2 Architecture acceptance checklist

- [ ] Tamu hanya menerima API public/published; detail akademik, reservasi, laporan dan foto privat memerlukan auth/ownership.
- [ ] Logout mencabut token/session; tidak ada rahasia di repo/log.
- [ ] Denah/graf dummy berlabel SIMULASI, node/edge tervalidasi, Dijkstra menghormati arah/edge inactive/lintas lantai.
- [ ] Invalid QR tidak mengubah posisi; QR/manual tetap bekerja saat PDR belum ada.
- [ ] Outdoor route hanya ada bila provider benar-benar menghasilkan rute; kegagalan ditangani.
- [ ] Availability memakai recurring+exception, booking, closure, status operasional, policy dan kapasitas.
- [ ] Dua reservasi konflik paralel tidak sama-sama commit; lock & recheck diuji.
- [ ] Laporan wajib foto, transisi sah dan closure eksplisit; tidak membuka ruangan karena menyelesaikan satu laporan.
- [ ] Foto bukti privat tidak dapat diakses lewat direct URL tanpa otorisasi.
- [ ] Mobile dan admin tidak menampilkan status berhasil sebelum server commit.
- [ ] PDR/notifications/analytics hanya diuji bila benar-benar dikerjakan; tidak dipakai sebagai syarat Must.
- [ ] Build APK, demo online atau fallback LAN, backup dan restore didokumentasikan berdasarkan hasil aktual.

Daftar ini **belum dicentang** karena implementasi/pengujian belum berlangsung. Test case rinci dan evidence masuk dokumen Testing, tidak dibuat-buat pada desain.

### 16.3 Langkah berikutnya

1. **Database Design / ERD & Data Dictionary:** finalisasi tabel, constraint, policy per-room, strategi lock, seed fixtures dan version/publish graph.
2. **API Specification:** bekukan endpoint, request/response, error codes, auth, visibility dan pagination dengan contoh bersama.
3. **Use Case / Activity Diagram:** turunkan alur per role dan alur Must dari SRS; jangan mengubah aturan bisnis.
4. **UI/UX Guidelines:** finalisasi design tokens indigo + Manrope dan wireframe dari referensi pengguna.
5. **Development & Testing:** implementasi vertikal minimal, tes integrasi, feature freeze dan demo.

## 17. Riwayat versi dan referensi

| Versi | Tanggal | Catatan |
|---|---|---|
| 1.0 | 21 November 2026 | Rancangan awal System Architecture diturunkan dari baseline, BRD, PRD, SRS; membedakan keputusan final dan keputusan terbuka. |

### Referensi internal

- `UniPath_Requirement_Baseline_v1.0.md` — tahapan 1–12, teknologi, database, MoSCoW, open decisions.
- `UniPath_BRD_v1.0.md` — konteks/tujuan bisnis, `BR-01`–`BR-22`, `RULE-01`–`RULE-15`.
- `UniPath_PRD_v1.0.md` — `PR-001`–`PR-035`, user journeys, kriteria penerimaan, MoSCoW.
- `UniPath_SRS_v1.0.md` — `FR-001`–`FR-087`, NFR, VAL, ERR, Acceptance Tests, `OD-01`–`OD-12`.

**Prinsip implementasi:** *Functional First · User-Centered Design · No AI Slop · No Overengineering · Maintainable Code · Security & Privacy · Understand the Code.*
