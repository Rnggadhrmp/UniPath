# Spesifikasi State UI Lengkap — Campus Explorer V3

Dokumen ini mendefinisikan seluruh state antarmuka, pesan server, validasi, paginasi, error HTTP, dan state kontrol interaktif untuk modul lokasi (**`/lokasi`** dan **`/lokasi/{code}`**) pada tema **Light** dan **Dark**.

Acuan visual kanonik:
- **Location Directory (`/lokasi`) Complete UI States**: [`2095:38396`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-38396) (`1920 × 980`, Light + Dark, 0 overflow).
- **Building Detail (`/lokasi/{code}`) Complete UI States**: [`2095:38538`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2095-38538) (`1920 × 1040`, Light + Dark, 0 overflow).
- Referensi tambahan V3: [`2093:26904`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2093-26904) (Floor & Room States) dan [`2093:27026`](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=2093-27026) (Empty & Unavailable States).

Seluruh teks pesan & kondisi di bawah terverifikasi 100% cocok dengan `PortalController.php`, `index.blade.php`, `show.blade.php`, `unavailable.blade.php`, dan `PortalLocationsTest.php`.

---

## 1. State Halaman Direktori Lokasi (`GET /lokasi`)

| # | State | Kondisi Server / Blade | HTTP | Heading `#daftar-gedung` | Tampilan Visual & Pesan Wajib | Aksi Pemulihan |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | **Default (Berisi Data)** | `$term === ''`, `$buildings !== null`, `$buildings->isNotEmpty()`, `page === 1` | `200` | `Daftar gedung` | Grid 2×4 (desktop/tablet) atau daftar vertikal (mobile). **Tidak menampilkan** tombol `Hapus pencarian`. | Klik kartu gedung → `/lokasi/{code}`; ketik `q` → `Cari gedung`. |
| 2 | **Pencarian Aktif (`?q=...`)** | `$term !== ''`, `$buildings->isNotEmpty()` | `200` | `Hasil pencarian gedung` | Input `q` terisi nilai `{{ $term }}` dengan border fokus/aktif `--loc-brand`. Tombol `Hapus pencarian` (`x-portal.filter-reset`, `aria-label="Hapus pencarian"`) **tampil**. | Klik `Hapus pencarian` → `GET /lokasi`. |
| 3 | **Tidak Ada Gedung Cocok** | `$term !== ''`, `$buildings->isEmpty()`, `$buildings->onFirstPage()` | `200` | `Hasil pencarian gedung` | Panel kosong `campus-empty` di posisi grid (`bg: canvas`, `stroke: 1px line`, `radius: 8`, aksen label `amber`): `"Tidak ada gedung publik yang cocok. Coba nama atau kode lain."` | Klik `Hapus pencarian` (`route('portal.locations.index')`) atau ubah kata kunci. |
| 4 | **Halaman Di Luar Batas (`?page=99`)** | `$buildings->isEmpty()`, `! $buildings->onFirstPage()` | `200` | `Daftar gedung` / `Hasil pencarian gedung` | Panel kosong `campus-empty`: `"Tidak ada gedung di halaman ini."` Tombol `Hapus pencarian` **tampil** (syarat `! $buildings->onFirstPage()`). | Klik `Hapus pencarian` atau tombol `← Sebelumnya`. |
| 5 | **Belum Ada Gedung Publik** | `$term === ''`, `$buildings->isEmpty()`, `$buildings->onFirstPage()` | `200` | `Daftar gedung` | Panel kosong `campus-empty` (`bg: canvas`, `stroke: 1px line`, `radius: 7`): `"Belum ada gedung kampus yang tersedia untuk publik."` **Harus terbedakan dari HTTP 503.** | Tunggu publikasi Admin Web; tautan ke Asisten Kampus / Beranda tetap bekerja. |
| 6 | **Validasi Input `q` Invalid** | `$invalidSearch === true` (`!is_string($input)` mis. `?q[]=x` atau `mb_strlen($term) > 120`) | `422` | `Daftar gedung` | Input diberi `aria-invalid="true"` + `aria-describedby="pesan-pencarian"` dengan border `2px --loc-rose`. Pesan error di bawah form: `"Masukkan satu kata kunci berupa teks, maksimal 120 karakter."` Area hasil menampilkan: `"Perbaiki kata kunci atau gunakan Hapus pencarian untuk kembali ke daftar gedung."` Tombol `Hapus pencarian` **tampil**. | Perbaiki input atau klik `Hapus pencarian`. |
| 7 | **Parameter `page` Invalid** | `$invalidPage === true` (mis. `?page=0`, `?page=abc`, `?page[]=2`) | `422` | `Daftar gedung` / `Hasil pencarian gedung` | Pesan error `campus-input-error`: `"Nomor halaman harus berupa bilangan bulat minimal satu."` Area hasil menampilkan pesan `"Perbaiki kata kunci atau gunakan Hapus pencarian untuk kembali ke daftar gedung."` Tombol `Hapus pencarian` **tampil**. | Klik `Hapus pencarian`. |
| 8 | **Gangguan Layanan / DB** | `$buildings === null` (catch `QueryException`, bukan validasi) | `503` | `Daftar gedung` / `Hasil pencarian gedung` | Panel error tenang (`bg: roseBg`, `stroke: 1px roseLine`, teks `rose`): `"Direktori belum bisa dimuat. Silakan coba lagi nanti."` **Dilarang** menampilkan `"Belum ada gedung"` atau teks `SQLSTATE`. | Muat ulang halaman atau kembali ke Beranda. |

