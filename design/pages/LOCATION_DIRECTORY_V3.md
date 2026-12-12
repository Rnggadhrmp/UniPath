# Spesifikasi Desain Final — Direktori Lokasi V3 (`/lokasi`)

Dokumen ini adalah spesifikasi desain kanonik **Campus Explorer V3 (Hybrid Architectural Workspace)** untuk halaman publik **`GET /lokasi`** (`portal.locations.index`) pada UniPath User Web.

> **Status Supersede & Preservasi Histori**
> - Dokumen ini **menggantikan (supersedes)** acuan visual [LOCATION_DIRECTORY.md](LOCATION_DIRECTORY.md) (frame lama `5:6557` / `24:686` dan turunan `26:*`) khusus untuk modul direktori lokasi `/lokasi`.
> - Dokumen historis [LOCATION_DIRECTORY.md](LOCATION_DIRECTORY.md), [CAMPUS_MAP.md](CAMPUS_MAP.md), [DESIGN_SYSTEM.md](../DESIGN_SYSTEM.md), dan [FIGMA_TO_LARAVEL_MAPPING.md](../FIGMA_TO_LARAVEL_MAPPING.md) tetap dipertahankan utuh sebagai arsip desain.
> - Frame 1920px V3 pra-koreksi (`2092:23528` Light & `2092:23967` Dark pada section `2092:23520`) **digantikan** untuk acuan implementasi oleh frame kanonik terkoreksi pada section **`2095:38648`** (`2095:38655` Light & `2095:38963` Dark).
> - Rujukan perilaku, data, keamanan, dan kontrak Laravel tetap mengikuti [CAMPUS_EXPLORER_V3_FIGMA_MAPPING.md](../CAMPUS_EXPLORER_V3_FIGMA_MAPPING.md).

---

## 1. Manifest Frame Kanonik & Historis Figma

File Figma: `https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath` (Halaman `Web User`, `0:1`).

| Peran | Node ID | Nama Frame | Dimensi (px) | Status QA | Status Acuan |
| --- | --- | --- | --- | --- | --- |
| **Kanonik 1920 Light** | [`2095:38655`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-38655) | Canonical 1920 · Lokasi (`/lokasi`) · Light | `1920 × 1080` | 0 overflow | **Acuan Implementasi Utama** |
| **Kanonik 1920 Dark** | [`2095:38963`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-38963) | Canonical 1920 · Lokasi (`/lokasi`) · Dark | `1920 × 1080` | 0 overflow | **Acuan Implementasi Utama** |
| **Responsif 1440–320** | [`2095:34787`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-34787) | Section `User Web — Campus Explorer V3 Responsive` (10 frame `/lokasi`) | 1440 / 1366 / 768 / 390 / 360 / 320 | 0 overflow | **Acuan Responsif Utama** (rincian di [CAMPUS_EXPLORER_V3_RESPONSIVE.md](CAMPUS_EXPLORER_V3_RESPONSIVE.md)) |
| **Narrow Parity Dark** | [`2095:39843`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-39843), [`2095:39974`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-39974) | Narrow Parity · Lokasi · 360px & 320px · Dark | `360 × 998`, `320 × 1030` | 0 overflow | **Acuan Paritas Tema Sempit** |
| **Papan State Lengkap** | [`2095:38396`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-38396) | Location Directory (`/lokasi`) — Complete UI States (Light & Dark) | `1920 × 980` | 0 overflow | **Acuan State Utama** (rincian di [CAMPUS_EXPLORER_V3_STATES.md](CAMPUS_EXPLORER_V3_STATES.md)) |
| Pra-koreksi 1920 Light | [`2092:23528`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2092-23528) | Campus Explorer V3 — Hybrid Architectural Workspace · Light | `1920 × 1080` | Arsip | **Superseded** (masih menampilkan seleksi peta palsu) |
| Pra-koreksi 1920 Dark | [`2092:23967`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2092-23967) | Campus Explorer V3 — Hybrid Architectural Workspace · Dark | `1920 × 1080` | Arsip | **Superseded** (masih menampilkan seleksi peta palsu) |

