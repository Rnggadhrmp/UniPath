# Autentikasi Admin Web

| Route | Perilaku |
| --- | --- |
| GET /admin/login | Form masuk dengan ID login. Admin aktif yang sudah masuk diarahkan ke /admin. |
| POST /admin/login | Masuk memakai guard sesi Laravel web dan proteksi CSRF. |
| GET /admin | Halaman awal khusus admin aktif. Tamu diarahkan ke halaman masuk. Akun web tanpa hak admin mendapat 403. |
| POST /admin/logout | Keluar dengan proteksi CSRF, invalidasi sesi, dan regenerasi token CSRF. |

Login mengganti ID sesi. Kegagalan autentikasi memakai pesan generik. Batasnya lima percobaan per menit per IP dan lima per ID login yang dinormalisasi. Autentikasi mobile tetap memakai Sanctum dan menolak login admin.

Jalankan `npm ci` dan `npm run build` dari direktori backend untuk menyiapkan aset Blade. Login admin nyata melalui browser belum diuji. Pemindaian QR fisik end-to-end masih PENDING.
