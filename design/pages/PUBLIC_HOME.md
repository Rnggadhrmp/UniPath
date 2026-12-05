# Beranda Publik

Mengantar tamu ke layanan kampus, agenda, direktori, dan panduan Android.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Beranda Publik](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-6067) (1280 × 3512.39) · [Beranda Publik · Gelap · 5-6067](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-162) (1280 × 3512.39) · [Beranda Publik Gelap](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-8364) (1280 × 3418.39) · [Beranda Publik · Terang · 5-8364](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-2694) (1280 × 3418.39).

Render diperiksa [5:6067](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-6067) · [24:162](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-162) · [5:8364](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-8364) · [26:28280](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-28280) · [26:35448](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-35448) · [26:42616](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-42616) · [26:42981](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-42981) · [26:13944](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-13944) · [26:21112](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-21112) · [26:24696](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-24696). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Hero dengan ilustrasi denah → Layanan → Agenda → Direktori gedung → Android → footer empat kolom.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:6067 | Hero ed · 5:6069 | 1280 × 592 | 0, 64 | V, gap 0, padding 80/0/73/0, NO_WRAP | GRADIENT_LINEAR · stroke #eceaf2 campuran px |
| 5:6067 | Container · 5:6132 | 1200 × 2422.39 | 40, 656 | V, gap 0, padding 0/40/0/40, NO_WRAP | — |
| 5:6067 | Footer · 5:6348 | 1280 × 322.01 | 0, 3190.39 | V, gap 0, padding 61/0/28/0, NO_WRAP | #ffffff · stroke #e2dfea campuran px |
| 5:6067 | Header · 5:6395 | 1280 × 64 | 0, 0 | Posisi kanvas | #ffffff@0.94 · stroke #eceaf2 campuran px · 1 efek |
| 24:162 | Hero ed · 24:164 | 1280 × 592 | 0, 64 | V, gap 0, padding 80/0/73/0, NO_WRAP | GRADIENT_LINEAR · stroke #47405f campuran px |
| 24:162 | Container · 24:227 | 1200 × 2422.39 | 40, 656 | V, gap 0, padding 0/40/0/40, NO_WRAP | — |
| 24:162 | Footer · 24:443 | 1280 × 322.01 | 0, 3190.39 | V, gap 0, padding 61/0/28/0, NO_WRAP | #211d32 · stroke #47405f campuran px |
| 24:162 | Header · 24:490 | 1280 × 64 | 0, 0 | Posisi kanvas | #211d32@0.94 · stroke #47405f campuran px · 1 efek |
| 5:8364 | Hero ed · 5:8366 | 1280 × 592 | 0, 72 | V, gap 0, padding 80/0/73/0, NO_WRAP | GRADIENT_LINEAR · stroke #2c2748 campuran px |
| 5:8364 | Container · 5:8429 | 1200 × 2424.39 | 40, 664 | V, gap 0, padding 0/40/0/40, NO_WRAP | — |
| 5:8364 | Footer · 5:8645 | 1280 × 330.01 | 0, 3088.39 | V, gap 0, padding 65/0/28/0, NO_WRAP | #1d1930 · stroke #2c2748 campuran px |
| 5:8364 | Header · 5:8692 | 1280 × 72 | 0, 0 | Posisi kanvas | #1d1930@0.92 · stroke #2c2748 campuran px · 1 efek |
| 24:2694 | Hero ed · 24:2696 | 1280 × 592 | 0, 72 | V, gap 0, padding 80/0/73/0, NO_WRAP | GRADIENT_LINEAR · stroke #dcd8e6 campuran px |
| 24:2694 | Container · 24:2759 | 1200 × 2424.39 | 40, 664 | V, gap 0, padding 0/40/0/40, NO_WRAP | — |
| 24:2694 | Footer · 24:2975 | 1280 × 330.01 | 0, 3088.39 | V, gap 0, padding 65/0/28/0, NO_WRAP | #f8f7f4 · stroke #dcd8e6 campuran px |
| 24:2694 | Header · 24:3022 | 1280 × 72 | 0, 0 | Posisi kanvas | #f8f7f4@0.92 · stroke #dcd8e6 campuran px · 1 efek |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| Hero ed → Latar UniPath / atrium · 57:322 | 230 × 143.75 | Posisi kanvas | — | Vector 179.69 × 86.25 · Vector 179.69 × 86.25 · Vector 179.69 × 86.25 · Vector 122.19 × 59.3 · Vector 64.69 × 64.69 |
| Hero ed → Decoration / Architectural Wayfinding · 31:322 | 730 × 592 | Posisi kanvas | — | Decoration / Wayfinding Route 730 × 592 · Decoration / Geometric Accent 152 × 92 |
| Hero ed → Container · 5:6070 | 1200 × 439 | Posisi kanvas | — | Container 480 × 426.09 · Hero preview 576 × 439 |
| Container → Ed section · 5:6133 | 1120 × 674.47 | V, gap 32, padding 88/0/0/0, NO_WRAP | — | Latar UniPath / modul 130 × 81.25 · Ed head 1120 × 83.19 · Svc ed 1120 × 471.28 |
| Container → Ed section · 5:6185 | 1120 × 516.19 | V, gap 32, padding 88/0/0/0, NO_WRAP | GRADIENT_LINEAR | Latar UniPath / lintasan 130 × 81.25 · Ed head 1120 × 83.19 · Agenda ed 1120 × 313 |
| Container → Ed section · 5:6234 | 1120 × 598.98 | V, gap 32, padding 88/0/0/0, NO_WRAP | — | Latar UniPath / teras 130 × 81.25 · Ed head 1120 × 83.19 · Dir ed 1120 × 395.8 |
| Container → Ed section · 5:6304 | 1120 × 632.75 | V, gap 0, padding 88/0/0/0, NO_WRAP | GRADIENT_LINEAR | Latar UniPath / orbit 158 × 98.75 · Droid ed 1120 × 544.75 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Kampus Anda, terpetakan dalam satu platform. | 5:6074 | Manrope / Bold | 40 / 48 px | -1 % | campuran |
| Temukan yang Anda butuhkan | 5:6137 | campuran / campuran | 28 / 32.2 px | -0.62 px | #282044 |
| Lokasi Kampus | 5:6144 | Manrope / Bold | 24 / 29 px | -1 % | #ffffff |
| Agenda kampus terbaru | 5:6189 | campuran / campuran | 28 / 32.2 px | -0.62 px | #282044 |
| 12 | 5:6194 | campuran / campuran | 32 / 32 px | -0.96 px | #282044 |
| Seminar Teknologi Rekayasa Kebencanaan (contoh) | 5:6197 | campuran / campuran | 16 / 19.2 px | -0.19 px | #282044 |
| 18 | 5:6208 | campuran / campuran | 32 / 32 px | -0.96 px | #282044 |
| Pengenalan Laboratorium Teknik Elektro (contoh) | 5:6211 | campuran / campuran | 16 / 19.2 px | -0.19 px | #282044 |
| 24 | 5:6222 | campuran / campuran | 32 / 32 px | -0.96 px | #282044 |
| Workshop Pemrograman Dasar (contoh) | 5:6225 | campuran / campuran | 16 / 19.2 px | -0.19 px | #282044 |
| Direktori gedung | 5:6238 | campuran / campuran | 28 / 32.2 px | -0.62 px | #282044 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Beranda Publik | Beranda Publik · Gelap · 5-6067 | Beranda Publik Gelap | Beranda Publik · Terang · 5-8364 |
| --- | --- | --- | --- | --- |
| 1920 × 1080 | [26:28280](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-28280) · 1280 × 3512.39 · kepala 64 | [26:31864](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-31864) · 1280 × 3512.39 · kepala 64 | [26:30684](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-30684) · 1280 × 3418.39 · kepala 72 | [26:34268](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-34268) · 1280 × 3418.39 · kepala 72 |
| 1366 × 768 | [26:35448](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-35448) · 1280 × 3512.39 · kepala 64 | [26:39032](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-39032) · 1280 × 3512.39 · kepala 64 | [26:37852](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-37852) · 1280 × 3418.39 · kepala 72 | [26:41436](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-41436) · 1280 × 3418.39 · kepala 72 |
| 768 × 1024 | [26:42616](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-42616) · 736 × 5188.75 · kepala 117 | [26:3557](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-3557) · 736 × 5188.75 · kepala 117 | [26:2401](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-2401) · 736 × 5182.75 · kepala 104 | [26:5985](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-5985) · 736 × 5182.75 · kepala 104 |
| 390 × 844 | [26:42981](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-42981) · 358 × 6100.49 · kepala 165 | [26:10360](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-10360) · 358 × 6100.49 · kepala 165 | [26:9204](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-9204) · 358 × 6102.49 · kepala 152 | [26:12788](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-12788) · 358 × 6102.49 · kepala 152 |
| 360 × 844 | [26:13944](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-13944) · 328 × 6195.56 · kepala 209 | [26:17528](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-17528) · 328 × 6195.56 · kepala 209 | [26:16372](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-16372) · 328 × 6245.56 · kepala 244 | [26:19956](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-19956) · 328 × 6245.56 · kepala 244 |
| 320 × 844 | [26:21112](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-21112) · 288 × 6421.07 · kepala 257 | [26:24696](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-24696) · 288 × 6421.07 · kepala 257 | [26:23540](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-23540) · 288 × 6485.25 · kepala 244 | [26:27124](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-27124) · 288 × 6485.25 · kepala 244 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | Hero ed | Latar UniPath / atrium (1046, 4) 230 × 143.75 · Decoration / Architectural Wayfinding (550, 0) 730 × 592 · Container (40, 80) 1200 × 439 |
| 1920 | Container | Ed section (40, 0) 1120 × 674.47 · Ed section (40, 674.47) 1120 × 516.19 · Ed section (40, 1190.66) 1120 × 598.98 · Ed section (40, 1789.64) 1120 × 632.75 |
| 1920 | Footer | Container (40, 61) 1200 × 233.01 |
| 1920 | Header | Container (40, 13.5) 1200 × 36 |
| 768 | Hero ed | Latar UniPath / atrium (525.92, 4) 206.08 × 128.8 · Decoration / Campus Identity (568, 4) 160 × 56 · Container (0, 0) 736 × 920.8 |
| 768 | Container | Ed section (0, 0) 736 × 776.84 · Ed section (0, 792.84) 736 × 894.34 · Ed section (0, 1703.19) 736 × 1179.39 · Ed section (0, 2898.58) 736 × 845.38 |
| 768 | Footer | Container (0, 0) 736 × 359.01 |
| 768 | Header | Container (0, 0) 736 × 117 |
| 390 | Hero ed | Latar UniPath / atrium (271.66, 4) 82.34 × 51.46 · Decoration / Campus Identity (238, 358) 112 × 48 · Container (0, 0) 358 × 957.68 |
| 390 | Container | Ed section (0, 0) 358 × 779.84 · Ed section (0, 795.84) 358 × 938.34 · Ed section (0, 1750.19) 358 × 1179.39 · Ed section (0, 2945.58) 358 × 1314.36 |
| 390 | Footer | Container (0, 0) 358 × 669.88 |
| 390 | Header | Container (0, 0) 358 × 165 |
| 320 | Hero ed | Latar UniPath / atrium (217.76, 4) 66.24 × 41.4 · Decoration / Campus Identity (168, 406) 112 × 48 · Container (0, 0) 288 × 1041.76 |
| 320 | Container | Ed section (0, 0) 288 × 889 · Ed section (0, 905) 288 × 962.34 · Ed section (0, 1883.34) 288 × 1168.61 · Ed section (0, 3067.95) 288 × 1314.36 |
| 320 | Footer | Container (0, 0) 288 × 692 |
| 320 | Header | Container (0, 0) 288 × 257 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:6067 | 1280 × 3512.39 | FIXED / FIXED | MIN / MIN | Latar UniPath / atrium · 57:322 · 230 × 143.75 · opacity 0.61 • Decoration / Architectural Wayfinding · 31:322 · 730 × 592 • Decoration / Wayfinding Route · 31:323 · 730 × 592 • Decoration / Geometric Accent · 31:334 · 152 × 92 • Latar UniPath / modul · 57:331 · 130 × 81.25 · opacity 0.48 • Latar UniPath / lintasan · 57:336 · 130 × 81.25 · opacity 0.48 • Latar UniPath / teras · 57:340 · 130 × 81.25 · opacity 0.48 • Latar UniPath / orbit · 57:345 · 158 × 98.75 · opacity 0.48 |
| 5:8364 | 1280 × 3418.39 | FIXED / FIXED | MIN / MIN | Latar UniPath / atrium · 57:440 · 230 × 143.75 · opacity 0.61 • Decoration / Architectural Wayfinding · 31:337 · 730 × 592 • Decoration / Wayfinding Route · 31:338 · 730 × 592 • Decoration / Geometric Accent · 31:349 · 152 × 92 • Latar UniPath / modul · 57:449 · 130 × 81.25 · opacity 0.48 • Latar UniPath / lintasan · 57:454 · 130 × 81.25 · opacity 0.48 • Latar UniPath / teras · 57:458 · 130 × 81.25 · opacity 0.48 • Latar UniPath / orbit · 57:463 · 158 × 98.75 · opacity 0.48 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Gunakan acara terpublikasi, tautan direktori, dan akses mahasiswa berbasis sesi. Denah hero dan perangkat merupakan ilustrasi. Pertahankan label simulasi. Preview gedung dan tautan detail acara memerlukan data tambahan di kontrak Beranda.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.

