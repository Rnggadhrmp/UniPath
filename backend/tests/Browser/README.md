# QA browser Admin UniPath

Pemeriksaan Playwright ini hanya membuka halaman Admin dan mengirim navigasi `GET`. Pemeriksaan tidak menekan tombol simpan, keputusan, publikasi, atau penghapusan.

## Prasyarat

- Laragon dan aplikasi Laravel lokal dapat dibuka melalui URL Admin.
- Node.js versi yang dipakai proyek dan paket dari `package-lock.json` sudah tersedia (`npm ci`).
- Microsoft Edge atau Google Chrome tersedia. Untuk lokasi khusus, atur `UNIPATH_ADMIN_QA_EXECUTABLE` ke path executable browser.
- Akun Admin yang berwenang. Runner membuka browser terisolasi dan menunggu operator login langsung; jangan menaruh kredensial atau cookie di variabel lingkungan.

## Menjalankan

Dari direktori `backend/`:

```powershell
npm run test:admin-qa
```

URL bawaan ialah `http://UniPath.test/backend/public/admin`. Untuk host lokal lain, atur `UNIPATH_ADMIN_URL` sebelum menjalankan tes. Profil browser baru dibuat di direktori sementara dan dihapus saat runner selesai. Jika ingin memakai profil QA terisolasi yang sudah dibuat sendiri, atur `UNIPATH_ADMIN_QA_PROFILE`; runner tidak menghapus profil yang ditentukan operator.

Tes mengunjungi Dashboard, Gedung, Pelaporan Kampus, Reservasi Ruangan, Jadwal Ruangan, dan Kegiatan Kampus pada lebar 1440, 1024, 768, dan 390 piksel. Tes juga memeriksa shortcut filter dari Dashboard dan kegagalan pemuatan font/CSS/JavaScript. Hasil ini tidak menggantikan verifikasi alur tulis atau pengujian dengan data kampus yang belum tersedia.
