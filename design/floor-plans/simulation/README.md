# Aset denah simulasi UniPath

`floor-1.svg` dan `floor-2.svg` adalah aset original untuk demo, bukan hasil survei atau denah resmi kampus.

## Koordinat

Kedua aset memakai `width="1200"`, `height="800"`, dan `viewBox="0 0 1200 800"`. Dimensi ilustratif yang diusulkan adalah **70.000 m × 46.667 m**; rasio 3:2 mempertahankan rasio render SVG. Ini bukan hasil survei dan tidak menggambarkan ukuran kampus nyata.

Graph memakai koordinat normalisasi `x = 1/7 ... 6/7`, `y = 0.5`. Lebar 70 m dipilih karena selisih X antar-node berturutan adalah 1/7, sehingga `(1/7) × 70 m = 10 m`, sama dengan bobot edge koridor pada fixture. Dengan lebar 70 m, node pertama dan terakhir berjarak 50 m; margin ilustratif dari batas denah masing-masing 10 m. Tinggi 46.667 m hanya mempertahankan rasio SVG 3:2; graph tidak menyediakan jarak vertikal untuk menurunkan tinggi dari edge.

Nilai `distance_meters` pada fixture bersumber `manual`. Nilai 10 m/8 m adalah bobot/rute **simulasi** yang dipakai Dijkstra dan perkiraan jarak demo; tidak ada pengukuran lapangan. Kesamaan node-step horizontal dengan 10 m adalah konsistensi model yang disengaja, bukan verifikasi dimensi gedung.

Posisi SVG dihitung sebagai:

```text
svg_x = x_normalized * 1200
svg_y = y_normalized * 800 = 400
```

Setiap titik `SIM-N-01`–`SIM-N-12` ditautkan ke ruang dengan kode `SIM-R-01`–`SIM-R-12`. Titik marker/QR adalah titik akses ruang di sisi koridor untuk kebutuhan fixture; kotak ruang dan bentuk pintu merupakan tata letak ilustratif, bukan geometri hasil survei.

## Edge pada fixture

- Lantai 1: `SIM-N-01` → `SIM-N-02` → ... → `SIM-N-06`; lima edge koridor aktif, bidirectional, masing-masing 10 m.
- Lantai 2: `SIM-N-07` → `SIM-N-08` → ... → `SIM-N-12`; lima edge koridor aktif, bidirectional, masing-masing 10 m.
- Antar lantai: satu edge tangga bidirectional 8 m antara `SIM-N-01` di lantai 1 dan `SIM-N-07` di lantai 2. Flutter sebaiknya memberi instruksi generik “gunakan tangga untuk berpindah lantai” dari `connection_type=stairs`; jangan menyatakan tangga berada di dalam ruang atau bahwa jalurnya telah diverifikasi di lokasi.
- Setiap node mempunyai QR checkpoint aktif pada fixture. Aset hanya memberi label QR; token tidak dimasukkan ke file.

Catatan graph: edge tangga menghubungkan node tujuan/titik akses ruang bertipe `room`, bukan node landing bertipe `stairs`. Kondisi ini dipertahankan untuk fixture MVP karena API membawa `connection_type=stairs` dan klien dapat membentuk instruksi generik tanpa mengubah graph atau QR. Jika demo membutuhkan titik landing atau instruksi belok yang lebih rinci, tambahkan node konektor pada revisi graph terpisah beserta edge pendekatannya dan QR policy yang disepakati.

## Skala dan integrasi

Dimensi `70.000 × 46.667 m` adalah usulan ukuran simulasi untuk fixture; bukan ukuran aktual gedung. Contoh ukuran pada API Specification tidak dipakai sebagai sumber. API graph mensyaratkan kedua nilai positif, file floorplan valid, dan gedung published.

Mapping storage yang direncanakan setelah nilai disetujui:

| Lantai | Source asset | `floorplan_path` pada local/private disk |
|---|---|---|
| 1 | `design/floor-plans/simulation/floor-1.svg` | `simulation/floorplans/floor-1.svg` |
| 2 | `design/floor-plans/simulation/floor-2.svg` | `simulation/floorplans/floor-2.svg` |

`floorplan_path` hanya menyimpan path relatif; jangan memindahkan aset ke `public/` dan jangan mengirim QR manifest ke Git. Seeder instalasi baru menyimpan path dan dimensi tersebut. Untuk DB demo yang telah ada, gunakan `php artisan unipath:simulation-floorplans` untuk preview read-only; setelah review dan persetujuan eksplisit terpisah, `php artisan unipath:simulation-floorplans --apply` hanya memperbarui dua baris floor dan menyalin aset yang hilang secara eksklusif. Perintah menolak target selain `127.0.0.1:3306/unipath_db`, gedung yang tidak persis cocok/masih draft, graph yang berubah, serta metadata atau file bentrok. Apply belum dijalankan.
