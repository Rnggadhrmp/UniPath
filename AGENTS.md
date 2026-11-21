# UniPath — Panduan Agen Codex

## Konteks
UniPath adalah prototipe *Smart Campus Assistant* untuk FT UNP dengan tiga modul terintegrasi: Campus Navigation, Smart Room Finder & Scheduling, dan Facility Reporting. Dua developer; target penyerahan 5 Desember 2026; *feature freeze* 1 Desember 2026. Seluruh dokumen di `docs/` menjelaskan target/rancangan, bukan bukti implementasi atau pengujian.

## Baca sebelum bekerja
1. Baca file di `docs/` yang relevan dengan tugas, bukan seluruh dokumen untuk setiap perubahan kecil.
2. Untuk ruang lingkup dan prioritas: `docs/00-Requirement-Baseline.md`, `docs/02-PRD.md`, `docs/03-SRS.md`.
3. Untuk batas sistem: `docs/04-System-Architecture.md`; untuk tabel: `docs/05-Database-Design.md`; untuk endpoint: `docs/08-API-Specification.md`; untuk UI: `docs/09-UI-UX-Guidelines.md`; untuk penjadwalan: `docs/10-Development-Roadmap.md`; untuk verifikasi: `docs/11-Testing-Documentation.md`.
4. Jika sumber bertentangan, jelaskan konflik, berikan opsi yang paling sedikit mengubah scope, dan minta keputusan sebelum mengubah perilaku penting. Jangan menganggap preferensi teknis yang masih *open decision* sebagai requirement final.

## Arsitektur yang disepakati
- Monorepo: `backend/` Laravel (REST JSON + Blade/Tailwind/Alpine), `mobile/` Flutter Android (Riverpod, feature-first MVVM), `docs/`, `design/`.
- MySQL `unipath_db`; Sanctum bearer token untuk mobile, Laravel session+CSRF untuk admin. Server sumber kebenaran autentikasi, otorisasi, jadwal, ketersediaan, booking, laporan, publikasi denah.
- Flutter melakukan GPS/QR/manual positioning, rendering denah dan Dijkstra lokal; PDR/map matching eksperimental **Should**, bukan syarat navigasi.
- Demo gedung dua lantai dan 12 ruang berbasis DATA SIMULASI, bukan hasil survei; jangan mengklaim navigasi lapangan akurat.
- Jangan simpan riwayat koordinat GPS/PDR pengguna di backend.

## Aturan scope MVP
- Kerjakan **Must Have** sebelum Should/Could. PR-034 dan PR-035 masih *pending priority*.
- Jangan menambah chatbot AI, microservices, SSO kampus, WebSocket, iOS, atau tabel besar yang tak didukung dokumen.
- Implementasikan slice vertikal kecil yang mencakup UI, API, DB, validasi, dan tes. Jangan tandai selesai hanya karena UI memakai data dummy.
- Batas ukuran file, kebijakan slot, provider routing outdoor, dan aturan penanganan booking terdampak penutupan merupakan keputusan terbuka. Jangan mengarang default seolah sudah disepakati.

## Keamanan & kebenaran bisnis
- Gunakan authorization server-side pada setiap resource dan cek pemilik data; jangan bocorkan identitas/foto pelapor.
- Simpan lampiran laporan dalam storage privat dengan akses terotorisasi; validasi unggahan server-side.
- Transaksi reservasi harus memakai lock yang benar dan memeriksa ulang konflik di dalam transaksi; jangan mengandalkan validasi Flutter atau UNIQUE biasa untuk interval bertumpang tindih.
- Jangan otomatis menutup ruangan karena laporan belum diverifikasi; admin menutup/membatasi setelah verifikasi. Jangan otomatis membatalkan booking lama tanpa kebijakan yang disetujui.
- Jangan commit `.env`, kredensial, token, key, data privat, atau artefak build.

## Kualitas UI
- Ikuti `docs/09-UI-UX-Guidelines.md`: Indigo, Manrope, map-centric, ringan, jelas, aksesibel, tanpa dekorasi berlebihan.
- Dark mode, bilingual, onboarding: Could; jangan mendahulukan ini dari Must.

## Cara kerja Codex
- Sebelum perubahan besar: sebutkan tujuan, sumber dokumen yang digunakan, file yang akan diubah, rencana singkat, serta risiko.
- Lakukan perubahan hanya pada scope yang diminta, hormati kode yang ada dan usahakan diffs kecil.
- Saat menyiapkan framework, deteksi versi tool yang benar-benar terinstal; jangan menganggap versi dalam dokumen sudah tervalidasi.
- Jalankan format/lint/test yang relevan bila lingkungan memungkinkan. Laporkan perintah, hasil, dan blocker dengan jujur; **Not Run** jika belum dijalankan.
- Jangan membuat commit, menghapus file massal, menjalankan reset/force push, mengubah konfigurasi mesin, atau menginstal global dependency tanpa persetujuan pengguna.
- Setelah pekerjaan, ringkas perubahan, tes, keputusan terbuka, serta instruksi review untuk dua developer.

## Pembagian tim (awal)
- Developer Flutter: UI, state, navigasi Dijkstra/QR/GPS, integrasi client/API, build Android.
- Developer Laravel: DB/migration/seeder, API, autentikasi/RBAC, reservasi atomik, pelaporan, admin dashboard.
- Kontrak bersama `docs/08-API-Specification.md`; perubahan endpoint harus disepakati kedua pihak.
