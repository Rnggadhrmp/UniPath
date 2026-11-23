# Penomoran mahasiswa simulasi

NIM disimpan sebagai `users.login_id`. Kata sandi awal demo mengikuti NIM dan disimpan sebagai hash Laravel. Keduanya mudah ditebak dan hanya untuk simulasi lokal.

Dari direktori backend, jalankan preview yang hanya membaca data.

```powershell
php artisan unipath:renumber-simulation-students
```

Apply hanya untuk penyiapan awal cohort simulasi pada `APP_ENV=local` dan MySQL `127.0.0.1:3306/unipath_db`. Periksa hasil preview dan dapatkan persetujuan operator sebelum menjalankan satu kali.

```powershell
php artisan unipath:renumber-simulation-students --apply --confirm=SIMULATED-STUDENTS-30
```

Command memvalidasi 30 mahasiswa simulasi dan konflik ID login, lalu memperbarui data dalam transaksi dengan penguncian. ID pengguna dan relasi profil tetap sama. Cohort yang sudah selesai dikenali tanpa mereset kata sandi. Jika hasil apply tidak pasti, gunakan preview untuk rekonsiliasi.

Git membawa source dan dokumentasi. Data yang sudah diperbarui di MySQL lokal tidak ikut tersinkron.
