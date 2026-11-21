# Entity Relationship Diagram (ERD) & Data Dictionary — UniPath v1.0

> **Status:** Rancangan database fisik v1.0 untuk implementasi; *bukan* migration yang telah dijalankan atau pengujian yang telah lulus.  
> **Proyek:** UniPath — Smart Campus Assistant  
> **Tanggal penyusunan:** 21 November 2026  
> **DBMS:** MySQL 8.4.3 (baseline proyek) · **Nama database:** `unipath_db`  
> **Basis sumber:** Requirement Baseline v1.0, BRD v1.0, PRD v1.0, SRS v1.0, System Architecture v1.0  
> **Pembaca:** Developer Laravel, developer Flutter, penguji, dan AI coding tools

## 0. Kontrol dokumen dan hierarki sumber

| Item | Nilai |
|---|---|
| Dokumen | `UniPath_ERD_Data_Dictionary_v1.0.md` |
| Versi | 1.0 |
| Status | Design proposal untuk diturunkan menjadi migration, belum deployed |
| Prioritas sumber | Requirement Baseline → BRD → PRD → SRS → System Architecture; ketidaksesuaian dicatat, bukan diperbaiki diam-diam |
| Batas produk | Denah dua lantai **simulasi**, satu gedung awal, 12 ruangan dummy, tanpa klaim akurasi lokasi nyata |
| Klasifikasi | **Must** dibuat untuk MVP; **Should** dan **Could** baru dibuat jika fitur masuk sprint |

**Rujukan kebutuhan utama:** RB §2–8, §10–11, §15; BRD `RULE-01`–`RULE-15`; PRD `PR-001`–`PR-035`; SRS `FR-001`–`FR-087`; SAD §5–9, §14–15. Dokumen ini mengunci *pilihan desain database* yang diperlukan untuk mulai mengimplementasi, tetapi tidak mengubah status pilihan fitur atau menyatakan semua parameter operasional telah disetujui.

## 1. Ringkasan keputusan desain

1. **Satu MySQL relational database**, tabel bisnis berbahasa Inggris dan `snake_case`, PK `BIGINT UNSIGNED AUTO_INCREMENT`; Eloquent timestamps disimpan UTC.
2. **Tidak ada tabel analytics, navigation sessions, perjalanan GPS/PDR, chat realtime atau occupancy sensor.** Analitik dihitung dengan `GROUP BY`/agregasi tabel sumber.
3. **Pola account**: `users` untuk autentikasi/role, `student_profiles` dan `lecturer_profiles` untuk data yang berbeda. `role` sederhana, tanpa sistem roles-permissions generik.
4. **Graf indoor**: `navigation_nodes` + `navigation_edges`, koordinat normalisasi 0–1 dan dimensi meter per lantai; koneksi antarlantai dengan edge bertipe `stairs` atau `lift` dan bobot meter eksplisit.
5. **Status ruang hibrida**: keadaan operasional di `rooms`; ketersediaan per waktu dihitung dari `class_schedules`, `schedule_exceptions`, `reservations`, `room_closures` dan `room_policies`.
6. **Privasi laporan**: foto tersimpan di private Laravel disk; database menyimpan path/metadata, bukan BLOB atau URL publik; pelapor bukan bagian dari respons ringkasan.
7. **Locking reservasi**: kunci baris sumber daya yang sudah ada (`rooms`, `lecturer_profiles`, `classes` bila relevan) secara konsisten; *recheck* semua konflik dalam transaksi sebelum insert; modifikasi jadwal/closure memakai protokol lock sama.
8. **Soft deletion selektif** untuk master penting; booking, laporan, histori dan bukti dipertahankan untuk keterlacakan, bukan di-soft-delete secara seragam.
9. **No unnecessary tables**: jenis ruang, kategori inventaris sederhana, preferensi UI yang dapat disimpan di perangkat, status workflow, dan enam analitik tidak dibuat tabel terpisah. `report_categories` disediakan karena kategorinya memang dikelola admin.
10. **Konvensi waktu**: timestamps kejadian/reservasi/closure UTC; jadwal berulang `day_of_week` dan `TIME` ditafsirkan dalam `Asia/Jakarta`; tanggal pengecualian jadwal adalah tanggal lokal.

### 1.1 Batas ketetapan

**Belum final sebagai kebijakan produk:** nilai maksimum booking aktif, durasi, horizon, jam operasional, buffer, penanganan reservasi terkonfirmasi yang terdampak closure/perubahan jadwal, batas unggah, definisi polling/reminder, hosting/backup produksi, dan data denah/skala simulasi rinci. Semua harus dikonfigurasi atau ditetapkan sebelum diterapkan sebagai default. Contoh angka pada mockup **tidak** otomatis menjadi kebijakan.

### 1.2 Penekanan ruang lingkup

Jenis tabel berstatus Should/Could tidak harus dibuat saat MVP jika belum digunakan. Pengguna umum tidak memiliki akun dan hanya mengakses data publik yang diterbitkan. Data jadwal/reservasi bersifat dummy dan **tidak** mewakili okupansi fisik real-time.

## 2. Inventaris tabel dan prioritas implementasi

| No. | Tabel | Prioritas | Alasan keberadaan |
|---:|---|---|---|
| 1 | `users` | Must | Satu jenis akun untuk mahasiswa/dosen/admin; NIM/NIP login secara role. |
| 2 | `study_programs` | Must | Prodi untuk klasifikasi akademik. |
| 3 | `classes` | Must | Kelas mahasiswa untuk pemeriksaan bentrok. |
| 4 | `student_profiles` | Must | Profil mahasiswa dipisahkan dari akun. |
| 5 | `lecturer_profiles` | Must | Identitas dosen dan asosiasi program studi. |
| 6 | `subjects` | Must | Mata kuliah dummy. |
| 7 | `academic_periods` | Must | Rentang semester untuk jadwal mingguan. |
| 8 | `buildings` | Must | Gedung dapat dibuat sebagai draft lalu dipublikasikan. |
| 9 | `floors` | Must | Denah 2D dan skala per lantai. |
| 10 | `rooms` | Must | Ruang dan lokasi akademik; area umum dapat memakai node. |
| 11 | `navigation_nodes` | Must | Titik jalur, pintu, tangga/lift, atau area umum. |
| 12 | `navigation_edges` | Must | Graph weighted directed/bidirectional; lintas lantai lewat konektor. |
| 13 | `qr_checkpoints` | Must | Kode acak nonautentikasi yang menunjuk node valid. |
| 14 | `room_policies` | Must | Satu kebijakan reservasi per ruang; angka default tidak ditetapkan di baseline. Booking ditolak hingga policy dan jam operasional yang diperlukan dikonfigurasi. |
| 15 | `class_schedules` | Must | Jadwal mingguan berulang selama academic_period. |
| 16 | `schedule_exceptions` | Must | Pembatalan/perubahan satu tanggal kejadian dari jadwal berulang. |
| 17 | `room_closures` | Must | Penutupan/pembatasan interval atas keputusan admin setelah verifikasi jika berasal laporan. |
| 18 | `reservations` | Must | Pemesanan terkonfirmasi dari server; riwayat pembatalan dipertahankan. |
| 19 | `report_categories` | Must | 8 kategori awal, dapat dikelola admin. |
| 20 | `facilities` | Must | Inventaris hybrid per-unit atau agregat; lokasi ruang atau area umum. |
| 21 | `facility_reports` | Must | Laporan lokasi ruang/area umum dengan urgensi admin dan status workflow. |
| 22 | `report_attachments` | Must | Bukti laporan wajib minimal satu; bukti perbaikan opsional; file privat. |
| 23 | `report_status_histories` | Must | Audit status lengkap setiap transisi laporan. |
| 24 | `report_supports` | Should | Satu dukungan per pengguna per laporan, boleh bukti tambahan pada attachments. |
| 25 | `notifications` | Should | Notifikasi in-app; sumber peristiwa sistem. |
| 26 | `favorites` | Could | Simpan lokasi/ruangan favorit. |
| 27 | `academic_events` | Could | Kegiatan akademik manual; jadwal kelas/reservasi tetap berasal tabel sumber. |
| 28 | `announcements` | Could | Pengumuman gedung/fasilitas. |
| 29 | `report_feedbacks` | Could | Konfirmasi perbaikan oleh pelapor. |
| 30 | `report_messages` | Could | Pesan internal per laporan; bukan live chat. |
| 31 | `audit_logs` | Could | Log admin untuk aksi penting tanpa membuat event-sourcing. |
| 32 | `settings` | Could | Konfigurasi global secukupnya (jam gedung, informasi, reminder). |
| 33 | `campus_contacts` | Could | Kontak layanan publik / demo, diverifikasi sebelum rilis. |

**Total desain:** 33 tabel bisnis (Must 23, Should 2, Could 8). Belum termasuk tabel internal Laravel (`migrations`, `sessions` jika memakai database session, `personal_access_tokens` untuk Sanctum, `cache`/`jobs` jika dipakai). *Bukan berarti seluruh tabel harus dibuat pada hari pertama.*

## 3. ERD Mermaid — dipisah per domain agar terbaca

Diagram berikut memperlihatkan hubungan kunci; kolom lengkap, nullability, dan kebijakan delete terdapat pada Data Dictionary §4 serta FK §5. Hubungan lintas diagram tetap ada melalui `users`, `rooms`, `classes` dan `navigation_nodes`.

### 3.1 Identitas, akademik dan penjadwalan

