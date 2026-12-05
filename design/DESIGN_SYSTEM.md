# Sistem Desain UniPath Web

Spesifikasi visual ini bersumber dari layer Figma yang diinspeksi pada 5 Desember 2026 dan hasil render terpilih. Ukuran menggunakan px kanvas. Nilai numerik dibulatkan sampai dua desimal bila perlu. Nama token pada dokumen adalah peran CSS yang disarankan dari penggunaan yang terukur. Pemetaan ini tidak menyatakan bahwa semua warna adalah variabel Figma. Pedoman produk ada di [UI/UX Guidelines](../docs/09-UI-UX-Guidelines.md). Perilaku, akses dan data berasal dari [Laravel](FIGMA_TO_LARAVEL_MAPPING.md).

## Sumber dan cakupan

- Inventaris Figma memuat 40 induk di Page 1 dan 240 varian pada enam halaman ukuran. Dari inventaris itu disusun 15 spesifikasi layar/alur. Beranda, Dasbor, Masuk, Barang Hilang dan Notifikasi masing-masing mencakup komposisi alternatif bernama “Gelap” dan pasangan terangnya. Klasifikasi Ruang dan Ruang Saya memiliki dokumen sendiri karena komposisinya berbeda dari Cari Ruang dan Riwayat Reservasi.
- Ukuran, posisi, warna isi/garis, opacity, radius, efek, tipografi dan Auto Layout dibaca dari layer yang relevan. Ukuran varian, container, kepala dan blok turunan dibaca pada keenam viewport. Tabel layar menyatakan node yang dirender. Pemeriksaan visual manual dilakukan pada render prioritas dan cuplikan viewport, bukan seluruh kombinasi 280 frame.
- Empat referensi gambar lokal diperiksa. [Peta Kampus](references/FIGMA_PETA_KAMPUS_REFERENSI.md) cocok dengan komposisi peta konseptual di kanvas. `ui-dashboard-target.png` adalah inspirasi dashboard perangkat, `Screenshot 2026-11-23 155730.png` inspirasi antarmuka rute perangkat, dan `Denah Lantai Gedung Berwarna Pastel.png` denah ilustratif. Ketiganya tidak menetapkan desain final Laravel atau data gedung. Audit kompatibilitas sebelumnya dirujuk dalam dokumen Peta Kampus. Laporan lengkapnya tidak ditemukan sebagai dokumen terpisah di lingkup `design/` dan `docs/` yang diperiksa.
- Bukti warna, dimensi dan susunan di sini bukan pengukuran kesesuaian browser. Interaksi prototipe, nilai responsif di antara ukuran sampel, dan semua state runtime perlu diverifikasi saat integrasi.

## Identitas dan warna

Arah visual berupa kanvas off-white berlapis warna lavender tipis, teks plum, aksi indigo, permukaan putih, panel plum beraksen terang dan ornamen arsitektural di sudut. Pada mode gelap, gunakan kanvas hampir hitam-plum, permukaan violet, dan kontras teks terang. Pertahankan peran visual masing-masing bagian.

| Peran atau contoh | Terang | Gelap asli | Node bukti |
| --- | --- | --- | --- |
| Kanvas Beranda | `#F3F1F5` pada 0% → `#F8F7F4` pada 78% | `#181524` → `#15121F` pada posisi sama | `5:6067`, `5:8364` (layer dalam) |
| Isi hero | `#F1EDF6` → `#F8F7F4` | `#272037` → `#15121F` | `5:6069`, `5:8366` |
| Teks judul dan aksen hero | `#282044` dan `#4338CA` | `#EDEBF5` dan `#8B85F5` | H1 di `5:6073`, `5:8370` |
| Teks bantuan sampel terang | `#6B6880` | Ilustrasi gelap memakai `#8E89AA` | Blok hero, `5:8402` |
| Stage, baris layanan dan footer | `#FFFFFF` | `#1D1930` | `5:6099`, `5:6348`, `5:8396`, `5:8645` |
| Kartu utama layanan | `#282044` | `#2E2850` | `Svc main` pada `5:6140`, `5:8437` |
| Kartu Android | `#282044` | `#1D1930` | `5:6305`, `5:8602` |
| Tombol utama Beranda / sekunder | `#4338CA` / `#FFFFFF` | `#6F68E6` / `#252040` | `5:6078`, `5:8375` |
| Badge terbuka, teks / isi | `#0369A1` / `#E6F2F9` | `#5EB8E6` / `#0F2A3A` | `5:6203`, `5:8500` |
| Badge akademik, teks / isi | `#4338CA` / `#EAE8FC` | `#8B85F5` / `#2A2658` | `5:6217`, `5:8514` |
| Berhasil / peringatan / gagal | Permukaan `#E7F5EF` / `#FBF1E3` / `#FBEAEA` | Tersedia `#5EE0B0` pada `#10B981` alpha 0,14, peringatan Admin `#D97706` alpha 0,10 | `5:6998`, `5:7027`, `5:7006`, `5:9061`, `5:9123` |

