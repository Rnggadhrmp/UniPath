# Ringkasan akademik UniPath

**UniPath — Your Campus Journey** adalah prototipe Smart Campus Assistant untuk konteks akademik Fakultas Teknik Universitas Negeri Padang (FT UNP). Pameran 18 Desember 2026 memperagakan sistem dengan data sintetis dan denah konseptual.

## Latar belakang, masalah, dan tujuan

Informasi lokasi ruang, jadwal penggunaan, kegiatan, serta tindak lanjut layanan kampus dapat tersebar di berbagai sumber. Pengunjung membutuhkan orientasi yang cepat; mahasiswa perlu mencari kandidat ruang dan mengikuti status pengajuan; operator memerlukan satu tempat untuk menerbitkan data dan memproses permintaan. UniPath menghubungkan kebutuhan tersebut melalui situs publik dan mahasiswa, panel Admin, serta Android. Cakupan layanan kampus ini melengkapi sistem akademik dan e-learning yang sudah ada.

## Fitur dan teknologi

UniPath memadukan direktori gedung/lantai/ruang, navigasi indoor, pencarian berbasis jadwal, reservasi dengan persetujuan Admin, laporan fasilitas, Lost & Found, agenda, dan notifikasi. Asisten Kampus menjawab pola pencarian Indonesia yang dikenal lewat jalur deterministik. Integrasi Gemini dibatasi oleh persetujuan dan validasi; fakta hasil pencarian berasal dari basis data UniPath. Pilot adalah alat pengembangan dan cadangan navigasi lokal satu lantai.

Laravel menyediakan REST API, Student Web dan Admin Web; MySQL menyimpan data bersama; Flutter merender denah dan menghitung rute di perangkat Android. Otorisasi dan konsistensi bisnis dikendalikan di server. Admin dan mahasiswa memakai sesi browser independen, sedangkan perangkat Android memakai Sanctum untuk akses privat.

## Algoritme dan contoh integrasi

Dijkstra memakai simpul dan sambungan graf untuk mencari jalur dengan biaya kumulatif minimum di antara titik yang valid. QR atau pilihan manual menentukan titik awal. Sambungan antarlantai menghasilkan segmen dan petunjuk transisi. Peragaan reservasi #26 membuktikan pengajuan Android, keputusan Admin, dan pembaruan yang terlihat pada Student Web serta Android. Integrasi ini memungkinkan data serta status yang sama dibaca melalui beberapa antarmuka.

## Manfaat, batasan, dan pengembangan

Manfaat prototipe ini adalah mengurangi perpindahan sumber informasi saat mencari ruang, memperjelas status layanan, serta mendukung peragaan peta lokal ketika server tidak tersedia. Denah pameran masih konseptual. Pencarian ruang bergantung pada jadwal tercatat dan tidak mengukur okupansi fisik. Pilot bekerja satu lantai, Standard pameran berbentuk APK debug melalui USB, dan penerimaan Gemini live final belum diverifikasi. Hasil pameran tidak menyatakan kesiapan produksi.

Potensi lanjutan mencakup survei denah dengan persetujuan, peningkatan cakupan jadwal dari sumber yang sah, verifikasi aksesibilitas fisik dan berbagai perangkat, serta penguatan rilis dan pengujian integrasi MySQL. Pengembangan mengikuti hasil evaluasi pemilik dan menjaga fokus pada navigasi serta layanan kampus.

[Bukti dan keterbatasan](QA-DAN-KETERBATASAN.md) · [Arsitektur dan inventaris](ARSITEKTUR-DAN-FITUR.md)
