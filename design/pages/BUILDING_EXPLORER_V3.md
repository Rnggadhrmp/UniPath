# Spesifikasi Desain Final — Detail Gedung V3 (`/lokasi/{code}`)

Dokumen ini adalah spesifikasi desain kanonik **Building Explorer V3 (Hybrid Architectural Workspace)** untuk halaman publik **`GET /lokasi/{code}`** (`portal.locations.show` dan `portal.locations.unavailable`) pada UniPath User Web.

> **Status Supersede & Preservasi Histori**
> - Sebelumnya tidak terdapat frame Figma khusus untuk detail gedung `/lokasi/{code}` (tercatat pada [FIGMA_TO_LARAVEL_MAPPING.md](../FIGMA_TO_LARAVEL_MAPPING.md) baris 15). Dokumen ini menetapkan acuan visual final perdana untuk `/lokasi/{code}` tanpa mengubah [ROOM_DETAILS.md](ROOM_DETAILS.md) (halaman Detail Ruang yang terpisah dan belum memiliki route Web mandiri).
> - Frame 1920px V3 pra-koreksi (`2093:26228` Light & `2093:26566` Dark pada section `2093:26220`) **digantikan** untuk acuan implementasi oleh frame kanonik terkoreksi pada section **`2095:38648`** (`2095:39272` Light & `2095:39557` Dark).
> - Rujukan perilaku, data, dan aturan publikasi Laravel mengikuti [CAMPUS_EXPLORER_V3_FIGMA_MAPPING.md](../CAMPUS_EXPLORER_V3_FIGMA_MAPPING.md).

---

## 1. Manifest Frame Kanonik & Historis Figma

File Figma: `https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath` (Halaman `Web User`, `0:1`).

| Peran | Node ID | Nama Frame | Dimensi (px) | Status QA | Status Acuan |
| --- | --- | --- | --- | --- | --- |
| **Kanonik 1920 Light** | [`2095:39272`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-39272) | Canonical 1920 · Detail Gedung (`/lokasi/TE`) · Light | `1920 × 1080` | 0 overflow | **Acuan Implementasi Utama** |
| **Kanonik 1920 Dark** | [`2095:39557`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-39557) | Canonical 1920 · Detail Gedung (`/lokasi/TE`) · Dark | `1920 × 1080` | 0 overflow | **Acuan Implementasi Utama** |
| **Responsif 1440–320** | [`2095:34787`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-34787) | Section `User Web — Campus Explorer V3 Responsive` (10 frame Detail Gedung) | 1440 / 1366 / 768 / 390 / 360 / 320 | 0 overflow | **Acuan Responsif Utama** (rincian di [CAMPUS_EXPLORER_V3_RESPONSIVE.md](CAMPUS_EXPLORER_V3_RESPONSIVE.md)) |
| **Narrow Parity** | [`2095:40104`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-40104), [`2095:40179`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-40179) | Narrow Parity · Detail Gedung · 360px Light & 320px Dark | `360 × 1084`, `320 × 1114` | 0 overflow | **Acuan Paritas Tema Sempit** |
| **Papan State Lengkap** | [`2095:38538`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-38538) | Building Detail (`/lokasi/{code}`) — Complete UI States (Light & Dark) | `1920 × 1040` | 0 overflow | **Acuan State Utama** (rincian di [CAMPUS_EXPLORER_V3_STATES.md](CAMPUS_EXPLORER_V3_STATES.md)) |
| State Tambahan V3 | [`2093:26904`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2093-26904), [`2093:27026`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2093-27026) | Floor & Room States / Empty & Unavailable States | `1920 × 1080` | Referensi | Dilengkapi & diparitasikan Light+Dark di `2095:38538` |
| Pra-koreksi 1920 Light | [`2093:26228`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2093-26228) | Building Explorer V3 — Light · 1920×1080 | `1920 × 1080` | Arsip | **Superseded** (masih berisi angka elevasi meter fiktif & kesan filter lantai aktif) |
| Pra-koreksi 1920 Dark | [`2093:26566`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2093-26566) | Building Explorer V3 — Dark · 1920×1080 | `1920 × 1080` | Arsip | **Superseded** (masih berisi angka elevasi meter fiktif & kesan filter lantai aktif) |

