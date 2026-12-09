import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:unipath/core/config/api_config.dart';
import 'package:unipath/core/storage/token_storage.dart';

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

  test('Exhibition build only accepts explicit private LAN API URLs', () {
    final config = ApiConfig.exhibition(
      baseUrl: 'http://192.168.50.4/UniPath/backend/public/api/v1',
    );
    expect(
      config.endpoint('auth/me').toString(),
      'http://192.168.50.4/UniPath/backend/public/api/v1/auth/me',
    );
    for (final invalid in [
      '',
      'http://127.0.0.1:18089/api/v1',
      'http://10.0.2.2',
      'http://192.168.1.256/api/v1',
      'http://10.0.0.example/api/v1',
      'http://172.32.0.1/api/v1',
      'https://example.test/api/v1',
      'http://user:password@192.168.50.4/api/v1',
    ]) {
      expect(
        () => ApiConfig.exhibition(baseUrl: invalid),
        throwsFormatException,
      );
    }
  });

  test('Exhibition USB only accepts an explicit loopback endpoint', () {
    const usbUrl = 'http://127.0.0.1:18083/UniPath/backend/public/api/v1';
    final config = ApiConfig.exhibition(baseUrl: usbUrl, viaUsb: true);
    expect(config.endpoint('buildings').toString(), '$usbUrl/buildings');
    expect(config.tokenScope, '$usbUrl/');
    for (final invalid in [
      'http://127.0.0.1/api/v1',
      'http://127.0.0.1:80/api/v1',
      'http://127.0.0.1:65536/api/v1',
      'http://localhost:18083/api/v1',
      'http://192.168.50.4:18083/api/v1',
      'https://127.0.0.1:18083/api/v1',
      'http://127.0.0.1:18083/admin',
      'http://user:password@127.0.0.1:18083/api/v1',
    ]) {
      expect(
        () => ApiConfig.exhibition(baseUrl: invalid, viaUsb: true),
        throwsFormatException,
      );
    }
  });

  test(
    'Exhibition token storage isolates hosts from QA and production',
    () async {
      FlutterSecureStorage.setMockInitialValues({});
      final normal = SecureTokenStorage();
      final first = SecureTokenStorage(
        exhibitionScope: ApiConfig.exhibition(
          baseUrl: 'http://192.168.50.4/api/v1',
        ).tokenScope,
      );
      final second = SecureTokenStorage(
        exhibitionScope: ApiConfig.exhibition(
          baseUrl: 'http://127.0.0.1:18083/api/v1',
          viaUsb: true,
        ).tokenScope,
      );
      await normal.writeToken('normal-test-token');
      expect(await first.readToken(), isNull);
      await first.writeToken('exhibition-test-token');
      expect(await second.readToken(), isNull);
      expect(await normal.readToken(), 'normal-test-token');
      await first.deleteToken();
      expect(await normal.readToken(), 'normal-test-token');
    },
  );
}