Varian turunan `24:162` memakai kanvas `#191626 → #191625` dan hero `#292239 → #191625`. Badge akademik varian itu `#F6BD75` di atas `#322B46`. Dua arah gelap tersebut perlu keputusan komposisi per slice. Jangan melebur nilai dari dua induk ke satu pasangan tanpa membandingkan render. Nilai kontras perlu diukur pada tingkat komponen di browser.

## Tipografi

Semua gaya lokal berikut memakai Manrope. Angka dalam nama gaya menentukan bobot yang dimaksud, dengan Regular 400, Medium 500, SemiBold 600, Bold 700 dan ExtraBold 800. H1 hero naik dari 32/38 pada 320 px ke 40/48 pada desktop. Tracking persentase −1 setara `-0.01em` saat diterjemahkan ke CSS. Hero juga memiliki eyebrow 12/14,4 tracking 1,2 px dan paragraf 15/25,5 px. Di `portal.css` saat ini font yang dipakai Plus Jakarta Sans lokal, sehingga kecocokan Manrope memerlukan aset web berlisensi yang diverifikasi dan pembandingan ulang wrapping.

| Gaya Figma dalam `UniPath Web/` | Ukuran px | Tinggi baris px | Tracking |
| --- | ---: | ---: | ---: |
| Hero/40 Bold | 40 | 48 | -1% |
| Tombol/14 SemiBold | 14 | 19 | 0% |
| Status/12 Bold | 12 | 16 | 0% |
| Judul bagian/24 Bold | 24 | 29 | -1% |
| Tautan/13 SemiBold | 13 | 18 | 0% |
| Judul halaman/32 Bold | 32 | 38 | -1% |
| Tombol/13 SemiBold | 13 | 18 | 0% |
| Judul bagian/22 Bold | 22 | 26 | -1% |
| Isian/14 Regular | 14 | 19 | 0% |
| Label/14 SemiBold | 14 | 19 | 0% |
| Isian/13 Medium | 13 | 18 | 0% |
| Judul halaman/28 Bold | 28 | 34 | -1% |
| Judul kartu/20 ExtraBold | 20 | 27 | 0% |
| Bantuan/12 Regular | 12 | 16 | 0% |
| Bantuan/12 SemiBold | 12 | 16 | 0% |
| Judul kartu/18 Bold | 18 | 24 | 0% |
| Judul bagian/24 ExtraBold | 24 | 29 | -1% |
| Status/11 Bold | 11 | 15 | 0% |
| Judul kartu/16 ExtraBold | 16 | 22 | 0% |
| Judul halaman/28 ExtraBold | 28 | 34 | -1% |
| Judul kartu/16 Bold | 16 | 22 | 0% |
| Judul kartu/20 Bold | 20 | 27 | 0% |
| Tombol/15 SemiBold | 15 | 20 | 0% |
| Tautan/14 SemiBold | 14 | 19 | 0% |
| Judul halaman/32 ExtraBold | 32 | 38 | -1% |
| Isian/12 Regular | 12 | 16 | 0% |
| Isian/13 Regular | 13 | 18 | 0% |

## Skala layout dan komponen

Ukur dari induk tematis. Di Beranda desktop lebar luar 1280 di dalam viewport 1920/1366. Inner 1200 dan area editorial 1120 menghasilkan inset 40 bertingkat. Bagian editorial memakai inset atas 88 dan jarak judul-ke-konten 32. Pada ponsel, gutter 16 dan jarak antarblok sampel 16. Nilai ini berasal dari frame, sehingga desain final dapat memakai `max-width`, Grid/Flex dan ukuran intrinsik untuk mencapai perilaku setara. Jangan menetapkan tinggi dokumen berdasarkan bingkai viewport.

