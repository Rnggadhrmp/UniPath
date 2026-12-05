# Masuk Mahasiswa

Memulai sesi mahasiswa.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Masuk Mahasiswa](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-7407) (1280 × 800) · [Masuk Mahasiswa · Gelap · 5-7407](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-1648) (1280 × 800) · [Masuk Mahasiswa Gelap](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-9378) (1280 × 800) · [Masuk Mahasiswa · Terang · 5-9378](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-3818) (1280 × 800).

Render diperiksa [5:7407](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-7407) · [5:9378](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-9378). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Split layar promosi plum dan form terang pada frame asli. Judul, identitas, kata sandi, pengiriman, dan kembali ke beranda. Komposisi gelap asli memakai `Login split` dengan susunan sisi berbeda.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:7407 | Hm login · 5:7409 | 1280 × 800 | 0, 0 | Posisi kanvas | — |
| 24:1648 | Hm login · 24:1650 | 1280 × 800 | 0, 0 | Posisi kanvas | — |
| 5:9378 | Login split · 5:9380 | 1280 × 800 | 0, 0 | Posisi kanvas | — |
| 24:3818 | Login split · 24:3820 | 1280 × 800 | 0, 0 | Posisi kanvas | — |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| Hm login → Hm login form · 5:7410 | 698.19 × 800 | H, gap 0, padding 56/56/56/56, NO_WRAP | GRADIENT_LINEAR | Latar UniPath / teras 72 × 45 · Decoration / Campus Identity 160 × 56 · Hm login card 380 × 461.39 · Theme Toggle — Masuk Mahasiswa 72 × 32 |
| Hm login → Hm login art · 5:7449 | 581.81 × 800 | V, gap 230.55, padding 56/56/56/56, NO_WRAP | #282044 | Brand 469.81 × 36 · Container 469.81 × 170.53 · © 2025 Fakultas Teknik Universitas Negeri Padang 420 × 20.39 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Masuk sebagai mahasiswa | 5:7412 | Manrope / Bold | 24 / 29 px | -1 % | #282044 |
| Lupa kata sandi? | 5:7440 | campuran / campuran | 16 / 19.2 px | 0 px | #4338ca |
| Kembali ke beranda | 5:7448 | campuran / campuran | 16 / 19.2 px | 0 px | #0000ee |
| UniPath | 5:7458 | campuran / campuran | 16 / 18.4 px | 0 px | #ffffff |
| Satu akun untuk semua layanan kampus. | 5:7462 | Manrope / Bold | 32 / 38 px | -1 % | #ffffff |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Masuk Mahasiswa | Masuk Mahasiswa · Gelap · 5-7407 | Masuk Mahasiswa Gelap | Masuk Mahasiswa · Terang · 5-9378 |
| --- | --- | --- | --- | --- |
| 1920 × 1080 | [26:29638](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-29638) · 1280 × 800 | [26:33222](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-33222) · 1280 × 800 | [26:31712](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-31712) · 1280 × 800 | [26:35296](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-35296) · 1280 × 800 |
| 1366 × 768 | [26:36806](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-36806) · 1280 × 800 | [26:40390](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-40390) · 1280 × 800 | [26:38880](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-38880) · 1280 × 800 | [26:42464](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-42464) · 1280 × 800 |
| 768 × 1024 | [26:1395](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-1395) · 736 × 1624 | [26:4979](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-4979) · 736 × 1624 | [26:3477](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-3477) · 736 × 1624 | [26:7061](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-7061) · 736 × 1624 |
| 390 × 844 | [26:8198](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-8198) · 358 × 867 | [26:11782](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-11782) · 358 × 867 | [26:10280](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-10280) · 358 × 2072.5 | [26:13864](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-13864) · 358 × 2072.5 |
| 360 × 844 | [26:15366](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-15366) · 328 × 934 | [26:18950](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-18950) · 328 × 934 | [26:17448](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-17448) · 328 × 2117 | [26:21032](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-21032) · 328 × 2117 |
| 320 × 844 | [26:22534](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-22534) · 288 × 963 | [26:26118](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-26118) · 288 × 963 | [26:24616](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-24616) · 288 × 2067 | [26:28200](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-28200) · 288 × 2067 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | Hm login | Hm login form (581.81, 0) 698.19 × 800 · Hm login art (0, 0) 581.81 × 800 |
| 768 | Hm login | Hm login form (0, 0) 698.19 × 800 · Hm login art (0, 824) 581.81 × 800 |
| 390 | Hm login | Hm login form (0, 0) 358 × 584 · Hm login art (0, 608) 358 × 259 |
| 320 | Hm login | Hm login form (0, 0) 288 × 643 · Hm login art (0, 667) 288 × 296 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:7407 | 1280 × 800 | FIXED / HUG | MIN / MIN | Latar UniPath / teras · 57:415 · 72 × 45 · opacity 0.3 • Decoration / Portico · 41:363 · 160 × 56 |
| 5:9378 | 1280 × 800 | FIXED / FIXED | MIN / MIN | Latar UniPath / teras · 57:486 · 72 × 45 · opacity 0.3 • Decoration / Portico · 41:419 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Gunakan label NIM dan kata sandi. Figma menampilkan email, ingat saya dan lupa sandi pada contoh. Jangan mengaktifkan kontrol yang belum memiliki kontrak. Error hanya saat ada kesalahan. Pertahankan CSRF, throttle, focus, dan autocomplete.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
