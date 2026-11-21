# UniPath — Activity Diagram & Process Specification v1.0

**Produk:** UniPath — Smart Campus Assistant  
**Dokumen:** Activity Diagram & Process Specification  
**Versi:** 1.0  
**Tanggal:** 21 November 2026  
**Status:** Rancangan berdasarkan requirement final; **belum menyatakan implementasi atau pengujian selesai**  
**Target dokumen repository:** `docs/07-Activity-Diagram.md`  
**Aktor:** Tamu; Mahasiswa (termasuk mahasiswa baru); Dosen; Admin (merangkap sarana-prasarana)

## Kontrol dokumen dan acuan

| Kode acuan | Dokumen | Fungsi dalam spesifikasi aktivitas |
|---|---|---|
| RB | `UniPath_Requirement_Baseline_v1.0.md` | Sumber keputusan final, prioritas MoSCoW, batas simulasi |
| BRD | `UniPath_BRD_v1.0.md` | Proses dan aturan bisnis (`BR-*`, `RULE-*`) |
| PRD | `UniPath_PRD_v1.0.md` | User journey, kebutuhan produk (`PR-*`), acceptance criteria |
| SRS | `UniPath_SRS_v1.0.md` | Perilaku terukur (`FR-*`, `NFR-*`, `BRU-*`) |
| SAD | `UniPath_System_Architecture_v1.0.md` | Boundary Flutter–Laravel, keamanan, transaksi, alur data |
| DB | `UniPath_ERD_Data_Dictionary_v1.0.md` | Model data, constraints, locking dan lifecycle |
| UC | `UniPath_Use_Case_Diagram_v1.0.md` | Aktor dan use case (`UC-*`), termasuk scope per prioritas |

**Hierarki interpretasi:** keputusan eksplisit RB serta aturan BRD/PRD/SRS menjadi batas. SAD, DB dan UC menerjemahkan keputusan tersebut; bila ditemukan perbedaan, **tandai untuk harmonisasi**, jangan mengubah perilaku bisnis diam-diam. `Must` wajib MVP; `Should` opsional setelah Must stabil; `Could` dapat ditunda; `Pending` belum mempunyai prioritas implementasi. Parameter yang belum final tidak diisi dengan angka fiktif.

## Daftar isi

1. Tujuan, notasi dan batas sistem
2. Katalog aktivitas dan prioritas
3. AD-01 — Akses aplikasi dan otorisasi
4. AD-02 — Navigasi outdoor → indoor (Must)
5. AD-03 — Posisi QR/manual dan Dijkstra lintas lantai (Must)
6. AD-04 — PDR, map matching dan rerouting (Should)
7. AD-05 — Pencarian ruangan dan availability (Must)
8. AD-06 — Pembuatan reservasi dan validasi bentrok atomik (Must)
9. AD-07 — Pembatalan reservasi dan perubahan jadwal/closure (Must)
10. AD-08 — Rekomendasi alternatif jadwal/ruangan (Should)
11. AD-09 — Pembuatan laporan fasilitas (Must)
12. AD-10 — Verifikasi, penanganan, dan dampak kondisi ruang (Must)
13. AD-11 — Publikasi denah/graf/QR oleh admin (Must)
14. AD-12 — Dukungan laporan dan in-app notification (Should)
15. Aturan lintas proses, error handling dan state
16. Matriks skenario alternatif dan error
17. Requirement traceability
18. Checklist verifikasi diagram dan keputusan terbuka
19. Riwayat versi

---

## 1. Tujuan, notasi dan batas sistem

Dokumen ini menjelaskan **urutan aktivitas, keputusan, hasil, dan jalur gagal** untuk proses UniPath. Diagram memakai **Mermaid `flowchart`** agar dapat dibaca pada Markdown/GitHub. Diagram tersebut adalah representasi activity flow, **bukan notasi UML Activity Diagram formal lengkap**. Setiap subgraph bernama `[Pengguna]`, `[Flutter]`, `[Laravel]`, `[Admin Web]`, atau `[MySQL]` menjadi *swimlane logis*; panah menunjukkan aliran kontrol, bukan selalu request HTTP langsung. Diagram sequence API rinci tetap menjadi tanggung jawab SAD dan dokumen API Specification.

**Legenda:** persegi = aktivitas; belah ketupat = keputusan; terminator = awal/akhir. Panah berlabel Ya/Tidak dan jalur kesalahan mencerminkan hasil bercabang. `M` = Must; `S` = Should. **Seluruh data gedung/denah adalah simulasi**, bukan petunjuk rute lapangan terverifikasi. Satu gedung dua lantai dan area sekitar hanya konteks uji awal; model data mendukung banyak gedung.

**Batas tanggung jawab:** Flutter menangani GPS, scan QR, posisi manual, rendering denah, Dijkstra, dan PDR eksperimental. Laravel otoritatif atas autentikasi, publikasi graf, jadwal, ketersediaan, reservasi, laporan, status penutupan dan hak akses. MySQL menyimpan data terstruktur; file foto privat dan denah menggunakan Laravel Storage. Lokasi GPS/PDR tidak disimpan sebagai histori perjalanan di backend.

## 2. Katalog aktivitas dan prioritas

| ID | Proses | Prioritas | Pelaku utama | Hasil sukses |
|---|---|---|---|---|
| AD-01 | Akses/otorisasi | Must | Tamu, Mahasiswa, Dosen, Admin | Fitur sesuai role; session/token benar |
| AD-02 | Outdoor → indoor | Must | Tamu/Mahasiswa/Dosen | Pengguna masuk ke alur navigasi indoor terkonfirmasi |
| AD-03 | QR/manual + Dijkstra | Must | Tamu/Mahasiswa/Dosen | Rute pada graf terpublikasi, atau pesan tidak ada rute |
| AD-04 | PDR/map matching/reroute | Should | Pengguna navigasi | Estimasi posisi/rute terbarui dengan fallback |
| AD-05 | Cari ruangan & availability | Must | Mahasiswa/Dosen | Hasil kondisi dan slot berbasis jadwal, bukan okupansi fisik |
| AD-06 | Reservasi atomik | Must | Mahasiswa/Dosen | Satu reservasi valid dikonfirmasi; konflik ditolak |
| AD-07 | Batalkan/ubah dan closure | Must | Pemilik/Admin | State ketersediaan konsisten dan riwayat terjaga |
| AD-08 | Rekomendasi alternatif | Should | Mahasiswa/Dosen | Kandidat waktu/ruang valid saat pencarian |
| AD-09 | Buat laporan kerusakan | Must | Mahasiswa/Dosen | Laporan pending + foto privat |
| AD-10 | Verifikasi/penanganan | Must | Admin | Status berurutan; closure eksplisit jika perlu |
| AD-11 | Publikasi denah/graf | Must | Admin | Hanya graf valid/published dapat diakses publik |
| AD-12 | Dukungan laporan/notifikasi | Should | Mahasiswa/Dosen/Admin | Support unik dan notifikasi dalam aplikasi bila diterapkan |

