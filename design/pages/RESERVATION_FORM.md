# Reservasi Ruang

Mengajukan reservasi untuk ruang terpilih.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Reservasi Ruang Gelap](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-9036) (1280 × 1253) · [Reservasi Ruang · Terang · 5-9036](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-3420) (1280 × 1253).

Render diperiksa [5:9036](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-9036). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Kepala dan langkah → ilustrasi serta ringkasan ruang → formulir kiri, riwayat/verifikasi dan peringatan Admin kanan.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:9036 | Container · 5:9038 | 1200 × 1181 | 40, 72 | V, gap 24, padding 40/40/88/40, NO_WRAP | — |
| 5:9036 | Header · 5:9129 | 1280 × 72 | 0, 0 | Posisi kanvas | #17142a@0.94 · stroke #2e2a48 campuran px · 1 efek |
| 24:3420 | Container · 24:3422 | 1200 × 1181 | 40, 72 | V, gap 24, padding 40/40/88/40, NO_WRAP | — |
| 24:3420 | Header · 24:3518 | 1280 × 72 | 0, 0 | Posisi kanvas | #f8f7f4@0.94 · stroke #dcd8e6 campuran px · 1 efek |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| Container → Section head · 5:9039 | 1120 × 74 | H, gap 525.75, padding 0/0/0/0, NO_WRAP | — | Latar UniPath / teras 72 × 45 · Decoration / Campus Identity 160 × 56 · Container 334.88 × 74 · Rs steps 259.38 × 18 |
| Container → Rs hero · 5:9049 | 1120 × 220 | Posisi kanvas | — | Card 548 × 220 · Img placeholder 548 × 220 |
| Container → Rs layout · 5:9067 | 1120 × 711 | H, gap 24, padding 0/0/0/0, WRAP | — | Card 639.33 × 711 · Container 456.67 × 314 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Ajukan reservasi A.204 | 5:9042 | Manrope / Bold | 32 / 38 px | -1 % | #f2f0f8 |
| Ruang Kuliah A.204 | 5:9051 | Manrope / Bold | 20 / 27 px | 0 % | #f2f0f8 |
| Detail reservasi | 5:9069 | Manrope / Bold | 18 / 24 px | 0 % | #f2f0f8 |
| Riwayat terbaru | 5:9101 | Manrope / Bold | 18 / 24 px | 0 % | #f2f0f8 |
| UniPath | 5:9139 | campuran / campuran | 16 / 18.4 px | 0 px | #f2f0f8 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Reservasi Ruang Gelap | Reservasi Ruang · Terang · 5-9036 |
| --- | --- | --- |
| 1920 × 1080 | [26:31362](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-31362) · 1280 × 1253 · kepala 72 | [26:34946](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-34946) · 1280 × 1253 · kepala 72 |
| 1366 × 768 | [26:38530](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-38530) · 1280 × 1253 · kepala 72 | [26:42114](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-42114) · 1280 × 1253 · kepala 72 |
| 768 × 1024 | [26:3103](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-3103) · 736 × 1756 · kepala 104 | [26:6687](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-6687) · 736 × 1756 · kepala 104 |
| 390 × 844 | [26:9906](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-9906) · 358 × 1991.72 · kepala 152 | [26:13490](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-13490) · 358 × 1991.72 · kepala 152 |
| 360 × 844 | [26:17074](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-17074) · 328 × 1982.68 · kepala 152 | [26:20658](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-20658) · 328 × 1982.68 · kepala 152 |
| 320 × 844 | [26:24242](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-24242) · 288 × 1961.62 · kepala 152 | [26:27826](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-27826) · 288 × 1961.62 · kepala 152 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | Container | Section head (40, 40) 1120 × 74 · Rs hero (40, 138) 1120 × 220 · Rs layout (40, 382) 1120 × 711 |
| 1920 | Header | Container (40, 15.5) 1200 × 40 |
| 768 | Container | Section head (0, 0) 736 × 107 · Rs hero (0, 123) 736 × 456 · Rs layout (0, 595) 736 × 1041 |
| 768 | Header | Container (0, 0) 736 × 104 |
| 390 | Container | Section head (0, 0) 358 × 155 · Rs hero (0, 171) 358 × 495.72 · Rs layout (0, 682.72) 358 × 1141 |
| 390 | Header | Container (0, 0) 358 × 152 |
| 320 | Container | Section head (0, 0) 288 × 158 · Rs hero (0, 174) 288 × 467.62 · Rs layout (0, 657.62) 288 × 1136 |
| 320 | Header | Container (0, 0) 288 × 152 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:9036 | 1280 × 1253 | FIXED / FIXED | MIN / MIN | Latar UniPath / teras · 57:473 · 72 × 45 · opacity 0.3 • Decoration / Floor Plan · 41:402 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Pertahankan parameter ruang, tujuan, tanggal/jam dan nilai/error aktual. Form meminta persetujuan Admin dengan pemeriksaan konflik di server. Tampilkan hanya pilihan dan field yang didukung, serta status yang diterima server.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
