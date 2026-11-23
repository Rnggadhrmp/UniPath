import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/unipath_bottom_pill.dart';
import '../../../core/widgets/unipath_brand.dart';
import '../../../core/widgets/campus_route_pattern.dart';
import '../../navigation/presentation/navigation_discovery_screen.dart';
import '../application/auth_controller.dart';
import '../domain/auth_user.dart';
import 'auth_messages.dart';

class HomeScreen extends ConsumerStatefulWidget {
  const HomeScreen({this.user, super.key});

  final AuthUser? user;

  @override
  ConsumerState<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends ConsumerState<HomeScreen> {
  int _selectedIndex = 0;

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authControllerProvider);
    final user = widget.user;
    final isGuest = user == null;
    final labels = isGuest
        ? const ['Beranda', 'Jelajah']
        : const ['Beranda', 'Jelajah', 'Profil'];
    final icons = isGuest
        ? const [Icons.home_outlined, Icons.explore_outlined]
        : const [
            Icons.home_outlined,
            Icons.explore_outlined,
            Icons.person_outline_rounded,
          ];

    return Scaffold(
      extendBody: true,
      body: switch (_selectedIndex) {
        1 => const NavigationDiscoveryScreen(embedded: true),
        2 when !isGuest => _ProfilePanel(
          user: user,
          isSigningOut: authState.isSigningOut,
          onSignOut: () => ref.read(authControllerProvider.notifier).signOut(),
        ),
        _ => _HomeDashboard(
          user: user,
          authError: authState.error,
          isSigningOut: authState.isSigningOut,
          onSearchTap: () => setState(() => _selectedIndex = 1),
          onNavigationTap: () => setState(() => _selectedIndex = 1),
          onLoginTap: () =>
              ref.read(authControllerProvider.notifier).continueToLogin(),
          onSignOut: () => ref.read(authControllerProvider.notifier).signOut(),
        ),
      },
      bottomNavigationBar: UniPathBottomPill(
        labels: labels,
        icons: icons,
        selectedIndex: _selectedIndex.clamp(0, labels.length - 1),
        onSelected: (index) => setState(() => _selectedIndex = index),
      ),
    );
  }
}

class _HomeDashboard extends StatelessWidget {
  const _HomeDashboard({
    required this.user,
    required this.authError,
    required this.isSigningOut,
    required this.onSearchTap,
    required this.onNavigationTap,
    required this.onLoginTap,
    required this.onSignOut,
  });

  final AuthUser? user;
  final Object? authError;
  final bool isSigningOut;
  final VoidCallback onSearchTap;
  final VoidCallback onNavigationTap;
  final VoidCallback onLoginTap;
  final VoidCallback onSignOut;