> **Tidak memasukkan** chatbot AI, QR check-in/out reservasi, penentuan lantai otomatis dari GPS, penghapusan otomatis booking terkena penutupan, atau pelacakan posisi historis.

---

## 3. AD-01 — Akses aplikasi dan otorisasi (Must)

**Pra-kondisi:** aplikasi Flutter/website admin dapat dijalankan; akun akademik dan admin berasal dari seeder/pengelolaan admin. **Pasca-kondisi:** tamu hanya mendapat fungsi publik; mahasiswa/dosen memakai token mobile; admin memakai session web. Tidak ada registrasi mandiri.

```mermaid
flowchart TD
    Start([Buka UniPath]) --> Platform{Kanal akses?}
    Platform -->|Flutter| Welcome[Welcome / pemilihan masuk]
    Platform -->|Admin Web| AdminLogin[Form login admin]
    Welcome --> Choice{Lanjut sebagai tamu?}
    Choice -->|Ya| Guest[Mode tamu]
    Guest --> Public[Navigasi dan info gedung publik]
    Public --> EndGuest([Selesai / lanjut jelajah])
    Choice -->|Tidak| Cred[Input NIM atau NIP dan password]
    Cred --> Api[Laravel verifikasi identitas dan role]
    Api --> Valid{Kredensial valid?}
    Valid -->|Tidak| LoginErr[Pesan aman / percobaan ulang; rate limit]
    LoginErr --> Cred
    Valid -->|Ya| Role{Role akademik sesuai?}
    Role -->|Tidak| Denied[Tolak akses / akun tidak berhak]
    Role -->|Ya| Token[Buat token Sanctum]
    Token --> Secure[Simpan token di secure storage]
    Secure --> Acad[Beranda sesuai mahasiswa / dosen]
    AdminLogin --> SessionCheck[Laravel verifikasi kredensial + role admin]
    SessionCheck --> AdminValid{Admin sah?}
    AdminValid -->|Tidak| AdminErr[Pesan login gagal; retry aman]
    AdminErr --> AdminLogin
    AdminValid -->|Ya| Session[Buat session web terlindungi]
    Session --> Web[Dashboard admin]
    Acad --> Guard[Pemeriksaan otorisasi ulang pada API privat]
    Web --> Guard
    Guard --> Authz{Berhak atas aksi / objek?}
    Authz -->|Tidak| Forbidden[Tolak 401 / 403 tanpa bocor data]
    Authz -->|Ya| Success([Lanjut fitur])
    Denied --> End([Selesai])
    Forbidden --> End
```

**Jalur alternatif/error:** tidak ada jaringan = tampilkan gagal koneksi dan opsi coba lagi; token kedaluwarsa = minta autentikasi ulang; akses milik pengguna lain = backend menolak. Menyembunyikan menu bukan pengganti otorisasi server-side. Pada logout, token/session bersangkutan dibatalkan.

**Rujukan:** `UC-001/002/029`, `FR-001–007`, `NFR-001–006`, `BRU-001/002`, `PR-001`.

---

## 4. AD-02 — Navigasi outdoor → indoor (Must)

**Pra-kondisi:** gedung tujuan berstatus *published*; peta outdoor bisa diakses. **Pasca-kondisi:** posisi masuk/awal indoor **dikonfirmasi** dengan QR atau pilihan manual; GPS tidak dipakai menentukan lantai. Rute outdoor memerlukan penyedia routing yang belum dikunci; OpenStreetMap sendiri bukan layanan routing.

```mermaid
flowchart TD
    Start([Pengguna memilih tujuan]) --> PublicCheck{Gedung published?}
    PublicCheck -->|Tidak| Unavailable[Tujuan tidak tersedia; jangan tampilkan graf draft]
    PublicCheck -->|Ya| Map[Flutter tampilkan peta outdoor]
    Map --> Location{Izin GPS dan lokasi tersedia?}
    Location -->|Ya| GPS[Ambil posisi GPS sementara]
    Location -->|Tidak| NoGPS[Pesan izin/lokasi; opsi cari atau pilih titik manual]
    GPS --> Outdoor[Petunjuk menuju area gedung sesuai dukungan routing]
    NoGPS --> ManualOutside[Pilih awal / tujuan secara manual]
    ManualOutside --> Outdoor
    Outdoor --> Network{Tile atau data rute dapat diakses?}
    Network -->|Tidak| NetworkErr[Tampilkan keterbatasan outdoor; info lokasi / ulangi]
    Network -->|Ya| Near{Pengguna mendekati gedung atau scan QR masuk?}
    Near -->|Belum| Outdoor
    Near -->|Ya| Confirm{Konfirmasi masuk gedung?}
    Confirm -->|Tidak| Outdoor
    Confirm -->|Ya| Initial[Pilih/scan posisi awal indoor]
    Initial --> Floor[Konfirmasi lantai secara manual]
    Floor --> Indoor[Ambil graf indoor terpublikasi]
    Indoor --> Next([Lanjut AD-03])
    Unavailable --> Stop([Selesai])
    NetworkErr --> Stop
```

**Catatan:** saat rute outdoor tidak tersedia, UI **tidak boleh mengarang instruksi**. Dekat gedung hanya pemicu konfirmasi, bukan pembuktian telah berada di dalam; posisi GPS tidak menetapkan lantai. Denah simulasi harus berlabel jelas.

**Rujukan:** `UC-003/004/005/006/007/008`, `FR-008–013`, `FR-017/018`, `BRU-003/004`, `NFR-013/017`.

---

## 5. AD-03 — QR/manual dan Dijkstra lintas lantai (Must)

**Pra-kondisi:** gedung/floor/graf dipublikasikan, koneksi tersedia untuk memperoleh dataset, node dan edge valid. **Pasca-kondisi:** rute ditampilkan melalui edge aktif atau UI menyatakan tidak ada rute. QR hanya menunjukkan checkpoint; **bukan token login**.

