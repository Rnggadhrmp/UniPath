# Prompt 02 — Inisialisasi proyek (setelah Prompt 01 direview)

Gunakan `AGENTS.md`, hasil audit proyek, `docs/04-System-Architecture.md`, dan `docs/10-Development-Roadmap.md` sebagai acuan.

Tugas kali ini hanya inisialisasi framework untuk `backend/` dan `mobile/` serta konfigurasi lokal aman. **Jangan implementasikan fitur bisnis dahulu**. Jangan timpa README, docs, atau `.gitignore` tanpa meninjau perubahan.

1. Verifikasi toolchain dan tampilkan versi yang terdeteksi, lalu siapkan Laravel dan Flutter dengan versi yang kompatibel; jelaskan penyesuaian jika versi dalam baseline tidak cocok.
2. Buat konfigurasi `.env.example` dan contoh API base URL tanpa menyertakan secrets. Pastikan file `.env` dan key lokal diabaikan Git.
3. Lakukan pemeriksaan smoke test minimum framework (misalnya Laravel route health sederhana hanya bila diperlukan, `flutter analyze`, dan test bawaan jika tersedia).
4. Tulis instruksi menjalankan backend dan Flutter yang faktual berdasarkan perintah yang benar-benar berhasil dicoba.
5. Jangan membuat database/schema, akun demo, atau seeder sebelum tahap implementasi DB.

Laporkan daftar file berubah, perintah/hasil tes dan blocker. Minta approval untuk perubahan besar atau instalasi dependency tingkat sistem.
