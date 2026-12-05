# Riwayat Reservasi

Memantau hasil pengajuan reservasi pribadi.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Riwayat Reservasi](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-7758) (1280 × 1228.69) · [Riwayat Reservasi · Gelap · 5-7758](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-2035) (1280 × 1228.69).

Render diperiksa [5:7758](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-7758). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Kepala dan CTA → kartu tingkat persetujuan plus tiga ringkasan → daftar/filter status → catatan privasi → footer.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:7758 | Container · 5:7760 | 1200 × 1024.69 | 40, 72 | V, gap 28, padding 40/40/24/40, NO_WRAP | — |
| 5:7758 | Footer · 5:7912 | 1280 × 132 | 0, 1096.69 | V, gap 0, padding 65/0/28/0, NO_WRAP | #ffffff · stroke #d5d6dc campuran px |
| 5:7758 | Header · 5:7917 | 1280 × 72 | 0, 0 | Posisi kanvas | #ffffff@0.86 · stroke #d5d6dc campuran px · 1 efek |
| 24:2035 | Container · 24:2037 | 1200 × 1024.69 | 40, 72 | V, gap 28, padding 40/40/24/40, NO_WRAP | — |
| 24:2035 | Footer · 24:2189 | 1280 × 132 | 0, 1096.69 | V, gap 0, padding 65/0/28/0, NO_WRAP | #211d32 · stroke #47405f campuran px |
| 24:2035 | Header · 24:2194 | 1280 × 72 | 0, 0 | Posisi kanvas | #211d32@0.86 · stroke #47405f campuran px · 1 efek |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| Container → Section head · 5:7761 | 1120 × 94 | H, gap 413.77, padding 0/0/0/0, NO_WRAP | — | Latar UniPath / teras 72 × 45 · Decoration / Campus Identity 160 × 56 · Container 488.69 × 94 · Btn 215 × 44 |
| Container → Rh summary · 5:7770 | 1120 × 267.19 | H, gap 24, padding 0/0/0/0, WRAP | — | Card 411 × 267.19 · Rh stat row 685 × 267.19 |
| Container → Card · 5:7823 | 1120 × 439 | V, gap 8, padding 25/25/25/25, NO_WRAP | #ffffff · stroke #d5d6dc 1 px · r 16 · 2 efek | Section head 1070 × 28 · Rh tl 1070 × 353 |
| Container → Notice · 5:7904 | 1120 × 76.5 | Posisi kanvas | #e6f2f9 · stroke #bfddee 1 px · r 12 | Container 18 × 18 · Container 612.73 × 42.5 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Riwayat Reservasi Saya | 5:7764 | Manrope / ExtraBold | 28 / 34 px | -1 % | #282044 |
| Tingkat persetujuan | 5:7773 | campuran / campuran | 18 / 21.6 px | -0.18 px | #ffffff |
| 72% | 5:7790 | campuran / campuran | 28 / 28 px | 0 px | #ffffff |
| 11 | 5:7800 | Manrope / ExtraBold | 28 / 34 px | -1 % | #282044 |
| 2 | 5:7812 | Manrope / ExtraBold | 28 / 34 px | -1 % | #282044 |
| 18,5 | 5:7821 | Manrope / ExtraBold | 28 / 34 px | -1 % | #282044 |
| Daftar Pengajuan | 5:7825 | Manrope / Bold | 18 / 24 px | 0 % | #282044 |
| UniPath | 5:7927 | campuran / campuran | 16 / 18.4 px | 0 px | #282044 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Riwayat Reservasi | Riwayat Reservasi · Gelap · 5-7758 |
| --- | --- | --- |
| 1920 × 1080 | [26:30073](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-30073) · 1280 × 1228.69 · kepala 72 | [26:33657](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-33657) · 1280 × 1228.69 · kepala 72 |
| 1366 × 768 | [26:37241](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-37241) · 1280 × 1228.69 · kepala 72 | [26:40825](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-40825) · 1280 × 1228.69 · kepala 72 |
| 768 × 1024 | [26:1766](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-1766) · 736 × 1938.38 · kepala 104 | [26:5350](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-5350) · 736 × 1938.38 · kepala 104 |
| 390 × 844 | [26:8569](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-8569) · 358 × 2839.75 · kepala 152 | [26:12153](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-12153) · 358 × 2839.75 · kepala 152 |
| 360 × 844 | [26:15737](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-15737) · 328 × 2958.75 · kepala 152 | [26:19321](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-19321) · 328 × 2958.75 · kepala 152 |
| 320 × 844 | [26:22905](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-22905) · 288 × 3079.75 · kepala 196 | [26:26489](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-26489) · 288 × 3079.75 · kepala 196 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | Container | Section head (40, 40) 1120 × 94 · Rh summary (40, 162) 1120 × 267.19 · Card (40, 457.19) 1120 × 439 · Notice (40, 924.19) 1120 × 76.5 |
| 1920 | Footer | Container (40, 65) 1200 × 39 |
| 1920 | Header | Container (40, 15.5) 1200 × 40 |
| 768 | Container | Section head (0, 0) 736 × 168 · Rh summary (0, 184) 736 × 550.38 · Card (0, 750.38) 736 × 912 · Notice (0, 1678.38) 736 × 106 |
| 768 | Footer | Container (0, 0) 736 × 18 |
| 768 | Header | Container (0, 0) 736 × 104 |
| 390 | Container | Section head (0, 0) 358 × 175 · Rh summary (0, 191) 358 × 1234.75 · Card (0, 1441.75) 358 × 992 · Notice (0, 2449.75) 358 × 154 |
| 390 | Footer | Container (0, 0) 358 × 52 |
| 390 | Header | Container (0, 0) 358 × 152 |
| 320 | Container | Section head (0, 0) 288 × 209 · Rh summary (0, 225) 288 × 1234.75 · Card (0, 1475.75) 288 × 1123 · Notice (0, 2614.75) 288 × 171 |
| 320 | Footer | Container (0, 0) 288 × 66 |
| 320 | Header | Container (0, 0) 288 × 196 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:7758 | 1280 × 1228.69 | FIXED / FIXED | MIN / MIN | Latar UniPath / teras · 57:425 · 72 × 45 · opacity 0.3 • Decoration / Floor Plan · 41:373 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Gunakan riwayat milik mahasiswa dan label status dari server. Grafik, agregat 72%, jam pemakaian dan tab filter perlu kontrak. Riwayat detail dan pembatalan melalui rute yang berlaku, dengan POST untuk mutasi.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