```mermaid
flowchart TD
    Start([Mulai navigasi indoor]) --> Acquire[Ambil denah, node, edge, QR published dari API]
    Acquire --> Data{Data valid dan lengkap?}
    Data -->|Tidak| DataErr[Gagal memuat / data tidak valid; coba lagi]
    Data -->|Ya| Origin{Metode penentuan posisi?}
    Origin -->|Scan QR| Camera[Izin kamera dan scan QR]
    Origin -->|Manual| Manual[Pilih titik awal di denah]
    Camera --> Code{Kode checkpoint aktif dan sesuai gedung?}
    Code -->|Tidak| QRFail[QR salah / tak dikenal; pindah ke manual atau ulang scan]
    QRFail --> Origin
    Code -->|Ya| SetOrigin[Gunakan node checkpoint]
    Manual --> ValidOrigin{Titik/node awal valid?}
    ValidOrigin -->|Tidak| OriginErr[Minta pilih titik lain]
    OriginErr --> Manual
    ValidOrigin -->|Ya| SetOrigin
    SetOrigin --> Floor[Konfirmasi lantai awal dan tujuan]
    Floor --> Target[Pilih tujuan berupa node ruangan/lokasi]
    Target --> Route[Flutter jalankan Dijkstra: bobot nonnegatif, edge aktif]
    Route --> Found{Rute ada?}
    Found -->|Tidak| NoRoute[Pesan tidak ada rute; pilih tujuan/awal lain]
    NoRoute --> Target
    Found -->|Ya| Draw[Gambar jalur, panah, teks dan estimasi jarak]
    Draw --> Multi{Ada transisi lantai?}
    Multi -->|Ya| Connector[Instruksi menuju tangga/lift via cross-floor edge]
    Connector --> FloorConfirm{Pengguna mengonfirmasi lantai baru?}
    FloorConfirm -->|Tidak| Hold[Tahan asumsi lantai; instruksi konfirmasi]
    Hold --> FloorConfirm
    FloorConfirm -->|Ya| Resume[Lanjut pada lantai yang dipilih]
    Multi -->|Tidak| Resume
    Resume --> Arrived{Tujuan telah dikonfirmasi?}
    Arrived -->|Tidak| Draw
    Arrived -->|Ya| End([Navigasi selesai])
    DataErr --> Stop([Selesai / coba lagi])
```

**Aturan graf:** `navigation_nodes` pada floor, koordinat X/Y ternormalisasi `0–1`; `navigation_edges` dengan jarak meter, arah, status dan konektor antarlantai. Edge nonaktif dikeluarkan, bobot harus nonnegatif, konektor lintas lantai tidak memakai proyeksi 2D saja. Pilihan awal/tujuan harus bersesuaian dengan graf published dan relasi lokasi yang ada. **Tidak ada kewajiban scan berulang**; QR diperlukan saat inisialisasi/koreksi.

**Jalur error penting:** QR ditolak/izin kamera ditolak → manual; graf belum terpublikasi → tidak dinavigasi; tidak ada rute → pilihan ulang, bukan garis lurus palsu; perpindahan lantai tanpa konfirmasi → jangan otomatis berpindah.

**Rujukan:** `UC-005–009`, `UC-033–036`, `FR-012–021`, `FR-055–059`, `BRU-003/004`, `NFR-015/017`.

---

## 6. AD-04 — PDR, map matching, auto rerouting (Should)

**Bersyarat:** hanya dijalankan apabila fitur Should diimplementasikan dan sudah dapat diuji pada area simulasi. Tidak menjadi prasyarat AD-03. Sensor bukan sumber posisi presisi.

```mermaid
flowchart TD
    Start([Navigasi indoor aktif]) --> Enabled{PDR tersedia dan dipilih?}
    Enabled -->|Tidak| Fallback[Gunakan QR / posisi manual]
    Enabled -->|Ya| Sensor{Izin dan sensor mendukung?}
    Sensor -->|Tidak| Fallback
    Sensor -->|Ya| Init[Kalibrasi awal melalui QR/manual dan lantai]
    Init --> Read[Baca langkah + estimasi heading dari sensor]
    Read --> Estimate[Estimasi perpindahan relatif dan tingkat ketidakpastian]
    Estimate --> Match[Map matching ke koridor/edge yang sesuai]
    Match --> Confidence{Estimasi masih memadai?}
    Confidence -->|Tidak| Recalibrate[Minta koreksi via QR/manual]
    Recalibrate --> Init
    Confidence -->|Ya| Deviate{Penyimpangan cukup menurut ambang konfigurasi?}
    Deviate -->|Tidak| Continue[Perbarui marker estimasi, rute tetap]
    Deviate -->|Ya| Recalc[Hitung ulang Dijkstra pada graf aktif]
    Recalc --> Possible{Rute baru tersedia?}
    Possible -->|Tidak| Warn[Informasikan tidak ada rute baru; pilih koreksi/tujuan]
    Possible -->|Ya| Continue
    Continue --> Done{Tujuan tercapai / pengguna berhenti?}
    Done -->|Tidak| Read
    Done -->|Ya| End([Akhiri sesi estimasi])
    Warn --> Fallback
    Fallback --> EndFallback([Navigasi QR/manual tetap tersedia])
```

**Batas:** posisi harus ditandai *estimasi eksperimental*, tidak dinyatakan akurat; ambang deteksi langkah, skala panjang langkah, heading, confidence dan reroute **belum ditetapkan**. Tidak menyimpan histori koordinat GPS/PDR di server. Perubahan lantai tetap memerlukan konfirmasi manual.

**Rujukan:** `UC-039/040`, `FR-064/065`, `NFR-008/017/022`, RB §4, SAD §7.

---

## 7. AD-05 — Room Finder dan perhitungan availability (Must)

**Pra-kondisi:** mahasiswa/dosen login. Ketersediaan dinilai **untuk interval waktu tertentu**, bukan berdasarkan kehadiran fisik. Status ruang mencakup status operasional yang disimpan serta jadwal, reservasi, closure dan policy yang dihitung.

```mermaid
flowchart TD
    Start([Mahasiswa / dosen mencari ruangan]) --> Auth{Token dan role valid?}
    Auth -->|Tidak| AuthFail[Minta login / akses ditolak]
    Auth -->|Ya| Filter[Pilih tanggal, interval, kapasitas / tipe jika perlu]
    Filter --> Input{Interval dan filter valid?}
    Input -->|Tidak| InputErr[Tampilkan validasi pada field]
    InputErr --> Filter
    Input -->|Ya| Query[Flutter meminta availability ke Laravel]
    Query --> Backend[Laravel baca ruang + policy + jadwal berulang + exception]
    Backend --> Reservation[Baca booking aktif, closure, status operasional]
    Reservation --> Evaluate[Hitung status untuk interval dan kapasitas]
    Evaluate --> Result{Hasil tersedia?}
    Result -->|Kosong| Empty[Empty state dan opsi ubah filter]
    Empty --> Filter
    Result -->|Ada| List[Tampilkan daftar / denah; status dan alasan yang boleh dibagikan]
    List --> Select[Pilih detail ruang, jadwal, kondisi fasilitas, foto]
    Select --> Intent{Ingin reservasi?}
    Intent -->|Tidak| End([Selesai])
    Intent -->|Ya| ToBook([Lanjut AD-06])
    Query -.-> NetErr[Jika koneksi/error: retry, jangan mengarang status]
    NetErr --> End
```

**Aturan:** kelas/laboratorium memiliki kebijakan berbeda; kondisi kerusakan tidak selalu berarti ruangan ditutup, hanya admin dapat menetapkan pembatasan terverifikasi. Contoh jam terisi adalah jadwal administratif, **bukan okupansi aktual**.

