import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'package:flutter/services.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../../../core/network/api_providers.dart';
import '../../../core/theme/v4.dart';
import '../../../core/widgets/unipath_brand.dart';
import '../application/auth_controller.dart';
import '../../../core/widgets/service_feedback.dart';
import 'auth_messages.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _loginIdController = TextEditingController();
  final _passwordController = TextEditingController();
  bool _obscurePassword = true;

  @override
  void dispose() {
    _loginIdController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    if (!_formKey.currentState!.validate()) return;

    await ref
        .read(authControllerProvider.notifier)
        .signIn(
          loginId: _loginIdController.text.trim(),
          password: _passwordController.text,
        );
  }

  Future<void> _recover() async {
    final uri = ref.read(apiConfigProvider).baseUri;
    try {
      await const MethodChannel('id.ac.unp.unipath/external_links')
          .invokeMethod<void>('openUrl', recoveryUri(uri).toString());
    } on Exception {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          serviceFeedback(
            context,
            'Halaman pemulihan tidak dapat dibuka. Hubungi petugas kampus.',
            FeedbackTone.error,
          ),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(authControllerProvider);
    final busy = state.isSubmitting;
    final c = Theme.of(context).colorScheme;
    final size = MediaQuery.sizeOf(context);
    final compact =
        size.height < 720 || MediaQuery.viewInsetsOf(context).bottom > 0;
    final gap = SizedBox(height: compact ? 8 : 20);
    final title = TextStyle(
      color: c.onSurface,
      fontSize: compact ? 24 : 29,
      fontWeight: FontWeight.w800,
      letterSpacing: -.9,
    );
    const label = TextStyle(fontSize: 13, fontWeight: FontWeight.w700);
    return V4Page(
      child: AutofillGroup(
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            mainAxisSize: MainAxisSize.min,
            children: [
              const AuthBrand(),
              if (!compact) ...[
                gap,
                Container(
                  height: (size.height * .19).clamp(136.0, 168.0),
                  decoration: BoxDecoration(
                    color: const Color(0xff292050),
                    borderRadius: BorderRadius.circular(24),
                    boxShadow: const [
                      BoxShadow(
                        color: Color(0x20211a40),
                        offset: Offset(0, 6),
                        blurRadius: 14,
                      ),
                    ],
                  ),
                  child: Row(
                    children: [
                      if (MediaQuery.textScalerOf(context).scale(15) <= 17 &&
                          size.width >= 360)
                        const Expanded(
                          flex: 35,
                          child: Padding(
                            padding: EdgeInsets.only(left: 16),
                            child: Text(
                              'Ruang, agenda, dan layanan kampus.',
                              style: TextStyle(
                                color: Colors.white,
                                fontSize: 14,
                                height: 1.45,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ),
                        ),
                      Expanded(
                        flex: 65,
                        child: SvgPicture.asset(
                          'assets/branding/auth-campus.svg',
                          excludeFromSemantics: true,
                          fit: BoxFit.contain,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              gap,
              Text('Masuk ke UniPath', style: title),
              Text(
                'Untuk mahasiswa dan dosen.',
                style: TextStyle(color: c.onSurfaceVariant, fontSize: 15),
              ),
              gap,
              const Text('NIM atau NIP', style: label),
              const SizedBox(height: 6),
              TextFormField(
                controller: _loginIdController,
                enabled: !busy,
                autocorrect: false,
                enableSuggestions: false,
                textInputAction: TextInputAction.next,
                autofillHints: const [AutofillHints.username],
                decoration: const InputDecoration(
                  hintText: 'Masukkan NIM atau NIP',
                  prefixIcon: Icon(Icons.badge_outlined),
                ),
                validator: (v) => v == null || v.trim().isEmpty
                    ? 'Login ID wajib diisi.'
                    : null,
              ),
              gap,
              const Text('Kata sandi', style: label),
              const SizedBox(height: 6),
              TextFormField(
                controller: _passwordController,
                enabled: !busy,
                obscureText: _obscurePassword,
                autocorrect: false,
                enableSuggestions: false,
                keyboardType: TextInputType.visiblePassword,
                textInputAction: TextInputAction.done,
                autofillHints: const [AutofillHints.password],
                decoration: InputDecoration(
                  hintText: 'Masukkan kata sandi',
                  prefixIcon: const Icon(Icons.lock_outline),
                  suffixIcon: IconButton(
                    tooltip: _obscurePassword
                        ? 'Tampilkan password'
                        : 'Sembunyikan password',
                    onPressed: busy
                        ? null
                        : () => setState(
                            () => _obscurePassword = !_obscurePassword,
                          ),
                    icon: Icon(
                      _obscurePassword
                          ? Icons.visibility_outlined
                          : Icons.visibility_off_outlined,
                    ),
                  ),
                ),
                validator: (v) =>
                    v == null || v.isEmpty ? 'Password wajib diisi.' : null,
                onFieldSubmitted: (_) => _submit(),
              ),
              Align(
                alignment: Alignment.centerRight,
                child: TextButton(
                  onPressed: busy ? null : _recover,
                  child: const Text('Lupa kata sandi? Buka web mahasiswa'),
                ),
              ),
              if (state.passwordChanged)
                const V4Feedback(
                  'Kata sandi diperbarui. Silakan masuk kembali.',
                  success: true,
                ),
              if (state.error != null) ...[
                V4Feedback(authErrorMessage(state.error)),
                const SizedBox(height: 8),
              ],
              FilledButton(
                onPressed: busy ? null : _submit,
                child: busy
                    ? const Wrap(
                        crossAxisAlignment: WrapCrossAlignment.center,
                        spacing: 10,
                        children: [V4Progress(), Text('Memeriksa akun…')],
                      )
                    : const Text('Masuk'),
              ),
              const SizedBox(height: 12),
              if (ref.watch(apiConfigProvider).isExhibition &&
                  ref.watch(demoAvailableProvider).asData?.value == true) ...[
                FilledButton.tonalIcon(
                  onPressed: busy
                      ? null
                      : () {
                          FocusScope.of(context).unfocus();
                          ref
                              .read(authControllerProvider.notifier)
                              .signInDemo();
                        },
                  icon: const Icon(Icons.play_circle_outline_rounded),
                  label: const Text('Coba Akun Demo'),
                ),
                const SizedBox(height: 12),
              ],
              OutlinedButton(
                onPressed: busy
                    ? null
                    : ref.read(authControllerProvider.notifier).continueAsGuest,
                child: const Text('Jelajahi sebagai tamu'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

Uri recoveryUri(Uri base) {
  if (base.userInfo.isNotEmpty || !base.path.endsWith('/api/v1/')) {
    throw const FormatException();
  }
  return base.resolve('../../lupa-kata-sandi');
}

class AuthBrand extends StatelessWidget {
  const AuthBrand({super.key});
  @override
  Widget build(BuildContext context) => Row(
    children: [
      const UniPathMark(size: 38),
      const SizedBox(width: 10),
      const Expanded(
        child: Text(
          'UniPath',
          style: TextStyle(fontSize: 21, fontWeight: FontWeight.w800),
        ),
      ),
      Text(
        'FT UNP',
        style: TextStyle(
          color: Theme.of(context).colorScheme.onSurfaceVariant,
          fontWeight: FontWeight.w800,
          fontSize: 12,
        ),
      ),
    ],
  );
}
