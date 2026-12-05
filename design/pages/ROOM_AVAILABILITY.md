# Klasifikasi Ruang

Menyajikan pencarian ruang dengan ringkasan slot yang lebih kaya.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Klasifikasi Ruang Gelap](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-8846) (1280 × 1096) · [Klasifikasi Ruang · Terang · 5-8846](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-3210) (1280 × 1096).

Render diperiksa [5:8846](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-8846). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Kepala dan WIB → bar filter → timeline ketersediaan dan ringkasan → hasil baris dengan CTA.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:8846 | Container · 5:8848 | 1200 × 1024 | 40, 72 | V, gap 24, padding 40/40/88/40, NO_WRAP | — |
| 5:8846 | Header · 5:9004 | 1280 × 72 | 0, 0 | Posisi kanvas | #17142a@0.94 · stroke #2e2a48 campuran px · 1 efek |
| 24:3210 | Container · 24:3212 | 1200 × 1024 | 40, 72 | V, gap 24, padding 40/40/88/40, NO_WRAP | — |
| 24:3210 | Header · 24:3371 | 1280 × 72 | 0, 0 | Posisi kanvas | #f8f7f4@0.94 · stroke #dcd8e6 campuran px · 1 efek |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| Container → Section head · 5:8849 | 1120 × 100 | H, gap 409.28, padding 0/0/0/0, NO_WRAP | — | Latar UniPath / teras 72 × 45 · Decoration / Campus Identity 160 × 56 · Container 578.45 × 100 · Badge 132.27 × 24 |
| Container → Cf search · 5:8857 | 1120 × 113 | Posisi kanvas | #17142a · stroke #2e2a48 1 px · r 16 | Field 381.5 × 71 · Field 173.41 × 71 · Field 173.41 × 71 · Field 173.42 × 71 · Btn 128.27 × 44 |
| Container → Two col · 5:8882 | 1120 × 275 | H, gap 24, padding 0/0/0/0, WRAP | — | Card 639.33 × 275 · Card 456.67 × 275 |
| Container → Container · 5:8935 | 1120 × 336 | V, gap 12, padding 0/0/0/0, NO_WRAP | — | Cf result 1120 × 162 · Cf result 1120 × 162 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Temukan ruang yang tersedia | 5:8852 | Manrope / Bold | 32 / 38 px | -1 % | #f2f0f8 |
| Ketersediaan Gedung A, Lantai 2 | 5:8885 | Manrope / Bold | 18 / 24 px | 0 % | #f2f0f8 |
| 7 | 5:8925 | Manrope / Bold | 40 / 48 px | -1 % | #f2f0f8 |
| ruang tersedia | 5:8926 | campuran / campuran | 16 / 16 px | -1.2 px | #a9a5c0 |
| Ruang Kuliah A.204 | 5:8938 | campuran / campuran | 16 / 19.2 px | -0.16 px | #f2f0f8 |
| Laboratorium Dasar Elektro | 5:8972 | campuran / campuran | 16 / 19.2 px | -0.16 px | #f2f0f8 |
| UniPath | 5:9014 | campuran / campuran | 16 / 18.4 px | 0 px | #f2f0f8 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Klasifikasi Ruang Gelap | Klasifikasi Ruang · Terang · 5-8846 |
| --- | --- | --- |
| 1920 × 1080 | [26:31168](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-31168) · 1280 × 1096 · kepala 72 | [26:34752](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-34752) · 1280 × 1096 · kepala 72 |
| 1366 × 768 | [26:38336](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-38336) · 1280 × 1096 · kepala 72 | [26:41920](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-41920) · 1280 × 1096 · kepala 72 |
| 768 × 1024 | [26:2901](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-2901) · 736 × 1991 · kepala 104 | [26:6485](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-6485) · 736 × 1991 · kepala 104 |
| 390 × 844 | [26:9704](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-9704) · 358 × 2163 · kepala 152 | [26:13288](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-13288) · 358 × 2163 · kepala 152 |
| 360 × 844 | [26:16872](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-16872) · 328 × 2306 · kepala 152 | [26:20456](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-20456) · 328 × 2306 · kepala 152 |
| 320 × 844 | [26:24040](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-24040) · 288 × 2459 · kepala 196 | [26:27624](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-27624) · 288 × 2459 · kepala 196 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | Container | Section head (40, 40) 1120 × 100 · Cf search (40, 164) 1120 × 113 · Two col (40, 301) 1120 × 275 · Container (40, 600) 1120 × 336 |
| 1920 | Header | Container (40, 15.5) 1200 × 40 |
| 768 | Container | Section head (0, 0) 736 × 154 · Cf search (0, 170) 736 × 238 · Two col (0, 424) 736 × 625 · Container (0, 1065) 736 × 652 |
| 768 | Header | Container (0, 0) 736 × 104 |
| 390 | Container | Section head (0, 0) 358 × 198 · Cf search (0, 214) 358 × 408 · Two col (0, 638) 358 × 625 · Container (0, 1279) 358 × 726 |
| 390 | Header | Container (0, 0) 358 × 152 |
| 320 | Container | Section head (0, 0) 288 × 213 · Cf search (0, 229) 288 × 408 · Two col (0, 653) 288 × 754 · Container (0, 1423) 288 × 834 |
| 320 | Header | Container (0, 0) 288 × 196 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:8846 | 1280 × 1096 | FIXED / FIXED | MIN / MIN | Latar UniPath / teras · 57:468 · 72 × 45 · opacity 0.3 • Decoration / Floor Plan · 41:397 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Komposisi alternatif finder. Padankan tanggal, waktu, gedung, kapasitas dan hasil yang tersedia. Pencarian kata kunci, timeline per jam dan hitungan lintas slot perlu kontrak tambahan. Beri label teks pada status dan warna.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
