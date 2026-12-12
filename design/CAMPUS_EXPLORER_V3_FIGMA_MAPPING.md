# Pemetaan Figma ke Laravel & Rencana Implementasi — Campus Explorer V3

Dokumen ini memetakan secara eksak seluruh elemen desain kanonik **Campus Explorer V3** (`/lokasi`) dan **Building Explorer V3** (`/lokasi/{code}`) ke kontrak kode Laravel UniPath aktual, diikuti rencana implementasi berurutan (Fase 1–6).

> **Batas Ruang Lingkup & Kepatuhan**
> - Inspeksi dilakukan secara read-only terhadap repositori `D:/laragon/www/UniPath` tanpa akses MySQL operasional dan tanpa mengubah kode Laravel.
> - **Figma** adalah sumber kebenaran visual untuk modul lokasi (`2095:38648`, `2095:34787`, `2095:38396`, `2095:38538`).
> - **Laravel** tetap menjadi sumber kebenaran mutlak untuk rute, data publik, validasi, otorisasi, privasi, dan aturan bisnis.
> - Dokumen ini **menggantikan (supersedes)** baris *Direktori Lokasi* dan *Detail Gedung* pada [FIGMA_TO_LARAVEL_MAPPING.md](FIGMA_TO_LARAVEL_MAPPING.md) (5 Desember 2026) tanpa mengubah atau menghapus arsip historis tersebut.

---

## 1. Inventaris Kontrak Laravel Aktual (Read-Only Audit)

| Komponen Laravel | File Aktual | Kontrak yang WAJIB Dipertahankan 100% |
| --- | --- | --- |
| **Routes** | `backend/routes/web.php` (baris 47–48) | `GET /lokasi` → `PortalController::locations` (`portal.locations.index`); `GET /lokasi/{code}` → `PortalController::location` (`portal.locations.show`). Rute publik tanpa middleware mahasiswa; tautan tambahan publik yang valid: `route('portal.assistant.index')` (`/asisten`). |
| **Controller Indeks** | `backend/app/Http/Controllers/PortalController.php` (`locations`, baris 104–139) | Query `q` (string, `trim`, `max:120`, literal `LIKE` escape `!` pada `name` & `code`), `page` (`integer|min:1`), HTTP `422` (`invalidSearch`, `invalidPage`), scope `Building::publicNavigationReady()`, `orderBy('name')->orderBy('id')`, `simplePaginate(8, ['code', 'name'])`, `appends(['q' => $term])`, HTTP `503` saat `QueryException`, `Cache-Control: private, no-store`. |
| **Controller Detail** | `backend/app/Http/Controllers/PortalController.php` (`location`, baris 141–178) | Validasi `$code`: `strlen <= 30` & `/\A[A-Z0-9]+(?:-[A-Z0-9]+)*\z/` (gagal → `404`). Transaksi DB: `publicNavigationReady()->where('code', $code)->first(['id', 'code', 'name', 'description'])`. `NavigationReadiness::inspect($building)`: lantai aktif (`is_active = true`, `orderBy('floor_number')`), ruang lolos `publication_issues === []` & ada di `coverage['reachable_node_ids']`, `unique('id')`, urut `name` lalu `code`. Variabel view: `$building` (`code`, `name`, `description`) & `$floors` (`label`, `rooms` berisi `name`, `code`). HTTP `404` & `503`. |
| **Model Scope** | `backend/app/Models/Building.php` (baris 61–69) | `scopePublicNavigationReady`: `status = 'published'`, `published_at IS NOT NULL`, `UPPER(code) NOT LIKE 'SIM-%'`, koordinat valid dalam rentang & `coordinates_verified_at IS NOT NULL`, soft-deleted otomatis tersembunyi. |
| **Layout Bersama** | `backend/resources/views/layouts/portal.blade.php` & `portal/navigation.blade.php` | Skip link `#konten`, header global `.site-header` (`data-portal-header`), toggle tema `data-theme="light"|"dark"` via `localStorage('unipath.portal.theme')`, navigasi utama (`Lokasi` aktif via `aria-current`), menu mahasiswa kondisional, footer global `.site-footer`. **Jangan diubah pada integrasi lokasi.** |
| **Blade Lokasi** | `backend/resources/views/portal/locations/index.blade.php`, `show.blade.php`, `unavailable.blade.php`, `android.blade.php` | View target redesign scoped (tetap berada di dalam root `.location-edition`). |
| **Shared Partials** | `portal/public-pagination.blade.php`, `components/portal/filter-reset.blade.php` | Pertahankan kontrak `aria-label="Hapus pencarian"` dan struktur paginasi `← Sebelumnya` / `Halaman N` / `Berikutnya →`. |
| **CSS Portal** | `backend/resources/css/portal.css` (baris 1–30, 807–843, 1036–1065, 1800–1926) | Font global `'Plus Jakarta Sans'`, skema `light-dark(...)` & `:root[data-theme]`, blok scoped `.location-edition`. |
| **Test Suite** | `backend/tests/Feature/Web/PortalLocationsTest.php` & `PortalTest.php` | 4 metode uji penuh (publikasi/filter, privasi & XSS escaping, pencarian literal/paginasi/422, pembedaan kosong vs 503). Seluruh assertion wajib tetap hijau tanpa pelonggaran. |

