# UniPath — Mapping Denah dan Graph Simulasi Dua Lantai

**Status:** spesifikasi desain sebelum implementasi
**Ruang lingkup:** SIM-BLD-A, 2 lantai, 6 tujuan per lantai
**Peringatan:** seluruh tata letak, nama, ukuran, koordinat, dan bobot di dokumen ini adalah **SIMULASI**. Ini bukan denah resmi UNP, hasil survei, atau ukuran lapangan.

## 1. Keputusan desain

- Gambar referensi yang diberikan pengguna menjadi acuan visual utama Lantai 1. Gambar menampilkan 11 ruang; MVP mempertahankan 6 tujuan per lantai dan 12 ruang total.
- Lantai 2 memakai susunan dasar koridor tengah dan posisi relatif konektor yang sama. Beberapa batas ruang boleh berbeda, tetapi tetap 6 ruang tujuan. Perbedaan Lantai 2 di bawah adalah pilihan ilustrasi simulasi, bukan informasi gedung.
- Kedua lantai memakai ukuran kanvas `1200 × 800` dan metadata simulasi `width_m=70.000`, `height_m=46.667` (rasio 1.5). Ukuran meter hanya untuk transformasi/visualisasi simulasi.
- Koridor utama berada pada `y_normalized=0.500`. Titik tujuan ruang berada di sisi koridor, sejajar dengan bukaan pintu; marker tidak ditempatkan di tengah ruang.
- Dua tangga ditampilkan dan menjadi konektor rute aktif karena posisi landing kedua lantai sengaja disejajarkan dalam simulasi ini. Dua lift ditampilkan sebagai ilustrasi saja dan **tidak** memiliki node/edge rute aktif pada MVP.
- Pintu depan, belakang, dan samping hanya digambarkan sebagai akses Lantai 1. Lantai 2 tidak memberi label atau simbol yang menyiratkan pintu keluar gedung.
- Label `SIMULASI` harus tampak pada aset dan UI. Kode FTK adalah kode ruang, bukan kode gedung. Nama ruang selain FTK-001 adalah usulan simulasi yang dapat direvisi dan bukan inventaris resmi UNP.

## 2. Sistem koordinat

SVG menggunakan `viewBox="0 0 1200 800"`. Konversi yang dipakai sama dengan mapping saat ini:

```text
x_svg = x_normalized × 1200
y_svg = y_normalized × 800
x_normalized = x_svg / 1200
y_normalized = y_svg / 800
```

`BoxFit.contain` menampilkan SVG dengan rasio 1.5 dan dapat menyisakan letterbox. Flutter harus menerapkan transform overlay pada content rect hasil fit, bukan pada seluruh ukuran widget. Pertahankan rasio kedua lantai agar marker, rute, dan landmark visual tetap satu sistem.

Zona sketsa:

| Elemen | Area normalized konseptual | Catatan |
|---|---|---|
| Batas dalam bangunan | `x=0.08..0.92`, `y=0.14..0.86` | Margin untuk dinding dan label |
| Koridor utama | `y=0.44..0.56` | Jalur horizontal kontinu |
| Ruang baris atas | `y=0.16..0.42` | Pintu membuka ke koridor |
| Ruang baris bawah | `y=0.58..0.84` | Pintu membuka ke koridor |
| Tangga A/B | sekitar `x=0.36` dan `x=0.64`, di sisi atas koridor | Landing koridor di `y=0.42` |
| Lift A/B | sekitar `x=0.36` dan `x=0.64`, di sisi bawah koridor | Landmark visual non-routable |

Garis dinding di sekitar pintu harus memiliki bukaan tepat pada garis tegak lurus antara node akses ruang dan ruang terkait. Tidak boleh ada garis dinding yang menutup bukaan tersebut.

## 3. Pemetaan 12 ruang dan node tujuan

Kode node dan ruang yang ada dipertahankan. Posisi node ruang tetap pada enam interval x lama; aset baru harus menempatkan bukaan pintu sejajar dengan marker tersebut. Semua node tujuan berada pada garis akses koridor `y=0.500`; ruang atas/bawah bergantian agar komposisi menyerupai referensi.

