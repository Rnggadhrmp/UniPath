import '../../../core/network/api_exception.dart';
import '../domain/auth_user.dart';

class AuthState {
  const AuthState({
    this.isCheckingSession = false,
    this.isSubmitting = false,
    this.isSigningOut = false,
    this.sessionCheckFailed = false,
    this.isGuest = false,
    this.expired = false,
    this.passwordChanged = false,
    this.user,
    this.error,
  });

  const AuthState.checking() : this(isCheckingSession: true);

  final bool isCheckingSession;
  final bool isSubmitting;
  final bool isSigningOut;
  final bool sessionCheckFailed;
  final bool expired;
  final bool passwordChanged;
  final bool isGuest;
  final AuthUser? user;
  final Object? error;

  ApiException? get apiError =>
      error is ApiException ? error as ApiException : null;
}