**Rujukan:** `UC-010/011`, `FR-022–025`, `FR-047/048`, `BRU-006/008/012`, `PR-005`.

---

## 8. AD-06 — Reservasi dan validasi bentrok atomik (Must)

**Pra-kondisi:** mahasiswa/dosen login dan memilih ruang yang mengizinkan reservasi. Data tujuan: kelas pengganti, belajar kelompok, rapat, kegiatan akademik. Field dosen/kelas/mata kuliah diisi **jika relevan** dengan tujuan. Backend adalah sumber kebenaran tunggal.

```mermaid
flowchart TD
    Start([Buka formulir reservasi]) --> Form[Isi tujuan, tanggal, mulai/akhir, jumlah mahasiswa, identitas akademik relevan]
    Form --> FrontCheck{Input form valid?}
    FrontCheck -->|Tidak| FrontErr[Pesan field invalid; koreksi]
    FrontErr --> Form
    FrontCheck -->|Ya| Send[Flutter kirim request autentikasi]
    Send --> Auth{Role dan kepemilikan aksi valid?}
    Auth -->|Tidak| Forbidden[Tolak 401 / 403]
    Auth -->|Ya| Rules{Batas reservasi, jam, kapasitas, kebijakan valid?}
    Rules -->|Tidak| Reject[Alasan gagal yang aman]
    Rules -->|Ya| Begin[Mulai transaksi DB]
    Begin --> Lock[Lock sumber daya relevan secara konsisten: ruang dan dosen/kelas jika relevan]
    Lock --> Locked{Lock berhasil?}
    Locked -->|Tidak| Retry[Rollback; respons busy/retry terbatas]
    Locked -->|Ya| Recheck[Baca ulang recurring schedule + exception + booking + closure + policy]
    Recheck --> Conflict{Bentrok interval / aturan berubah?}
    Conflict -->|Ya| Rollback[Rollback, tanpa reservasi terkonfirmasi]
    Rollback --> Reject
    Conflict -->|Tidak| Insert[Simpan reservasi terkonfirmasi]
    Insert --> Commit{Commit berhasil?}
    Commit -->|Tidak| StoreErr[Rollback/error aman dan status akhir harus diverifikasi]
    Commit -->|Ya| Success[Balas bukti/identitas reservasi dan tampilkan riwayat]
    Success --> End([Selesai])
    Reject --> OptionalAlt{Fitur alternatif tersedia?}
    OptionalAlt -->|Ya| Alternatives([Lanjut AD-08])
    OptionalAlt -->|Tidak| Fix[Ubah pilihan / kembali ke pencarian]
    Fix --> Form
    Forbidden --> EndFail([Selesai])
    Retry --> EndFail
    StoreErr --> EndFail
```

### Penjelasan boundary atomik

1. Validasi UI hanya untuk pengalaman pengguna; **semua aturan harus diuji lagi di Laravel**.
2. Rentang bentrok: `existing_start < requested_end AND existing_end > requested_start`. Slot tepat bersebelahan tidak bentrok kecuali ada kebijakan buffer yang ditentukan kemudian.
3. Kunci sumber daya relevan **sebelum pemeriksaan final**, gunakan urutan lock konsisten agar booking A/B bertentangan tidak dapat keduanya berhasil. **Mengunci hanya baris booking yang sudah ada tidak cukup** ketika belum ada booking untuk slot tersebut; gunakan kunci sumber daya stabil sebagaimana DB §7.
4. Pengecekan ulang meliputi ruangan, kelas/dosen relevan, kapasitas, batas pengguna, jam operasional, penutupan, jadwal berulang dan exception tanggal. Perubahan jadwal/closure admin harus memakai disiplin konsistensi yang sama.
5. Hanya satu commit sukses untuk dua permintaan yang bertentangan; error commit atau timeout **tidak boleh ditafsirkan otomatis gagal/berhasil** tanpa memeriksa state akhir.
6. **Default numerik belum final:** jumlah reservasi aktif, durasi, horizon, buffer, granularitas slot dan jam operasional harus berasal dari konfigurasi yang disepakati; jangan hardcode angka ilustratif.

**Jalur error:** 401/403 = akses; 422 = validasi; 409 = slot konflik; lock contention/deadlock = rollback + retry terbatas/penjelasan; network timeout = jangan membuat duplikasi request secara buta, verifikasi status melalui server.

**Rujukan:** `UC-012/013/014`, `FR-026–032/035`, `NFR-007/016`, `BRU-005–008`, `DB §7`, `SAD §8`.

---

## 9. AD-07 — Pembatalan dan perubahan jadwal/penutupan (Must)

**Tujuan:** memastikan perubahan dari pemilik/admin mengubah availability tanpa menghapus histori atau melanggar otorisasi. **Penanganan booking yang telah terkonfirmasi ketika ruangan ditutup/jadwal diubah belum final**: wajib tampilkan konflik untuk keputusan admin; **jangan membatalkan otomatis**.

```mermaid
flowchart TD
    Start([Permintaan perubahan]) --> Kind{Jenis aksi?}
    Kind -->|Batalkan booking| CancelAuth{Pemilik booking atau admin?}
    CancelAuth -->|Tidak| Deny[Tolak tanpa mengubah data]
    CancelAuth -->|Ya| Confirm[Konfirmasi pembatalan]
    Confirm --> Agree{Disetujui?}
    Agree -->|Tidak| Stop([Selesai tanpa perubahan])
    Agree -->|Ya| CancelTx[Transaksi: lock sumber daya, ubah status booking, simpan histori]
    CancelTx --> CancelOK{Commit berhasil?}
    CancelOK -->|Tidak| Fail[Rollback / beri pesan error]
    CancelOK -->|Ya| Availability[Ketersediaan dihitung ulang pada pembacaan berikutnya]
    Kind -->|Jadwal/closure admin| AdminAuth{Admin sah?}
    AdminAuth -->|Tidak| Deny
    AdminAuth -->|Ya| Lock[Transaksi dan locking sumber daya terdampak]
    Lock --> Recheck[Periksa konflik jadwal/booking/closure relevan]
    Recheck --> Existing{Ada booking aktif terdampak?}
    Existing -->|Ya| Flag[Tandai konflik untuk keputusan admin; jangan auto-cancel]
    Flag --> Decision{Keputusan admin sesuai kebijakan yang disahkan?}
    Decision -->|Belum ada| Keep[Tunda penerapan konflik/eskalasi; jangan ubah diam-diam]
    Decision -->|Sudah ada| Apply[Ubah jadwal atau closure secara konsisten]
    Existing -->|Tidak| Apply
    Apply --> TxOK{Commit berhasil?}
    TxOK -->|Tidak| Fail
    TxOK -->|Ya| Availability
    Availability --> Notify[Jika modul notifikasi Should aktif, buat notifikasi pihak terdampak]
    Notify --> End([Selesai dan lihat data terbaru])
    Keep --> Stop
    Deny --> Stop
    Fail --> Stop
```

