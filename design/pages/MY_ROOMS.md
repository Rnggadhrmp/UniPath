# Ruang Saya dan Riwayat

Merangkum reservasi, berikutnya, status dan tahap verifikasi.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Ruang Saya dan Riwayat](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-8151) (1280 × 1323.59) · [Ruang Saya dan Riwayat · Gelap · 5-8151](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-2464) (1280 × 1323.59).

Render diperiksa [5:8151](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-8151). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Kepala → ringkasan dan kartu berikutnya → riwayat dengan tab → alur verifikasi dan catatan penting.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:8151 | Container · 5:8153 | 1200 × 1251.59 | 40, 72 | V, gap 28, padding 40/40/24/40, NO_WRAP | — |
| 5:8151 | Header · 5:8334 | 1280 × 72 | 0, 0 | Posisi kanvas | #ffffff@0.86 · stroke #d5d6dc campuran px · 1 efek |
| 24:2464 | Container · 24:2466 | 1200 × 1251.59 | 40, 72 | V, gap 28, padding 40/40/24/40, NO_WRAP | — |
| 24:2464 | Header · 24:2647 | 1280 × 72 | 0, 0 | Posisi kanvas | #211d32@0.86 · stroke #47405f campuran px · 1 efek |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| Container → Greet · 5:8154 | 1120 × 83 | H, gap 324.33, padding 0/0/0/0, NO_WRAP | — | Latar UniPath / teras 72 × 45 · Decoration / Campus Identity 160 × 56 · Container 458 × 83 · Container 335 × 44 |
| Container → Bento · 5:8170 | 1120 × 1076.59 | H, gap 16, padding 0/0/0/0, WRAP | — | Card 552 × 279.59 · Card 268 × 295.59 · Card 1120 × 360 · Card 552 × 389 · Card 268 × 389 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Ruang Saya dan Riwayat | 5:8157 | Manrope / Bold | 22 / 26 px | -1 % | #282044 |
| Ringkasan pengajuan | 5:8173 | Manrope / Bold | 18 / 24 px | 0 % | #282044 |
| 2 | 5:8178 | campuran / campuran | 32 / 32 px | 0 px | #282044 |
| 4 | 5:8181 | campuran / campuran | 32 / 32 px | 0 px | #047857 |
| 1 | 5:8184 | campuran / campuran | 32 / 32 px | 0 px | #b91c1c |
| Lab Komputer Lt. 1 - Workshop Pemrograman | 5:8188 | Manrope / Bold | 18 / 24 px | 0 % | #ffffff |
| Riwayat reservasi | 5:8215 | Manrope / Bold | 18 / 24 px | 0 % | #282044 |
| Alur verifikasi reservasi | 5:8286 | Manrope / Bold | 18 / 24 px | 0 % | #282044 |
| Catatan penting | 5:8319 | Manrope / Bold | 16 / 22 px | 0 % | #282044 |
| UniPath | 5:8344 | campuran / campuran | 16 / 18.4 px | 0 px | #282044 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Ruang Saya dan Riwayat | Ruang Saya dan Riwayat · Gelap · 5-8151 |
| --- | --- | --- |
| 1920 × 1080 | [26:30470](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-30470) · 1280 × 1323.59 · kepala 72 | [26:34054](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-34054) · 1280 × 1323.59 · kepala 72 |
| 1366 × 768 | [26:37638](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-37638) · 1280 × 1323.59 · kepala 72 | [26:41222](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-41222) · 1280 × 1323.59 · kepala 72 |
| 768 × 1024 | [26:2179](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-2179) · 736 × 3214.59 · kepala 104 | [26:5763](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-5763) · 736 × 3214.59 · kepala 104 |
| 390 × 844 | [26:8982](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-8982) · 358 × 3274.59 · kepala 152 | [26:12566](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-12566) · 358 × 3274.59 · kepala 152 |
| 360 × 844 | [26:16150](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-16150) · 328 × 3334.59 · kepala 152 | [26:19734](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-19734) · 328 × 3334.59 · kepala 152 |
| 320 × 844 | [26:23318](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-23318) · 288 × 3392.59 · kepala 196 | [26:26902](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-26902) · 288 × 3392.59 · kepala 196 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | Container | Greet (40, 40) 1120 × 83 · Bento (40, 151) 1120 × 1076.59 |
| 1920 | Header | Container (40, 15.5) 1200 × 40 |
| 768 | Container | Greet (0, 0) 736 × 158 · Bento (0, 174) 736 × 2904.59 |
| 768 | Header | Container (0, 0) 736 × 104 |
| 390 | Container | Greet (0, 0) 358 × 170 · Bento (0, 186) 358 × 2904.59 |
| 390 | Header | Container (0, 0) 358 × 152 |
| 320 | Container | Greet (0, 0) 288 × 230 · Bento (0, 246) 288 × 2918.59 |
| 320 | Header | Container (0, 0) 288 × 196 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:8151 | 1280 × 1323.59 | FIXED / FIXED | MIN / MIN | Latar UniPath / teras · 57:435 · 72 × 45 · opacity 0.3 • Decoration / Floor Plan · 41:385 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Komposisi terpisah dari Riwayat Reservasi. Satu route riwayat saat ini dapat menjadi padanan parsial. Jangan duplikasi URL atau menambahkan hitungan/timeline dari data yang tidak diproyeksikan. Catatan internal Admin tetap privat.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
