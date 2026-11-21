# UniPath — UI/UX Design Guidelines v1.0

**Produk:** UniPath — Smart Campus Assistant  
**Versi dokumen:** 1.0  
**Tanggal:** 21 November 2026  
**Status:** Pedoman desain untuk implementasi; belum merupakan bukti UI telah dibuat/diuji  
**Lokasi repository yang disarankan:** `docs/09-UI-UX-Guidelines.md`  
**Acuan:** Requirement Baseline v1.0; BRD v1.0; PRD v1.0; SRS v1.0; System Architecture v1.0; ERD & Data Dictionary v1.0; Use Case Diagram v1.0; Activity Diagram v1.0; API Specification v1.0.

> **Aturan prioritas:** Dokumen ini menerjemahkan keputusan desain yang sudah disetujui menjadi aturan implementasi. Ketika ada perbedaan, Requirement Baseline → BRD/PRD → SRS → dokumen teknis tetap menjadi rujukan utama sesuai ranahnya. **Must Have** harus dapat digunakan tanpa mengandalkan fitur **Should/Could**. Nilai desain numerik pada bagian token adalah **usulan implementasi v1.0**, bukan perubahan requirement atau hasil uji aksesibilitas. Desain visual dan logo final tetap dapat disempurnakan setelah referensi PNG/SVG/link dari pengguna tersedia.

---

## Daftar isi