### Resolusi Inkonistensi Pra-Koreksi → Kanonik Final
1. **Menghapus seleksi/sinkronisasi peta palsu**: Frame lama `2092:23528`/`2092:23967` menyiratkan kartu gedung aktif yang tersinkronisasi dengan pin peta. Pada frame kanonik `2095:38655`/`2095:38963`, seluruh 8 kartu gedung memiliki bobot visual setara (tanpa highlight terpilih palsu) dan langsung bertindak sebagai tautan `GET /lokasi/{code}`.
2. **Menyematkan disclaimer ilustratif eksplisit**: Panel kanan memakai lencana **`ILUSTRATIF · BUKAN PETA FAKTUAL`** dan keterangan subheader **`Thumbnail: ilustrasi arsitektural (bukan foto faktual FT UNP)`** sehingga pengguna tidak mengira ilustrasi sebagai foto atau peta koordinat faktual.
3. **Menghapus fitur yang tidak didukung Laravel**: Tidak ada filter fakultas/lantai/kategori ruang, tidak ada koordinat/jarak/ETA, tidak ada pin peta interaktif, dan tidak ada indikator ketersediaan/kapasitas ruang.

---

## 2. Arah Visual & Keputusan Anti-AI-Slop

- **Identitas visual**: *Hybrid Architectural Workspace* — perpaduan presisi katalog arsitektural (kertas hangat `#F8F7F4`, garis pemisah 1px `#E3E0EB`, ilustrasi elevasi garis halus) dengan hirarki pencarian instan (*search-first command bar*).
- **Keputusan Anti-AI-Slop yang wajib dijaga**:
  1. **Tanpa palet ungu-neon AI generik**: Aksen merek `#4338CA` (Light) / `#7C74F2` (Dark) hanya digunakan secara hemat pada tombol primer, tautan aktif, rail kiri panel Android, dan garis aksen elevasi (< 10% luas layar). Kanvas utama tetap netral hangat `#F8F7F4` (Light) dan plum gelap terdesaturasi `#15121F` (Dark).
  2. **Tanpa kartu generik 3-kolom + hero terpusat**: Halaman langsung masuk ke *Search-First Command Bar* di bawah header portal (tinggi 84px pada 1920px), diikuti *Dual-Pane Workspace* asimetris `58.3% / 41.7%` (`1120px / 799px` pada 1920px).
  3. **Elevasi berbasis border 1px, bukan bayangan kabur/glassmorphism**: Tidak ada `backdrop-filter` dekoratif pada kartu, tidak ada aurora/blob latar, tidak ada gradien teks pada judul.
  4. **Ikon vektor minimal tanpa emoji**: Menggunakan SVG 1:1 (`icon-search.svg`, `icon-android-phone.svg`, `icon-menu.svg`) dengan `currentColor`, tanpa emoji UI.
  5. **Kejujuran produk (*honest UI*)**: Panel Android memisahkan secara tegas kemampuan Web UniPath vs fitur eksklusif UniPath Android (denah 2D interaktif, rute antarruang, QR checkpoint).

---

## 3. Pengukuran Layout & Proporsi Kanonik (`1920 × 1080`)

Seluruh angka pada kolom **Terukur Figma** diekstrak langsung dari node kanonik `2095:38655` & `2095:38963`. Kolom **Rekomendasi CSS** menjelaskan cara merender secara responsif tanpa mengunci tinggi halaman.