### Resolusi Inkonistensi Pra-Koreksi → Kanonik Final
1. **Menghapus angka elevasi meter fiktif (`+8.4m`, `+4.2m`, `+0.0m`)**: Pada frame kanonik `2095:39272`/`2095:39557` dan seluruh frame responsif `2095:34787`, sumbu vertikal penampang lantai hanya memakai label lantai resmi (`L3`, `L2`, `L1` atau `{{ $floor['label'] }}`) dan jumlah ruang publik yang dihitung dari `$floor['rooms']->count()`.
2. **Menghapus kesan filter lantai dinamis palsu**: Seluruh tautan jangkar lantai (`#lantai-1`, `#lantai-2`, `#lantai-3`, dst.) memiliki tampilan netral setara tanpa state tab "terpilih" palsu; seluruh lantai selalu dirender secara vertikal di pane kanan.
3. **Menampilkan variabilitas jumlah lantai & ruang**: Contoh kanonik menggunakan distribusi tidak seragam (3 lantai dengan `4 + 5 + 2 = 11` ruang), sedangkan tablet/mobile menggunakan 2 lantai (`5 + 3 = 8` ruang) agar tidak ada asumsi jumlah ruang atau jumlah lantai yang tetap (3 lantai tidak boleh di-hardcode).
4. **Menyematkan disclaimer ilustratif eksplisit**: Panel penampang lantai memakai lencana **`ILUSTRATIF · BUKAN DENAH`** dan keterangan **`Jumlah pelat mengikuti lantai publik · tanpa skala/geometri faktual`**.

---

## 2. Pengukuran Layout & Proporsi Kanonik (`1920 × 1080`)

Seluruh angka pada kolom **Terukur Figma** berasal dari node `2095:39272` & `2095:39557`.

| Zona / Blok | Terukur Figma (`1920 × 1080`) | Rekomendasi Implementasi CSS |
| --- | --- | --- |
| **Portal Header** (shared) | `1920 × 72`, inner `1832px` (`padX: 44`), bottom rule `1px` | Tetap memakai `<header class="site-header">` global dari `layouts/portal.blade.php`. |
| **Building Masthead** | `1920 × 100`, `bg: surface`, `padX: 44`, horizontal `space-between`, bottom rule `1px` | `min-height: 6.25rem; padding: 1rem clamp(1rem, 2.3vw, 2.75rem);` tinggi fleksibel jika deskripsi panjang atau tidak ada deskripsi. |
| — Kolom kiri Masthead | Tautan kembali `← Kembali ke daftar gedung` + meta `Kode gedung {code}`, baris judul `H1` (`28px/800`) + pill kode (`42 × 24`, `radius: 5`, `bg: brandTint`, `stroke: brandLine`), deskripsi opsional (`13px/400`, dirender hanya jika `filled($building['description'])`) | Pertahankan tautan `<a class="event-action campus-back" href="{{ route('portal.locations.index') }}">`. Jika deskripsi kosong, baris deskripsi tidak dirender dan padding vertikal tetap seimbang. |
| — Ringkasan kanan Masthead | 3 metrik turunan langsung dari data publik (`{n} Lantai`, `{m} Ruang`, `/lokasi/{code}`), `gap: 26`, pemisah vertikal `1 × 34` | Nilai jumlah lantai = `$floors->count()`, jumlah ruang = `$floors->sum(fn ($f) => $f['rooms']->count())`. Tidak memerlukan query tambahan. |
| **Dual-Pane Building Explorer** | `1920 × 852`, horizontal: `664px` (Left Spine) + `1px` vertical divider + `1255px` (Right Pane) → rasio **34.6% : 65.4%** | `display: grid; grid-template-columns: minmax(22rem, 34.6%) minmax(0, 1fr);` pada desktop `>= 1280px`. Tinggi mengikuti seluruh daftar lantai & ruang. |
| **Left Spine** | `664 × 852`, `bg: canvasAlt`, `padLeft: 44`, `padRight: 32`, `padY: 22`, vertikal `gap: 18` | Pada layar desktop lebar, dapat menggunakan `align-self: start; position: sticky; top: 5.5rem;` jika tinggi spine muat di viewport. |
| — Stacked Floor Illustration Card | `588 × 570`, `bg: surface`, `stroke: 1px line`, `radius: 10`: header `50px` (`padX: 18`, ikon `layers` `16px` + judul + badge `ILUSTRATIF · BUKAN DENAH`), area diagram penampang `588 × 386`, area tautan jangkar `588 × 132` (`padX: 18, padY: 14, gap: 10`) | **WAJIB data-driven** (bukan gambar SVG 3-lantai statis!): dirender dari loop `@foreach ($floors->reverse() as $floor)` di Blade/HTML+CSS atau inline SVG dinamis sesuai jumlah lantai aktual (`1..N`). Bila `$floors->isEmpty()`, blok penampang diganti pesan kosong (lihat [CAMPUS_EXPLORER_V3_STATES.md](CAMPUS_EXPLORER_V3_STATES.md)). |
| — HTML Floor Anchor Links | Baris tombol jangkar (`#lantai-1`, `#lantai-2`, ...), masing-masing tinggi `40px`, `bg: surfaceSoft`, `stroke: 1px lineStrong`, `radius: 7`, `padX: 12`, `gap: 10` | Gunakan `flex-wrap: wrap` agar gedung dengan 4–8+ lantai tidak menyempit. Setiap tautan mengarah ke `id="lantai-{{ $loop->iteration }}"` dengan `scroll-margin-top: 5.5rem` pada target section lantai. |
| — Android Handoff Card | `588 × 220`, `bg: surface`, `stroke: 1px line`, `radius: 10`, rail kiri `3.5px` `bg: brand`, ikon `phone` dalam kotak `34 × 34`, daftar ringkas `DI HALAMAN WEB INI` vs `EKSKLUSIF UNIPATH ANDROID` | Tetap menggunakan partial `portal/locations/android.blade.php` dengan kalimat wajib `"gunakan aplikasi UniPath Android"`. |
| **Right Pane — Direktori Lantai & Ruang** | `1255 × 852`, `bg: canvas`, vertikal | Area konten primer yang menampung seluruh lantai & ruang tanpa klip. |
| — Subheader Pane Kanan | `1255 × 52`, `padLeft: 36`, `padRight: 44`, horizontal `space-between`, bottom rule `1px` | Heading `<h2 id="daftar-lantai">Lantai dan ruang</h2>` disertai ringkasan jumlah lantai & ruang serta penanda atribut publik. |
| — Floor Section Cards | Area `padLeft: 36`, `padRight: 44`, `padY: 20`, `gap: 18`; setiap kartu lantai `1175px` penuh, `bg: surface`, `stroke: 1px line`, `radius: 10`, `padX: 22`, `padY: 14`, `gap: 10` | Setiap `<li>` pada `<ul class="location-floors">` memiliki `id="lantai-{{ $loop->iteration }}"`. Header lantai memuat badge kode ringkas (`L1` / nomor urut atau label), `<h3>{{ $floor['label'] }}</h3>`, jumlah ruang, dan label jangkar halus. |
| — Room Listing (2 Kolom Desktop) | Grid 2 kolom di dalam kartu lantai (`colW: 547px`, `gap: 36px`), baris pasangan tinggi `52px`, dipisah garis tipis `1px lineSoft`; setiap sel memuat nomor urut `01..`, `<strong>{{ $room['name'] }}</strong>` (`15px/600`), dan badge kode `<span>{{ $room['code'] }}</span>` (`76 × 28`, `radius: 6`, `bg: surfaceSoft`, `stroke: 1px line`) | `display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 2.25rem;` pada `>= 768px`, dan `1fr` pada `< 768px`. Badge kode menggunakan `flex: none; white-space: nowrap;` sementara nama ruang memakai `min-width: 0; overflow-wrap: anywhere;` untuk menangani nama & kode ruang panjang tanpa overlap. |
| **Portal Footer** (shared) | `1920 × 53`, top rule `1px`, `padX: 44` | Pertahankan `<footer class="site-footer">` global. |

