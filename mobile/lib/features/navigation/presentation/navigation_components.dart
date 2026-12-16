import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/v4.dart';
import '../../../core/theme/app_tokens.dart';

/// Themes only the Standard explorer subtree. Unmigrated routes keep the
/// light fallback inherited from the application navigator.
class ExplorerSurface extends StatelessWidget {
  const ExplorerSurface({required this.child, super.key});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    final dark = MediaQuery.platformBrightnessOf(context) == Brightness.dark;
    final theme = V4.theme(
      context,
      brightness: MediaQuery.platformBrightnessOf(context),
    );
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: (dark ? SystemUiOverlayStyle.light : SystemUiOverlayStyle.dark)
          .copyWith(systemNavigationBarColor: theme.scaffoldBackgroundColor),
      child: Theme(
        data: theme.copyWith(
          appBarTheme: AppBarTheme(
            backgroundColor: theme.scaffoldBackgroundColor,
            foregroundColor: theme.colorScheme.onSurface,
            scrolledUnderElevation: 0,
            titleTextStyle: theme.textTheme.titleLarge?.copyWith(
              fontSize: 19,
              fontWeight: FontWeight.w800,
            ),
          ),
          chipTheme: theme.chipTheme.copyWith(
            selectedColor: theme.colorScheme.primary.withValues(alpha: .14),
            shape: V4.shape,
            side: BorderSide.none,
            showCheckmark: true,
          ),
        ),
        child: Material(color: theme.scaffoldBackgroundColor, child: child),
      ),
    );
  }
}

class NavigationVerificationBadge extends StatelessWidget {
  const NavigationVerificationBadge({super.key});

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(
      horizontal: AppSpacing.x3,
      vertical: AppSpacing.x2,
    ),
    decoration: BoxDecoration(
      color: const Color(0xFFFFF7ED),
      borderRadius: BorderRadius.circular(AppRadius.badge),
      border: Border.all(color: const Color(0xFFFDBA74)),
    ),
    child: const Text(
      'BELUM DIVERIFIKASI · BUKAN DENAH RESMI',
      style: TextStyle(
        color: Color(0xFF7C2D12),
        fontSize: 11,
        fontWeight: FontWeight.w800,
      ),
    ),
  );
}

class NavigationLoading extends StatelessWidget {
  const NavigationLoading({this.label = 'Memuat data navigasi...', super.key});

  final String label;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.all(AppSpacing.x8),
    child: Center(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const CircularProgressIndicator(),
          const SizedBox(height: AppSpacing.x3),
          Text(label, textAlign: TextAlign.center),
        ],
      ),
    ),
  );
}

class NavigationErrorPanel extends StatelessWidget {
  const NavigationErrorPanel({
    required this.error,
    required this.onRetry,
    this.compact = false,
    super.key,
  });

  final Object error;
  final VoidCallback onRetry;
  final bool compact;

  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.all(AppSpacing.x4),
    decoration: BoxDecoration(
      color: Theme.of(context).colorScheme.surface,
      borderRadius: BorderRadius.circular(AppRadius.card),
      border: Border.all(color: Theme.of(context).colorScheme.outlineVariant),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(
          navigationErrorMessage(error),
          style: TextStyle(color: Theme.of(context).colorScheme.onSurface),
        ),
        const SizedBox(height: AppSpacing.x2),
        TextButton.icon(
          style: TextButton.styleFrom(minimumSize: const Size.square(48)),
          onPressed: onRetry,
          icon: const Icon(Icons.refresh_rounded),
          label: const Text('Coba lagi'),
        ),
      ],
    ),
  );
}

String navigationErrorMessage(Object error) {
  if (error is ApiException) {
    if (error.code == 'GRAPH_UNAVAILABLE') {
      return 'Graf navigasi belum dapat digunakan. Coba lagi nanti.';
    }
    if (error.statusCode == 404) {
      return 'Data lokasi tidak ditemukan atau belum tersedia untuk publik.';
    }
    if (error.failure == ApiFailure.connection) {
      return 'Koneksi ke layanan kampus bermasalah. Periksa jaringan Anda.';
    }
    if (error.failure == ApiFailure.server) {
      return 'Layanan navigasi sedang bermasalah. Coba lagi nanti.';
    }
  }
  if (error is FormatException) {
    return 'Data navigasi yang diterima tidak dapat dibaca.';
  }
  return 'Data navigasi belum dapat dimuat.';
}
