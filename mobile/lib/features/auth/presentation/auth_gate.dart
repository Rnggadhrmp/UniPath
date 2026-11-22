import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../application/auth_controller.dart';
import '../application/auth_state.dart';
import 'auth_messages.dart';
import 'home_screen.dart';
import 'login_screen.dart';

class AuthGate extends ConsumerWidget {
  const AuthGate({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(authControllerProvider);

    if (state.isCheckingSession) return const _SessionLoadingScreen();
    if (state.sessionCheckFailed) {
      return _SessionRecoveryScreen(state: state);
    }
    if (state.user case final user?) return HomeScreen(user: user);
    if (state.isGuest) return const HomeScreen();
    return const LoginScreen();
  }
}

class _SessionLoadingScreen extends StatelessWidget {
  const _SessionLoadingScreen();

  @override
  Widget build(BuildContext context) => const Scaffold(
    body: SafeArea(
      child: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            _BrandMark(size: 56),
            SizedBox(height: 20),
            CircularProgressIndicator(),
            SizedBox(height: 12),
            Text('Memeriksa sesi...'),
          ],
        ),
      ),
    ),
  );
}

class _SessionRecoveryScreen extends ConsumerWidget {
  const _SessionRecoveryScreen({required this.state});

  final AuthState state;

  @override
  Widget build(BuildContext context, WidgetRef ref) => Scaffold(
    body: SafeArea(
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 420),
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(Icons.cloud_off_outlined, size: 42),
                const SizedBox(height: 16),
                Text(
                  'Sesi belum dapat diperiksa',
                  style: Theme.of(context).textTheme.titleLarge,
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 8),
                Text(
                  authErrorMessage(state.error),
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 24),
                FilledButton.icon(
                  onPressed: () => ref
                      .read(authControllerProvider.notifier)
                      .retrySessionCheck(),
                  icon: const Icon(Icons.refresh),
                  label: const Text('Coba lagi'),
                ),
                const SizedBox(height: 8),
                TextButton(
                  onPressed: () => ref
                      .read(authControllerProvider.notifier)
                      .continueToLogin(),
                  child: const Text('Kembali ke login'),
                ),
              ],
            ),
          ),
        ),
      ),
    ),
  );
}

class _BrandMark extends StatelessWidget {
  const _BrandMark({required this.size});

  final double size;

  @override
  Widget build(BuildContext context) => Container(
    width: size,
    height: size,
    decoration: BoxDecoration(
      color: Theme.of(context).colorScheme.primary,
      borderRadius: BorderRadius.circular(16),
    ),
    child: Icon(
      Icons.navigation_rounded,
      color: Theme.of(context).colorScheme.onPrimary,
      size: size * 0.54,
    ),
  );
}