---

## 3. Spesifikasi Komponen Penampang Lantai Data-Driven (Anti-Hardcode)

Sesuai larangan *"Do not hardcode a three-floor illustration as a factual representation of every building"*:

1. **Sumber data tunggal**: Hanya membaca koleksi `$floors` yang sudah difilter oleh `PortalController::location()` + `NavigationReadiness::inspect()`.
2. **Aturan render berdasarkan jumlah lantai (`N = $floors->count()`)**:
   - **`N = 0` (`$floors->isEmpty()`)**: Jangan tampilkan penampang 3 lantai atau slot kosong palsu; tampilkan panel kosong semantik `"Belum ada informasi lantai yang tersedia untuk publik."` dan sembunyikan bar tautan jangkar.
   - **`N = 1`**: Render 1 pelat lantai utuh dengan sumbu tulang belakang pendek + plinth dasar, dan sembunyikan atau tampilkan 1 chip informasi tanpa menyiratkan multi-lantai.
   - **`N = 2..6`**: Render `N` pelat lantai bertumpuk dari atas ke bawah (`floor_number` terbesar di atas → terkecil di bawah, atau urutan terbalik dari koleksi `$floors`), masing-masing menampilkan label resmi `{{ $floor['label'] }}`, jumlah ruang `{{ $floor['rooms']->count() }} ruang`, dan petak-petak skematis maksimum 6 petak representatif (atau `+k` bila ruang > 6) agar tidak sempit.
   - **`N > 6`**: Batasi tinggi pelat menjadi mode padat (`slab-height: 2.75rem`) dengan daftar yang tetap dapat digulir vertikal secara natural di dalam kartu atau membiarkan kartu tumbuh vertikal tanpa memotong lantai ke-7 dst.
