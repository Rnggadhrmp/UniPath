import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_tokens.dart';
import '../../navigation/presentation/navigation_discovery_screen.dart';
import '../application/auth_controller.dart';
import '../domain/auth_user.dart';
import 'auth_messages.dart';

class HomeScreen extends ConsumerWidget {
  const HomeScreen({this.user, super.key});

  final AuthUser? user;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final authState = ref.watch(authControllerProvider);
    final isGuest = user == null;

    return Scaffold(
      appBar: AppBar(
        title: const Text('UniPath'),
        actions: [
          if (isGuest)
            TextButton(
              onPressed: () =>
                  ref.read(authControllerProvider.notifier).continueToLogin(),
              child: const Text('Masuk'),
            )
          else
            IconButton(
              tooltip: 'Keluar dari akun',
              onPressed: authState.isSigningOut
                  ? null
                  : () => ref.read(authControllerProvider.notifier).signOut(),
              icon: authState.isSigningOut
                  ? const SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Icon(Icons.logout_outlined),
            ),
          const SizedBox(width: AppSpacing.x2),
        ],
      ),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.x4,
            AppSpacing.x4,
            AppSpacing.x4,
            AppSpacing.x8,
          ),
          children: [
            Container(
              padding: const EdgeInsets.all(AppSpacing.x5),
              decoration: BoxDecoration(
                color: AppColors.brandTint,
                borderRadius: BorderRadius.circular(AppRadius.card),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: AppSpacing.x3,
                      vertical: AppSpacing.x2,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.surface,
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      isGuest
                          ? 'TAMU'
                          : user!.isStudent
                          ? 'MAHASISWA'
                          : 'DOSEN',
                      style: const TextStyle(
                        color: AppColors.brandDeep,
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 0.5,
                      ),
                    ),
                  ),
                  const SizedBox(height: AppSpacing.x4),
                  Text(
                    isGuest ? 'Jelajahi kampus' : 'Halo, ${user!.name}',
                    style: Theme.of(context).textTheme.headlineSmall
                        ?.copyWith(fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: AppSpacing.x2),
                  Text(
                    isGuest
                        ? 'Temukan gedung dan ruangan yang tersedia untuk navigasi.'
                        : user!.isStudent
                        ? 'Temukan lokasi layanan kampus Anda.'
                        : 'Temukan lokasi kampus dan layanan dosen.',
                    style: Theme.of(context).textTheme.bodyLarge
                        ?.copyWith(color: AppColors.textSecondary),
                  ),
                  if (user?.program != null) ...[
                    const SizedBox(height: AppSpacing.x3),
                    Text(
                      user!.program!,
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                  ],
                ],
              ),
            ),
            if (authState.error != null) ...[
              const SizedBox(height: AppSpacing.x4),
              _HomeError(message: authErrorMessage(authState.error)),
            ],
            const SizedBox(height: AppSpacing.x6),
            Text(
              'Jelajah kampus',
              style: Theme.of(context).textTheme.titleLarge
                  ?.copyWith(fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: AppSpacing.x2),
            Text(
              'Pilih gedung atau cari ruangan untuk mulai.',
              style: Theme.of(context).textTheme.bodyMedium
                  ?.copyWith(color: AppColors.textSecondary),
            ),
            const SizedBox(height: AppSpacing.x3),
            Card(
              clipBehavior: Clip.antiAlias,
              child: ListTile(
                minVerticalPadding: AppSpacing.x4,
                leading: const Icon(
                  Icons.map_outlined,
                  color: AppColors.brandPrimary,
                  size: AppSizes.icon,
                ),
                title: const Text(
                  'Navigasi kampus',
                  style: TextStyle(fontWeight: FontWeight.w700),
                ),
                subtitle: const Text('Cari gedung, ruangan, dan rute 2D'),
                trailing: const Icon(Icons.arrow_forward_ios_rounded, size: 18),
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => const NavigationDiscoveryScreen(),
                  ),
                ),
              ),
            ),
            const SizedBox(height: AppSpacing.x3),
            Text(
              'Layanan lainnya',
              style: Theme.of(context).textTheme.titleMedium
                  ?.copyWith(fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: AppSpacing.x2),
            const _ComingSoonTile(
              icon: Icons.meeting_room_outlined,
              title: 'Cari ruangan',
              subtitle:
                  'Jadwal dan reservasi akan tersedia pada tahap berikutnya.',
            ),
            const SizedBox(height: AppSpacing.x2),
            const _ComingSoonTile(
              icon: Icons.build_outlined,
              title: 'Laporan fasilitas',
              subtitle: 'Pelaporan fasilitas belum tersedia.',
            ),
          ],
        ),
      ),
    );
  }
}

class _ComingSoonTile extends StatelessWidget {
  const _ComingSoonTile({
    required this.icon,
    required this.title,
    required this.subtitle,
  });

  final IconData icon;
  final String title;
  final String subtitle;

  @override
  Widget build(BuildContext context) => Card(
    child: ListTile(
      minVerticalPadding: AppSpacing.x3,
      leading: Icon(icon, color: AppColors.textMuted),
      title: Text(title),
      subtitle: Text(subtitle),
      trailing: const Text(
        'SEGERA',
        style: TextStyle(
          color: AppColors.textSecondary,
          fontSize: 11,
          fontWeight: FontWeight.w700,
        ),
      ),
    ),
  );
}

class _HomeError extends StatelessWidget {
  const _HomeError({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(AppSpacing.x3),
    decoration: BoxDecoration(
      color: const Color(0xFFFEF2F2),
      borderRadius: BorderRadius.circular(AppRadius.control),
    ),
    child: Text(message, style: const TextStyle(color: AppColors.error)),
  );
}