| Lantai | Kode ruang | Nama tampilan simulasi | `room_type` | Node yang dipertahankan | X normalized | Y normalized | Sisi koridor |
|---:|---|---|---|---|---:|---:|---|
| 1 | `FTK-001` | Ruang Multimedia | `other` | `SIM-N-01` | 0.142857 | 0.500000 | Atas |
| 1 | `FTK-002` | Laboratorium Komputer | `laboratory` | `SIM-N-02` | 0.285714 | 0.500000 | Bawah |
| 1 | `FTK-003` | Ruang Kelas A | `classroom` | `SIM-N-03` | 0.428571 | 0.500000 | Atas |
| 1 | `FTK-004` | Ruang Praktikum | `laboratory` | `SIM-N-04` | 0.571429 | 0.500000 | Bawah |
| 1 | `FTK-005` | Ruang Kelas B | `classroom` | `SIM-N-05` | 0.714286 | 0.500000 | Atas |
| 1 | `FTK-006` | Ruang Dosen | `lecturer` | `SIM-N-06` | 0.857143 | 0.500000 | Bawah |
| 2 | `FTK-007` | Ruang Kelas C | `classroom` | `SIM-N-07` | 0.142857 | 0.500000 | Atas |
| 2 | `FTK-008` | Laboratorium Jaringan | `laboratory` | `SIM-N-08` | 0.285714 | 0.500000 | Bawah |
| 2 | `FTK-009` | Ruang Seminar | `classroom` | `SIM-N-09` | 0.428571 | 0.500000 | Atas |
| 2 | `FTK-010` | Ruang Kelas D | `classroom` | `SIM-N-10` | 0.571429 | 0.500000 | Bawah |
| 2 | `FTK-011` | Laboratorium Multimedia | `laboratory` | `SIM-N-11` | 0.714286 | 0.500000 | Atas |
| 2 | `FTK-012` | Ruang Diskusi | `other` | `SIM-N-12` | 0.857143 | 0.500000 | Bawah |

Kode ruang V1 `SIM-R-01..12` hanya dipertahankan pada database lama sampai sinkronisasi terpisah disetujui. Pada fixture instalasi baru V2, `rooms.code` menggunakan `FTK-001..012`; ID ruangan, `room_id` node tujuan, dan checkpoint QR tetap dipertahankan dalam pemetaan logisnya.

Interpretasi marker: titik navigasi berada di koridor tepat di depan bukaan pintu, bukan di tengah ruang. Aset harus menampilkan pintu pada koordinat x yang sama. QR checkpoint yang sudah melekat ke `SIM-N-01..12` dapat mempertahankan node dan hash database; posisi QR fisik tetap harus ditinjau terhadap pintu simulasi. Tidak perlu membuat QR untuk simpang atau landing tangga.

## 4. Layout dan perbedaan lantai

### Lantai 1

- Tiga ruang berada di sisi atas dan tiga di sisi bawah, dengan pintu seluruhnya menghadap koridor tengah.
- Pintu depan berada di tengah sisi atas (`x=0.500`, sekitar `y=0.140`); pintu belakang di tengah sisi bawah (`x=0.500`, sekitar `y=0.860`). Pintu samping berada di sisi barat/timur pada garis koridor (`x≈0.080/0.920`, `y=0.500`). Semua diberi label akses gedung simulasi.
- Tangga A dan B berada di sisi atas koridor, masing-masing sekitar `x=0.360` dan `x=0.640`. Pintu/landing tangga menghadap koridor. Tangga A Lantai 1 sejajar dengan Tangga A Lantai 2, begitu pula B.
- Lift A dan B berada di sisi bawah koridor pada posisi x yang sama dengan tangga. Tampilkan simbol lift dan label “Lift — belum menjadi rute aktif”.

### Lantai 2

- Pertahankan koridor, enam posisi pintu, posisi tangga, dan posisi lift yang selaras dengan Lantai 1.
- Buat variasi ukuran beberapa ruang tanpa memindahkan titik pintu: sebagai pilihan ilustrasi, `FTK-008` dibuat lebih lebar dan `FTK-011` lebih dalam. `FTK-010` boleh memiliki garis partisi internal dekoratif, tetapi tetap satu ruang dan satu tujuan.
- Perimeter tidak menampilkan pintu depan/belakang/samping ataupun label “keluar”. Gunakan batas dinding luar yang kontinu. Jangan menambahkan akses keluar lantai kedua tanpa dasar baru.

