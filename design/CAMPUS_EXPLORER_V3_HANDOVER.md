# Handover Implementasi — Campus Explorer V3 (UniPath User Web)

Dokumen ini merupakan ringkasan serah terima (*handover*) akhir untuk implementasi **Campus Explorer V3 (Hybrid Architectural Workspace)** pada modul lokasi publik UniPath User Web (**`/lokasi`** dan **`/lokasi/{code}`**), mencakup Fase 1 hingga Fase 5.

> **Preservasi Dokumen Historis & Sumber Kebenaran**
> - Dokumen historis (`design/DESIGN_SYSTEM.md`, `design/FIGMA_TO_LARAVEL_MAPPING.md`, `design/pages/LOCATION_DIRECTORY.md`, `design/pages/CAMPUS_MAP.md`, `docs/final/HANDOVER.md`) dipertahankan utuh tanpa dimodifikasi.
> - **Figma** menjadi sumber kebenaran visual untuk modul lokasi V3; **Laravel** tetap menjadi sumber kebenaran mutlak untuk rute, kontrak data publik, validasi, otorisasi, aturan publikasi, dan privasi.

---

## 1. Referensi Kanonik Figma

File Figma: `https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath` (Halaman `Web User`, `0:1`).

| Peran | Node ID | Deskripsi |
| --- | --- | --- |
| Section Kanonik 1920 | `2095:38648` | Induk seluruh frame kanonik terkoreksi & paritas tema sempit |
| Location Directory Light (1920) | `2095:38655` | Acuan utama `/lokasi` tema terang (`1920 × 1080`) |
| Location Directory Dark (1920) | `2095:38963` | Acuan utama `/lokasi` tema gelap (`1920 × 1080`) |
| Building Detail Light (1920) | `2095:39272` | Acuan utama `/lokasi/{code}` tema terang (`1920 × 1080`) |
| Building Detail Dark (1920) | `2095:39557` | Acuan utama `/lokasi/{code}` tema gelap (`1920 × 1080`) |
| Section Responsif (`1440`–`320`) | `2095:34787` | 22 frame responsif (`/lokasi` & `/lokasi/{code}`), dilengkapi paritas sempit `2095:39843`, `2095:39974`, `2095:40104`, `2095:40179` |
| Complete Location UI States | `2095:38396` | Seluruh state `/lokasi` (default, pencarian, kosong, paginasi, 422, 503) Light & Dark |
| Complete Building Detail States | `2095:38538` | Seluruh state `/lokasi/{code}` (0 lantai, lantai kosong, nama panjang, 404, 503) Light & Dark |
| SVG Reference Board | `2095:40254` | Papan sumber 24 aset arsitektural SVG |

*(Frame pra-koreksi `2092:23520`/`2092:23528`/`2092:23967` dan `2093:26220`/`2093:26228`/`2093:26566` berstatus **superseded** dan tidak digunakan sebagai acuan implementasi.)*

---

## 2. Rute & Komponen yang Diimplementasikan

Tidak ada perubahan pada controller, rute, model, skema basis data, kontrak API, autentikasi, otorisasi, Admin Web, maupun Flutter Android.

- **`GET /lokasi`** (`portal.locations.index` → `PortalController@locations`):
  - View utama: `backend/resources/views/portal/locations/index.blade.php`
  - Struktur: *Search-First Command Bar* (`q`, `maxlength="120"`, `<x-portal.filter-reset>` kondisional) + *Dual-Pane Workspace* (`58.3% / 41.7%` desktop) + grid 2×4 `simplePaginate(8)` + panel ilustrasi kawasan (`campus-architecture.blade.php`) + kartu handoff Android (`android.blade.php`).
- **`GET /lokasi/{code}`** (`portal.locations.show` → `PortalController@location`):
  - View detail: `backend/resources/views/portal/locations/show.blade.php`
  - View error 404/503: `backend/resources/views/portal/locations/unavailable.blade.php`
  - Struktur: *Building Masthead* (tautan kembali, H1, kode, deskripsi opsional, metrik dinamis lantai/ruang) + *Dual-Pane Workspace* (`34.6% / 65.4%` desktop) + penampang lantai data-driven (`floor-stack.blade.php`) + navigasi jangkar HTML murni `#lantai-{n}` + direktori lantai & ruang 2 kolom desktop / 1 kolom mobile + handoff Android (`android.blade.php`).
- **Styling Scoped**:
  - `backend/resources/css/portal-locations.css` (seluruh token `--loc-*` dan layout terisolasi pada cakupan `.location-edition` / `.location-edition.loc-v3`).
  - `backend/resources/css/portal.css` (hanya penambahan 1 baris `@import './portal-locations.css';` di baris 1; tipografi global `Plus Jakarta Sans`, header/footer shared, dan mekanisme tema `data-theme` tidak diubah).
