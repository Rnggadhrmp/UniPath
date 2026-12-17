# Serah terima final UniPath

**UniPath — Your Campus Journey** · Smart Campus Assistant untuk prototipe akademik FT UNP

## Acuan pameran 18 Desember 2026

**GO untuk demonstrasi lokal. Distribusi publik belum disetujui.** Ikuti [panduan panggung](PANDUAN-DEMO-UNIPATH.md). Catatan 16 Desember dan sebelumnya adalah riwayat. Versi +3, angka tes lama, dan hasil sementara Admin di bawah tidak berlaku untuk paket sekarang.

### Produk dan implementasi

- Laravel dan MySQL mengelola publikasi, otorisasi, agenda, jadwal, persetujuan reservasi, laporan, notifikasi, profil dan pemulihan berbantuan staf. Portal Blade/Vite dan Admin memakai sesi dan CSRF. Android Flutter/Riverpod memakai API v1 dengan token Sanctum. Pertahankan desain Admin saat ini.
- Beranda tamu menampilkan Pixel Intro sekali per tab pada kunjungan awal yang memenuhi syarat. Penentuan sebelum tampilan pertama mencegah kilasan Beranda. Showcase delapan fitur dimulai dari tangga FTK61, mendukung geser dan tema, tanpa tautan distribusi.
- Standard menghadirkan Smart Space Discovery, Smart Reservation, komponen formulir bersama, agenda, barang hilang, laporan, notifikasi, profil dan Asisten Kampus. FTK61 di Home dan Jelajah khusus mode pameran. Delapan foto bergerak otomatis selama sekitar 23 detik dengan panduan panah, jeda, kontrol kecepatan dan putar ulang. Ini simulasi fotografis lokal tanpa kamera atau pelacakan posisi. FTK61 tidak memiliki rekaman ruang API terverifikasi. Denah 2D Pusat Layanan Pameran dan Dijkstra lokal tetap terpisah.
- Bukti direktori kerja saat integrasi terakhir mencakup Laravel 393 tes dan 6.655 asersi (SQLite memori), Flutter 282 tes, analisis tanpa temuan. RMX2001 Android 11 menjalankan Standard 1.0.0+8, tujuan Multimedia dan denah manual A01. Chrome 119 menampilkan Pixel Intro tanpa kilasan Beranda, delapan slide dalam dua tema, gulir dan putaran dua arah. Pengurangan gerak diuji melalui DevTools. Pemindaian QR fisik dan pinch tetap ditunda.

### Reproduksi dan pemulihan

[Manifes per commit](MANIFES-EXPO-FINAL.tsv) mencatat checksum tiap tahap termasuk berkas yang berubah dua kali. Hash teks memakai LF. Baris manifes sendiri memakai tanda hubung untuk menghindari hash rekursif. Direktori lokal berikut berada di luar Git. Jangan membagikan arsip mentah atau memublikasikan APK.

- Akar bukti laptop adalah `C:/Users/lenovo/.codex/visualizations/2026/12/02/01a23654-7ce4-7a20-aaed-6a83e34fa5a5`. APK terverifikasi berada di `Multimedia-V4/Flutter8/UniPath-Standard-1.0.0+8.apk` relatif ke akar itu. SHA-256 `CC3853DC499CC628B6F1B8FE2AB21F075ECBCE934A26315127E6AD68AA7D096F`. Bukti Chrome ada di `Showcase-Final/RMX/`.
- Git memuat kode, SVG ruang UniPath dan 16 WebP promosi yang ditinjau dari RMX2001. Reservasi berasal dari +5, tujuh pasang lain dari +8. Pixel Intro mengadaptasi acuan interaksi The UI Edit dengan aset UniPath. Periksa izin kode referensi, merek dan gambar sebelum distribusi lebih luas.
- Delapan foto sumber Detail Ruangan MM memuat orang atau kendaraan. Izin publikasi ulang belum terkonfirmasi. PNG referensi Pilot juga memerlukan pemeriksaan hak. Keduanya wajib disediakan secara lokal untuk regresi lengkap. Pada checkout baru yang berizin, dari akar repo jalankan PowerShell berikut. Jika arsip tidak tersedia, minta salinan dari pemilik. Jangan mengganti foto atau PNG secara acak.

