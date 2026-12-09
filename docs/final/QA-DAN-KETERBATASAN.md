# QA, checkpoint, dan keterbatasan

**Baseline aplikasi** `35d4262eed5f8889bf6603cfa757bfe4b7de0fa4`. **Pameran 18 Desember 2026** GO dengan prosedur startup MySQL manual. Penyusunan dokumen final menggunakan bukti yang sudah ada tanpa menjalankan ulang tes aplikasi atau mengubah lingkungan.

## Bukti yang diverifikasi pada saat pelaksanaan

| Bukti | Hasil | Lingkup dan batas |
| --- | --- | --- |
| Prompt 377K | 190 tes Student Web terfokus, 2.964 asersi lulus | Bukti historis sebelum consent kontekstual akhir. Tidak dijumlahkan dengan suite lain. |
| Prompt 379 dan 379A | 56 skenario Chrome; 88 tes terfokus dan 1.009 asersi pada checkpoint | Bukti UI dan consent/konteks lokal serta adapter dengan mock. Angka 88/1.009 berasal dari log checkpoint, bukan ringkasan kerja sebelumnya. |
| Prompt 387 | 189 tes Flutter lulus, analisis bersih, cek format delapan berkas tanpa perubahan; 57 tes Laravel terfokus dan 768 asersi pada SQLite memori; PHP lint pada cakupan checkpoint lulus | Tidak ada klaim seluruh rangkaian Laravel lulus. Pint melaporkan temuan baseline [Building.php](../../backend/app/Models/Building.php) pada tujuh fixer, termasuk line ending, indentasi dan urutan import. |
| Prompt 384–385, Android Standard fisik | RMX2001 Android 11/API 30. Bukti pemindaian QR valid lantai 2; valid lantai 1 dan invalid menurut observasi pemilik. Pinch/pan dan konfirmasi lintas lantai diuji | Bukti historis sebelum APK ModelDimensi akhir. Kamera pada 389–390 sengaja tidak diulang; API QR dan navigasi manual tetap diperiksa. |
| Prompt 385, reservasi #26 | Android mengajukan satu reservasi sintetis A01 untuk 10 Desember 2026 pada 16.00–16.30 WIB; Admin meninjau dan menyetujui; status dan notifikasi terlihat di Android dan Student Web | Bukti transaksi asli. Prompt 389/390 memeriksa ulang secara baca-saja; 3 keputusan dan 2 notifikasi tetap belum dibaca. |
| Prompt 386 dan 386A | Standard ModelDimensi dipasang in-place pada perangkat yang disetujui; sesi pulih, denah dan rute manual tampil. Pilot menyimpan graf demo satu kali dengan persetujuan, membuka proses baru, memuat PNG, lalu menghitung A01 dan A02 tanpa backend | Pilot memakai 5 simpul dan 4 sambungan, hanya satu lantai. Snapshot asli dan demo diarsipkan. Pinch fisik Pilot belum ditunjukkan dalam pemeriksaan 386A. |
| Prompt 388 | Audit lintas platform, health HTTP 200, Git, listener dan hash arsip diperiksa | Pembacaan lingkungan dan bukti, bukan pentest atau pengujian ulang perangkat. |
| Prompt 389, cadangan | 30 berkas dicocokkan dengan manifest SHA-256; pemulihan SQL pada instans terpisah loopback 33512, 39 tabel cocok berdasarkan jumlah baris dan checksum. APK, snapshot, PNG, dan media diperiksa | Basis data aktif dibaca, bukan ditulis. Cadangan mencakup checkpoint, SQL, media publik/privat, konfigurasi, APK, QR dan pemulihan. |
| Prompt 389, reboot | Boot Windows dibuktikan. Startup otomatis MySQL gagal pada uji tersebut; peluncur manual berjalan dan identitas DB cocok. Apache sudah aktif melalui Laragon. | HTTP 200, dua sesi web independen, data dan media, Asisten lokal, Standard USB dan Pilot offline diperiksa setelah reboot. Tidak perlu mengulang reboot saat serah terima. |
| Prompt 390, gladi | Tujuh segmen browser lulus. Standard membuka rute lintas lantai dan #26. QR API valid L1/L2 dan invalid 404. Pilot offline A01 dan A02 lulus. Pencarian dan agenda 18 Desember diperiksa | Kamera fisik tidak dijalankan atas pilihan pemilik. Alokasi naskah 11:30 + 0:30. Pembacaan dua presenter dengan stopwatch belum diukur. |