### Sketsa topologi konseptual

```text
L1: Pintu samping -- N01 -- N02 -- C-W -- N03 -- C-M -- N04 -- C-E -- N05 -- N06 -- Pintu samping
                                             |                    |
                                          Tangga A              Tangga B
                                             ||                   ||
L2:               N07 -- N08 -- C-W -- N09 -- C-M -- N10 -- C-E -- N11 -- N12
```

Pintu depan dan belakang Lantai 1 masuk ke `C-M`. Lift A/B digambar di bawah koridor tanpa node rute. Sketsa menunjukkan konektivitas, bukan lintasan berbasis pengukuran.

## 5. Node koridor dan landing tangga

Kode berikut baru dan masih rancangan. Kode pendek berada di bawah batas kolom `navigation_nodes.code` 32 karakter. `node_type` memakai nilai yang sudah didukung schema.

| Kode node | Lantai | Tipe | X | Y | Fungsi |
|---|---:|---|---:|---:|---|
| `SIM-C-L1-W` | 1 | `corridor` | 0.360000 | 0.500000 | Simpang koridor dekat tangga A |
| `SIM-C-L1-M` | 1 | `corridor` | 0.500000 | 0.500000 | Simpang tengah; akses pintu depan/belakang |
| `SIM-C-L1-E` | 1 | `corridor` | 0.640000 | 0.500000 | Simpang koridor dekat tangga B |
| `SIM-S-L1-A` | 1 | `stairs` | 0.360000 | 0.420000 | Landing tangga A di sisi koridor |
| `SIM-S-L1-B` | 1 | `stairs` | 0.640000 | 0.420000 | Landing tangga B di sisi koridor |
| `SIM-C-L2-W` | 2 | `corridor` | 0.360000 | 0.500000 | Simpang koridor dekat tangga A |
| `SIM-C-L2-M` | 2 | `corridor` | 0.500000 | 0.500000 | Simpang tengah koridor |
| `SIM-C-L2-E` | 2 | `corridor` | 0.640000 | 0.500000 | Simpang koridor dekat tangga B |
| `SIM-S-L2-A` | 2 | `stairs` | 0.360000 | 0.420000 | Landing tangga A di sisi koridor |
| `SIM-S-L2-B` | 2 | `stairs` | 0.640000 | 0.420000 | Landing tangga B di sisi koridor |

Empat node akses Lantai 1:

| Kode node | Tipe | X | Y | Hubungan awal manual |
|---|---|---:|---:|---|
| `SIM-E-L1-FRONT` | `entrance` | 0.500000 | 0.140000 | Ke `SIM-C-L1-M` |
| `SIM-E-L1-BACK` | `entrance` | 0.500000 | 0.860000 | Ke `SIM-C-L1-M` |
| `SIM-E-L1-WEST` | `entrance` | 0.080000 | 0.500000 | Ke `SIM-N-01` |
| `SIM-E-L1-EAST` | `entrance` | 0.920000 | 0.500000 | Ke `SIM-N-06` |

Pilih titik awal menampilkan “Pintu depan — Lantai 1” sebagai pilihan paling jelas; pengguna dapat memilih pintu belakang/samping atau mengetuk simpang koridor. Di Lantai 2, tawarkan simpang koridor, bukan pintu keluar. Jika tidak ada titik awal, jangan menganggap GPS/posisi pengguna; minta pengguna memilih manual atau memakai QR yang valid. Pintu awal adalah asal rute, bukan klaim bahwa pengguna saat ini berada di sana.

## 6. Rancangan edge dan perubahan minimum

Semua edge aktif harus memiliki bobot positif, menghubungkan node aktif dalam gedung yang sama, dan mengikuti lintasan terbuka di koridor atau konektor. `is_bidirectional=true` dipakai untuk koridor, pintu, dan tangga pada simulasi ini. Tidak ada routing lift.

### Koridor per lantai

Urutan spine yang menggantikan lintasan lurus sederhana saat ini:

