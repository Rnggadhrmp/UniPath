class ApiConfig {
  ApiConfig({required String baseUrl})
    : baseUri = _normalize(baseUrl),
      isExhibition = false;

  ApiConfig.exhibition({required String baseUrl, bool viaUsb = false})
    : baseUri = _normalizeExhibition(baseUrl, viaUsb: viaUsb),
      isExhibition = true;

  factory ApiConfig.fromEnvironment() {
    const configuredUrl = String.fromEnvironment('API_BASE_URL');
    const isRelease = bool.fromEnvironment('dart.vm.product');
    const isProfile = bool.fromEnvironment('dart.vm.profile');
    const useExhibition = bool.fromEnvironment('UNIPATH_EXHIBITION');
    const useUsb = bool.fromEnvironment('UNIPATH_EXHIBITION_USB');
    if (useUsb && !useExhibition) {
      throw StateError('Mode USB memerlukan mode Pameran.');
    }
    if (useExhibition) {
      if (isRelease || isProfile) {
        throw StateError('Mode Pameran hanya didukung di build debug.');
      }
      return ApiConfig.exhibition(baseUrl: configuredUrl, viaUsb: useUsb);
    }
    if (configuredUrl.isNotEmpty) {
      if (isRelease && !configuredUrl.startsWith('https://')) {
        throw StateError(
          'Build release UniPath hanya boleh memakai API_BASE_URL HTTPS.',
        );
      }
      return ApiConfig(baseUrl: configuredUrl);
    }

    if (isRelease) {
      throw StateError(
        'Build release UniPath wajib menetapkan API_BASE_URL HTTPS.',
      );
    }

    // Emulator Android mengakses Apache Laragon di komputer host melalui 10.0.2.2.
    return ApiConfig(baseUrl: 'http://10.0.2.2/UniPath/backend/public/api/v1');
  }

  final Uri baseUri;
  final bool isExhibition;

  String? get tokenScope => isExhibition ? baseUri.toString() : null;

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

  static Uri _normalizeExhibition(String value, {required bool viaUsb}) {
    final uri = _normalize(value);
    if (uri.userInfo.isNotEmpty || !uri.path.endsWith('/api/v1/')) {
      throw const FormatException(
        'API_BASE_URL Pameran harus berakhir dengan /api/v1 tanpa kredensial.',
      );
    }
    if (viaUsb) {
      // Keep this distinct from the emulator endpoint and the LAN build.
      if (uri.scheme != 'http' ||
          uri.host != '127.0.0.1' ||
          !uri.hasPort ||
          uri.port < 1024 ||
          uri.port > 65535) {
        throw const FormatException(
          'Mode Pameran USB memerlukan HTTP ke 127.0.0.1 dengan port eksplisit.',
        );
      }
      return uri;
    }
    final octets = uri.host.split('.').map(int.tryParse).toList();
    final isPrivateIp =
        RegExp(r'^(?:0|[1-9][0-9]{0,2})(?:\.(?:0|[1-9][0-9]{0,2})){3}$')
            .hasMatch(uri.host) &&
        octets.every((octet) => octet != null && octet >= 0 && octet <= 255) &&
        (octets.first == 10 ||
            (octets.first == 172 && octets[1]! >= 16 && octets[1]! <= 31) ||
            (octets.first == 192 && octets[1] == 168));
    if (!isPrivateIp) {
      throw const FormatException(
        'Mode Pameran memerlukan API_BASE_URL ke IPv4 LAN privat yang berakhir '
        'dengan /api/v1 tanpa kredensial.',
      );
    }
    return uri;
  }
}