```mermaid
erDiagram
    users ||--o| student_profiles : has
    users ||--o| lecturer_profiles : has
    study_programs ||--o{ student_profiles : enrolled
    study_programs ||--o{ classes : organizes
    classes ||--o{ student_profiles : contains
    study_programs ||--o{ subjects : offers
    academic_periods ||--o{ class_schedules : limits
    subjects ||--o{ class_schedules : scheduled
    classes ||--o{ class_schedules : attends
    lecturer_profiles ||--o{ class_schedules : teaches
    rooms ||--o{ class_schedules : hosts
    class_schedules ||--o{ schedule_exceptions : adjusts
    rooms ||--o{ schedule_exceptions : replacement_room
```

### 3.2 Gedung, denah, graf dan QR

```mermaid
erDiagram
    buildings ||--o{ floors : contains
    floors ||--o{ rooms : contains
    floors ||--o{ navigation_nodes : has
    rooms o|--o{ navigation_nodes : represented_by
    navigation_nodes ||--o{ navigation_edges : source
    navigation_nodes ||--o{ navigation_edges : target
    navigation_nodes ||--o{ qr_checkpoints : locates
    rooms ||--o| room_policies : governed_by
    rooms ||--o{ room_closures : closed_by
```

### 3.3 Reservasi dan penanganan fasilitas

```mermaid
erDiagram
    users ||--o{ reservations : owns
    rooms ||--o{ reservations : reserved
    classes o|--o{ reservations : contextual_class
    lecturer_profiles o|--o{ reservations : contextual_lecturer
    subjects o|--o{ reservations : contextual_subject
    rooms ||--o{ facilities : holds
    navigation_nodes ||--o{ facilities : area_holds
    users ||--o{ facility_reports : submits
    report_categories ||--o{ facility_reports : classifies
    rooms ||--o{ facility_reports : room_location
    navigation_nodes ||--o{ facility_reports : area_location
    facilities o|--o{ facility_reports : affected_asset
    facility_reports ||--|{ report_attachments : initial_evidence
    facility_reports ||--|{ report_status_histories : transitions
    facility_reports o|--o{ room_closures : motivates
```

**Catatan notasi:** relasi `rooms`/`navigation_nodes` sebagai lokasi inventaris/laporan adalah **alternatif lokasi**, bukan keduanya wajib; hubungannya digambarkan terpisah agar keterbacaan terjaga. Kardinalitas `|{` untuk bukti/status merepresentasikan invariant aplikasi setelah laporan dibuat; MariaDB/MySQL tidak menegakkan batas minimal satu child dengan FK biasa.

### 3.4 Fitur tahap lanjutan

```mermaid
erDiagram
    users ||--o{ notifications : receives
    users ||--o{ favorites : saves
    rooms o|--o{ favorites : chosen_room
    navigation_nodes o|--o{ favorites : chosen_node
    facility_reports ||--o{ report_supports : supported
    users ||--o{ report_supports : contributes
    facility_reports ||--o| report_feedbacks : receives
    facility_reports ||--o{ report_messages : threaded
    users ||--o{ report_messages : sends
    buildings ||--o{ announcements : scopes
    buildings ||--o{ academic_events : location
    users ||--o{ audit_logs : acts
```

## 4. Data Dictionary fisik

**Notasi:** `NO` = NOT NULL; `YES` = nullable; `PK`/`FK`/`UNIQUE` merujuk tabel constraint di §5. Semua field `id` adalah PK dan AUTO_INCREMENT. `TIMESTAMP`/`DATETIME` kejadian diperlakukan UTC oleh aplikasi; `TIME` jadwal berulang = waktu lokal WIB. Contoh enum dalam teks adalah *allowlist* aplikasi/DB CHECK, bukan otomatis `ENUM` MySQL agar perubahan status tidak mensyaratkan ALTER TABLE.

### 4.1 `users` — Must

Satu jenis akun untuk mahasiswa/dosen/admin; NIM/NIP login secara role.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `role` | `VARCHAR(16)` | NO | student | lecturer | admin |
| `login_id` | `VARCHAR(40)` | NO | UNIQUE; NIM/NIP/username admin; bukan email |
| `name` | `VARCHAR(120)` | NO | — |
| `password` | `VARCHAR(255)` | NO | Hash Argon2id/bcrypt sesuai konfigurasi Laravel |
| `email` | `VARCHAR(160)` | YES | UNIQUE untuk nilai non-NULL |
| `phone` | `VARCHAR(30)` | YES | Profil, validasi format |
| `avatar_path` | `VARCHAR(255)` | YES | Path foto profil, akses sesuai aturan |
| `is_active` | `BOOLEAN` | NO | DEFAULT TRUE |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `deleted_at` | `TIMESTAMP` | YES | UTC, soft delete bila sesuai |

### 4.2 `study_programs` — Must

Prodi untuk klasifikasi akademik.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `code` | `VARCHAR(30)` | NO | UNIQUE |
| `name` | `VARCHAR(120)` | NO | — |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `deleted_at` | `TIMESTAMP` | YES | UTC, soft delete bila sesuai |

### 4.3 `classes` — Must

Kelas mahasiswa untuk pemeriksaan bentrok.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `study_program_id` | `BIGINT UNSIGNED` | NO | FK study_programs.id RESTRICT |
| `code` | `VARCHAR(40)` | NO | — |
| `name` | `VARCHAR(100)` | NO | — |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `deleted_at` | `TIMESTAMP` | YES | UTC, soft delete bila sesuai |

### 4.4 `student_profiles` — Must

Profil mahasiswa dipisahkan dari akun.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `user_id` | `BIGINT UNSIGNED` | NO | UNIQUE FK users.id RESTRICT, role student |
| `study_program_id` | `BIGINT UNSIGNED` | NO | FK study_programs.id |
| `class_id` | `BIGINT UNSIGNED` | NO | FK classes.id; harus prodi konsisten |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.5 `lecturer_profiles` — Must

Identitas dosen dan asosiasi program studi.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `user_id` | `BIGINT UNSIGNED` | NO | UNIQUE FK users.id RESTRICT, role lecturer |
| `study_program_id` | `BIGINT UNSIGNED` | YES | FK study_programs.id |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.6 `subjects` — Must

Mata kuliah dummy.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `code` | `VARCHAR(30)` | NO | UNIQUE |
| `name` | `VARCHAR(160)` | NO | — |
| `study_program_id` | `BIGINT UNSIGNED` | YES | FK study_programs.id |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `deleted_at` | `TIMESTAMP` | YES | UTC, soft delete bila sesuai |

### 4.7 `academic_periods` — Must

Rentang semester untuk jadwal mingguan.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `code` | `VARCHAR(30)` | NO | UNIQUE; misal 2026-GANJIL |
| `name` | `VARCHAR(100)` | NO | — |
| `start_date` | `DATE` | NO | Tanggal lokal Asia/Jakarta |
| `end_date` | `DATE` | NO | >= start_date |
| `is_active` | `BOOLEAN` | NO | DEFAULT FALSE |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.8 `buildings` — Must

Gedung dapat dibuat sebagai draft lalu dipublikasikan.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `code` | `VARCHAR(30)` | NO | UNIQUE |
| `name` | `VARCHAR(160)` | NO | — |
| `description` | `TEXT` | YES | Label simulasi jika dummy |
| `latitude` | `DECIMAL(10,7)` | NO | -90..90 |
| `longitude` | `DECIMAL(10,7)` | NO | -180..180 |
| `status` | `VARCHAR(20)` | NO | draft | published; validation sebelum publish |
| `published_at` | `TIMESTAMP` | YES | UTC; null bila draft |
| `graph_version` | `INT UNSIGNED` | NO | DEFAULT 1; increment setelah publish/perubahan tervalidasi |
| `operating_hours_json` | `JSON` | YES | Jam operasional per hari dalam WIB; perlu diisi sebelum reservasi aktif; hindari tabel khusus jam |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `deleted_at` | `TIMESTAMP` | YES | UTC, soft delete bila sesuai |

### 4.9 `floors` — Must

Denah 2D dan skala per lantai.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `building_id` | `BIGINT UNSIGNED` | NO | FK buildings.id RESTRICT |
| `floor_number` | `SMALLINT` | NO | UNIQUE per building; 1,2,... |
| `label` | `VARCHAR(60)` | NO | — |
| `floorplan_path` | `VARCHAR(255)` | YES | Storage; wajib saat publish |
| `width_m` | `DECIMAL(9,3)` | YES | >0 saat publish; lebar denah ilustratif |
| `height_m` | `DECIMAL(9,3)` | YES | >0 saat publish |
| `is_active` | `BOOLEAN` | NO | DEFAULT TRUE |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `deleted_at` | `TIMESTAMP` | YES | UTC, soft delete bila sesuai |

### 4.10 `rooms` — Must

Ruang dan lokasi akademik; area umum dapat memakai node.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `floor_id` | `BIGINT UNSIGNED` | NO | FK floors.id RESTRICT |
| `code` | `VARCHAR(40)` | NO | UNIQUE per floor |
| `name` | `VARCHAR(120)` | NO | — |
| `room_type` | `VARCHAR(24)` | NO | classroom | laboratory | lecturer | administration | other |
| `capacity` | `SMALLINT UNSIGNED` | YES | >0 bila ruang dapat direservasi |
| `operational_status` | `VARCHAR(24)` | NO | open | restricted | closed |
| `photo_path` | `VARCHAR(255)` | YES | Foto informasi ruangan |
| `description` | `TEXT` | YES | — |
| `is_active` | `BOOLEAN` | NO | DEFAULT TRUE |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `deleted_at` | `TIMESTAMP` | YES | UTC, soft delete bila sesuai |

### 4.11 `navigation_nodes` — Must