**Catatan:** cabang “keputusan admin” tidak menetapkan prosedur baru pembatalan; ia menandai **open decision** dari SRS/SAD. Pada MVP, penutupan administratif yang tidak berbenturan dengan booking dapat dilakukan; kasus konflik harus ditangani eksplisit. Booking berstatus dibatalkan tetap disimpan untuk riwayat. Perubahan tidak membuat ruangan “bebas” bila masih ada penghalang lain.

**Rujukan:** `UC-015–018/027`, `FR-033/034/046/047/050–052`, `BRU-007/008/012`, `DB §7.3`.

---

## 10. AD-08 — Rekomendasi waktu/ruangan alternatif (Should)

**Bersyarat:** tidak memblokir reservasi Must; kandidat bukan slot terjamin sampai diproses oleh AD-06.

```mermaid
flowchart TD
    Start([Slot pilihan tidak valid / pengguna meminta alternatif]) --> Need[Ambil tanggal, durasi, kapasitas, kelas/dosen bila relevan]
    Need --> Candidates[Laravel buat kandidat waktu/ruangan dari data tersedia]
    Candidates --> Filter[Filter kebijakan, jam, closure, jadwal recurring+exception, konflik ruang/dosen/kelas]
    Filter --> Any{Kandidat valid pada saat pengecekan?}
    Any -->|Tidak| Empty[Tampilkan tidak ada alternatif; ubah filter]
    Any -->|Ya| Rank[Urutkan kandidat menurut kriteria relevan yang disepakati]
    Rank --> Show[Tampilkan pilihan waktu/ruang dan catatan sementara]
    Show --> Pick{Pengguna memilih kandidat?}
    Pick -->|Tidak| End([Selesai])
    Pick -->|Ya| Rebook[Kirim reservasi melalui validasi atomik AD-06]
    Rebook --> Changed{Masih valid saat commit?}
    Changed -->|Tidak| Refresh[Tampilkan konflik terbaru dan cari ulang]
    Refresh --> Candidates
    Changed -->|Ya| Success([Reservasi berhasil])
    Empty --> End
```

Algoritma alternatif berdasarkan penyaringan dan pemeriksaan interval biasa; **bukan AI**, dan tidak boleh melewati validasi ulang atomik. Kriteria pemeringkatan tidak ditetapkan oleh RB dan harus dicatat sebagai parameter rancangan jika diperlukan.

**Rujukan:** `UC-041`, `FR-066`, `PR-016`, `SAD §8.3`.

---

## 11. AD-09 — Pembuatan laporan fasilitas (Must)

**Pra-kondisi:** mahasiswa/dosen sudah login. Lokasi dapat berupa ruangan atau area umum (koridor, toilet, tangga) melalui pilihan manual, scan QR, atau denah. Minimal satu foto **wajib**; file bukti disimpan privat. Guest tidak berhak melapor.

```mermaid
flowchart TD
    Start([Pengguna buka laporan fasilitas]) --> Auth{Login mahasiswa/dosen?}
    Auth -->|Tidak| Deny[Login diperlukan / akses ditolak]
    Auth -->|Ya| Location{Pilih cara menentukan lokasi}
    Location -->|Manual| SelectLoc[Pilih gedung/lantai/ruang atau area umum]
    Location -->|Scan QR| Scan[Scan QR checkpoint]
    Location -->|Denah| Pin[Pilih lokasi valid pada denah]
    Scan --> QRValid{QR dikenal dan aktif?}
    QRValid -->|Tidak| QRErr[QR invalid; ulang scan atau pilih manual]
    QRErr --> Location
    QRValid -->|Ya| SelectLoc
    Pin --> SelectLoc
    SelectLoc --> Input[Isi kategori, deskripsi, minimal satu foto]
    Input --> Safety{Kerusakan berbahaya / keamanan?}
    Safety -->|Ya| Alert[Tampilkan anjuran hubungi petugas langsung; bukan emergency service]
    Safety -->|Tidak| Validate
    Alert --> Validate{Lokasi, kategori, teks, file valid?}
    Validate -->|Tidak| FormErr[Field/foto bermasalah; koreksi]
    FormErr --> Input
    Validate -->|Ya| Upload[Laravel periksa auth, file MIME/ukuran, lokasi dan simpan privat]
    Upload --> Stored{Penyimpanan berhasil?}
    Stored -->|Tidak| UploadErr[Pesan upload/server gagal; retry aman]
    Stored -->|Ya| Pending[Simpan laporan menunggu verifikasi dan referensi foto]
    Pending --> Success[ID laporan + tampilan riwayat pribadi]
    Success --> End([Selesai])
    Deny --> Stop([Selesai])
    UploadErr --> Stop
```

**Kategori resmi:** AC dan ventilasi; proyektor; komputer; meja dan kursi; listrik dan lampu; toilet dan sanitasi; kerusakan bangunan; keamanan fasilitas. Jangan otomatis menutup ruangan setelah pengiriman laporan. Deteksi laporan serupa dan dukungan pengguna merupakan alur Should (AD-12); pelaporan Must tetap tersedia.

**Rujukan:** `UC-019–023`, `FR-036–041`, `NFR-002/004/006`, `BRU-009/011/015`.

---

## 12. AD-10 — Verifikasi, penanganan dan dampak ke ruangan (Must)

**Pra-kondisi:** admin sah membuka laporan. **State machine wajib**: `menunggu verifikasi → diverifikasi → dalam perbaikan → selesai`; atau `menunggu verifikasi → ditolak` dengan alasan. Urgensi hanya admin. Riwayat transisi menyimpan waktu/aktor. Status ruang dipengaruhi **keputusan admin yang eksplisit setelah verifikasi**, bukan laporan mentah.

