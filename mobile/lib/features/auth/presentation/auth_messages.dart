import '../../../core/network/api_exception.dart';

String authErrorMessage(Object? error) {
  if (error is! ApiException) {
    return 'Terjadi kendala. Silakan coba kembali.';
  }

  return switch (error.failure) {
    ApiFailure.connection => 'Periksa koneksi internet Anda, lalu coba lagi. Jika masih gagal, coba beberapa saat lagi.',
    ApiFailure.invalidCredentials => 'Login ID atau password tidak sesuai.',
    ApiFailure.accessDenied =>
      'Role akun ini tidak diizinkan masuk melalui aplikasi mobile.',
    ApiFailure.validation => 'Periksa kembali Login ID dan password.',
    ApiFailure.rateLimited =>
      'Terlalu banyak percobaan. Tunggu sebentar sebelum mencoba lagi.',
    ApiFailure.unauthenticated => 'Sesi berakhir. Silakan masuk kembali.',
    ApiFailure.server => 'Layanan sedang bermasalah. Coba beberapa saat lagi.',
    ApiFailure.unexpected => 'Respons server tidak dapat diproses.',
  };
}