Titik jalur, pintu, tangga/lift, atau area umum.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `floor_id` | `BIGINT UNSIGNED` | NO | FK floors.id RESTRICT |
| `room_id` | `BIGINT UNSIGNED` | YES | FK rooms.id SET NULL; harus satu floor |
| `code` | `VARCHAR(32)` | NO | UNIQUE per floor |
| `name` | `VARCHAR(120)` | YES | Label titik/lokasi umum |
| `node_type` | `VARCHAR(24)` | NO | corridor | room | entrance | stairs | lift | junction | area |
| `x_normalized` | `DECIMAL(8,6)` | NO | 0..1 |
| `y_normalized` | `DECIMAL(8,6)` | NO | 0..1 |
| `is_active` | `BOOLEAN` | NO | DEFAULT TRUE |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `deleted_at` | `TIMESTAMP` | YES | UTC, soft delete bila sesuai |

### 4.12 `navigation_edges` — Must

Graph weighted directed/bidirectional; lintas lantai lewat konektor.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `source_node_id` | `BIGINT UNSIGNED` | NO | FK navigation_nodes.id RESTRICT |
| `target_node_id` | `BIGINT UNSIGNED` | NO | FK navigation_nodes.id RESTRICT |
| `distance_meters` | `DECIMAL(10,3)` | NO | >0; computed atau manual override |
| `connection_type` | `VARCHAR(20)` | NO | corridor | stairs | lift | entrance |
| `is_bidirectional` | `BOOLEAN` | NO | DEFAULT TRUE |
| `distance_source` | `VARCHAR(12)` | NO | auto | manual |
| `is_active` | `BOOLEAN` | NO | DEFAULT TRUE |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.13 `qr_checkpoints` — Must

Kode acak nonautentikasi yang menunjuk node valid.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `node_id` | `BIGINT UNSIGNED` | NO | FK navigation_nodes.id RESTRICT |
| `code_hash` | `CHAR(64)` | NO | UNIQUE SHA-256 dari token QR acak; token asli ditampilkan ketika dibuat |
| `label` | `VARCHAR(100)` | YES | — |
| `is_active` | `BOOLEAN` | NO | DEFAULT TRUE |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.14 `room_policies` — Must

Satu kebijakan reservasi per ruang; angka default tidak ditetapkan di baseline. Booking ditolak hingga policy dan jam operasional yang diperlukan dikonfigurasi.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `room_id` | `BIGINT UNSIGNED` | NO | UNIQUE FK rooms.id RESTRICT |
| `reservable` | `BOOLEAN` | NO | DEFAULT FALSE hingga admin mengonfigurasi |
| `allowed_purposes` | `JSON` | NO | Array enum tujuan terverifikasi |
| `max_active_per_user` | `SMALLINT UNSIGNED` | YES | NULL artinya belum dikonfigurasi; wajib ada keputusan eksplisit sebelum booking diaktifkan |
| `max_duration_minutes` | `SMALLINT UNSIGNED` | YES | >0 bila diatur |
| `advance_days` | `SMALLINT UNSIGNED` | YES | >=0 bila diatur |
| `buffer_minutes` | `SMALLINT UNSIGNED` | NO | DEFAULT 0; usulan teknis sampai dikonfirmasi |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.15 `class_schedules` — Must

Jadwal mingguan berulang selama academic_period.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `academic_period_id` | `BIGINT UNSIGNED` | NO | FK academic_periods.id RESTRICT |
| `subject_id` | `BIGINT UNSIGNED` | NO | FK subjects.id RESTRICT |
| `class_id` | `BIGINT UNSIGNED` | NO | FK classes.id RESTRICT |
| `lecturer_profile_id` | `BIGINT UNSIGNED` | NO | FK lecturer_profiles.id RESTRICT |
| `room_id` | `BIGINT UNSIGNED` | NO | FK rooms.id RESTRICT |
| `day_of_week` | `TINYINT UNSIGNED` | NO | 1=Senin .. 7=Minggu, WIB |
| `start_time` | `TIME` | NO | WIB, < end_time |
| `end_time` | `TIME` | NO | WIB |
| `is_active` | `BOOLEAN` | NO | DEFAULT TRUE |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.16 `schedule_exceptions` — Must

Pembatalan/perubahan satu tanggal kejadian dari jadwal berulang.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `class_schedule_id` | `BIGINT UNSIGNED` | NO | FK class_schedules.id RESTRICT |
| `occurrence_date` | `DATE` | NO | UNIQUE per class_schedule; tanggal WIB |
| `action` | `VARCHAR(16)` | NO | cancel | replace |
| `replacement_date` | `DATE` | YES | WIB; untuk replace |
| `replacement_start_time` | `TIME` | YES | WIB; untuk replace |
| `replacement_end_time` | `TIME` | YES | WIB; untuk replace |
| `replacement_room_id` | `BIGINT UNSIGNED` | YES | FK rooms.id RESTRICT; NULL berarti ruang jadwal asal |
| `reason` | `VARCHAR(255)` | YES | — |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.17 `room_closures` — Must

Penutupan/pembatasan interval atas keputusan admin setelah verifikasi jika berasal laporan.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `room_id` | `BIGINT UNSIGNED` | NO | FK rooms.id RESTRICT |
| `facility_report_id` | `BIGINT UNSIGNED` | YES | FK facility_reports.id RESTRICT; referensi sebab opsional |
| `starts_at` | `DATETIME` | NO | UTC; < ends_at |
| `ends_at` | `DATETIME` | NO | UTC |
| `restriction` | `VARCHAR(16)` | NO | closed | restricted |
| `reason` | `VARCHAR(255)` | NO | — |
| `created_by_user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT; admin |
| `is_active` | `BOOLEAN` | NO | DEFAULT TRUE |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.18 `reservations` — Must

Pemesanan terkonfirmasi dari server; riwayat pembatalan dipertahankan.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT; student/lecturer |
| `room_id` | `BIGINT UNSIGNED` | NO | FK rooms.id RESTRICT |
| `purpose` | `VARCHAR(24)` | NO | replacement_class | study_group | meeting | academic |
| `subject_id` | `BIGINT UNSIGNED` | YES | FK subjects.id RESTRICT; wajib bila tujuan mensyaratkan |
| `class_id` | `BIGINT UNSIGNED` | YES | FK classes.id RESTRICT |
| `lecturer_profile_id` | `BIGINT UNSIGNED` | YES | FK lecturer_profiles.id RESTRICT |
| `participant_count` | `SMALLINT UNSIGNED` | NO | >0, <= room.capacity |
| `starts_at` | `DATETIME` | NO | UTC, < ends_at |
| `ends_at` | `DATETIME` | NO | UTC |
| `status` | `VARCHAR(16)` | NO | confirmed | cancelled |
| `cancelled_at` | `DATETIME` | YES | UTC |
| `cancelled_by_user_id` | `BIGINT UNSIGNED` | YES | FK users.id RESTRICT |
| `cancellation_reason` | `VARCHAR(255)` | YES | — |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.19 `report_categories` — Must

8 kategori awal, dapat dikelola admin.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `code` | `VARCHAR(40)` | NO | UNIQUE |
| `name` | `VARCHAR(120)` | NO | — |
| `is_active` | `BOOLEAN` | NO | DEFAULT TRUE |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.20 `facilities` — Must

Inventaris hybrid per-unit atau agregat; lokasi ruang atau area umum.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `room_id` | `BIGINT UNSIGNED` | YES | FK rooms.id RESTRICT |
| `node_id` | `BIGINT UNSIGNED` | YES | FK navigation_nodes.id RESTRICT |
| `code` | `VARCHAR(50)` | NO | UNIQUE |
| `name` | `VARCHAR(120)` | NO | — |
| `facility_type` | `VARCHAR(50)` | NO | Jenis inventaris berupa teks terkontrol |
| `tracking_mode` | `VARCHAR(12)` | NO | unit | group |
| `quantity` | `SMALLINT UNSIGNED` | NO | Unit=1; group>=1 |
| `condition_status` | `VARCHAR(20)` | NO | good | damaged | maintenance | unknown |
| `is_active` | `BOOLEAN` | NO | DEFAULT TRUE |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `deleted_at` | `TIMESTAMP` | YES | UTC, soft delete bila sesuai |

### 4.21 `facility_reports` — Must

Laporan lokasi ruang/area umum dengan urgensi admin dan status workflow.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `reporter_user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT; privat |
| `room_id` | `BIGINT UNSIGNED` | YES | FK rooms.id RESTRICT |
| `node_id` | `BIGINT UNSIGNED` | YES | FK navigation_nodes.id RESTRICT |
| `facility_id` | `BIGINT UNSIGNED` | YES | FK facilities.id RESTRICT |
| `report_category_id` | `BIGINT UNSIGNED` | NO | FK report_categories.id RESTRICT |
| `title` | `VARCHAR(160)` | NO | Ringkasan |
| `description` | `TEXT` | NO | Tidak kosong |
| `status` | `VARCHAR(28)` | NO | pending_verification | verified | in_repair | completed | rejected |
| `urgency` | `VARCHAR(16)` | YES | Ditentukan admin saat verifikasi |
| `rejection_reason` | `TEXT` | YES | Wajib saat ditolak |
| `resolution_note` | `TEXT` | YES | Wajib saat completed |
| `verified_by_user_id` | `BIGINT UNSIGNED` | YES | FK users.id RESTRICT |
| `resolved_at` | `DATETIME` | YES | UTC |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.22 `report_attachments` — Must