```text
N01 -- N02 -- C-W -- N03 -- C-M -- N04 -- C-E -- N05 -- N06
```

Pola kode Lantai 1 di atas diulang dengan `N07..N12` dan `C-L2-*` pada Lantai 2. Pertahankan edge `N01-N02` dan `N05-N06`. Pada setiap lantai, pecah edge `N02-N03`, `N03-N04`, dan `N04-N05` untuk memasukkan `C-W`, `C-M`, dan `C-E`. Ini menghasilkan 8 edge koridor per lantai. Edge baru adalah lintasan pendek di dalam koridor, bukan garis melintasi ruang.

### Tangga

- Hubungkan `C-L1-W ↔ S-L1-A` dan `C-L2-W ↔ S-L2-A` sebagai edge pendekatan `corridor`.
- Hubungkan `C-L1-E ↔ S-L1-B` dan `C-L2-E ↔ S-L2-B` sebagai edge pendekatan `corridor`.
- Hubungkan `S-L1-A ↔ S-L2-A` dan `S-L1-B ↔ S-L2-B` sebagai edge lintas lantai `stairs`, bidirectional.
- Nonaktifkan edge lama `SIM-N-01 ↔ SIM-N-07` bertipe `stairs`. Jangan biarkan rute tangga berakhir pada node ruang.

### Pintu Lantai 1

Hubungkan pintu depan dan belakang ke `SIM-C-L1-M`; hubungkan pintu samping barat/timur ke `SIM-N-01`/`SIM-N-06`. Gunakan `connection_type=entrance`. Tidak ada node atau edge pintu keluar baru di Lantai 2.

### Bobot

Untuk lintasan horizontal/vertikal satu lantai dalam model simulasi, kandidat bobot mengikuti skala denah:

```text
horizontal_weight = abs(delta_x_normalized) × 70.000
vertical_weight   = abs(delta_y_normalized) × 46.667
```

Contoh koridor: N01→N02 ≈ 10 m; N02→C-W ≈ 5.2 m; C-W→N03 ≈ 4.8 m. Edge pendekatan koridor-ke-landing tangga ≈ 3.7 m. Gunakan presisi yang konsisten dan tandai sumber sebagai bobot simulasi/manual. Bobot dua edge tangga vertikal boleh memakai 8 m simulasi hanya jika tetap divalidasi sebagai biaya rute ilustratif; jangan mengklaim sebagai panjang tangga terukur. Dua nilai di lantai dapat sama karena landing sengaja disejajarkan.

Hasil rancangan: 26 node aktif (12 tujuan lama + 14 node baru) dan 26 edge aktif (16 koridor, 4 pendekatan tangga, 2 lintas lantai tangga, 4 akses masuk Lantai 1). Lift tidak dihitung sebagai edge aktif. Hitungan ini target fixture rancangan, bukan keadaan database saat ini.

## 7. Kompatibilitas QR, API, dan Flutter

- Pertahankan kode dan ID database node lama `SIM-N-01..12`, `room_id`, serta relasi 12 checkpoint. Untuk fixture V2, gunakan `rooms.code=FTK-001..012` dan nama ruang pada tabel di atas; mapping existing V1 `SIM-R-01..12` harus diperbarui melalui rencana sinkronisasi terpisah. Koordinat node tetap sejajar dengan pintu koridor.
- Jangan membaca atau menampilkan hash/token QR. Node koridor, tangga, dan entrance tidak memerlukan checkpoint QR untuk rancangan MVP ini.
- Pertahankan envelope Graph API dan field yang sudah ada. Flutter membaca node/edge aktif, membangun adjacency sesuai `is_bidirectional`, dan menghitung Dijkstra lokal. Tidak ada endpoint rute server-side.
- Saat pindah lantai, tampilkan segmen lantai terpilih dan konfirmasi pengguna untuk instruksi tangga sesuai dokumen UI. Jangan menampilkan marker lift seolah bisa dipilih sebagai rute.
- Marker tujuan harus berlabel ruang; marker koridor/entrance/tangga perlu ikon dan label semantik berbeda. Di peta kecil, hindari teks kode node permanen di atas denah; tampilkan nama lewat seleksi/panel agar tidak menutupi rute.
- Pastikan ukuran target kontrol peta minimal 48 dp pada Android dan jarak antarkontrol cukup. SVG tetap dirender dengan `BoxFit.contain`; uji overlay pada portrait, landscape, dan layar kecil. Untuk UI responsif Flutter gunakan constraints aktual (`LayoutBuilder`), bukan ukuran tetap.
- Perubahan graph harus menaikkan `graph_version` satu kali dan memicu pemuatan graph baru di Flutter. Klien versi lama tidak boleh memakai koordinat/edge cache lama setelah versi berubah.