| Zona / Blok | Terukur Figma (`1920 × 1080`) | Rekomendasi Implementasi CSS |
| --- | --- | --- |
| **Portal Header** (shared) | `1920 × 72`, inner `1832px` (`padX: 44`), bottom rule `1px` | Pertahankan `<header class="site-header">` dari `layouts/portal.blade.php` tanpa mengubah markup global. |
| **Command Bar (`q`)** | `1920 × 84`, `bg: surface`, `padX: 44`, horizontal `space-between`, bottom rule `1px` | `min-height: 5.25rem; padding-inline: clamp(1rem, 2.3vw, 2.75rem);` dengan `max-width` selaras `.shell` (`94rem` / `1504px` atau full-bleed terpusat pada `location-edition`). |
| — Judul blok kiri | `gap: 28` ke pemisah vertikal (`1 × 38`), stack vertikal `gap: 1`: eyebrow + H1 (`26px`) | Satu `<h1>` per halaman; izinkan wrap alami saat viewport menyempit. |
| — Kotak pencarian (`Search Input (q)`) | `716 × 48`, `radius: 9`, `stroke: 1.3px lineStrong`, `padLeft: 16`, `padRight: 6`, `gap: 10`; tombol `Cari gedung`: `120 × 36`, `radius: 7` | `flex: 1 1 28rem; max-width: 44.75rem; min-height: 3rem;` tombol minimal `min-height: 2.75rem` (44px target sentuh pada touch device) atau `2.25rem` di dalam wrapper 48px desktop. Sertakan `<label>` aksesibel (`sr-only` atau terintegrasi) dan `x-portal.filter-reset` saat aktif. |
| — Meta kanan Command Bar | `Urut abjad · 8 gedung/halaman` + divider vertikal `1 × 18` + tautan `Tanya Asisten Kampus →` | Tautan Asisten memakai `route('portal.assistant.index')` (rute publik yang sudah ada). |
| **Dual-Pane Workspace** | `1920 × 868`, horizontal `1120px` (kiri) + `1px` vertical divider + `799px` (kanan) → rasio **58.3% : 41.7%** | `display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(22rem, 1fr);` (aktif `>= 1280px`). Tinggi mengikuti konten (bukan `height: 868px` tetap). |
| **Left Pane — Subheader** | `1120 × 54`, `padX: 44`, horizontal `space-between`, bottom rule `1px` | Heading `<h2>` (`#daftar-gedung`: `Daftar gedung` / `Hasil pencarian gedung`) + catatan singkat ilustrasi. |
| **Left Pane — Grid 2×4 Gedung** | Area `1120 × 752`, `padX: 44`, `padY: 20`, 4 baris × 2 kolom, `row-gap: 16`, `column-gap: 20` | `display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem 1.25rem;` untuk 1–8 item hasil `simplePaginate(8)`. |
| — Kartu Gedung (`BuildingCard`) | `506 × 166`, `bg: surface`, `stroke: 1px line`, `radius: 10`, `pad: 14`, horizontal `gap: 16` | `min-height: 10.375rem` (tumbuh natural jika nama gedung sangat panjang). Seluruh kartu dibungkus `<a>` menuju `route('portal.locations.show', $building->code)`. |
| — Thumbnail Arsitektural | `138 × 138` (1:1), `radius: 6`, `bg: archBg`, `stroke: 1px lineSoft`; badge kode gedung kiri atas (`x: 7, y: 7`, tinggi `17px`, `radius: 4`) | Gunakan 8 pola SVG deterministik dari `design/assets/campus-explorer-v3/thumb-*-{light,dark}.svg` + badge teks kode publik `{{ $building->code }}` sebagai HTML overlay non-dekoratif. |
| — Kolom Info Kartu | Lebar `322 × 138`, vertikal `space-between`: baris meta (`01 · KODE GDA` & `/lokasi/GDA`), nama gedung (`17px/700`), keterangan singkat, divider `1px lineSoft`, CTA `Lihat detail →` | Pastikan `min-width: 0; overflow-wrap: anywhere;` agar nama gedung panjang tidak memicu overflow. |
| **Left Pane — Pagination Bar** | `1120 × 60`, `bg: surface`, `padX: 44`, top rule `1px`, tombol `← Sebelumnya` (`118 × 34`) & `Berikutnya →` (`114 × 34`), `radius: 7`, `gap: 10` | Gunakan `portal.public-pagination` (hanya dirender jika `$paginator?->hasPages()`). Pada browser, pastikan tinggi target klik `>= 36–44px`. |
| **Right Pane — Support Column** | `799 × 868`, `bg: canvasAlt`, `padLeft: 32`, `padRight: 44`, `padY: 22`, vertikal `gap: 18` | Pada desktop lebar, panel ini dapat bersifat `position: sticky; top: 5.5rem;` opsional selama tidak menghalangi fokus keyboard (`scroll-margin-top`). |
| — Campus Architecture Panel | `723 × 590`, `bg: surface`, `stroke: 1px line`, `radius: 10`: header `50px` (`padX: 20`), canvas ilustrasi `723 × 412`, footer panduan `126px` (`padX: 20, padY: 16, gap: 8`) | Canvas memakai `campus-skyline-{light,dark}.svg` (`viewBox="0 0 560 320"`, rasio `1.75:1`), disertai disclaimer HTML yang dapat dibaca pembaca layar. |
| — Android Handoff Card | `723 × 216`, `bg: surface`, `stroke: 1px line`, `radius: 10`, `pad: 16 18 16 12`, rail kiri `3.5 × 184` (`bg: brand`, `radius: 99`), ikon kotak `34 × 34` (`radius: 8`), 2 kolom perbandingan kapabilitas Web vs Android | Berakar pada `portal/locations/android.blade.php` dengan teks wajib `"gunakan aplikasi UniPath Android"`. |
| **Portal Footer** (shared) | `1920 × 53`, top rule `1px`, `padX: 44` | Pertahankan `<footer class="site-footer">` global dari `layouts/portal.blade.php` (tahun dinamis `now()->year`, tanpa hardcoded 2026). |