  @override
  Widget build(BuildContext context) {
    final isGuest = user == null;
    final role = isGuest
        ? 'TAMU'
        : user!.isStudent
        ? 'MAHASISWA'
        : 'DOSEN';

    return SafeArea(
      bottom: false,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(0, 0, 0, 120),
        children: [
          _HomeHero(
            name: user?.name,
            role: role,
            program: user?.program,
            isGuest: isGuest,
            isSigningOut: isSigningOut,
            onLoginTap: onLoginTap,
            onSignOut: onSignOut,
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(
              AppSpacing.x4,
              AppSpacing.x4,
              AppSpacing.x4,
              0,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _HomeSearch(onTap: onSearchTap),
                if (authError != null) ...[
                  const SizedBox(height: AppSpacing.x3),
                  _HomeError(message: authErrorMessage(authError)),
                ],
                const SizedBox(height: AppSpacing.x6),
                const _SectionEyebrow(label: 'MULAI DARI SINI'),
                const SizedBox(height: AppSpacing.x2),
                _NavigationSpotlight(onTap: onNavigationTap),
                const SizedBox(height: AppSpacing.x8),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const _SectionEyebrow(label: 'DALAM PENGEMBANGAN'),
                          const SizedBox(height: AppSpacing.x2),
                          Text(
                            'Layanan kampus',
                            style: Theme.of(context).textTheme.headlineSmall
                                ?.copyWith(fontWeight: FontWeight.w800),
                          ),
                        ],
                      ),
                    ),
                    const Text(
                      '2 MODUL',
                      style: TextStyle(
                        color: AppColors.textMuted,
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        letterSpacing: .8,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: AppSpacing.x2),
                const Text(
                  'Navigasi kampus siap dijelajahi. Modul lain menyusul.',
                  style: TextStyle(color: AppColors.textSecondary),
                ),
                const SizedBox(height: AppSpacing.x3),
                const _ServiceRow(
                  icon: Icons.meeting_room_outlined,
                  title: 'Ruangan dan jadwal',
                  subtitle: 'Pencarian jadwal dan reservasi',
                ),
                const _ServiceRow(
                  icon: Icons.build_outlined,
                  title: 'Laporan fasilitas',
                  subtitle: 'Pelaporan fasilitas kampus',
                  last: true,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _HomeHero extends StatelessWidget {
  const _HomeHero({
    required this.name,
    required this.role,
    required this.program,
    required this.isGuest,
    required this.isSigningOut,
    required this.onLoginTap,
    required this.onSignOut,
  });

  final String? name;
  final String role;
  final String? program;
  final bool isGuest;
  final bool isSigningOut;
  final VoidCallback onLoginTap;
  final VoidCallback onSignOut;

  @override
  Widget build(BuildContext context) {
    final greeting = isGuest
        ? 'SELAMAT DATANG'
        : 'HALO, ${name!.split(' ').first}'.toUpperCase();

    return Container(
      padding: const EdgeInsets.fromLTRB(
        AppSpacing.x5,
        AppSpacing.x4,
        AppSpacing.x5,
        AppSpacing.x6,
      ),
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [AppColors.brandDeep, AppColors.brandPrimary],
        ),
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)),
      ),
      child: Stack(
        children: [
          const Positioned(
            top: 52,
            right: 0,
            width: 164,
            height: 120,
            child: CampusRoutePattern(
              style: CampusPatternStyle.route,
              onBrand: true,
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              LayoutBuilder(
                builder: (context, constraints) {
                  final compact = constraints.maxWidth < 340;
                  return Row(
                    children: [
                      const UniPathMark(size: 38),
                      if (!compact) ...[
                        const SizedBox(width: AppSpacing.x2),
                        const Text(
                          'UniPath',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 19,
                            fontWeight: FontWeight.w800,
                            letterSpacing: -.4,
                          ),
                        ),
                      ],
                      const Spacer(),
                      _HeroRolePill(label: role),
                      const SizedBox(width: AppSpacing.x2),
                      if (isGuest)
                        _HeroActionButton(
                          tooltip: 'Masuk',
                          icon: Icons.login_rounded,
                          onTap: onLoginTap,
                        )
                      else
                        _HeroActionButton(
                          tooltip: 'Keluar dari akun',
                          icon: isSigningOut
                              ? Icons.hourglass_top_rounded
                              : Icons.logout_rounded,
                          onTap: isSigningOut ? null : onSignOut,
                        ),
                    ],
                  );
                },
              ),
              const SizedBox(height: AppSpacing.x6),
              Text(
                greeting,
                style: const TextStyle(
                  color: AppColors.brandSoft,
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  letterSpacing: 1.5,
                ),
              ),
              const SizedBox(height: AppSpacing.x2),
              Text(
                isGuest ? 'Ke mana\nkamu ingin pergi?' : name!,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                  color: Colors.white,
                  fontWeight: FontWeight.w800,
                  height: 1.04,
                  letterSpacing: -1,
                ),
              ),
              if (program != null) ...[
                const SizedBox(height: AppSpacing.x2),
                Text(
                  program!,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(color: AppColors.brandSoft),
                ),
              ] else ...[
                const SizedBox(height: AppSpacing.x2),
                const Text(
                  'Temukan ruang dan ikuti denah simulasi kampus.',
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(color: AppColors.brandSoft, height: 1.35),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }
}

class _HeroRolePill extends StatelessWidget {
  const _HeroRolePill({required this.label});
  final String label;

  @override
  Widget build(BuildContext context) => Container(
    constraints: const BoxConstraints(minHeight: AppSizes.touchTarget - 8),
    padding: const EdgeInsets.symmetric(horizontal: AppSpacing.x3),
    alignment: Alignment.center,
    decoration: BoxDecoration(
      color: Colors.white.withValues(alpha: .14),
      borderRadius: BorderRadius.circular(99),
      border: Border.all(color: Colors.white.withValues(alpha: .22)),
    ),
    child: Text(
      label,
      style: const TextStyle(
        color: Colors.white,
        fontSize: 10,
        fontWeight: FontWeight.w800,
        letterSpacing: .5,
      ),
    ),
  );
}

class _HeroActionButton extends StatelessWidget {
  const _HeroActionButton({
    required this.tooltip,
    required this.icon,
    required this.onTap,
  });
  final String tooltip;
  final IconData icon;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => IconButton(
    tooltip: tooltip,
    onPressed: onTap,
    style: IconButton.styleFrom(
      foregroundColor: Colors.white,
      backgroundColor: Colors.white.withValues(alpha: .14),
      minimumSize: const Size(AppSizes.touchTarget, AppSizes.touchTarget),
    ),
    icon: Icon(icon, size: 20),
  );
}

class _HomeSearch extends StatelessWidget {
  const _HomeSearch({required this.onTap});

  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Semantics(
    button: true,
    label: 'Cari gedung atau ruangan',
    child: Material(
      color: AppColors.surface,
      borderRadius: BorderRadius.circular(AppRadius.card),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppRadius.card),
        child: Container(
          constraints: const BoxConstraints(minHeight: 64),
          padding: const EdgeInsets.symmetric(horizontal: AppSpacing.x4),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(AppRadius.card),
            border: Border.all(color: AppColors.border),
          ),
          child: const Row(
            children: [
              Icon(Icons.search_rounded, color: AppColors.brandPrimary),
              SizedBox(width: AppSpacing.x3),
              Expanded(
                child: Text(
                  'Cari gedung atau ruangan',
                  style: TextStyle(color: AppColors.textSecondary),
                ),
              ),
              Icon(Icons.arrow_forward_rounded, color: AppColors.textMuted),
            ],
          ),
        ),
      ),
    ),
  );
}

class _NavigationSpotlight extends StatelessWidget {
  const _NavigationSpotlight({required this.onTap});
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Material(
    color: AppColors.surface,
    borderRadius: BorderRadius.circular(22),
    child: InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(22),
      child: Container(
        constraints: const BoxConstraints(minHeight: 144),
        padding: const EdgeInsets.all(AppSpacing.x4),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(22),
          border: Border.all(color: AppColors.border),
        ),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Text(
                    'Jelajahi',
                    style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                      color: AppColors.brandDeep,
                      fontWeight: FontWeight.w800,
                      letterSpacing: -.6,
                    ),
                  ),
                  const SizedBox(height: AppSpacing.x1),
                  const Text(
                    'Gedung, ruang, dan petunjuk denah 2D.',
                    style: TextStyle(
                      color: AppColors.textSecondary,
                      height: 1.35,
                    ),
                  ),
                  const SizedBox(height: AppSpacing.x3),
                  const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        'Buka peta',
                        style: TextStyle(
                          color: AppColors.brandPrimary,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      SizedBox(width: AppSpacing.x1),
                      Icon(
                        Icons.arrow_forward_rounded,
                        size: 18,
                        color: AppColors.brandPrimary,
                      ),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(width: AppSpacing.x3),
            Container(
              width: 76,
              height: 96,
              decoration: BoxDecoration(
                color: AppColors.brandTint,
                borderRadius: BorderRadius.circular(38),
              ),
              child: const Icon(
                Icons.near_me_rounded,
                size: 36,
                color: AppColors.brandPrimary,
              ),
            ),
          ],
        ),
      ),
    ),
  );
}

