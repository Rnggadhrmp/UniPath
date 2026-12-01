import 'package:flutter/material.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_tokens.dart';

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
      color: AppColors.surface,
      borderRadius: BorderRadius.circular(AppRadius.card),
      border: Border.all(color: AppColors.border),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(
          navigationErrorMessage(error),
          style: const TextStyle(color: AppColors.textPrimary),
        ),
        const SizedBox(height: AppSpacing.x2),
        TextButton.icon(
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