---

## 2. Pemetaan Elemen Desain V3 → Laravel

### A. Direktori Lokasi (`GET /lokasi` · `portal.locations.index`)

| Elemen Desain Figma (`2095:38655` / `2095:38963`) | Target Blade / Partial | Data Aktual Controller | Aksi / Kondisi Render | Tanggung Jawab CSS Scoped (`.location-edition-index`) |
| --- | --- | --- | --- | --- |
| **Shared Portal Header** | `layouts/portal.blade.php` (tidak diubah) | `$hasStudentNavigation`, `$notificationUnreadCount` | Navigasi portal standar (`Lokasi` memiliki `aria-current="page"`) | Dikelola CSS global `.site-header`; tanpa override destruktif. |
| **Command Bar (`q`)** | `portal/locations/index.blade.php` (`<header>` + `<form role="search">`) | `$term`, `$invalidSearch`, `$invalidPage`, `$buildings` | Form GET ke `route('portal.locations.index')`, input `name="q" maxlength="120"`, tombol `Cari gedung`, komponen `<x-portal.filter-reset>` kondisional (4 syarat), tautan opsional `route('portal.assistant.index')` | `.loc-command-bar`: bar permukaan `--loc-surface` penuh lebar kontainer, flex/grid 1 baris di desktop, bertumpuk rapi di `<= 768px`, input+tombol bertumpuk vertikal di `< 360px`. |
| **Pesan Validasi 422** | `portal/locations/index.blade.php` (`#pesan-pencarian`) | `$invalidSearch`, `$invalidPage` | Dirender kondisional hanya saat `422`; input diberi `aria-invalid="true" aria-describedby="pesan-pencarian"` | `.campus-input-error`: warna `--loc-rose`, jarak rapat di bawah input. |
| **Subheader Daftar Gedung** | `portal/locations/index.blade.php` (`<h2 id="daftar-gedung">`) | `$term`, `$buildings` | Teks `Daftar gedung` jika `$term === ''`, atau `Hasil pencarian gedung` jika terisi + catatan disclaimer thumbnail ilustratif | `.loc-pane-subheader`: horizontal `space-between`, border bawah `1px --loc-line`. |
| **Grid Kartu Gedung (2×4)** | `portal/locations/index.blade.php` (`<ul class="location-results">`) | `$buildings` (`$building->code`, `$building->name`) | Dirender hanya jika tidak 422, `$buildings !== null`, dan `$buildings->isNotEmpty()`. Tiap `<li>` berisi `<a href="{{ route('portal.locations.show', $building->code) }}">` | `.loc-grid`: 2 kolom `>= 768px`, 1 kolom `< 768px`, kartu horizontal (`thumbnail 1:1` + kolom info), tanpa seleksi aktif palsu. |
| **Thumbnail Arsitektural Kartu** | Sub-komponen Blade baru (mis. `portal/locations/partials/building-thumb.blade.php`) | `$building->code` (hanya untuk memilih 1 dari 8 pola siluet SVG deterministik + badge kode publik) | Selalu dirender di dalam kartu gedung; SVG memakai `aria-hidden="true"`, badge menampilkan `{{ $building->code }}` | `.loc-thumb`: ukuran responsif `138px` (`1920`) → `102px` (`1440`) → `82–90px` (`1366/768`) → `74px` (`390/360`) → `64px` (`320`). Swapping Light/Dark via CSS atau 2 varian SVG. |
| **State Kosong / 422 / 503** | `portal/locations/index.blade.php` (`p.campus-empty`) | `$invalidSearch`, `$invalidPage`, `$buildings`, `$term` | Mempertahankan 5 cabang pesan eksak yang diuji `PortalLocationsTest` | `.loc-state-panel` (varian netral kosong vs varian error `--loc-rose-bg` khusus 503). |
| **Paginasi (`simplePaginate(8)`)** | `@include('portal.public-pagination')` | `$buildings` (`SimplePaginator`) | Hanya dirender saat `$paginator?->hasPages()` | `.loc-pagination-bar`: bar permukaan bawah pane kiri; tombol 50%/50% pada mobile. |
| **Panel Ilustrasi Kawasan FT UNP** | Sub-komponen Blade baru (mis. `portal/locations/partials/campus-architecture.blade.php`) | **Statis ilustratif** (tidak memakai data DB) | Tampil di pane kanan pada desktop (`>= 1200px`), disembunyikan pada tablet/mobile (`< 1200px`) agar direktori tetap di atas lipatan. Wajib memuat badge `ILUSTRATIF · BUKAN PETA FAKTUAL` | `.loc-skyline-card`: menggunakan `campus-skyline-{light,dark}.svg` (`aspect-ratio: 560 / 320`), `aria-hidden="true"` pada SVG, teks panduan + disclaimer dalam HTML. |
| **Android Handoff Card** | `@include('portal.locations.android')` | Statis | Selalu dirender (pane kanan bawah di desktop; di bawah daftar & paginasi pada `< 1200px`). Wajib memuat frasa `"gunakan aplikasi UniPath Android"` | `.location-note` (gaya V3: rail kiri `3.5px --loc-brand`, ikon `icon-android-phone.svg`, perbandingan Web vs Android pada desktop). |

