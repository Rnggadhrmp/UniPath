# Manifest Aset Arsitektural SVG — Campus Explorer V3

Dokumen ini mencatat inventaris lengkap **24 berkas aset vektor SVG** untuk modul lokasi **Campus Explorer V3** (`/lokasi` dan `/lokasi/{code}`), disimpan secara terisolasi di:

`design/assets/campus-explorer-v3/`

Tidak ada aset produksi di `backend/public/` atau `backend/resources/` yang ditimpa pada tahap persiapan ini.

---

## 1. Catatan Teknis Ekspor & Validasi SVG

- **Sumber kanonik di Figma**: Papan `SVG Asset Source Board (Reusable Vector Plates)` (`2095:40254`) di dalam section `User Web — Campus Explorer V3 Canonical 1920` (`2095:38648`).
- **Temuan limitasi plugin TalkToFigma**: Pada uji ekspor awal via perintah `export_node_as_image` (`format: "SVG"`), plugin TalkToFigma tetap mengembalikan payload **binary PNG** (bukan XML SVG), sehingga hasil ekspor awal gagal validasi `viewBox` dan rusak saat didekode sebagai UTF-8.
- **Tindakan penyelesaian deterministik**: Seluruh 24 berkas di `design/assets/campus-explorer-v3/` telah **direkonstruksi secara deterministik 1:1 menjadi XML SVG murni** dari metadata geometri node Figma aktual (`get_node_info`: `absoluteBoundingBox`, `fills`, `strokes`, `strokeWeight`, `cornerRadius`) pada `2095:40256` s.d. `2095:40495`.
- **Hasil Audit Keamanan & Kualitas (24/24 Lulus)**:
  - `viewBox`, `width`, dan `height` eksplisit & presisi: **24/24 valid**.
  - Rasio aspek terjaga (`1:1` thumbnail & ikon, `1.75:1` skyline, `1.50:1` template penampang): **24/24 valid**.
  - `<script>`, event handler inline (`onload`/`onclick`), `javascript:`: **0 ditemukan**.
  - Referensi URL eksternal non-W3C (`http://`/`https://`): **0 ditemukan**.
  - Embedded raster (`data:image`, `<image>`), `<foreignObject>`, `<iframe/object/embed>`: **0 ditemukan**.
  - Teks tertanam (`<text>`) atau data privat/kode gedung hardcoded: **0 ditemukan** (seluruh aset bebas teks sehingga 100% aman & dapat dipakai ulang).
  - Warna invalid (`#NAN`/kosong): **0 ditemukan**.
  - Atribut aksesibilitas: seluruh root `<svg>` menyertakan `role="img" aria-hidden="true"` karena seluruh label bermakna disediakan oleh HTML semantik di Blade.

---

## 2. Klasifikasi Aset & Aturan Pemakaian

| Kategori | Klasifikasi Implementasi | Jumlah File | Cara Pemakaian di Laravel (Fase 1–3) |
| --- | --- | ---: | --- |
| **Building Thumbnails (`thumb-*.svg`)** | **Theme-specific static reusable illustrations** (8 siluet arsitektural × 2 tema) | 16 | Pilih salah satu dari 8 pola secara deterministik berdasarkan `$building->code` (mis. `crc32($building->code) % 8` atau pemetaan kode FT UNP dengan fallback modulo). Tampilkan varian `-light.svg` / `-dark.svg` mengikuti `[data-theme]`, dan render badge kode `{{ $building->code }}` sebagai elemen HTML terpisah. Selalu sertai disclaimer ilustratif. |
| **Campus Architectural Skyline (`campus-skyline-*.svg`)** | **Theme-specific static illustration** (1 komposisi 3-paviliun × 2 tema) | 2 | Ditampilkan pada panel kanan desktop `/lokasi` dengan `aspect-ratio: 560 / 320` + badge HTML **`ILUSTRATIF · BUKAN PETA FAKTUAL`**. Disembunyikan pada `< 1200px`. |
| **Floor Section Reference (`floor-stack-reference-*.svg`)** | **Reusable architectural visual template — WAJIB data-driven** | 2 | **DILARANG dipakai langsung sebagai `<img>` statis** untuk semua gedung (karena menggambarkan 3 lantai tetap). Digunakan sebagai acuan proporsi visual, palet warna, sumbu tulang belakang, plinth, dan gaya pelat untuk komponen Blade data-driven `floor-stack.blade.php` yang merender tepat `1..N` lantai sesuai `$floors` aktual. |
| **UI Minimal Icons (`icon-*.svg`)** | **Theme-agnostic (`currentColor`) UI icons** | 4 | Menggunakan `stroke="currentColor"` / `fill="currentColor"` sehingga otomatis beradaptasi pada Light & Dark mode serta `:hover`/`:focus`. |