---

## 4. Token Warna Terukur (Light & Dark)

Token CSS berikut bersifat **scoped** ke `.location-edition` agar tidak mengganggu halaman portal lain. Semua nilai hex di bawah adalah **Terukur Figma** dari `2095:38655` (Light), `2095:38963` (Dark), dan papan state `2095:38396`.

| Peran Semantik | Token Scoped Disarankan | Light Mode (Terukur) | Dark Mode (Terukur) | Pemakaian Utama |
| --- | --- | --- | --- | --- |
| Kanvas utama | `--loc-canvas` | `#F8F7F4` | `#15121F` | Latar panel kiri & kotak input pencarian |
| Kanvas sekunder | `--loc-canvas-alt` | `#F2EFEA` | `#191526` | Latar pane kanan pendukung |
| Permukaan kartu | `--loc-surface` | `#FFFFFF` | `#1E1A2E` | Command bar, kartu gedung, panel skyline, panel Android |
| Permukaan lembut | `--loc-surface-soft` | `#F6F5F1` | `#241F38` | Tombol disabled/reset, pill sekunder |
| Garis batas standar | `--loc-line` | `#E3E0EB` | `#332D4B` | Border kartu, divider pane |
| Garis batas halus | `--loc-line-soft` | `#EEECE6` | `#28223C` | Divider internal kartu & garis datum thumbnail |
| Garis batas tegas | `--loc-line-strong` | `#CBC5DA` | `#4A426B` | Border input pencarian, tombol sekunder, badge kode |
| Teks utama | `--loc-ink` | `#241B40` | `#F3F0FA` | H1, nama gedung, teks utama (kontras > 12:1) |
| Teks sekunder | `--loc-ink-2` | `#534C6A` | `#C5BEDB` | Deskripsi bantuan, subjudul |
| Teks meta | `--loc-ink-3` | `#746D8A` | `#9D96BA` | Nomor indeks, slug rute, info paginasi (verifikasi >= 4.5:1 di browser) |
| Aksen primer (fill) | `--loc-brand` | `#4338CA` | `#7C74F2` | Tombol `Cari gedung`, rail Android, focus ring |
| Aksen primer (hover) | `--loc-brand-hover` | `#3730A3` | `#6860E8` | Hover tombol `Cari gedung` |
| Aksen primer (teks) | `--loc-brand-text` | `#4338CA` | `#A8B2FF` | Eyebrow, tautan `Lihat detail →`, `Tanya Asisten Kampus →` |
| Aksen tint / border | `--loc-brand-tint` / `--loc-brand-line` | `#EFEEFD` / `#C6C1F2` | `#272247` / `#524991` | Latar ikon Android, nav aktif, hover tautan |
| Status publik / Web | `--loc-emerald` / `-bg` / `-line` | `#047857` / `#EAF7F2` / `#B9E4D5` | `#5EE0B0` / `#17332C` / `#275E4E` | Label kapabilitas tersedia di Web |
| Status disclaimer / kosong | `--loc-amber` / `-bg` / `-line` | `#9A5B06` / `#FDF6E9` / `#EAD5AE` | `#F5C26B` / `#312618` / `#5E4725` | Badge `ILUSTRATIF · BUKAN PETA FAKTUAL`, peringatan hasil kosong |
| Status error (422 / 503) | `--loc-rose` / `-bg` / `-line` | `#BE123C` / `#FEF2F4` / `#F6C8D2` | `#FB7185` / `#351B25` / `#6B2F43` | Pesan validasi `q` 422, panel layanan 503 |
| Palet ilustrasi arsitektur | `--loc-arch-bg` / `-box` / `-box-hi` / `-line` / `-accent` / `-win` | `#EFECE5` / `#FFFFFF` / `#ECEAFB` / `#B4ACC9` / `#4338CA` / `#E3DFEE` | `#171324` / `#231E38` / `#2E2750` / `#4B4273` / `#928CFA` / `#38305C` | Thumbnail bangunan & ilustrasi kawasan |

