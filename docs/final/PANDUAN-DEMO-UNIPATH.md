# Panduan demo UniPath untuk dosen

**18 Desember 2026 · Target 7 menit.** Gunakan Standard 1.0.0+8 dan backend pameran di laptop. Waktu per bagian merupakan perkiraan. [Runbook pameran](RUNBOOK-PAMERAN.md)

### Cek sebelum menyalakan proyektor

- [ ] Periksa daya, kabel data, Apache Laragon dan MySQL `unipath_exhibition` di 33511. Pastikan health dan direktori memberi 200 serta Pusat Layanan Pameran terlihat.
- [ ] Pisahkan browser tamu, [mahasiswa](http://unipath.test/backend/public/akun) dan [Admin](http://unipath.test/backend/public/admin/login). Masuk secara privat hanya dengan akun sintetis pameran berizin. Jika akses tidak tersedia, gunakan bukti yang sudah disamarkan.
- [ ] Pastikan RMX2001 berstatus `device`, gateway dan reverse 18083 serta 18084 sesuai. Buka gedung dan denah dari Standard. Pertahankan sesi aktif. Jangan arahkan Standard ke G2.
- [ ] Siapkan Pilot 1.0.0+1 dengan PNG asli `Download/UniPath-Exhibition-Pilot-Lantai-1.png`. Jangan timpa graf tersimpan.
- [ ] Periksa [Asisten](http://unipath.test/backend/public/asisten) dan [pemulihan mahasiswa](http://unipath.test/backend/public/admin/pemulihan-mahasiswa). Jangan menampilkan daftar identitas, menerbitkan atau mencabut kode.

## Sebelum presentasi

- Siapkan laptop dengan Laragon, kabel **data** USB, RMX2001 yang sudah memasang **UniPath** (`id.ac.unp.unipath`), dan akses proyektor. Siapkan tab [Portal](http://unipath.test/backend/public/), [Lokasi Pusat Layanan Pameran](http://unipath.test/backend/public/lokasi/PUSAT-PAMERAN), [Agenda](http://unipath.test/backend/public/acara), dan [Barang hilang](http://unipath.test/backend/public/barang-hilang).
- Dapatkan persetujuan operator sebelum memakai akun demo atau membuka materi G2. Jika Standard sudah memulihkan sesi aktif, pertahankan sesi itu. Bila demonstrasi mode tamu atau halaman login tidak bisa dilakukan tanpa logout, tampilkan halaman publik dan [Masuk Mahasiswa](http://unipath.test/backend/public/masuk) di browser terpisah.
- Siapkan Pilot yang sudah terpasang, PNG Lantai 1 di Unduhan dan bukti rute lokal. Cek awal mengandalkan pemilihan posisi manual. Pemindaian fisik QR dilewati. [Arsip APK dan pemulihan Pilot](OPERASI-DAN-PEMULIHAN.md#apk-qr-dan-pilot)

## Startup berurutan

**1. MySQL pameran, lalu Apache Laragon.** Buka PowerShell. Periksa status sebelum memanggil peluncur. Port pameran khusus adalah loopback `33511`; identitas datadir dan database diperiksa oleh skrip yang sudah ada.

```powershell
Set-Location 'D:/laragon/data/UniPathExhibition'
.\mysql-unipath.ps1 -Action Status
# Jalankan dua baris berikut hanya jika instans pameran berhenti.
# Jika ada listener dengan identitas berbeda, hentikan preflight dan periksa konflik.
.\mulai-unipath.cmd
.\mysql-unipath.ps1 -Action Status
```

Periksa Apache di Laragon. Jika berhenti, nyalakan **Apache** melalui Laragon dan biarkan instans MySQL lain pada keadaan semula. Dari direktori repo, cek health dan satu endpoint yang membaca basis data.

```powershell
Set-Location 'D:/laragon/www/UniPath'
curl.exe --noproxy '*' -fsS -o NUL -w "%{http_code}`n" 'http://unipath.test/backend/public/up'
curl.exe --noproxy '*' -fsS -o NUL -w "%{http_code}`n" 'http://unipath.test/backend/public/api/v1/buildings'
```

Keduanya harus memberikan HTTP 200. Buka direktori publik dan pastikan **Pusat Layanan Pameran** tampil.

**2. Gateway khusus USB.** Di terminal tersendiri, cek bahwa port 18083 belum dipakai. Jika sudah dipakai, cocokkan pemilik listener dengan proses gateway resmi dan gunakan kembali hanya bila sesuai. Pertahankan terminal gateway sepanjang demo.

```powershell
Set-Location 'D:/laragon/backup/UniPath-Pameran/Android/Prompt383'
Get-NetTCPConnection -LocalPort 18083 -State Listen -ErrorAction SilentlyContinue
$demoHttpd = 'D:/laragon/bin/apache/httpd-2.4.68-260617-win64-vs18/bin/httpd.exe'
$demoGateway = Join-Path (Get-Location) 'gateway-usb.conf'
& $demoHttpd -f $demoGateway -t
if ($LASTEXITCODE -eq 0) { & $demoHttpd -f $demoGateway -D FOREGROUND }
```

Pada terminal lain, konfirmasi listener `127.0.0.1:18083`, lalu cek rute publik melalui gateway.

```powershell
Get-NetTCPConnection -LocalPort 18083 -State Listen | Select-Object LocalAddress,LocalPort
curl.exe --noproxy '*' -fsS -o NUL -w "%{http_code}`n" 'http://127.0.0.1:18083/UniPath/backend/public/api/v1/buildings/5/graph'
```

**3. RMX2001 dan reverse.** Colok kabel, buka kunci, dan pilih **Izinkan** jika dialog debugging untuk laptop ini muncul. Lanjutkan dengan `-d` hanya ketika RMX2001 merupakan satu-satunya perangkat USB berstatus `device`. Jika ada lebih dari satu perangkat, gunakan `-s` dengan serial yang Anda cocokkan secara lokal.

```powershell
Set-Location 'D:/laragon/www/UniPath'
$demoAdb = 'D:/Software/Android/platform-tools/adb.exe'
& $demoAdb devices -l
& $demoAdb -d shell pm path id.ac.unp.unipath
& $demoAdb -d reverse --list
# Jalankan hanya jika mapping untuk 18083 belum ada.
& $demoAdb -d reverse --no-rebind tcp:18083 tcp:18083
& $demoAdb -d reverse --list
```

`pm path` harus menemukan paket Standard. Di launcher, ketuk **UniPath**. Endpoint Standard USB pada HP adalah `http://127.0.0.1:18083/UniPath/backend/public/api/v1`. Bukti paling cepat bahwa rantai USB bekerja adalah membuka detail Pusat Layanan Pameran dan memuat denah.

**4. Chrome HP melalui USB.** Pertahankan gateway yang sudah berjalan. Pastikan kedua listener hanya di loopback. Jika 18084 kosong, buka terminal PowerShell tersendiri pada laptop demo dan gunakan konfigurasi lokal berikut. Bila port dipakai proses lain atau konfigurasi hilang, gunakan browser laptop.

```powershell
$httpd = 'D:/laragon/bin/apache/httpd-2.4.68-260617-win64-vs18/bin/httpd.exe'
$web = 'C:/Users/lenovo/.codex/visualizations/2026/12/02/01a23654-7ce4-7a20-aaed-6a83e34fa5a5/Android-Guest-V4/USB-Web-18084/web-mobile.conf'
if (-not (Get-NetTCPConnection -LocalPort 18084 -State Listen -ErrorAction SilentlyContinue)) {
    Set-Location (Split-Path $web)
    & $httpd -f $web -t
    if ($LASTEXITCODE -eq 0) { & $httpd -f $web -D FOREGROUND }
}
```

Di terminal ADB setelah memeriksa daftar reverse, jalankan `& $demoAdb -d reverse --no-rebind tcp:18084 tcp:18084` hanya bila belum ada. Buka [Beranda HP](http://127.0.0.1:18084/UniPath/backend/public/) di tab baru tanpa fragmen untuk Pixel Intro. Buka kunci Chrome secara privat. Gunakan [langsung Showcase](http://127.0.0.1:18084/UniPath/backend/public/#android) bila waktu sempit. Port 18083 hanya untuk API Standard.

## Panduan panggung 5–7 menit

| Menit | Tindakan dan hasil yang diperlihatkan |
| --- | --- |
| 0:00–0:45 | Di tab tamu baru buka Beranda, pilih **Masuk ke UniPath**, gulir ke Showcase dan geser dari tangga ke pintu laboratorium. |
| 0:45–1:45 | Standard → kartu FTK61 → **Mulai Navigasi AR**. Perlihatkan perjalanan otomatis delapan foto sampai pintu. Jelaskan bahwa ini simulasi foto lokal tanpa pelacakan langsung. |
| 1:45–3:20 | Kembali ke Jelajah → Pusat Layanan Pameran → A01. Buka denah indoor, pilih titik awal manual di dekat **MASUK** dan A01 sebagai tujuan. Tunjukkan garis rute yang mengikuti koridor. “Dijkstra mencari jalur dengan total bobot terkecil pada graf. Denah dan bobot jalur ini konseptual.” |
| 3:20–4:15 | Kembali ke Beranda. Buka **Agenda**, ganti ke **Kalender**, dan pilih tanggal 18 Desember 2026. Jika acaranya telah lewat, periksa periode lampau. |
| 4:15–5:00 | Buka **Barang hilang** dari Beranda, pilih entri terpublikasi, dan berhenti di informasi publik. |
| 5:00–5:45 | Tunjukkan pencarian ruang, riwayat reservasi dan akses pelaporan di sesi mahasiswa. Buka pengelolaan Admin tanpa mengambil keputusan. |
| 5:45–6:40 | Di Standard pilih Asisten Kampus dari tengah navigasi. Gunakan pencarian lokal “Cari agenda 2026-12-18”. Tampilkan hasil aktual atau keadaan kosong. Jangan setujui pengiriman eksternal. |
| 6:40–7:00 | Ringkas manfaat layanan terpadu dan batas navigasi konseptual. |

Pencarian ruang menggunakan jadwal tercatat sebagai dasar kandidat, bukan sensor atau pengukuran okupansi. Alur reservasi tetap membutuhkan keputusan Admin. Jangan mengirim reservasi, laporan, klaim, atau menandai notifikasi pada database pameran untuk kebutuhan presentasi.

## Bukti dan batas yang disampaikan

| Status | Cakupan |
| --- | --- |
| PASS · pemeriksaan 12 Desember 2026 | MySQL pameran sudah aktif dan identitasnya cocok. Apache/Laravel memberi 200 pada health, Beranda, Admin login, detail gedung, Agenda, Barang hilang, halaman Masuk dan direktori API. Dua aset build portal teruji 200. |
| PASS · gateway laptop | Konfigurasi valid. Gateway berhasil mulai pada loopback 18083 dan menyajikan graf konseptual dengan 58 simpul, 57 sisi dan A01. PNG kedua lantai memberi 200, dan endpoint autentikasi privat menolak tamu dengan 401. Gateway uji dihentikan kembali. |
| PASS · otomatis Flutter | Delapan tes terfokus Dijkstra lulus, termasuk bobot terendah dan rute lintas lantai. Hasil ini berasal dari tes lokal. |
| PASS · fisik historis Standard | Eksplorasi tamu, detail gedung, route manual, denah, rute lintas lantai, Agenda, dan Lost & Found publik pernah diverifikasi pada RMX2001. Riwayat integrasi #26 telah dipertahankan. Jalur panggung di tabel perlu gladi singkat pada perangkat sebelum tampil. |
| PASS · bukti G2 historis | Terdapat 13 skenario API sintetis dan sesi fisik terdahulu pada **paket QA terisolasi** yang memverifikasi login/profil mahasiswa dan dosen, pemulihan sesi, logout, ketersediaan, reservasi dan pembatalan, laporan fasilitas, Lost & Found/klaim serta status baca notifikasi. Bukti API dan UI berasal dari pengujian terpisah. |
| PASS · konektivitas 16 Desember 2026 | RMX2001 terotorisasi, Standard 1.0.0+3 dan reverse 18083 terdeteksi. Health, API gedung dan gateway memberi 200. Interaksi perangkat memakai bukti sebelumnya. Empat paket QA sudah dilepas. |
| NOT RUN · pemindaian QR fisik | Dilewati untuk sesi ini. Gunakan posisi awal manual. |

Untuk sesi dosen, gunakan bukti historis jika G2 tidak bisa dijalankan. Tampilkan tangkapan yang telah diperiksa redaksinya dan jelaskan bagian yang berasal dari API atau UI perangkat. Bukti UI QA lama berada di `%TEMP%/UniPath-Authenticated-Device-Current/hasil.md` dan folder `screens/`. Bukti API ada di `%TEMP%/UniPath-Prompt349-Device-Backend-QA/g2-current-flow-results.json`. Jangan tampilkan berkas pendukung yang memuat data akses. Dua temuan historis pada pesan klaim duplikat dan kontras bilah status punya koreksi lokal yang belum dikonfirmasi ulang pada perangkat. Pengujian ulang G2 interaktif membutuhkan paket QA kompatibel, koneksi G2 yang terverifikasi, dan fixture sintetis yang sesuai tanggal demo.

## Pemulihan dan shutdown

| Gejala | Tindakan aman |
| --- | --- |
| Health gagal atau halaman data kosong | Periksa Apache, lalu status dan identitas MySQL pameran. Jika health sudah 200 tetapi halaman data gagal, cek koneksi database, log lokal, dan endpoint direktori. Jangan migrasi, seed, atau mengganti basis data untuk mengejar demo. |
| USB kosong atau `unauthorized` | Gunakan kabel data, buka kunci, cek dialog otorisasi, dan ulangi `devices -l`. Setelah reconnect, periksa mapping dengan `reverse --list` sebelum membuat ulang. |
| API gateway gagal | Cek syntax, listener loopback, dan HTTP langsung dari laptop. Bila 18083 dimiliki proses lain atau mapping berbeda, jangan ambil alih. Pindah ke web dan bukti rute. |
| Asisten gagal | Buka Agenda di web lokal atau gunakan bukti tersamarkan. Jangan aktifkan Gemini. |
| Denah atau rute gagal | Periksa gedung, lantai, posisi awal dan tujuan. Di Pilot pilih PNG asli Lantai 1 → **Muat Graf Tersimpan** → **P1 · Akses lantai** → A01 atau A02. Jika graf tidak cocok, gunakan bukti lokal tanpa menyimpan ulang. Pilot hanya untuk satu lantai. |

Jika khusus dibuat untuk sesi, lepas reverse web dengan `& $demoAdb -d reverse --remove tcp:18084` dan hentikan terminal web sesi dengan Ctrl+C. Biarkan layanan yang sebelumnya aktif tetap berjalan.

Lepas **hanya** mapping yang dibuat untuk sesi presentasi. Hentikan terminal gateway sesi dengan **Ctrl+C** dan pastikan 18083 tidak lagi mendengarkan. Hentikan Apache lewat Laragon hanya jika dinyalakan khusus untuk demo dan operator memastikan tidak ada pemakai lain. Bila MySQL pameran dinyalakan khusus untuk demo, hentikan lewat skrip resmi agar berhenti dengan prosedur database yang sesuai.

```powershell
# Jika mapping ini dibuat khusus untuk sesi dan perangkat masih tersambung.
& 'D:/Software/Android/platform-tools/adb.exe' -d reverse --remove tcp:18083
& 'D:/Software/Android/platform-tools/adb.exe' -d reverse --list
# Setelah Ctrl+C di terminal gateway sesi, pemeriksaan berikut seharusnya kosong.
Get-NetTCPConnection -LocalPort 18083 -State Listen -ErrorAction SilentlyContinue
# Jika MySQL pameran dinyalakan khusus untuk demo dan sudah tidak dipakai.
Set-Location 'D:/laragon/data/UniPathExhibition'
.\mysql-unipath.ps1 -Action Stop
```

Pada pemeriksaan ini Apache utama dan MySQL sudah berjalan sejak awal, sehingga keduanya dibiarkan aktif. Pemulihan data dan instalasi aplikasi tetap mengikuti prosedur terpisah. [Operasi dan pemulihan](OPERASI-DAN-PEMULIHAN.md)