Bukti laporan wajib minimal satu; bukti perbaikan opsional; file privat.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `facility_report_id` | `BIGINT UNSIGNED` | NO | FK facility_reports.id RESTRICT |
| `uploaded_by_user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT |
| `attachment_type` | `VARCHAR(20)` | NO | initial | additional | resolution |
| `storage_path` | `VARCHAR(255)` | NO | Private disk; jangan URL publik |
| `original_name` | `VARCHAR(255)` | YES | Sanitize di response |
| `mime_type` | `VARCHAR(100)` | NO | Allowlist upload |
| `size_bytes` | `INT UNSIGNED` | NO | >0; max belum diputuskan |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.23 `report_status_histories` — Must

Audit status lengkap setiap transisi laporan.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `facility_report_id` | `BIGINT UNSIGNED` | NO | FK facility_reports.id RESTRICT |
| `actor_user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT |
| `from_status` | `VARCHAR(28)` | YES | NULL saat dibuat |
| `to_status` | `VARCHAR(28)` | NO | Sesuai state machine |
| `note` | `TEXT` | YES | Alasan/catatan terkait perubahan |
| `changed_at` | `DATETIME` | NO | UTC |

### 4.24 `report_supports` — Should

Satu dukungan per pengguna per laporan, boleh bukti tambahan pada attachments.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `facility_report_id` | `BIGINT UNSIGNED` | NO | FK facility_reports.id RESTRICT |
| `user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.25 `notifications` — Should

Notifikasi in-app; sumber peristiwa sistem.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT |
| `type` | `VARCHAR(40)` | NO | Jenis peristiwa |
| `title` | `VARCHAR(160)` | NO | — |
| `body` | `TEXT` | NO | Tidak memuat data privat pihak lain |
| `reference_type` | `VARCHAR(40)` | YES | Discriminator referensi opsional |
| `reference_id` | `BIGINT UNSIGNED` | YES | ID obyek sumber; tidak FK polimorfik |
| `read_at` | `DATETIME` | YES | UTC |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.26 `favorites` — Could

Simpan lokasi/ruangan favorit.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT |
| `room_id` | `BIGINT UNSIGNED` | YES | FK rooms.id RESTRICT |
| `node_id` | `BIGINT UNSIGNED` | YES | FK navigation_nodes.id RESTRICT |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.27 `academic_events` — Could

Kegiatan akademik manual; jadwal kelas/reservasi tetap berasal tabel sumber.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `title` | `VARCHAR(160)` | NO | — |
| `description` | `TEXT` | YES | — |
| `starts_at` | `DATETIME` | NO | UTC |
| `ends_at` | `DATETIME` | NO | UTC |
| `building_id` | `BIGINT UNSIGNED` | YES | FK buildings.id RESTRICT |
| `created_by_user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.28 `announcements` — Could

Pengumuman gedung/fasilitas.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `building_id` | `BIGINT UNSIGNED` | YES | FK buildings.id RESTRICT |
| `title` | `VARCHAR(160)` | NO | — |
| `body` | `TEXT` | NO | — |
| `published_at` | `DATETIME` | YES | UTC; null=draft |
| `created_by_user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.29 `report_feedbacks` — Could

Konfirmasi perbaikan oleh pelapor.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `facility_report_id` | `BIGINT UNSIGNED` | NO | UNIQUE FK facility_reports.id RESTRICT |
| `user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT; harus pemilik laporan |
| `is_resolved` | `BOOLEAN` | NO | — |
| `comment` | `TEXT` | YES | — |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.30 `report_messages` — Could

Pesan internal per laporan; bukan live chat.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `facility_report_id` | `BIGINT UNSIGNED` | NO | FK facility_reports.id RESTRICT |
| `sender_user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT |
| `message` | `TEXT` | NO | — |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.31 `audit_logs` — Could

Log admin untuk aksi penting tanpa membuat event-sourcing.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `actor_user_id` | `BIGINT UNSIGNED` | NO | FK users.id RESTRICT |
| `action` | `VARCHAR(60)` | NO | publish_map | close_room | modify_schedule | cancel_reservation ... |
| `entity_type` | `VARCHAR(60)` | NO | Jenis entitas sumber |
| `entity_id` | `BIGINT UNSIGNED` | NO | ID entitas sumber; polimorfik |
| `details` | `JSON` | YES | Minimal, redact data privat |
| `occurred_at` | `DATETIME` | NO | UTC |

### 4.32 `settings` — Could

Konfigurasi global secukupnya (jam gedung, informasi, reminder).

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `key` | `VARCHAR(100)` | NO | UNIQUE |
| `value_json` | `JSON` | NO | Skema per key divalidasi dalam service |
| `updated_by_user_id` | `BIGINT UNSIGNED` | YES | FK users.id RESTRICT |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

### 4.33 `campus_contacts` — Could

Kontak layanan publik / demo, diverifikasi sebelum rilis.

| Kolom | Tipe MySQL | NULL | Kunci / aturan |
|---|---|:---:|---|
| `id` | `BIGINT UNSIGNED` | NO | PK, AUTO_INCREMENT |
| `name` | `VARCHAR(120)` | NO | — |
| `phone` | `VARCHAR(40)` | YES | — |
| `email` | `VARCHAR(160)` | YES | — |
| `description` | `VARCHAR(255)` | YES | — |
| `is_active` | `BOOLEAN` | NO | DEFAULT TRUE |
| `created_at` | `TIMESTAMP` | YES | UTC, Eloquent |
| `updated_at` | `TIMESTAMP` | YES | UTC, Eloquent |

## 5. Foreign key, kardinalitas dan referential actions

**Konvensi pilihan desain:** `RESTRICT` untuk master yang masih direferensikan; `SET NULL` hanya untuk konteks opsional yang boleh dilepas; `CASCADE` terbatas pada data turunan non-historis yang aman dibuang bersama induk. Penghapusan data transaksi/laporan **bukan** aksi pengguna biasa. Soft delete Eloquent tidak mengeksekusi FK cascade secara otomatis.

| Parent (1) | Child (N atau 0..1) | FK anak | Kardinalitas | ON DELETE | Catatan |
|---|---|---|---|---|---|
| `users` | `student_profiles` | `user_id` | 1 : 0..1 | RESTRICT | Unique, hanya role student |
| `users` | `lecturer_profiles` | `user_id` | 1 : 0..1 | RESTRICT | Unique, hanya role lecturer |
| `study_programs` | `classes`, `student_profiles`, `subjects`, `lecturer_profiles` | `study_program_id` | 1 : N | RESTRICT | Untuk relasi nullable tetap RESTRICT bila berisi |
| `classes` | `student_profiles`, `class_schedules`, `reservations` | `class_id` | 1 : N | RESTRICT | Reservasi bisa NULL |
| `academic_periods` | `class_schedules` | `academic_period_id` | 1 : N | RESTRICT | Periode historis disimpan |
| `subjects` | `class_schedules`, `reservations` | `subject_id` | 1 : N | RESTRICT | Booking opsional |
| `lecturer_profiles` | `class_schedules`, `reservations` | `lecturer_profile_id` | 1 : N | RESTRICT | Menjadi sumber daya konflik |
| `class_schedules` | `schedule_exceptions` | `class_schedule_id` | 1 : N | RESTRICT | Jadwal tidak dihapus jika historis |
| `rooms` | `class_schedules`, `reservations`, `room_policies`, `room_closures` | `room_id` | 1 : N / 0..1 | RESTRICT | Hindari menghapus ruangan terpakai |
| `rooms` | `schedule_exceptions` | `replacement_room_id` | 1 : N | RESTRICT | Nullable, tidak menghapus fakta historis |
| `buildings` | `floors` | `building_id` | 1 : N | RESTRICT | Soft delete bila tidak aktif |
| `floors` | `rooms`, `navigation_nodes` | `floor_id` | 1 : N | RESTRICT | Menjaga denah/graf |
| `rooms` | `navigation_nodes` | `room_id` | 1 : N opsional | SET NULL | Hanya jika node dapat berdiri sendiri; **tidak** mengizinkan room soft-deleted menjadi tujuan aktif |
| `navigation_nodes` | `navigation_edges` | `source_node_id`, `target_node_id` | 1 : N per peran | RESTRICT | Cek source != target |
| `navigation_nodes` | `qr_checkpoints` | `node_id` | 1 : N | RESTRICT | QR lama nonaktif saat node tidak aktif |
| `rooms` / `navigation_nodes` | `facilities` | `room_id` / `node_id` | 1 : N (alternatif) | RESTRICT | Tepat satu lokasi wajib |
| `rooms` / `navigation_nodes` | `facility_reports` | `room_id` / `node_id` | 1 : N (alternatif) | RESTRICT | Tepat satu lokasi wajib |
| `facilities` | `facility_reports` | `facility_id` | 1 : N opsional | RESTRICT | Kerusakan bangunan tidak harus aset |
| `report_categories` | `facility_reports` | `report_category_id` | 1 : N | RESTRICT | Nonaktifkan kategori, jangan hapus historis |
| `users` | `facility_reports` | `reporter_user_id` | 1 : N | RESTRICT | Identitas privat, tidak boleh ikut ringkasan |
| `facility_reports` | `report_attachments`, `report_status_histories` | `facility_report_id` | 1 : N | RESTRICT | Bukti dan audit wajib dipertahankan |
| `facility_reports` | `room_closures` | `facility_report_id` | 1 : N opsional | RESTRICT | Closure tidak terhapus ketika laporan selesai |
| `users` | `reservations` | `user_id`, `cancelled_by_user_id` | 1 : N | RESTRICT | Status cancelled, bukan hard delete |
| `users` | `room_closures`, `report_attachments`, `report_status_histories` | actor/user FK | 1 : N | RESTRICT | Akuntabilitas aksi |
| `facility_reports` | `report_supports`, `notifications` | `facility_report_id` / ref | 1 : N | RESTRICT / tanpa FK polimorfik | Notifications memakai `reference_type/id` jika aktif |
| `facility_reports` | `report_feedbacks`, `report_messages` | `facility_report_id` | 1 : 0..1 / N | RESTRICT | Could |
| `users` | `notifications`, `favorites`, `report_supports`, `report_feedbacks`, `report_messages`, `audit_logs` | user/actor FK | 1 : N | RESTRICT | Conditional migration |
| `buildings` | `announcements`, `academic_events` | `building_id` | 1 : N | RESTRICT | Conditional migration |

**Migration lintas tahap:** `room_closures.facility_report_id` menciptakan keterkaitan lintas domain; buat tabel `room_closures` lebih dulu tanpa FK tersebut, lalu tambahkan FK dalam migration sesudah `facility_reports` dibuat. Alternatif: urutkan pembuatan tabel sehingga report tersedia lebih dahulu. Jangan memakai `SET NULL` hanya untuk memudahkan drop bila kebutuhan audit menuntut penyebab closure dipertahankan.

### 5.1 Unique constraints (bukan indeks pencarian biasa)

| Tabel | Unique key | Alasan |
|---|---|---|
| `users` | `(login_id)`; `(email)` non-NULL | Login mahasiswa/dosen/admin unik; email tidak wajib |
| `student_profiles`, `lecturer_profiles` | `(user_id)` | Satu profil per pengguna |
| `study_programs`, `subjects`, `academic_periods`, `buildings`, `report_categories` | `(code)` | Kode bisnis unik |
| `classes` | `(study_program_id, code)` | Kode kelas unik di prodi |
| `floors` | `(building_id, floor_number)` | Nomor lantai unik per gedung |
| `rooms` | `(floor_id, code)` | Kode ruangan unik per lantai; boleh sama di lantai/gedung lain |
| `navigation_nodes` | `(floor_id, code)` | Node unik pada lantai |
| `navigation_edges` | `(source_node_id, target_node_id, connection_type)` | Cegah edge identik; edge berlawanan arah dibedakan dengan orientasi |
| `qr_checkpoints` | `(code_hash)` | QR checkpoint sulit ditebak dan unik |
| `room_policies` | `(room_id)` | Satu kebijakan aktif per ruang |
| `schedule_exceptions` | `(class_schedule_id, occurrence_date)` | Maksimal satu override efektif untuk kejadian asal |
| `facilities` | `(code)` | Kode inventaris unik |
| `report_supports` | `(facility_report_id, user_id)` | Satu dukungan per pelapor pendukung (Should) |
| `report_feedbacks` | `(facility_report_id)` | Maksimal satu konfirmasi feedback (Could) |
| `settings` | `(key)` | Konfigurasi global tanpa duplikasi (Could) |

**Tidak cukup dengan UNIQUE:** konflik rentang waktu booking, jadwal mingguan, closure, dosen dan kelas **tidak** dapat dijamin oleh unique key biasa. Harus ada transaksi, locking dan validasi overlap pada server.

**Soft delete vs unique:** kode unik pada master yang di-soft-delete tetap dipertahankan dan tidak dapat digunakan kembali. Ini dipilih agar referensi lama tetap bermakna. Jika membutuhkan daur ulang kode di masa depan, itu *perubahan requirement* yang harus ditinjau.

### 5.2 CHECK constraints dan validasi lintas tabel

Contoh CHECK yang dapat diterapkan MySQL 8 untuk baris yang tidak memerlukan join:

```sql
ALTER TABLE navigation_nodes
  ADD CONSTRAINT chk_node_x CHECK (x_normalized >= 0 AND x_normalized <= 1),
  ADD CONSTRAINT chk_node_y CHECK (y_normalized >= 0 AND y_normalized <= 1);

