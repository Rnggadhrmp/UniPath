import '../../../core/network/api_exception.dart';
import '../../../core/network/json_api.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/auth_user.dart';

abstract interface class AuthRepository {
  Future<AuthUser?> restoreSession();
  Future<AuthUser> login({required String loginId, required String password});
  Future<void> logout();
  Future<void> clearLocalSession();
}

class RemoteAuthRepository implements AuthRepository {
  RemoteAuthRepository({required this.api, required this.storage});

  final JsonApi api;
  final TokenStorage storage;

  @override
  Future<AuthUser?> restoreSession() async {
    final token = await storage.readToken();
    if (token == null || token.isEmpty) return null;

    try {
      final response = await api.request(
        method: 'GET',
        path: 'auth/me',
        bearerToken: token,
      );
      return AuthUser.fromJson(_requiredMap(response['data'], 'data'));
    } on ApiException catch (error) {
      if (error.failure == ApiFailure.unauthenticated) {
        await storage.deleteToken();
        return null;
      }
      // A forbidden response blocks access but does not prove the token expired.
      rethrow;
    }
  }

  @override
  Future<AuthUser> login({
    required String loginId,
    required String password,
  }) async {
    final response = await api.request(
      method: 'POST',
      path: 'auth/login',
      body: {'login_id': loginId, 'password': password},
    );
    return _accept(response);
  }

  Future<AuthUser> loginDemo() async {
    final response = await api.request(method: 'POST', path: 'auth/demo');
    return _accept(response);
  }

  Future<AuthUser> _accept(Map<String, dynamic> response) async {
    final data = _requiredMap(response['data'], 'data');
    final token = data['access_token'];
    if (token is! String || token.isEmpty) {
      throw const ApiException(failure: ApiFailure.unexpected);
    }
    final user = AuthUser.fromJson(_requiredMap(data['user'], 'user'));
    await storage.writeToken(token);
    return user;
  }

  @override
  Future<void> logout() async {
    final token = await storage.readToken();
    if (token == null || token.isEmpty) return;

    try {
      final response = await api.request(
        method: 'POST',
        path: 'auth/logout',
        bearerToken: token,
      );
      if (response['success'] != true) {
        throw const ApiException(failure: ApiFailure.unexpected);
      }
      await storage.deleteToken();
    } on ApiException catch (error) {
      if (error.failure == ApiFailure.unauthenticated) {
        await storage.deleteToken();
        return;
      }
      rethrow;
    }
  }

  @override
  Future<void> clearLocalSession() => storage.deleteToken();

  Map<String, dynamic> _requiredMap(Object? value, String field) {
    if (value is Map<String, dynamic>) return value;
    throw FormatException('Respons API $field tidak valid.');
  }
}