### B. Detail Gedung (`GET /lokasi/{code}` · `portal.locations.show` & `unavailable`)

| Elemen Desain Figma (`2095:39272` / `2095:39557`) | Target Blade / Partial | Data Aktual Controller | Aksi / Kondisi Render | Tanggung Jawab CSS Scoped (`.location-edition-show`) |
| --- | --- | --- | --- | --- |
| **Building Masthead** | `portal/locations/show.blade.php` (`<header>`) | `$building['code']`, `$building['name']`, `$building['description']`, `$floors` | Tautan kembali `route('portal.locations.index')`, H1 nama gedung, badge kode, deskripsi kondisional `@if (filled($building['description']))`, ringkasan hitung `$floors->count()` & total ruang | `.loc-masthead`: split horizontal pada `>= 1200px`, vertikal pada `< 1200px`, tinggi fleksibel saat deskripsi kosong/panjang. |
| **Penampang Struktur Lantai (Data-Driven)** | Sub-komponen Blade baru (mis. `portal/locations/partials/floor-stack.blade.php`) | `$floors` (`$floor['label']`, `$floor['rooms']->count()`, `$room['code']`) | **Hanya dirender jika `$floors->isNotEmpty()`**. Loop dinamis mengikuti jumlah lantai aktual (`1..N`) tanpa hardcode 3 lantai dan tanpa angka elevasi meter (`+m`). Wajib memuat badge `ILUSTRATIF · BUKAN DENAH` | `.loc-floor-stack`: pane kiri atas di desktop (`>= 1200px`), baris bawah berdampingan dengan Android di `768px`, di bawah daftar ruang pada `< 768px`. |
| **HTML Floor Anchor Navigation** | `portal/locations/show.blade.php` (`<nav aria-label="Lompat ke lantai">`) | `$floors` (`$loop->iteration`, `$floor['label']`, `$floor['rooms']->count()`) | **Penambahan ringan murni HTML di Blade (tanpa JS/controller)**: setiap `<a href="#lantai-{{ $loop->iteration }}">` melompat ke `<li id="lantai-{{ $loop->iteration }}">`. Hanya dirender jika `$floors->count() > 1` (atau `>= 1` sesuai konteks). Seluruh tautan bergaya setara (tanpa active-filter palsu). | `.loc-floor-anchors`: di dalam kartu penampang pada desktop; strip horizontal atas di `768px`; baris chip `flex-wrap` di mobile. Target `<li id="lantai-...">` diberi `scroll-margin-top: 5.5rem`. |
| **Direktori Lantai & Ruang** | `portal/locations/show.blade.php` (`<ul class="location-floors">` & `<ul class="location-rooms">`) | `$floors` → `$floor['label']`, `$floor['rooms']` (`$room['name']`, `$room['code']`) | Jika `$floors->isEmpty()` → pesan kosong lantai. Jika `$floor['rooms']->isEmpty()` → pesan kosong ruang per lantai. Semua output di-escape dengan `{{ }}`. | `.loc-floor-card` & `.location-rooms`: grid 2 kolom di `>= 768px`, 1 kolom di `< 768px`, baris dipisah hairline `--loc-line-soft`, badge kode `flex: none`. |
| **Android Handoff Card** | `@include('portal.locations.android')` | Statis | Dirender di Left Spine bawah (desktop) atau bawah halaman (`< 1200px`). | Sama dengan `.location-note` V3. |
| **Halaman 404 & 503** | `portal/locations/unavailable.blade.php` | `$serviceUnavailable` (opsional bool) | 404: `Gedung tidak ditemukan`; 503: `Informasi lokasi belum bisa dimuat`. CTA `Kembali ke daftar gedung`. | `.loc-unavailable-card`: kartu terpusat tenang dengan pembedaan visual 404 (netral) vs 503 (`--loc-rose-bg`/`--loc-rose-line`). |

