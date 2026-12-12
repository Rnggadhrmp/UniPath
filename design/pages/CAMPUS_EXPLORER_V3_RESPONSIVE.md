# Spesifikasi Responsif Lengkap — Campus Explorer V3 (`1920` s.d. `320` px)

Dokumen ini mendefinisikan matriks cakupan responsif lengkap untuk kedua rute publik modul lokasi (**`/lokasi`** dan **`/lokasi/{code}`**) pada **7 lebar referensi** (`1920`, `1440`, `1366`, `768`, `390`, `360`, `320` px) dalam tema **Light** dan **Dark**.

Semua angka terukur diekstrak dari dua section Figma kanonik yang telah diverifikasi **0 overflow** pada seluruh 30 frame (22 frame pada [`2095:34787`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-34787) + 8 frame pada [`2095:38648`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-38648)).

---

## 1. Matriks Cakupan Frame Figma (28 Kombinasi Rute × Lebar × Tema)

Setiap kombinasi lebar, rute, dan tema memiliki referensi langsung di Figma — termasuk pelengkapan paritas tema `360px` dan `320px` pada section `2095:38648` sehingga cakupan responsif adalah **100% (28/28 kombinasi)**.

| Lebar (px) | `/lokasi` — Light | `/lokasi` — Dark | `/lokasi/{code}` — Light | `/lokasi/{code}` — Dark |
| --- | --- | --- | --- | --- |
| **1920** | [`2095:38655`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-38655) (`1920×1080`) | [`2095:38963`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-38963) (`1920×1080`) | [`2095:39272`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-39272) (`1920×1080`) | [`2095:39557`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-39557) (`1920×1080`) |
| **1440** | [`2095:34794`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-34794) (`1440×900`) | [`2095:35035`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-35035) (`1440×900`) | [`2095:36345`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-36345) (`1440×918`) | [`2095:36602`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-36602) (`1440×918`) |
| **1366** | [`2095:35276`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-35276) (`1366×768`) | [`2095:35508`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-35508) (`1366×768`) | [`2095:36859`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-36859) (`1366×842`) | [`2095:37107`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-37107) (`1366×842`) |
| **768** | [`2095:35740`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-35740) (`768×1024`) | [`2095:35919`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-35919) (`768×1024`) | [`2095:37355`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-37355) (`768×1108`) | [`2095:37512`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-37512) (`768×1108`) |
| **390** | [`2095:36098`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-36098) (`390×998`) | [`2095:36221`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-36221) (`390×998`) | [`2095:37669`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-37669) (`390×1084`) | [`2095:37795`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-37795) (`390×1084`) |
| **360** | [`2095:37922`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-37922) (`360×998`) | [`2095:39843`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-39843) (`360×998`) | [`2095:40104`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-40104) (`360×1084`) | [`2095:38166`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-38166) (`360×1084`) |
| **320** | [`2095:38045`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-38045) (`320×1030`) | [`2095:39974`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-39974) (`320×1030`) | [`2095:38281`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-38281) (`320×1114`) | [`2095:40179`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-40179) (`320×1114`) |

> **Catatan**: Frame `2095:34794`–`2095:38281` telah lolos inspeksi visual dan `0 overflow` pada Pass 2 (`pass2/qa.json`). Frame paritas `2095:38655`–`2095:40179` telah lolos verifikasi geometri & `0 overflow` pada `measured-specs.json` (audit sesi pemulihan ini menggunakan metadata node berbasis teks tanpa memuat PNG).

---

## 2. Rekomendasi Breakpoint CSS (Mobile-First)

Nilai lebar Figma bersifat titik sampel diskret; jarak transisi CSS yang direkomendasikan agar tidak ada celah antar-breakpoint:

| Tier Breakpoint | Rentang Viewport CSS | Target Referensi Figma | Pola Struktur Utama |
| --- | --- | --- | --- |
| **Mobile Narrow** | `< 360px` (`< 22.5rem`) | `320px` | 1 kolom penuh; input `q` dan tombol `Cari gedung` bertumpuk vertikal (`100%` width). |
| **Mobile Standard** | `360px – 767px` (`22.5rem – 47.9375rem`) | `360px`, `390px` | 1 kolom penuh; pencarian 1 baris kompak (`input + tombol Cari`); daftar ruang 1 kolom. |
| **Tablet** | `768px – 1199px` (`48rem – 74.9375rem`) | `768px` | 1 kolom pane utama (tidak memaksa dual-pane sempit!); daftar gedung 2 kolom; daftar ruang 2 kolom; panel pendukung diletakkan di bawah konten utama. |
| **Desktop Compact** | `1200px – 1439px` (`75rem – 89.9375rem`) | `1366px`, `1440px` | Dual-pane penuh aktif dengan padding & proporsi kompak. |
| **Desktop Wide** | `>= 1440px` (`>= 90rem`) | `1440px`, `1920px` | Dual-pane lega; pada `>= 1600px` mengacu proporsi kanonik `1920px` (dibatasi `max-width: 120rem` atau selaras container portal). |

