# Memulai UniPath dengan Codex Desktop

Status: **starter repository berbasis dokumentasi**, belum ada aplikasi Flutter/Laravel yang dijalankan. Folder `backend/` dan `mobile/` sengaja kosong untuk diinisialisasi oleh Codex setelah audit.

## Di Windows
1. Ekstrak ZIP ke lokasi kerja, misalnya `D:\Projects\UniPath` (pastikan `AGENTS.md` ada langsung di folder yang dipilih, bukan satu tingkat di dalam).
2. Buka aplikasi desktop ChatGPT/Codex dan pilih Codex, kemudian **Open folder / Add project** pada folder UniPath hasil ekstraksi.
3. Pilih kerja lokal di folder repo; gunakan persetujuan saat Codex hendak menjalankan perintah yang mengubah sistem.
4. Mulai dari isi `prompts/01-Audit-Tanpa-Mengubah-Kode.md`. Beri Codex tugas analisis saja; periksa rencana bersama rekan.
5. Setelah disepakati, jalankan `prompts/02-Inisialisasi-Setelah-Review.md`. Periksa diff dan hasil test sebelum commit.
6. Gunakan branch fitur dan review silang. Jangan menjalankan dua agen yang mengedit file sama bersamaan.

## Git awal (opsional jika Git sudah terinstal)
Buka PowerShell di folder proyek:

```powershell
git init
git status
git add AGENTS.md .gitignore README.md START-HERE.md docs prompts design backend mobile
git commit -m "docs: initialize UniPath Codex starter repository"
```

Jika Git meminta identitas, konfigurasi `user.name` / `user.email` sesuai identitas yang ingin muncul di commit (jangan masukkan password/token). Jangan membuat remote publik tanpa mempertimbangkan lisensi/privasi.

## Kunci implementasi
- `docs/` adalah acuan, bukan bukti implementasi.
- Data peta/ruang: simulasi dua lantai, jangan digunakan sebagai panduan keselamatan di dunia nyata.
- Must Have dahulu; PDR, dark mode, analytics lanjutan tidak memblokir MVP.
- Jangan pindahkan instruksi README seolah berhasil dites sebelum benar-benar menjalankannya.