3. **Ketiadaan data fiktif**: Tidak ada angka meter elevasi (`+m`), tidak ada luas `m²`, tidak ada posisi koordinat `x_normalized`/`y_normalized`, tidak ada tautan ke file `floorplan_path` privat, dan tidak ada status okupansi/kapasitas ruang.
4. **Peran aset `floor-stack-reference-{light,dark}.svg`**: Berkas SVG di `design/assets/campus-explorer-v3/` hanya berfungsi sebagai **referensi proporsi visual dan palet warna** untuk gaya pelat/sumbu/plinth, bukan gambar `<img>` statis yang dipasang langsung untuk setiap gedung.

---

## 4. Skala Tipografi Terukur (`/lokasi/{code}` — 1920px → Mobile)

Palet warna dan resolusi font (`Inter` di Figma vs `Plus Jakarta Sans` aktif di `portal.css` / `Manrope` di sistem desain) identik dengan [LOCATION_DIRECTORY_V3.md](LOCATION_DIRECTORY_V3.md#4-token-warna-terukur-light--dark) dan [Bagian 5](LOCATION_DIRECTORY_V3.md#5-skala-tipografi-terukur--resolusi-font).

| Peran Elemen | 1920px (Terukur Figma) | 1440px / 1366px (Terukur) | 768px (Terukur) | 390px / 360px / 320px (Terukur) | Rekomendasi CSS |
| --- | --- | --- | --- | --- | --- |
| Tautan kembali & kode | `12px / 600` (LH `14.5px`) | `11px / 600` | `12px / 600` | `11px / 600` | `0.8125rem`, `font-weight: 600`, target klik `min-height: 2.75rem` |
| H1 Nama gedung | `28px / 800` (LH `33.9px`) | `24px` / `20px` · `800` | `24px / 800` | `20px` / `20px` / `18px` · `700` | `clamp(1.25rem, 2.2vw, 1.75rem)`, `font-weight: 800`, `line-height: 1.2` |
| Deskripsi gedung | `13px / 400` (LH `15.7px`) | `12px / 400` | `13px / 400` | `11px / 400` | `0.875rem–0.9375rem`, `line-height: 1.55`, `max-width: 68ch` |
| Metrik ringkasan masthead | `17px / 700` + `12px / 400` | `15px / 600` + `11px / 400` | Inline `11px / 400` | Terintegrasi pada masthead | `font-variant-numeric: tabular-nums;` |
| H2 Subheader lantai & ruang | `17px / 700` (LH `20.6px`) | `14px / 700` | `16px / 700` | `14px / 700` | `clamp(1rem, 1.3vw, 1.125rem)`, `font-weight: 700` |
| H3 Label lantai | `20px / 700` (LH `24.2px`) | `16px / 700` | `16px / 700` | `14px / 700` | `clamp(0.9375rem, 1.4vw, 1.25rem)`, `font-weight: 700` |
| Nama ruang (`<strong>`) | `15px / 600` (LH `18.2px`) | `14px` / `13px` · `600` | `14px / 600` | `13px` / `13px` / `12px` · `600` | `clamp(0.875rem, 1vw, 0.9375rem)`, `font-weight: 600`, `line-height: 1.4` |
| Badge kode ruang (`<span>`) | `12px / 600` (LH `14.5px`) | `11px / 600` | `11px / 600` | `10px / 700` | `0.75rem`, `font-weight: 700`, `font-variant-numeric: tabular-nums;` |

---

## 5. Batas Interaksi, Privasi & Aksesibilitas

1. **Hanya data publik terverifikasi**: Hanya `building['code']`, `building['name']`, `building['description']`, `floor['label']`, `room['name']`, dan `room['code']`.
2. **Keamanan & Escaping**: Seluruh teks di-render memakai Blade `{{ }}` (HTML-escaped), termasuk `<title>`, breadcrumb, nama gedung, deskripsi, label lantai, dan nama/kode ruang — wajib lolos tes XSS pada `PortalLocationsTest::test_detail_only_displays_active_floors_and_public_rooms_and_escapes_text`.
3. **Privasi ketat**: Tidak boleh membocorkan `floorplan_path`, `photo_path`, kode node graf internal (`navigation_nodes.code`), rute `/api/v1/`, atau lantai/ruang nonaktif/tak terjangkau.
4. **Anchor Navigation murni HTML**: Tautan `#lantai-{n}` bekerja penuh tanpa JavaScript. Tidak ada query parameter tambahan, tidak ada tab yang menyembunyikan lantai lain, dan seluruh ruang tetap dapat dicari dengan `Ctrl+F` browser.
5. **Halaman Error (`unavailable.blade.php`)**: HTTP 404 (`Gedung tidak ditemukan`) dan HTTP 503 (`Informasi lokasi belum bisa dimuat`) tetap memakai shell `.location-edition` yang rapi, tenang, dengan CTA primer/sekunder `Kembali ke daftar gedung` (`route('portal.locations.index')`).
