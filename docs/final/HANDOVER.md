# Serah terima final UniPath

**UniPath — Your Campus Journey** · Smart Campus Assistant untuk prototipe akademik FT UNP

**Status 9 Desember 2026:** GO untuk pameran 18 Desember 2026 dengan startup manual MySQL pameran. Feature freeze berlaku.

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
