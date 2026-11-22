# UniPath — Sistem Desain Mobile dan Spesifikasi Navigasi

**Versi:** 1.0 (rancangan implementasi)
**Status:** Spesifikasi desain; belum diimplementasikan atau diuji pada perangkat
**Platform:** Flutter Android, feature-first, Riverpod
**Acuan utama:** `docs/09-UI-UX-Guidelines.md`, `docs/08-API-Specification.md`, `docs/03-SRS.md`, `docs/04-System-Architecture.md`, dan `docs/10-Development-Roadmap.md`.

Dokumen ini menerjemahkan pedoman UI UniPath menjadi arahan kerja untuk navigasi mobile dan kerangka tiga modul. Dokumen ini tidak mengubah kontrak API atau prioritas fitur. Semua angka visual adalah token awal yang tetap perlu diperiksa pada perangkat Android dan uji kontras.

## 1. Arah visual

UniPath memakai gaya **modern minimalis, map-centric, dan berorientasi tugas**. Denah atau peta menjadi konten utama; kontrol dan petunjuk muncul sebagai panel ringkas yang tidak menutupi rute. Nuansa kampus hadir melalui tipografi dan label informasi yang rapi, bukan dekorasi akademik.

- Warna brand tetap **Indigo Tech** dan tipografi tetap **Manrope**, sesuai pedoman proyek.
- Canvas netral menjaga denah terbaca. Indigo digunakan untuk aksi utama, fokus, pilihan aktif, dan garis rute.
- Gunakan kalimat singkat dalam Bahasa Indonesia, misalnya “Cari tujuan”, “Pilih titik awal”, dan “Lanjut ke Lantai 2 melalui tangga”.
- Semua gedung/denah simulasi selalu menampilkan label **SIMULASI**. Jangan menyebutnya denah resmi atau menjanjikan akurasi lapangan.
- Jangan membuat UI GPS jalan atau PDR seolah berfungsi sebelum provider dan perilakunya benar-benar tersedia.

### Catatan penggunaan UI/UX Pro Max

Skill digunakan untuk pencarian design-system, pedoman Flutter, dan panduan aksesibilitas. Dua hasil design-system generik mengarah ke layout portfolio/situs dan tipografi serif, sehingga tidak cocok untuk aplikasi map-centric UniPath dan tidak diadopsi. Pencarian warna edukasi juga tidak memberi palet yang lebih sesuai daripada Indigo proyek. Panduan yang relevan untuk diterapkan adalah layout adaptif Flutter (`LayoutBuilder`), navigasi bertipe, target Android minimal 48 dp, dan jarak antarkontrol yang cukup. Source of truth visual tetap dokumen proyek.

## 2. Design tokens

Semua warna dipetakan melalui token semantik ke `ColorScheme`/`ThemeData`; screen tidak mengulang nilai hex sendiri. Token light mode berikut mempertahankan usulan pada pedoman UI/UX v1.0.

### 2.1 Warna light mode

| Token | Nilai | Pemakaian |
|---|---|---|
| `brand.deep` | `#3730A3` | Identitas dan aksen brand yang kuat |
| `brand.primary` | `#4F46E5` | Tombol primer, fokus, seleksi, dan garis rute |
| `brand.soft` | `#A5B4FC` | Isian dekoratif nonteks; jangan untuk teks kecil |
| `brand.tint` | `#EEF2FF` | Permukaan item terpilih dan highlight lembut |
| `bg.canvas` | `#F8FAFC` | Latar halaman |
| `bg.surface` | `#FFFFFF` | Kartu, field, bottom sheet |
| `bg.subtle` | `#F1F5F9` | Panel sekunder dan skeleton |
| `text.primary` | `#0F172A` | Judul dan isi utama |
| `text.secondary` | `#475569` | Deskripsi dan metadata penting |
| `text.muted` | `#64748B` | Metadata sekunder; tetap harus lolos uji kontras |
| `border.default` | `#CBD5E1` | Outline, pembatas, kontrol |
| `focus.ring` | `#4F46E5` | Fokus input dan kontrol |
| `status.success` | `#15803D` | Teks/ikon status berhasil atau aktif |
| `status.warning` | `#B45309` | Teks/ikon perhatian dan simulasi |
| `status.error` | `#B91C1C` | Teks/ikon kegagalan |
| `status.info` | `#0369A1` | Teks/ikon informasi |