### State Paginasi (`simplePaginate(8)`)

Komponen `portal/public-pagination.blade.php` hanya tampil jika `$paginator?->hasPages()` bernilai `true`. Parameter `q` otomatis dipertahankan melalui `$buildings->appends(['q' => $term])`.

| Kondisi Halaman | Tautan `← Sebelumnya` | Indikator Tengah | Tautan `Berikutnya →` | Tombol `Hapus pencarian` |
| --- | --- | --- | --- | --- |
| **1 halaman saja (`<= 8` item)** | Tidak dirender (nav paginasi disembunyikan) | Tidak dirender | Tidak dirender | Tidak tampil (jika `q` kosong) |
| **Halaman 1 (Awal, ada hal. 2)** | Tidak aktif / disembunyikan sesuai `previousPageUrl()` (jika divisualisasikan nonaktif: `bg: surfaceSoft`, `stroke: line`, `color: ink3`) | `Halaman 1` | Aktif (`rel="next"`, `bg: surface`, `stroke: lineStrong`, `color: ink`) | Tidak tampil (jika `q` kosong) |
| **Halaman Tengah (mis. Hal. 2 dari 3)** | Aktif (`rel="prev"`, `bg: surface`, `stroke: lineStrong`, `color: ink`) | `Halaman 2` | Aktif (`rel="next"`) | **Tampil** (`! $buildings->onFirstPage()`) |
| **Halaman Terakhir** | Aktif (`rel="prev"`) | `Halaman N` | Tidak aktif / disembunyikan sesuai `nextPageUrl()` | **Tampil** (`! $buildings->onFirstPage()`) |

---

## 2. State Halaman Detail Gedung (`GET /lokasi/{code}`)

| # | State | Kondisi Server / Blade | HTTP | View Blade | Tampilan Visual & Pesan Wajib |
| --- | --- | --- | --- | --- | --- |
| 1 | **Default (Multi-Lantai & Ruang Variatif)** | `$building` ada, `$floors->isNotEmpty()`, tiap lantai punya 1..N ruang | `200` | `portal.locations.show` | Masthead penuh + Left Spine (penampang lantai data-driven + tautan jangkar `#lantai-1..N` + Android handoff) + Right Pane (seluruh kartu lantai vertikal, grid ruang 2 kolom desktop / 1 kolom mobile). |
| 2 | **Tanpa Deskripsi Opsional** | `! filled($building['description'])` | `200` | `portal.locations.show` | Paragraf `.event-description` **tidak dirender**. Masthead menyesuaikan tinggi secara rapat tanpa ruang kosong canggung. |
| 3 | **Nama Gedung / Ruang Sangat Panjang** | Panjang teks > 50 karakter atau kode > 10 karakter | `200` | `portal.locations.show` | Teks melipat vertikal secara alami (`overflow-wrap: anywhere`), badge kode ruang tetap utuh tidak terpotong, tinggi baris bertambah otomatis tanpa overlap. |
| 4 | **Gedung Tanpa Lantai Publik** | `$floors->isEmpty()` | `200` | `portal.locations.show` | Jangan merender ilustrasi 3 lantai! Sembunyikan bar jangkar; tampilkan pesan kosong: `"Belum ada informasi lantai yang tersedia untuk publik."` Panel Android tetap ditampilkan. |
| 5 | **Lantai Tanpa Ruang Publik** | `$floors->isNotEmpty()`, tetapi salah satu `$floor['rooms']->isEmpty()` (mis. lantai aktif tanpa koneksi graf terjangkau) | `200` | `portal.locations.show` | Kartu lantai tetap tampil dengan `<h3>{{ $floor['label'] }}</h3>` dan indikator `0 ruang`; isi kartu menampilkan `"Belum ada informasi ruang yang tersedia untuk publik di lantai ini."` Chip jangkar lantai tersebut tetap bekerja dan bergaya redup (`ink3`). |
| 6 | **Gedung Tidak Ditemukan / Draft / Arsip `SIM-*` / Kode Invalid** | Regex kode gagal (`/\A[A-Z0-9]+(?:-[A-Z0-9]+)*\z/` atau `> 30` char) atau query `publicNavigationReady()` null | `404` | `portal.locations.unavailable` | Shell `.location-edition` menampilkan eyebrow `Lokasi kampus`, H1 `"Gedung tidak ditemukan"`, intro `"Periksa tautan atau lihat daftar gedung yang tersedia untuk publik."`, CTA primer `"Kembali ke daftar gedung"` (`route('portal.locations.index')`). |
| 7 | **Gangguan Layanan / DB** | Catch `QueryException` → `serviceUnavailable = true` | `503` | `portal.locations.unavailable` | Panel error tenang (`roseBg`/`roseLine`/`rose`): H1 `"Informasi lokasi belum bisa dimuat"`, intro `"Silakan coba lagi nanti."`, CTA sekunder `"Kembali ke daftar gedung"`. Tanpa jejak `SQLSTATE`. |

