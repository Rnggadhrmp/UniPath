# Direktori Lokasi

Mencari gedung kampus yang dapat diakses publik.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Direktori Lokasi](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-6557) (1280 × 938.98) · [Direktori Lokasi · Gelap · 5-6557](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-686) (1280 × 938.98).

Render diperiksa [5:6557](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-6557). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Judul dan penjelasan → bar pencarian/filter → tiga kartu ilustrasi dengan garis pemisah, nama, tipe dan CTA → footer.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:6557 | Container · 5:6559 | 1200 × 694.98 | 40, 72 | V, gap 32, padding 48/40/64/40, NO_WRAP | — |
| 5:6557 | Footer · 5:6644 | 1280 × 172 | 0, 766.98 | V, gap 0, padding 105/0/28/0, NO_WRAP | #ffffff · stroke #d5d6dc campuran px |
| 5:6557 | Header · 5:6649 | 1280 × 72 | 0, 0 | Posisi kanvas | #ffffff@0.86 · stroke #d5d6dc campuran px · 1 efek |
| 24:686 | Container · 24:688 | 1200 × 694.98 | 40, 72 | V, gap 32, padding 48/40/64/40, NO_WRAP | — |
| 24:686 | Footer · 24:775 | 1280 × 172 | 0, 766.98 | V, gap 0, padding 105/0/28/0, NO_WRAP | #211d32 · stroke #47405f campuran px |
| 24:686 | Header · 24:780 | 1280 × 72 | 0, 0 | Posisi kanvas | #211d32@0.86 · stroke #47405f campuran px · 1 efek |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| Container → Hm page head · 5:6560 | 1120 × 83.19 | Posisi kanvas | GRADIENT_LINEAR · stroke #e5e2ed campuran px | Latar UniPath / teras 72 × 45 · Decoration / Campus Identity 160 × 56 · Container 334.58 × 62.19 · Cari gedung, lihat lantai, dan temukan ruang tujuan. Data pada contoh ini bersifat simulasi. 362 × 45 |
| Container → Hm filter bar · 5:6566 | 1120 × 40 | Posisi kanvas | — | Input group 420 × 40 · Container 180 × 40 · Container 160 × 40 |
| Container → Dir ed · 5:6580 | 1120 × 395.8 | H, gap 0, padding 1/0/0/0, WRAP | stroke #e2dfea campuran px | Dest 373.33 × 394.8 · Dest 373.33 × 394.8 · Dest 373.34 × 394.8 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Gedung dan ruang FT UNP | 5:6563 | campuran / campuran | 28 / 32.2 px | -0.62 px | #282044 |
| Ruang Kuliah | 5:6583 | campuran / campuran | 16 / 19.2 px | -0.19 px | #282044 |
| Laboratorium | 5:6605 | campuran / campuran | 16 / 19.2 px | -0.19 px | #282044 |
| Ruang Seminar | 5:6627 | campuran / campuran | 16 / 19.2 px | -0.19 px | #282044 |
| UniPath | 5:6659 | campuran / campuran | 16 / 18.4 px | 0 px | #282044 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Direktori Lokasi | Direktori Lokasi · Gelap · 5-6557 |
| --- | --- | --- |
| 1920 × 1080 | [26:28772](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-28772) · 1280 × 938.98 · kepala 72 | [26:32356](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-32356) · 1280 × 938.98 · kepala 72 |
| 1366 × 768 | [26:35940](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-35940) · 1280 × 938.98 · kepala 72 | [26:39524](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-39524) · 1280 × 938.98 · kepala 72 |
| 768 × 1024 | [26:481](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-481) · 736 × 1508.39 · kepala 104 | [26:4065](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-4065) · 736 × 1508.39 · kepala 104 |
| 390 × 844 | [26:7284](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-7284) · 358 × 1618.58 · kepala 152 | [26:10868](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-10868) · 358 × 1618.58 · kepala 152 |
| 360 × 844 | [26:14452](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-14452) · 328 × 1677.56 · kepala 196 | [26:18036](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-18036) · 328 × 1677.56 · kepala 196 |
| 320 × 844 | [26:21620](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-21620) · 288 × 1638.61 · kepala 196 | [26:25204](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-25204) · 288 × 1638.61 · kepala 196 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | Container | Hm page head (40, 48) 1120 × 83.19 · Hm filter bar (40, 163.19) 1120 × 40 · Dir ed (40, 235.19) 1120 × 395.8 |
| 1920 | Footer | Container (40, 105) 1200 × 39 |
| 1920 | Header | Container (40, 17.5) 1200 × 36 |
| 768 | Container | Hm page head (0, 0) 736 × 134 · Hm filter bar (0, 150) 736 × 152 · Dir ed (0, 318) 736 × 1036.39 |
| 768 | Footer | Container (0, 0) 736 × 18 |
| 768 | Header | Container (0, 0) 736 × 104 |
| 390 | Container | Hm page head (0, 0) 358 × 158.19 · Hm filter bar (0, 174.19) 358 × 156 · Dir ed (0, 346.19) 358 × 1036.39 |
| 390 | Footer | Container (0, 0) 358 × 52 |
| 390 | Header | Container (0, 0) 358 × 152 |
| 320 | Container | Hm page head (0, 0) 288 × 194 · Hm filter bar (0, 210) 288 × 156 · Dir ed (0, 382) 288 × 962.61 |
| 320 | Footer | Container (0, 0) 288 × 66 |
| 320 | Header | Container (0, 0) 288 × 196 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:6557 | 1280 × 938.98 | FIXED / FIXED | MIN / MIN | Latar UniPath / teras · 57:388 · 72 × 45 · opacity 0.3 • Decoration / Floor Plan · 41:330 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Saat ini `q` mencari nama/kode. Pilihan semua gedung/lantai pada desain belum dipetakan ke filter. Kaitkan kartu dengan gedung terpublikasi dan pakai ilustrasi umum bila aset faktual tidak tersedia.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