| Komponen | Pengukuran dan cara pakai |
| --- | --- |
| Header publik | Beranda terang 64 px, putih alpha 0,94 dan blur 24. Gelap asli 72 px, `#1D1930` alpha 0,92 dan blur 24. Gap logo 12, gap nav 4. Brand kiri, nav utama tengah, tema dan sesi kanan. Pertahankan pembeda aktif. Font mengikuti hierarki konteks. Gunakan menu yang dapat dibuka dan ditutup dengan keyboard apabila label tidak muat. |
| Footer | Beranda menggunakan empat kolom brand, Layanan, Informasi, Kontak, lalu baris legal dipisah garis. Tinggi sampel 322/330 px terang/gelap. Halaman internal seperti Agenda memakai footer ringkas. Di ponsel kolom bertumpuk. Tautan hanya jika punya tujuan aktif. |
| Theme Toggle | Set 184 × 120, varian 72 × 32 dengan radius luar 10, garis 1 di dalam, dua sel 31 × 26 radius 6 dengan gap 4 dan inset 3. Terang default `16:3`: putih / border `#D5D6DC` / sel aktif `#EAE8FC`. Hover `16:12`: `#F7F5FF`, sel `#E1DDFC`. Gelap default `16:21`: `#241F40`, border `#3A345B`, sel `#6F69E6`. Hover `16:30`: `#292342`, sel `#8178F0`. Pertahankan satu kontrol dengan nama/state dan target interaksi lebih lapang bila diperlukan. |
| Tombol dan tautan | Contoh CTA Beranda 44 px dengan radius 8. Aksi primer diisi indigo, sekunder, link dan chevron memakai penekanan lebih rendah. Gunakan tautan untuk navigasi dan tombol untuk aksi. |
| Kartu, daftar, badge | Gunakan kartu utama layanan radius 16 dan baris layanan radius 12, padding 25. Agenda berupa rangkaian baris divider, bukan kartu seragam. Badge memakai teks 11–12 Bold serta warna status sesuai fungsinya. |
| Form, kondisi kosong dan feedback | Label di luar input, contoh pada isi, pesan validasi terkait, aksi utama dipisah. Isi input terang putih (misalnya `5:6958`) dan formulir reservasi gelap memakai `#14122A` (misalnya `5:9072`). Contoh kosong berikon dan feedback positif/negatif terlihat di Notifikasi, Lost & Found dan Lapor Fasilitas. Render keadaan yang sesuai dengan data/hasil permintaan. |

