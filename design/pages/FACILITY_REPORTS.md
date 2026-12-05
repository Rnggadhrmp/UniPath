# Lapor Fasilitas

Mengirim laporan fasilitas serta melihat riwayat dan status sendiri.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Lapor Fasilitas](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-6891) (1280 × 1567.39) · [Lapor Fasilitas · Gelap · 5-6891](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-1078) (1280 × 1567.39).

Render diperiksa [5:6891](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-6891). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Kepala dan CTA riwayat → form di kiri, panduan dan contoh feedback di kanan → riwayat → detail/status.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:6891 | App header · 5:6893 | 1280 × 72 | 0, 0 | Posisi kanvas | #ffffff · stroke #d5d6dc campuran px |
| 5:6891 | App main · 5:6918 | 1280 × 1495.39 | 0, 72 | V, gap 32, padding 40/48/56/48, NO_WRAP | — |
| 24:1078 | App header · 24:1080 | 1280 × 72 | 0, 0 | Posisi kanvas | #211d32 · stroke #47405f campuran px |
| 24:1078 | App main · 24:1106 | 1280 × 1495.39 | 0, 72 | V, gap 32, padding 40/48/56/48, NO_WRAP | — |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| App main → Report head · 5:6919 | 1184 × 93.8 | H, gap 376.73, padding 0/0/0/0, NO_WRAP | — | Latar UniPath / teras 72 × 45 · Decoration / Campus Identity 160 × 56 · Container 600.23 × 93.8 · Btn 205 × 44 |
| App main → Report layout · 5:6930 | 1184 × 733 | H, gap 24, padding 0/0/0/0, WRAP | — | Card 676.66 × 733 · Container 483.33 × 367.5 |
| App main → Card · 5:7014 | 1184 × 213 | V, gap 0, padding 1/1/1/1, NO_WRAP | #ffffff · stroke #d5d6dc 1 px · r 16 · 2 efek | Section head 1182 × 56 · Report list 1182 × 155 |
| App main → Card · 5:7044 | 1184 × 263.59 | V, gap 20, padding 25/25/25/25, NO_WRAP | #ffffff · stroke #d5d6dc 1 px · r 16 · 2 efek | Section head 1134 × 24 · Detail split 1134 × 169.59 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Laporkan kerusakan atau kendala fasilitas | 5:6922 | Manrope / Bold | 28 / 34 px | -1 % | #282044 |
| Formulir laporan baru | 5:6932 | Manrope / ExtraBold | 20 / 27 px | 0 % | #282044 |
| Riwayat Laporan Anda | 5:7016 | Manrope / Bold | 18 / 24 px | 0 % | #282044 |
| Detail Laporan dan Status | 5:7046 | Manrope / Bold | 18 / 24 px | 0 % | #282044 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Lapor Fasilitas | Lapor Fasilitas · Gelap · 5-6891 |
| --- | --- | --- |
| 1920 × 1080 | [26:29116](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-29116) · 1280 × 1567.39 · kepala 72 | [26:32700](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-32700) · 1280 × 1567.39 · kepala 72 |
| 1366 × 768 | [26:36284](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-36284) · 1280 × 1567.39 · kepala 72 | [26:39868](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-39868) · 1280 × 1567.39 · kepala 72 |
| 768 × 1024 | [26:849](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-849) · 736 × 2369.09 · kepala 104 | [26:4433](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-4433) · 736 × 2369.09 · kepala 104 |
| 390 × 844 | [26:7652](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-7652) · 358 × 2917 · kepala 104 | [26:11236](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-11236) · 358 × 2917 · kepala 104 |
| 360 × 844 | [26:14820](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-14820) · 328 × 3130 · kepala 104 | [26:18404](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-18404) · 328 × 3130 · kepala 104 |
| 320 × 844 | [26:21988](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-21988) · 288 × 3351 · kepala 152 | [26:25572](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-25572) · 288 × 3351 · kepala 152 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | App header | Brand (48, 19.5) 120 × 35 · Nav links (207.42, 18) 323.08 × 35 · Spacer (562.5, 35.5) 525.5 × 0 · Avatar (1192, 15.5) 40 × 40 · Notifikasi (1120, 15.5) 40 × 40 · Theme Toggle — Lapor Fasilitas (1036, 19.5) 72 × 32 |
| 1920 | App main | Report head (48, 40) 1184 × 93.8 · Report layout (48, 165.8) 1184 × 733 · Card (48, 930.8) 1184 × 213 · Card (48, 1175.8) 1184 × 263.59 |
| 768 | App header | Brand (0, 8) 120 × 35 · Nav links (0, 56) 736 × 44 · Spacer (562.5, 35.5) 525.5 × 0 · Avatar (568, 8) 40 × 40 · Notifikasi (616, 8) 40 × 40 · Theme Toggle — Lapor Fasilitas (664, 8) 72 × 32 |
| 768 | App main | Report head (0, 0) 736 × 175 · Report layout (0, 191) 736 × 1116.5 · Card (0, 1323.5) 736 × 544 · Card (0, 1883.5) 736 × 365.59 |
| 390 | App header | Brand (0, 8) 120 × 35 · Nav links (0, 56) 358 × 44 · Spacer (562.5, 35.5) 525.5 × 0 · Avatar (190, 8) 40 × 40 · Notifikasi (238, 8) 40 × 40 · Theme Toggle — Lapor Fasilitas (286, 8) 72 × 32 |
| 390 | App main | Report head (0, 0) 358 × 221 · Report layout (0, 237) 358 × 1381 · Card (0, 1634) 358 × 544 · Card (0, 2194) 358 × 603 |
| 320 | App header | Brand (0, 8) 120 × 35 · Nav links (0, 56) 288 × 92 · Spacer (562.5, 35.5) 525.5 × 0 · Avatar (120, 8) 40 × 40 · Notifikasi (168, 8) 40 × 40 · Theme Toggle — Lapor Fasilitas (216, 8) 72 × 32 |
| 320 | App main | Report head (0, 0) 288 × 242 · Report layout (0, 258) 288 × 1640 · Card (0, 1914) 288 × 556 · Card (0, 2486) 288 × 697 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:6891 | 1280 × 1567.39 | FIXED / FIXED | MIN / MIN | Latar UniPath / teras · 57:402 · 72 × 45 · opacity 0.3 • Decoration / Floor Plan · 41:346 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Render panel sukses dan gagal hanya pada keadaan yang sesuai. Pertahankan route form, daftar dan detail yang terpisah, label/error server, kategori aktif, kepemilikan, dan batas lampiran jalur Web.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
