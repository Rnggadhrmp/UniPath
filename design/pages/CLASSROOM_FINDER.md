# Cari dan Reservasi Ruang

Memeriksa ketersediaan menurut jadwal tercatat.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Cari dan Reservasi Ruang](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-6675) (1280 × 966.19) · [Cari dan Reservasi Ruang · Gelap · 5-6675](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-823) (1280 × 966.19).

Render diperiksa [5:6675](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-6675). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Judul dan pemberitahuan → panel tanggal, waktu, gedung dan kapasitas → hasil di kiri dan ringkasan ruang dipilih di kanan → footer.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:6675 | Container · 5:6677 | 1200 × 722.19 | 40, 72 | V, gap 32, padding 48/40/64/40, NO_WRAP | — |
| 5:6675 | Footer · 5:6764 | 1280 × 172 | 0, 794.19 | V, gap 0, padding 105/0/28/0, NO_WRAP | #ffffff · stroke #d5d6dc campuran px |
| 5:6675 | Header · 5:6769 | 1280 × 72 | 0, 0 | Posisi kanvas | #ffffff@0.86 · stroke #d5d6dc campuran px · 1 efek |
| 24:823 | Container · 24:825 | 1200 × 722.19 | 40, 72 | V, gap 32, padding 48/40/64/40, NO_WRAP | — |
| 24:823 | Footer · 24:916 | 1280 × 172 | 0, 794.19 | V, gap 0, padding 105/0/28/0, NO_WRAP | #211d32 · stroke #47405f campuran px |
| 24:823 | Header · 24:921 | 1280 × 72 | 0, 0 | Posisi kanvas | #211d32@0.86 · stroke #47405f campuran px · 1 efek |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| Container → Hm page head · 5:6678 | 1120 × 83.19 | Posisi kanvas | stroke #e5e2ed campuran px | Latar UniPath / teras 72 × 45 · Decoration / Campus Identity 160 × 56 · Container 315.53 × 62.19 · Ketersediaan berdasarkan jadwal terekam. Reservasi 338 × 23 · memerlukan persetujuan Admin. 208 × 23 |
| Container → Card · 5:6684 | 1120 × 113 | Posisi kanvas | #ffffff · stroke #d5d6dc 1 px · r 16 · 2 efek | Field 240.02 × 71 · Field 240.02 × 71 · Field 240.02 × 71 · Field 240.03 × 71 · Btn 69.92 × 44 |
| Container → Hm summary · 5:6705 | 1120 × 350 | H, gap 24, padding 0/0/0/0, WRAP | — | Card 639.33 × 323 · Card 456.67 × 350 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Cari ruang yang tersedia | 5:6681 | campuran / campuran | 28 / 32.2 px | -0.62 px | #282044 |
| Ruang A.204, Gedung A Lt. 2 | 5:6709 | campuran / campuran | 16 / 19.2 px | -0.16 px | #282044 |
| Lab Komputer, Gedung Elektro | 5:6734 | campuran / campuran | 16 / 19.2 px | -0.16 px | #282044 |
| UniPath | 5:6779 | campuran / campuran | 16 / 18.4 px | 0 px | #282044 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Cari dan Reservasi Ruang | Cari dan Reservasi Ruang · Gelap · 5-6675 |
| --- | --- | --- |
| 1920 × 1080 | [26:28893](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-28893) · 1280 × 966.19 · kepala 72 | [26:32477](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-32477) · 1280 × 966.19 · kepala 72 |
| 1366 × 768 | [26:36061](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-36061) · 1280 × 966.19 · kepala 72 | [26:39645](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-39645) · 1280 × 966.19 · kepala 72 |
| 768 × 1024 | [26:610](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-610) · 736 × 1417 · kepala 104 | [26:4194](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-4194) · 736 × 1417 · kepala 104 |
| 390 × 844 | [26:7413](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-7413) · 358 × 1728 · kepala 152 | [26:10997](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-10997) · 358 × 1728 · kepala 152 |
| 360 × 844 | [26:14581](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-14581) · 328 × 1754.19 · kepala 152 | [26:18165](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-18165) · 328 × 1754.19 · kepala 152 |
| 320 × 844 | [26:21749](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-21749) · 288 × 1831 · kepala 152 | [26:25333](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-25333) · 288 × 1831 · kepala 152 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | Container | Hm page head (40, 48) 1120 × 83.19 · Card (40, 163.19) 1120 × 113 · Hm summary (40, 308.19) 1120 × 350 |
| 1920 | Footer | Container (40, 105) 1200 × 39 |
| 1920 | Header | Container (40, 15.5) 1200 × 40 |
| 768 | Container | Hm page head (0, 0) 736 × 134 · Card (0, 150) 736 × 238 · Hm summary (0, 404) 736 × 689 |
| 768 | Footer | Container (0, 0) 736 × 18 |
| 768 | Header | Container (0, 0) 736 × 104 |
| 390 | Container | Hm page head (0, 0) 358 × 156 · Card (0, 172) 358 × 400 · Hm summary (0, 588) 358 × 896 |
| 390 | Footer | Container (0, 0) 358 × 52 |
| 390 | Header | Latar UniPath / teras (286, 0) 72 × 45 · Decoration / Campus Identity (146, 4) 76 × 36 · Container (0, 0) 358 × 152 |
| 320 | Container | Hm page head (0, 0) 288 × 194 · Card (0, 210) 288 × 400 · Hm summary (0, 626) 288 × 947 |
| 320 | Footer | Container (0, 0) 288 × 66 |
| 320 | Header | Container (0, 0) 288 × 152 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:6675 | 1280 × 966.19 | FIXED / FIXED | MIN / MIN | Latar UniPath / teras · 57:393 · 72 × 45 · opacity 0.3 • Decoration / Floor Plan · 41:335 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Filter asli mengikuti validator. Tombol Ajukan menuju formulir yang sudah ada jika eligible. Ringkasan pilih/kirim inline dan panel jadwal terpisah memerlukan dukungan alur yang sesuai. Ketersediaan jadwal bukan jaminan ruang kosong.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