ALTER TABLE navigation_edges
  ADD CONSTRAINT chk_edge_distance CHECK (distance_meters > 0),
  ADD CONSTRAINT chk_edge_not_self CHECK (source_node_id <> target_node_id);

ALTER TABLE reservations
  ADD CONSTRAINT chk_reservation_interval CHECK (starts_at < ends_at),
  ADD CONSTRAINT chk_reservation_participants CHECK (participant_count > 0);

ALTER TABLE room_closures
  ADD CONSTRAINT chk_closure_interval CHECK (starts_at < ends_at);

ALTER TABLE academic_periods
  ADD CONSTRAINT chk_academic_period CHECK (start_date <= end_date);

ALTER TABLE class_schedules
  ADD CONSTRAINT chk_schedule_day CHECK (day_of_week BETWEEN 1 AND 7),
  ADD CONSTRAINT chk_schedule_time CHECK (start_time < end_time);

ALTER TABLE facility_reports
  ADD CONSTRAINT chk_report_location CHECK (
    (room_id IS NOT NULL AND node_id IS NULL) OR
    (room_id IS NULL AND node_id IS NOT NULL)
  );

ALTER TABLE facilities
  ADD CONSTRAINT chk_facility_location CHECK (
    (room_id IS NOT NULL AND node_id IS NULL) OR
    (room_id IS NULL AND node_id IS NOT NULL)
  );
```

Syarat lintas tabel berikut **wajib divalidasi di Laravel service/transaction**, bukan diklaim telah dipastikan CHECK:

- `student_profiles.user_id` harus `users.role=student`; `lecturer_profiles.user_id` harus `users.role=lecturer`; reporter/pemesan harus student/lecturer, aktor pengelola harus admin.
- `student_profiles.class_id` harus berasal dari `study_program_id` yang sama; `navigation_nodes.room_id` harus berada di `floor_id` yang sama.
- `facility_reports.facility_id` (jika ada) harus berada pada lokasi yang cocok dengan lokasi laporan; laporan di node area umum tidak boleh terikat ke aset milik ruang lain.
- `navigation_edges` harus menghubungkan node pada gedung yang sama; lintas lantai hanya melalui tipe tangga/lift yang masuk akal; status node/edge/gedung harus diperiksa sebelum publikasi.
- `room_policies.allowed_purposes` harus array JSON berisi tujuan dari allowlist yang diakui, bukan teks bebas. `buildings.operating_hours_json` harus berisi jam buka/tutup WIB yang valid untuk hari relevan sebelum kebijakan reservasi aktif; aturan jam di luar gedung ditolak server.
- `reservations` harus valid secara kapasitas, status, room policy, jam operasional, konflik jadwal/booking dan role. Interval yang bersinggungan pada batas `[start,end)` tidak konflik kecuali ada `buffer_minutes`.
- `schedule_exceptions`: `cancel` tidak boleh memiliki payload pengganti; `replace` memerlukan tanggal/waktu baru valid dan room pengganti yang sah. Perubahan harus menjalani validasi konflik.
- `facility_reports` harus memiliki **minimal satu** attachment berjenis `initial` saat transaksi pembuatan laporan selesai; `completed` wajib `resolution_note`; `rejected` wajib `rejection_reason`; transisi status hanya melalui workflow yang disetujui.
- `room_closures` bersumber laporan hanya boleh dibuat setelah laporan diverifikasi, oleh admin. Booking aktif yang terdampak perlu diselesaikan secara eksplisit oleh admin, tidak diam-diam dihapus.
- `floors.floorplan_path`, `width_m` dan `height_m` harus terisi dan valid sebelum gedung menjadi `published`, meski boleh kosong pada draft.

## 6. Strategi indexing dan query

Index FK yang digunakan JOIN umumnya diperlukan; pilih index gabungan yang melayani *filter/query nyata* daripada membuat index untuk setiap kolom.

| Tabel | Index yang diusulkan | Query utama / catatan |
|---|---|---|
| `users` | `UNIQUE(login_id)`, `INDEX(role, is_active)` | Login dan daftar akun |
| `student_profiles` | `INDEX(class_id)` | Jadwal pribadi kelas |
| `class_schedules` | `INDEX(room_id, day_of_week, start_time)`, `INDEX(lecturer_profile_id, day_of_week)`, `INDEX(class_id, day_of_week)`, `INDEX(academic_period_id)` | Pencarian konflik mingguan |
| `schedule_exceptions` | `UNIQUE(class_schedule_id, occurrence_date)`, `INDEX(replacement_room_id, replacement_date)` | Pembatalan/pemindahan occurrence |
| `reservations` | `INDEX(room_id, status, starts_at, ends_at)`, `INDEX(lecturer_profile_id, status, starts_at)`, `INDEX(class_id, status, starts_at)`, `INDEX(user_id, status, starts_at)` | Konflik, slot, dan riwayat user |
| `room_closures` | `INDEX(room_id, is_active, starts_at, ends_at)` | Larangan pemakaian dalam interval |
| `rooms` | `INDEX(floor_id, operational_status)`, `INDEX(name)` | Room Finder dan denah |
| `navigation_nodes` | `INDEX(floor_id, is_active)` | Fetch graph per lantai |
| `navigation_edges` | `INDEX(source_node_id, is_active)`, `INDEX(target_node_id)` | Adjacency list; FK target |
| `qr_checkpoints` | `UNIQUE(code_hash)`, `INDEX(node_id)` | Scan QR dan pengelolaan node |
| `facility_reports` | `INDEX(reporter_user_id, created_at)`, `INDEX(status, created_at)`, `INDEX(room_id, status)`, `INDEX(node_id, status)`, `INDEX(report_category_id, created_at)` | Riwayat, daftar admin, kondisi lokasi, analitik |
| `report_status_histories` | `INDEX(facility_report_id, changed_at)` | Timeline laporan |
| `report_attachments` | `INDEX(facility_report_id, attachment_type)` | Private evidence |
| `notifications` (Should) | `INDEX(user_id, read_at, created_at)` | Inbox dan unread |
| `audit_logs` (Could) | `INDEX(actor_user_id, occurred_at)`, `INDEX(entity_type, entity_id)` | Tinjauan aksi penting |

**Catatan performa:** MySQL dapat mengoptimalkan filter kesetaraan dan `starts_at < end_req`, tetapi predikat dua interval tidak berarti semua baris dapat dieliminasi oleh B-tree. Dataset demo kecil; gunakan `EXPLAIN` setelah fixture dibuat. Jangan menambahkan Redis, partisi tabel, cache analytics, spatial extension, atau search engine eksternal pada MVP tanpa bukti kebutuhan.

## 7. Transaksi reservasi dan pengendalian concurrency

### 7.1 Sumber kebenaran dan predicate overlap

Interval ditafsirkan setengah terbuka `[start,end)`:

```text
existing_start < requested_end AND existing_end > requested_start
```

Booking baru dianggap **tidak tersedia** jika melanggar salah satu: booking lain yang `confirmed`, jadwal mingguan yang berlaku (setelah pengecualian), closure, status operasional, kebijakan per-ruang, kapasitas, batas jumlah/durasi/horizon, dan konflik dosen/kelas yang relevan. Untuk waktu yang melintasi batas tanggal WIB, resolver jadwal harus membandingkan occurrence aktual; jangan cukup membandingkan `day_of_week` asal. Semua keputusan dilakukan server-side.

### 7.2 Protokol row locking kandidat v1.0

Penguncian konkret berikut adalah **keputusan desain awal untuk diimplementasi dan diuji**, bukan bukti bahwa uji concurrency telah lulus:

1. Validasi tipe, role, izin dan rentang tanggal di luar transaksi untuk umpan balik cepat; jangan percaya pemeriksaan itu sebagai otoritas akhir.
2. `BEGIN` transaksi MySQL/InnoDB.
3. Ambil *resource anchor* yang **pasti ada** dan relevan, dalam urutan global **`rooms` → `lecturer_profiles` → `classes`**, menggunakan `SELECT ... FOR UPDATE` (contoh Laravel: `lockForUpdate()`). Bila ada beberapa ID per jenis, urutkan ID menaik. Booking kelas pengganti harus menyertakan dosen/kelas bila diwajibkan tujuan. Semua pembuat/ubah jadwal dan penutupan mengikuti protokol sama.
4. Baca ulang `room_policies`, jam operasional pada `buildings.operating_hours_json`, operasional ruangan, `room_closures`, occurrence `class_schedules` setelah `schedule_exceptions`, serta semua `reservations` confirmed yang relevan untuk *ruang, dosen dan kelas*. Periksa juga batas aktif pengguna saat dua booking berbeda ruang dilakukan bersamaan: **kunci `users` pemilik** sebagai anchor tambahan sebelum validasi batas aktif, dengan urutan global yang didokumentasikan (misalnya `users` terlebih dahulu, lalu room → lecturer → class) pada seluruh jalur penulisan.
5. Jika tidak lolos, rollback dan kembalikan konflik/validasi; jika lolos, buat `reservations.status=confirmed`, lalu commit.
6. Pembatalan memakai row lock booking dan anchor relevan, memastikan kepemilikan/admin, lalu ubah status menjadi `cancelled`; slot tidak dikosongkan dengan DELETE.
7. Tangani deadlock/transient lock failure secara terbatas menurut kebijakan retry yang akan dikunci saat implementasi, lalu lakukan tes dua request paralel; jangan mengklaim MySQL `UNIQUE` saja mampu mencegah overlap.

**Koreksi urutan lock untuk implementor:** urutan final yang konsisten di *semua writer* harus ditentukan sebelum coding (contoh `users → rooms → lecturer_profiles → classes`), bukan mencampurkan poin 3 dan 4. Read-only availability tidak mengunci dan hanya indikatif; tombol Konfirmasi wajib mengeksekusi seluruh validasi lagi.

```mermaid
sequenceDiagram
    participant A as Flutter
    participant API as Laravel Booking Service
    participant DB as MySQL InnoDB
    A->>API: POST /reservations
    API->>DB: BEGIN
    API->>DB: Lock user + room + lecturer/class anchors
    API->>DB: Re-query schedules, exceptions, bookings, closures, policy
    alt Conflict/policy invalid
        API->>DB: ROLLBACK
        API-->>A: 409 conflict / 422 validation
    else Valid
        API->>DB: INSERT confirmed reservation
        API->>DB: COMMIT
        API-->>A: 201 confirmation
    end
