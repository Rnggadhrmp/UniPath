# Agenda Kampus

Menemukan kegiatan publik kampus.

Sumber visual dan pengukuran berasal dari kanvas Figma. Nilai ukuran ditulis dalam px Figma dan dibulatkan sampai dua desimal. **Posisi kanvas** berarti API tidak melaporkan Auto Layout aktif pada layer itu. Tinggi dan posisi di kanvas merupakan ukuran referensi, sedangkan target web perlu reflow dan scroll. Batas interaksi mengacu pada [pemetaan Laravel](../FIGMA_TO_LARAVEL_MAPPING.md). Warna, motif dan aturan implementasi lintas halaman ada di [Sistem Desain](../DESIGN_SYSTEM.md).

## Frame dan status inspeksi

Frame induk [Agenda Kampus](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-6795) (1280 × 860.19) · [Agenda Kampus · Gelap · 5-6795](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=24-964) (1280 × 860.19).

Render diperiksa [5:6795](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=5-6795) · [26:25466](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-25466). Varian lain di bawah diperiksa lewat layer dan batas konten. Perbedaan susunan yang tidak terlihat dari ukuran perlu dikonfirmasi pada render varian terkait sebelum implementasi.

## Urutan dan hierarki

Kepala dengan deskripsi WIB → filter → daftar editorial tanggal, judul/deskripsi, waktu/lokasi, dan badge dengan divider → footer.

## Struktur, jarak dan tema

Ukuran dan koordinat berikut relatif terhadap induk layer. Urutan tabel merekam urutan layer di file. Urutan membaca yang tampak mengikuti bagian di atas.

| Frame | Bagian dan node | Lebar × tinggi | x, y | Auto Layout | Isi, garis, radius, efek |
| --- | --- | --- | --- | --- | --- |
| 5:6795 | Container · 5:6797 | 1200 × 616.19 | 40, 72 | V, gap 32, padding 48/40/64/40, NO_WRAP | — |
| 5:6795 | Footer · 5:6860 | 1280 × 172 | 0, 688.19 | V, gap 0, padding 105/0/28/0, NO_WRAP | #ffffff · stroke #d5d6dc campuran px |
| 5:6795 | Header · 5:6865 | 1280 × 72 | 0, 0 | Posisi kanvas | #ffffff@0.86 · stroke #d5d6dc campuran px · 1 efek |
| 24:964 | Container · 24:966 | 1200 × 616.19 | 40, 72 | V, gap 32, padding 48/40/64/40, NO_WRAP | — |
| 24:964 | Footer · 24:1030 | 1280 × 172 | 0, 688.19 | V, gap 0, padding 105/0/28/0, NO_WRAP | #211d32 · stroke #47405f campuran px |
| 24:964 | Header · 24:1035 | 1280 × 72 | 0, 0 | Posisi kanvas | #211d32@0.86 · stroke #47405f campuran px · 1 efek |

Komponen dan subdivisi frame utama. Padding ditulis atas/kanan/bawah/kiri. Ukuran beberapa anak membantu membedakan baris, kolom dan bagian yang ditumpuk.

| Area dan node | Lebar × tinggi | Auto Layout | Isi, garis, radius, efek | Contoh ukuran anak |
| --- | --- | --- | --- | --- |
| Container → Hm page head · 5:6798 | 1120 × 83.19 | Posisi kanvas | GRADIENT_LINEAR · stroke #e5e2ed campuran px | Latar UniPath / lintasan 72 × 45 · Decoration / Campus Identity 160 × 56 · Container 207.03 × 62.19 · Kegiatan fakultas, akademik, dan pelatihan. Semua waktu ditampilkan dalam WIB. 362 × 45 |
| Container → Hm filter bar · 5:6804 | 1120 × 44 | Posisi kanvas | — | Container 376.83 × 44 · Container 160 × 40 |
| Container → Agenda ed · 5:6817 | 1120 × 313 | V, gap 0, padding 1/0/0/0, NO_WRAP | stroke #282044 campuran px | Ev 1120 × 104 · Ev 1120 × 104 · Ev 1120 × 104 |

## Tipografi terukur

Sampel judul, angka, label dan isi berukuran setidaknya 16 px dari frame utama. Gaya global juga mencakup teks lebih kecil. Rentang campuran harus diperiksa pada node, terutama jika aksen sebaris.

| Teks contoh dari layer | Node | Font / gaya | Ukuran / tinggi baris | Tracking | Warna |
| --- | --- | --- | --- | --- | --- |
| Agenda kampus | 5:6801 | campuran / campuran | 28 / 32.2 px | -0.62 px | #282044 |
| 12 | 5:6820 | campuran / campuran | 32 / 32 px | -0.96 px | #282044 |
| Seminar Teknologi Rekayasa Kebencanaan (contoh) | 5:6823 | campuran / campuran | 16 / 19.2 px | -0.19 px | #282044 |
| 18 | 5:6834 | campuran / campuran | 32 / 32 px | -0.96 px | #282044 |
| Pengenalan Laboratorium Teknik Elektro (contoh) | 5:6837 | campuran / campuran | 16 / 19.2 px | -0.19 px | #282044 |
| 24 | 5:6848 | campuran / campuran | 32 / 32 px | -0.96 px | #282044 |
| Workshop Pemrograman Dasar (contoh) | 5:6851 | campuran / campuran | 16 / 19.2 px | -0.19 px | #282044 |
| UniPath | 5:6875 | campuran / campuran | 16 / 18.4 px | 0 px | #282044 |