## Komposisi Beranda

Susun alur dari header ke hero dua kolom, layanan asimetris, agenda editorial, direktori tiga kolom, promosi Android, lalu footer. Pertahankan fokus awal pada proposisi kampus dan aksi masuk atau lokasi. Ukuran di bawah dibaca dari layer induk terang, kecuali bila tema atau viewport disebutkan.

### Hero

- `5:6069` berukuran 1280 × 592. Container `5:6070` berukuran 1200 × 439 pada x=40/y=80 relatif ke hero. Blok teks `5:6071` 480 × 426,09 pada x=40/y=6,45. Preview `5:6098` 576 × 439 pada x=584/y=0. Selisih antara akhir blok teks dan awal preview 64 px.
- Awali dengan “PORTAL LAYANAN KAMPUS FT UNP” 12 px/14,4 px dengan tracking 1,2 px. H1 “Kampus Anda, terpetakan dalam satu platform.” adalah satu layer dengan tiga rentang. Manrope 700, 40/48 px dan tracking −1% di induk, 32/38 px dan tracking −1% pada 320 px. Teks biasa `#282044` dan “terpetakan” `#4338CA` pada terang. Gelap asli memakai `#EDEBF5` dan aksen `#8B85F5`. Sibling gelap turunan terlihat memakai aksen hangat. Utamakan pasangan tema yang dipilih secara eksplisit dalam satu slice.
- Deskripsi menerangkan pencarian gedung/ruang, agenda, peminjaman ruang, dan pelaporan fasilitas. Kontainer judul dan deskripsi punya gap 20 px. Tombol utama “Masuk sebagai Mahasiswa” 243 × 44 dengan panah dan isi `#4338CA` atau `#6F68E6`. “Jelajahi Lokasi” 137,17 × 44 pada terang. Radius keduanya 8. Ketika sesi mahasiswa aktif, gunakan aksi menuju akun yang berfungsi.
- Tiga metadata “Gedung kampus / Data simulasi”, “Layanan terpadu / Satu akun mahasiswa”, dan “Navigasi gedung / Melalui aplikasi Android” berada sesudah garis pembatas. Auto Layout horizontal gap 32 px dan inset atas 25 px, pada 320 px ketiganya vertikal dengan jarak 73 px antartitik awal. Jangan mengubah metadata menjadi hitungan tanpa data.
- Stage `5:6099` memakai radius 12, inset 25 dan panel denah `526 × 300` radius 10. Judul preview “Gedung A, Lantai 2”, chip “Ilustrasi”, asal, tujuan, dan jalur bertitik adalah bagian demonstrasi. Durasi dan jam contoh di catatan bawah dikeluarkan dari konten faktual. Bayangan terang terukur y=1 blur 2 alpha 0,04 dan y=20 blur 44 spread −28 alpha 0,22. Gelap asli memakai stage `#1D1930` dan satu bayangan hitam alpha 0,60.
- Jalur arsitektural `31:322` 730 × 592 di x=550 mengitari preview. Atrium `57:322` berada di kanan atas, dengan bidang isometrik bertumpuk, lingkaran, dan titik akhir. Pada tablet/ponsel, ornamen identitas yang lebih kecil menggantikan jalur besar. Aset preview tetap sesudah teks saat menumpuk.