---

## 3. Inventaris Lengkap 24 Berkas SVG

### A. Building Thumbnail Illustrations (`138 × 138`, Rasio `1:1`, `viewBox="0 0 138 138"`)

| Berkas (`design/assets/campus-explorer-v3/`) | Node Figma | Tema | Elemen `<rect>` | Ukuran (bytes) | Karakter Siluet | Valid |
| --- | --- | --- | ---: | ---: | --- | --- |
| [`thumb-dekanat-light.svg`](assets/campus-explorer-v3/thumb-dekanat-light.svg) | `2095:40256` | Light | 11 | 1.101 | Gedung utama bercornice, mahkota atap, 4 jendela & portal tengah | Ya |
| [`thumb-dekanat-dark.svg`](assets/campus-explorer-v3/thumb-dekanat-dark.svg) | `2095:40267` | Dark | 11 | 1.101 | Varian gelap `thumb-dekanat` | Ya |
| [`thumb-elektro-light.svg`](assets/campus-explorer-v3/thumb-elektro-light.svg) | `2095:40278` | Light | 11 | 1.129 | Massa bertingkat asimetris dengan 5 sirip fasad vertikal | Ya |
| [`thumb-elektro-dark.svg`](assets/campus-explorer-v3/thumb-elektro-dark.svg) | `2095:40289` | Dark | 11 | 1.129 | Varian gelap `thumb-elektro` | Ya |
| [`thumb-mesin-light.svg`](assets/campus-explorer-v3/thumb-mesin-light.svg) | `2095:40300` | Light | 7 | 811 | Bengkel dua bay terpisah dengan gerbang tinggi | Ya |
| [`thumb-mesin-dark.svg`](assets/campus-explorer-v3/thumb-mesin-dark.svg) | `2095:40307` | Dark | 7 | 811 | Varian gelap `thumb-mesin` | Ya |
| [`thumb-sipil-light.svg`](assets/campus-explorer-v3/thumb-sipil-light.svg) | `2095:40314` | Light | 8 | 894 | Paviliun horizontal berpita jendela ganda & plinth lebar | Ya |
| [`thumb-sipil-dark.svg`](assets/campus-explorer-v3/thumb-sipil-dark.svg) | `2095:40322` | Dark | 8 | 894 | Varian gelap `thumb-sipil` | Ya |
| [`thumb-lab-light.svg`](assets/campus-explorer-v3/thumb-lab-light.svg) | `2095:40330` | Light | 6 | 760 | Tiga blok modul lab simetris dengan blok tengah menonjol | Ya |
| [`thumb-lab-dark.svg`](assets/campus-explorer-v3/thumb-lab-dark.svg) | `2095:40336` | Dark | 6 | 760 | Varian gelap `thumb-lab` | Ya |
| [`thumb-info-light.svg`](assets/campus-explorer-v3/thumb-info-light.svg) | `2095:40342` | Light | 7 | 787 | Menara inti kiri + sayap jendela horizontal kanan | Ya |
| [`thumb-info-dark.svg`](assets/campus-explorer-v3/thumb-info-dark.svg) | `2095:40349` | Dark | 7 | 787 | Varian gelap `thumb-info` | Ya |
| [`thumb-oto-light.svg`](assets/campus-explorer-v3/thumb-oto-light.svg) | `2095:40356` | Light | 7 | 832 | Hanggar lebar berfascia aksen dengan dua gerbang kembar | Ya |
| [`thumb-oto-dark.svg`](assets/campus-explorer-v3/thumb-oto-dark.svg) | `2095:40363` | Dark | 7 | 832 | Varian gelap `thumb-oto` | Ya |
| [`thumb-elind-light.svg`](assets/campus-explorer-v3/thumb-elind-light.svg) | `2095:40370` | Light | 6 | 716 | Studio beratap skylight dengan pita jendela terpusat | Ya |
| [`thumb-elind-dark.svg`](assets/campus-explorer-v3/thumb-elind-dark.svg) | `2095:40376` | Dark | 6 | 716 | Varian gelap `thumb-elind` | Ya |