1. [Tujuan, ruang lingkup, dan status prioritas](#1-tujuan-ruang-lingkup-dan-status-prioritas)
2. [Prinsip desain dan anti-AI-slop](#2-prinsip-desain-dan-anti-ai-slop)
3. [Identitas produk dan voice & tone](#3-identitas-produk-dan-voice--tone)
4. [Design tokens — warna light/dark](#4-design-tokens--warna-lightdark)
5. [Tipografi Manrope](#5-tipografi-manrope)
6. [Spacing, grid, ukuran, dan elevation](#6-spacing-grid-ukuran-dan-elevation)
7. [Komponen bersama dan perilakunya](#7-komponen-bersama-dan-perilakunya)
8. [Struktur informasi dan halaman Flutter](#8-struktur-informasi-dan-halaman-flutter)
9. [Navigasi fullscreen outdoor–indoor](#9-navigasi-fullscreen-outdoorindoor)
10. [Room Finder, reservasi, dan Smart Scheduling](#10-room-finder-reservasi-dan-smart-scheduling)
11. [Facility Reporting dan status](#11-facility-reporting-dan-status)
12. [Struktur halaman website admin Laravel](#12-struktur-halaman-website-admin-laravel)
13. [Loading, empty, error, success, dan sinkronisasi](#13-loading-empty-error-success-dan-sinkronisasi)
14. [Aksesibilitas dan dukungan bahasa](#14-aksesibilitas-dan-dukungan-bahasa)
15. [Responsive rules, adaptasi platform, dan input perangkat](#15-responsive-rules-adaptasi-platform-dan-input-perangkat)
16. [Implementasi design system dan ownership](#16-implementasi-design-system-dan-ownership)
17. [Quality checklist dan acceptance mapping](#17-quality-checklist-dan-acceptance-mapping)
18. [Open decisions dan kendali perubahan](#18-open-decisions-dan-kendali-perubahan)
19. [Riwayat versi](#19-riwayat-versi)

---

## 1. Tujuan, ruang lingkup, dan status prioritas

### 1.1 Tujuan

Pedoman ini memastikan pengalaman UniPath terasa sebagai **satu produk**, bukan kumpulan layar berbeda yang dibuat terpisah oleh dua developer atau AI coding tools. Targetnya adalah: keterpahaman, konsistensi, efisiensi navigasi, umpan balik status yang jujur, aksesibilitas dasar, dan antarmuka matang tanpa ornamen berlebihan.

### 1.2 Lingkungan produk

| Kanal | Teknologi final | Pengguna | Fokus UX |
|---|---|---|---|
| Flutter Android | Flutter, Dart, Riverpod, REST JSON | Tamu, mahasiswa, dosen | Navigasi gedung, pencarian, reservasi, pelaporan |
| Laravel admin web | Blade, Tailwind CSS, Alpine.js, session admin | Satu role Admin | Data master, denah, jadwal, reservasi, penanganan laporan, pengaturan |
| Data | MySQL + Laravel Storage | Sumber data aplikasi | Informasi terpublikasi; privasi role dan owner |

**Batas prototipe:** satu Gedung Dekanat Lama (Lab. Terpadu) FT UNP yang disimulasikan, dua lantai, area outdoor sekitar gedung, 12 ruang dummy. **Denah bukan peta kondisi faktual gedung** dan wajib diberi label simulasi pada konteks yang relevan.

### 1.3 Lapisan prioritas UI

- **Must:** guest navigation; login civitas; pencarian lokasi publik; GPS outdoor; denah indoor dua lantai; Dijkstra; QR/manual positioning; Room Finder terautentikasi; validasi dan reservasi; laporan fasilitas dengan foto; admin web untuk data, peta, jadwal, reservasi dan laporan; loading/error/empty/konfirmasi dasar.
- **Should:** PDR eksperimental, rerouting/map matching, rekomendasi waktu/ruang alternatif, jadwal pribadi dan Schedule to Route, contextual QR, notifikasi in-app, analitik, dukungan laporan duplikat.
- **Could:** tema dark/system sebagai implementasi tambahan, bahasa Inggris, onboarding tiga halaman dan animasi tambahan, kalender akademik lengkap, favorit, export, audit, pengumuman, profil lengkap, feedback dan pesan laporan, kontak/panduan. Identitas visual dasar tetap Must; prioritas fitur tambahan tidak menaikkan prioritas MVP secara implisit.
- **Belum dikunci:** prioritas Universal Search lengkap (`PR-034`) dan aktivitas terpadu (`PR-035`). Pencarian lokasi Must dan riwayat reservasi/laporan inti Must tetap ada tanpa keduanya.

---

## 2. Prinsip desain dan anti-AI-slop

### 2.1 Prinsip kerja

1. **Functional first:** sebuah elemen tampil karena memiliki tujuan atau membantu keputusan pengguna.
2. **User-centered:** gunakan bahasa tindakan dan lokasi yang dimengerti mahasiswa/tamu, bukan istilah internal API.
3. **Map-centric when navigating:** peta adalah konten utama; kontrol sekunder tidak menutupi jalur.
4. **Progressive disclosure:** jelaskan detail akademik/aturan hanya pada saat relevan; Guest tidak melihat CTA reservasi.
5. **Truthful status:** “Tidak terjadwal pada waktu ini” bukan klaim bahwa ruangan benar-benar kosong secara fisik; posisi PDR adalah estimasi.
6. **Respect privacy:** nama pelapor dan bukti privat tidak muncul di tampilan ringkasan publik/role lain.
7. **One design system:** token, istilah, status, komponen dan ikon konsisten; pola interaksi disesuaikan dengan Flutter dan web.
8. **Understandable code:** komponen kecil/reusable, nama jelas, tidak menambah library animasi/desain yang tidak perlu.

### 2.2 Aturan anti-AI-slop yang dapat direview

| Hindari | Pengganti yang diizinkan | Review |
|---|---|---|
| Gradient ungu di setiap layar, glow neon | Latar netral + satu warna aksi Indigo | Lihat konsistensi antarhalaman |
| Glassmorphism, blur tebal, shadow tumpuk | Surface solid, border tipis, elevasi ringan hanya jika perlu | Tidak ada layer dekoratif tanpa manfaat |
| Semua konten dibungkus kartu | Pakai section heading, whitespace, list, divider bila sesuai | Setiap card punya alasan pengelompokan |
| Ikon dekoratif dan ilustrasi generik | Ikon aksi nyata dan data yang relevan | Ikon memiliki label atau accessible name |
| Dashboard penuh KPI untuk mahasiswa | Jadwal berikutnya, shortcut navigasi, reservasi yang relevan | Beranda mengutamakan tugas pengguna |
| Label berlebihan seperti “Experience the Future” | “Cari ruangan”, “Mulai navigasi”, “Kirim laporan” | Bahasa langsung dan ringkas |
| 5+ warna aksen dalam satu komponen | Indigo untuk aksi; status semantik seperlunya | Tidak memakai warning/success untuk dekorasi |
| Radius 24–32 px pada seluruh elemen | Radius sedang konsisten menurut tipe komponen | Token radius digunakan |
| Tombol berbeda di tiap fitur | Varian primary/secondary/text/danger yang sama | Gunakan komponen bersama |
| Dummy data tampak seperti data riil | Label “Data simulasi” dekat data/denah | Tidak ada klaim okupansi atau akurasi riil |

**Review anti-AI-slop:** screenshot setiap halaman pada satu ukuran Android; letakkan berdampingan; periksa apakah hierarki, warna, spasi dan action tetap konsisten tanpa mengandalkan efek visual.

---

## 3. Identitas produk dan voice & tone

| Aspek | Keputusan dari baseline | Aturan penggunaan |
|---|---|---|
| Nama | **UniPath** | Penulisan konsisten; tidak berubah per halaman |
| Tagline | **Find Your Way, Make Your Day** | Splash/branding/halaman pengenalan bila relevan, bukan setiap card |
| Logo | **Konsep C — Education + Navigation Path** | Logo final belum tersedia; pakai placeholder yang ditandai sementara |
| Style | Modern Minimalist + Smart Campus Dashboard + Map-Centric | Prioritaskan keterbacaan dan orientasi |
| Palet | Indigo Tech | Warna primer dipakai untuk interaksi utama |
| Font | Manrope | Konsisten Flutter dan Blade |
| Bahasa | Indonesia + Inggris dalam Product Scope | Konten admin tetap bahasa aslinya, bukan terjemahan otomatis |

**Voice & tone:** hangat, singkat, tepat, bukan pemasaran. Sampaikan masalah serta tindakan pemulihan. Contoh: “QR tidak dikenali. Pindai ulang atau pilih posisi manual.” Hindari “Oops! Magic location failed!” dan pesan error teknis seperti `SQLSTATE...`.

**Konten contoh:** “Laboratorium A”, “Lantai 1”, “10.00–11.40 WIB”, “Dalam perbaikan”. Nilai tersebut **ilustratif**, bukan data kampus nyata.

---

## 4. Design tokens — warna light/dark

### 4.1 Prinsip penggunaan

Warna brand Indigo tidak boleh menggantikan warna status. Gunakan token **semantik** (`surface`, `text_primary`, `action_primary`, `status_warning`, dll.) alih-alih hex hardcoded di setiap widget. Palet awal di bawah berasal dari usulan Requirement Baseline dan **belum menjadi pemilihan warna final**.

### 4.2 Token light mode — usulan v1.0

| Token | Nilai | Fungsi |
|---|---|---|
| `brand.deep` | `#3730A3` | Identitas, brand emphasis |
| `brand.primary` | `#4F46E5` | CTA, selected state, focus accent |
| `brand.soft` | `#A5B4FC` | Accent lembut nonteks atau indikator |
| `brand.tint` | `#EEF2FF` | Background seleksi/penekanan ringan |
| `bg.canvas` | `#F8FAFC` | Background halaman |
| `bg.surface` | `#FFFFFF` | Card/form/sheet |
| `bg.subtle` | `#F1F5F9` | Area sekunder |
| `text.primary` | `#0F172A` | Judul dan isi utama |
| `text.secondary` | `#475569` | Deskripsi dan metadata |
| `text.muted` | `#64748B` | Teks kurang menonjol (tetap perlu uji kontras) |
| `border.default` | `#CBD5E1` | Input, divider, card outline |
| `focus.ring` | `#4F46E5` | Fokus keyboard/aksesibilitas |
| `action.on_primary` | `#FFFFFF` | Teks/ikon pada tombol primer |
| `status.success` | `#15803D` | Berhasil/tersedia sesuai konteks |
| `status.warning` | `#B45309` | Perhatian/proses |
| `status.error` | `#B91C1C` | Gagal/ditolak |
| `status.info` | `#0369A1` | Informasi/sistem |

### 4.3 Token dark mode — usulan v1.0 (Could)

| Token | Nilai | Fungsi |
|---|---|---|
| `brand.primary` | `#818CF8` | Aksi/seleksi pada dark surface |
| `brand.deep` | `#A5B4FC` | Highlight identitas |
| `brand.tint` | `#312E81` | Highlight konten gelap, bukan body text |
| `bg.canvas` | `#111827` | Background |
| `bg.surface` | `#1F2937` | Surface utama |
| `bg.subtle` | `#273449` | Area sekunder (usulan baru) |
| `text.primary` | `#F9FAFB` | Isi utama |
| `text.secondary` | `#CBD5E1` | Metadata |
| `text.muted` | `#94A3B8` | Teks sekunder jarang |
| `border.default` | `#374151` | Batas elemen |
| `focus.ring` | `#A5B4FC` | Fokus |
| `action.on_primary` | `#111827` | Teks pada indigo terang |
| `status.success` | `#4ADE80` | Label keberhasilan |
| `status.warning` | `#FBBF24` | Label peringatan |
| `status.error` | `#FCA5A5` | Label kegagalan |
| `status.info` | `#7DD3FC` | Informasi |

**Penting:** warna status dark di atas adalah **rancangan implementasi** yang belum dikonfirmasi pengguna. Kontras pada seluruh pasangan warna dan status harus diukur saat implementasi. Jangan menggunakan warna teks status terang di atas permukaan terang tanpa penyesuaian.

### 4.4 Aturan komposisi warna

- Area besar: canvas/surface netral. Indigo cukup pada tombol utama, selected state, identitas, jalur navigasi, dan fokus.
- Pastikan petunjuk rute terlihat berbeda dari border, ruangan, dan marker; jalur bukan semata warna (pakai garis/bentuk dan label).
- Status menggunakan **teks + ikon + warna**, misalnya “Ditutup sementara” + ikon kunci + error tone.
- Jangan menempelkan angka/teks putih di soft Indigo tanpa cek rasio kontras.
- Overlay peta: panel solid atau semiopaque terkontrol; teks harus dapat dibaca di atas tile peta yang berubah-ubah.
- Dark mode peta: gunakan tile/style yang kompatibel atau pertahankan peta terang dengan kontrol kontras yang aman; jangan membalik warna tile melalui filter yang mengganggu interpretasi.

### 4.5 Pemeriksaan kontras

Target implementasi **usulan berdasar praktik aksesibilitas**, bukan hasil pengujian: teks biasa minimal 4.5:1; teks besar minimal 3:1; ikon dan boundary kontrol esensial minimal 3:1. Uji pasangan warna nyata untuk setiap komponen (termasuk disabled/error/peta). Jika gagal, pilih shade yang lebih sesuai tanpa mengubah arah brand Indigo.

---

## 5. Tipografi Manrope

Manrope digunakan pada mobile dan website dengan fallback `sans-serif`. Gunakan ukuran dalam `sp` pada Flutter dan `rem` pada web, mengikuti pengaturan text scaling pengguna.

### 5.1 Skala tipografi — usulan v1.0

| Token | Mobile (`sp`) | Web (`rem` contoh) | Weight | Penggunaan |
|---|---:|---:|---:|---|
| `display` | 28 | 2.00 | 700 | Headline beranda/judul landing |
| `heading_1` | 24 | 1.50 | 700 | Judul halaman |
| `heading_2` | 20 | 1.25 | 700 | Judul section utama |
| `heading_3` | 16 | 1.125 | 650/700 | Subjudul/card heading |
| `body` | 14–16 | 1.00 | 400/500 | Konten/form |
| `body_small` | 13–14 | 0.875 | 400/500 | Metadata pendamping |
| `label` | 14 | 0.875 | 600 | CTA/input/tab |
| `caption` | 12 | 0.75 | 500 | Bantuan nonkritis, bukan error utama |

Catatan: nilai ukuran adalah **titik awal implementasi**, bukan standar final. Untuk panjang teks, panjang label, atau pengaturan font besar, layout harus membungkus teks dengan benar; **jangan** menonaktifkan text scaling secara global.

### 5.2 Aturan konten

- Sentence case untuk label: “Cari ruangan”, bukan “CARI RUANGAN”.
- Format jam lokal: `10.00–11.40 WIB` bila tampilan memang berbasis Asia/Jakarta; data API timestamp UTC tetap ditransformasikan di klien.
- Gunakan satu judul yang deskriptif per halaman. Hindari subjudul pemasaran yang mengulang judul.
- Teks tombol berupa verba tindakan: “Cari rute”, “Konfirmasi reservasi”, “Kirim laporan”, “Publikasikan gedung”.
- Angka penting atau tanggal di tabel dapat menggunakan tabular numerals jika tersedia.

---

## 6. Spacing, grid, ukuran, dan elevation

### 6.1 Spacing tokens — usulan v1.0

| Token | Nilai (`dp`/`px`) | Kegunaan |
|---|---:|---|
| `space.1` | 4 | Icon/text micro gap |
| `space.2` | 8 | Elemen satu kelompok |
| `space.3` | 12 | Padding kecil |
| `space.4` | 16 | Padding standar dan gap form |
| `space.5` | 20 | Pemisah section kecil |
| `space.6` | 24 | Pemisah section utama |
| `space.8` | 32 | Bagian antarkelompok besar |
| `space.10` | 40 | Header halaman luas |

**Aturan:** gunakan kelipatan 4; jangan membuat spacing acak 13/19/27 hanya demi meniru tangkapan layar.

### 6.2 Radius, border, target sentuh

| Elemen | Usulan token |
|---|---|
| Input/tombol | radius 10–12 |
| Card dan sheet | radius 12–16 |
| Dialog | radius 16 |
| Badge/status | radius 6–8 atau pill untuk label singkat |
| Border standar | 1 px / logical pixel |
| Touch target mobile | minimal 48 × 48 dp untuk kontrol penting |
| Ikon | 20–24 dp; ukuran khusus jika kontekstual |
| Elevation | 0–2 untuk surface biasa; 4 hanya overlay/sheet bila perlu |

Target sentuh dan angka di atas adalah aturan implementasi usulan untuk diverifikasi pada device Android target.

### 6.3 Grid dan alignment

- Flutter portrait: konten dengan padding kiri/kanan **16 dp** sebagai titik awal; horizontal scrolling hanya bila komponen memang memerlukannya.
- Mobile: satu kolom utama; aksi primer satu posisi jelas; kartu 2 kolom hanya untuk ringkasan pendek yang tetap terbaca pada font besar.
- Admin web: sidebar + content area; grid ringkasan 2–4 kolom mengikuti lebar viewport; tabel diberi overflow horizontal jika kolom tidak muat.
- Lebar form web dibatasi agar tidak melebar penuh di monitor besar; editor denah dapat menggunakan kanvas luas.
- Jarak antarbagian lebih besar daripada jarak antarbaris dalam satu bagian.

---

## 7. Komponen bersama dan perilakunya

### 7.1 Component inventory

| Komponen | Varian minimum | States | Pemakaian |
|---|---|---|---|
| `AppButton` | Primary, secondary, text, destructive | idle, pressed, loading, disabled | CTA dan tindakan penting |
| `AppTextField` | teks, password, pencarian, angka | default, focus, error, disabled | Form login, reservasi, laporan |
| `AppSelect` | dropdown/single select | default, loading, error | Gedung, lantai, ruangan, kategori |
| `AppDateTimeField` | tanggal, waktu, interval | chosen/invalid/disabled | Reservasi, filter jadwal |
| `AppCard` | information, interactive, compact | default, selected, disabled | Ringkasan ruangan/laporan |
| `StatusLabel` | success, warning, error, info, neutral | dengan ikon + teks | Jadwal/ruangan/reservasi/laporan |
| `AppDialog` | confirmation, danger, explanation | open, submitting, failure | Batal reservasi, publikasi, menolak laporan |
| `AppBottomSheet` | info/route/action | collapsed, expanded | Navigasi peta |
| `AppToast`/`Snackbar` | success, error, info | dismissible | Umpan balik cepat |
| `EmptyState` | kosong normal, filter tanpa hasil | reload/CTA | Semua daftar |
| `ErrorState` | koneksi, izin, tidak ada rute, invalid | retry/fallback | Kegagalan layanan |
| `LoadingState` | skeleton/list/progress | pending | Load data dan submit |
| `AppListItem` | biasa, beraksi, dengan status | focus, selected | Daftar pengumuman/aktivitas |
| `AppNavigationBar` | lima tab akademik; navigasi tamu lebih ringkas | selected | Flutter |
| `AppTable` | sort/filter/pagination | loading, empty, error | Admin |
| `AppFileUpload` | single/multiple menurut aturan API | validate/upload/error | Bukti foto/denah |

Jangan membuat komponen publik baru untuk variasi kecil bila token/varian yang ada cukup.

### 7.2 Komponen status: satu terminologi

| Domain | Label contoh | Makna yang benar |
|---|---|---|
| Ruangan | “Tidak terjadwal” | Tidak ada jadwal/reservasi untuk interval yang diminta, bukan sensor kehadiran |
| Ruangan | “Terjadwal” | Memiliki jadwal/reservasi yang bentrok dengan interval |
| Ruangan | “Ditutup sementara” | Ada penutupan operasional yang berlaku |
| Reservasi | “Dikonfirmasi” | Transaksi berhasil di server |
| Reservasi | “Dibatalkan” | Batal tercatat |
| Laporan | “Menunggu verifikasi” | Belum diputuskan admin |
| Laporan | “Diverifikasi” | Laporan telah diverifikasi |
| Laporan | “Dalam perbaikan” | Penanganan berlangsung |
| Laporan | “Selesai” | Admin menandai selesai disertai catatan |
| Laporan | “Ditolak” | Penolakan dengan alasan |

Status harus berasal dari respons server/aturan domain, bukan hanya warna atau string UI buatan klien. Tampilkan waktu dan sumber perubahan bila tersedia.

### 7.3 Aturan formulir

1. Field wajib ditandai jelas; label tetap terlihat (placeholder bukan pengganti label).
2. Validasi format dasar di klien untuk feedback cepat; **server tetap otoritatif**.
3. Pesan kesalahan dekat field, dengan ringkasan jika banyak field salah.
4. Saat submit, tombol dalam kondisi loading dan aksi tulis ganda dicegah.
5. Aksi destruktif atau sensitif meminta konfirmasi; tombol “Batal” tidak dibuat sebagai primary.
6. Jika submit gagal, data input dan foto yang masih tersedia dipertahankan sehingga pengguna tidak perlu mengulang tanpa alasan.
7. Jangan menyembunyikan aturan penting seperti kapasitas atau jam operasional setelah pengguna sudah gagal submit.

---

## 8. Struktur informasi dan halaman Flutter

### 8.1 Alur awal dan role

```mermaid
flowchart TD
    Splash[Splash] --> First{Pertama kali & onboarding tersedia?}
    First -->|Ya, Could aktif| Intro[3 halaman onboarding]
    First -->|Tidak| Welcome[Welcome]
    Intro --> Welcome
    Welcome -->|Lanjut sebagai tamu| Guest[Mode Tamu]
    Welcome -->|Login| Login[Login NIM/NIP]
    Login -->|Mahasiswa atau dosen| Home[Beranda akademik]
    Guest --> Public[Lokasi, Peta, QR, Info gedung]
    Home --> Tabs[Beranda | Peta | Ruangan | Aktivitas | Profil]
```

**Catatan prioritas:** Welcome/guest/login dan akses core adalah Must. Tiga layar onboarding adalah Could (dibuat bila waktu memungkinkan). Melewati onboarding tidak menghalangi login atau navigasi. Pemulihan sesi login sesuai autentikasi yang tersedia, tanpa menyimpulkan perilaku final yang belum diuji.

### 8.2 Information Architecture — akademik

```mermaid
flowchart TB
    Root[Flutter Akademik] --> H[Beranda]
    Root --> M[Peta]
    Root --> R[Ruangan]
    Root --> A[Aktivitas]
    Root --> P[Profil]
    H --> H1[Shortcut Navigasi]
    H --> H2[Shortcut Reservasi / Laporan]
    H --> H3[Jadwal pribadi - Should]
    M --> M1[Outdoor GPS]
    M --> M2[Indoor floorplan + Dijkstra]
    M --> M3[QR / posisi manual]
    R --> R1[Daftar & detail ruang]
    R --> R2[Cek ketersediaan]
    R --> R3[Reservasi]
    A --> A1[Riwayat reservasi]
    A --> A2[Riwayat laporan]
    A --> A3[Notifikasi - Should]
    P --> P1[Identitas ringkas]
    P --> P2[Keluar]
```

Tab **Aktivitas** dapat menjadi wadah navigasi ke riwayat inti tanpa harus membuat feed agregasi lintas modul `PR-035`; jika agregasi belum diimplementasikan, gunakan tab/pilihan “Reservasi saya” dan “Laporan saya”. Hal serupa pada pencarian: pencarian lokasi publik dan filter ruang berfungsi tanpa mengklaim Universal Search `PR-034` selesai.

### 8.3 Daftar layar inti

| Layar | Akses | Isi/aksi minimum | Prioritas |
|---|---|---|---|
| Splash | Semua | Identitas singkat, lanjut tanpa delay dekoratif | Dasar |
| Welcome | Belum login | Login / Lanjut sebagai tamu | Must |
| Login | Mahasiswa/dosen | NIM/NIP + password; error login | Must |
| Guest Home | Tamu | Cari lokasi, buka peta/QR, info gedung | Must |
| Academic Home | Mahasiswa/dosen | Shortcut layanan, ringkasan relevan | Must |
| Map outdoor | Semua | Posisi, tujuan, kondisi izin, konfirmasi masuk | Must |
| Map indoor fullscreen | Semua | Denah simulasi, lantai, rute Dijkstra, QR/manual | Must |
| Daftar/detail ruang | Mahasiswa/dosen | Waktu, kategori, lantai, kondisi, ketersediaan | Must |
| Form/hasil reservasi | Mahasiswa/dosen | Tujuan, konteks akademik, slot, hasil konflik | Must |
| Reservasi saya | Pemilik | Riwayat, detail, pembatalan | Must |
| Buat laporan | Mahasiswa/dosen | Lokasi hybrid, kategori, deskripsi, foto wajib | Must |
| Laporan saya/detail | Pemilik | Status, histori dasar, bukti sesuai hak | Must |
| Profil dasar | Mahasiswa/dosen | Identitas ringkas, logout | Must |
| Jadwal saya/Route | Akademik | Jadwal dari DB dummy & shortcut rute | Should |
| Notifikasi | Akademik | In-app list dan read state | Should |
| Favorit / kalender / profil penuh | Akademik | Sesuai fitur produk | Could |
| Onboarding (3 layar) | Pengguna baru | Pengenalan 3 modul, bisa dilewati | Could |

### 8.4 Bottom navigation

**Akademik (struktur dipilih pengguna):** `Beranda | Peta | Ruangan | Aktivitas | Profil`.

- Label selalu terlihat, bukan ikon saja. Tab aktif memiliki warna Indigo + indikator bentuk bila diperlukan.
- Jika sedang mengikuti rute, tampilan peta fullscreen mengutamakan kontrol navigasi; bottom navigation dapat disembunyikan sementara dengan tombol keluar navigasi yang jelas.
- Tab Aktivitas bisa berisi tautan ke riwayat reservasi/laporan, tanpa fitur agregasi yang belum diprioritaskan.
- **Tamu:** menu dipersempit menjadi navigasi, pencarian lokasi, scan QR, informasi gedung, dan ajakan login; jangan menampilkan tab Ruangan/Aktivitas akademik seolah-olah dapat dipakai.
- Navigasi dari halaman detail ruang → peta mempertahankan `destination_id`; kembali tidak menghapus form yang belum disimpan tanpa peringatan jika ada perubahan penting.

### 8.5 Struktur beranda

Urutan yang direkomendasikan (bisa disesuaikan setelah pengujian): header + identitas konteks, pencarian lokasi, shortcut “Navigasi” dan “Cari ruangan”, CTA “Buat laporan”, lalu ringkasan jadwal/reservasi **hanya jika** data/fungsinya tersedia. Hindari menampilkan 8–12 kartu statistik atau grafik kepada mahasiswa.

---

## 9. Navigasi fullscreen outdoor–indoor

### 9.1 Prinsip peta sebagai konten utama

- Peta memenuhi layar; informasi instruksi memakai overlay ringkas di posisi yang tidak menutup jalur.
- Controls: tombol kembali/keluar, search destination, recenter, scan QR, switch lantai, ringkasan rute. Tempatkan CTA dalam jangkauan satu tangan bila aman.
- Panel instruksi dapat menampilkan langkah berikutnya, arah/panah dan **estimasi** jarak.
- Denah 2D sederhana dengan nama ruang, koridor, tangga/lift, pintu; tidak perlu render meja/kursi/detail arsitektur.
- Simbol lokasi awal/tujuan harus berbeda bentuk selain warna; tandai panah arah pada rute jika perlu.
- Jika peta/graph belum published, jangan menawarkan rute seakan tersedia.
- Beri label **“Denah simulasi”** (misalnya di header indoor atau footer panel) agar tidak disalahartikan sebagai denah asli FT UNP.

### 9.2 Outdoor menuju indoor

```mermaid
flowchart TD
    A[Cari tujuan publik] --> B{Izin lokasi dan GPS tersedia?}
    B -->|Ya| C[Tampilkan lokasi outdoor]
    B -->|Tidak| D[Tampilkan alasan + opsi posisi manual/QR]
    C --> E[Petunjuk menuju gedung dalam cakupan]
    E --> F{Mendekati gedung atau scan QR?}
    F -->|Ya| G[Konfirmasi masuk ke gedung]
    G --> H[Denah indoor + pilih/konfirmasi lantai]
    D --> H
    H --> I[Scan QR valid atau pilih posisi manual]
    I --> J[Hitung rute Dijkstra]
```

**Batas kebenaran:** GPS tidak mengidentifikasi lantai. Kualitas outdoor directions bergantung penyedia routing yang nantinya dipilih; saat tidak tersedia, jangan mengarang garis rute jalan. Alternatif yang jujur adalah menampilkan posisi/tujuan serta instruksi keterbatasan layanan.

### 9.3 Indoor + QR + Dijkstra

| Kondisi | Perilaku UI |
|---|---|
| QR valid | Konfirmasi node/lantai, tampilkan posisi estimasi baru |
| QR invalid/nonaktif | Posisi sebelumnya tetap, tawarkan “Pindai ulang” / “Pilih posisi manual” |
| Posisi manual dipilih | Tampilkan titik valid pada denah, bukan sembarang piksel yang tidak ada node |
| Tujuan sama dengan titik awal | Tampilkan “Kamu berada di titik tujuan” (atau setara) |
| Edge/rute tidak tersambung | Jangan gambar rute palsu; pesan “Rute tidak tersedia” + pilih tujuan/posisi lain |
| Rute beda lantai | Tampilkan konektor tangga/lift dan permintaan konfirmasi perpindahan lantai |
| Edge nonaktif | Tidak dilalui dalam hasil rute |
| Graf berubah | Refresh `graph_version` dan hitung ulang jika data yang dipakai tidak lagi valid |

### 9.4 PDR eksperimental — Should

- Hanya aktif saat pengguna memilih mode tersebut dan prasyarat posisi awal tersedia.
- Posisi marker diberi label **“Perkiraan posisi”**; jangan menggambarkan presisi submeter atau memberi instruksi seolah posisi pasti.
- Pergerakan marker boleh halus tetapi jangan membuat animasi berjalan saat sensor belum memberi estimasi baru.
- Rerouting tidak dilakukan untuk setiap noise; threshold/kalibrasi belum final dan harus diuji.
- Jika drift/izin/sensor bermasalah: tampilkan “Posisi kurang akurat” dan CTA QR/manual.
- Tidak ada fitur tracking background atau pengiriman jejak koordinat GPS/PDR ke server.

---

## 10. Room Finder, reservasi, dan Smart Scheduling

### 10.1 Room Finder

- Akses mahasiswa/dosen; **bukan tamu**.
- Filter minimum sesuai data: gedung/lantai, jenis kelas/lab, tanggal/waktu, kondisi/ketersediaan. Jangan menampilkan filter yang backend belum mendukung.
- List dan map saling mengacu ke `room_id` yang sama. Detail ruang memuat nama, lantai, kapasitas, foto bila ada, jadwal, kondisi dan aturan penggunaan yang relevan.
- “Tidak terjadwal” adalah status temporal berdasarkan rentang yang diminta, bukan deteksi kehadiran fisik.
- Ruangan ditutup memiliki label serta alasan ringkas yang aman jika tersedia; CTA reservasi disabled dengan pesan, bukan hanya disembunyikan.

### 10.2 Form reservasi

Urutan input direkomendasikan: pilih tujuan → pilih ruangan → tanggal dan interval → jumlah peserta → informasi mata kuliah/dosen/kelas **hanya jika relevan** → tinjau → konfirmasi. Aturan reservasi dapat berbeda antar-ruangan dan diatur admin.

| Perilaku | Kriteria UX |
|---|---|
| Input kosong/tidak valid | Pesan per field; data tetap |
| Dosen atau kelas tidak relevan | Jangan memaksa input akademik untuk belajar kelompok/rapat bila tidak diperlukan |
| Slot bentrok | Jelaskan konflik dalam bahasa pengguna tanpa membocorkan detail privat |
| Kapasitas/penutupan/kebijakan gagal | Jelaskan alasan dan aksi koreksi |
| Dua pengguna memesan slot sama | Gunakan respons backend; hanya satu reservasi terkonfirmasi |
| Submit masih berjalan | Satu loading state; cegah double tap |
| Network timeout setelah submit | Jangan langsung mengulang POST; cek hasil/riwayat sesuai kontrak API terlebih dahulu |
| Pembatalan | Konfirmasi tindakan, lalu tampilkan hasil server |

**Rekomendasi alternatif** waktu/ruangan (Should) dapat ditampilkan setelah bentrok, tetapi **Must** tetap menampilkan alasan konflik meskipun rekomendasi belum dibuat.

### 10.3 Penanda waktu

- Tampilkan jam pengguna dalam WIB untuk kasus kampus dengan tanggal/waktu lokal yang jelas.
- API mengirim instant UTC untuk reservasi; Flutter mengubah ke waktu tampilan.
- Untuk jadwal berulang mingguan, gunakan label hari + jam lokal tanpa menyalahartikan sebagai satu tanggal mutlak.

---

## 11. Facility Reporting dan status

### 11.1 Form laporan

1. Pilih lokasi melalui daftar manual, scan QR, atau denah; dukung area umum (koridor/tangga/toilet) bila sumber data memiliki lokasi tersebut.
2. Pilih kategori dari **delapan kategori final**: AC/ventilasi, proyektor, komputer, meja/kursi, listrik/lampu, toilet/sanitasi, kerusakan bangunan, keamanan fasilitas.
3. Tulis deskripsi masalah.
4. Ambil/unggah **minimal satu foto** dan tampilkan preview.
5. Review dan kirim. Status awal **Menunggu verifikasi**.

Batas ukuran, jumlah maksimum, dan format file mengikuti konfigurasi API yang akan difinalisasi; jangan menetapkan angka seolah sudah disetujui. Tampilkan error upload spesifik dan pertahankan input lain.

### 11.2 Daftar, detail, dan privasi

| Viewer | Yang boleh terlihat |
|---|---|
| Pelapor (mahasiswa/dosen) | Laporan milik sendiri, status, detail/bukti yang diizinkan, histori |
| Mahasiswa/dosen lain | Ringkasan kondisi fasilitas **tanpa identitas pelapor dan tanpa bukti privat** |
| Admin | Detail yang diperlukan untuk verifikasi dan penanganan |
| Tamu | Tidak mengakses laporan/detail kondisi privat; hanya info lokasi publik sesuai baseline |

Pengguna tidak boleh mengetahui identitas pelapor dari nama file, URL gambar, response error, preview, atau tooltip. Jangan menampilkan URL langsung ke file privat.

### 11.3 Timeline penanganan

```mermaid
flowchart LR
    S[Menunggu verifikasi] --> V[Diverifikasi]
    S --> X[Ditolak + alasan]
    V --> P[Dalam perbaikan]
    P --> C[Selesai + catatan]
```

- Ubah status pada UI **hanya berdasarkan respons server berhasil**.
- Penolakan memerlukan alasan; penyelesaian memerlukan catatan; foto penyelesaian opsional.
- Feedback pelapor dan pesan admin mengikuti prioritas Could.
- Laporan yang belum diverifikasi **tidak otomatis menutup ruangan**; admin memutuskan pembatasan setelah verifikasi. Jika ruang ditutup, Room Finder memperbarui informasi dan melarang reservasi baru sesuai kebijakan.
- Kategori keamanan/kerusakan berbahaya harus menampilkan anjuran menghubungi petugas kampus secara langsung; aplikasi bukan sistem tanggap darurat.
- Dukungan laporan duplikat adalah **Should**, bukan pengganti fitur kirim laporan dasar.

---

## 12. Struktur halaman website admin Laravel

### 12.1 Information Architecture — web

```mermaid
flowchart TB
    Login[Admin Login] --> Dashboard[Overview Dashboard]
    Dashboard --> M[Master Data]
    Dashboard --> N[Navigation Management]
    Dashboard --> A[Academic & Reservation]
    Dashboard --> F[Facility Reporting]
    Dashboard --> S[System]
    M --> Users[Pengguna & akademik]
    M --> Bld[Gedung, lantai, ruang, fasilitas]
    N --> Floor[Unggah denah + skala]
    N --> Graph[Klik node + form edge]
    N --> QR[QR checkpoint]
    N --> Publish[Validasi dan publikasi]
    A --> Schedule[Jadwal tabel + kalender]
    A --> Reserv[Reservasi & kebijakan]
    F --> Reports[Daftar laporan, detail, keputusan]
    S --> Config[Pengaturan]
    S --> Extras[Analitik/Export/Audit bila aktif]
```

### 12.2 Layout dashboard

- Sidebar untuk pengelompokan menu; header untuk judul halaman, identitas admin dan aksi relevan.
- Overview menampilkan statistik yang disetujui: jumlah pengguna, gedung/ruangan, status ketersediaan, jumlah reservasi, laporan aktif, kondisi fasilitas, reservasi hari ini, laporan selesai.
- **Statistik kondisi dan availability** wajib mempunyai konteks waktu/sumber perhitungan; jangan mengklaim occupancy real-time.
- Diagram/chart analytics enam indikator adalah Should; dashboard dasar tidak menunggu Chart.js.
- Prioritaskan data yang bisa ditindaklanjuti; hindari grafik dekoratif tanpa pertanyaan bisnis yang dijawab.

### 12.3 Pola CRUD dan tabel

| Elemen | Perilaku |
|---|---|
| Toolbar | Search/filter yang didukung backend; CTA “Tambah …” bila admin punya izin |
| Table | Header jelas, status berlabel, action menu, sort/pagination bila relevan |
| Form create/edit | Label, validasi server, field yang terkait, tombol simpan/batal |
| Delete/nonaktif | Konfirmasi + penjelasan dampak relasi/soft delete |
| Empty state | “Belum ada [objek]” + CTA tambah jika memungkinkan |
| Error state | Gagal memuat/menyimpan + retry, jangan membocorkan stack trace |
| Bulk actions | Tidak perlu ditambahkan jika belum menjadi requirement |

### 12.4 Editor denah Level 2 (Must)

1. Pilih gedung dan lantai.
2. Unggah denah serta set skala.
3. Klik posisi pada kanvas untuk menambah node; koordinat dinormalisasi (0–1) secara konsisten.
4. Isi metadata node dan kaitan ruang bila perlu.
5. Hubungkan node dengan **form edge**, termasuk bobot otomatis yang dapat dikoreksi manual, arah, dan tangga/lift lintas lantai.
6. Tentukan QR checkpoint strategis.
7. Simpan draft → jalankan validasi (denah, skala, node, edge, keterhubungan, tujuan/QR) → publikasikan setelah valid.

**Tidak termasuk:** editor CAD atau drag-and-drop lengkap. Tampilkan indikator node terpilih, node tersimpan, koneksi aktif/nonaktif, serta pesan validasi yang menyebut objek dan tindakan perbaikan. **Data draft tidak terlihat oleh guest/mobile publik.**

### 12.5 Penanganan laporan dan reservasi admin

- Tabel laporan: kategori, lokasi, status, urgensi, tanggal dan filter; detail dengan foto privat untuk admin, riwayat, keputusan, catatan.
- Tabel reservasi: tanggal/ruang/status/pemilik sesuai akses; batalkan dengan konfirmasi; kontrol batas/policy/closure terpisah jelas dari pengeditan data lain.
- Saat perubahan status ruang dapat memengaruhi reservasi lama, tampilkan dampak yang diketahui dan jangan mengklaim pembatalan otomatis; kebijakan penanganan booking aktif masih terbuka.

---

## 13. Loading, empty, error, success, dan sinkronisasi

### 13.1 State matrix

| State | Flutter | Admin Blade |
|---|---|---|
| Initial loading | Skeleton/list placeholder, loading indicator di map | Skeleton tabel/kartu atau progress yang jelas |
| Fetch empty | Pesan kosong normal; CTA atau reset filter | “Belum ada data” dan CTA tambah/filter |
| Filter no results | “Tidak ada hasil untuk filter ini”; reset filter | Sama, tanpa menganggap backend gagal |
| Network failure | “Koneksi bermasalah”; retry, pertahankan data lama jika aman | Banner error + retry, form tidak hilang |
| Auth expired | Hentikan aksi privat; ajak login ulang | Redirect login admin/419 session sesuai mekanisme web |
| Forbidden | Jelaskan tidak punya akses, tanpa detail resource privat | Halaman akses ditolak, bukan menu rusak |
| Validation (422) | Pesan tiap field, pertahankan input | Error inline tiap field |
| Conflict (409) | Alasan bentrok/versi data berubah + aksi perbarui | Notifikasi konflik + refresh data |
| Operation pending | Disable submit ganda | Disable tombol dan tampilkan progress |
| Success | Status/tanggal/id sesuai respons server | Feedback singkat + data terbarui |
| No route / invalid QR | Fallback posisi manual/scan ulang | Perbaiki graph/QR sebelum publikasi |

### 13.2 Contoh microcopy Indonesia–Inggris

| Kondisi | ID | EN |
|---|---|---|
| Cari lokasi | `Cari lokasi` | `Find a location` |
| Mulai navigasi | `Mulai navigasi` | `Start navigation` |
| Scan QR gagal | `QR tidak dikenali. Pindai ulang atau pilih posisi manual.` | `QR code not recognized. Scan again or choose a starting point.` |
| Tidak ada rute | `Rute tidak tersedia untuk titik yang dipilih.` | `No route is available for the selected points.` |
| Slot konflik | `Waktu ini berbenturan dengan jadwal yang ada.` | `This time conflicts with an existing schedule.` |
| Reservasi sukses | `Reservasi berhasil dikonfirmasi.` | `Your reservation is confirmed.` |
| Laporan terkirim | `Laporan berhasil dikirim dan menunggu verifikasi.` | `Report submitted and awaiting verification.` |
| PDR estimasi | `Perkiraan posisi; pindai QR untuk mengoreksi.` | `Estimated position; scan a QR code to correct it.` |
| Laporan berbahaya | `Jika kondisi membahayakan, segera hubungi petugas kampus.` | `If there is immediate danger, contact campus staff directly.` |

Bahasa Inggris (Could) hanya perlu diimplementasikan bila fitur bahasa ganda masuk rilis; fallback MVP yang konsisten menggunakan Bahasa Indonesia. **Konten admin** seperti nama ruangan/deskripsi tidak diterjemahkan otomatis.

### 13.3 Refresh dan polling

- Data inti diperbarui saat halaman dibuka, setelah operasi berhasil, melalui pull-to-refresh, atau polling **selektif** pada layar yang memerlukan pembaruan aktif. Interval belum ditetapkan.
- Hindari notifikasi “berhasil” sebelum backend mengonfirmasi.
- Selama fetch ulang, data yang masih berlaku dapat tetap terlihat dengan indikator pembaruan, tetapi jangan mengizinkan booking menggunakan availability yang sudah usang tanpa validasi server.
- Jika graf berubah (`graph_version`), beri tahu bahwa peta perlu dimuat ulang bila rute sedang menggunakan versi lama.
- Notifikasi in-app adalah Should; UI Must tetap bisa digunakan tanpa notifikasi.

---

## 14. Aksesibilitas dan dukungan bahasa

### 14.1 Checklist aksesibilitas yang disepakati

- [ ] **Teks mudah dibaca**, konsisten dengan hierarki Manrope.
- [ ] **Tombol mudah disentuh**, termasuk scan QR, switch lantai dan konfirmasi.
- [ ] **Kontras warna memadai**; semua token diuji secara nyata.
- [ ] **Ikon dengan teks** atau accessible label pada aksi yang hanya punya ikon.
- [ ] **Error jelas**, menjelaskan apa yang gagal dan cara memperbaikinya.
- [ ] **Text scaling** mengikuti pengaturan perangkat; layout tidak overflow.
- [ ] **Penggunaan satu tangan** untuk aksi navigasi utama sebisa mungkin.
- [ ] **Konfirmasi sebelum tindakan penting** seperti batalkan reservasi dan publikasi gedung.

**Rekomendasi tambahan teknis** (bukan fitur baru): status tidak hanya warna; urutan fokus keyboard admin logis; dukungan screen reader melalui semantic label jika komponen dapat diakses; jangan memaksa animasi nonesensial jika pengguna mengurangi gerakan.

### 14.2 Bahasa & fallback

- Gunakan localization keys (`navigation.start`, `reservation.conflict`, dll.), bukan string yang tersebar.
- UI Indonesia adalah fallback aman; ketika bilingual tersedia, label, error, tanggal, tombol dan help text diterjemahkan secara konsisten.
- Istilah domain harus stabil: “ruangan”, “lantai”, “reservasi”, “laporan”, “menunggu verifikasi”, “dikonfirmasi”.
- Jangan secara otomatis menerjemahkan nama gedung, lokasi, deskripsi kerusakan dan pesan admin (baseline `ui-only`).
- Uji layout pada label Inggris yang lebih panjang dan Android dengan ukuran font besar.

### 14.3 Izin perangkat dan privasi

Minta izin lokasi hanya ketika navigasi membutuhkannya; kamera ketika scan QR/ambil foto; galeri bila unggah foto; sensor gerakan ketika PDR dipakai, sesuai perilaku dan izin OS Android. Jika ditolak, sediakan fallback yang sesuai. **Tidak ada izin lokasi background atau tracking historis** dalam scope MVP.

---

## 15. Responsive rules, adaptasi platform, dan input perangkat

Nilai breakpoint di bawah adalah **usulan layout**, bukan requirement bisnis baru.

| Area | Usulan ambang | Adaptasi |
|---|---|---|
| Flutter compact | `<600 dp` | Bottom navigation, layout satu kolom, full-screen map |
| Flutter lebar | `≥600 dp` (jika diuji) | Batasi lebar panel, peta tetap dominan; tidak wajib tablet MVP |
| Web sempit | `<768 px` | Sidebar collapsible, form satu kolom, tabel overflow |
| Web medium | `768–1199 px` | Sidebar + 2 kolom konten bila cukup |
| Web lebar | `≥1200 px` | Sidebar tetap, cards 3–4 kolom, detail/editor kanvas luas |

**Perbedaan penting:** Flutter memakai touch/gesture, safe area, back button Android, virtual keyboard, scan kamera; admin web memakai mouse/keyboard, focus ring, dialog yang dapat ditutup dengan aman, dan tabel responsif. Jangan memaksakan satu layout identik lintas platform.

### 15.1 Fullscreen map + safe areas

- Perhitungkan status bar, navigation gestures, keyboard dan notch.
- Bottom sheet tidak boleh menutup tombol recenter, switch lantai, scan QR, atau penunjuk tujuan.
- Saat keyboard pencarian aktif, map dapat berkurang ruangnya tetapi tombol konfirmasi tetap dapat dijangkau.

### 15.2 Web table + editor denah

- Table dengan banyak kolom scroll horizontal **di dalam container**, bukan seluruh halaman.
- Editor node menyediakan zoom/pan kanvas bila perlu serta konfirmasi titik; jangan mengandalkan klik piksel mentah tanpa penyesuaian transform/viewport.
- Konversi koordinat view → normalized harus diuji saat kanvas berubah ukuran.

---

## 16. Implementasi design system dan ownership

### 16.1 Struktur Flutter (feature-first; usulan)

```text
mobile/lib/
  app/
    theme/           # app_colors.dart, typography.dart, theme.dart
    localization/    # strings dan locale
    routes/
  core/
    widgets/         # AppButton, AppField, StatusLabel, EmptyState
    constants/       # spacing, radius, sizes
  features/
    authentication/
    home/
    navigation/
    room_finder/
    reservation/
    facility_report/
    profile/
    # should/could hanya jika diimplementasikan
```

- `ThemeData` dan `ColorScheme` memetakan token semantik; jangan meletakkan `Color(0xFF4F46E5)` di seluruh screen.
- Gunakan Manrope via aset font yang sesuai lisensi atau dependency font yang disepakati; dukungan text scaling jangan dimatikan.
- Riverpod dipakai untuk state produk, bukan untuk setiap warna/padding statis.
- Komponen `StatusLabel` memakai enum/domain status dan label terjemahan yang terpusat.
- Satu service/router mengelola autentikasi & guest guard; server tetap menegakkan RBAC.

### 16.2 Struktur Laravel Blade/Tailwind (usulan)

```text
backend/
  resources/
    css/app.css                # semantic CSS variables / Tailwind theme
    views/
      layouts/admin.blade.php  # sidebar, header, content slot
      components/              # button, input, status, table, modal, empty
      admin/
        dashboard/
        buildings/
        floors/
        rooms/
        map/
        schedules/
        reservations/
        reports/
        settings/
  public/                      # hanya aset publik; bukan bukti laporan privat
```

- Token visual disamakan dengan Flutter melalui satu file acuan token atau tabel di dokumen ini, bukan berbagi source code lintas bahasa.
- Tailwind utilities dipakai sesuai komponen; Alpine.js hanya untuk state lokal yang memang interaktif (modal, menu, filter UI), bukan mengganti validasi Laravel.
- Foto bukti privat di-stream melalui route berotorisasi, tidak diakses memakai `/storage/...` publik.

### 16.3 Contoh token sumber (usulan implementasi)

```json
{
  "color": {
    "light": {
      "primary": "#4F46E5",
      "canvas": "#F8FAFC",
      "surface": "#FFFFFF",
      "textPrimary": "#0F172A",
      "border": "#CBD5E1"
    },
    "dark": {
      "primary": "#818CF8",
      "canvas": "#111827",
      "surface": "#1F2937",
      "textPrimary": "#F9FAFB",
      "border": "#374151"
    }
  },
  "fontFamily": "Manrope",
  "spacing": [4, 8, 12, 16, 20, 24, 32, 40],
  "radius": {"control": 12, "card": 16, "dialog": 16}
}
```

JSON ini **contoh representasi token**, bukan file wajib atau format yang harus persis sama. Konfirmasi/ubah token sekali di design system lalu aplikasikan konsisten pada Flutter dan web.

### 16.4 Alur kerja dua developer dan AI coding tools

1. Tentukan referensi UI final/wireframe halaman Must, tanpa menunggu halaman Could.
2. Buat token dan komponen minimum lebih dulu; tangkap screenshot awal untuk review.
3. Flutter developer mengimplementasikan screen dan state sesuai API Specification; backend developer menyiapkan Blade admin dengan token yang sama.
4. Keduanya menguji alur lengkap, termasuk permission denied, invalid QR, konflik booking, dan file privat.
5. Setiap pull request harus memiliki screenshot/perubahan UI, states yang diuji, dan penjelasan jika mengubah token.
6. AI coding prompt harus menyebut requirement ID, prioritas, kontrak API, token dan larangan menambah fitur/dependensi tanpa kebutuhan.

**Definition of Done desain untuk sebuah halaman:** alur utama jalan; state loading/empty/error jelas; teks tidak overflow; akses guest/owner/role benar; warna/spacing sesuai token; tidak mengarang status sukses; screenshot light mode tersedia; dark/bilingual bila aktif diuji terpisah.

---

## 17. Quality checklist dan acceptance mapping

### 17.1 Matriks pemeriksaan UI (belum diuji)

| UI-ID | Verifikasi | Metode | Referensi utama |
|---|---|---|---|
| UI-AT-01 | Tamu dapat navigasi tanpa melihat layanan akademik privat | Manual role review | RB §2, PR-001, FR-001–007 |
| UI-AT-02 | Posisi GPS unavailable → ada alternatif yang jujur | Manual device/location denied | PR-002/004, AD-02 |
| UI-AT-03 | Denah dua lantai menampilkan label simulasi dan rute lintas lantai | Manual + graf uji | PR-003, FR-008–021 |
| UI-AT-04 | QR invalid mempertahankan posisi dan membuka fallback manual | Manual QR error | PR-004, AD-03 |
| UI-AT-05 | Rute tidak ada menampilkan error, bukan garis palsu | Uji edge nonaktif | PR-003, AD-03 |
| UI-AT-06 | Room Finder membedakan waktu terjadwal/ditutup tanpa mengklaim okupansi | Data dummy | PR-005, FR-022–025 |
| UI-AT-07 | Reservasi konflik/kapasitas gagal dengan pesan jelas dan form tetap | API 409/422 | PR-006–007, AD-06 |
| UI-AT-08 | Submit/timeout tidak menyebabkan UX pengiriman berulang sembarang | Simulasi jaringan | API §9/15, PR-007 |
| UI-AT-09 | Laporan mewajibkan foto, lokasi termasuk area umum, kategori tepat | Form validation | PR-008, AD-09 |
| UI-AT-10 | Ringkasan laporan tidak membocorkan pelapor atau bukti | Role/privacy review | PR-008–010, API §10 |
| UI-AT-11 | Admin dapat memvalidasi graf sebelum publish dan draft tidak publik | E2E admin + guest | PR-012/013, AD-11 |
| UI-AT-12 | Teks, kontras, target sentuh, text scaling, state dan konfirmasi diperiksa | Device/viewport review | NFR-010–012, FR-062 |
| UI-AT-13 | PDR jika ada ditandai estimasi dan dapat fallback QR/manual | Should-only test | PR-014–015 |
| UI-AT-14 | Dark mode, bilingual, onboarding hanya diuji jika masuk release | Could-only test | PR-031–033 |
| UI-AT-15 | Semua screen mempunyai visual hierarchy konsisten dan tidak berlebihan | Screenshot review kedua developer | RB §9, NFR-011 |

### 17.2 Checklist visual sebelum demo

- [ ] Satu warna primer dominan untuk CTA, bukan indigo untuk seluruh background.
- [ ] Form login/reservasi/laporan memakai komponen dan pesan konsisten.
- [ ] Layar peta menggunakan ruang layar secara efisien tanpa panel menutupi rute.
- [ ] Setiap status menggunakan label, tidak hanya warna.
- [ ] Android font besar tidak mengakibatkan overflow atau CTA tertutup.
- [ ] Web admin tetap usable pada lebar laptop umum.
- [ ] Data dummy dan denah simulasi diberi penanda yang benar.
- [ ] Tidak ada foto bukti atau identitas pelapor muncul pada guest/user lain.
- [ ] Tidak ada mockup success yang tidak sesuai respons backend.
- [ ] Fitur Should/Could yang belum jadi tidak tampil sebagai tombol aktif tanpa penjelasan.

---

## 18. Open decisions dan kendali perubahan

| ID | Keputusan/parameter | Status v1.0 | Penanggung jawab usulan |
|---|---|---|---|
| UX-OD-01 | Referensi visual PNG/SVG/link, revisi warna brand, style ikon dan logo final | **Terbuka**; konsep C dan Indigo tetap baseline | Tim UI/UX + pengguna |
| UX-OD-02 | Token numerik final berdasarkan contrast testing dan screenshot device | **Usulan implementasi** dalam dokumen ini | Flutter + admin web |
| UX-OD-03 | Ukuran pasti perangkat demo dan matriks viewport | **Belum dikunci** | Tim mobile/web |
| UX-OD-04 | Implementasi dark/system mode dan bilingual pada MVP | **Could**, bukan Must | Product owner/tim |
| UX-OD-05 | Onboarding 3 halaman dan animasi tambahan pada MVP | **Could**, tidak menghalangi core | Product owner/tim |
| UX-OD-06 | Universal Search & Activity terpadu (`PR-034/035`) | **Prioritas belum dikunci**; fungsi dasar tetap Must | Product owner/tim |
| UX-OD-07 | Batas foto, retry timeout dan polling intervals | **Ikuti keputusan API/config/test** | Backend + Flutter |
| UX-OD-08 | Routing outdoor provider dan peta/tiles pada light/dark | **Belum final**; jangan mengklaim petunjuk outdoor selalu tersedia | Tim navigasi |
| UX-OD-09 | Threshold PDR, map matching dan rerouting | **Should; perlu pengujian** | Tim navigasi |
| UX-OD-10 | Kebijakan booking aktif saat admin menutup ruang | **Masih terbuka**; UI tidak berjanji auto-cancel | Tim backend + product owner |

**Change policy:** perubahan yang hanya menyempurnakan visual tanpa mengubah fungsi bisa menjadi revisi guideline. Perubahan hak akses, business rule, scope, API field, atau prioritas MoSCoW harus diperbarui lebih dahulu pada dokumen sumber terkait dan dinilai dampaknya terhadap SRS, API, serta testing. Jangan mengubah requirement diam-diam melalui prompt AI coding.

---

## 19. Riwayat versi

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 21 November 2026 | Pedoman UI/UX pertama berdasarkan dokumen final UniPath; token dan breakpoint diberikan sebagai usulan implementasi, tanpa menambah scope fitur |

---

**Catatan akhir:** Dokumen ini adalah spesifikasi desain dan proses review, **bukan** desain Figma/SVG final, bukan bukti implementasi Flutter/Blade telah selesai, dan bukan hasil audit aksesibilitas. Scope utama UniPath tetap navigasi kampus, Smart Room Finder & Scheduling, dan Facility Reporting; seluruh UI pendukung harus membantu ketiganya, bukan menjadi proyek terpisah.