### Layanan

Kepala “LAYANAN / Temukan yang Anda butuhkan” dan keterangan singkat di sisi kanan. Bagian `5:6133` memiliki inset atas 88 dan gap kepala-ke-konten 32. Grid `5:6140` 1120 px: kartu “Lokasi Kampus” 644 × 340, radius 16, plum `#282044`, kolom kedua x=660 dengan tiga baris 460 px (tinggi 162/162/115,28, gap 16). Baris permukaan putih radius 12, padding 25, gap ikon ke teks 16, ikon berwarna sesuai layanan dan chevron kanan. Tiga labelnya “Cari Ruang”, “Lapor Fasilitas”, dan “Barang Hilang & Ditemukan”. Gunakan layanan yang benar-benar ada dan tandai akses mahasiswa sesuai sesi. Kartu lokasi memiliki label penggunaan, judul, deskripsi dan CTA direktori. Pada 320 px, kartu unggulan 288 × 237 diikuti ketiga kartu 288 × 129 dengan gap 16.

### Agenda

“AGENDA / Agenda kampus terbaru” dan “Lihat semua agenda” di kepala. Layer `5:6191` 1120 × 313 dengan tiga baris setinggi 104 dan divider. Tanggal di kiri dengan angka besar dan bulan ringkas, judul/deskripsi di area utama, jam WIB dan lokasi di kanan, badge paling kanan. Baris 320 px pada frame terang menjadi 288 × 260,78 dengan gap 16 dan metadata disusun turun. Pakai maksimum empat acara yang disediakan Laravel. Tanpa proyeksi deskripsi atau ID pada Beranda, kecocokan visual dapat memakai kategori/lokasi yang tersedia dan tautan tingkat bagian. Keadaan kosong/503 dari sumber dapat mempertahankan kepala dan divider tanpa menghasilkan baris contoh.