### B. Campus Architectural Illustration (`560 × 320`, Rasio `1.75:1`, `viewBox="0 0 560 320"`)

| Berkas (`design/assets/campus-explorer-v3/`) | Node Figma | Tema | Elemen `<rect>` | Ukuran (bytes) | Peran | Valid |
| --- | --- | --- | ---: | ---: | --- | --- |
| [`campus-skyline-light.svg`](assets/campus-explorer-v3/campus-skyline-light.svg) | `2095:40382` | Light | 18 | 1.866 | Ilustrasi elevasi 3 paviliun kawasan FT UNP (statis ilustratif) | Ya |
| [`campus-skyline-dark.svg`](assets/campus-explorer-v3/campus-skyline-dark.svg) | `2095:40400` | Dark | 18 | 1.866 | Varian gelap ilustrasi elevasi kawasan FT UNP | Ya |

### C. Building Floor-Section Reference Template (`480 × 320`, Rasio `1.50:1`, `viewBox="0 0 480 320"`)

| Berkas (`design/assets/campus-explorer-v3/`) | Node Figma | Tema | Elemen `<rect>` | Ukuran (bytes) | Peran & Peringatan | Valid |
| --- | --- | --- | ---: | ---: | --- | --- |
| [`floor-stack-reference-light.svg`](assets/campus-explorer-v3/floor-stack-reference-light.svg) | `2095:40418` | Light | 30 | 3.200 | **Template referensi visual saja** (3 pelat: 2+5+4 bay). Implementasi wajib data-driven mengikuti `$floors`. | Ya |
| [`floor-stack-reference-dark.svg`](assets/campus-explorer-v3/floor-stack-reference-dark.svg) | `2095:40451` | Dark | 30 | 3.200 | Varian gelap template referensi visual penampang lantai. | Ya |

### D. UI Icons (`24 × 24`, Rasio `1:1`, `viewBox="0 0 24 24"`, `currentColor`)

| Berkas (`design/assets/campus-explorer-v3/`) | Node Figma | Tema | Elemen | Ukuran (bytes) | Catatan Implementasi | Valid |
| --- | --- | --- | ---: | ---: | --- | --- |
| [`icon-search.svg`](assets/campus-explorer-v3/icon-search.svg) | `2095:40484` | Neutral (`currentColor`) | 3 | 422 | Rekonstruksi 1:1 node Figma (`L`, `H1`, `H2`). Di Fase 1 boleh disederhanakan menjadi `<circle>` + `<line stroke-linecap="round">` untuk gagang menerus tanpa mengubah ukuran `24×24`. | Ya |
| [`icon-android-phone.svg`](assets/campus-explorer-v3/icon-android-phone.svg) | `2095:40488` | Neutral (`currentColor`) | 2 | 321 | Ikon perangkat ponsel pada panel handoff UniPath Android. | Ya |
| [`icon-floor-layers.svg`](assets/campus-explorer-v3/icon-floor-layers.svg) | `2095:40491` | Neutral (`currentColor`) | 3 | 499 | Ikon tumpukan 3 lapis pada header kartu penampang lantai. | Ya |
| [`icon-menu.svg`](assets/campus-explorer-v3/icon-menu.svg) | `2095:40495` | Neutral (`currentColor`) | 3 | 381 | Ikon menu 3 garis (referensi mobile header; header portal tetap memakai komponen global existing). | Ya |

---

## 4. Pedoman Pemetaan Palet SVG ke CSS Custom Properties (Opsional Fase 1)

Jika pada Fase 1 tim memilih meng-inline sebagian SVG atau menukar tema tanpa request ganda:
- **Opsi 1 (Paling Aman & Sederhana)**: Simpan pasangan `-light.svg` & `-dark.svg` di `backend/public/images/locations/` dan gunakan `<picture>` / CSS `content` atau toggle visibility berbasis `:root[data-theme="dark"]` & `@media (prefers-color-scheme: dark)` (selaras dengan pola `--student-location-icon` yang sudah ada di `portal.css` baris 446–493).
- **Opsi 2 (Inline SVG bertoken)**: Ganti 6 warna palet arsitektur (`#EFECE5`, `#FFFFFF`, `#ECEAFB`, `#B4ACC9`, `#4338CA`, `#E3DFEE`) dengan `var(--loc-arch-*)` pada komponen Blade inline agar 1 markup otomatis mengikuti tema Light/Dark tanpa dua berkas gambar.
