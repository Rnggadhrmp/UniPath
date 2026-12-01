class ApiConfig {
  ApiConfig({required String baseUrl}) : baseUri = _normalize(baseUrl);

  factory ApiConfig.fromEnvironment() {
    const configuredUrl = String.fromEnvironment('API_BASE_URL');
    if (configuredUrl.isNotEmpty) {
      if (const bool.fromEnvironment('dart.vm.product') &&
          !configuredUrl.startsWith('https://')) {
        throw StateError(
          'Build release UniPath hanya boleh memakai API_BASE_URL HTTPS.',
        );
      }
      return ApiConfig(baseUrl: configuredUrl);
    }

    if (const bool.fromEnvironment('dart.vm.product')) {
      throw StateError(
        'Build release UniPath wajib menetapkan API_BASE_URL HTTPS.',
      );
    }

    // Emulator Android mengakses Apache Laragon di komputer host melalui 10.0.2.2.
    return ApiConfig(baseUrl: 'http://10.0.2.2/UniPath/backend/public/api/v1');
  }

  final Uri baseUri;

  Uri endpoint(String path) {
    final relativePath = path.startsWith('/') ? path.substring(1) : path;
    return baseUri.resolve(relativePath);
  }

  static Uri _normalize(String value) {
    final parsed = Uri.parse(value.trim());
    if ((parsed.scheme != 'http' && parsed.scheme != 'https') ||
        parsed.host.isEmpty ||
        parsed.hasQuery ||
        parsed.hasFragment) {
      throw FormatException(
        'API_BASE_URL harus berupa URL HTTP(S) yang valid.',
      );
    }

    final path = parsed.path.endsWith('/') ? parsed.path : '${parsed.path}/';
    return parsed.replace(path: path);
  }
}
