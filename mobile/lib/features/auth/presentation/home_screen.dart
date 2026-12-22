import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_providers.dart';
import '../../navigation/presentation/photo_navigation.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/theme/v4.dart';
import '../../../core/widgets/unipath_bottom_pill.dart';
import '../../../core/widgets/campus_service_page.dart';
import '../../../core/widgets/unipath_brand.dart';
import '../../assistant/assistant_screen.dart';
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
import 'account_v4.dart';
import '../data/student_account.dart';

class HomeScreen extends ConsumerStatefulWidget {
  const HomeScreen({this.user, super.key});

  final AuthUser? user;

  @override
  ConsumerState<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends ConsumerState<HomeScreen> {
  int _selectedIndex = 0;
  final _visited = <int>{0};

  void _selectTab(int index) {
    if (index == _selectedIndex) return;
    setState(() {
      _visited.add(index);
      _selectedIndex = index;
    });
  }

  bool? _homeVisible;
  bool _routeCovered = false;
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
    final authError = ref.watch(authControllerProvider.select((s) => s.error));
    final user = widget.user;
    final isGuest = user == null;
    final homeVisible =
        (ModalRoute.isCurrentOf(context) ?? true) && _selectedIndex == 0;
    if (homeVisible && _routeCovered && !isGuest) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted && _homeVisible == true) {
          ref.invalidate(unreadNotificationsProvider);
        }
      });
    }
    _routeCovered = !(ModalRoute.isCurrentOf(context) ?? true);
    _homeVisible = homeVisible;
    final labels = [
      'Beranda',
      'Jelajah',
      'Asisten AI',
      'Agenda',
      isGuest ? 'Masuk' : 'Akun',
    ];
    const icons = [
      Icons.home_outlined,
      Icons.map_outlined,
      Icons.auto_awesome,
      Icons.event_outlined,
      Icons.person_outline_rounded,
    ];
    final dashboardTheme = V4.theme(
      context,
      brightness: MediaQuery.platformBrightnessOf(context),
    );
    final darkDashboard = dashboardTheme.brightness == Brightness.dark;
    return PopScope(
      canPop: _selectedIndex != 2,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop && _selectedIndex == 2) _selectTab(0);
      },
      child: Scaffold(
        key: const ValueKey('unipath-home-shell'),
        backgroundColor: dashboardTheme.scaffoldBackgroundColor,
        body: IndexedStack(
          index: _selectedIndex,
          children: [
            for (var tab = 0; tab < labels.length; tab++)
              if (!_visited.contains(tab))
                const SizedBox.shrink()
              else
                TickerMode(
                  enabled: tab == _selectedIndex,
                  child: switch (tab) {
                    1 => const NavigationDiscoveryScreen(embedded: true),
                    2 => AssistantScreen(
                      key: ValueKey(user?.id),
                      onBack: () => _selectTab(0),
                      onLogin: () => ref
                          .read(authControllerProvider.notifier)
                          .continueToLogin(),
                    ),
                    3 => const CampusEventsScreen(),
                    4 => CampusRouteSurface(
                      child: AccountOverview(user, key: ObjectKey(user)),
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
                          authError: authError,
                          notificationBell: isGuest
                              ? null
                              : _NotificationBell(
                                  onPressed: () => Navigator.of(context)
                                      .push<void>(
                                        MaterialPageRoute(
                                          builder: (_) =>
                                              const NotificationCenter(),
                                        ),
                                      ),
                                ),
                          onSearchTap: () => Navigator.of(context).push<void>(
                            MaterialPageRoute(
                              builder: (_) => const CampusSearchScreen(),
                            ),
                          ),
                          onNavigationTap: () =>
                              Navigator.of(context).push<void>(
                                MaterialPageRoute(
                                  builder: (_) =>
                                      const NavigationDiscoveryScreen(
                                        selectForQr: true,
                                      ),
                                ),
                              ),
                          onReportingTap: () {
                            if (isGuest) {
                              ref
                                  .read(authControllerProvider.notifier)
                                  .continueToLogin();
                              return;
                            }
                            Navigator.of(context).push(
                              MaterialPageRoute(
                                builder: (_) => const MyReportsScreen(),
                              ),
                            );
                          },
                          onEventsTap: () => Navigator.of(context).push(
                            MaterialPageRoute<void>(
                              builder: (_) => const CampusEventsScreen(),
                            ),
                          ),
                          onReservationTap: () {
                            if (isGuest) {
                              ref
                                  .read(authControllerProvider.notifier)
                                  .continueToLogin();
                              return;
                            }
                            Navigator.of(context).push(
                              MaterialPageRoute(
                                builder: (_) => const ReservationsScreen(),
                              ),
                            );
                          },
                          onClassFinderTap: () {
                            if (isGuest) {
                              ref
                                  .read(authControllerProvider.notifier)
                                  .continueToLogin();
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
                          onLostFoundTap: () =>
                              Navigator.of(context).push<void>(
                                MaterialPageRoute(
                                  builder: (_) => LostFoundScreen(
                                    requireLogin: () => ref
                                        .read(authControllerProvider.notifier)
                                        .continueToLogin(),
                                  ),
                                ),
                              ),
                          onLoginTap: () => ref
                              .read(authControllerProvider.notifier)
                              .continueToLogin(),
                        ),
                      ),
                    ),
                  },
                ),
          ],
        ),
        bottomNavigationBar: MediaQuery.viewInsetsOf(context).bottom > 0
            ? null
            : UniPathBottomPill(
                labels: labels,
                icons: icons,
                selectedIndex: _selectedIndex.clamp(0, labels.length - 1),
                onSelected: _selectTab,
              ),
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
      ('desk', 'Cari Ruang', onClassFinderTap),
      ('calendar', 'Reservasi', onReservationTap),
      ('kit', 'Lapor Fasilitas', onReportingTap),
      ('bag', 'Lost & Found', onLostFoundTap),
    ];
    return Material(
      color: theme.scaffoldBackgroundColor,
      child: SafeArea(
        bottom: false,
        child: RefreshIndicator(
          onRefresh: () async {
            if (account != null) {
              if (account.isStudent) ref.invalidate(profileProvider(account));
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
                padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
                children: [
                  Row(
                    children: [
                      const UniPathMark(size: 32),
                      const SizedBox(width: 8),
                      const Expanded(
                        child: Text(
                          'UniPath',
                          style: TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                      if (account == null)
                        TextButton(
                          style: TextButton.styleFrom(
                            minimumSize: const Size(88, 48),
                            backgroundColor: colors.primary.withValues(
                              alpha: .1,
                            ),
                            shape: V4.shape,
                          ),
                          onPressed: onLoginTap,
                          child: const Text('Masuk'),
                        )
                      else ...[
                        AccountAvatar(account, size: 38),
                        const SizedBox(width: 8),
                        ?notificationBell,
                      ],
                    ],
                  ),
                  const SizedBox(height: AppSpacing.x3),
                  Semantics(
                    header: true,
                    child: Text(
                      account == null
                          ? 'Jelajahi FT UNP'
                          : 'Halo, ${account.name}',
                      style: theme.textTheme.headlineSmall?.copyWith(
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                  if (account == null)
                    Text(
                      'Mode Tamu · Akses navigasi, agenda & lost & found',
                      style: theme.textTheme.bodySmall,
                    )
                  else if (account.program case final String program
                      when program.trim().isNotEmpty)
                    Text(
                      account.isLecturer ? 'Dosen \u00b7 $program' : program,
                      style: theme.textTheme.bodySmall,
                    )
                  else if (account.isLecturer)
                    const Text('Dosen'),
                  const SizedBox(height: 10),
                  if (ref.watch(apiConfigProvider).isExhibition)
                    PhotoDemoEntry(onQr: onNavigationTap)
                  else
                    _DashboardLead(onExplore: onNavigationTap),
                  if (authError != null) ...[
                    const SizedBox(height: AppSpacing.x2),
                    _HomeError(message: authErrorMessage(authError)),
                  ],
                  const SizedBox(height: AppSpacing.x5),
                  Text(
                    account == null
                        ? 'Layanan publik & akun'
                        : 'Layanan kampus',
                    style: theme.textTheme.titleLarge?.copyWith(
                      fontSize: 17,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 8),
                  _DashboardServices(
                    services: services,
                    isGuest: account == null,
                  ),
                  const SizedBox(height: 8),
                  Wrap(
                    alignment: WrapAlignment.spaceBetween,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    spacing: 8,
                    children: [
                      Text(
                        'Agenda kampus',
                        style: theme.textTheme.titleLarge?.copyWith(
                          fontSize: 17,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      TextButton(
                        onPressed: onEventsTap,
                        child: const Text('Lihat semua'),
                      ),
                    ],
                  ),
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
                        leading: Container(
                          width: 48,
                          height: 56,
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: colors.primary.withValues(alpha: .1),
                            borderRadius: BorderRadius.circular(14),
                          ),
                          child: FittedBox(
                            fit: BoxFit.scaleDown,
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(
                                  locale.formatDecimal(wib.day),
                                  style: TextStyle(
                                    color: colors.primary,
                                    fontWeight: FontWeight.w800,
                                    fontSize: 18,
                                  ),
                                ),
                                Text(
                                  const [
                                    'JAN',
                                    'FEB',
                                    'MAR',
                                    'APR',
                                    'MEI',
                                    'JUN',
                                    'JUL',
                                    'AGU',
                                    'SEP',
                                    'OKT',
                                    'NOV',
                                    'DES',
                                  ][wib.month - 1],
                                  style: TextStyle(
                                    color: colors.primary,
                                    fontWeight: FontWeight.bold,
                                    fontSize: 10,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                        title: Text(
                          event.title,
                          style: const TextStyle(fontWeight: FontWeight.w800),
                        ),
                        subtitle: Text(
                          '${locale.formatTimeOfDay(TimeOfDay.fromDateTime(wib), alwaysUse24HourFormat: true)} WIB · ${event.location}',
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
                  const SizedBox(height: AppSpacing.x6),
                  _HomeSearch(onTap: onSearchTap),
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
  const _DashboardLead({required this.onExplore});

  final VoidCallback onExplore;

  @override
  Widget build(BuildContext context) {
    final compact =
        MediaQuery.textScalerOf(context).scale(14) > 17 ||
        MediaQuery.sizeOf(context).width < 355;
    final art = SvgPicture.asset(
      'assets/branding/auth-campus.svg',
      height: compact ? 96 : 144,
      excludeFromSemantics: true,
    );
    final info = Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Navigasi Indoor',
          style: TextStyle(
            fontSize: 18,
            color: Colors.white,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 4),
        const Text(
          'Temukan ruang di FT UNP',
          style: TextStyle(fontSize: 11, color: Color(0xffe2dafa)),
        ),
        const SizedBox(height: 16),
        FilledButton.icon(
          onPressed: onExplore,
          style: FilledButton.styleFrom(
            backgroundColor: Colors.white,
            foregroundColor: const Color(0xff312263),
            padding: const EdgeInsets.symmetric(horizontal: 12),
            minimumSize: const Size(134, 52),
          ),
          icon: const Icon(Icons.qr_code_rounded),
          label: const Text('Pindai QR'),
        ),
      ],
    );
    return Container(
      constraints: const BoxConstraints(minHeight: 152),
      padding: const EdgeInsets.fromLTRB(16, 4, 4, 4),
      decoration: BoxDecoration(
        color: const Color(0xff302459),
        borderRadius: BorderRadius.circular(24),
        boxShadow: const [
          BoxShadow(
            color: Color(0x20211a40),
            blurRadius: 14,
            offset: Offset(0, 5),
          ),
        ],
      ),
      child: compact
          ? Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [art, info],
              ),
            )
          : Row(
              children: [
                Expanded(flex: 48, child: info),
                Expanded(flex: 52, child: art),
              ],
            ),
    );
  }
}

class _DashboardServices extends StatelessWidget {
  const _DashboardServices({required this.services, required this.isGuest});
  final List<(String, String, VoidCallback)> services;
  final bool isGuest;
  @override
  Widget build(BuildContext context) {
    final c = Theme.of(context).colorScheme;
    final stacked =
        MediaQuery.sizeOf(context).width < 355 ||
        MediaQuery.textScalerOf(context).scale(14) > 16;
    Widget tile(int i) {
      final (asset, label, open) = services[i];
      final large = i == 0 && !stacked;
      final locked = isGuest && i != 3;
      final art = SvgPicture.asset(
        'assets/home_v4/$asset.svg',
        height: large ? 88 : 46,
        width: large ? 104 : 46,
        excludeFromSemantics: true,
      );
      final title = Text(
        label,
        style: TextStyle(
          fontSize: large ? 16 : 13,
          fontWeight: FontWeight.w800,
        ),
      );
      const radius = BorderRadius.all(Radius.circular(18));
      return Semantics(
        button: true,
        hint: locked ? 'Masuk untuk menggunakan layanan ini' : null,
        child: Material(
          color: i == 0
              ? (c.brightness == Brightness.dark
                    ? const Color(0xff40385f)
                    : const Color(0xffeeebff))
              : c.surface,
          shadowColor: const Color(0x44241a41),
          elevation: 2,
          borderRadius: radius,
          child: InkWell(
            onTap: open,
            borderRadius: radius,
            child: Stack(
              children: [
                Container(
                  constraints: BoxConstraints(
                    minHeight: large
                        ? 148
                        : i == 3
                        ? 60
                        : 68,
                  ),
                  alignment: Alignment.centerLeft,
                  padding: EdgeInsets.symmetric(
                    horizontal: large ? 14 : 8,
                    vertical: 6,
                  ),
                  child: large
                      ? Column(
                          mainAxisSize: MainAxisSize.min,
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Center(child: art),
                            const SizedBox(height: 4),
                            title,
                            const Text(
                              'Cek ketersediaan',
                              style: TextStyle(fontSize: 11),
                            ),
                          ],
                        )
                      : Row(
                          children: [
                            art,
                            const SizedBox(width: 6),
                            Expanded(child: title),
                            if (i == 3)
                              Icon(
                                Icons.chevron_right,
                                color: c.primary,
                                size: 20,
                              ),
                          ],
                        ),
                ),
                if (locked)
                  Positioned(
                    top: 6,
                    right: 8,
                    child: Icon(
                      Icons.lock_outline,
                      size: 14,
                      color: c.onSurfaceVariant,
                    ),
                  ),
              ],
            ),
          ),
        ),
      );
    }

    const gap = SizedBox(height: 12);
    return Column(
      children: [
        if (stacked) ...[
          for (int i = 0; i < 3; i++) ...[tile(i), gap],
        ] else ...[
          Row(
            children: [
              Expanded(flex: 44, child: tile(0)),
              const SizedBox(width: 12),
              Expanded(
                flex: 56,
                child: Column(children: [tile(1), gap, tile(2)]),
              ),
            ],
          ),
          gap,
        ],
        tile(3),
      ],
    );
  }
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

class _NotificationBell extends ConsumerWidget {
  const _NotificationBell({required this.onPressed});

  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final unread = ref.watch(unreadNotificationsProvider);
    final count = unread.asData?.value;
    return Semantics(
      container: true,
      excludeSemantics: true,
      button: true,
      label: 'Buka notifikasi',
      onTap: onPressed,
      value: unread.when(
        data: (value) => '$value belum dibaca',
        error: (_, _) => 'Jumlah belum tersedia',
        loading: () => 'Memuat jumlah notifikasi',
      ),
      child: IconButton(
        tooltip: 'Buka notifikasi',
        onPressed: onPressed,
        style: IconButton.styleFrom(
          minimumSize: const Size.square(48),
          backgroundColor: Theme.of(context).colorScheme.surface,
          side: BorderSide(color: Theme.of(context).colorScheme.outlineVariant),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
          ),
        ),
        icon: Badge(
          label: count == null ? null : Text(count > 99 ? '99+' : '$count'),
          isLabelVisible: count != null && count > 0,
          child: const Icon(Icons.notifications_outlined),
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
