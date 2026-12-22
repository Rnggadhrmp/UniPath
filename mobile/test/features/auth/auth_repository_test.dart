import 'dart:io';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:unipath/core/config/api_config.dart';
import 'package:unipath/core/network/api_client.dart';
import 'package:unipath/core/network/api_providers.dart';
import 'package:unipath/features/auth/application/auth_controller.dart';
import 'package:unipath/main.dart' show apiRetry;
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/core/network/json_api.dart';
import 'package:unipath/core/storage/token_storage.dart';
import 'package:unipath/features/auth/data/auth_repository.dart';

void main() {
  test(
    'Only protected 401 expires session and disables automatic retries',
    () async {
      final server = await HttpServer.bind(InternetAddress.loopbackIPv4, 0);
      addTearDown(() => server.close(force: true));
      var status = 401;
      server.listen((request) async {
        await request.drain<void>();
        request.response.statusCode = status;
        request.response.write('{}');
        await request.response.close();
      });
      final events = <String>[];
      final client = ApiClient(
        config: ApiConfig(baseUrl: 'http://127.0.0.1:${server.port}/api/v1'),
        onUnauthorized: (token) async {
          events.add(token);
        },
      );
      addTearDown(client.close);
      for (final code in [403, 422, 429, 500, 401]) {
        status = code;
        await expectLater(
          client.request(
            method: 'GET',
            path: 'reservations',
            bearerToken: 'old',
          ),
          throwsA(isA<ApiException>()),
        );
        expect(events.length, code == 401 ? 1 : 0);
      }
      await expectLater(
        client.request(method: 'POST', path: 'auth/login'),
        throwsA(isA<ApiException>()),
      );
      expect(events, ['old']);
      expect(apiRetry(0, ApiException.fromStatus(401, null)), isNull);
    },
  );
  test(
    'Concurrent 401 clears once and late old 401 cannot end a new login',
    () async {
      final memory = _MemoryTokenStorage()..token = 'old';
      final fake = _FakeJsonApi()
        ..response = {
          'data': {
            'id': '2',
            'name': 'Student',
            'role': 'student',
            'login_id': 'demo',
          },
        };
      final c = ProviderContainer(
        overrides: [
          tokenStorageProvider.overrideWithValue(memory),
          jsonApiProvider.overrideWithValue(fake),
        ],
      );
      addTearDown(c.dispose);
      c.read(authControllerProvider);
      await Future<void>.delayed(Duration.zero);
      expect(c.read(authControllerProvider).user?.isStudent, true);
      final events = c.read(sessionEventsProvider);
      await Future.wait([
        events.unauthorized('old'),
        events.unauthorized('old'),
      ]);
      expect(memory.deletes, 1);
      expect(memory.token, isNull);
      expect(c.read(authControllerProvider).expired, true);
      expect(c.read(authControllerProvider).user, isNull);
      final auth = c.read(authControllerProvider.notifier);
      await auth.continueToLogin();
      fake.response = _loginResponse;
      await auth.signIn(loginId: 'SIM-L-01', password: 'test');
      await events.unauthorized('old');
      expect(c.read(authControllerProvider).user?.isLecturer, true);
      expect(memory.token, 'test-token-value');
      expect(memory.deletes, 1);
    },
  );

  late _FakeJsonApi api;
  late _MemoryTokenStorage storage;
  late RemoteAuthRepository repository;

  setUp(() {
    api = _FakeJsonApi();
    storage = _MemoryTokenStorage();
    repository = RemoteAuthRepository(api: api, storage: storage);
  });

  test(
    'visitor login sends no credentials and restores only the demo identity',
    () async {
      const profile = {
        'id': '800100',
        'name': 'Nara',
        'role': 'student',
        'login_id': 'fixture',
        'exhibition_demo': true,
      };
      api.response = {
        'success': true,
        'data': {'access_token': 'demo.fixture', 'user': profile},
      };
      final visitor = await repository.loginDemo();
      expect(api.method, 'POST');
      expect(api.path, 'auth/demo');
      expect(api.body, isNull);
      expect(visitor.isStudent, isTrue);
      expect(visitor.isDemo, isTrue);
      api.response = {'success': true, 'data': profile};
      expect((await repository.restoreSession())?.isDemo, isTrue);
      expect(api.bearerToken, 'demo.fixture');
    },
  );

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

  for (final role in ['student', 'lecturer']) {
    test('login and restore preserve the $role profile', () async {
      final profile = <String, dynamic>{
        'id': 'fixture-$role',
        'role': role,
        'login_id': 'SIM-ACCOUNT',
        'name': 'Akun pengujian',
        'program': 'Informatika',
        'class': role == 'student' ? 'IF-A' : null,
      };
      api.response = {
        'success': true,
        'data': {'access_token': 'test-token-value', 'user': profile},
      };
      final signedIn = await repository.login(
        loginId: 'SIM-ACCOUNT',
        password: 'fake-test-password',
      );
      expect(signedIn.role, role);

      api.response = {'success': true, 'data': profile};
      final restarted = RemoteAuthRepository(api: api, storage: storage);
      final restored = await restarted.restoreSession();
      expect(restored?.role, role);
      expect(restored?.className, role == 'student' ? 'IF-A' : null);
      expect(api.path, 'auth/me');
      expect(api.bearerToken, 'test-token-value');
    });
  }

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

  test(
    'restore denies access on 403 without deleting the saved token',
    () async {
      storage.token = 'test-token-value';
      api.error = const ApiException(
        failure: ApiFailure.accessDenied,
        statusCode: 403,
      );

      await expectLater(
        repository.restoreSession(),
        throwsA(
          isA<ApiException>().having(
            (error) => error.failure,
            'failure',
            ApiFailure.accessDenied,
          ),
        ),
      );
      expect(api.path, 'auth/me');
      expect(storage.token, 'test-token-value');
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
  Future<void> deleteToken() async {
    deletes++;
    token = null;
  }

  int deletes = 0;
}
