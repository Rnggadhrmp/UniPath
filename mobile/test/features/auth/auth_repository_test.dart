import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/core/network/json_api.dart';
import 'package:unipath/core/storage/token_storage.dart';
import 'package:unipath/features/auth/data/auth_repository.dart';

void main() {
  late _FakeJsonApi api;
  late _MemoryTokenStorage storage;
  late RemoteAuthRepository repository;

  setUp(() {
    api = _FakeJsonApi();
    storage = _MemoryTokenStorage();
    repository = RemoteAuthRepository(api: api, storage: storage);
  });

  test('login sends contract payload and stores token securely', () async {
    api.response = _loginResponse;

    final user = await repository.login(
      loginId: 'SIM-L-01',
      password: 'fake-test-password',
    );

    expect(api.method, 'POST');
    expect(api.path, 'auth/login');
    expect(api.body, {
      'login_id': 'SIM-L-01',
      'password': 'fake-test-password',
    });
    expect(storage.token, 'test-token-value');
    expect(user.role, 'lecturer');
  });

  test(
    'restore calls me with saved bearer and removes expired session',
    () async {
      storage.token = 'test-token-value';
      api.error = const ApiException(
        failure: ApiFailure.unauthenticated,
        statusCode: 401,
      );

      final user = await repository.restoreSession();

      expect(user, isNull);
      expect(api.method, 'GET');
      expect(api.path, 'auth/me');
      expect(api.bearerToken, 'test-token-value');
      expect(storage.token, isNull);
    },
  );

  test('logout sends bearer and deletes local token after success', () async {
    storage.token = 'test-token-value';
    api.response = {'success': true, 'data': null};

    await repository.logout();

    expect(api.method, 'POST');
    expect(api.path, 'auth/logout');
    expect(api.bearerToken, 'test-token-value');
    expect(storage.token, isNull);
  });

  test(
    'logout keeps local token when the API does not confirm success',
    () async {
      storage.token = 'test-token-value';
      api.response = {'success': false};

      await expectLater(repository.logout(), throwsA(isA<ApiException>()));

      expect(storage.token, 'test-token-value');
    },
  );

  test('login failure categories distinguish credentials and role denial', () {
    expect(
      ApiException.fromStatus(401, 'INVALID_CREDENTIALS').failure,
      ApiFailure.invalidCredentials,
    );
    expect(
      ApiException.fromStatus(403, 'MOBILE_LOGIN_FORBIDDEN').failure,
      ApiFailure.accessDenied,
    );
    expect(
      ApiException.fromStatus(429, 'RATE_LIMITED').failure,
      ApiFailure.rateLimited,
    );
  });
}

const _loginResponse = <String, dynamic>{
  'success': true,
  'data': {
    'access_token': 'test-token-value',
    'user': {
      'id': '1',
      'role': 'lecturer',
      'login_id': 'SIM-L-01',
      'name': 'Dosen Simulasi',
      'program': 'Informatika',
      'class': null,
    },
  },
};

class _FakeJsonApi implements JsonApi {
  Map<String, dynamic> response = {};
  Object? error;
  String? method;
  String? path;
  String? bearerToken;
  Map<String, Object?>? body;

  @override
  Future<Map<String, dynamic>> request({
    required String method,
    required String path,
    String? bearerToken,
    Map<String, Object?>? body,
  }) async {
    this.method = method;
    this.path = path;
    this.bearerToken = bearerToken;
    this.body = body;
    if (error != null) throw error!;
    return response;
  }
}

class _MemoryTokenStorage implements TokenStorage {
  String? token;

  @override
  Future<String?> readToken() async => token;

  @override
  Future<void> writeToken(String token) async => this.token = token;

  @override
  Future<void> deleteToken() async => token = null;
}
