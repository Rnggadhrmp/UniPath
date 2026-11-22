import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../application/auth_controller.dart';
import '../domain/auth_user.dart';
import 'auth_messages.dart';

class HomeScreen extends ConsumerWidget {
  const HomeScreen({required this.user, super.key});

  final AuthUser user;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(authControllerProvider);
    final isStudent = user.isStudent;

    return Scaffold(
      appBar: AppBar(
        title: const Text('UniPath'),
        actions: [
          IconButton(
            tooltip: 'Keluar dari akun',
            onPressed: state.isSigningOut
                ? null
                : () => ref.read(authControllerProvider.notifier).signOut(),
            icon: state.isSigningOut
                ? const SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : const Icon(Icons.logout_rounded),
          ),
          const SizedBox(width: 8),
        ],
      ),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(20, 16, 20, 32),
          children: [
            Container(
              padding: const EdgeInsets.all(22),
              decoration: BoxDecoration(
                color: const Color(0xFFEEF2FF),
                borderRadius: BorderRadius.circular(18),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 6,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      isStudent ? 'MAHASISWA' : 'DOSEN',
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.primary,
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 0.6,
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),
                  Text(
                    'Halo, ${user.name}',
                    style: Theme.of(context).textTheme.headlineSmall
                        ?.copyWith(fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    isStudent
                        ? 'Selamat datang di ruang kampus Anda.'
                        : 'Selamat datang di layanan kampus untuk dosen.',
                    style: Theme.of(context).textTheme.bodyLarge
                        ?.copyWith(color: const Color(0xFF374151)),
                  ),
                  if (user.program != null) ...[
                    const SizedBox(height: 12),
                    Text(
                      user.program!,
                      style: Theme.of(context).textTheme.bodyMedium
                          ?.copyWith(fontWeight: FontWeight.w600),
                    ),
                  ],
                ],
              ),
            ),
            if (state.error != null) ...[
              const SizedBox(height: 16),
              _HomeError(message: authErrorMessage(state.error)),
            ],
            const SizedBox(height: 28),
            Text(
              'Layanan kampus',
              style: Theme.of(context).textTheme.titleLarge
                  ?.copyWith(fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 6),
            Text(
              'Modul berikut disiapkan untuk tahap pengembangan selanjutnya.',
              style: Theme.of(context).textTheme.bodyMedium
                  ?.copyWith(color: const Color(0xFF6B7280)),
            ),
            const SizedBox(height: 16),
            const _ComingSoonTile(
              icon: Icons.map_outlined,
              title: 'Navigasi kampus',
              subtitle: 'Denah dan petunjuk arah',
            ),
            const SizedBox(height: 10),
            const _ComingSoonTile(
              icon: Icons.meeting_room_outlined,
              title: 'Cari ruangan',
              subtitle: 'Jadwal dan ketersediaan ruang',
            ),
            const SizedBox(height: 10),
            const _ComingSoonTile(
              icon: Icons.build_outlined,
              title: 'Laporan fasilitas',
              subtitle: 'Pantau dan laporkan fasilitas',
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
    elevation: 0,
    margin: EdgeInsets.zero,
    color: Colors.white,
    shape: RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(14),
      side: const BorderSide(color: Color(0xFFE5E7EB)),
    ),
    child: ListTile(
      leading: Icon(icon, color: Theme.of(context).colorScheme.primary),
      title: Text(title, style: const TextStyle(fontWeight: FontWeight.w600)),
      subtitle: Text(subtitle),
      trailing: const Text(
        'SEGERA',
        style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700),
      ),
      minVerticalPadding: 14,
    ),
  );
}

class _HomeError extends StatelessWidget {
  const _HomeError({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(12),
    decoration: BoxDecoration(
      color: const Color(0xFFFEF2F2),
      borderRadius: BorderRadius.circular(12),
    ),
    child: Text(message, style: const TextStyle(color: Color(0xFF991B1B))),
  );
}
