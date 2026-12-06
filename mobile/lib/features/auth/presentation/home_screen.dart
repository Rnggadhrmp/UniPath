import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/unipath_bottom_pill.dart';
import '../../../core/widgets/campus_service_page.dart';
import '../../../core/widgets/unipath_brand.dart';
import '../../navigation/presentation/navigation_discovery_screen.dart';
import '../../notifications/notification_center.dart';
import '../../notifications/notification_repository.dart';
import '../../reporting/presentation/reporting_screens.dart';
import '../../reservations/reservation_screens.dart';
import '../../search/campus_search_screen.dart';
import '../../events/application/event_providers.dart';
import '../../events/presentation/event_screens.dart';
import '../../classroom_finder/presentation/classroom_finder_screen.dart';
import '../../lost_found/presentation/lost_found_screens.dart';
import '../application/auth_controller.dart';
import '../domain/auth_user.dart';
import 'auth_messages.dart';
import 'profile_activity.dart';

class HomeScreen extends ConsumerStatefulWidget {
  const HomeScreen({this.user, super.key});

  final AuthUser? user;

  @override
  ConsumerState<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends ConsumerState<HomeScreen> {
  int _selectedIndex = 0;
  bool? _homeVisible;
  late final AppLifecycleListener _lifecycle;

  @override
  void initState() {
    super.initState();
    _lifecycle = AppLifecycleListener(
      onResume: () {
        if (mounted && _homeVisible == true && widget.user != null) {
          ref.invalidate(unreadNotificationsProvider);
        }
      },
    );
  }

  @override
  void dispose() {
    _lifecycle.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authControllerProvider);
    final user = widget.user;
    final isGuest = user == null;
    final homeVisible =
        (ModalRoute.isCurrentOf(context) ?? true) && _selectedIndex == 0;
    if (homeVisible && _homeVisible == false && !isGuest) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted && _homeVisible == true) {
          ref.invalidate(unreadNotificationsProvider);
        }
      });
    }
    _homeVisible = homeVisible;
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

    final isDashboard = _selectedIndex != 1;
    final darkDashboard =
        isDashboard &&
        MediaQuery.platformBrightnessOf(context) == Brightness.dark;
    final dashboardTheme = darkDashboard ? AppTheme.dark : AppTheme.light;
    return Scaffold(
      backgroundColor: isDashboard
          ? dashboardTheme.scaffoldBackgroundColor
          : null,
      extendBody: true,
      body: switch (_selectedIndex) {
        1 => const NavigationDiscoveryScreen(embedded: true),
        2 when user != null => Theme(
          data: dashboardTheme,
          child: _ProfilePanel(
            key: ObjectKey(user),
            user: user,
            authError: authState.error,
            isSigningOut: authState.isSigningOut,
            onSignOut: () =>
                ref.read(authControllerProvider.notifier).signOut(),
          ),
        ),
        // Pushed routes choose their own theme while legacy screens still use the shell fallback.
        _ => AnnotatedRegion<SystemUiOverlayStyle>(
          value:
              (darkDashboard
                      ? SystemUiOverlayStyle.light
                      : SystemUiOverlayStyle.dark)
                  .copyWith(
                    systemNavigationBarColor:
                        dashboardTheme.scaffoldBackgroundColor,
                  ),
          child: Theme(
            data: dashboardTheme,
            child: _HomeDashboard(
              user: user,
              authError: authState.error,
              notificationBell: isGuest
                  ? null
                  : _NotificationBell(
                      unread: ref.watch(unreadNotificationsProvider),
                      onPressed: () => Navigator.of(context).push<void>(
                        MaterialPageRoute(
                          builder: (_) => const NotificationCenter(),
                        ),
                      ),
                    ),
              onSearchTap: () => Navigator.of(context).push<void>(
                MaterialPageRoute(builder: (_) => const CampusSearchScreen()),
              ),
              onNavigationTap: () => setState(() => _selectedIndex = 1),
              onReportingTap: () {
                if (isGuest) {
                  ref.read(authControllerProvider.notifier).continueToLogin();
                  return;
                }
                Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const MyReportsScreen()),
                );
              },
              onEventsTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => const CampusEventsScreen(),
                ),
              ),
              onReservationTap: () {
                if (isGuest) {
                  ref.read(authControllerProvider.notifier).continueToLogin();
                  return;
                }
                Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const ReservationsScreen()),
                );
              },
              onClassFinderTap: () {
                if (isGuest) {
                  ref.read(authControllerProvider.notifier).continueToLogin();
                  return;
                }
                Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => ClassroomFinderScreen(
                      onLogin: () => ref
                          .read(authControllerProvider.notifier)
                          .continueToLogin(),
                    ),
                  ),
                );
              },
              onLostFoundTap: () => Navigator.of(context).push<void>(
                MaterialPageRoute(
                  builder: (_) => LostFoundScreen(
                    requireLogin: () => ref
                        .read(authControllerProvider.notifier)
                        .continueToLogin(),
                  ),
                ),
              ),
              onLoginTap: () =>
                  ref.read(authControllerProvider.notifier).continueToLogin(),
            ),
          ),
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

