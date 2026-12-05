# Barang Hilang dan Ditemukan

Mencari publikasi barang dan mengakses laporan atau klaim pribadi.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Barang Hilang dan Ditemukan](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-7084) (1280 × 1660) · [Barang Hilang dan Ditemukan · Gelap · 5-7084](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-1289) (1280 × 1660) · [Barang Hilang Gelap](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-9155) (1280 × 800) · [Barang Hilang · Terang · 5-9155](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-3561) (1280 × 800).

Render diperiksa [5:7084](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-7084) · [5:9155](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-9155). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Kepala dan CTA → tab → filter → grid tiga kartu → contoh kosong → contoh riwayat klaim/panduan Android → contoh detail. Komposisi gelap asli lebih ringkas dengan tiga tab dan pemberitahuan moderasi.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:7084 | App header · 5:7086 | 1280 × 64 | 0, 0 | Posisi kanvas | #ffffff · stroke #d5d6dc campuran px |
| 5:7084 | App main · 5:7107 | 1280 × 1596 | 0, 64 | V, gap 24, padding 32/40/48/40, NO_WRAP | — |
| 24:1289 | App header · 24:1291 | 1280 × 64 | 0, 0 | Posisi kanvas | #211d32 · stroke #47405f campuran px |
| 24:1289 | App main · 24:1313 | 1280 × 1596 | 0, 64 | V, gap 24, padding 32/40/48/40, NO_WRAP | — |
| 5:9155 | Container · 5:9157 | 1200 × 656.5 | 40, 72 | V, gap 24, padding 40/40/88/40, NO_WRAP | — |
| 5:9155 | Header · 5:9227 | 1280 × 72 | 0, 0 | Posisi kanvas | #17142a@0.94 · stroke #2e2a48 campuran px · 1 efek |
| 24:3561 | Container · 24:3563 | 1200 × 656.5 | 40, 72 | V, gap 24, padding 40/40/88/40, NO_WRAP | — |
| 24:3561 | Header · 24:3633 | 1280 × 72 | 0, 0 | Posisi kanvas | #f8f7f4@0.94 · stroke #dcd8e6 campuran px · 1 efek |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| App main → Container · 5:7108 | 1200 × 63 | Posisi kanvas | — | Container 348.47 × 63 · Btn 222 × 44 |
| App main → Lf tabs · 5:7116 | 1200 × 44 | H, gap 4, padding 0/0/1/0, NO_WRAP | stroke #d5d6dc campuran px | Button 155.89 × 44 · Button 125.97 × 44 · Button 178.42 × 44 · Button 125.67 × 44 |
| App main → Card · 5:7125 | 1200 × 121 | V, gap 0, padding 25/25/25/25, NO_WRAP | #ffffff · stroke #d5d6dc 1 px · r 16 · 2 efek | Container 1150 × 71 |
| App main → Item grid · 5:7153 | 1200 × 287 | H, gap 16, padding 0/0/0/0, WRAP | — | Card 389.33 × 287 · Card 389.33 × 287 · Card 389.34 × 287 |
| App main → Card · 5:7220 | 1200 × 206 | V, gap 12, padding 33/33/33/33, NO_WRAP | #ffffff · stroke #d5d6dc 1 px · r 16 · 2 efek | E ico 56 × 56 · Belum ada barang yang sesuai 213.72 × 21 · Coba ubah kata kunci atau kategori. Anda juga dapat membuat laporan barang hilang. 280 × 39 |
| App main → Two col · 5:7229 | 1200 × 221 | H, gap 24, padding 0/0/0/0, WRAP | — | Card 686 × 221 · Card 490 × 221 |
| App main → Card · 5:7258 | 1200 × 430 | V, gap 16, padding 25/25/25/25, NO_WRAP | #ffffff · stroke #d5d6dc 1 px · r 16 · 2 efek | Section head 1150 × 24 · Item detail 1150 × 340 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Lihat barang dan kirim laporan | 5:7111 | Manrope / ExtraBold | 24 / 29 px | -1 % | #282044 |
| Riwayat Klaim Anda | 5:7232 | Manrope / Bold | 18 / 24 px | 0 % | #282044 |
| Detail Barang | 5:7260 | Manrope / Bold | 18 / 24 px | 0 % | #282044 |
| Tumbler stainless warna hitam | 5:7266 | Manrope / ExtraBold | 24 / 29 px | -1 % | #282044 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Barang Hilang dan Ditemukan | Barang Hilang dan Ditemukan · Gelap · 5-7084 | Barang Hilang Gelap | Barang Hilang · Terang · 5-9155 |
| --- | --- | --- | --- | --- |
| 1920 × 1080 | [26:29311](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-29311) · 1280 × 1660 · kepala 64 | [26:32895](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-32895) · 1280 × 1660 · kepala 64 | [26:31487](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-31487) · 1280 × 800 · kepala 72 | [26:35071](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-35071) · 1280 × 800 · kepala 72 |
| 1366 × 768 | [26:36479](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-36479) · 1280 × 1660 · kepala 64 | [26:40063](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-40063) · 1280 × 1660 · kepala 64 | [26:38655](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-38655) · 1280 × 800 · kepala 72 | [26:42239](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-42239) · 1280 × 800 · kepala 72 |
| 768 × 1024 | [26:1052](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-1052) · 736 × 3238.16 · kepala 104 | [26:4636](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-4636) · 736 × 3238.16 · kepala 104 | [26:3236](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-3236) · 736 × 1403.25 · kepala 104 | [26:6820](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-6820) · 736 × 1403.25 · kepala 104 |
| 390 × 844 | [26:7855](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-7855) · 358 × 3353.03 · kepala 104 | [26:11439](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-11439) · 358 × 3353.03 · kepala 104 | [26:10039](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-10039) · 358 × 1479.75 · kepala 152 | [26:13623](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-13623) · 358 × 1479.75 · kepala 152 |
| 360 × 844 | [26:15023](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-15023) · 328 × 3353.93 · kepala 104 | [26:18607](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-18607) · 328 × 3353.93 · kepala 104 | [26:17207](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-17207) · 328 × 1442.32 · kepala 152 | [26:20791](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-20791) · 328 × 1442.32 · kepala 152 |
| 320 × 844 | [26:22191](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-22191) · 288 × 3514.12 · kepala 152 | [26:25775](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-25775) · 288 × 3514.12 · kepala 152 | [26:24375](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-24375) · 288 × 1530.41 · kepala 152 | [26:27959](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-27959) · 288 × 1530.41 · kepala 152 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | App header | Brand (40, 15.5) 120 × 35 · Nav links (191.42, 14) 323.08 × 35 · Spacer (538.5, 31.5) 637.5 × 0 · Avatar (1200, 11.5) 40 × 40 · Theme Toggle — Barang Hilang dan Ditemukan (1116, 15.5) 72 × 32 |
| 1920 | App main | Container (40, 32) 1200 × 63 · Lf tabs (40, 119) 1200 × 44 · Card (40, 187) 1200 × 121 · Item grid (40, 332) 1200 × 287 · Card (40, 643) 1200 × 206 · Two col (40, 873) 1200 × 221 |
| 768 | App header | Latar UniPath / lintasan (664, 0) 72 × 45 · Decoration / Campus Identity (490, 4) 110 × 40 · Brand (0, 8) 120 × 35 · Nav links (0, 56) 736 × 44 · Spacer (538.5, 31.5) 637.5 × 0 · Avatar (616, 8) 40 × 40 |
| 768 | App main | Container (0, 0) 736 × 148 · Lf tabs (0, 164) 736 × 44 · Card (0, 224) 736 × 337 · Item grid (0, 577) 736 × 1037.07 · Card (0, 1630.07) 736 × 172 · Two col (0, 1818.07) 736 × 541 |
| 390 | App header | Latar UniPath / lintasan (286, 0) 72 × 45 · Decoration / Campus Identity (146, 4) 76 × 36 · Brand (0, 8) 120 × 35 · Nav links (0, 56) 358 × 44 · Spacer (538.5, 31.5) 637.5 × 0 · Avatar (238, 8) 40 × 40 |
| 390 | App main | Container (0, 0) 358 × 148 · Lf tabs (0, 164) 358 × 104 · Card (0, 284) 358 × 343 · Item grid (0, 643) 358 × 1034.74 · Card (0, 1693.74) 358 × 172 · Two col (0, 1881.74) 358 × 541 |
| 320 | App header | Brand (0, 8) 120 × 35 · Nav links (0, 56) 288 × 92 · Spacer (538.5, 31.5) 637.5 × 0 · Avatar (168, 8) 40 × 40 · Theme Toggle — Barang Hilang dan Ditemukan (216, 8) 72 × 32 |
| 320 | App main | Container (0, 0) 288 × 151 · Lf tabs (0, 167) 288 × 224 · Card (0, 407) 288 × 355 · Item grid (0, 778) 288 × 1001.42 · Card (0, 1795.42) 288 × 192 · Two col (0, 2003.42) 288 × 554 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:7084 | 1280 × 1660 | FIXED / FIXED | MIN / MIN | Latar UniPath / lintasan · 57:407 · 72 × 45 · opacity 0.3 • Decoration / Directory Index · 41:351 · 160 × 56 |
| 5:9155 | 1280 × 800 | FIXED / FIXED | MIN / MIN | Latar UniPath / lintasan · 57:478 · 72 × 45 · opacity 0.3 • Decoration / Directory Index · 41:407 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Tampilkan kondisi kosong menggantikan hasil. Tab publik dan akses pribadi mengikuti route dan sesi. Klaim baru tetap Android. Jangan mengekspos kontak, foto privat, bukti klaim, atau data contoh dari frame.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