Marker awal dan tujuan harus berbeda bentuk serta mempunyai label, bukan dibedakan melalui warna saja. Garis rute memakai Indigo dengan panah arah. Gunakan label teks “Mulai” dan “Tujuan”; simbol tangga harus disertai teks perpindahan lantai.

### 2.2 Tipografi

| Token | Ukuran awal | Weight | Penggunaan |
|---|---:|---:|---|
| `display` | 28 sp | 700 | Sapaan atau judul beranda |
| `heading1` | 24 sp | 700 | Judul halaman |
| `heading2` | 20 sp | 700 | Judul bagian atau panel rute |
| `heading3` | 16 sp | 600–700 | Judul kartu/ruangan |
| `body` | 14–16 sp | 400–500 | Isi, input, instruksi |
| `bodySmall` | 13–14 sp | 400–500 | Metadata |
| `label` | 14 sp | 600 | Tombol, tab, field |
| `caption` | 12 sp | 500 | Metadata nonkritis, badge |

Gunakan Manrope dengan fallback sans-serif, ikuti text scaling Android, dan izinkan label membungkus. Jangan menurunkan ukuran teks untuk memaksa semua informasi masuk ke satu baris.

### 2.3 Ukuran, bentuk, dan gerak

| Kelompok | Token awal |
|---|---|
| Spacing | `4, 8, 12, 16, 20, 24, 32, 40 dp` |
| Gutter ponsel | `16 dp` |
| Radius field/tombol | `12 dp` |
| Radius kartu/bottom sheet | `16 dp` |
| Radius dialog | `16 dp` |
| Radius badge | `8 dp` atau pill untuk label singkat |
| Ikon | `20–24 dp` |
| Target sentuh | minimum `48 × 48 dp`; jarak kontrol berdekatan minimal `8 dp` |
| Elevation | `0–2 dp` untuk surface; sampai `4 dp` untuk overlay yang perlu terangkat |
| Motion | feedback tekan segera; transisi singkat dan tidak menggeser layout |

Hormati safe area, status bar, keyboard, dan navigation gesture. Untuk lebar kecil, susun vertikal dan gunakan `LayoutBuilder`; jangan menetapkan lebar panel yang mengasumsikan satu model HP.

### 2.4 Ikon dan aksesibilitas

- Tahap awal memakai satu keluarga ikon Material yang sudah tersedia di Flutter; gunakan gaya outline untuk keadaan normal dan filled untuk pilihan aktif.
- Jangan gunakan emoji sebagai ikon. Kontrol ikon saja memerlukan label semantik/tooltip yang bermakna.
- Target kontras: teks biasa sekurangnya 4.5:1, teks besar sekurangnya 3:1, dan batas/ikon kontrol penting sekurangnya 3:1. Angka ini adalah kriteria uji, bukan klaim hasil pengukuran token.
- State tidak boleh hanya dibedakan dengan warna. Sediakan teks, ikon/bentuk, dan state screen reader.
- Navigasi peta harus memiliki kontrol tombol sebagai alternatif gesture. Jangan memakai swipe layar penuh yang bertabrakan dengan back gesture Android.

## 3. Struktur informasi aplikasi

### 3.1 Shell pengguna akademik

Pertahankan lima tab yang ditetapkan pedoman proyek. Label selalu terlihat.

| Tab | Tujuan |
|---|---|
| **Beranda** | Pencarian lokasi dan pintasan modul yang benar-benar tersedia |
| **Peta** | Pencarian tujuan dan navigasi outdoor/indoor |
| **Ruangan** | Pencarian ruangan, jadwal, ketersediaan, reservasi |
| **Aktivitas** | “Reservasi saya” dan “Laporan saya”; bukan feed agregasi baru |
| **Profil** | Identitas ringkas, role, pengaturan sesi, keluar |

Tab dapat ditampilkan sebagai shell produk, tetapi modul yang API/UI-nya belum tersedia harus diberi state “Belum tersedia” atau tidak diaktifkan. Jangan mengisi jadwal, ketersediaan, reservasi, atau laporan dengan data sukses palsu.

### 3.2 Akses tamu

