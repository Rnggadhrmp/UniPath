# Setup, startup dan pemulihan pameran

## Pisahkan lingkungan kerja

| Tujuan | Lingkungan dan komponen |
| --- | --- |
| Mengoperasikan booth | Gunakan instalasi Laragon yang ada, MySQL pameran `127.0.0.1:33511` dengan instans dan datadir sendiri, data `unipath_exhibition`, dan APK arsip. Instalasi ulang tidak dibutuhkan saat komponen masih sehat. |
| Menyiapkan checkout developer | Gunakan lockfiles dari repo, PHP sesuai manifest, Composer, Node/npm, dan Flutter/Dart/SDK yang kompatibel. Ikuti [setup backend](../SETUP_BACKEND.md) dan [setup mobile](../SETUP_MOBILE.md) dengan basis data kosong terisolasi. Periksa target sebelum migrasi dan gunakan fixture sintetis yang diotorisasi. |
| Memulihkan salinan | Gunakan snapshot yang cocok, restore ke database kosong pada instans terpisah, verifikasi hash dan data, lalu putuskan cutover dengan pemilik. Jangan menggabungkan data asli dan pameran otomatis. |

### URL dan akses

| Permukaan | Alamat |
| --- | --- |
| Beranda UniPath | [Portal](http://unipath.test/backend/public/) |
| Laravel health | [Health](http://unipath.test/backend/public/up) |
| Mahasiswa | [Masuk](http://unipath.test/backend/public/masuk) |
| Admin | [Masuk Admin](http://unipath.test/backend/public/admin/login) |
| Asisten lokal | [Asisten Kampus](http://unipath.test/backend/public/asisten) |
| USB di Standard | `http://127.0.0.1:18083/UniPath/backend/public/api/v1` pada perangkat |

Ambil akun sintetis mahasiswa dan Admin dari catatan privat pemilik yang sudah disetujui. Gunakan profil demo terisolasi dan dua tab. Identitas akun, kata sandi, token dan kode QR tetap di arsip privat. Hindari menampilkan halaman login berisi kredensial ketika proyektor sudah aktif. Jika sesi Android lama masih sah, gunakan sesi tersebut sesuai izin pemilik; jangan hapus data atau log out hanya untuk mengulang demo.

## Urutan startup

1. Masuk dengan profil Windows operator. Peluncur terdapat pada folder Startup pengguna, tetapi satu uji reboot menemukan peluncur tidak menjalankan MySQL pameran. Jadikan langkah manual sebagai prosedur. Jalankan `D:/laragon/data/UniPathExhibition/mulai-unipath.cmd`, lalu validasi instans melalui `mysql-unipath.ps1 -Action Status` pada folder yang sama. Port yang diharapkan 33511 dengan datadir `D:/laragon/data/UniPathExhibition/mysql-data`. Biarkan instance Laragon lain.
2. Periksa Apache Laragon dan nyalakan lewat Laragon bila belum aktif. Tunggu health HTTP 200, lalu buka direktori atau agenda untuk memeriksa koneksi ke data. Health route saja tidak membuktikan ketersediaan database. Tidak ada kebutuhan untuk mengubah aturan firewall atau membuka port MySQL.
3. Untuk Android USB, pakai kabel data, buka kunci RMX2001, periksa `adb devices -l`, dan selesaikan otorisasi USB debugging bila diperlukan. Gateway terpisah menargetkan aplikasi yang sama. Contoh perintah PowerShell pada mesin pameran:

~~~powershell
$uniPathHttpd = 'D:/laragon/bin/apache/httpd-2.4.68-260617-win64-vs18/bin/httpd.exe'
$uniPathGateway = 'D:/laragon/backup/UniPath-Pameran/Android/Prompt383/gateway-usb.conf'
& $uniPathHttpd -f $uniPathGateway -t
if ($LASTEXITCODE -eq 0) { & $uniPathHttpd -f $uniPathGateway -D FOREGROUND }
~~~

4. Pada terminal lain:

~~~powershell
$uniPathAdb = 'D:/Software/Android/platform-tools/adb.exe'
& $uniPathAdb devices -l
& $uniPathAdb -d reverse --list
# Jalankan perintah berikut hanya jika mapping 18083 belum ada.
& $uniPathAdb -d reverse --no-rebind tcp:18083 tcp:18083
~~~

Jika ada beberapa perangkat, pakai serial eksplisit sesuai hasil lokal. Periksa gateway loopback dan dari Standard buka gedung PUSAT-PAMERAN. URL API publik dan PNG harus kembali merespons. Saat selesai, lepas mapping `tcp:18083` yang dibuat untuk sesi tersebut dengan `adb -d reverse --remove tcp:18083`, lalu hentikan hanya terminal gateway terpisah. Saat kabel tersambung ulang, cek mapping sebelum menambahkannya ulang.

## APK, QR dan Pilot

| Artefak | Arsip lokal |
| --- | --- |
| Standard debug untuk USB, `id.ac.unp.unipath`, versi 1.0.0+1 | `D:/laragon/backup/UniPath-Pameran/Android/Prompt385/UniPath-Standard-Pameran-USB-ModelDimensi-debug.apk`. SHA-256 `7991E761072E8E8523AE7EEB6F9FD71F912DD7A9B2172268F8A6E1F855FA78B3`. |
| Pilot debug, `id.ac.unp.unipath.pilot`, versi 1.0.0+1 | `D:/laragon/backup/UniPath-Pameran/Android/Prompt386/UniPath-Pilot-terpasang-RMX2001.apk`. SHA-256 `24DC68EE4DE28DF3A41686046EA6B032FB5815B6EB20A5B68E53D707F6304F96`. |
| PNG, snapshot asli dan snapshot demo | Subfolder `Android/Prompt386/pilot/` di arsip yang sama, dengan panduan `pemulihan-snapshot.md`. |
| Kartu L1, L2, dan invalid | `android/qr/kartu-qr.html` dalam backup privat final. Buka untuk operator atau cetak seperlunya. |

Kedua paket terpasang berdampingan. Untuk booth, gunakan aplikasi yang telah dipasang. Pembaruan ulang memerlukan persetujuan, hash dan kecocokan tanda tangan. Jangan uninstall, kosongkan data, atau menimpa slot graf. Mode build pameran memakai `API_BASE_URL`, `UNIPATH_EXHIBITION=true` dan `UNIPATH_EXHIBITION_USB=true` pada Standard debug bila suatu saat perlu membangun ulang atas persetujuan. Kode mewajibkan HTTPS untuk Standard release. Arsip debug bukan jalur distribusi publik.

Untuk Pilot, pilih `UniPath-Exhibition-Pilot-Lantai-1.png` dari Unduhan, tekan **Muat Graf Tersimpan**, pilih **P1 · Akses lantai** dan A01 atau A02. Jika fingerprint tidak cocok, pilih PNG yang tepat. Snapshot cadangan adalah bahan pemulihan, sedangkan UI Pilot memuat satu slot internal; pakai panduan pengisian ulang editor yang telah diverifikasi jika slot rusak. Penyimpanan pengganti memerlukan persetujuan.

## Backup dan pemulihan

1. Cadangan akhir berada di `D:/laragon/data/UniPathExhibition/backups/Pameran-Final-20261209-204343/`. Pertahankan folder itu dan backup sebelumnya. Periksa SHA-256 `manifest-sha256.csv` terhadap `manifest.sha256`, lalu cocokkan setiap berkas dari CSV sebelum pemulihan. SHA-256 manifest cadangan pada verifikasi terakhir adalah `E855BAB4CBDFC231D89D40D73E172590351AAF4D21B3A632E7A463F1B275AE15`. Salinan portabel perlu akses terbatas dan penyimpanan terenkripsi.
2. Untuk SQL, gunakan instans MySQL 8.4 terpisah dengan datadir baru dan listener loopback pada port bebas. Verifikasi port, UUID dan target kosong sebelum impor `pameran.sql`. Uji jumlah/cek isi dan #26 dengan metode baca-saja. Uji 389 memakai 33512 dan sudah menutup instance uji. Jangan menyalin datadir aktif. Biarkan datadir, arsip dan konfigurasi lama tersedia untuk rollback.
3. Pada salinan pemulihan, ekstrak `source-checkpoint.tar`, lalu `media-dan-aset-web.tar` dan `dependensi-laravel.tar` dari backup ke dalam struktur `backend/`. Arsip media mencakup public build dan media privat. Pastikan lampiran privat tetap dilayani melalui rute berotorisasi. Jangan membuat akses web langsung ke folder privat.
4. Gunakan material `konfigurasi/` secara privat. Path lingkungan, identitas instance dan port perlu dicek sebelum pemakaian di mesin lain. Jangan mengirim berkas konfigurasi rahasia melalui chat atau Git. Untuk masalah startup, periksa log UniPath sendiri dan gunakan status launcher sebelum mencoba Start ulang.
5. Jika internet tidak tersedia, web lokal dan Standard USB tetap memerlukan Apache/MySQL laptop; gunakan Asisten deterministik. Saat laptop atau USB bermasalah dan tidak cepat pulih, gunakan Pilot offline dan tangkapan layar untuk menjelaskan segmen server yang tertunda.

Ikuti `pemulihan/lanjutkan-setelah-reboot.md` dalam arsip dan [runbook pameran](RUNBOOK-PAMERAN.md) untuk urutan uji dan presentasi.