---

## 3. Pemisahan Tegas: Siap Implementasi vs Konsep Masa Depan

### Siap Implementasi (Sesuai Kontrak Laravel Saat Ini)
- Pencarian teks `q` pada `name` & `code` (`maxlength="120"`), reset pencarian `Hapus pencarian`, dan `simplePaginate(8)`.
- Grid 2×4 gedung publik dengan thumbnail elevasi SVG ilustratif deterministik + badge kode gedung publik.
- Panel ilustrasi arsitektural kawasan berlabel eksplisit `ILUSTRATIF · BUKAN PETA FAKTUAL`.
- Penampang struktur lantai data-driven mengikuti `$floors` publik tanpa angka meter fiktif + tautan jangkar HTML `#lantai-{n}`.
- Daftar lantai & ruang publik (hanya `name` dan `code`) beserta seluruh state kosong, validasi 422, 404, dan 503.
- Panel handoff UniPath Android yang jujur memisahkan kapabilitas Web vs Android.

### Konsep Masa Depan (DILARANG Diimplementasikan di Redesign V3 Ini)
- Peta kampus interaktif, pin lokasi berbasis koordinat `latitude`/`longitude`, zoom/pan, dan sinkronisasi kartu ↔ peta (membutuhkan kontrak peta & API baru).
- Filter fakultas/jurusan, filter kategori ruang, filter lantai dinamis via query/JS, atau pencarian nama ruang di `/lokasi`.
- Foto gedung/ruang dari `photo_path`, preview denah `floorplan_path`, atau data graf `navigation_nodes`/`navigation_edges` (media dan graf indoor bersifat privat/Android).
- Kapasitas ruang, fasilitas ruang, jadwal mingguan, atau indikator ketersediaan/okupansi ruang (berada pada modul mahasiswa terpisah `/cari-ruang`, bukan direktori publik `/lokasi`).
- Halaman Detail Ruang mandiri (belum memiliki route Web publik).

---

## 4. Resolusi Tipografi & Rekonsiliasi Visual

| Aspek | Temuan Terverifikasi |
| --- | --- |
| **Font aktual Figma V3** | `Inter` (terverifikasi dari seluruh text node di `measured-specs.json` karena batasan plugin TalkToFigma). |
| **Font target sistem desain** | `Manrope` (`design/DESIGN_SYSTEM.md`; tersedia lokal sebagai `backend/resources/fonts/manrope/manrope-variable.ttf`, 164.7 KB, lisensi SIL OFL, dipakai di `admin.css`). |
| **Font Laravel User Web saat ini** | `Plus Jakarta Sans` (`backend/resources/fonts/plus-jakarta-sans/latin-variable.woff2`, 27.3 KB, variable `200–800`, lisensi SIL OFL, dimuat di `backend/resources/css/portal.css`). |
| **Keputusan** | **Pertahankan `Plus Jakarta Sans`** sebagai font aktif User Web (jangan ganti font global portal). Jangan mengklaim kecocokan tipografi pixel-perfect terhadap render `Inter` di Figma. |
| **Tindakan Rekonsiliasi (Fase 5)** | Uji wrapping judul panjang gedung, label tombol `Cari gedung` / `Hapus pencarian`, dan pasangan nama+kode ruang pada ke-7 lebar viewport (`1920`–`320px`) dengan `Plus Jakarta Sans` lokal. Bila dibutuhkan kompensasi lebar glif (~3–6% lebih lebar dari `Inter`), sesuaikan `letter-spacing: -0.01em` pada heading `>= 20px` dan beri kelonggaran `max-width`/`min-width: 0` pada kontainer teks. |

---

## 5. Rencana Implementasi Berurutan (Fase 1 – Fase 6)

> **Catatan**: Rencana ini **TIDAK dieksekusi** pada sesi spesifikasi ini. Seluruh fase di bawah dirancang berurutan agar mudah diverifikasi dan dipulihkan.