Navigasi gedung/denah dan pencarian lokasi adalah publik menurut API. Rancangan shell tamu dibuat ringkas: **Jelajah** dan **Peta**, dengan tombol masuk sebagai aksi terpisah. Reservasi, jadwal akademik, laporan pribadi, dan profil memerlukan sesi yang sesuai. Welcome/guest entry belum ada pada skeleton Flutter saat ini; tambahkan pada implementasi navigasi sebagai perubahan UI lokal tanpa mengubah aturan server.

### 3.3 Alur navigasi utama

```mermaid
flowchart TD
    Home[Beranda / Jelajah] --> Search[Cari gedung atau ruangan]
    Search --> Results[Hasil lokasi publik]
    Results --> Building[Detail gedung dan lantai aktif]
    Building --> Destination[Pilih ruangan tujuan]
    Destination --> Start[Pilih titik awal]
    Start -->|QR valid| ConfirmQR[Konfirmasi checkpoint dan lantai]
    Start -->|Manual| SelectOnPlan[Pilih node awal di denah]
    ConfirmQR --> Map[Denah 2D + rute lokal]
    SelectOnPlan --> Map
    Map -->|Pindah lantai| Connector[Instruksi tangga/lift + konfirmasi lantai]
    Connector --> Map
    Map -->|Tujuan tercapai| Arrived[Konfirmasi tiba]
    Home --> Rooms[Ruangan]
    Home --> Activity[Aktivitas]
    Home --> Profile[Profil]
```

Pencarian gedung/ruangan memakai `GET /locations/search`; daftar publik memakai `GET /buildings`; detail dan lantai memakai `GET /buildings/{id}`; graph memakai `GET /buildings/{id}/graph`. SVG diambil melalui `floorplan_url` API. Flutter menjalankan Dijkstra lokal atas edge aktif, menghormati arah dan konektor; tidak ada endpoint hitung rute server-side.

## 4. Spesifikasi layar

| Layar | Susunan dan aksi utama | State dan batas |
|---|---|---|
| **Beranda/Jelajah** | Sapaan ringkas, search field “Cari gedung atau ruangan”, pintasan “Navigasi”, “Cari ruangan”, dan “Buat laporan” sesuai akses | Jangan tampilkan jadwal/availability/recent reports palsu. Pintasan belum terhubung diberi status belum tersedia |
| **Hasil pencarian** | List item nama, jenis lokasi, gedung/lantai bila relevan; seluruh item mudah dipilih | Loading skeleton, hasil kosong dengan reset query, koneksi gagal dengan retry; tidak menebak jumlah hasil |
| **Detail gedung** | Nama, label SIMULASI yang jelas, versi graf, daftar dua lantai dan tombol lihat denah | Jangan menyiratkan gedung resmi. Jika graf/denah tidak tersedia, nonaktifkan “Mulai rute” dan jelaskan sebab |
| **Pilih tujuan** | Cari ruangan, tampilkan nama, lantai, dan gedung; pilih satu tujuan | Hanya lokasi yang dikembalikan API. Tidak menampilkan jadwal atau kapasitas dari data navigasi |
| **Pilih titik awal** | Pilihan “Pindai QR” dan “Pilih di denah”; tampilkan lantai aktif | Izin kamera diminta saat scan digunakan. QR invalid mempertahankan titik awal lama dan menawarkan scan ulang/manual |
| **Peta indoor** | Denah memenuhi layar; switch lantai, marker awal/tujuan, garis rute berpanah, tombol scan QR dan recenter, kartu instruksi yang dapat diciutkan | Badge “SIMULASI”; loading graph/denah, graph unavailable, no-route, dan retry; route overlay tidak menutupi marker atau kontrol |
| **Perpindahan lantai** | Instruksi kontekstual, misalnya “Naik tangga ke Lantai 2”; CTA “Saya di Lantai 2” untuk konfirmasi/switch | GPS tidak dipakai untuk menentukan lantai. Jangan pindah lantai otomatis tanpa sinyal yang tervalidasi |
| **Petunjuk rute** | Langkah berikutnya, nama ruang/konektor, estimasi bobot total dan jarak bila layak | Bobot edge adalah nilai fixture/manual; tampilkan sebagai estimasi simulasi. Tidak ada rute palsu saat tujuan tidak terjangkau |
| **Ruangan** | Search/filter lokasi; tahap selanjutnya menambahkan detail jadwal dan availability | Fitur waktu/reservasi baru aktif setelah API scheduling siap |
| **Aktivitas** | Entry “Reservasi saya” dan “Laporan saya” | Bukan feed/notification center. Masing-masing menunggu endpoint modul terkait |
| **Profil** | Nama, role student/lecturer, tombol keluar | Admin tidak memperoleh akses mobile khusus dari desain UI |