---

## 5. Skala Tipografi Terukur & Resolusi Font

### Resolusi Font (Wajib Diperhatikan)
- **Font aktual yang ter-render di Figma V3**: `Inter` (hasil inspeksi node `2095:38655`–`2095:40179` via `measured-specs.json` karena keterbatasan plugin TalkToFigma yang meng-hardcode `Inter`).
- **Font desain yang dimaksud pada sistem desain UniPath**: `Manrope` (tercatat di `design/DESIGN_SYSTEM.md`; berkas lokal `backend/resources/fonts/manrope/manrope-variable.ttf`, 164.7 KB, lisensi OFL — saat ini hanya digunakan di Admin Web).
- **Font aktif Laravel User Web saat ini**: `Plus Jakarta Sans` (`backend/resources/fonts/plus-jakarta-sans/latin-variable.woff2`, 27.3 KB, variable weight `200–800`, lisensi OFL, dimuat di `backend/resources/css/portal.css`).
- **Kebijakan Implementasi**:
  - **Jangan mengganti font global User Web** (`Plus Jakarta Sans` tetap menjadi font global `portal.css` agar konsisten dengan Beranda, Agenda, Asisten, dan layanan lain).
  - **Perbedaan metrik**: `Plus Jakarta Sans` memiliki *advance width* sekitar 3–6% lebih lebar dibanding `Inter` pada bobot `700–800`, dengan *x-height* sedikit lebih tinggi. Oleh karena itu, spesifikasi ini **tidak mengklaim kecocokan tipografi pixel-perfect** terhadap render Figma `Inter`.
  - **Rekonsiliasi visual**: Saat implementasi, gunakan container fleksibel (`min-width: 0`, `overflow-wrap: anywhere`), izinkan nama gedung melipat maksimal 2–3 baris secara alami tanpa memotong teks, dan verifikasi visual line-wrapping di 7 ukuran layar pada Fase 5.

### Skala Ukuran Teks Terukur (`/lokasi` — 1920px → Mobile)