class _HomeDashboard extends ConsumerWidget {
  const _HomeDashboard({
    required this.user,
    required this.authError,
    required this.notificationBell,
    required this.onSearchTap,
    required this.onNavigationTap,
    required this.onReportingTap,
    required this.onEventsTap,
    required this.onReservationTap,
    required this.onClassFinderTap,
    required this.onLostFoundTap,
    required this.onLoginTap,
  });

  final AuthUser? user;
  final Object? authError;
  final Widget? notificationBell;
  final VoidCallback onSearchTap, onNavigationTap, onReportingTap, onEventsTap;
  final VoidCallback onReservationTap,
      onClassFinderTap,
      onLostFoundTap,
      onLoginTap;

  static const _events = (
    category: null as String?,
    period: 'upcoming',
    page: 1,
  );

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final account = user;
    final theme = Theme.of(context);
    final eventsProvider = campusEventsProvider(_events);
    final events = ref.watch(eventsProvider);
    final colors = theme.colorScheme;
    final services = [
      if (account != null) ...[
        (Icons.map_outlined, 'Navigasi Kampus', onNavigationTap),
        (Icons.calendar_month_outlined, 'Reservasi Ruangan', onReservationTap),
        (Icons.build_outlined, 'Pelaporan Kampus', onReportingTap),
      ],
      (Icons.event_available_outlined, 'Kegiatan Kampus', onEventsTap),
      (Icons.find_in_page_outlined, 'Barang Hilang dan Temuan', onLostFoundTap),
    ];

