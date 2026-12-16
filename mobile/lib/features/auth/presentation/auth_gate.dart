import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../../../core/theme/v4.dart';
import 'intro_v4.dart';
import '../application/auth_controller.dart';
import 'auth_messages.dart';
import 'home_screen.dart';
import 'login_screen.dart';

class AuthGate extends ConsumerWidget {
  const AuthGate({super.key});
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(authControllerProvider);
    final intro = ref.watch(introProvider);
    if (state.user case final user?) return HomeScreen(user: user);
    if (state.isGuest) return const HomeScreen();
    return Theme(
      data: V4.theme(context),
      child: state.isCheckingSession
          ? const StartupIntro()
          : state.expired || state.sessionCheckFailed
          ? const _SessionNotice()
          : intro && !state.passwordChanged
          ? OnboardingV4(onDone: ref.read(introProvider.notifier).finish)
          : const LoginScreen(),
    );
  }
}

class _SessionNotice extends ConsumerWidget {
  const _SessionNotice();
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(authControllerProvider);
    final controller = ref.read(authControllerProvider.notifier);
    final expired = state.expired;
    final c = Theme.of(context).colorScheme;
    return V4Page(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        mainAxisSize: MainAxisSize.min,
        children: [
          const AuthBrand(),
          const SizedBox(height: 40),
          Container(
            height: 220,
            decoration: BoxDecoration(
              color: c.brightness == Brightness.dark
                  ? const Color(0xff362e54)
                  : const Color(0xffedebff),
              borderRadius: BorderRadius.circular(32),
            ),
            child: expired
                ? Stack(
                    alignment: Alignment.center,
                    children: [
                      SvgPicture.asset(
                        'assets/branding/identity.svg',
                        width: 244,
                      ),
                      Align(
                        alignment: const Alignment(.5, .66),
                        child: CircleAvatar(
                          radius: 32,
                          backgroundColor: c.surface,
                          child: SvgPicture.asset(
                            'assets/branding/clock.svg',
                            width: 48,
                          ),
                        ),
                      ),
                    ],
                  )
                : Icon(Icons.cloud_off_outlined, size: 72, color: c.primary),
          ),
          const SizedBox(height: 36),
          Text(
            'AKSES AKUN',
            style: TextStyle(
              color: c.primary,
              fontWeight: FontWeight.w800,
              fontSize: 12,
            ),
          ),
          const SizedBox(height: 12),
          Semantics(
            liveRegion: true,
            child: Text(
              expired
                  ? 'Sesi Anda telah berakhir. Silakan masuk kembali.'
                  : 'Sesi belum dapat diperiksa',
              style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800),
            ),
          ),
          const SizedBox(height: 14),
          Text(
            expired
                ? 'Jika baru mengubah kata sandi, gunakan kata sandi yang baru.'
                : authErrorMessage(state.error),
            style: TextStyle(
              color: c.onSurfaceVariant,
              fontSize: 16,
              height: 1.5,
            ),
          ),
          const SizedBox(height: 40),
          FilledButton(
            onPressed: expired
                ? controller.continueToLogin
                : controller.retrySessionCheck,
            child: Text(expired ? 'Masuk kembali' : 'Coba lagi'),
          ),
          const SizedBox(height: 12),
          OutlinedButton(
            onPressed: expired
                ? controller.continueAsGuest
                : controller.continueToLogin,
            child: Text(expired ? 'Jelajahi sebagai tamu' : 'Kembali ke login'),
          ),
        ],
      ),
    );
  }
}