| Peran Elemen | 1920px (Terukur Figma) | 1440px / 1366px (Terukur) | 768px (Terukur) | 390px / 360px / 320px (Terukur) | Rekomendasi CSS (rem / line-height) |
| --- | --- | --- | --- | --- | --- |
| Eyebrow command bar | `10px / 700` (LH `12.1px`) | `9px / 700` | `9px / 700` | `9px / 700` | `0.75rem` (`12px`) bold, `letter-spacing: 0.06em` (naikkan dari 9–10px demi keterbacaan web AA) |
| H1 Judul halaman | `26px / 800` (LH `31.5px`) | `22px` / `20px` · `800` | `22px / 800` | `20px` / `20px` / `18px` · `700` | `clamp(1.25rem, 1.8vw, 1.625rem)`, `font-weight: 800`, `line-height: 1.2` |
| H2 Subheader daftar | `16px / 700` (LH `19.4px`) | `14px / 700` | `14px / 700` | `13px / 600` | `clamp(0.9375rem, 1.1vw, 1rem)`, `font-weight: 700`, `line-height: 1.35` |
| Input pencarian (`q`) | `14px / 400` (LH `16.9px`) | `13px / 400` | `13px / 400` | `12px / 400` | **Desktop**: `0.875rem–0.9375rem`; **Mobile (`<= 768px`)**: **`1rem` (`16px`)** untuk mencegah auto-zoom iOS Safari |
| Tombol `Cari gedung` | `13px / 600` (LH `15.7px`) | `12px / 600` | `12px / 600` | `12px / 600` | `0.8125rem–0.875rem`, `font-weight: 600` |
| Nama gedung (kartu) | `17px / 700` (LH `20.6px`) | `15px` / `14px` · `600–700` | `14px / 700` | `14px` / `14px` / `13px` · `600–700` | `clamp(0.875rem, 1.1vw, 1.0625rem)`, `font-weight: 700`, `line-height: 1.3` |
| Kode & keterangan kartu | `12px / 400` (LH `14.5px`) | `11px / 400` | `11px / 400` | `11px / 400` | `0.75rem–0.8125rem`, `line-height: 1.45` |
| CTA `Lihat detail →` | `12px / 600` (LH `14.5px`) | `12px / 600` | `12px / 600` | `11px / 600` | `0.8125rem`, `font-weight: 600` |

---

## 6. Interaksi, Aksesibilitas & Batas Fungsional

1. **Pencarian (`GET /lokasi?q=...`)**: Input `type="search"`, `name="q"`, `maxlength="120"`, mengirimkan form GET standar. Tidak ada pencarian live AJAX atau autocomplete baru.
2. **Reset Pencarian**: Tautan `Hapus pencarian` (`x-portal.filter-reset` dengan `aria-label="Hapus pencarian"`) hanya tampil bila `$term !== '' || ($invalidSearch ?? false) || ($invalidPage ?? false) || ($buildings && ! $buildings->onFirstPage())`.
3. **Daftar Gedung**: Menampilkan tepat atribut publik `code` dan `name` dari `Building::publicNavigationReady()->orderBy('name')->orderBy('id')->simplePaginate(8)`. Tidak menampilkan deskripsi panjang, jumlah lantai, jumlah ruang, foto privat, atau koordinat di halaman indeks.
4. **Thumbnail Deterministik**: Karena model publik indeks hanya memproyeksikan `code` dan `name`, pemilihan salah satu dari 8 siluet SVG arsitektural dilakukan deterministik di layer presentasi (berdasarkan pola kode atau hash stabil dari `$building->code`, tanpa menambah kolom database atau query baru) dan selalu diberi `aria-hidden="true"` serta disclaimer ilustratif.
5. **Aksesibilitas**: Pertahankan urutan heading `h1` → `h2`, focus ring kontras tinggi (`outline: 3px solid var(--loc-brand); outline-offset: 3px;`), `aria-invalid="true"` + `aria-describedby` saat validasi 422, serta target sentuh minimal `44 × 44px` untuk tombol dan kontrol navigasi pada perangkat sentuh.