---

## 3. Matriks State Kontrol Interaktif (Light & Dark)

Acuan token state dari `2095:38396` (Baris 2 kanan) dan `2095:38538` (Baris 2 bawah).

| Kontrol | Default | Hover | Keyboard `:focus-visible` | Active / Pressed | Disabled / Kosong |
| --- | --- | --- | --- | --- | --- |
| **Tombol Primer (`Cari gedung`)** | Light: `bg #4338CA`, `text #FFFFFF`<br>Dark: `bg #7C74F2`, `text #FFFFFF` | Light: `bg #3730A3`<br>Dark: `bg #6860E8` | `outline: 3px solid` (`#1E1B4B` Light / `#E0E7FF` Dark atau `var(--loc-brand)`), `outline-offset: 3px` | Opacity `0.94`, tanpa transform meloncat | `bg: surfaceSoft`, `border: 1px line`, `color: ink3` |
| **Input Pencarian (`#pencarian-gedung`)** | `bg: canvas`, `border: 1.3px lineStrong`, `color: ink` | `border-color: brandLine` | `border-color: brand`, `outline: 3px solid var(--loc-brand)`, `outline-offset: 2px` | — | **Error 422 (`[aria-invalid="true"]`)**: `border: 2px solid var(--loc-rose)` |
| **Tombol Reset (`Hapus pencarian`)** | `bg: surfaceSoft`, `border: 1px lineStrong`, `color: ink2` | `bg: brandTint`, `border-color: brandLine`, `color: brandText` | `outline: 3px solid var(--loc-brand)`, `outline-offset: 3px` | — | Tidak dirender pada state awal halaman 1 |
| **Kartu Gedung (`<a href="/lokasi/{code}">`)** | `bg: surface`, `border: 1px line`, `radius: 10px` | `border-color: brandLine`, `bg: brandTint` tipis atau garis atas/tepi aksen, judul bergaris bawah tipis (tanpa animasi loncat/scale berlebihan) | `outline: 3px solid var(--loc-brand)`, `outline-offset: 3px` | — | — |
| **Tautan Jangkar Lantai (`#lantai-{n}`)** | `bg: surfaceSoft`, `border: 1px lineStrong`, `color: ink` *(seluruh lantai setara; tidak ada state filter terpilih palsu)* | `bg: brandTint`, `border-color: brandLine`, `color: brandText` | `outline: 3px solid var(--loc-brand)`, `outline-offset: 2px` | — | Lantai `0 ruang`: `bg: surfaceSoft`, `border: 1px line`, `color: ink3` (tetap bisa diklik menuju bagian lantai kosong) |
| **Tautan Paginasi (`Sebelumnya` / `Berikutnya`)** | `bg: surface`, `border: 1px lineStrong`, `color: ink` | `bg: brandTint`, `border-color: brandLine`, `color: brandText` | `outline: 3px solid var(--loc-brand)`, `outline-offset: 3px` | — | Tidak dirender oleh `public-pagination.blade.php` bila URL tidak ada |

### Aturan Motion & Kontras
- **Kontras**: Seluruh teks utama dan sekunder pada Light Mode (`#F8F7F4` / `#FFFFFF`) maupun Dark Mode (`#15121F` / `#1E1A2E`) wajib memenuhi minimal **WCAG 2.2 AA (`4.5:1` teks normal, `3:1` teks besar & batas kontrol)**. Pada Fase 5, audit secara khusus kontras `--loc-ink-3` (`#746D8A` di Light dan `#9D96BA` di Dark) serta `--loc-amber` (`#9A5B06` di `#FDF6E9`); gelapkan 1 tingkat bila pengukuran browser jatuh di bawah `4.5:1`.
- **Gerakan (`prefers-reduced-motion`)**: Transisi warna/border dibatasi `120ms–160ms ease-out`, dan `scroll-behavior: smooth` pada anchor `#lantai-{n}` wajib dimatikan (`scroll-behavior: auto`) di dalam `@media (prefers-reduced-motion: reduce)`.
