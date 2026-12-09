# QR Navigation dan Penerbitan Demo

> Untuk booth, gunakan kartu QR yang sudah ada dan [operasi final](final/OPERASI-DAN-PEMULIHAN.md). Instruksi penerbitan historis di bawah bukan langkah startup, dan konfigurasi database awalnya berbeda dari instans pameran.

Dokumen ini menjelaskan alur QR Navigation yang diimplementasikan UniPath dan prosedur operasional untuk QR simulasi. Data gedung dan checkpoint demo adalah **SIMULASI**, bukan hasil survei kampus.

## Alur scan

- Pemindaian QR tersedia dari pemilihan titik awal atau peta. Izin kamera diminta saat halaman pemindai dibuka; kamera dihentikan ketika hasil diterima dan dilepas saat halaman ditutup.
- Scanner menerima QR yang berisi kode 1–128 karakter dari huruf, angka, `_`, atau `-`. QR berisi URL/payload lain tidak dibuka otomatis.
- Flutter mengirim kode ke `GET /api/v1/qr/{code}`. Endpoint publik hanya menyelesaikan checkpoint aktif pada graph/floor/building yang dapat diakses publik; gedung draft tidak dapat digunakan melalui jalur ini.
- Endpoint dibatasi **30 permintaan per menit per IP** sebagai default sementara. Respons `429` harus ditangani dengan retry tertunda atau pemilihan posisi manual. Nilai ini dapat dikonfigurasi dan perlu ditinjau sebelum deployment.
- Flutter mencocokkan `building_id`, `floor_id`, `node_id`, dan `graph_version` terhadap graph yang sedang dipakai, serta memastikan node aktif. QR yang gagal divalidasi tidak mengganti titik awal sebelumnya. Pengguna tetap dapat memilih titik awal manual.
- Setelah valid, node checkpoint menjadi titik awal untuk Dijkstra lokal. Tidak ada pelacakan lokasi otomatis dari QR.

## Batasan QR

QR simulasi bersifat statis: skema checkpoint tidak menyediakan expiry maupun single-use. Menerbitkan ulang token untuk checkpoint yang sama membuat QR lama tidak valid. Rotasi token tidak mengubah ID checkpoint, node, room, graph, atau `graph_version`.

Token QR dikirim sebagai segmen path URL. Karena itu, access log web server, proxy, atau observability yang mencatat URL lengkap dapat merekam token. Untuk demo lokal, batasi akses mesin dan retensi log serta jangan menyalin URL ke tiket/log. Sebelum deployment, redaksikan segmen `/api/v1/qr/{code}` pada access log dan jangan menambahkan logging request URL di middleware. Log kegagalan aplikasi hanya mencatat kategori umum.

## Penerbitan QR simulasi

Generator lokal menggunakan `chillerlan/php-qrcode` versi terkunci di Composer; proses encoding tidak memanggil layanan QR online. Database hanya menyimpan SHA-256 kode. Token mentah dan SVG hasil scan disimpan sebagai artefak privat pada direktori lokal di luar repository dan `public/`, setelah ACL direktori aktual divalidasi. Jangan memindahkan artefak tersebut ke repository, storage publik, issue tracker, atau log.

Command default hanya melakukan preview dan tidak membuat direktori, token, gambar, atau perubahan database:

```powershell
Set-Location D:\laragon\www\UniPath\backend
php artisan unipath:issue-simulation-qr FTK-001
```

Penerbitan memerlukan persetujuan operator terpisah dan konfirmasi yang sama persis dengan target. Jalankan hanya pada `APP_ENV=local`, MySQL lokal `127.0.0.1:3306/unipath_db`, serta target gedung simulasi published yang tervalidasi. Command memeriksa ACL sebelum membuat token, menulis file secara eksklusif, dan memperbarui satu checkpoint dalam transaksi. Jika hasil transaksi tidak pasti, jangan ulangi command; lakukan rekonsiliasi metadata dan artefak secara read-only terlebih dahulu. Jangan membaca atau mencetak token/hash untuk pemeriksaan.

Contoh bentuk command apply (jangan dijalankan tanpa persetujuan dan preflight):

```powershell
php artisan unipath:issue-simulation-qr FTK-001 --apply --confirm=FTK-001
```

## Verifikasi dan status pengujian

Verifikasi dapat memastikan kode yang dipindai menyelesaikan checkpoint dan identitas node/floor/building/graph cocok, tanpa mencetak token, URL berkode token, atau body sensitif. Pengujian parser, validasi graph, fallback manual, serta endpoint memakai test terisolasi. Pemindaian kamera dengan kartu demo pernah dilakukan pada RMX2001 dalam Prompt 385. Prompt 390 menguji API untuk QR valid L1/L2 serta invalid dan menjalankan perpindahan manual; kamera fisik tidak diulang. Lihat [batas bukti](final/QA-DAN-KETERBATASAN.md).

## Troubleshooting build Android Windows

Pada sebagian build, Kotlin incremental cache/daemon dapat menyebabkan `compileDebugKotlin` gagal. Workaround yang pernah berhasil adalah strategi Kotlin in-process dengan incremental compilation dinonaktifkan hanya untuk proses build tersebut. Jangan mengubah Gradle global, file konfigurasi proyek, atau cache proyek lain sebagai langkah awal.

Contoh PowerShell untuk satu proses build:

```powershell
$strategyVariable = 'ORG_GRADLE_PROJECT_kotlin.compiler.execution.strategy'
$incrementalVariable = 'ORG_GRADLE_PROJECT_kotlin.incremental'
Set-Item "Env:$strategyVariable" 'in-process'
Set-Item "Env:$incrementalVariable" 'false'
try {
    flutter build apk --debug --flavor standard -t lib/main.dart --no-pub
} finally {
    Remove-Item "Env:$strategyVariable" -ErrorAction SilentlyContinue
    Remove-Item "Env:$incrementalVariable" -ErrorAction SilentlyContinue
}
```

Nama variabel mengikuti pemetaan project property Gradle; properti Kotlin tersebut didokumentasikan oleh [Kotlin Gradle Plugin](https://kotlinlang.org/docs/compiler-execution-strategy.html) dan [Gradle](https://docs.gradle.org/current/userguide/project_properties.html). Gunakan workaround hanya bila build standar gagal dengan bukti masalah Kotlin incremental/daemon. Catat error awal, jalankan ulang secara terukur, dan jangan mengklaim build berhasil tanpa hasil command yang sukses.
