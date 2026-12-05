# Pusat Notifikasi

Meninjau pemberitahuan pribadi dan status baca.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Pusat Notifikasi](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-7288) (1280 × 897.5) · [Pusat Notifikasi · Gelap · 5-7288](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-1512) (1280 × 897.5) · [Pusat Notifikasi Gelap](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-9253) (1280 × 803) · [Pusat Notifikasi · Terang · 5-9253](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-3676) (1280 × 803).

Render diperiksa [5:7288](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-7288) · [5:9253](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-9253). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Kepala dan tombol tandai semua → panel kategori kiri, daftar dikelompokkan di kanan → contoh kosong. Ada komposisi gelap asli dengan `Notif layout`.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:7288 | App header · 5:7290 | 1280 × 64 | 0, 0 | Posisi kanvas | #ffffff · stroke #d5d6dc campuran px |
| 5:7288 | App main · 5:7308 | 1280 × 833.5 | 0, 64 | V, gap 24, padding 32/40/48/40, NO_WRAP | — |
| 24:1512 | App header · 24:1514 | 1280 × 64 | 0, 0 | Posisi kanvas | #211d32 · stroke #47405f campuran px |
| 24:1512 | App main · 24:1533 | 1280 × 833.5 | 0, 64 | V, gap 24, padding 32/40/48/40, NO_WRAP | — |
| 5:9253 | Container · 5:9255 | 1200 × 731 | 40, 72 | V, gap 24, padding 40/40/88/40, NO_WRAP | — |
| 5:9253 | Header · 5:9354 | 1280 × 72 | 0, 0 | Posisi kanvas | #17142a@0.94 · stroke #2e2a48 campuran px · 1 efek |
| 24:3676 | Container · 24:3678 | 1200 × 731 | 40, 72 | V, gap 24, padding 40/40/88/40, NO_WRAP | — |
| 24:3676 | Header · 24:3777 | 1280 × 72 | 0, 0 | Posisi kanvas | #f8f7f4@0.94 · stroke #dcd8e6 campuran px · 1 efek |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| App main → Section head · 5:7309 | 1200 × 63 | H, gap 772.36, padding 0/0/0/0, NO_WRAP | GRADIENT_LINEAR | Latar UniPath / lintasan 72 × 45 · Decoration / Campus Identity 110 × 40 · Container 176.13 × 63 · Btn 249 × 44 |
| App main → Notif layout · 5:7317 | 1200 × 404.5 | Posisi kanvas | — | Card 916 × 404.5 · Card 260 × 242 |
| App main → Card · 5:7400 | 1200 × 238 | V, gap 0, padding 1/1/1/1, NO_WRAP | #ffffff · stroke #d5d6dc 1 px · r 16 · 2 efek | Empty state 1198 × 236 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Notifikasi Anda | 5:7312 | Manrope / ExtraBold | 24 / 29 px | -1 % | #282044 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Pusat Notifikasi | Pusat Notifikasi · Gelap · 5-7288 | Pusat Notifikasi Gelap | Pusat Notifikasi · Terang · 5-9253 |
| --- | --- | --- | --- | --- |
| 1920 × 1080 | [26:29518](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-29518) · 1280 × 897.5 · kepala 64 | [26:33102](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-33102) · 1280 × 897.5 · kepala 64 | [26:31586](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-31586) · 1280 × 803 · kepala 72 | [26:35170](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-35170) · 1280 × 803 · kepala 72 |
| 1366 × 768 | [26:36686](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-36686) · 1280 × 897.5 · kepala 64 | [26:40270](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-40270) · 1280 × 897.5 · kepala 64 | [26:38754](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-38754) · 1280 × 803 · kepala 72 | [26:42338](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-42338) · 1280 × 803 · kepala 72 |
| 768 × 1024 | [26:1267](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-1267) · 736 × 1414 · kepala 56 | [26:4851](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-4851) · 736 × 1414 · kepala 56 | [26:3343](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-3343) · 736 × 1291 · kepala 104 | [26:6927](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-6927) · 736 × 1291 · kepala 104 |
| 390 × 844 | [26:8070](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-8070) · 358 × 1621 · kepala 56 | [26:11654](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-11654) · 358 × 1621 · kepala 56 | [26:10146](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-10146) · 358 × 1476 · kepala 104 | [26:13730](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-13730) · 358 × 1476 · kepala 104 |
| 360 × 844 | [26:15238](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-15238) · 328 × 1621 · kepala 56 | [26:18822](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-18822) · 328 × 1621 · kepala 56 | [26:17314](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-17314) · 328 × 1495 · kepala 104 | [26:20898](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-20898) · 328 × 1495 · kepala 104 |
| 320 × 844 | [26:22406](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-22406) · 288 × 1678 · kepala 56 | [26:25990](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-25990) · 288 × 1678 · kepala 56 | [26:24482](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-24482) · 288 × 1575 · kepala 152 | [26:28066](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-28066) · 288 × 1575 · kepala 152 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | App header | Brand (40, 15.5) 120 × 35 · Spacer (167.42, 31.5) 944.58 × 0 · Avatar (1200, 11.5) 40 × 40 · Notifikasi (1136, 11.5) 40 × 40 · Theme Toggle — Pusat Notifikasi (1052, 15.5) 72 × 32 |
| 1920 | App main | Section head (40, 32) 1200 × 63 · Notif layout (40, 119) 1200 × 404.5 · Card (40, 547.5) 1200 × 238 |
| 768 | App header | Brand (0, 8) 120 × 35 · Spacer (167.42, 31.5) 944.58 × 0 · Avatar (568, 8) 40 × 40 · Notifikasi (616, 8) 40 × 40 · Theme Toggle — Pusat Notifikasi (664, 8) 72 × 32 |
| 768 | App main | Section head (0, 0) 736 × 88 · Notif layout (0, 104) 736 × 1042 · Card (0, 1162) 736 × 180 |
| 390 | App header | Brand (0, 8) 120 × 35 · Spacer (167.42, 31.5) 944.58 × 0 · Avatar (190, 8) 40 × 40 · Notifikasi (238, 8) 40 × 40 · Theme Toggle — Pusat Notifikasi (286, 8) 72 × 32 |
| 390 | App main | Section head (0, 0) 358 × 148 · Notif layout (0, 164) 358 × 1189 · Card (0, 1369) 358 × 180 |
| 320 | App header | Brand (0, 8) 120 × 35 · Spacer (167.42, 31.5) 944.58 × 0 · Avatar (120, 8) 40 × 40 · Notifikasi (168, 8) 40 × 40 · Theme Toggle — Pusat Notifikasi (216, 8) 72 × 32 |
| 320 | App main | Section head (0, 0) 288 × 148 · Notif layout (0, 164) 288 × 1226 · Card (0, 1406) 288 × 200 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:7288 | 1280 × 897.5 | FIXED / FIXED | MIN / MIN | Latar UniPath / lintasan · 57:411 · 72 × 45 · opacity 0.3 • Decoration / Directory Index · 41:357 · 110 × 40 |
| 5:9253 | 1280 × 803 | FIXED / FIXED | MIN / MIN | Latar UniPath / lintasan · 57:482 · 72 × 45 · opacity 0.3 • Decoration / Directory Index · 41:413 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Route yang ada menampilkan data pemilik, pagination berbasis cursor serta POST baca satu/semua. Kategori atau kelompok waktu perlu dukungan aktual. Empty state menggantikan daftar dan tidak muncul bersama hasil. Pertahankan teks belum dibaca.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