### Fase 1 — Aset Arsitektural, Token Scoped & Komponen Bersama Lokasi
- **Tujuan**: Menyiapkan aset SVG produksi terisolasi, token CSS `.location-edition` (Light & Dark), dan sub-komponen Blade yang dapat digunakan ulang.
- **Berkas yang akan dibuat / diubah**:
  - Salin aset terverifikasi dari `design/assets/campus-explorer-v3/*.svg` ke `backend/public/images/locations/` (atau `backend/resources/images/locations/` via Vite; jangan menimpa aset branding/admin/student-dashboard existing).
  - Buat stylesheet terisolasi `backend/resources/css/portal-locations.css` (diimpor atau digabung rapi dengan `portal.css` hanya untuk scope `.location-edition`) berisi seluruh token `--loc-*` Light/Dark tanpa mengubah `:root` global.
  - Buat partial Blade baru:
    - `backend/resources/views/portal/locations/partials/building-thumb.blade.php`
    - `backend/resources/views/portal/locations/partials/campus-architecture.blade.php`
    - `backend/resources/views/portal/locations/partials/floor-stack.blade.php`
  - Perbarui `backend/resources/views/portal/locations/android.blade.php` (tetap mempertahankan `<aside class="location-note">` dan frasa `"gunakan aplikasi UniPath Android"`).

### Fase 2 — Implementasi Direktori Lokasi (`/lokasi`)
- **Tujuan**: Menerapkan tata letak *Search-First Command Bar* + *Dual-Pane Workspace* 2×4 pada `/lokasi` sambil menjaga 100% perilaku pencarian, validasi 422, paginasi, dan 503.
- **Berkas yang akan diubah**:
  - `backend/resources/views/portal/locations/index.blade.php`
  - `backend/resources/css/portal-locations.css` (dan pembersihan aturan lama konflik di blok `.location-edition` pada `backend/resources/css/portal.css` baris 1800–1925).

### Fase 3 — Implementasi Detail Gedung & Direktori Lantai/Ruang (`/lokasi/{code}`)
- **Tujuan**: Menerapkan *Building Masthead*, *Left Spine* (penampang lantai data-driven + anchor `#lantai-{n}` HTML murni + Android handoff), *Right Pane* 2-kolom lantai & ruang, serta pembaruan `unavailable.blade.php` (404/503).
- **Berkas yang akan diubah**:
  - `backend/resources/views/portal/locations/show.blade.php`
  - `backend/resources/views/portal/locations/unavailable.blade.php`
  - `backend/resources/css/portal-locations.css`

### Fase 4 — Perilaku Responsif Lengkap & Seluruh State UI
- **Tujuan**: Menyempurnakan seluruh transisi breakpoint (`1920`, `1440`, `1366`, `768`, `390`, `360`, `320` px), state kosong/error/422/404/503, wrapping nama panjang, target sentuh `>= 44px`, dan paritas Light/Dark mode.
- **Berkas yang akan diubah**:
  - `backend/resources/css/portal-locations.css`
  - Penyesuaian minor markup/ARIA pada `index.blade.php`, `show.blade.php`, `unavailable.blade.php` bila ditemukan selisih wrapping atau fokus.

### Fase 5 — Verifikasi Visual, Regresi Fungsional, Aksesibilitas & Keamanan
- **Tujuan**: Audit menyeluruh sebelum persetujuan pengguna.
- **Daftar verifikasi wajib**:
  1. **Perbandingan visual**: Capture & bandingkan render browser vs frame kanonik Figma di 7 lebar (`1920`, `1440`, `1366`, `768`, `390`, `360`, `320` px) untuk Light & Dark mode; catat selisih metrik `Plus Jakarta Sans` vs `Inter`.
  2. **Regresi fungsional**: Jalankan `php artisan test --filter=PortalLocationsTest` dan `PortalTest` pada database uji terisolasi (tanpa menyentuh MySQL operasional).
  3. **Aksesibilitas (WCAG 2.2 AA)**: Navigasi keyboard penuh (`Tab`, `Enter`, skip link, anchor `#lantai-n`), visibilitas `:focus-visible`, kontras warna `>= 4.5:1`, reflow zoom 200%, `prefers-reduced-motion`, dan pengujian screen-reader semantics (`aria-hidden` pada semua ilustrasi).
  4. **Regresi keamanan & privasi**: Verifikasi ulang XSS escaping, penolakan draft/`SIM-*`/unverified, serta nihil kebocoran `floorplan_path`, `photo_path`, node internal, `/api/v1/`, atau `SQLSTATE`.

### Fase 6 — Persetujuan Visual Pengguna & Checkpoint Git Terpisah
- **Tujuan**: Mempresentasikan bukti render lintas breakpoint & tema kepada pengguna untuk persetujuan final, lalu membuat checkpoint Git terpisah hanya setelah disetujui pengguna.
