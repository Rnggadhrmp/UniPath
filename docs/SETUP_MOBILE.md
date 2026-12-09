# Setup aplikasi Android Flutter

> Untuk APK dan perangkat pameran yang sudah disiapkan, ikuti [startup USB 18083 dan lokasi arsip](final/OPERASI-DAN-PEMULIHAN.md). Contoh endpoint pengembangan di bawah memakai konfigurasi yang berbeda.

Panduan ini menggunakan project di `mobile/` dan backend lokal. Jangan gunakan kredensial, token, atau konfigurasi signing milik orang lain.

## Prasyarat yang terverifikasi

`pubspec.yaml` mensyaratkan Dart SDK `^3.13.2`; lingkungan validasi terakhir memakai Flutter 3.47.2 dan Dart 3.13.2. Dependency dipatok oleh `pubspec.lock`. Build Android terakhir memakai Android SDK 36, Gradle 9.3.1, AGP 9.1.0, Kotlin Gradle Plugin 2.4.0, Java 25 dari JBR Android Studio, serta NDK/CMake yang dipilih oleh konfigurasi Flutter/plugin. Ini adalah kombinasi yang pernah membangun APK di workstation pengembangan, bukan jaminan clean install pada semua mesin.

Pasang Flutter SDK, Android Studio/Android SDK, Java yang dapat dipakai Gradle, platform/build tools yang dibutuhkan Flutter, serta Android SDK licenses sesuai kebijakan mesin. Hubungkan perangkat hanya jika memang hendak menjalankan aplikasi; untuk tes unit tidak diperlukan perangkat.

## Flavor aplikasi Android

Gradle menyediakan dua flavor yang dipilih secara eksplisit saat menjalankan atau membangun aplikasi:

| Flavor | Application ID | Entrypoint | Tujuan |
|---|---|---|---|
| `standard` | `id.ac.unp.unipath` | `lib/main.dart` | Aplikasi UniPath utama. |
| `pilot` | `id.ac.unp.unipath.pilot` | `lib/pilot_main.dart` | Pilot navigasi satu lantai yang terisolasi; dipasang sebagai aplikasi terpisah. |

Entrypoint tidak dipilih otomatis oleh flavor; sertakan `-t` pada setiap perintah. Flavor `pilot` tidak memakai integrasi Laravel untuk menyimpan anotasi. PNG dipilih melalui galeri dan tidak dibundel. Pilot dapat menyimpan satu snapshot graf lokal dan memuatnya kembali jika fingerprint SHA-256 PNG cocok. Jangan menimpa snapshot pameran saat menguji. Biaya rute adalah jumlah sambungan konseptual, bukan meter atau jarak fisik terverifikasi.

Jalankan aplikasi utama:

```powershell
flutter run --flavor standard -t lib/main.dart
```

Bangun APK debug aplikasi utama:

```powershell
flutter build apk --debug --flavor standard -t lib/main.dart
```

Jalankan dan bangun pilot terisolasi:

```powershell
flutter run --flavor pilot -t lib/pilot_main.dart
flutter build apk --debug --flavor pilot -t lib/pilot_main.dart
```

APK debug berada di `mobile/build/app/outputs/flutter-apk/app-standard-debug.apk` dan `mobile/build/app/outputs/flutter-apk/app-pilot-debug.apk`. Kedua ID berbeda sehingga pilot terpasang terpisah dari aplikasi utama.

## Dependency, analyzer, tes, dan build

Di PowerShell:

```powershell
Set-Location D:\laragon\www\UniPath\mobile
flutter pub get
flutter analyze --no-pub
flutter test --no-pub
flutter build apk --debug --flavor standard -t lib/main.dart
```

Build APK debug dengan base URL backend yang dipilih:

```powershell
flutter build apk --debug --flavor standard -t lib/main.dart --dart-define=API_BASE_URL=http://10.0.2.2/UniPath/backend/public/api/v1
```

Folder build adalah artefak lokal dan tidak perlu di-commit. Jangan menimpa APK yang sedang dipakai developer lain tanpa koordinasi.