```

### 7.3 Reservasi saat perubahan jadwal atau closure

**Belum ada business policy final untuk reservation terdampak yang sudah dikonfirmasi.** Desain aman: admin mengubah jadwal/closure dengan protokol lock yang sama, mendeteksi booking terdampak, dan **menahan atau menolak perubahan sampai admin menyelesaikan konflik**. Tidak menghapus booking, tidak otomatis membatalkan, tidak menimpa sejarah. Tentukan workflow persis sebelum UI admin mengizinkan commit perubahan konflik.

### 7.4 Contoh pseudocode Laravel (ilustratif, bukan kode siap tempel)

```php
DB::transaction(function () use ($input, $actor) {
    // Semua writer menggunakan urutan anchor yang sama.
    $owner = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
    $room = Room::whereKey($input['room_id'])->lockForUpdate()->firstOrFail();

    if ($input['lecturer_profile_id'] ?? null) {
        LecturerProfile::whereKey($input['lecturer_profile_id'])
            ->lockForUpdate()->firstOrFail();
    }
    if ($input['class_id'] ?? null) {
        AcademicClass::whereKey($input['class_id'])
            ->lockForUpdate()->firstOrFail();
    }

    // Periksa ulang semua aturan, recurring occurrences + exceptions,
    // kapasitas, closure, limit pengguna dan konflik room/lecturer/class.
    // Jika konflik: throw domain exception -> rollback.
    // Hanya insert bila seluruh pengecekan sukses.
    Reservation::create(/* payload tervalidasi */);
});
```

**Konsistensi stok jam/kapasitas:** room bertipe restricted memerlukan kebijakan pembatasan yang ditentukan admin; selama belum ada aturan pembatasan yang eksplisit, jangan mengasumsikan ruangan boleh dipesan. Jam operasional dalam JSON adalah proposal representasi sederhana, bukan kebijakan jam yang telah diputuskan.

**Perhatian teknis:** jangan mengunci baris `reservations` yang belum ada dan menganggapnya cukup; harus mengunci resource anchor. `SELECT ... FOR UPDATE` efektif jika semua writer mematuhi protokol dan query berada di dalam transaksi database yang sama. Default isolation dan retry diputuskan melalui tes di MySQL 8.4 target. Pastikan query untuk `class_schedules` mempertimbangkan jadwal asli yang dibatalkan dan occurrence pengganti di tanggal baru.

## 8. Model graf, integritas denah dan QR

### 8.1 Koordinat, skala dan bobot

Titik indoor disimpan `x_normalized`, `y_normalized` pada 0–1. Untuk dua node dalam satu lantai dengan `floors.width_m = W` dan `height_m = H`, kandidat jarak horizontal:

```text
dx_m = (x2 - x1) * W
dy_m = (y2 - y1) * H
distance_2d = sqrt(dx_m^2 + dy_m^2)
```

Admin boleh mengoreksi nilai `navigation_edges.distance_meters` lewat formulir dan menandai `distance_source=manual`. Pada edge `stairs`/`lift` antarlantai, **jangan hitung bobot hanya dari selisih posisi X/Y**; gunakan jarak lintasan/konektor ilustratif yang ditetapkan admin. Skala dummy tidak dapat dipakai untuk mengklaim jarak gedung nyata.

### 8.2 Aturan validasi publikasi

Gedung hanya boleh `published` bila:

- Punya minimal satu lantai yang denahnya terpasang dan memiliki dimensi positif; untuk studi kasus awal dua lantai disediakan.
- Semua tujuan yang hendak ditampilkan publik memiliki node destinasi valid dan dapat dicapai dari titik masuk/QR relevan dalam graph sesuai arah edge.
- Tidak ada edge dangling, node/edge lintas gedung, bobot nonpositif, koordinat di luar 0–1, atau konektor antarlantai tidak sesuai jenisnya.
- QR aktif merujuk node aktif; status draft/invalid tidak muncul di endpoint navigasi publik.
- Publikasi atau perbaikan graf mengubah `graph_version` sehingga klien dapat memuat data terbaru; endpoint API boleh menyertakan versi dalam payload/ETag tanpa menambah tabel historis baru.

**Ketentuan edit data terpublikasi:** perubahan yang memengaruhi graf harus divalidasi sebelum versi baru dapat dibaca publik. Cara staging draft vs snapshot rute lama masih keputusan desain implementasi; **jangan** memperlihatkan graf setengah diedit tanpa validasi. Untuk prototipe, dapat membatasi editing ke saat gedung nonpublik bila versi staging terpisah belum tersedia.

### 8.3 Validasi graf client-side

Flutter membangun adjacency list dari edge aktif, menambahkan arah balik hanya untuk `is_bidirectional=true`, dan menjalankan Dijkstra dengan semua bobot positif. Hubungan node lintas lantai diwakili endpoint dua lantai; UI tetap meminta konfirmasi perubahan lantai. Posisi QR hanyalah checkpoint, bukan identitas autentikasi. QR yang tidak ada/nonaktif harus ditolak dengan pesan jelas dan tidak mengubah posisi yang sedang dipakai.

### 8.4 QR token

Buat token acak menggunakan cryptographic RNG, simpan `SHA-256(token)` di `qr_checkpoints.code_hash`, dan letakkan token dalam QR yang tercetak. API meng-hash token hasil scan untuk lookup; jangan menyimpan token sebagai NIM, node_id, atau bukti hak akses. Untuk mencetak ulang QR, token mentah harus disimpan secara aman melalui artefak admin yang terkontrol atau **rotasi token QR** (buat token baru dan nonaktifkan QR lama); simpan hash saja berarti token asli tidak dapat dipulihkan. Ini kandidat proteksi sederhana, bukan persyaratan kriptografi tambahan dari baseline.

## 9. Status, soft delete, retensi dan privasi

### 9.1 Tabel dengan soft delete

`users`, `study_programs`, `classes`, `subjects`, `buildings`, `floors`, `rooms`, `facilities` memakai `deleted_at` dalam desain ini; `class_schedules` dan `academic_periods` dipertahankan/nonaktifkan agar histori jadwal tetap dapat dipakai untuk audit. Saat master dihapus lunak, endpoint publik/booking harus menolak record nonaktif/deleted, tetapi laporan/reservasi historis tetap bisa dilihat sesuai hak akses.

### 9.2 Tabel yang bukan soft-delete

`reservations` memakai `status=cancelled`; `facility_reports` memakai workflow; `report_status_histories` append-only; `report_attachments` bukti historis (penghapusan fisik harus kebijakan retensi terpisah); `room_closures` memakai `is_active` dan interval; `qr_checkpoints` memakai `is_active`; `navigation_nodes`/`edges` memakai `is_active`. Data transaksi tidak hilang karena master sudah nonaktif.

### 9.3 Pembatasan akses data

| Data | Guest | Mahasiswa/Dosen | Admin |
|---|---|---|---|
| Gedung/denah/node/rute **published** | Baca publik | Baca | Kelola |
| Jadwal/room availability | Tidak (kecuali info lokasi publik) | Baca sesuai peran | Kelola |
| Reservasi | Tidak | Milik sendiri | Semua |
| Ringkasan kondisi kerusakan | Tidak | Baca ringkasan tanpa identitas | Semua |
| Identitas pelapor dan foto bukti privat | Tidak | Hanya laporan sendiri | Sesuai akses admin |
| Profil, email, telepon | Tidak | Milik sendiri | Sesuai pengelolaan |
| Audit log | Tidak | Tidak | Admin |

Penyimpanan file di disk dan commit MySQL tidak atomik: unggah ke lokasi privat sementara, validasi, lakukan transaksi pembuatan laporan+metadata+history, lalu finalisasi file atau bersihkan file yatim bila transaksi gagal; jika file gagal disimpan jangan menyatakan laporan berhasil.

Foto bukti disimpan di **disk privat** dan disajikan lewat controller yang melakukan authorization, bukan `storage:link` publik. `report_attachments.storage_path` bukan URL yang boleh dikembalikan ke guest atau pengguna akademik lain. Foto profil dan foto ruangan dapat memiliki kebijakan akses berbeda sesuai jenis media. Tidak ada tabel lokasi/tracking GPS/PDR pengguna di server.

### 9.4 Retensi dan backup

Retensi/penghapusan bukti privat belum ditentukan sebagai kebijakan kampus; jangan menghapus historis diam-diam. Saat pengujian gunakan data dummy, backup SQL manual; pada deployment online siapkan backup terjadwal **jika hosting mendukung**, verifikasi prosedur restore, dan amankan file private/storage. Backup database tanpa file bukti/denah **bukan** backup aplikasi lengkap.

## 10. Contoh query inti dan definisi analitik

### 10.1 Konflik booking dalam waktu UTC

```sql
SELECT id
FROM reservations
WHERE room_id = :room_id
  AND status = 'confirmed'
  AND starts_at < :requested_end_utc
  AND ends_at > :requested_start_utc;