## 8. Rencana update data existing (belum dijalankan)

Perubahan ini tidak tampak memerlukan perubahan schema. Namun graph live sudah published dan akan berubah cukup signifikan; update harus berupa prosedur terkontrol terpisah:

1. Aset V2 disimpan terpisah pada `design/floor-plans/simulation/v2/`; instalasi baru menyalinnya ke `simulation/floorplans/v2/`. Aset V1 dan path V1 yang sudah dipakai database published tetap tersedia. Validasi XML, `viewBox`, label simulasi, dimensi, bukaan pintu, posisi node, serta kecocokan landing.
2. Perbarui seeder hanya untuk instalasi baru agar membuat kode/nama ruang FTK simulasi, mempertahankan node/checkpoint dan mengatur nama node tujuan dari nama ruang. Jangan jalankan seeder ulang pada database existing.
3. Buat command sync khusus yang default-nya preview read-only. Preview menampilkan target `SIM-BLD-A`, DB lokal yang diizinkan, graph_version yang diharapkan (`2` pada DB V1 existing), jumlah node/edge aktif, dan diff kode/field; jangan tampilkan QR hash/token.
4. Mode apply kelak harus meminta `--confirm=SIM-BLD-A`, memverifikasi koneksi MySQL `127.0.0.1:3306/unipath_db`, `APP_ENV=local`, building published, graph version 2, dua lantai, 12 room/node destination dan edge lama yang tepat. Berhenti bila keadaan aktual berbeda.
5. Salin aset V2 berversi tanpa overwrite. Dalam satu transaksi/locking, verifikasi mapping 12 ruang `SIM-R-01..12` ke `FTK-001..012`, tidak ada konflik unique per lantai, lalu ubah `code`, `name`, dan `room_type` pada row ruang yang sama serta samakan nama node tujuan. Pertahankan seluruh primary key ruang/node, `room_id`, dan relasi 12 checkpoint QR. Buat node baru, perbarui edge koridor yang terpilih dan bobotnya, nonaktifkan edge tangga lama, tambahkan edge koridor/entrance/tangga baru, validasi konektivitas/tipe/lantai, lalu naikkan graph_version dari 2 ke 3 satu kali. Tidak ada delete, truncate, seeder, perubahan akun/QR, atau jalur bypass draft/publikasi.
6. Verifikasi sebelum commit transaksi bahwa setiap tujuan dapat dicapai dari pintu/simpang yang diizinkan, edge tidak memotong ruang, landing tangga sejajar dan koneksi dua arah, lift tidak aktif di graph, serta SVG dan koordinat sepadan. Update harus atomik agar API published tidak melihat graph setengah terpasang.
7. Setelah approval terpisah untuk apply, uji API read-only, SVG response, graph_version, hitungan tujuan, path lintas lantai, serta invalidasi cache Flutter. Pertahankan aset lama untuk pemulihan terencana.

Implementasi transisi tersedia pada `backend/app/Console/Commands/SyncSimulationGraphV2.php` dengan signature `unipath:sync-simulation-graph-v2`. Jalankan preview dari folder `backend/` dengan `php artisan unipath:sync-simulation-graph-v2`; mode default hanya membaca dan tidak menyalin file. Command metadata lama `unipath:simulation-floorplans` khusus V1 dan tidak boleh digunakan untuk migrasi graph V2.

