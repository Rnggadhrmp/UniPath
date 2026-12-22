import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_providers.dart';
import '../../../core/storage/token_storage.dart';
import '../data/auth_repository.dart';
import '../domain/auth_user.dart';
import 'auth_state.dart';

final demoAvailableProvider = FutureProvider.autoDispose<bool>((ref) async {
  if (!ref.watch(apiConfigProvider).isExhibition) return false;
  final response = await ref
      .watch(jsonApiProvider)
      .request(method: 'GET', path: 'auth/demo');
  return response['data']?['enabled'] == true;
}, retry: (_, _) => null);

final demoSessionProvider = Provider<bool>(
  (ref) =>
      ref.watch(authControllerProvider.select((s) => s.user?.isDemo ?? false)),
);

final tokenStorageProvider = Provider<TokenStorage>(
  (ref) => SecureTokenStorage(
    // Visitor builds must not open or replace the operator's token.
    exhibitionScope:
        ref.watch(apiConfigProvider).isExhibition &&
            const bool.fromEnvironment('UNIPATH_VISITOR_BUILD')
        ? '${ref.watch(apiConfigProvider).tokenScope}#visitors'
        : ref.watch(apiConfigProvider).tokenScope,
  ),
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
    final events = ref.watch(sessionEventsProvider);
    events.handler = _expire;
    ref.onDispose(() => events.handler = null);
    unawaited(_restoreSession());
    return const AuthState.checking();
  }

  Future<void>? _cleanup;
  bool _restoreRejected = false;

  Future<void> _expire(String rejected) async {
    final previous = state;
    if (previous.expired ||
        previous.isSigningOut ||
        (previous.user == null && !previous.isCheckingSession)) {
      return;
    }
    final stored = await ref.read(tokenStorageProvider).readToken();
    if (!ref.mounted || !identical(previous, state) || stored != rejected) {
      return;
    }
    // Saat pemulihan awal, repository sendiri menghapus token yang ditolak.
    if (previous.isCheckingSession) {
      _restoreRejected = true;
      return;
    }
    _cleanup = _repository.clearLocalSession();
    state = const AuthState(expired: true);
    await _cleanup;
  }

  Future<void> _restoreSession() async {
    try {
      _restoreRejected = false;
      final user = await _repository.restoreSession();
      if (!ref.mounted || state.expired) return;
      state = AuthState(user: user, expired: user == null && _restoreRejected);
    } catch (error) {
      state = AuthState(error: error, sessionCheckFailed: true);
    }
  }

  Future<void> retrySessionCheck() async {
    state = const AuthState.checking();
    await _restoreSession();
  }

  Future<void> continueToLogin() async {
    if (state.expired) {
      await _cleanup;
    } else {
      await _repository.clearLocalSession();
    }
    state = const AuthState();
  }

  Future<void> continueAsGuest() async {
    if (state.expired) {
      await _cleanup;
    } else {
      await _repository.clearLocalSession();
    }
    state = const AuthState(isGuest: true);
  }

  Future<void> signIn({required String loginId, required String password}) =>
      _authenticate(
        () => _repository.login(loginId: loginId, password: password),
      );

  Future<void> signInDemo() async {
    final repo = _repository;
    if (repo is! RemoteAuthRepository ||
        !ref.read(apiConfigProvider).isExhibition) {
      return;
    }
    await _authenticate(repo.loginDemo);
  }

  Future<void> _authenticate(Future<AuthUser> Function() authenticate) async {
    if (state.isSubmitting || state.user != null) return;
    if (state.passwordChanged) await _cleanup;
    if (!ref.mounted || state.isSubmitting) return;
    state = const AuthState(isSubmitting: true);
    try {
      final user = await authenticate();
      state = AuthState(user: user);
    } catch (error) {
      state = AuthState(error: error);
    }
  }

  Future<void> passwordChanged(String token) async {
    final previous = state;
    if (previous.user == null || previous.isSigningOut) return;
    final stored = await ref.read(tokenStorageProvider).readToken();
    if (!ref.mounted || !identical(previous, state) || stored != token) return;
    _cleanup = _repository.clearLocalSession();
    state = const AuthState(passwordChanged: true);
    await _cleanup;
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
