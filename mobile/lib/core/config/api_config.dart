class ApiConfig {
  ApiConfig({required String baseUrl}) : baseUri = _normalize(baseUrl);

  factory ApiConfig.fromEnvironment() => ApiConfig(
    baseUrl: const String.fromEnvironment(
      'API_BASE_URL',
      defaultValue: 'http://127.0.0.1:8000/api/v1',
    ),
  );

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