Untuk 387, log asli tersedia di `%TEMP%/UniPath-Prompt387-QA/` selama masih disimpan. Keterbatasan historis SQLite tercatat pada `laravel-auth-api.log` arsip Android Prompt 383: sintaks MySQL `DROP CHECK` untuk `chk_report_location` tidak kompatibel dalam skenario migrasi SQLite tersebut. Hasil suite yang lebih sempit tidak menutup celah itu.

## Indeks arsip lokal

| Bukti / salinan | Lokasi pada workstation |
| --- | --- |
| Audit lengkap 388 | `D:/laragon/backup/UniPath-Pameran/Audit-Prompt388/audit-unipath.md` dan `audit-unipath.html` |
| Sesi fisik 385, galeri dan #26 | `D:/laragon/backup/UniPath-Pameran/Android/Prompt385/matriks-qa.md`, `galeri.html`, `reservasi-e2e/laporan.md` |
| Penerimaan Pilot 386A | `D:/laragon/backup/UniPath-Pameran/Android/Prompt386/penerimaan-pilot-386a.md` |
| Cadangan 389 | `D:/laragon/data/UniPathExhibition/backups/Pameran-Final-20261209-204343/`, terutama `bukti-verifikasi.json`, `manifest-sha256.csv` dan `pemulihan/` |
| Reboot 389 | `D:/laragon/data/UniPathExhibition/backups/QA-Pasca-Reboot-389-20261209/laporan.md` beserta bukti Chrome dan perangkat |
| Gladi 390 | `D:/laragon/data/UniPathExhibition/backups/Gladi-Prompt390-20261209/`, terutama `hasil-gladi.md`, `gladi-web.json`, `pilot-gladi.json`, naskah dan checklist cetak |

Arsip memiliki cakupan akses lokal. Gunakan laporan tersanitasi untuk dibagikan. Buktikan ketersediaan folder pada workstation penerus sebelum mengandalkan tautan historis.

## Checkpoint utama yang sudah ada

| Commit | Isi |
| --- | --- |
| `35d4262` | Endpoint pameran Android, isolasi sesi per endpoint, dan representasi graf/denah konseptual |
| `4910019` | Klarifikasi kontekstual dan persetujuan provider bersyarat |
| `06d5d5e` | Konsolidasi Asisten percakapan dan penyempurnaan Student Web |
| `9360ad1` | Gemini dengan pengamanan kuota dan konfigurasi |
| `19143b9` | Sesi web Admin dan mahasiswa yang independen |
| `d92b0b9` | Pembatasan akses Laragon ke rute/aset publik |
| `a8fbad7` | Perbaikan serialisasi sambungan graf navigasi |
| `3276994`, `2bc1ecd`, `42d7cf2`, `8cd044a`, `2ed402a` | Aksesibilitas reservasi/dialog dan penyempurnaan modul Android |

## Batas yang dibawa ke pameran dan setelahnya

- **Operasional lokal:** nyalakan MySQL manual setelah login Windows, cek Laravel, lalu gateway USB. Tidak ada perubahan firewall untuk pameran. Listener layanan lain dan jangkauan jaringan publik tidak disertifikasi.
- **Peta:** denah konseptual dan QR demonstrasi. Belum ada bukti survei untuk lokasi fisik atau jarak. GPS outdoor/PDR tidak digunakan untuk pameran. Pilot menyediakan fallback satu lantai tanpa QR/lintas lantai.
- **Smart Spaces:** kandidat serta konflik yang diketahui dihitung dari jadwal tercatat; kelengkapan dan okupansi fisik tidak terukur. Pengajuan tetap memerlukan keputusan Admin.
- **Asisten:** hasil lokal dan jalur consent/mocks dibuktikan. Penerimaan Gemini live final, kuota/status tagihan saat ini, dan cakupan DLP produksi belum dibuktikan. Gunakan frasa deterministik untuk pameran dan jangan kirim masukan privat.
- **Android:** Standard USB ModelDimensi adalah APK debug untuk demo terkendali. Perangkat yang diuji Android 11. Rilis publik, audit penandatanganan produksi, variasi perangkat, dan verifikasi aksesibilitas penuh masih di luar cakupan. Layar lama tertentu memiliki fallback terang.
- **QA:** keterbatasan SQLite dan Pint tetap terbuka. Pengukuran kontras perangkat, TalkBack dan zoom browser native tidak memiliki bukti kelulusan menyeluruh. Ada profil akademik yang belum lengkap pada penyiapan historis; isi kekosongan hanya dari sumber sah dan dengan persetujuan.