```mermaid
flowchart TD
    Start([Admin buka antrean laporan]) --> Read[Baca detail, lokasi dan bukti privat]
    Read --> Verify{Terima laporan?}
    Verify -->|Tidak| Reason{Alasan penolakan diisi?}
    Reason -->|Tidak| ReasonErr[Minta alasan penolakan]
    ReasonErr --> Verify
    Reason -->|Ya| Rejected[Transisi: menunggu verifikasi ke ditolak; simpan histori]
    Verify -->|Ya| Priority[Tentukan urgensi; verifikasi laporan]
    Priority --> Verified[Transisi: menunggu verifikasi ke diverifikasi; simpan histori]
    Verified --> Close{Perlu membatasi / menutup ruang?}
    Close -->|Ya| Explicit[Admin pilih closure dan periksa booking terdampak]
    Explicit --> Conflicts{Ada booking aktif terdampak?}
    Conflicts -->|Ya| Resolve[Tandai untuk keputusan admin; jangan auto-cancel]
    Resolve --> Ready{Aturan penanganan sudah diputuskan?}
    Ready -->|Belum| NoAuto[Biarkan konflik terbuka / tindak lanjut admin]
    Ready -->|Ya| Closure[Catat closure eksplisit yang konsisten]
    Conflicts -->|Tidak| Closure
    Close -->|Tidak| Repair
    Closure --> Repair[Admin ubah status ke dalam perbaikan; simpan histori]
    NoAuto --> Repair
    Repair --> Done{Perbaikan dinyatakan selesai?}
    Done -->|Tidak| Repair
    Done -->|Ya| Note{Catatan penyelesaian terisi?}
    Note -->|Tidak| NoteErr[Wajib isi catatan]
    NoteErr --> Note
    Note -->|Ya| Completed[Transisi: dalam perbaikan ke selesai; foto opsional]
    Completed --> CheckClosures[Periksa closure lain; jangan otomatis membuka semua pembatasan]
    CheckClosures --> Availability[Room Finder membaca status operasional dan closure terkini]
    Rejected --> History[Riwayat status tersimpan dan dapat dipantau pelapor]
    Availability --> History
    History --> Notify[Jika notifikasi Should aktif, kirim status in-app]
    Notify --> End([Selesai])
```

**Akses dan privasi:** admin dan pemilik melihat detail sesuai hak; pengguna login lain hanya ringkasan tanpa identitas pelapor dan tanpa foto bukti privat. Penyelesaian laporan tidak berarti semua closure ruang otomatis selesai; closure yang masih berlaku tetap dihormati. Penutupan area umum di luar ruangan tidak secara otomatis menjadi closure kelas tertentu tanpa relasi/keputusan eksplisit.

**Rujukan:** `UC-024–028`, `FR-042–048`, `BRU-010–012`, `DB §9`, `SAD §9`.

---

## 13. AD-11 — Publikasi denah dan graf oleh admin (Must)

**Pra-kondisi:** admin login ke Laravel web. Level 2 berarti upload denah lalu **klik untuk node**; edge melalui **form** (bukan editor CAD). Publikasi harus menolak data tanpa hubungan graf valid dan tidak memperlihatkan draft kepada klien publik.

```mermaid
flowchart TD
    Start([Admin buka pengelolaan peta]) --> Building[Tambah gedung + koordinat geografis: draft]
    Building --> Floors[Tambah lantai + upload denah + ukuran/skala ilustratif]
    Floors --> Rooms[Tambah ruang/lokasi termasuk konektor tangga/lift]
    Rooms --> Click[Klik pada denah untuk node dengan koordinat X/Y 0–1]
    Click --> Edges[Tambah edge via formulir: sumber, tujuan, jarak, arah, jenis, aktif]
    Edges --> QR[Atur checkpoint QR acak unik pada node strategis]
    QR --> Save[Simpan draft]
    Save --> Validate[Admin minta validasi publikasi]
    Validate --> Meta{Gedung/lantai/denah/skala/ruang lengkap?}
    Meta -->|Tidak| Invalid[Berikan daftar error; tetap draft]
    Meta -->|Ya| References{Node, edge, bobot dan floor connector valid?}
    References -->|Tidak| Invalid
    References -->|Ya| Reachability{Destinasi yang dituju terhubung sesuai graf aktif?}
    Reachability -->|Tidak| Invalid
    Reachability -->|Ya| Confirm{Admin setuju publikasi?}
    Confirm -->|Tidak| Save
    Confirm -->|Ya| Publish[Simpan status published secara konsisten]
    Publish --> API[API navigasi publik melayani versi data published]
    API --> End([Peta siap untuk demo simulasi])
    Invalid --> Fix[Admin perbaiki denah/node/edge/QR]
    Fix --> Save
```

**Pemeriksaan minimal:** metadata gedung/dua lantai dan denah/skala, relasi node dan edge ke lantai/gedung yang benar, X/Y dalam `0–1`, jarak nonnegatif/bermeter, konektor antar-lantai valid, QR unik/aktif, jalur yang ditawarkan benar-benar dapat dilalui, dan status published. Validasi graf tidak boleh menyamakan “ada node” dengan “semua tujuan terhubung”. Alur ini **tidak memutuskan** mekanisme versioning/rollback publikasi yang belum ada dalam baseline.

**Rujukan:** `UC-031–036`, `FR-054–059`, `BRU-004`, `NFR-015/017`, `DB §8`, `SAD §6.2`.

---

## 14. AD-12 — Laporan serupa dan in-app notification (Should)

Fitur berikut tidak menghambat proses Must untuk membuat laporan dan menangani status. Notifikasi hanya **dalam aplikasi** saat aplikasi aktif/dibuka/refresh; tanpa klaim push saat aplikasi tertutup.

### 14.1 Dukung laporan aktif yang serupa (Should)

```mermaid
flowchart TD
    Start([Pengguna melaporkan kendala serupa]) --> Search[Cari laporan aktif di lokasi/fasilitas/kategori relevan]
    Search --> Found{Laporan aktif serupa ada?}
    Found -->|Tidak| New([Gunakan form laporan AD-09])
    Found -->|Ya| Summary[Lihat ringkasan tanpa identitas/foto privat]
    Summary --> Support{Pilih dukung laporan?}
    Support -->|Tidak| New
    Support -->|Ya| Once{Pengguna sudah mendukung laporan itu?}
    Once -->|Ya| Already[Beritahu dukungan sudah tercatat]
    Once -->|Tidak| Insert[Simpan dukungan unik per user+laporan]
    Insert --> Evidence{Tambah bukti foto?}
    Evidence -->|Ya| Upload[Validasi dan simpan foto privat]
    Evidence -->|Tidak| Done([Dukungan tercatat])
    Upload --> Done
    Already --> Done
```

**Rujukan:** `UC-046`, `FR-072`, `BRU-013`, DB `report_supports`.

### 14.2 Perubahan status dan notifikasi dalam aplikasi (Should)

```mermaid
flowchart TD
    Start([Perubahan bisnis yang berhasil disimpan]) --> Event{Jenis event didukung?}
    Event -->|Laporan/status| Report[Laporan berubah]
    Event -->|Reservasi/jadwal/closure| Booking[Reservasi atau lokasi terdampak]
    Event -->|Reminder/feedback| Reminder[Reminder atau permintaan feedback]
    Event -->|Tidak| End([Selesai])
    Report --> Recipients[Identifikasi penerima sah menurut ownership/role]
    Booking --> Recipients
    Reminder --> Recipients
    Recipients --> Persist[Simpan notifikasi privat saat modul tersedia]
    Persist --> Active{Aplikasi aktif / dibuka / di-refresh?}
    Active -->|Tidak| Later[Tersedia untuk dibaca saat aplikasi berikutnya dibuka]
    Active -->|Ya| Display[Tampilkan Notification Center via refresh/polling selektif]
    Later --> End
    Display --> End
```