## Varian responsif

Setiap sel memuat frame, ukuran konten di dalamnya, lalu tinggi kepala jika tersedia. Kolom warna mengikuti nama varian induknya. Tinggi konten dapat melebihi area yang tampak saat frame diklip. Pada web, gunakan konten yang dapat menyusut, susun ulang berdasarkan lebar, dan pertahankan urutan DOM. Dekorasi noninteraktif boleh dipotong tanpa memotong isi.

| Viewport | Agenda Kampus | Agenda Kampus · Gelap · 5-6795 |
| --- | --- | --- |
| 1920 × 1080 | [26:29018](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-29018) · 1280 × 860.19 · kepala 72 | [26:32602](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-32602) · 1280 × 860.19 · kepala 72 |
| 1366 × 768 | [26:36186](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-36186) · 1280 × 860.19 · kepala 72 | [26:39770](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-39770) · 1280 × 860.19 · kepala 72 |
| 768 × 1024 | [26:743](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-743) · 736 × 1171.34 · kepala 104 | [26:4327](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-4327) · 736 × 1171.34 · kepala 104 |
| 390 × 844 | [26:7546](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-7546) · 358 × 1381.53 · kepala 152 | [26:11130](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-11130) · 358 × 1381.53 · kepala 152 |
| 360 × 844 | [26:14714](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-14714) · 328 × 1444.53 · kepala 196 | [26:18298](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-18298) · 328 × 1444.53 · kepala 196 |
| 320 × 844 | [26:21882](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-21882) · 288 × 1458.53 · kepala 196 | [26:25466](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw/UniPath?node-id=26-25466) · 288 × 1458.53 · kepala 196 |

Ukuran blok turunan utama di dua ukuran uji. Koordinat x/y relatif pada blok masing-masing. Gunakan perubahan sumbu atau kolom yang terukur, jangan memperkecil halaman desktop sebagai satu gambar.

| Lebar frame | Blok | Anak, posisi x/y dan ukuran |
| --- | --- | --- |
| 1920 | Container | Hm page head (40, 48) 1120 × 83.19 · Hm filter bar (40, 163.19) 1120 × 44 · Agenda ed (40, 239.19) 1120 × 313 |
| 1920 | Footer | Container (40, 105) 1200 × 39 |
| 1920 | Header | Container (40, 17.5) 1200 × 36 |
| 768 | Container | Hm page head (0, 0) 736 × 134 · Hm filter bar (0, 150) 736 × 100 · Agenda ed (0, 266) 736 × 751.34 |
| 768 | Footer | Container (0, 0) 736 × 18 |
| 768 | Header | Container (0, 0) 736 × 104 |
| 390 | Container | Hm page head (0, 0) 358 × 158.19 · Hm filter bar (0, 174.19) 358 × 160 · Agenda ed (0, 350.19) 358 × 795.34 |
| 390 | Footer | Container (0, 0) 358 × 52 |
| 390 | Header | Container (0, 0) 358 × 152 |
| 320 | Container | Hm page head (0, 0) 288 × 158.19 · Hm filter bar (0, 174.19) 288 × 160 · Agenda ed (0, 350.19) 288 × 814.34 |
| 320 | Footer | Container (0, 0) 288 × 66 |
| 320 | Header | Container (0, 0) 288 × 196 |

## Constraints dan dekorasi

| Frame sumber | Ukuran inner | Horizontal / vertikal | Constraints | Motif dan ukuran |
| --- | --- | --- | --- | --- |
| 5:6795 | 1280 × 860.19 | FIXED / FIXED | MIN / MIN | Latar UniPath / lintasan · 57:398 · 72 × 45 · opacity 0.3 • Decoration / Directory Index · 41:340 · 160 × 56 |

Keluarkan lapisan dekoratif dari urutan fokus. Pertahankan urutan lapisan dan peran motif, khususnya pada ukuran ponsel yang ruangnya terbatas.

## Interaksi, aksesibilitas dan batas implementasi

Kategori dan contoh bulan Figma tunduk pada parameter aktual. Gunakan kegiatan terpublikasi, judul sebagai tautan detil dan label status sebagai teks. Pertahankan kosong, 404 dan layanan tidak tersedia.

Pertahankan satu H1, label kontrol, jalur keyboard dan indikator fokus yang terlihat. Susun konten sehingga label panjang dan keadaan kosong, validasi atau layanan gagal tetap dapat dibaca. Tautan dan CTA harus memiliki tujuan yang sesuai dengan akses pengguna. Gambar dan garis ilustratif dipisahkan dari kontrol, sedangkan status disampaikan lewat teks. Skenario data minimal, panjang, kosong, dan gagal tetap perlu dibandingkan di browser dengan ukuran yang cocok. Jarak breakpoint CSS di antara lebar kanvas belum disahkan oleh Figma.