    return Material(
      color: theme.scaffoldBackgroundColor,
      child: SafeArea(
        bottom: false,
        child: RefreshIndicator(
          onRefresh: () async {
            if (account != null) {
              ref.invalidate(profileReportsProvider(account));
              ref.invalidate(profileReservationsProvider(account));
              ref.invalidate(unreadNotificationsProvider);
            }
            try {
              await ref.refresh(eventsProvider.future).then<void>((_) {});
            } catch (_) {
              // Bagian kegiatan menampilkan keadaan gagal dan tindakan coba lagi.
            }
          },
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 640),
              child: ListView(
                key: PageStorageKey(('beranda', account)),
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(
                  AppSpacing.x4,
                  AppSpacing.x3,
                  AppSpacing.x4,
                  120,
                ),
                children: [
                  Row(
                    children: [
                      const UniPathMark(size: 38),
                      const SizedBox(width: AppSpacing.x2),
                      Expanded(
                        child: Text(
                          'UniPath',
                          style: theme.textTheme.titleMedium?.copyWith(
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                      if (account == null)
                        TextButton(
                          style: TextButton.styleFrom(
                            minimumSize: const Size.square(48),
                          ),
                          onPressed: onLoginTap,
                          child: const Text('Masuk'),
                        )
                      else
                        ?notificationBell,
                    ],
                  ),
                  const SizedBox(height: AppSpacing.x3),
                  _DashboardLead(
                    account: account,
                    onExplore: onNavigationTap,
                    onFindRoom: onClassFinderTap,
                  ),
                  const SizedBox(height: AppSpacing.x4),
                  _HomeSearch(onTap: onSearchTap),
                  if (authError != null) ...[
                    const SizedBox(height: AppSpacing.x2),
                    _HomeError(message: authErrorMessage(authError)),
                  ],
                  const SizedBox(height: AppSpacing.x5),
                  Text('Layanan kampus', style: theme.textTheme.titleLarge),
                  const SizedBox(height: AppSpacing.x2),
                  _DashboardServices(services: services),
                  if (account == null) ...[
                    const SizedBox(height: AppSpacing.x4),
                    Text(
                      'Layanan dengan akun',
                      style: theme.textTheme.titleMedium,
                    ),
                    const SizedBox(height: AppSpacing.x2),
                    _DashboardServices(
                      services: [
                        (
                          Icons.meeting_room_outlined,
                          'Cari Kelas Kosong',
                          onClassFinderTap,
                        ),
                        (
                          Icons.calendar_month_outlined,
                          'Reservasi Ruangan',
                          onReservationTap,
                        ),
                        (
                          Icons.build_outlined,
                          'Pelaporan Kampus',
                          onReportingTap,
                        ),
                      ],
                    ),
                  ],
                  const SizedBox(height: AppSpacing.x5),
                  Text('Agenda kampus', style: theme.textTheme.titleLarge),
                  const SizedBox(height: AppSpacing.x2),
                  events.when(
                    loading: () => const LinearProgressIndicator(
                      semanticsLabel: 'Memuat agenda kampus',
                    ),
                    skipLoadingOnRefresh: false,
                    error: (_, _) => Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Agenda belum dapat dimuat. Periksa koneksi.',
                          style: TextStyle(color: colors.onSurfaceVariant),
                        ),
                        TextButton(
                          style: TextButton.styleFrom(
                            minimumSize: const Size.square(48),
                          ),
                          onPressed: () => ref.invalidate(eventsProvider),
                          child: const Text('Coba lagi'),
                        ),
                      ],
                    ),
                    data: (page) {
                      if (page.items.isEmpty) {
                        return const Text(
                          'Belum ada kegiatan mendatang yang dipublikasikan.',
                        );
                      }
                      final event = page.items.first;
                      final wib = event.startsAt.toUtc().add(
                        const Duration(hours: 7),
                      );
                      final locale = MaterialLocalizations.of(context);
                      return ListTile(
                        contentPadding: EdgeInsets.zero,
                        title: Text(event.title),
                        subtitle: Text(
                          '${locale.formatMediumDate(wib)} · '
                          '${locale.formatTimeOfDay(TimeOfDay.fromDateTime(wib), alwaysUse24HourFormat: true)} WIB',
                        ),
                        trailing: const Icon(Icons.chevron_right),
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute(
                            builder: (_) =>
                                CampusEventDetailScreen(eventId: event.id),
                          ),
                        ),
                      );
                    },
                  ),
                  if (account != null) ...[
                    const SizedBox(height: AppSpacing.x5),
                    ProfileActivity(
                      key: ObjectKey(account),
                      account: account,
                      compact: true,
                    ),
                  ],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _DashboardLead extends StatelessWidget {
  const _DashboardLead({
    required this.account,
    required this.onExplore,
    required this.onFindRoom,
  });

  final AuthUser? account;
  final VoidCallback onExplore, onFindRoom;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final name = account?.name;
    return Card(
      color: const Color(0xFF241A41),
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.x5),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Semantics(
              header: true,
              child: Text(
                name == null ? 'Jelajahi kampus' : 'Halo, $name',
                style: theme.textTheme.headlineSmall?.copyWith(
                  color: Colors.white,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
            const SizedBox(height: AppSpacing.x2),
            Text(
              account == null
                  ? 'Temukan gedung dan ruang di Fakultas Teknik UNP.'
                  : 'Cek ketersediaan ruang sebelum menuju kampus.',
              style: theme.textTheme.bodyMedium?.copyWith(color: Colors.white),
            ),
            const SizedBox(height: AppSpacing.x4),
            FilledButton(
              style: FilledButton.styleFrom(
                backgroundColor: const Color(0xFFF2F0F8),
                foregroundColor: const Color(0xFF241A41),
                textStyle: theme.textTheme.labelLarge?.copyWith(
                  fontWeight: FontWeight.w700,
                ),
              ),
              onPressed: account == null ? onExplore : onFindRoom,
              child: Text(
                account == null ? 'Navigasi Kampus' : 'Cari Kelas Kosong',
                textAlign: TextAlign.center,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _DashboardServices extends StatelessWidget {
  const _DashboardServices({required this.services});

  final List<(IconData, String, VoidCallback)> services;

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    return Card(
      clipBehavior: Clip.antiAlias,
      child: Column(
        children: [
          for (final (index, (icon, label, onTap)) in services.indexed) ...[
            if (index > 0)
              Divider(height: 1, indent: 52, color: colors.outlineVariant),
            ListTile(
              minTileHeight: AppSizes.touchTarget,
              minVerticalPadding: AppSpacing.x2,
              leading: Icon(icon, color: colors.primary),
              title: Text(label),
              trailing: Icon(
                Icons.chevron_right,
                color: colors.onSurfaceVariant,
              ),
              onTap: onTap,
            ),
          ],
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

class _HomeSearch extends StatelessWidget {
  const _HomeSearch({required this.onTap});

  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    return Card(
      clipBehavior: Clip.antiAlias,
      child: ListTile(
        minTileHeight: 56,
        minVerticalPadding: AppSpacing.x2,
        leading: Icon(Icons.search_rounded, color: colors.primary),
        title: const Text('Cari gedung, ruang, atau kegiatan'),
        trailing: Icon(
          Icons.arrow_forward_rounded,
          color: colors.onSurfaceVariant,
        ),
        onTap: onTap,
      ),
    );
  }
}

class _NotificationBell extends StatelessWidget {
  const _NotificationBell({required this.unread, required this.onPressed});

  final AsyncValue<int> unread;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    final count = unread.asData?.value;
    return Semantics(
      value: unread.when(
        data: (value) => '$value belum dibaca',
        error: (_, _) => 'Jumlah belum tersedia',
        loading: () => 'Memuat jumlah notifikasi',
      ),
      child: IconButton(
        tooltip: 'Buka notifikasi',
        onPressed: onPressed,
        icon: Badge.count(
          count: count ?? 0,
          isLabelVisible: count != null && count > 0,
          child: const Icon(Icons.notifications_outlined),
        ),
      ),
    );
  }
}

class _ProfilePanel extends StatelessWidget {
  const _ProfilePanel({
    super.key,
    required this.user,
    required this.authError,
    required this.isSigningOut,
    required this.onSignOut,
  });

  final AuthUser user;
  final Object? authError;
  final bool isSigningOut;
  final VoidCallback onSignOut;

  @override
  Widget build(BuildContext context) {
    final role = user.isStudent ? 'MAHASISWA' : 'DOSEN';
    final details = <(String, String)>[
      if (user.loginId.trim().isNotEmpty)
        (user.isStudent ? 'NIM' : 'NIP', user.loginId),
      if (user.program?.trim().isNotEmpty == true)
        ('Program studi', user.program!),
      if (user.className?.trim().isNotEmpty == true) ('Kelas', user.className!),
    ];

    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    return SafeArea(
      bottom: false,
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 680),
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 120),
            children: [
              DecoratedBox(
                decoration: BoxDecoration(
                  color: const Color(0xFF241A41),
                  borderRadius: BorderRadius.circular(AppRadius.card),
                ),
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const UniPathMark(size: 36),
                      const SizedBox(height: 12),
                      Text(
                        'Profil Saya',
                        style: theme.textTheme.titleMedium?.copyWith(
                          color: Colors.white,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        user.name,
                        style: theme.textTheme.headlineSmall?.copyWith(
                          color: Colors.white,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      const SizedBox(height: 8),
                      _HeroRolePill(label: role),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 12),
              if (isSigningOut)
                const ServiceProgress('Sedang keluar dari akun…')
              else
                OutlinedButton.icon(
                  onPressed: onSignOut,
                  icon: const Icon(Icons.logout_rounded),
                  label: const Tooltip(
                    message: 'Keluar dari akun',
                    child: Text('Keluar dari akun'),
                  ),
                ),
              if (details.isNotEmpty) ...[
                const SizedBox(height: 16),
                Text('Informasi akun', style: theme.textTheme.titleLarge),
                for (final (label, value) in details)
                  Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          label,
                          style: TextStyle(color: colors.onSurfaceVariant),
                        ),
                        Text(value, style: theme.textTheme.titleSmall),
                      ],
                    ),
                  ),
              ],
              const SizedBox(height: 20),
              ProfileActivity(account: user),
              const SizedBox(height: 16),
              OutlinedButton.icon(
                onPressed: () => Navigator.of(context).push<void>(
                  MaterialPageRoute(builder: (_) => const LostFoundScreen()),
                ),
                icon: const Icon(Icons.inventory_2_outlined),
                label: const Text('Laporan dan klaim Lost & Found'),
              ),
              if (authError != null) ...[
                const SizedBox(height: 16),
                _HomeError(message: authErrorMessage(authError)),
              ],
              const SizedBox(height: 16),
            ],
          ),
        ),
      ),
    );
  }
}

class _HomeError extends StatelessWidget {
  const _HomeError({required this.message});
  final String message;

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    return Semantics(
      liveRegion: true,
      child: Container(
        padding: const EdgeInsets.all(AppSpacing.x3),
        decoration: BoxDecoration(
          color: colors.errorContainer,
          borderRadius: BorderRadius.circular(AppRadius.control),
        ),
        child: Text(message, style: TextStyle(color: colors.onErrorContainer)),
      ),
    );
  }
}