**Rujukan:** `UC-045`, `FR-070/071`, `BRU-014`, RB §7. Fitur pesan admin dan feedback penyelesaian termasuk Could dan **tidak** dijadikan gate pada flow Must.

---

## 15. Aturan lintas proses dan error handling

### 15.1 Aturan invariants

| ID | Invariant yang wajib dijaga | Dampak pada diagram |
|---|---|---|
| INV-01 | Tamu hanya memperoleh navigasi/infomasi publik | AD-01/02/03 |
| INV-02 | Draft/invalid tidak pernah menjadi graf navigasi publik | AD-02/03/11 |
| INV-03 | GPS tidak menetapkan lantai; perlu konfirmasi pengguna | AD-02/03/04 |
| INV-04 | Dijkstra mengabaikan edge nonaktif dan memakai bobot nonnegatif | AD-03/11 |
| INV-05 | Booking yang bertentangan tidak boleh sama-sama confirmed | AD-06/07 |
| INV-06 | Booking diputuskan oleh Laravel atas data jadwal/closure terbaru | AD-05/06/07/08 |
| INV-07 | Laporan minimal satu foto; lokasinya bisa ruang/area umum | AD-09 |
| INV-08 | Laporan mentah tidak menutup ruang; closure merupakan keputusan admin setelah verifikasi | AD-09/10/07 |
| INV-09 | Transisi status, penolakan dan penyelesaian mengikuti aturan | AD-10 |
| INV-10 | Identitas/foto pelapor privat; ringkasan publik terbatas bagi pengguna akademik | AD-09/10/12 |
| INV-11 | PDR eksperimen dan notifikasi in-app tidak menjadi dependensi Must | AD-03/04/12 |
| INV-12 | Tidak ada histori lokasi GPS/PDR di server; waktu kejadian UTC dan jadwal lokal WIB | Semua |

### 15.2 Penanganan state UI

Semua aktivitas Must harus memiliki **loading**, **empty** (jika dapat terjadi), **validation error**, **network failure**, **authorization error**, dan **success** dengan pesan yang membantu pengguna. Status tidak boleh hanya dibedakan oleh warna. Pada operasi tulis yang timeout, UI jangan menyimpulkan server pasti gagal; untuk reservasi/laporan, cek status akhir sebelum melakukan pengulangan agar tidak terjadi duplikasi. Detail kode HTTP/payload final mengikuti `API Specification`, bukan dikunci oleh diagram ini.

### 15.3 Boundary transaksi dan privasi

- **Write authority:** CRUD pengelolaan, reservasi, verifikasi laporan dan publikasi peta berlangsung di Laravel; klien tidak boleh memilih status administrasi langsung.
- **Atomic booking:** rentang waktu dikonversi sesuai timezone, dan lock meliputi sumber daya konflik; pengubahan jadwal/closure harus menegakkan aturan konsistensi yang sama.
- **Penyimpanan file:** metadata/path pada MySQL, blob pada Laravel Storage; akses bukti privat melalui pemeriksaan otorisasi, bukan URL publik.
- **Online:** tidak ada janji offline penuh; polling selektif ketika aktif dan refresh saat membuka halaman.
- **Simulasi:** denah dan data dummy jelas ditandai; tidak ada klaim keadaan fisik sebenarnya.

---

## 16. Matriks skenario alternatif dan error

| Kode | Proses | Kondisi | Perilaku yang diharapkan | Prioritas |
|---|---|---|---|---|
| EX-01 | AD-01 | Token tidak ada/kedaluwarsa | Login ulang, API privat 401/403 | M |
| EX-02 | AD-02 | Izin GPS ditolak | Posisi awal manual/QR tanpa klaim GPS | M |
| EX-03 | AD-02 | Data outdoor/routing tidak ada | Pesan layanan tidak tersedia, tidak mengarang rute | M |
| EX-04 | AD-03 | QR tidak valid/tidak aktif | Peringatan, opsi scan ulang/manual | M |
| EX-05 | AD-03 | Graf draft/invalid | Tidak tampil di API navigasi publik | M |
| EX-06 | AD-03 | Jalur tidak ada/edge nonaktif | Tidak ada rute, tawarkan ganti awal/tujuan | M |
| EX-07 | AD-03 | Perpindahan lantai | Butuh konfirmasi manual | M |
| EX-08 | AD-04 | Sensor/kalibrasi PDR gagal | Fallback QR/manual; label estimasi | S |
| EX-09 | AD-05 | Slot dalam jadwal tetapi ada closure | Tidak tersedia untuk reservasi | M |
| EX-10 | AD-06 | Bentrok ruangan/dosen/kelas relevan | Tolak sebelum commit, alasan aman | M |
| EX-11 | AD-06 | Dua request simultan | Lock dan recheck, tidak dua sukses bertentangan | M |
| EX-12 | AD-06 | Batas/kebijakan/kapasitas gagal | Reject 422/409 sesuai kontrak final | M |
| EX-13 | AD-07 | Bukan owner/admin membatalkan | Tolak, tidak mengubah data | M |
| EX-14 | AD-07 | Closure berdampak pada booking aktif | Flag dan tindak lanjut admin; jangan auto-cancel | M |
| EX-15 | AD-08 | Alternatif ternyata berubah | Validasi ulang ketika submit; dapat konflik | S |
| EX-16 | AD-09 | Foto belum ada atau invalid | Tolak form, minta unggah valid | M |
| EX-17 | AD-09 | Laporan di koridor/toilet | Terima lokasi umum valid tanpa memaksa room akademik | M |
| EX-18 | AD-09 | Kerusakan berbahaya | Sarankan hubungi petugas; bukan respons darurat | M |
| EX-19 | AD-10 | Penolakan tanpa alasan | Wajib alasan, jangan ubah status | M |
| EX-20 | AD-10 | Penyelesaian tanpa catatan | Tolak transisi selesai | M |
| EX-21 | AD-10 | Laporan baru belum diverifikasi | Tidak otomatis menutup ruang | M |
| EX-22 | AD-10 | Satu laporan selesai tetapi closure lain aktif | Ruang tetap dibatasi sesuai closure lain | M |
| EX-23 | AD-11 | Graf tidak terhubung / bobot invalid | Tetap draft, tampilkan daftar perbaikan | M |
| EX-24 | AD-12 | Dukungan oleh akun sama dua kali | Cegah duplikasi dukungan | S |
| EX-25 | AD-12 | Aplikasi tertutup | Tidak janji push; notifikasi bisa dibaca kemudian | S |
| EX-26 | Semua | Jaringan terputus / server gagal | State error dan retry terkendali, tidak ada sukses palsu | M |

---

## 17. Requirement traceability

### 17.1 Diagram → Use Case → SRS → PRD / BRD

