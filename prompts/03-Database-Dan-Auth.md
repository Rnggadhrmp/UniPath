# Prompt 03 — Slice DB + autentikasi (setelah foundation selesai)

Baca `AGENTS.md`, `docs/03-SRS.md`, `docs/05-Database-Design.md`, `docs/08-API-Specification.md`, dan acceptance tests terkait di `docs/11-Testing-Documentation.md`.

Implementasikan hanya bagian database & autentikasi Must Have yang telah disepakati: migrations yang dibutuhkan untuk slice ini, seed akun dummy (tanpa data sensitif asli), login mahasiswa/dosen berbasis Sanctum, session admin dan authorization dasar, endpoint/me sesuai kontrak API jika didefinisikan. Jangan membuat seluruh fitur scheduling, reporting dan navigasi pada task ini.

Sebelum coding, laporkan jika ada nama tabel/kolom/endpoint bertentangan atau aturan belum final. Setelah coding jalankan pengujian yang sesuai, catat hasil, dan jangan klaim lulus bila belum diuji. Jaga `.env` tetap privat.