```

Query ini **hanya satu komponen** validasi; harus juga cek jadwal kuliah, kelas, dosen, closure, kapasitas, dan aturan kebijakan di transaksi yang memakai lock. Placeholder bergaya `:name` untuk ilustrasi binding, bukan SQL yang ditempel langsung ke console MySQL.

### 10.2 Reservasi per ruangan

```sql
SELECT r.id, r.name, COUNT(b.id) AS total_reservations
FROM rooms r
LEFT JOIN reservations b
  ON b.room_id = r.id
 AND b.status = 'confirmed'
 AND b.starts_at >= :period_start_utc
 AND b.starts_at < :period_end_utc
GROUP BY r.id, r.name
ORDER BY total_reservations DESC;
```

### 10.3 Kategori laporan terbanyak

```sql
SELECT c.code, c.name, COUNT(f.id) AS total_reports
FROM report_categories c
LEFT JOIN facility_reports f
  ON f.report_category_id = c.id
 AND f.created_at >= :period_start_utc
 AND f.created_at < :period_end_utc
GROUP BY c.id, c.code, c.name
ORDER BY total_reports DESC;
```

### 10.4 Definisi enam indikator analitik yang dipilih

| Indikator | Tabel asal | Definisi kerja (belum menjadi SLA/angka target) |
|---|---|---|
| Ruang paling sering direservasi | `reservations`, `rooms` | Count confirmed per ruang dalam periode, rentang tanggal eksplisit |
| Jam terpadat | `class_schedules`, `schedule_exceptions`, `reservations` | Hitung occurrence jadwal + booking per slot waktu WIB; perhatikan pembatalan/mutasi agar tidak double-count |
| Kategori kerusakan terbanyak | `facility_reports`, `report_categories` | Count laporan masuk menurut kategori dan periode |
| Ruang dengan laporan terbanyak | `facility_reports`, `rooms` | Count laporan yang `room_id` terisi, area umum dilaporkan terpisah |
| Persentase penyelesaian laporan | `facility_reports` | `completed / semua laporan masuk pada cohort periode ×100%` (termasuk ditolak atau tidak harus dipilih secara eksplisit pada dashboard) |
| Tren laporan kerusakan | `facility_reports` | Count laporan dibuat per minggu/bulan, UTC dikonversi ke konteks WIB untuk grup kalender |

Persentase penyelesaian memerlukan penetapan denominator final sebelum digunakan sebagai indikator kinerja resmi; untuk MVP beri label definisinya di dashboard. Tidak diperlukan tabel analytics tambahan.

## 11. Rencana migration dan seed database

### 11.1 Urutan migration yang menghindari referensi melingkar

1. Tabel internal Laravel sesuai paket yang benar-benar terpasang (`users` dapat menggantikan migration users starter; Sanctum `personal_access_tokens` hanya jika Sanctum dipakai).
2. `study_programs`, `classes`, `subjects`, `academic_periods`, `student_profiles`, `lecturer_profiles` (setelah `users`).
3. `buildings`, `floors`, `rooms`, `navigation_nodes`, `navigation_edges`, `qr_checkpoints`, `room_policies`.
4. `class_schedules`, `schedule_exceptions`, `reservations`.
5. `report_categories`, `facilities`, `facility_reports`, `report_attachments`, `report_status_histories`.
6. `room_closures` **setelah** `facility_reports` (atau buat sebelumnya tanpa FK `facility_report_id`, lalu tambah FK sesudahnya).
7. Jika fitur Should diimplementasikan: `report_supports`, `notifications`.
8. Jika fitur Could diimplementasikan: `favorites`, `academic_events`, `announcements`, `report_feedbacks`, `report_messages`, `audit_logs`, `settings`, `campus_contacts`.

**Batas minimal awal:** prioritaskan migration domain navigasi, akademik, reservasi dan laporan. Tabel kondisional dibuat pada sprint ketika kebutuhan tersebut benar-benar dibangun.

### 11.2 Data seeder yang disepakati (bukan identitas nyata)

| Data | Jumlah / cakupan | Tujuan |
|---|---|---|
| Admin | 1 akun | Login web dan kelola data |
| Mahasiswa | 30 akun | Login NIM dummy, kelas dan jadwal |
| Dosen | 5 akun | Login NIP dummy dan pengecekan konflik |
| Gedung | 1 (`Gedung Dekanat Lama / Lab. Terpadu`, simulasi) | Cakupan demo; bukan data denah faktual |
| Lantai | 2 | Navigasi lintas lantai |
| Ruangan | 12 | Tipe kelas/lab/dosen/admin sesuai denah dummy |
| Akademik | Prodi, kelas, mata kuliah, periode dan jadwal saling konsisten | Skenario bentrok dosen/kelas |
| Graf | Node, edge, konektor tangga/lift dan QR pada titik strategis | Dijkstra, jalur nonaktif, QR positioning |
| Inventaris | Contoh unit penting dan kelompok meja/kursi | Status fasilitas hybrid |
| Kategori laporan | 8 kategori final | Pelaporan dan filter admin |
| Reservasi | Kasus valid/konflik dan pembatalan | Validasi, history, dashboard |
| Laporan | Pending, verified, in_repair, completed, rejected, foto privat | Workflow, laporan status, analytics |
| Kalender akademik | Beberapa contoh data (Could) | Jika kalender diterapkan |
| Notifikasi | Beberapa contoh data (Should) | Jika notification center diterapkan |
| Data historis | 3 bulan | Tren reservasi/laporan berbasis data dummy |

Sumber RB menetapkan 30 mahasiswa + 5 dosen + 1 admin, 12 ruangan dan 3 bulan historis; **jumlah detail jadwal, node, edge, QR, aset, booking, dan laporan tidak dikunci** agar sesuai kebutuhan denah/test. Gunakan factory/seed deterministik bila memungkinkan untuk membuat hasil tes dapat diulang.

### 11.3 Skenario seeder yang **harus** tersedia

| Skenario ID | Fixture data | Expected result |
|---|---|---|
| SEED-01 | Satu ruangan dengan slot terbuka | Dapat dipesan jika policy valid |
| SEED-02 | Booking yang bertabrakan pada ruangan sama | Permintaan ditolak |
| SEED-03 | Dosen yang sama di ruangan berbeda pada slot sama | Konflik dosen ditolak |
| SEED-04 | Kelas yang sama di ruangan berbeda pada slot sama | Konflik kelas ditolak |
| SEED-05 | Jumlah peserta > kapasitas | Ditolak dengan validasi |
| SEED-06 | Penutupan aktif oleh admin | Room Finder menunjukkan pembatasan, reservasi ditolak |
| SEED-07 | Jadwal berulang dibatalkan pada satu tanggal | Slot dapat digunakan bila tidak ada penghalang lain |
| SEED-08 | Jadwal berulang dipindahkan ke ruang/waktu lain | Kedua tanggal/waktu dinilai benar |
| SEED-09 | Dua lantai terhubung melalui tangga/lift | Dijkstra menemukan rute lintas lantai |
| SEED-10 | Edge koridor nonaktif + jalur alternatif | Rute menghindari edge nonaktif |
| SEED-11 | Laporan aktif dan laporan selesai dengan foto | Timeline/status dan privasi teruji |
| SEED-12 | Laporan di koridor atau toilet (node area) | Tidak dipaksa ke room akademik |
| SEED-13 | Jika Should: dua support dari user sama | Unique support mencegah ganda |
| SEED-14 | Data historis 3 bulan | Grafik agregasi punya tren yang masuk akal |

### 11.4 Urutan seeding

```mermaid
flowchart TD
    A[Users + academic periods] --> B[Program studies + classes + profiles + subjects]
    B --> C[Building + floors + rooms]
    C --> D[Indoor nodes + edges + QR checkpoints]
    D --> E[Room policies + recurring schedules + exceptions]
    E --> F[Facilities + categories + reports + private evidence]
    F --> G[Closures + reservations + historical fixtures]
    G --> H[Optional notifications/events + verification fixtures]