| Diagram | Use Case | SRS | PRD | BRD / aturan bisnis |
|---|---|---|---|---|
| AD-01 Akses | UC-001/002/029 | FR-001–007, NFR-001–006 | PR-001 | BR-01, BR-11; RULE-01/02 |
| AD-02 Outdoor → indoor | UC-003–008 | FR-008–013, FR-017/018 | PR-002–004 | BR-02; RULE-03/04 |
| AD-03 QR + Dijkstra | UC-005–009 | FR-012–021, FR-055–059 | PR-003/004/012 | BR-02/03; RULE-03/04 |
| AD-04 PDR/reroute | UC-039/040 | FR-064/065 | PR-014/015 | BR-02; RB §4 (Should) |
| AD-05 Room Finder | UC-010/011 | FR-022–025, FR-047 | PR-005 | BR-04/09; RULE-08/12 |
| AD-06 Reservasi | UC-012–014 | FR-026–032/035, NFR-007 | PR-006/007 | BR-05/06; RULE-05–07 |
| AD-07 Pembatalan, jadwal, closure | UC-015–018/027 | FR-033/034, FR-046/047, FR-050–052 | PR-007/010/011 | BR-05/06/09; RULE-07/12 |
| AD-08 Alternatif | UC-041 | FR-066 | PR-016 | BR-05; RB §5 (Should) |
| AD-09 Buat laporan | UC-019–023 | FR-036–041, FR-061 | PR-008 | BR-07; RULE-09/11/15 |
| AD-10 Verifikasi & dampak | UC-024–028 | FR-042–048 | PR-009/010 | BR-08/09; RULE-10–12 |
| AD-11 Publikasi peta | UC-031–036 | FR-054–059 | PR-012 | BR-03; RULE-04 |
| AD-12 Dukungan/notifikasi | UC-045/046 | FR-070–072 | PR-019/020 | RULE-13/14; RB §6–7 |

**Catatan traceability:** daftar di atas adalah pemetaan **proses yang digambarkan**, bukan duplikasi seluruh requirement pada SRS. Fitur Could dan Pending (kalender, favorit, dashboard analitik Should, export, Universal Search lengkap, aktivitas terpadu) tidak dikembangkan menjadi activity diagram tersendiri karena permintaan menekankan alur inti; tetap merujuk PRD/SRS untuk kebutuhan tersebut. Statistik dasar admin Must tetap berasal dari transaksi sumber, tidak memerlukan alur pengguna baru.

### 17.2 Acceptance scenario utama

| Skenario | Diagram | Kriteria lulus |
|---|---|---|
| Navigasi dari area sekitar ke ruang lantai lain | AD-02/03 | Lantai dikonfirmasi; Dijkstra memakai konektor dan edge aktif; rute/ketiadaan rute ditampilkan jujur |
| Scan QR invalid | AD-03 | Tidak membuat posisi fiktif; fallback manual tersedia |
| Dua reservasi bentrok bersamaan | AD-06 | Maksimal satu commit sukses untuk konflik sama |
| Pembatalan oleh orang lain | AD-07 | Ditolak; riwayat dan state tidak berubah |
| Pengguna melapor dengan foto | AD-09 | Report pending valid; foto privat; hanya owner/admin lihat detail |
| Admin menolak laporan | AD-10 | Alasan wajib dan histori tercatat |
| Admin menutup ruangan setelah verifikasi | AD-10/07/05 | Availability berubah untuk slot terdampak; booking aktif tidak otomatis dibatalkan |
| Publikasi graf invalid | AD-11 | Gagal publish; tidak diakses API publik |
| PDR gagal pada simulasi | AD-04/03 | Navigasi manual/QR tetap berfungsi |

---

## 18. Checklist verifikasi diagram dan keputusan terbuka

### 18.1 Checklist reviewer

- [ ] Setiap diagram Mermaid berhasil dirender pada Markdown viewer yang mendukung Mermaid.
- [ ] Aktor/role pada diagram sesuai UC dan RB (tidak menambahkan petugas sebagai role terpisah).
- [ ] Cabang sukses/gagal semua aktivitas Must dapat dijelaskan oleh kedua anggota tim.
- [ ] Tidak ada jalur publik ke draft graf atau bukti laporan privat.
- [ ] Lock booking dan recheck terjadi **dalam transaksi yang sama**; diuji pada MySQL.
- [ ] Perubahan admin tidak menimbulkan dua booking bertentangan atau auto-cancel tanpa aturan.
- [ ] Penolakan/verifikasi/selesai laporan memenuhi state machine dan histori.
- [ ] QR/manual bekerja ketika PDR tidak tersedia.
- [ ] Identitas/dokumen/data demo tidak diklaim sebagai kondisi nyata FT UNP.
- [ ] Dokumen API, testing, dan implementasi tetap cocok dengan alur ini.

### 18.2 Keputusan terbuka yang **tidak** difinalisasi oleh diagram

| Aspek | Mengapa belum final | Dokumen lanjutan |
|---|---|---|
| Penyedia rute outdoor/tile OSM | Layanan rute, atribusi, dan pembatasan penyedia belum dipilih | API Specification / Development |
| Nilai batas reservasi, buffer, durasi, horizon, jam operasional | Admin dapat mengonfigurasi, tetapi nilai awal belum disepakati | API Specification / Config |
| Kebijakan pasti terhadap booking aktif terdampak closure/perubahan jadwal | Belum ada keputusan cancel/pindah otomatis | BRD/PRD change approval sebelum implementasi |
| Locking konkret dan retry policy | DB menyajikan kandidat; perlu pembuktian pada MySQL dengan concurrency test | Implementasi + Testing |
| PDR threshold, kalibrasi dan confidence | Eksperimental; bergantung pengujian area simulasi | Development + Testing (Should) |
| Batas/format unggah foto serta retry dan timeout API | Perlu keputusan konfigurasi dan validasi nyata | API Specification |
| Payload/status code final dan pagination | Diagram kontrol tidak mengunci endpoint final | API Specification |
| Timing notifikasi reminder dan polling | Should, tidak mengklaim push saat tertutup | API Specification / Config |
| Denah simulasi/skala aktual dan titik QR final | Belum ada file visual denah akhir | UI/UX / Seeder |

**Tidak perlu membuat dokumen tambahan hanya untuk diagram:** bila butuh notasi UML Activity formal, Mermaid flowchart dapat ditransliterasi ke PlantUML kemudian, tanpa mengubah proses bisnis di dokumen ini. Diagram sequence tetap menjadi referensi SAD dan API Specification.

---

## 19. Riwayat versi

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 21 November 2026 | Rancangan activity flow UniPath berdasarkan RB, BRD, PRD, SRS, SAD, ERD/Data Dictionary, dan UC; 12 proses inti/bersyarat, skenario alternatif, error handling dan traceability |

**Prinsip:** Functional First · User-Centered Design · No AI Slop · No Overengineering · Maintainable Code · Security & Privacy · Understand the Code.
