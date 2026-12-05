# Detail Ruang

Membaca profil ruang dan memahami jadwal serta aturan.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Detail Ruang](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-7465) (1280 × 1547) · [Detail Ruang · Gelap · 5-7465](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-1725) (1280 × 1547).

Render diperiksa [5:7465](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-7465). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Breadcrumb → hero ruang dan CTA → empat ringkasan → jadwal dan fasilitas di kiri, informasi/aturan/panduan Android di kanan → footer.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:7465 | Container · 5:7467 | 1200 × 1343 | 40, 72 | Posisi kanvas | — |
| 5:7465 | Footer · 5:7721 | 1280 × 132 | 0, 1415 | V, gap 0, padding 65/0/28/0, NO_WRAP | #ffffff · stroke #d5d6dc campuran px |
| 5:7465 | Header · 5:7726 | 1280 × 72 | 0, 0 | Posisi kanvas | #ffffff@0.86 · stroke #d5d6dc campuran px · 1 efek |
| 24:1725 | Container · 24:1727 | 1200 × 1343 | 40, 72 | Posisi kanvas | — |
| 24:1725 | Footer · 24:1981 | 1280 × 132 | 0, 1415 | V, gap 0, padding 65/0/28/0, NO_WRAP | #211d32 · stroke #47405f campuran px |
| 24:1725 | Header · 24:1986 | 1280 × 72 | 0, 0 | Posisi kanvas | #211d32@0.86 · stroke #47405f campuran px · 1 efek |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| Container → Small · 5:7468 | 1120 × 18 | H, gap 8, padding 0/0/0/0, NO_WRAP | — | Cari Ruang 67.72 × 18 · Container 14 × 14 · Gedung Teknik Elektro 137.64 × 18 · Container 14 × 14 · Lab Elektronika Dasar 132.63 × 18 |
| Container → Capacity strip · 5:7476 | 1120 × 152 | H, gap 16, padding 0/0/0/0, WRAP | — | Card 268 × 152 · Card 268 × 152 · Card 268 × 152 · Card 268 × 152 |
| Container → Detail split · 5:7501 | 1120 × 765 | H, gap 24, padding 0/0/0/0, WRAP | — | Container 639.33 × 765 · Sidebar 456.67 × 609 |
| Container → Room hero · 5:7682 | 1120 × 280 | Posisi kanvas | stroke #d5d6dc 1 px · r 20 | Img placeholder 1118 × 278 · Rh overlay 1118 × 278 · Rh body 1118 × 165.8 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| 32 | 5:7479 | campuran / campuran | 32 / 32 px | -0.64 px | #282044 |
| 14 | 5:7485 | campuran / campuran | 32 / 32 px | -0.64 px | #282044 |
| 3 | 5:7491 | campuran / campuran | 32 / 32 px | -0.64 px | #282044 |
| 71% | 5:7497 | campuran / campuran | 32 / 32 px | -0.64 px | #282044 |
| Jadwal Mingguan | 5:7505 | Manrope / Bold | 18 / 24 px | 0 % | #282044 |
| Fasilitas Ruang | 5:7598 | Manrope / Bold | 18 / 24 px | 0 % | #282044 |
| Informasi Ruang | 5:7638 | Manrope / ExtraBold | 16 / 22 px | 0 % | #282044 |
| Aturan Penggunaan | 5:7651 | Manrope / ExtraBold | 16 / 22 px | 0 % | #282044 |
| Lab Elektronika Dasar | 5:7692 | campuran / campuran | 32 / 36.8 px | -0.64 px | #ffffff |
| UniPath | 5:7736 | campuran / campuran | 16 / 18.4 px | 0 px | #282044 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Detail Ruang | Detail Ruang · Gelap · 5-7465 |
| --- | --- | --- |
| 1920 × 1080 | [26:29699](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-29699) · 1280 × 1547 · kepala 72 | [26:33283](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-33283) · 1280 × 1547 · kepala 72 |
| 1366 × 768 | [26:36867](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-36867) · 1280 × 1547 · kepala 72 | [26:40451](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-40451) · 1280 × 1547 · kepala 72 |
| 768 × 1024 | [26:1456](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-1456) · 736 × 2584.81 · kepala 104 | [26:5040](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-5040) · 736 × 2584.81 · kepala 104 |
| 390 × 844 | [26:8267](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-8267) · 358 × 5650.39 · kepala 152 | [26:11851](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-11851) · 358 × 5650.39 · kepala 152 |
| 360 × 844 | [26:15435](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-15435) · 328 × 5692.94 · kepala 152 | [26:19019](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-19019) · 328 × 5692.94 · kepala 152 |
| 320 × 844 | [26:22603](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-22603) · 288 × 5811.99 · kepala 196 | [26:26187](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-26187) · 288 × 5811.99 · kepala 196 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | Container | Small (40, 32) 1120 × 18 · Capacity strip (40, 378) 1120 × 152 · Detail split (40, 554) 1120 × 765 · Room hero (40, 74) 1120 × 280 |
| 1920 | Footer | Container (40, 65) 1200 × 39 |
| 1920 | Header | Container (40, 15.5) 1200 × 40 |
| 768 | Container | Small (0, 0) 736 × 18 · Capacity strip (0, 426.81) 736 × 320 · Detail split (0, 762.81) 736 × 1390 · Room hero (0, 34) 736 × 376.81 |
| 768 | Footer | Container (0, 0) 736 × 18 |
| 768 | Header | Container (0, 0) 736 × 104 |
| 390 | Container | Small (0, 0) 358 × 52 · Capacity strip (0, 507.02) 358 × 656 · Detail split (0, 1179.02) 358 × 3957.38 · Room hero (0, 68) 358 × 423.02 |
| 390 | Footer | Container (0, 0) 358 × 52 |
| 390 | Header | Latar UniPath / teras (286, 0) 72 × 45 · Decoration / Campus Identity (136, 4) 38 × 20 · Container (0, 0) 358 × 152 |
| 320 | Container | Small (0, 0) 288 × 52 · Capacity strip (0, 526.61) 288 × 656 · Detail split (0, 1198.61) 288 × 4041.38 · Room hero (0, 68) 288 × 442.61 |
| 320 | Footer | Container (0, 0) 288 × 66 |
| 320 | Header | Latar UniPath / teras (221.76, 0) 66.24 × 41.4 · Decoration / Campus Identity (108, 52) 76 × 36 · Container (0, 0) 288 × 196 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:7465 | 1280 × 1547 | FIXED / FIXED | MIN / MIN | Latar UniPath / teras · 57:420 · 40.6 × 25.38 · opacity 0.3 • Decoration / Floor Plan · 41:368 · 38 × 20 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Belum ada detail ruang Web umum yang setara. Data sebagian tersedia di finder/form dan detail gedung. Statistik pemakaian, kisi jadwal mingguan, foto, fasilitas, serta petunjuk arah membutuhkan sumber sah. Jangan menampilkan data simulasi sebagai okupansi.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