### 4.1 Komposisi peta untuk layar kecil

1. Gunakan canvas denah sebagai area dominan dan pertahankan proporsi `width_m`/`height_m` dari metadata lantai.
2. Letakkan tombol kembali serta badge simulasi di area aman atas; kontrol lantai dekat sisi peta dengan target minimal 48 dp.
3. Tempatkan kontrol scan/recenter pada posisi yang mudah dijangkau ibu jari, dengan jarak antartarget minimal 8 dp.
4. Kartu rute berada di bawah sebagai bottom sheet ringkas; ketika diperluas, konten denah tetap dapat dipahami dan kontrol penting tetap dapat dicapai.
5. Marker awal dan tujuan memakai bentuk/label berbeda. Garis rute menggunakan panah; tangga/lift menggunakan simbol beserta teks dan lantai asal/tujuan.
6. Ketika memilih floor lain, pertahankan route state dan sorot konektor yang relevan. Minta konfirmasi pengguna saat benar-benar berpindah lantai.

### 4.2 Label simulasi

Gunakan badge berkontras dan tidak bergantung warna:

> **SIMULASI · Bukan denah resmi**

Tampilkan pada detail gedung, denah, dan ringkasan rute. Hindari menaruhnya hanya di halaman bantuan atau metadata tersembunyi.

## 5. Komponen reusable minimum

- `UniPathSearchField`: label, clear action, debounce, submit, fokus dan error.
- `LocationResultTile`: nama, tipe lokasi, hierarki gedung/lantai, selected state.
- `SimulationBadge`: label teks yang konsisten.
- `FloorSelector`: pilihan lantai dengan label eksplisit dan selected semantics.
- `FloorplanViewport`: skala/transform konsisten, pan/zoom terkontrol, tap node, dan route overlay.
- `MapActionButton`: kontrol ikon dengan tooltip/semantics dan target sentuh 48 dp.
- `RouteMarker`: varian start, destination, current/manual, dan connector; masing-masing punya label semantik.
- `RouteInstructionSheet`: ringkasan rute, langkah berikutnya, lantai, dan aksi lanjut.
- `AsyncStatePanel`: satu pola loading, empty, error/retry, no-route, serta success.
- `FeatureEntryCard`: pintasan modul dengan state tersedia/belum tersedia yang tidak menyesatkan.

Semua komponen menggunakan token theme. Jangan menambah package ikon, animasi, state management, atau routing hanya untuk mendukung tampilan.

## 6. State dan microcopy

| Kondisi | Tampilan/aksi |
|---|---|
| Memuat gedung/graph | Skeleton untuk daftar; indikator kecil yang tidak menutup peta |
| Belum ada hasil | “Lokasi tidak ditemukan.” + hapus/perbaiki kata kunci |
| Jaringan gagal | “Koneksi bermasalah. Periksa jaringan lalu coba lagi.” + tombol “Coba lagi” |
| Graph/denah tidak tersedia | “Denah belum dapat dimuat.” + “Coba lagi”; jangan tampilkan graph lama sebagai data terbaru tanpa penanda |
| QR invalid | “QR tidak dikenali. Pindai ulang atau pilih posisi manual.” Titik awal yang sudah valid tidak berubah |
| Start/destination tidak valid | Minta pilih ulang dari node valid; jangan menghitung rute |
| No route | “Rute tidak tersedia untuk titik ini.” + ubah titik awal/tujuan |
| Perubahan `graph_version` | Beri tahu peta berubah, muat ulang graph, lalu hitung rute baru |
| Lokasi/kamera ditolak | Jelaskan izin dipakai untuk fungsi terkait dan tawarkan manual/QR yang tersedia; jangan minta izin background |
| Tujuan tercapai | “Kamu berada di titik tujuan.” dengan aksi selesai atau cari tujuan lain |