---

## 3. Transisi Terukur — Direktori Lokasi (`/lokasi`)

Seluruh angka px berikut adalah **Terukur Figma** dari frame masing-masing lebar.

| Properti | `1920px` | `1440px` | `1366px` | `768px` | `390px` / `360px` | `320px` |
| --- | --- | --- | --- | --- | --- | --- |
| **Tinggi Header** | `72px` | `68px` | `64px` | `64px` | `56px` | `56px` |
| **Padding Horizontal (`padX`)** | `44px` | `32px` | `32px` | `24px` | `18px` | `14px` |
| **Command Bar / Header Pencarian** | 1 baris (`84px`); input `716 × 48` + tombol `120 × 36` | 1 baris (`78px`); input `536 × 42` + tombol `106 × 32` | 1 baris (`70px`); input `480 × 42` + tombol `106 × 32` | 2 baris (`136px`); judul atas + search full `720 × 44` + tombol `112 × 34` | Vertikal (`138px`); search bar full `354/324 × 44` + tombol `82 × 34` | Vertikal (`168px`); **input `292 × 40` terpisah di atas tombol full-width `292 × 40`** |
| **Struktur Pane** | Dual-Pane `1120` + `1` + `799` (`58.3% / 41.7%`) | Dual-Pane `948` + `1` + `491` (`65.8% / 34.1%`) | Dual-Pane `896` + `1` + `469` (`65.6% / 34.3%`) | 1 Pane vertikal (`720px` konten) | 1 Pane vertikal (`354px` / `324px`) | 1 Pane vertikal (`292px`) |
| **Grid Daftar Gedung** | 2 kolom × 4 baris (`tile 506 × 166`, gap `16/20`) | 2 kolom × 4 baris (`tile 434`, gap `14/16`) | 2 kolom × 4 baris (`tile 408`, gap `10/16`) | 2 kolom × 4 baris (`tile 352 × 112`, gap `14/16`) | 1 kolom (`baris 92px`, gap `10`) | 1 kolom (`baris 88px`, gap `10`) |
| **Thumbnail Arsitektural** | `138 × 138` (`radius: 6`) | `102 × 102` (`radius: 6`) | `82 × 82` (`radius: 6`) | `90 × 90` (`radius: 6`) | `74 × 74` (`radius: 6`) | `64 × 64` (`radius: 6`) |
| **Ilustrasi Kawasan (Skyline)** | Pane kanan atas (`723 × 590`, canvas `723 × 412`) | Pane kanan atas (`435px` lebar) | Pane kanan atas (`413px` lebar) | **Disembunyikan / opsional kompak** agar direktori 2-kolom muncul langsung di atas lipatan | **Disembunyikan di mobile** agar pencarian & daftar gedung langsung terlihat tanpa scroll berlebih | **Disembunyikan di mobile** |
| **Paginasi (`simplePaginate(8)`)** | Bar bawah pane kiri (`60px`), tombol `118/114 × 34` | Bar bawah pane kiri (`50px`), tombol `108/104 × 30` | Bar bawah pane kiri (`50px`), tombol `108/104 × 30` | Bar bawah grid (`40px`), tombol `114/110 × 34` | 2 tombol sejajar 50%/50% (`tinggi 38–44px`, gap `10`) | 2 tombol sejajar 50%/50% (`141 × 38–44px`, gap `10`) |
| **Android Handoff** | Pane kanan bawah (`723 × 216`, 2 kolom kapabilitas) | Pane kanan bawah (`435 × 168`, 2 kolom ringkas) | Pane kanan bawah (`413 × 132`, kompak) | Di bawah paginasi (`720 × 132`, kompak) | Di bawah paginasi (`354/324 × 128`, rail kiri 3px) | Di bawah paginasi (`292 × 128`, rail kiri 3px) |
| **Footer** | 1 baris (`53px`) | 1 baris (`48px`) | 1 baris (`48px`) | 1 baris (`48px`) | 2 baris vertikal (`54px`) | 2 baris vertikal (`54px`) |

---

## 4. Transisi Terukur — Detail Gedung (`/lokasi/{code}`)

