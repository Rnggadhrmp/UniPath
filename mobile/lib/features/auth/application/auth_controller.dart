import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/config/api_config.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/json_api.dart';
import '../../../core/storage/token_storage.dart';
import '../data/auth_repository.dart';
import 'auth_state.dart';

final apiConfigProvider = Provider<ApiConfig>(
  (ref) => ApiConfig.fromEnvironment(),
);

final jsonApiProvider = Provider<JsonApi>((ref) {
  final client = ApiClient(config: ref.watch(apiConfigProvider));
  ref.onDispose(client.close);
  return client;
});

final tokenStorageProvider = Provider<TokenStorage>(
  (ref) => SecureTokenStorage(),
);

final authRepositoryProvider = Provider<AuthRepository>(
  (ref) => RemoteAuthRepository(
    api: ref.watch(jsonApiProvider),
    storage: ref.watch(tokenStorageProvider),
  ),
);

final authControllerProvider = NotifierProvider<AuthController, AuthState>(
  AuthController.new,
);

class AuthController extends Notifier<AuthState> {
  late AuthRepository _repository;

  @override
  AuthState build() {
    _repository = ref.watch(authRepositoryProvider);
    unawaited(_restoreSession());
    return const AuthState.checking();
  }

  Future<void> _restoreSession() async {
    try {
      final user = await _repository.restoreSession();
      state = AuthState(user: user);
    } catch (error) {
      state = AuthState(error: error, sessionCheckFailed: true);
    }
  }

  Future<void> retrySessionCheck() async {
    state = const AuthState.checking();
    await _restoreSession();
  }

  Future<void> continueToLogin() async {
    await _repository.clearLocalSession();
    state = const AuthState();
  }

  Future<void> signIn({
    required String loginId,
    required String password,
  }) async {
    if (state.isSubmitting) return;
    state = const AuthState(isSubmitting: true);
    try {
      final user = await _repository.login(
        loginId: loginId,
        password: password,
      );
      state = AuthState(user: user);
    } catch (error) {
      state = AuthState(error: error);
    }
  }

  Future<void> signOut() async {
    final user = state.user;
    if (user == null || state.isSigningOut) return;
    state = AuthState(user: user, isSigningOut: true);
    try {
      await _repository.logout();
      state = const AuthState();
    } catch (error) {
      state = AuthState(user: user, error: error);
    }
  }

  void clearError() {
    if (state.error != null) state = AuthState(user: state.user);
  }
}