Pertahankan query dan pilihan aman saat retry. Hentikan aksi tulis ganda pada proses yang memang melakukan submit. Autentikasi berakhir harus tetap melewati auth gate yang sudah ada.

## 7. Kesesuaian dengan Flutter saat ini

Skeleton Flutter memakai Flutter Material 3, `flutter_riverpod`, dan feature-first (`features/auth/...`). Pertahankan Riverpod untuk state dan buat modul navigasi terpisah; jangan memindahkan atau merombak Authentication Foundation.

Struktur target minimum:

```text
mobile/lib/features/navigation/
  data/          # API repository dan DTO gedung/graph/floorplan
  domain/        # graph, node, edge, route result
  application/   # Riverpod providers/notifiers untuk fetch dan pemilihan rute
  presentation/  # search, building detail, indoor map, route sheet
```

Gunakan API `floorplan_url` relatif terhadap base URL backend yang sudah dikonfigurasi. Untuk USB, base URL debug tetap `http://127.0.0.1:8000/api/v1` bersama `adb reverse` sesuai setup sebelumnya; pastikan aturan HTTP hanya untuk debug.

`pubspec.yaml` saat ini belum menyertakan renderer SVG atau font Manrope lokal. Ini keputusan implementasi terbuka: evaluasi renderer SVG yang kompatibel dengan versi Flutter proyek dan lisensinya sebelum dipilih; siapkan Manrope sebagai aset/font yang lisensinya sesuai atau gunakan fallback sistem. Dokumen ini tidak menambah dependency dan tidak mengunduh aset.

## 8. Rencana implementasi Navigation MVP

Urutan kerja disesuaikan untuk tim dua orang dan menghindari integrasi luas sebelum slice peta berjalan.

1. **Kontrak dan token:** mapping DTO sesuai response API aktual, `ColorScheme`/text theme dari token di atas; unit test untuk parser dan URL floorplan relatif.
2. **Discovery:** repository Riverpod untuk list gedung, lokasi search, detail; state loading/empty/error/retry; test memakai fake API.
3. **Graph model dan Dijkstra lokal:** node/edge active, bidirectional vs directed, connector lintas lantai, invalid reference, start=destination, disconnected dan no-route; unit test terisolasi.
4. **Denah 2D:** pilih renderer SVG setelah evaluasi dependency; validasi ukuran dan transform dari normalized `x/y` ke viewport; overlay marker dan polyline.
5. **Pemilihan awal/tujuan:** destination dari API, start manual dari node valid, kemudian integrasi QR endpoint tanpa menyimpan token ke log.
6. **Petunjuk lintas lantai:** instruction sheet dan konfirmasi perpindahan manual; perbarui posisi graf hanya dari checkpoint/aksi pengguna yang valid.
7. **Integrasi perangkat:** `flutter analyze`, `flutter test`, lalu smoke test HP USB untuk fetch gedung, graph, SVG, Dijkstra dan error jaringan. Jangan menyatakan lulus perangkat sebelum dijalankan.
8. **Entry modul lain:** aktifkan jadwal/reservasi dan Facility Reporting dalam slice terpisah ketika API/backend modul tersedia; jangan isi dengan respons sukses dummy.

## 9. Acceptance review desain

- [ ] Pada lebar 320–360 dp, judul, search field, tab, tombol dan teks rute tidak overflow.
- [ ] Peta menghormati safe area dan route overlay tidak menutupi tujuan atau tombol penting.
- [ ] Semua kontrol peta mencapai target 48 dp dan memiliki label screen reader.
- [ ] Node, edge, arah dan pindah lantai dapat dipahami tanpa mengandalkan warna.
- [ ] Font besar Android tetap dapat digunakan; teks boleh membungkus.
- [ ] Loading, empty, error, QR invalid, no-route dan graph-version update memiliki aksi pemulihan.
- [ ] Badge simulasi tampil di semua konteks denah/rute.
- [ ] Tidak ada klaim GPS indoor, outdoor routing, PDR, jadwal, ketersediaan, reservasi, atau laporan yang belum terhubung.
- [ ] Kontras pasangan teks/permukaan, fokus, disabled state, dan overlay peta diukur pada implementasi.

Belum dilakukan: implementasi Flutter, screenshot review, uji aksesibilitas, contrast measurement, uji layout perangkat kecil, serta pengujian HP Android untuk modul navigasi.