| Properti | `1920px` | `1440px` | `1366px` | `768px` | `390px` / `360px` | `320px` |
| --- | --- | --- | --- | --- | --- | --- |
| **Padding Horizontal (`padX`)** | `44px` | `32px` | `32px` | `24px` | `18px` | `14px` |
| **Building Masthead** | 1 baris split (`100px`): info kiri + 3 metrik kanan | 1 baris split (`92px`): info kiri + 3 metrik kanan | 1 baris split (`86px`): info kiri + 3 metrik kanan | Vertikal (`112px`): baris atas kembali+metrik, H1, deskripsi | Vertikal (`132px`): kembali+kode, H1 (`20px`), deskripsi | Vertikal (`146px`): kembali+kode, H1 (`18px`), deskripsi |
| **Struktur Pane** | Dual-Pane `664` (kiri) + `1` + `1255` (kanan) → `34.6% / 65.4%` | Dual-Pane `506` + `1` + `933` → `35.1% / 64.8%` | Dual-Pane `464` + `1` + `901` → `34.0% / 66.0%` | 1 Pane vertikal (`720px`) — **tidak pernah diperas side-by-side** | 1 Pane vertikal (`354px` / `324px`) | 1 Pane vertikal (`292px`) |
| **Tautan Jangkar Lantai (`#lantai-n`)** | Di dalam kartu Spine kiri (`3` tombol sejajar, `tinggi 40px`) | Di dalam kartu Spine kiri (`tinggi 32px`, `gap 8`) | Di dalam kartu Spine kiri (`tinggi 32px`, `gap 8`) | **Strip horizontal atas** di bawah masthead (`720 × 48`), sebelum daftar ruang | **Baris chip jangkar** langsung di bawah masthead (`tinggi 34–44px`, `flex-wrap`) | **Baris chip jangkar** (`tinggi 34–44px`, `flex-wrap`) |
| **Daftar Lantai & Ruang** | Pane kanan, **2 kolom** (`colW 547px`, `gap 36`, baris `52px`) | Pane kanan, **2 kolom** (`gap 28`, baris `40px`) | Pane kanan, **2 kolom** (`gap 28`, baris `34px`) | Penuh `720px`, **2 kolom** (`colW 332px`, `gap 24`, baris `40px`) | Penuh `354/324px`, **1 kolom** (`baris min 42px`, kode badge `66 × 24` kanan) | Penuh `292px`, **1 kolom** (`baris min 50px` untuk 2–3 baris nama ruang panjang, kode `66 × 24` kanan) |
| **Penampang Lantai Ilustratif** | Pane kiri atas (`588 × 386`) | Pane kiri atas (`452px` lebar) | Pane kiri atas (`410px` lebar) | Baris bawah berdampingan dengan Android Handoff (`368 × 214` + `338 × 214`, `gap 14`) | **Di bawah daftar ruang** (`354/324 × 190`) | **Di bawah daftar ruang** (`292 × 190`, atau disembunyikan bila `$floors->isEmpty()`) |
| **Android Handoff** | Pane kiri bawah (`588 × 220`) | Pane kiri bawah (`452 × 168`) | Pane kiri bawah (`410 × 132`) | Baris bawah kanan (`338 × 214`) | Paling bawah sebelum footer (`354/324 × 128`) | Paling bawah sebelum footer (`292 × 128`) |

---

## 5. Penanganan Konten Panjang & Reflow 200%

1. **Nama gedung panjang** (diuji pada `360px` & `320px` dengan `"Gedung Laboratorium Terpadu & Rekayasa"`):
   - Dilarang memakai `white-space: nowrap` atau `overflow: hidden` yang memotong nama gedung.
   - Wajib menggunakan `min-width: 0; overflow-wrap: anywhere;` pada kolom teks kartu gedung dan header masthead.
2. **Nama ruang panjang + kode ruang panjang** (diuji pada `2095:38538` dengan `"Laboratorium Instrumentasi, Elektronika Daya, dan Sistem Kendali Otomatis Terpadu"` + kode `"GLT-L2-LAB-04"`):
   - Pada `>= 360px`, tata letak `display: flex; justify-content: space-between; align-items: baseline; gap: 0.75rem;` dengan nama ruang `flex: 1 1 auto; min-width: 0;` dan badge kode `flex: none; white-space: nowrap;`.
   - Pada `<= 359px` (atau jika kode ruang melebihi `12ch`), izinkan `flex-wrap: wrap` sehingga badge kode turun rapi di bawah nama ruang tanpa horizontal scroll.
3. **Gedung dengan banyak lantai (mis. 5–10 lantai)**:
   - Kontainer tautan jangkar wajib `display: flex; flex-wrap: wrap; gap: 0.5rem;` (bukan baris tunggal `nowrap` yang memicu overflow horizontal).
4. **Reflow 200% & Target Sentuh**:
   - Pada zoom 200% dari `1280px` (= `640px` efektif), media query otomatis berpindah ke tata letak 1 kolom tanpa scroll horizontal.
   - Pada viewport sentuh (`<= 768px`), seluruh tombol aksi (`Cari gedung`, `Hapus pencarian`, `Sebelumnya`, `Berikutnya`, tautan jangkar lantai, tombol kembali) direkomendasikan memiliki `min-height: 2.75rem` (`44px`) meskipun di frame Figma ada yang berukuran `34–40px`.
