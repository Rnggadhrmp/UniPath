import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/config/api_config.dart';

void main() {
  test('API base URL keeps its version path when resolving endpoints', () {
    final config = ApiConfig(baseUrl: 'http://127.0.0.1:8000/api/v1');

    expect(
      config.endpoint('auth/login').toString(),
      'http://127.0.0.1:8000/api/v1/auth/login',
    );
    expect(config.endpoint('/auth/me').path, '/api/v1/auth/me');
  });

  test('API base URL accepts an explicit host URL from dart define', () {
    final config = ApiConfig(baseUrl: 'https://api.example.test/api/v1/');

    expect(
      config.endpoint('auth/logout').toString(),
      'https://api.example.test/api/v1/auth/logout',
    );
  });
}