Bukti render komponen tersedia di [Theme Toggle](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw?node-id=16-2), [Beranda terang](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw?node-id=5-6067), dan [Beranda gelap](https://www.figma.com/design/X9nYDw7ScWrpFdfEkfh5Jw?node-id=5-8364).

## Motif dekoratif

Ukuran berikut dari Beranda induk. Koordinat relatif ke bagian. Keduanya mewarisi komposisi layer dengan warna terang/gelap berbeda.

| Motif | Node terang / gelap | Ukuran, posisi, opacity grup | Bentuk terukur |
| --- | --- | --- | --- |
| atrium | `57:322` / `57:440` | 230 × 143,75, x=1046 y=4, 0,61 | Delapan vektor. Tiga bidang 179,69 × 86,25 bertumpuk, kontur interior, orb radial 64,69 × 64,69, garis 197,66 × 37,73 dan dua titik. |
| modul | `57:331` / `57:449` | 130 × 81,25, x=986 y=0, 0,48 | Empat vektor. Tiga bidang isometrik 101,56 × 48,75 disusun bertumpuk, dengan kontur interior 69,06 × 33,52. Kepala Layanan. |
| lintasan | `57:336` / `57:454` | 130 × 81,25, x=986 y=0, 0,48 | Tiga vektor. Garis rute bertingkat 111,72 × 21,33, stroke 1,42 dan dua titik berdiameter 5,08/6,09. Kepala Agenda. |
| teras | `57:340` / `57:458` | 130 × 81,25, x=986 y=0, 0,48 | Empat vektor dengan geometri terukur sama dengan modul pada sampel ini. Bertumpuk di kepala Direktori. Peran dan lokasi tetap dibedakan. |
| orbit | `57:345` / `57:463` | 158 × 98,75, x=958 y=534/536, 0,48 | Empat vektor. Lingkaran radial 44,44 px, garis 135,78 × 25,92 dan dua titik. Area kanan bawah Android. |

Bidang terang memakai `#AA9DCE` alpha 0,27/0,28 dan `#6352A0` alpha 0,24. Gelap memakai `#8178B7` serta `#B4A2EF` pada alpha yang sama. Titik sekunder bergeser dari `#A88775` ke `#E4D1BA`. Orb atrium dan orbit punya stop alpha 0,15 / 0,55 / 0,70 pada 0% / 72% / 100%. Tablet hero memakai atrium 206,08 × 128,8, ponsel 390/360/320 berturut-turut 82,34 × 51,46, 75,44 × 47,15 dan 66,24 × 41,40. Empat keluarga lain menggunakan ukuran kompak yang sama pada sampel ponsel, tetap di kanan bagian. Gambar ornamental diperlakukan sebagai SVG/CSS lokal dengan rasio, layer dan pewarnaan yang sama. Gunakan `aria-hidden` dan `pointer-events: none` pada ornamen. Simpan jalur informasi yang bermakna sebagai isi tersendiri beserta label.

## Aturan fidelitas untuk implementasi

1. Pilih induk tema dan varian target sebelum menulis CSS. Bekukan urutan bagian serta hubungan antarblok dari frame yang dipilih. Catat perbedaan antarvarian tema.
2. Pakai ukuran terukur untuk proporsi, tipografi, celah, permukaan, garis, radius, bayangan, dan komposisi ilustrasi. Gunakan HTML semantik dan CSS responsif. Hindari latar berupa screenshot, posisi absolut untuk isi, dan penggantian dengan kartu generik.
3. Gunakan aset lokal yang sah dan ornamen vektor yang ringan. Pastikan ilustrasi, data, dan kontrol dapat dibedakan. Pertahankan focal point saat reflow, serta uji label panjang.
4. Pakai route, data controller, aturan publikasi, otorisasi, validasi dan status server yang sudah ada. Sediakan keadaan kosong dan gagal di tempat struktur hasil yang sama, tanpa data contoh.
5. Cocokkan tangkapan layar Figma dan browser pada ukuran CSS 1920, 1366, 768, 390, 360 dan 320 dalam kedua tema. Bandingkan posisi judul, lebar kontainer, wrap, tinggi kartu, urutan, state, dekorasi, warna dan kontras. Catat selisih terukur, penyebab dan keputusan. Selisih visual bermakna menjadi temuan sampai dikoreksi atau disetujui.
6. Uji keyboard, hasil fokus, reflow 200% atau ekuivalen, pembaca layar, gambar dekoratif, nama kontrol dan status. Gunakan fitur yang tersedia dan fixture terisolasi untuk pembandingan. Tes fitur yang lulus tidak mewakili persetujuan visual.

## Spesifikasi layar

- [Beranda Publik](pages/PUBLIC_HOME.md)
- [Dashboard Mahasiswa](pages/STUDENT_DASHBOARD.md)
- [Direktori Lokasi](pages/LOCATION_DIRECTORY.md)
- [Cari dan Reservasi Ruang](pages/CLASSROOM_FINDER.md)
- [Agenda Kampus](pages/CAMPUS_AGENDA.md)
- [Lapor Fasilitas](pages/FACILITY_REPORTS.md)
- [Barang Hilang dan Ditemukan](pages/LOST_FOUND.md)
- [Pusat Notifikasi](pages/NOTIFICATIONS.md)
- [Masuk Mahasiswa](pages/STUDENT_LOGIN.md)
- [Detail Ruang](pages/ROOM_DETAILS.md)
- [Riwayat Reservasi](pages/RESERVATION_HISTORY.md)
- [Peta Kampus](pages/CAMPUS_MAP.md)
- [Ruang Saya dan Riwayat](pages/MY_ROOMS.md)
- [Klasifikasi Ruang](pages/ROOM_AVAILABILITY.md)
- [Reservasi Ruang](pages/RESERVATION_FORM.md)
