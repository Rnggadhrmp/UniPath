# Dashboard Mahasiswa

Menyajikan akun dan pintasan utama mahasiswa.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Dashboard Mahasiswa](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-6423) (1280 × 1331.92) · [Dashboard Mahasiswa · Gelap · 5-6423](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-535) (1280 × 1331.92) · [Dashboard Mahasiswa Gelap](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-8720) (1280 × 833.28) · [Dashboard Mahasiswa · Terang · 5-8720](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-3067) (1280 × 833.28).

Render diperiksa [5:6423](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-6423) · [5:8720](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-8720). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Ringkasan akun → daftar layanan dengan pencarian ruang sebagai unggulan → reservasi pribadi dan notifikasi terbaru → footer. Frame gelap asli memakai badan aplikasi dengan aktivitas terbaru.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:6423 | Container · 5:6425 | 1200 × 1087.92 | 40, 72 | V, gap 40, padding 48/40/64/40, NO_WRAP | — |
| 5:6423 | Footer · 5:6520 | 1280 × 172 | 0, 1159.92 | V, gap 0, padding 105/0/28/0, NO_WRAP | #ffffff · stroke #d5d6dc campuran px |
| 5:6423 | Header · 5:6525 | 1280 × 72 | 0, 0 | Posisi kanvas | #ffffff@0.86 · stroke #d5d6dc campuran px · 1 efek |
| 24:535 | Container · 24:537 | 1200 × 1087.92 | 40, 72 | V, gap 40, padding 48/40/64/40, NO_WRAP | — |
| 24:535 | Footer · 24:632 | 1280 × 172 | 0, 1159.92 | V, gap 0, padding 105/0/28/0, NO_WRAP | #211d32 · stroke #47405f campuran px |
| 24:535 | Header · 24:637 | 1280 × 72 | 0, 0 | Posisi kanvas | #211d32@0.86 · stroke #47405f campuran px · 1 efek |
| 5:8720 | App header · 5:8722 | 1280 × 64 | 0, 0 | Posisi kanvas | #1d1930 · stroke #2c2748 campuran px |
| 5:8720 | App body · 5:8740 | 1280 × 769.28 | 0, 64 | H, gap 0, padding 0/0/0/0, NO_WRAP | — |
| 24:3067 | App header · 24:3069 | 1280 × 64 | 0, 0 | Posisi kanvas | #f8f7f4 · stroke #dcd8e6 campuran px |
| 24:3067 | App body · 24:3088 | 1280 × 769.28 | 0, 64 | H, gap 0, padding 0/0/0/0, NO_WRAP | — |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| Container → Hm page head · 5:6426 | 1120 × 83.19 | Posisi kanvas | GRADIENT_LINEAR · stroke #e5e2ed campuran px | Latar UniPath / modul 116 × 72.5 · Decoration / Campus Identity 160 × 56 · Container 406 × 62.19 · Mahasiswa Teknik Informatika, angkatan 2023. Ada 2 336 × 23 · reservasi aktif dan 1 notifikasi belum dibaca. 280 × 23 |
| Container → LAYANAN CEPAT · 5:6432 | 1120 × 15 | Posisi kanvas | #8a86a0 | — |
| Container → Svc ed · 5:6433 | 1120 × 451.14 | Posisi kanvas | — | Svc main 644 × 340 · Svc row 460 × 162 · Svc row 460 × 162 · Svc row 460 × 95.14 |
| Container → Hm summary · 5:6476 | 1120 × 306.59 | H, gap 24, padding 0/0/0/0, WRAP | — | Card 639.33 × 265 · Card 456.67 × 306.59 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Selamat datang kembali, Rania. | 5:6429 | campuran / campuran | 28 / 32.2 px | -0.62 px | #282044 |
| Cari ruang kelas yang tersedia | 5:6437 | Manrope / Bold | 24 / 29 px | -1 % | #ffffff |
| Reservasi saya | 5:6479 | campuran / campuran | 16 / 19.2 px | -0.16 px | #282044 |
| 14 | 5:6485 | Manrope / Bold | 22 / 26 px | -1 % | #282044 |
| 16 | 5:6495 | Manrope / Bold | 22 / 26 px | -1 % | #282044 |
| UniPath | 5:6535 | campuran / campuran | 16 / 18.4 px | 0 px | #282044 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Dashboard Mahasiswa | Dashboard Mahasiswa · Gelap · 5-6423 | Dashboard Mahasiswa Gelap | Dashboard Mahasiswa · Terang · 5-8720 |
| --- | --- | --- | --- | --- |
| 1920 × 1080 | [26:28637](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-28637) · 1280 × 1331.92 · kepala 72 | [26:32221](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-32221) · 1280 × 1331.92 · kepala 72 | [26:31041](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-31041) · 1280 × 833.28 · kepala 64 | [26:34625](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-34625) · 1280 × 833.28 · kepala 64 |
| 1366 × 768 | [26:35805](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-35805) · 1280 × 1331.92 · kepala 72 | [26:39389](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-39389) · 1280 × 1331.92 · kepala 72 | [26:38209](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-38209) · 1280 × 833.28 · kepala 64 | [26:41793](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-41793) · 1280 × 833.28 · kepala 64 |
| 768 × 1024 | [26:338](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-338) · 736 × 1458.73 · kepala 104 | [26:3922](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-3922) · 736 × 1458.73 · kepala 104 | [26:2766](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-2766) · 736 × 1620.78 · kepala 56 | [26:6350](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-6350) · 736 × 1620.78 · kepala 56 |
| 390 × 844 | [26:7141](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-7141) · 358 × 1773.14 · kepala 152 | [26:10725](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-10725) · 358 × 1773.14 · kepala 152 | [26:9569](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-9569) · 358 × 1989 · kepala 56 | [26:13153](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-13153) · 358 × 1989 · kepala 56 |
| 360 × 844 | [26:14309](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-14309) · 328 × 1822.14 · kepala 152 | [26:17893](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-17893) · 328 × 1822.14 · kepala 152 | [26:16737](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-16737) · 328 × 2116 · kepala 56 | [26:20321](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-20321) · 328 × 2116 · kepala 56 |
| 320 × 844 | [26:21477](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-21477) · 288 × 2076.14 · kepala 196 | [26:25061](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-25061) · 288 × 2076.14 · kepala 196 | [26:23905](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-23905) · 288 × 2133 · kepala 56 | [26:27489](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-27489) · 288 × 2133 · kepala 56 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | Container | Hm page head (40, 48) 1120 × 83.19 · LAYANAN CEPAT (40, 171.19) 1120 × 15 · Svc ed (40, 226.19) 1120 × 451.14 · Hm summary (40, 717.33) 1120 × 306.59 |
| 1920 | Footer | Container (40, 105) 1200 × 39 |
| 1920 | Header | Container (40, 15.5) 1200 × 40 |
| 768 | Container | Hm page head (0, 0) 736 × 134 · LAYANAN CEPAT (0, 150) 736 × 14 · Svc ed (0, 180) 736 × 521.14 · Hm summary (0, 717.14) 736 × 587.59 |
| 768 | Footer | Container (0, 0) 736 × 18 |
| 768 | Header | Container (0, 0) 736 × 104 |
| 390 | Container | Hm page head (0, 0) 358 × 168 · LAYANAN CEPAT (0, 184) 358 × 14 · Svc ed (0, 214) 358 × 614.14 · Hm summary (0, 844.14) 358 × 693 |
| 390 | Footer | Container (0, 0) 358 × 52 |
| 390 | Header | Container (0, 0) 358 × 152 |
| 320 | Container | Hm page head (0, 0) 288 × 194 · LAYANAN CEPAT (0, 210) 288 × 14 · Svc ed (0, 240) 288 × 764.14 · Hm summary (0, 1020.14) 288 × 762 |
| 320 | Footer | Container (0, 0) 288 × 66 |
| 320 | Header | Container (0, 0) 288 × 196 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:6423 | 1280 × 1331.92 | FIXED / FIXED | MIN / MIN | Latar UniPath / modul · 57:350 · 116 × 72.5 · opacity 0.48 • Decoration / Campus Modules · 41:323 · 160 × 56 |
| 5:8720 | 1280 × 833.28 | FIXED / FIXED | MIN / MIN | Latar UniPath / modul · 57:355 · 116 × 72.5 · opacity 0.48 • Decoration / Campus Modules · 41:390 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

`/akun` memberi nama, program dan kelas. Jangan gunakan nama/angka contoh, menambah ringkasan reservasi atau notifikasi tanpa proyeksi terotorisasi, atau mengandalkan warna status saja.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