class _SectionEyebrow extends StatelessWidget {
  const _SectionEyebrow({required this.label});
  final String label;

  @override
  Widget build(BuildContext context) => Text(
    label,
    style: const TextStyle(
      color: AppColors.textMuted,
      fontSize: 10,
      fontWeight: FontWeight.w800,
      letterSpacing: 1.2,
    ),
  );
}

class _ServiceRow extends StatelessWidget {
  const _ServiceRow({
    required this.icon,
    required this.title,
    required this.subtitle,
    this.last = false,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final bool last;

  @override
  Widget build(BuildContext context) => Column(
    children: [
      Padding(
        padding: const EdgeInsets.symmetric(vertical: AppSpacing.x3),
        child: Row(
          children: [
            Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                color: AppColors.subtle,
                borderRadius: BorderRadius.circular(15),
              ),
              child: Icon(icon, color: AppColors.textSecondary, size: 21),
            ),
            const SizedBox(width: AppSpacing.x3),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    subtitle,
                    style: const TextStyle(
                      color: AppColors.textSecondary,
                      fontSize: 12,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: AppSpacing.x2),
            const Text(
              'SEGERA',
              style: TextStyle(
                color: AppColors.textMuted,
                fontSize: 10,
                fontWeight: FontWeight.w800,
                letterSpacing: .5,
              ),
            ),
          ],
        ),
      ),
      if (!last) const Divider(height: 1, color: AppColors.border),
    ],
  );
}

class _ProfilePanel extends StatelessWidget {
  const _ProfilePanel({
    required this.user,
    required this.isSigningOut,
    required this.onSignOut,
  });

  final AuthUser? user;
  final bool isSigningOut;
  final VoidCallback onSignOut;