## Memilih alamat API

Kode di `lib/core/config/api_config.dart` menerima compile-time define `API_BASE_URL`. Jika tidak diatur, nilai debug default adalah `http://10.0.2.2/UniPath/backend/public/api/v1`, untuk Android Emulator yang mengakses komputer host. Release menolak URL non-HTTPS dan mewajibkan `API_BASE_URL` HTTPS.

### Android Emulator

Jalankan Apache/Laragon pada komputer host dan gunakan `10.0.2.2`, bukan `localhost` atau `127.0.0.1` dari dalam emulator:

```powershell
flutter run --flavor standard -t lib/main.dart --dart-define=API_BASE_URL=http://10.0.2.2/UniPath/backend/public/api/v1
```

### Perangkat Android fisik melalui USB

Jika Apache lokal mendengarkan di port 80, hubungkan perangkat dengan ADB dan buat reverse tunnel:

```powershell
$deviceId = '<ID_PERANGKAT>' # Ganti dengan serial dari adb devices -l
adb devices -l
adb reverse tcp:8080 tcp:80
flutter run --flavor standard -t lib/main.dart -d $deviceId --dart-define=API_BASE_URL=http://127.0.0.1:8080/UniPath/backend/public/api/v1
```

`127.0.0.1:8080` di perangkat diteruskan ke port 80 host melalui USB. Perintah ini tidak menggantikan autentikasi API.

### Perangkat fisik melalui LAN

Gunakan alamat IP LAN komputer yang menjalankan Apache, misalnya `http://<IP_LAN>/UniPath/backend/public/api/v1`. Telepon dan komputer harus berada di jaringan lokal yang saling menjangkau; Apache harus menerima koneksi dari jaringan itu. Gunakan hanya jaringan development tepercaya dan jangan expose server development ke internet. Jangan gunakan `10.0.2.2` pada ponsel fisik.

## HTTP debug dan HTTPS release

Manifest Android pada source utama meminta izin internet. Manifest khusus `debug` mengaktifkan cleartext HTTP untuk pengembangan lokal; konfigurasi release di API client tetap mewajibkan HTTPS. Jangan mengubah manifest utama untuk mengizinkan HTTP release dan jangan mengirim data akun melalui jaringan publik tanpa HTTPS.

Release signing belum siap distribusi: konfigurasi Gradle saat ini menandatangani release dengan debug signing config. Jangan publikasikan APK release sebelum tim menyiapkan dan memeriksa signing key, konfigurasi HTTPS, dan proses distribusi yang aman.

## Gradle Wrapper dan troubleshooting

Android Gradle files meminta Gradle 9.3.1, AGP 9.1.0, dan Kotlin 2.4.0. Pada clean checkout, Flutter SDK tepercaya pernah mengisi file wrapper yang diabaikan Git lalu build berhasil. Direct invocation `gradlew` dari clean checkout tanpa wrapper generated belum diverifikasi; gunakan perintah `flutter build` sebagai jalur utama. Build pertama dapat mengunduh Gradle dan dependency Maven, mengompilasi plugin native, dan memerlukan beberapa menit. Pastikan jaringan workstation mengizinkan akses dependency resmi; jangan menonaktifkan TLS atau mengubah cache/SDK global untuk mengatasi masalah.

Jika gagal:

1. Periksa `flutter doctor -v`, `flutter --version`, `java -version`, dan `adb devices -l`.
2. Pastikan `flutter pub get` berhasil dan API URL sesuai jenis perangkat.
3. Pastikan Laragon/API dapat diakses dari komputer host sebelum mencoba dari Android.
4. Baca error awal pada log Gradle/Flutter; jangan menyimpulkan bahwa build gagal hanya karena build pertama belum menampilkan output sesaat.
5. Jangan hapus cache SDK/Gradle, mengganti versi plugin, atau memasang AVD/SDK baru tanpa review.

Login, pengajuan laporan, reservasi, keputusan admin, atau perubahan status bukan bagian dari smoke test build. Gunakan alur validasi aman di [Team handoff](TEAM_HANDOFF.md).
