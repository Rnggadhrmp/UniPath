# Aset denah simulasi UniPath

Semua aset dalam folder ini adalah ilustrasi buatan untuk demo. Tidak ada yang merupakan denah resmi atau hasil pengukuran UNP.

## Versi aset

| Versi | Source asset | Fungsi |
|---|---|---|
| V1 | `floor-1.svg`, `floor-2.svg` | Aset lama untuk database demo yang telah published; dipertahankan agar path dan graph V1 tetap tersedia |
| V2 | `v2/floor-1.svg`, `v2/floor-2.svg` | Aset baru untuk fixture/seeder instalasi baru; belum disalin ke private storage database demo existing |

Kedua versi memakai kanvas `1200 × 800`, `viewBox="0 0 1200 800"`, rasio 3:2, dan dimensi model `70.000 × 46.667 m`. Nilai meter hanya skala simulasi dan bukan ukuran gedung. Renderer Flutter harus memakai koordinat relatif terhadap content rect hasil `BoxFit.contain`.

## Graph V1

- Setiap lantai menghubungkan enam node ruang dalam satu garis koridor. Ada lima edge aktif per lantai, masing-masing berbobot simulasi 10 m.
- Satu edge tangga aktif 8 m menghubungkan node ruang `SIM-N-01` dan `SIM-N-07`.
- Semua 12 node tujuan lama terhubung dengan QR checkpoint di database; aset tidak menyimpan token QR.
- Edge tangga yang berakhir pada node ruang adalah keterbatasan V1. Jangan menafsirkan koordinatnya sebagai landing tangga aktual.

## Graph V2 untuk instalasi baru

- V1 menggunakan kode ruang legacy `SIM-R-01..12`. Fixture V2 memakai kode ruang simulasi `FTK-001..012` dan nama usulan yang tercantum di `docs/13-Simulation-Floorplan-Graph-Mapping.md`; kode tersebut bukan kode gedung atau klaim inventaris resmi UNP.
- Kedua profil mempertahankan node tujuan `SIM-N-01..12` dan 12 relasi QR checkpoint. Sinkronisasi database existing mempertahankan primary key ruangan dan `room_id` node. Denah V2 menempatkan enam akses per lantai di `x=1/7..6/7`, `y=0.5`.
- Tambahkan tiga simpang koridor dan dua landing tangga per lantai. Empat node entrance hanya berada pada Lantai 1.
- Rangkaian spine koridor berisi delapan edge per lantai. Ada empat edge pendekatan landing, dua edge tangga lintas lantai, dan empat edge entrance: **26 node, 26 edge aktif, 12 tujuan**.
- Dua lift digambar sebagai landmark, tetapi tidak memiliki node atau edge aktif.
- Bobot edge horizontal memakai `abs(delta_x) × 70`; edge vertikal satu lantai memakai `abs(delta_y) × 46.667`. Konektor tangga berbobot 8 m. Seluruh bobot adalah parameter Dijkstra simulasi, bukan jarak hasil survei.
- SVG V2 menyertakan metadata graph non-rendering untuk validasi. Metadata tersebut tidak berisi QR, token, atau kredensial.

Rincian node, pintu, landing, dan daftar edge ada di [`docs/13-Simulation-Floorplan-Graph-Mapping.md`](../../../docs/13-Simulation-Floorplan-Graph-Mapping.md).

## Private storage dan database

Path V1 yang masih digunakan database existing tidak diubah. Seeder instalasi baru menyalin SVG V2 ke:

| Lantai | Source | `floorplan_path` |
|---|---|---|
| 1 | `v2/floor-1.svg` | `simulation/floorplans/v2/floor-1.svg` |
| 2 | `v2/floor-2.svg` | `simulation/floorplans/v2/floor-2.svg` |

SVG V2 menampilkan kode FTK singkat pada ruang; nama lengkap dibaca dari metadata ruang melalui API. Command `unipath:simulation-floorplans` tetap merupakan jalur metadata V1 lama dan hanya berlaku pada precondition draft V1 yang divalidasi command. Seeder V2 sudah mengatur path aset sejak awal, jadi command tersebut bukan mekanisme update graph/ruang V2.

File denah disajikan lewat endpoint floorplan yang terotorisasi sesuai status publikasi; jangan pindahkan ke `public/`. Seeder V2 hanya untuk instalasi kosong/baru dan tidak boleh dijalankan ulang pada database existing. Sinkronisasi graph V1 ke V2 memerlukan command preview terpisah, apply dengan konfirmasi operator, transaksi atomik, pemeriksaan graph version, dan persetujuan database tersendiri. Tidak ada sinkronisasi database yang dilakukan saat aset V2 disiapkan.