```powershell
$bukti = 'C:/Users/lenovo/.codex/visualizations/2026/12/02/01a23654-7ce4-7a20-aaed-6a83e34fa5a5'
$lokal = Join-Path $bukti 'Final-Checkpoint-18/Lokal'
Import-Csv docs/final/MANIFES-EXPO-FINAL.tsv -Delimiter "`t" | Where-Object Tahap -eq Lokal | ForEach-Object {
    $src = Join-Path $lokal $_.Berkas
    $hash = (Get-FileHash -LiteralPath $src -ErrorAction Stop).Hash
    if ($hash -ne $_.SHA256) { throw "Checksum arsip tidak cocok" }
    if (Test-Path -LiteralPath $_.Berkas) {
        if ((Get-FileHash -LiteralPath $_.Berkas).Hash -ne $hash) { throw "Konflik berkas lokal" }
    } else {
        New-Item -ItemType Directory -Force -Path (Split-Path $_.Berkas) | Out-Null
        Copy-Item -LiteralPath $src -Destination $_.Berkas
    }
}
Set-Location mobile
flutter pub get
flutter analyze
flutter test
flutter build apk --debug --flavor standard -t lib/main.dart --build-number=8 --dart-define=API_BASE_URL=http://127.0.0.1:18083/UniPath/backend/public/api/v1 --dart-define=UNIPATH_EXHIBITION=true --dart-define=UNIPATH_EXHIBITION_USB=true
```

Build menghasilkan APK lokal, tanpa pemasangan. Hash di atas mengidentifikasi artefak terpasang. Untuk web gunakan dependensi terkunci di salinan terisolasi, jalankan `composer install`, `npm ci`, `npm run build` dan `php vendor/bin/phpunit` dari `backend/` dengan konfigurasi pengujian SQLite memori. Jangan gunakan database pameran untuk tes. Untuk meninjau versi lama, ekspor commit dasar `28c4667` ke direktori kosong terpisah. Jangan menimpa direktori kerja, menurunkan versi APK atau memulihkan basis data hanya untuk membatalkan perubahan antarmuka.
## Riwayat 16 Desember 2026

### Keputusan akhir produk

**GO untuk demonstrasi lokal 18 Desember 2026 dengan posisi awal manual. Distribusi produksi masih diblokir.** User Web V4 dan Android V4 selesai dalam lingkup proyek. Desain Admin yang ada dipertahankan dan rencana desain ulang penuh Admin V4 dibatalkan. Halaman pemulihan mahasiswa memakai formulir, panduan dan tema Admin yang ada. Kebijakan identitas, penerbitan dan pencabutan kode tetap sama.

Laravel dan MySQL menjadi sumber data dan otorisasi. Portal mahasiswa serta Admin menggunakan Blade, Vite, sesi dan CSRF. Layanan meliputi direktori, agenda, pencarian ruang berbasis jadwal, reservasi dengan persetujuan, laporan fasilitas, barang hilang, notifikasi, profil dan pemulihan berbantuan petugas. Standard Flutter memakai API v1 dengan Sanctum dan menghitung rute Dijkstra secara lokal. Pilot adalah cadangan graf luring satu lantai. Asisten memakai pencarian kampus lokal untuk demo.

[Daftar periksa dan urutan demo](PANDUAN-DEMO-UNIPATH.md) mencakup akun sintetis, startup, USB dan pemulihan. Pada 16 Desember ADB mendeteksi RMX2001 terotorisasi dengan Standard 1.0.0+3 serta reverse 18083. Health dan kedua akses direktori gedung melalui Laragon dan gateway memberi HTTP 200. Kedua direktori memuat PUSAT-PAMERAN. Alur fisik dan Pilot merujuk bukti sebelumnya.

### Checkpoint Admin final

Commit lokal `c27a8f390645ef0031278307977f753c56c6895a` melengkapi `5c0bd7d674272f7f741b1162b377508417c80cb3`. [Manifes 51 berkas](MANIFES-ADMIN-FINAL.tsv) mencatat status sebelum commit, jalur dan SHA-256 berkas lokal sebelum normalisasi akhir baris Git. Hash lisensi Manrope sudah memperhitungkan penghapusan satu spasi akhir baris 21 tanpa perubahan isi hukum.

- Cakupan meliputi layout, partial, halaman manajemen, pemulihan, drawer, CSS utama beserta delapan impor, font dan lisensi, serta kedua ilustrasi login. Rute dan pengendali pemulihan sudah ada di commit induk.
- Dua kasus autentikasi memakai judul dashboard saat ini serta pemeriksaan POST, CSRF, throttle login dan guard Admin saat logout. Tampilan dashboard memasok pesan inventaris kosong yang sudah dituntut tes. Tampilan dan tes gedung membedakan arsip simulasi hanya-baca dari data aktif serta memeriksa kerahasiaan jalur denah.
- Salinan commit induk ditambah tepat 51 berkas dengan dependensi lokal lulus Vite dan 144 tes terfokus (1.889 asersi, SQLite memori), termasuk empat kasus Admin yang gagal pada commit induk. Regresi lengkap direktori kerja setelah perapian pemulihan sebelumnya lulus 393 tes Laravel (6.615 asersi). Flutter lulus 258 tes dengan PNG lokal yang dijelaskan di bawah. Regresi lengkap tidak diulang saat pemeriksaan akhir.

**GO untuk demo lokal 18 Desember menggunakan posisi awal manual. Distribusi produksi masih diblokir.** Induk rangkaian checkpoint V4 adalah `26d27b87efe2c6e3a805116f8c4a385542a039e1` pada `codex/unipath-checkpoint`. Catatan 9 Desember dan bagian historis di bawah tidak mencakup seluruh perubahan V4.

### Standard terpasang dan bukti versi

RMX2001 (Android 11) menyimpan hanya Standard `id.ac.unp.unipath` 1.0.0+3 dan Pilot `id.ac.unp.unipath.pilot` 1.0.0+1. Empat varian QA telah diarsipkan dan dihapus dari perangkat. Pembaruan Standard mempertahankan UID 10133 dan sesi mahasiswa. Jangan mengganti Pilot atau menghapus data aplikasi untuk mengulang demo.

- APK debug lokal `C:/Users/lenovo/.codex/visualizations/2026/12/02/01a23654-7ce4-7a20-aaed-6a83e34fa5a5/Android-Guest-V4/Konsolidasi/Splash-V4/UniPath-Standard-V4-3.apk`
- SHA-256 APK dan paket terpasang `2778DFD1B89769F88836CE70C7A3E715C90AC65B561E91F7F8D4B49E2BE289DF`. Lembar perbandingan dan log tersedia di folder yang sama. Untuk mereproduksi konfigurasi dari `mobile/`, gunakan `flutter build apk --debug --flavor standard -t lib/main.dart --build-number=3 --dart-define=API_BASE_URL=http://127.0.0.1:18083/UniPath/backend/public/api/v1 --dart-define=UNIPATH_EXHIBITION=true --dart-define=UNIPATH_EXHIBITION_USB=true`.
- Sebelumnya Android menampilkan bitmap logo saat peluncuran dan Flutter memulai logo pada opasitas 45%. Tema khusus Standard kini memakai Deep Plum sampai frame pertama, dengan ikon sistem transparan pada API 31+. Flutter memulai logo dari nol setelah 260 ms, disusul judul pada 520 ms. Tidak ada penundaan paksa. Mode pengurangan gerak langsung menampilkan identitas. Pembukaan dingin dan kembali ke proses aktif diperiksa di Android 11. Interval frame ADB tidak seragam. Android 12+ baru diperiksa melalui resource APK.

