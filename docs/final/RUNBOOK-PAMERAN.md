# Runbook pameran UniPath — 18 Desember 2026

**Waktu panggung:** 11:30 + 0:30 cadangan. **Hasil gladi:** alur teknis sudah dijalankan; naskah dua presenter belum dibaca dengan pengukuran stopwatch. Gunakan rekaman demo yang sudah ada secara baca-saja.

## Siapkan booth

1. Nyalakan MySQL pameran manual, periksa Apache/Laragon, health HTTP 200 dan satu halaman data. Siapkan Chrome dengan tab Beranda, Mahasiswa, Admin. Gunakan akun sintetis dari catatan privat. Buka [Admin #26](http://unipath.test/backend/public/admin/reservations/26) sebagai tab siap tampil.
2. Hubungkan Standard RMX2001 melalui USB. Pastikan gateway satu-satunya pada loopback 18083 dan reverse untuk port yang sama. Pemilihan titik awal manual merupakan jalur utama gladi. QR dapat dipertunjukkan bila kamera dan kartu siap.
3. Siapkan PNG Lantai 1 di Unduhan, slot Pilot yang sudah terverifikasi, kartu QR dan tangkapan layar lokal untuk cadangan. [Setup dan pemulihan](OPERASI-DAN-PEMULIHAN.md) memuat perintah dan lokasi.
4. Siapkan charger laptop/HP, kabel USB data cadangan, perangkat tampilan/adaptor, kartu QR L1/L2/invalid, pengatur waktu, dan catatan akun privat. Simpan media pemulihan terenkripsi bila dibawa. Tutup informasi login dan lampiran pribadi dari layar proyektor.

## Navigasi, input, dan hasil yang diharapkan

| Menit | Pembicara dan aksi | Bukti atau jalan cadangan |
| --- | --- | --- |
| 00:00–01:00 | A. Beranda → Lokasi → **Pusat Layanan Pameran**, kode PUSAT-PAMERAN. | Direktori dan hierarki gedung/lantai/ruang. Cadangan [detail lokasi](http://unipath.test/backend/public/lokasi/PUSAT-PAMERAN). |
| 01:00–02:25 | A. Mahasiswa → **Cari ruang**, gedung Pusat Layanan Pameran, 18-12-2026, 14.00–15.00 WIB, kapasitas minimal 8. | Gladi menampilkan 24 kandidat; 28 dari 32 ruang yang memenuhi filter memiliki jadwal tercatat. Contoh Diskusi Merapi, Diskusi Rinjani, Forum Arunika. Slot pengganti tersedia di bawah. |
| 02:25–04:55 | B. Standard → Navigasi Kampus → Pusat Layanan Pameran → **A01 Presentasi Arunika**. Tunjuk asal manual dekat MASUK pada denah. Pindah ke L2, pilih asal manual di L2 dan ikuti **Tampilkan Lantai 1 → Lanjutkan**. QR L2 adalah alternatif asal saat kamera tersedia. | PNG dan rute konseptual tampil, petunjuk melalui tangga, dialog konfirmasi dan denah L1. Bila USB gagal, gunakan tangkapan rute lintas lantai dan Pilot di bagian akhir. Bila QR gagal, kembali ke asal manual. |
| 04:55–06:25 | A+B. Standard → Reservasi Ruangan → A01 **10 Desember 16.00–16.30 WIB**. Buka #26 pada Admin dan [riwayat mahasiswa](http://unipath.test/backend/public/riwayat-reservasi/26). | Status Disetujui dan jejak keputusan. Pilih baris tanggal 10 agar tidak tertukar dengan pengajuan A01 lainnya. Tampilkan riwayat yang sudah ada. |
| 06:25–07:50 | A. [Riwayat laporan](http://unipath.test/backend/public/riwayat-laporan) → **Proyektor meredup** → daftar [Admin laporan](http://unipath.test/backend/public/admin/reports). Buka [Barang hilang](http://unipath.test/backend/public/barang-hilang) dan detail terpublikasi. | Contoh laporan menunggu verifikasi dan entri barang terpublikasi. Jika waktunya cukup, tunjukkan daftar moderator. Hindari membuka bukti privat di proyektor. |
| 07:50–08:55 | A. [Agenda](http://unipath.test/backend/public/acara) tanggal 18, lalu [Notifikasi](http://unipath.test/backend/public/akun/notifikasi) → **Reservasi disetujui** terkait #26. | Tunjukkan daftar tanpa mengubah status belum dibaca. Jika acara selesai, gunakan *Lampau* atau kueri tanggal di Asisten. |
| 08:55–09:40 | B. [Asisten](http://unipath.test/backend/public/asisten) → **Cari lokasi PUSAT-PAMERAN**. Opsional **Cari agenda 2026-12-18**. | Hasil melalui pemrosesan lokal. Jika masukan bebas meminta klarifikasi, kembali ke frasa uji atau ke tautan direktori/agenda. Jangan setujui pengiriman eksternal. |
| 09:40–11:30 | B. Pilot offline: PNG L1 → **Muat Graf Tersimpan** → **P1 · Akses lantai** → A01, lalu A02 bila waktunya cukup. A menutup dengan manfaat dan batas. | Satu lantai, A01 dua sambungan, A02 tiga. Jika isolasi ditunjukkan pada perangkat yang sama, lepas hanya mapping sesi, matikan Wi-Fi dalam mode pesawat, lalu pulihkan kondisi awal setelah demo. Jangan menekan Simpan Graf. |
| 11:30–12:00 | Cadangan. | Persingkat perpindahan layar atau tampilkan bukti lokal. |

## Pilihan tanggal dan konteks

- Periode jadwal aktif 1–31 Desember 2026. Pada gladi 18 Desember jatuh pada Jumat dengan 20 jadwal aktif hari Jumat dan tanpa pengecualian bertanggal 18 pada data yang diperiksa. Gunakan **18 Des 16.00–17.00** jika slot pertama lewat, atau **19 Des 10.00–11.00** jika sore. Pada gladi keduanya menghasilkan 24 dan 28 kandidat dengan gedung/kapasitas yang sama. Ketika waktu mulai sudah lewat, kontrol pengajuan bisa tidak tersedia. Jelaskan bahwa jumlah kandidat mengikuti data tercatat.
- Agenda WIB 18 Desember: Tur Ruang Pameran 08.00–08.45, Sesi Orientasi Pengunjung 08.15–08.45, Lokakarya Peta Indoor 10.00–10.45, Klinik Asisten Kampus 12.00–12.45, dan Temu Pengunjung Pameran 14.00–14.45. Kelima ditemukan lewat kueri tanggal saat gladi. Status mendatang/lampau mengikuti waktu.
- Reservasi #26 adalah riwayat 10 Desember. Tidak perlu persetujuan ulang atau duplikasi transaksi; laporan/klaim juga memakai contoh sintetis yang sudah ada.
- Bukti visual, kartu QR privat, checklist siap cetak, dan naskah lengkap gladi ada di lokasi 389/390 pada [indeks arsip](QA-DAN-KETERBATASAN.md#indeks-arsip-lokal). Jika ada gangguan lampu, internet atau proyektor, jalur lokal dan kartu cetak tetap bisa dipakai selama layanan laptop tersedia. Pilot menyediakan alur peta satu lantai bila layanan lokal gagal.

## Naskah ringkas dua presenter

- **A, pembuka dan ruang:** “Informasi ruang, jadwal, serta tindak lanjut fasilitas sering tersebar. UniPath menyatukannya dari satu beranda. Setelah menemukan gedung, mahasiswa bisa mencari kandidat ruang berdasarkan periode dan kapasitas. Hasil ini berasal dari jadwal yang tercatat.”
- **B, indoor:** “Simpul mewakili titik yang bisa dilalui dan sambungan mewakili perpindahan. Dijkstra memperbarui biaya kumulatif terkecil hingga mencapai tujuan. Tangga menghubungkan lantai, dan aplikasi meminta konfirmasi untuk berpindah tampilan. Ini denah konseptual dengan jarak yang belum disurvei.”
- **A+B, reservasi:** “Ini riwayat #26 dari satu pengajuan Android. Admin sudah meninjau dan menyetujuinya. Student Web dan Android membaca keputusan yang sama dari Laravel. Saat memproses persetujuan, server memeriksa ulang konflik.”
- **A, layanan:** “Laporan fasilitas dapat ditelusuri oleh pemilik dan ditindaklanjuti oleh Admin. Barang terpublikasi dan agenda dapat dibuka pengunjung. Notifikasi mahasiswa menunjukkan keputusan tanpa perlu mengulang pengajuan.”
- **B, asisten dan fallback:** “Kueri lokasi yang dikenali dijalankan lokal, kemudian Laravel mengambil fakta dari MySQL. Jika USB atau backend tidak tersedia, Pilot menghitung rute satu lantai dari PNG dan graf yang telah tersimpan.”
- **A, penutup:** “UniPath membantu mahasiswa menemukan ruang dan memahami status layanan. Pameran membuktikan integrasi alur dengan data sintetis dan menampilkan batas data apa adanya.”

## Akhiri sesi booth

Pertahankan status #26 dan notifikasi. Tutup sesi browser demo menurut kebutuhan operator, tanpa menyentuh sesi pemilik. Pulihkan radio perangkat. Lepas hanya reverse 18083 yang dibuat untuk sesi dan hentikan gateway terpisah. Pertahankan data, backup, APK terpasang dan konfigurasi.