### Direktori gedung

“LOKASI / Direktori gedung” dengan CTA “Buka direktori”. Grid `5:6240` 1120 × 395,80. Kolom `373,33 / 373,33 / 373,34` dan garis vertikal. Urutan kartu ialah ilustrasi fasad, kode/nama gedung, peran gedung, deskripsi, chip metadata, lalu “Lihat detail”. Tiga ilustrasi terlihat sebagai fasad ungu datar, atap biru, dan auditorium lengkung di permukaan krem. Di 320 px ada tiga baris lebar 288 px, gap 16. Dataset publik gedung belum disediakan oleh controller Beranda. Gunakan CTA direktori sampai proyeksi terotorisasi tersedia. Jangan menjadikan deskripsi, nama, jumlah lantai atau fungsi gedung contoh sebagai catatan kampus.

### Promosi Android

`5:6305` berukuran 1120 × 544,75 dengan radius 16 dan Deep Plum `#282044`. Blok teks 514,91 × 424,75 di x=60/y=60. Blok dua perangkat 429,09 × 400 di x=630,91/y=72,38. Judul “Navigasi dalam gedung, langsung di ponsel Anda.” diikuti deskripsi dan grid fitur “Denah 2D per lantai”, “Panduan rute”, “Titik kontrol QR” dan “Klaim barang hilang”. CTA putih dengan ikon unduh berada di bawah. Tanpa tujuan unduh resmi, gunakan panduan Android yang jujur. Perangkat kiri menjadi pengantar lantai, perangkat kanan menampilkan preview rute bertitik. Keduanya ilustratif. Motif orbit berada di kanan bawah bagian. Gelap asli `5:8602` memakai `#1D1930` dengan tinggi 546,75. Pada 320 px, perangkat turun sesudah teks, grupnya 288 × 756 di y=558,36. Hindari mengunci tinggi jika teks bertambah.

### Footer dan reflow

Di induk terang, brand/deskripsi, Layanan, Informasi, Kontak memiliki lebar 397,63 / 180,73 / 180,75 / 216,89 px dengan gap 48. Divider memisahkan baris hak cipta/tautan legal, 40 px sesudah grid. Tema gelap asli memakai gap 40 dan kolom 400/200/200/200 px. Grid pada 320 px tersusun vertikal, tinggi baris bawah 50 px. Aktifkan hanya tautan yang punya tujuan. Rangka ponsel memotong tampilan sebelum seluruh isi hero/footer terlihat. Implementasi harus menyediakan scroll dokumen. Header terbungkus pada Figma 390/360/320. Laravel boleh mempertahankan menu disclosure dan fokus keyboard sambil mencocokkan kelompok, urutan, warna serta jarak visualnya.
