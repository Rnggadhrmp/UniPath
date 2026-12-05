# Peta Kampus

Menjelaskan rancangan peta kampus dan perpindahan ke Android.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Peta Kampus](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-7949) (1280 × 974) · [Peta Kampus · Gelap · 5-7949](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-2243) (1280 × 974).

Render diperiksa [5:7949](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-7949). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Kepala dan legenda → peta lebar dengan titik, kontrol dan panel rute → daftar lokasi kanan serta banner simulasi → footer.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:7949 | Container · 5:7951 | 1200 × 770 | 40, 72 | V, gap 20, padding 32/40/24/40, NO_WRAP | — |
| 5:7949 | Footer · 5:8114 | 1280 × 132 | 0, 842 | V, gap 0, padding 65/0/28/0, NO_WRAP | #ffffff · stroke #d5d6dc campuran px |
| 5:7949 | Header · 5:8119 | 1280 × 72 | 0, 0 | Posisi kanvas | #ffffff@0.86 · stroke #d5d6dc campuran px · 1 efek |
| 24:2243 | Container · 24:2245 | 1200 × 770 | 40, 72 | V, gap 20, padding 32/40/24/40, NO_WRAP | — |
| 24:2243 | Footer · 24:2410 | 1280 × 132 | 0, 842 | V, gap 0, padding 65/0/28/0, NO_WRAP | #211d32 · stroke #47405f campuran px |
| 24:2243 | Header · 24:2415 | 1280 × 72 | 0, 0 | Posisi kanvas | #211d32@0.86 · stroke #47405f campuran px · 1 efek |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| Container → Section head · 5:7952 | 1120 × 94 | H, gap 306.69, padding 0/0/0/0, NO_WRAP | — | Latar UniPath / teras 72 × 45 · Decoration / Campus Identity 160 × 56 · Container 553.02 × 94 · Map legend 260.3 × 17 |
| Container → Map page grid · 5:7967 | 1120 × 600 | H, gap 24, padding 0/0/0/0, WRAP | — | Map shell 796 × 600 · Card 300 × 531.5 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Peta Interaktif FT UNP | 5:7955 | Manrope / ExtraBold | 28 / 34 px | -1 % | #282044 |
| Gedung A ke Teknik Elektro | 5:8030 | Manrope / ExtraBold | 16 / 22 px | 0 % | #282044 |
| 240 m | 5:8036 | campuran / campuran | 16 / 19.2 px | 0 px | #282044 |
| 4 mnt | 5:8039 | campuran / campuran | 16 / 19.2 px | 0 px | #282044 |
| 2 | 5:8042 | campuran / campuran | 16 / 19.2 px | 0 px | #282044 |
| Lokasi di Peta | 5:8067 | Manrope / ExtraBold | 16 / 22 px | 0 % | #282044 |
| UniPath | 5:8129 | campuran / campuran | 16 / 18.4 px | 0 px | #282044 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Peta Kampus | Peta Kampus · Gelap · 5-7949 |
| --- | --- | --- |
| 1920 × 1080 | [26:30265](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-30265) · 1280 × 974 · kepala 72 | [26:33849](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-33849) · 1280 × 974 · kepala 72 |
| 1366 × 768 | [26:37433](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-37433) · 1280 × 974 · kepala 72 | [26:41017](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-41017) · 1280 × 974 · kepala 72 |
| 768 × 1024 | [26:1966](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-1966) · 736 × 2233.82 · kepala 104 | [26:5550](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-5550) · 736 × 2233.82 · kepala 104 |
| 390 × 844 | [26:8769](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-8769) · 358 × 2038.13 · kepala 152 | [26:12353](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-12353) · 358 × 2038.13 · kepala 152 |
| 360 × 844 | [26:15937](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-15937) · 328 × 2127.53 · kepala 152 | [26:19521](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-19521) · 328 × 2127.53 · kepala 152 |
| 320 × 844 | [26:23105](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-23105) · 288 × 2370.41 · kepala 196 | [26:26689](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-26689) · 288 × 2370.41 · kepala 196 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | Container | Section head (40, 32) 1120 × 94 · Map page grid (40, 146) 1120 × 600 |
| 1920 | Footer | Container (40, 65) 1200 × 39 |
| 1920 | Header | Container (40, 15.5) 1200 × 40 |
| 768 | Container | Section head (0, 0) 736 × 141 · Map page grid (0, 157) 736 × 1922.82 |
| 768 | Footer | Container (0, 0) 736 × 18 |
| 768 | Header | Container (0, 0) 736 × 104 |
| 390 | Container | Section head (0, 0) 358 × 148 · Map page grid (0, 164) 358 × 1638.13 |
| 390 | Footer | Container (0, 0) 358 × 52 |
| 390 | Header | Container (0, 0) 358 × 152 |
| 320 | Container | Section head (0, 0) 288 × 197 · Map page grid (0, 213) 288 × 1863.41 |
| 320 | Footer | Container (0, 0) 288 × 66 |
| 320 | Header | Container (0, 0) 288 × 196 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:7949 | 1280 × 974 | FIXED / FIXED | MIN / MIN | Latar UniPath / teras · 57:430 · 72 × 45 · opacity 0.3 • Decoration / Circulation · 41:378 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Lihat referensi lokal `../references/figma-peta-kampus.png`. Belum ada route Web peta. Tampilkan ETA, rute, gedung, dan instruksi contoh hanya sebagai simulasi berlabel dalam prototipe. Navigasi indoor, pemindaian QR dan pemilihan lantai navigasi tetap Android.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