```

Seed laporan dengan bukti file fixture yang benar-benar ada pada private storage; **jangan** hanya menambahkan path gambar palsu. Simpan QR untuk demo secara aman; jangan menyamakan token QR dengan token autentikasi.

## 12. Test plan database dan acceptance checklist

| Test ID | SRS / ketentuan | Langkah verifikasi | Expected result |
|---|---|---|---|
| DB-001 | FR-001–007 | Login NIM/NIP, tamu akses API privat | Login sesuai role, guest 401/403 |
| DB-002 | FR-013–021 | Query graf published dua lantai | Hanya building publish dan edge aktif yang keluar |
| DB-003 | FR-055–059 | Input X/Y di luar 0–1, cross-building edge | Ditolak/validasi gagal |
| DB-004 | FR-057–058 | Publish tanpa denah/skala/konektivitas | Publish ditolak |
| DB-005 | FR-028–032 | Booking overlap room/lecturer/class | Konflik ditolak |
| DB-006 | FR-031 | Jalankan dua request booking bersamaan | Maksimal satu berhasil pada slot konflik |
| DB-007 | FR-029 | Kapasitas, lab restricted, policy/horizon | Tidak lolos jika tidak memenuhi |
| DB-008 | FR-033–034 | Batalkan booking milik orang lain vs pemilik | 403 vs sukses; history tetap ada |
| DB-009 | FR-050–051 | Admin pindah schedule ke slot terpakai | Konflik dicegah/ditangani eksplisit |
| DB-010 | FR-046–047 | Closure laporan terverifikasi | Slot baru ditolak; laporan mentah tidak menutup |
| DB-011 | FR-037–040 | Report tanpa foto, ringkasan pihak lain | Upload wajib; identitas/bukti tidak bocor |
| DB-012 | FR-042–044 | Transisi ilegal, reject tanpa alasan, completed tanpa catatan | Semua ditolak |
| DB-013 | FR-047 | Dua alasan closure aktif; satu laporan selesai | Closure lain tetap aktif |
| DB-014 | FR-072 (Should) | Dukungan dua kali user yang sama | Unique constraint menolak kedua |
| DB-015 | NFR privasi | Akses file private secara direct URL | Tidak bisa dibaca tanpa policy |
| DB-016 | Timezone | Booking di sekitar peralihan tanggal WIB | Evaluasi occurrence pada tanggal lokal tepat |
| DB-017 | Backup | Dump + restore sample data dan file | Data relasi dan bukti tetap utuh |
| DB-018 | Analytics | Data fixture diketahui, jalankan agregasi | Hasil count/tren sesuai fixture |

## 13. Traceability sumber → desain tabel

| Sumber kebutuhan | Kebutuhan | Tabel kunci / constraint |
|---|---|---|
| RB §2; BRD RULE-01/02; SRS FR-001–007 | Hak akses, login NIM/NIP | `users`, `student_profiles`, `lecturer_profiles` |
| RB §3–4; SRS FR-013–021, FR-054–059 | Denah, Dijkstra, QR, publikasi | `buildings`, `floors`, `rooms`, `navigation_nodes`, `navigation_edges`, `qr_checkpoints` |
| RB §5; RULE-05–08; FR-022–035 | Room Finder, schedule & reservasi | `class_schedules`, `schedule_exceptions`, `reservations`, `room_policies`, `room_closures` + index/locking |
| RB §6; RULE-09–12; FR-036–048 | Laporan, privasi, status dan closure | `facility_reports`, `report_attachments`, `report_status_histories`, `facilities`, `report_categories`, `room_closures` |
| RB §7; FR-070–073 | Dukungan, notifikasi | `report_supports`, `notifications` (Should) |
| RB §7–8; FR-074–085 | Pengumuman, kalender, favorit, feedback, audit, konfigurasi | Tabel Could pada §2/§4 |
| RB §8; FR-053; PRD analytics | Dashboard/statistik | Agregasi data sumber, tidak ada tabel analytics |
| RB §11; SAD ADR-011 | UTC dan jadwal WIB | `DATETIME` UTC + local `DATE`/`TIME` di jadwal |
| RB §11; SAD ADR-006 | Storage privat | `report_attachments.storage_path`; file di Laravel Storage |
| RB §11; SRS FR-031; SAD ADR-005/015 | Booking concurrent | Anchor locks, transaction, revalidation, DB-006 |

## 14. Keputusan terbuka dan parameter sebelum implementasi

| ID | Topik | Status / tindak lanjut |
|---|---|---|
| DB-OD-01 | Default batas reservasi, horizon, durasi, buffer, jam gedung | **Belum diputuskan pengguna**; isi konfigurasi demo eksplisit sebelum mengaktifkan booking |
| DB-OD-02 | Dampak closure/perubahan jadwal pada booking confirmed | **Belum final**; jangan auto-cancel; tahan perubahan konflik atau minta penanganan admin |
| DB-OD-03 | Nilai pasti `floor.width_m/height_m`, jumlah node/edge/QR | Dibuat bersama aset denah dummy; jangan klaim ukuran riil |
| DB-OD-04 | Penyedia tile dan routing outdoor | Di luar desain ERD, tetap open menurut SAD |
| DB-OD-05 | PDR step/heading/map-matching | Should; tidak butuh tabel posisi perjalanan |
| DB-OD-06 | Ukuran/jumlah/tipe file dan privasi foto | Tetapkan melalui konfigurasi upload sebelum demo |
| DB-OD-07 | API DTO, pagination, polling, token expiry | Dipastikan di API Specification |
| DB-OD-08 | Definisi denominator analitik selesai, pengingat/notifikasi | Putuskan ketika Should diaktifkan; beri label jelas |
| DB-OD-09 | Isolation level, final lock order dan deadlock retry | Pilih satu protokol untuk semua writer, uji concurrency pada MySQL target |
| DB-OD-10 | Deployment & backup | Pilih hosting, pastikan persistent file, scheduler, HTTPS dan restore |
| DB-OD-11 | Staging perubahan graf yang sudah published | Jangan expose edit parsial; MVP dapat membatasi edit published sampai validasi selesai |
| DB-OD-12 | Status prioritas Universal Search / Activity Center | Ikuti PRD yang masih pending; tidak menambah tabel khusus |
| DB-OD-13 | Token QR untuk cetak ulang | Pilih penyimpanan aman artefak cetak atau rotasi token |

## 15. Pedoman penggunaan dokumen oleh AI coding tools

1. Baca **Requirement Baseline → BRD → PRD → SRS → SAD → Database Design** sebelum mengubah migration; bila ada konflik, dokumentasikan keputusan, jangan menebak.
2. Implementasikan migration **Must** terlebih dahulu; hindari membuat Should/Could jika fitur belum dijadwalkan.
3. Gunakan `foreignId()->constrained()` hanya jika relasi dan urutan migration jelas; pilih `restrictOnDelete()`/`nullOnDelete()` secara sadar. Soft delete bukan cascade hard delete.
4. Definisikan `CHECK`, `UNIQUE`, `INDEX`, dan validation service; jangan menyamakan validasi form Flutter dengan integritas server.
5. Jangan membuat tabel `availability`, `analytics`, `gps_history`, `roles`, `permissions`, atau `room_status_logs` baru tanpa permintaan/justifikasi yang disetujui.
6. Backend bertanggung jawab memutuskan booking; Flutter hanya menampilkan calon slot dan hasil respons.
7. Query private evidence menggunakan policy pada server; jangan publish seluruh isi storage laporan.
8. Pastikan fixture realistis dan deterministik sehingga dapat dipakai untuk unit/integration testing.
9. Lakukan review PR untuk migration yang mengubah FK/index/waktu, lalu jalankan `migrate:fresh --seed` hanya pada lingkungan **development/demo**, bukan database produksi.
10. Jangan menyebut fitur atau migration sudah selesai sebelum ada bukti implementasi dan pengujian.

## 16. Riwayat versi

| Versi | Tanggal | Catatan |
|---|---|---|
| 1.0 | 21 November 2026 | ERD konseptual per domain, data dictionary Must/Should/Could, FK/unique/check/index, desain locking, graf, privasi, seed dan traceability |

**Lokasi repository yang disarankan:** `UniPath/docs/05-Database-Design.md`. Dokumen ini memandu pembuatan migration Laravel, bukan menggantikan peninjauan migration yang benar-benar dihasilkan.