- **Partial Reusable Lokasi**:
  - `backend/resources/views/portal/locations/partials/building-thumb.blade.php` (pemetaan kode gedung aman dengan fallback generik deterministik, tanpa path filesystem dari input user).
  - `backend/resources/views/portal/locations/partials/campus-architecture.blade.php` (disclaimer eksplisit `ILUSTRATIF · BUKAN PETA FAKTUAL`).
  - `backend/resources/views/portal/locations/partials/floor-stack.blade.php` (100% data-driven untuk `0`, `1`, `2`, `3`, hingga `7+` lantai dengan mode padat `.loc-floor-stack-dense`, disclaimer `ILUSTRATIF · BUKAN DENAH`, tanpa asumsi 3 lantai tetap dan tanpa elevasi meter fiktif).

---

## 3. Spesifikasi Desain & Aset Arsitektural

### Enam Dokumen Spesifikasi V3
1. `design/pages/LOCATION_DIRECTORY_V3.md`
2. `design/pages/BUILDING_EXPLORER_V3.md`
3. `design/pages/CAMPUS_EXPLORER_V3_RESPONSIVE.md`
4. `design/pages/CAMPUS_EXPLORER_V3_STATES.md`
5. `design/CAMPUS_EXPLORER_V3_FIGMA_MAPPING.md`
6. `design/CAMPUS_EXPLORER_V3_ASSET_MANIFEST.md`

### Inventaris Aset SVG Tervalidasi
- **24 SVG Referensi** (`design/assets/campus-explorer-v3/*.svg`): 16 thumbnail gedung (8 varian × Light/Dark), 2 skyline kawasan (Light/Dark), 2 template referensi penampang lantai (Light/Dark), 4 ikon UI (`currentColor`).
- **18 SVG Produksi** (`backend/resources/images/campus-explorer/*.svg`): 16 thumbnail gedung + 2 skyline kawasan (terpisah Light/Dark mengikuti mekanisme tema portal tanpa request tema lawan).
- **Dikecualikan dari Produksi**: `floor-stack-reference-{light,dark}.svg` (dilarang dipakai sebagai gambar statis 3-lantai di runtime) dan 4 file `icon-*.svg` (ikon inline `currentColor` dengan `aria-hidden="true"`).
- **Hasil Validasi Keamanan SVG**: Seluruh `24/24` referensi dan `18/18` produksi lolos pemeriksaan XML murni, `viewBox` eksplisit, bebas `<script>`, event handler, `<foreignObject>`, URL eksternal non-W3C, dan payload PNG palsu.

---

## 4. Perilaku Responsif

Terverifikasi lintas **28 skenario default** (`1920`, `1440`, `1366`, `768`, `390`, `360`, `320` px × 2 rute × Light/Dark) dan **16 skenario batas breakpoint** (`1535/1536`, `1199/1200`, `767/768`, `359/360` px) dengan **0 horizontal overflow**:

- **Desktop Wide (`>= 1536px` / Kanonik `1920px`)**: Command bar `84px`, direktori dual-pane `1120.6px / 799.4px` (grid gedung 2 kolom), masthead detail `103px`, detail dual-pane `664.3px / 1255.7px` (grid ruang 2 kolom `546.3px × 2`, `rowH 52px`, `gap 36px`).
- **Desktop Compact (`1200–1535px` / `1366px` & `1440px`)**: Dual-pane kompak aktif, grid gedung & grid ruang 2 kolom, panel skyline & penampang lantai terlihat utuh.
- **Tablet (`768–1199px` / `768px`)**: Direktori 1 pane utama dengan grid gedung 2 kolom (panel skyline disembunyikan agar daftar di atas lipatan); detail menampilkan strip anchor lantai di atas, direktori ruang 2 kolom, lalu penampang lantai & Android berdampingan di bawah.
- **Mobile (`320–767px` / `390px`, `360px`, `320px`)**: 1 kolom penuh untuk kartu gedung dan daftar ruang; input dan tombol `Cari gedung` bertumpuk penuh di `< 360px`; target sentuh aksi utama `>= 44px`; reflow `font-size: 200%` di `1280px` dan `320px` menghasilkan **0 overflow**.

---

## 5. Kontrak Fungsional, Keamanan, & Privasi

Dipertahankan 100% sesuai kontrak Laravel existing:
- Pencarian `q` (`maxlength="120"`, literal `LIKE`), reset bersyarat `Hapus pencarian`, `simplePaginate(8)` dengan persistensi `q`, dan validasi HTTP `422` (`invalidSearch` / `invalidPage`).
- Filter publik ketat `Building::publicNavigationReady()` dan `NavigationReadiness::inspect()` (menolak gedung `draft`, arsip `SIM-*`, koordinat tak terverifikasi, lantai nonaktif, ruang nonaktif, dan ruang tak terjangkau graf).
- Seluruh output Blade ter-escape (`{{ }}`); HTTP `404` & `503` terbedakan tegas dari state kosong HTTP `200`.
- **Nihil kebocoran data privat**: tidak ada `floorplan_path`, `photo_path`, kode node internal, QR checkpoint, kapasitas/fasilitas/okupansi ruang, rute `/api/v1/`, path filesystem internal, atau pesan `SQLSTATE` pada HTML ter-render.
- **Handoff Android jujur**: mempertahankan pemisahan kapabilitas Web vs Android tanpa tautan APK palsu, deep link tak didukung, QR code, atau kontrol peta interaktif.

---