  @override
  Widget build(BuildContext context) {
    final role = user?.isStudent == true ? 'MAHASISWA' : 'DOSEN';
    final details = <(String, String)>[
      ('ID akun', user?.loginId ?? '—'),
      if (user?.program != null) ('Program studi', user!.program!),
      if (user?.className != null) ('Kelas', user!.className!),
    ];

    return SafeArea(
      bottom: false,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(0, 0, 0, 120),
        children: [
          Container(
            padding: const EdgeInsets.fromLTRB(
              AppSpacing.x5,
              AppSpacing.x5,
              AppSpacing.x5,
              AppSpacing.x8,
            ),
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: [AppColors.brandDeep, AppColors.brandPrimary],
              ),
              borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)),
            ),
            child: Stack(
              children: [
                const Positioned(
                  top: 0,
                  right: 0,
                  width: 116,
                  height: 72,
                  child: CampusRoutePattern(
                    style: CampusPatternStyle.contours,
                    onBrand: true,
                  ),
                ),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const UniPathMark(size: 38),
                        const SizedBox(width: AppSpacing.x2),
                        const Expanded(
                          child: Text(
                            'Profil akun',
                            style: TextStyle(
                              color: Colors.white,
                              fontSize: 18,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                        IconButton(
                          tooltip: 'Keluar dari akun',
                          onPressed: isSigningOut ? null : onSignOut,
                          style: IconButton.styleFrom(
                            foregroundColor: Colors.white,
                            backgroundColor: Colors.white.withValues(
                              alpha: .14,
                            ),
                            minimumSize: const Size(
                              AppSizes.touchTarget,
                              AppSizes.touchTarget,
                            ),
                          ),
                          icon: isSigningOut
                              ? const SizedBox.square(
                                  dimension: 18,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: Colors.white,
                                  ),
                                )
                              : const Icon(Icons.logout_rounded),
                        ),
                      ],
                    ),
                    const SizedBox(height: AppSpacing.x8),
                    Row(
                      children: [
                        _InitialsAvatar(name: user?.name ?? 'UniPath'),
                        const SizedBox(width: AppSpacing.x4),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                user?.name ?? 'Pengguna',
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis,
                                style: Theme.of(context).textTheme.headlineSmall
                                    ?.copyWith(
                                      color: Colors.white,
                                      fontWeight: FontWeight.w800,
                                      letterSpacing: -.5,
                                    ),
                              ),
                              const SizedBox(height: AppSpacing.x2),
                              _HeroRolePill(label: role),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(
              AppSpacing.x5,
              AppSpacing.x6,
              AppSpacing.x5,
              0,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const _SectionEyebrow(label: 'INFORMASI AKUN'),
                const SizedBox(height: AppSpacing.x2),
                Text(
                  'Identitas UniPath',
                  style: Theme.of(context).textTheme.titleLarge
                      ?.copyWith(fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: AppSpacing.x2),
                for (var i = 0; i < details.length; i++) ...[
                  _ProfileDetailRow(label: details[i].$1, value: details[i].$2),
                  if (i < details.length - 1)
                    const Divider(height: 1, color: AppColors.border),
                ],
                const SizedBox(height: AppSpacing.x4),
                const Text(
                  'Sesi akun dikelola secara aman oleh UniPath.',
                  style: TextStyle(color: AppColors.textSecondary),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _InitialsAvatar extends StatelessWidget {
  const _InitialsAvatar({required this.name});
  final String name;

  @override
  Widget build(BuildContext context) {
    final parts = name
        .trim()
        .split(RegExp(r'\s+'))
        .where((part) => part.isNotEmpty);
    final initials = parts.take(2).map((part) => part[0].toUpperCase()).join();
    return CircleAvatar(
      radius: 34,
      backgroundColor: Colors.white.withValues(alpha: .16),
      foregroundColor: Colors.white,
      child: Text(
        initials.isEmpty ? 'U' : initials,
        style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800),
      ),
    );
  }
}

class _ProfileDetailRow extends StatelessWidget {
  const _ProfileDetailRow({required this.label, required this.value});
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: AppSpacing.x3),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 112,
          child: Text(
            label,
            style: const TextStyle(color: AppColors.textMuted),
          ),
        ),
        const SizedBox(width: AppSpacing.x2),
        Expanded(
          child: Text(
            value,
            textAlign: TextAlign.end,
            style: const TextStyle(
              color: AppColors.textPrimary,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
      ],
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
      color: AppColors.surface,
      borderRadius: BorderRadius.circular(AppRadius.control),
      border: Border.all(color: AppColors.error),
    ),
    child: Text(message, style: const TextStyle(color: AppColors.error)),
  );
}