Apply kelak memerlukan persetujuan operator terpisah dan `php artisan unipath:sync-simulation-graph-v2 --apply --confirm=SIM-BLD-A`. Apply dibatasi ke `APP_ENV=local` dan MySQL `127.0.0.1:3306/unipath_db`, memvalidasi ulang baseline published V1/`graph_version=2` di dalam transaksi dengan row locking, mempertahankan ID room/node dan relasi QR, lalu mengubah `graph_version` menjadi 3 satu kali. Gedung tetap published. Apply tidak dijalankan saat implementasi atau pengujian ini disiapkan.

Kedua SVG V2 disalin secara eksklusif dan divalidasi pada private storage sebelum transaksi DB; aset V1 tidak ditimpa atau dihapus. Kegagalan DB me-rollback perubahan record dan menghapus hanya file V2 yang dibuat invocation tersebut setelah hash file lokal cocok. Filesystem tidak dapat ikut dalam transaksi MySQL: proses yang berhenti mendadak dapat meninggalkan file V2 orphan yang belum direferensikan. Jangan menghapus file orphan sebelum memeriksa bahwa tidak ada row floor yang menggunakannya; preview apply berikutnya hanya memakai ulang aset yang identik dan menolak file bentrok.

Endpoint graph/detail membaca data versi dan lantai dalam satu transaksi baca, sehingga satu response graph tidak menggabungkan record sebelum/sesudah commit. API floorplan saat ini menggunakan URL stabil tanpa parameter versi agar tetap kompatibel dengan Flutter yang ada. Karena klien lama dapat menyimpan graph dan meminta denah setelah commit, deployment V2 perlu jendela pemeliharaan: hentikan Laravel HTTP server sebelum apply, jalankan command, verifikasi graph serta aset, lalu hidupkan server dan restart/reload aplikasi agar graph dan SVG diambil ulang bersama. Tanpa jendela ini, klien aktif yang menyimpan graph V1 dapat meminta SVG V2 sesudah commit; command tidak dapat menolak request itu berdasarkan versi karena kontrak klien belum mengirim versi. Response denah `no-store`. Command apply tidak mengubah status publikasi atau menyajikan graph parsial.

## 9. Urutan implementasi berikutnya

1. Review mapping ini bersama developer Flutter dan Laravel; konfirmasi nama pintu/posisi tangga serta keputusan bobot simulasi.
2. Buat SVG Lantai 1 dan 2 dari koordinat yang sama, dengan bukaan pintu dan tanda `SIMULASI`; validasi tampilan `BoxFit.contain` sebelum menyentuh data.
3. Perbarui fixture seeder untuk graph 26 node/26 edge dan tambahkan tes koordinat, komponen konektivitas, edge aktif/nonaktif, serta bobot positif.
4. Bangun preview command dan tes idempotensi/precondition; tinjau SQL/field target tanpa apply.
5. Minta persetujuan terpisah untuk sinkronisasi database, lalu jalankan hanya pada target yang diverifikasi.
6. Setelah API dan versi graph tervalidasi, uji Flutter manual start dari entrance/corridor, Dijkstra lintas lantai, overlay di dua SVG, dan perilaku konfirmasi lantai.

## 10. Rujukan

- `docs/05-Database-Design.md` — tipe node/edge, koordinat, bobot simulasi, checkpoint, dan graph_version.
- `docs/08-API-Specification.md` — DTO graph, publikasi, normalized coordinates, dan Dijkstra pada Flutter.
- `docs/12-Mobile-Design-System-and-Navigation.md` — peta map-centric, pemilihan titik awal, floor switch, label simulasi, dan status interaksi.
- `design/floor-plans/simulation/README.md` dan SVG saat ini — mapping aset serta posisi node lama.
- `backend/database/seeders/UniPathSimulationSeeder.php` — fixture ruang, node, edge dan QR checkpoint saat ini.
- Gambar referensi yang diberikan pengguna — inspirasi layout saja, tidak menjadi sumber ukuran/geometri aktual.

Skill UI/UX Pro Max dipakai untuk meninjau label ringkas, target sentuh Android, dan layout responsif Flutter. Panduan yang cocok diterapkan di sini: label tidak boleh terpotong tanpa cara mengungkap label lengkap, kontrol harus mudah disentuh, dan overlay responsif mengikuti constraints/layout hasil `BoxFit.contain`. Rekomendasi skill tidak mengubah design system Indigo/Manrope proyek.