## 6. Koreksi Aksesibilitas & Perbedaan Disengaja dari Figma

### Koreksi Aksesibilitas (Prioritas di Atas Reproduksi Kontras Kurang)
1. **Token Kontras WCAG 2.2 AA (`42/42` sampel Light & Dark lulus `>= 4.5:1`)**:
   - `--loc-ink-3`: `#625B78` (Light, naik dari `#746D8A` yang `4.48:1` → kini `5.86:1`) dan `#A39CC0` (Dark, naik dari `#9D96BA` → `6.08:1`–`7.09:1`).
   - `--loc-brand-fill` / `--loc-brand-hover` (Dark): `#5F55E0` / `#5046CF` (naik dari `#7C74F2` yang `~3.88:1` dengan teks putih → kini `5.44:1`).
2. **Indikator `:focus-visible`**: Penambahan cincin fokus `3px` pada `.loc-search-box:has(.loc-search-input:focus-visible)` serta verifikasi fokus keyboard di Light & Dark mode.
3. **Target Pointer/Sentuh & Dekorasi**: `.loc-back-link` dijaga `>= 24px` (desktop/tablet) dan `44px` (mobile); `.loc-search-submit` dijaga `44px` pada `320–1199px`; seluruh `<svg>` dekoratif memiliki `aria-hidden="true"` eksplisit (`unhiddenDecorativeAssets = 0`).

### Perbedaan Disengaja dari Figma
- **Tipografi**: User Web mempertahankan font global `Plus Jakarta Sans` (bukan `Inter` hasil plugin TalkToFigma), sehingga lebar glif berbeda ~3–6% dan **tidak diklaim identik piksel-ke-piksel**.
- **Header & Footer Shared**: Mempertahankan `<header class="site-header">` (`69px` vs `72px` Figma) dan `<footer class="site-footer">` global portal.
- **Tinggi Fleksibel Data-Driven**: Tidak mengunci tinggi tetap pada daftar gedung, penampang lantai, atau direktori ruang agar konten dinamis berkembang alami tanpa klip.

---

## 7. Bukti Pengujian Akhir & Keterbatasan QA

### Bukti Eksekusi Terverifikasi (Lingkungan Uji Terisolasi)
- **Full Laravel Test Suite (`php artisan test`, SQLite `:memory:`)**: **345 passed (5.615 assertions)** dalam `38.34s`, `0` kegagalan — mencakup:
  - `PortalLocationFoundationTest` (6 tests, 323 assertions)
  - `PortalLocationDirectoryV3Test` (4 tests, 75 assertions)
  - `PortalBuildingExplorerV3Test` (4 tests, 83 assertions)
  - `PortalLocationsTest` (4 tests, 86 assertions)
  - `PortalTest` (8 tests, 109 assertions)
  - Seluruh unit & feature test UniPath lainnya (319 tests, 4.939 assertions)
- **Pemeriksaan Statis & Build**: `php -l` (PASS), Laravel Pint `--test` (PASS), `view:cache` & `view:clear` (PASS), `npm.cmd run build` (PASS, `portal-BS3wKIEG.css` `160.79 kB`), validasi SVG `24/24` + `18/18` (PASS), `git diff --check` (PASS).
- **Browser QA Terisolasi (Playwright Edge Headless)**:
  - 28 skenario matriks responsif + 16 batas breakpoint: **44/44 PASS**, `0` overflow, `0` page errors, `0` failed assets.
  - 42 sampel kontras (21 Light + 21 Dark): **42/42 PASS AA**.
  - Keyboard E2E, reflow 200% & 320px (`6/6`), semantik/landmarks, seluruh state UI & privasi: **PASS**.
  - Lintas modul publik (`/`, `/masuk`, `/acara`, `/asisten`, `/barang-hilang` × `1440px`/`390px` × Light/Dark): **20/20 PASS**, `0` kebocoran `.location-edition`.

### Keterbatasan QA yang Tersisa (Dicatat Transparan)
1. **Persetujuan Visual Manual (`PENDING MANUAL VISUAL REVIEW`)**: Karena sesi berjalan dalam mode teks penuh (mencegah error `INVALID_ARGUMENT 400`), perbandingan piksel visual langsung oleh model tidak dilakukan; `24/24` screenshot PNG lokal tervalidasi biner disiapkan untuk review manual pengguna berdampingan dengan frame Figma kanonis.
2. **Aksesibilitas WCAG Menyeluruh**: Uji kontras sampel, keyboard E2E, reflow 200%, dan audit semantik telah lulus, namun **tidak mengklaim kepatuhan WCAG 2.2 AA penuh** tanpa audit manual screen reader & `axe-core` (`axe-core` tidak terpasang secara lokal).
3. **Browser QA Dashboard Mahasiswa Terautentikasi (`/akun`)**: Terblokir (**BLOCKED**) pada server HTTP loopback sementara `php -S` karena kebijakan cookie sesi terautentikasi (redirect aman ke `/masuk`), meskipun verifikasi fungsional & keamanan penuh untuk `/akun` telah lulus di suite PHPUnit (`StudentSessionTest` 12/12 passed & `PortalTest` 8/8 passed).