### Prosedur operator

1. Jalankan `D:/laragon/data/UniPathExhibition/mulai-unipath.cmd` setelah masuk Windows. Periksa MySQL pameran pada loopback 33511, Apache Laragon dan [health](http://unipath.test/backend/public/up). Ikuti [prosedur USB](OPERASI-DAN-PEMULIHAN.md). Gunakan kabel data, debugging USB yang diizinkan dan satu RMX2001. Pertahankan sesi sintetis yang ada.
2. Periksa gateway sebelum menjalankannya lagi. Gunakan konfigurasi `D:/laragon/backup/UniPath-Pameran/Android/Prompt383/gateway-usb.conf` dan `adb reverse --no-rebind tcp:18083 tcp:18083` hanya bila pemetaan belum ada. Pastikan GET `http://127.0.0.1:18083/UniPath/backend/public/api/v1/buildings` menghasilkan 200 dan PUSAT-PAMERAN. Jangan gunakan port G2 18089 untuk Standard.
3. Buka UniPath Standard debug 1.0.0+3. Dari Jelajah pilih Pusat Layanan Pameran dan A01. Ketuk titik koridor di Lantai 1 untuk rute satu lantai. Untuk lintas lantai, pilih Lantai 2, konfirmasi, ketuk titik koridor dekat ujung kanan, lalu ikuti arahan tangga dan konfirmasi tampilan Lantai 1. A adalah awal dan B tujuan. Denah konseptual dan ketersediaan berdasarkan jadwal. Gunakan data yang tersedia, hindari transaksi demo. Asisten memerlukan login. Pilihan pertanyaan mengisi draf. Jangan kirim ke penyedia eksternal.
4. Cadangan offline memakai UniPath Pilot 1.0.0+1. Pilih PNG asli `Download/UniPath-Exhibition-Pilot-Lantai-1.png`, lalu **Muat Graf Tersimpan**. Pilih Akses lantai ke A01 atau A02. Jangan simpan ulang atau hapus graf. Graf satu lantai, lima simpul dan empat sisi. Arsip pemulihan ada di `D:/laragon/backup/UniPath-Pameran/Android/Prompt386/pilot`.
5. Setelah review pemilik selesai, lepas hanya pemetaan demo dengan `adb reverse --remove tcp:18083`. Hentikan gateway khusus lewat Ctrl+C di terminal foreground miliknya. Untuk proses tersembunyi, cocokkan PID dari gateway.pid dan argumen konfigurasi persis sebelum menghentikan pohon proses itu saja. Jangan hentikan Apache utama. Periksa kembali port dan pemetaan. Panduan PowerShell lokal tersedia di GATEWAY-STANDARD.md dalam folder Konsolidasi.

### Bukti dan batas verifikasi

- RMX2001 hanya menyimpan Standard dan Pilot. Verifikasi terdahulu mencakup mahasiswa sintetis, sesi setelah restart, kedua tema, akses layanan, profil, kapsul Asisten dan rute satu lantai. Riwayat akun kosong. Pada 16 Desember rute manual Lantai 2 ke A01 melalui tangga menampilkan 14 titik. Penanda tetap sejajar saat zoom tombol. Pemilik melewati QR dan pinch fisik serta menunda pemilihan foto.
- Regresi pada working tree sebelum pemisahan commit lulus dengan 258 tes Flutter setelah perbaikan splash, analisis bersih dan 393 tes Laravel dengan 6.615 asersi di SQLite memori. Hasil ini mencakup perubahan lokal yang mungkin dikecualikan dari checkpoint. Uji terpisah memakai Dijkstra Flutter dan snapshot Pilot yang cocok dengan HP menghasilkan dua sambungan ke A01 dan tiga ke A02. Tidak ada pemilihan PNG ulang di HP pada sesi ini.
- Login dan pembatasan dosen diuji melalui API terisolasi. Pergantian akun dan isolasi avatar diuji dengan penyedia Flutter sintetis. Keduanya belum diuji langsung pada Standard dengan sesi mahasiswa dipertahankan. Tes StudentAccountTest dan StudentRecoveryTest memastikan GET /akun dengan versi sesi lama menghasilkan 403 setelah perubahan atau pemulihan kata sandi. Status kejadian historis tidak tersimpan di log server yang ditemukan.
- Bukti privat berada di folder lokal Android-Guest-V4/Konsolidasi/Final-Android-V4-20261216 di luar repositori. Gunakan SHA256SUMS.txt dan akun Windows pembuat untuk membuka salinan DPAPI. Jangan memasukkan artefak atau data privat ke Git. Rilis masih memerlukan HTTPS, penandatanganan resmi dan pengujian APK rilis. Gemini live belum diverifikasi.

### Reproduksi checkpoint lokal V4 sebelum commit Admin

Pengujian terpisah pada salinan sumber sampai `0a28c42` memakai dependensi lokal. Vite dan analisis Flutter lulus. Laravel dengan SQLite memori meluluskan 389 dari 393 tes (6.597 asersi). Empat kegagalan Admin menyangkut teks SIMULASI, middleware rute POST, teks inventaris kosong dan judul data navigasi. Perubahan Admin di luar pemulihan mahasiswa tetap terpisah. Jangan menyamakan hasil ini dengan regresi direktori kerja lengkap.

Flutter dari Git meluluskan 245 dari 258 tes. Untuk 13 tes Pilot, sediakan referensi lokal `design/references/Denah Lantai Gedung Berwarna Pastel.png` (SHA-256 `9C789C401479F804A1B5C06205003CADC7F91A2412608563CF41EC5AB85786B3`). Dengan berkas itu 258 tes lulus. PNG tidak disertakan karena hak aset masih perlu ditinjau sesuai manifes kandidat rilis.

## Riwayat 9 Desember 2026

**Baseline aplikasi:** branch `codex/unipath-checkpoint`, commit `35d4262eed5f8889bf6603cfa757bfe4b7de0fa4`. Referensi `main` dan `origin/main` lokal yang diperiksa sama-sama `a602c2bde88e3b440f362a033cc57ea5eaa4bdb3`.

## Mulai dari dokumen yang tepat

| Kebutuhan | Rujukan |
| --- | --- |
| Melanjutkan pengembangan dan menilai cakupan | [Arsitektur, fitur, alur bisnis dan rekonsiliasi rancangan](ARSITEKTUR-DAN-FITUR.md) |
| Menyalakan booth, setup checkout baru, menyiapkan APK atau memulihkan aplikasi | [Operasi dan pemulihan](OPERASI-DAN-PEMULIHAN.md) |
| Menjelaskan bukti, ketidakpastian, dan keputusan GO | [QA, checkpoint, dan keterbatasan](QA-DAN-KETERBATASAN.md) |
| Menjalankan demo, membaca naskah, memeriksa perlengkapan | [Runbook pameran dan naskah dua presenter](RUNBOOK-PAMERAN.md) |
| Menulis pengantar laporan atau materi presentasi | [Ringkasan akademik](RINGKASAN-AKADEMIK.md) |

## Keadaan yang diserahkan

- Satu aplikasi UniPath dengan Student Web, Admin Web, API Laravel, MySQL pameran dan Android Standard. Pilot adalah alat pengembangan dan cadangan denah offline satu lantai. APK pameran yang telah diperiksa adalah build debug untuk lingkungan USB terkendali.
- URL utama `http://unipath.test/backend/public/`. MySQL pameran `127.0.0.1:33511`, skema `unipath_exhibition`. Gateway Standard berada di `127.0.0.1:18083` dengan ADB reverse. Pemulihan memakai prosedur yang telah diuji pada instans loopback lain.
- Rekaman yang dihitung setelah reboot: 6 gedung, 37 ruang, 101 jadwal, 13 acara, 18 reservasi, 17 laporan fasilitas, 12 entri Lost & Found, 6 klaim, dan 52 notifikasi. Ini adalah data demonstrasi; jumlah total tidak sama dengan jumlah item terpublikasi. Denah PUSAT-PAMERAN merupakan model konseptual.
- Reservasi sintetis #26 untuk A01 pada 10 Desember 2026, 16.00–16.30 WIB, dipertahankan sebagai contoh riwayat. Terakhir terlihat disetujui di tiga permukaan, dengan tiga keputusan dan dua notifikasi yang masih belum dibaca. Pameran menggunakan pembacaan rekaman tersebut.
- Prioritas Asisten Kampus adalah jalur lokal. Pemrosesan Gemini bersyarat pada persetujuan dan ketersediaan provider; penerimaan live versi final belum diverifikasi. Contoh aman selama demo adalah “Cari lokasi PUSAT-PAMERAN” dan “Cari agenda 2026-12-18”.
- Riwayat keputusan awal, dokumen desain dan handover lokal tetap dapat dirujuk. `docs/HANDOVER.md` dan `UNIPATH_CHATGPT_HANDOVER.md` adalah catatan lokal lama. Gunakan bukti dengan nomor prompt, waktu, dan skenario yang relevan.

## Instruksi developer atau agen penerus

1. Baca [AGENTS.md](../../AGENTS.md) dan periksa branch, HEAD, indeks, perubahan terlacak, serta berkas lokal sebelum bekerja. Pertahankan direktori desain, keterampilan, dokumen lokal, kandidat backup, APK terpasang, dan arsip snapshot. HEAD di atas adalah identitas baseline; bandingkan keadaan aktual jika sudah ada checkpoint baru.
2. Untuk perilaku sistem, periksa [rute web](../../backend/routes/web.php), [rute API](../../backend/routes/api.php), request/service dan migration yang relevan, lalu tes terkait. Gunakan [panduan rekonsiliasi](ARSITEKTUR-DAN-FITUR.md#rekonsiliasi-dokumen) saat narasi lama tidak cocok dengan perilaku akhir.
3. Pisahkan kerja fitur dan pengujian dari lingkungan pameran. Pakai database development kosong atau restore terisolasi yang diotorisasi. Jangan menjalankan perintah setup otomatis, migrasi, seeder atau tindakan destruktif pada database pameran atau institusi. Data pameran tetap menjadi sumber bersama untuk web dan Standard.
4. Gunakan akun sintetis yang telah disetujui melalui catatan privat pemilik. Pertahankan sesi browser pemilik dan sesi perangkat, termasuk pemisahan peran dan ruang lingkup endpoint Android. Perlakukan serial perangkat, bukti pribadi, kartu QR, token dan konfigurasi sebagai artefak lokal terbatas.
5. Pertahankan feature freeze sampai pemilik menyetujui pekerjaan baru. Bila gladi berikutnya menemukan masalah, catat cara reproduksi dan bukti; ajukan perubahan terkecil beserta batas regresinya. Aktivasi provider eksternal, pemasangan APK, perubahan jaringan, operasi yang menulis data, serta checkpoint baru memerlukan otorisasi sesuai tugas.
6. Setelah pameran, calon pekerjaan adalah peta terverifikasi jika ada akses dan persetujuan, pengujian produksi serta aksesibilitas perangkat, dan kesiapan rilis Android. Prioritaskan kebutuhan pengguna sebelum perluasan fitur. UniPath berfokus pada perjalanan dan layanan kampus dengan sistem akademik/e-learning yang tetap terpisah.

## Serah terima untuk dua developer

- **Developer Laravel:** tinjau pemasangan backup dan pemulihan, otorisasi Admin/mahasiswa, migrasi pada instans pengujian, kunci reservasi/publikasi, dan consent serta kuota Asisten.
- **Developer Flutter:** cocokkan metadata APK arsip, endpoint USB, identitas Standard/Pilot, QR dan konfirmasi transisi, serta fingerprint PNG dan graf Pilot. Rujuk hasil fisik yang memang sudah dicatat.
- **Persetujuan bersama:** pastikan URL, akun sintetis, skenario 11:30, catatan keterbatasan, dan artefak booth bisa digunakan oleh operator. Lakukan checkpoint dokumentasi hanya setelah pemilik meninjau manifest.

## Catatan teknis untuk instalasi lain

- Backend menerbitkan token mobile baru dengan masa berlaku 30 hari secara bawaan dan membatasi login API secara independen per identitas dan per IP. TTL lama tetap opsional agar sesi yang sudah ada tidak berakhir mendadak. Rencanakan pemberlakuan TTL lama dan pencabutan token saat pemulihan akun. Kontrak dan variabel lingkungan ada di [Spesifikasi API](../08-API-Specification.md).
- Terapkan migrasi penambahan indeks `uq_reservations_mobile_request` sebelum membuka jalur API dengan ID pengajuan. Lakukan verifikasi di MySQL staging terisolasi. Klien lama tetap dapat mengirim tanpa ID. Flutter mempertahankan penanganan hasil kirim tak pasti dengan pemeriksaan riwayat.
- Tes MySQL 8.4 lokal menggunakan datadir baru pada loopback. Buktinya meliputi migrasi, dua proses API serentak, constraint unik dan lokasi laporan, akses pemilik, alur pembatalan, serta pemulihan dump sintetis ke skema terpisah. Basis data pameran dan konfigurasi produksi tetap berada di luar cakupan.
- Sebelum distribusi, verifikasi kebijakan proxy dan cache limiter di hosting, penandatanganan resmi, endpoint HTTPS yang dapat dijangkau, serta alur kritis pada APK rilis. Pengujian fisik dan USB untuk perubahan ini masih tertunda.
