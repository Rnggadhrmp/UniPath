import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'package:flutter_svg/flutter_svg.dart';

import '../../core/theme/v4.dart';
import '../../core/widgets/care_v4.dart';
import '../../core/network/api_exception.dart';
import '../../core/widgets/campus_service_page.dart';
import '../auth/application/auth_controller.dart';
import '../auth/domain/auth_user.dart';
import '../reporting/application/report_providers.dart';
import '../reporting/presentation/reporting_screens.dart';
import '../events/presentation/event_registration.dart';
import '../reservations/reservation_repository.dart';
import '../reservations/reservation_screens.dart';
import '../lost_found/application/lost_found_providers.dart';
import '../lost_found/presentation/lost_found_screens.dart';
import '../../core/widgets/service_feedback.dart';
import 'notification_repository.dart';

class NotificationCenter extends ConsumerWidget {
  const NotificationCenter({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final account = ref.watch(
      authControllerProvider.select((state) => state.user),
    );
    return account == null
        ? const CarePage(
            title: 'Notifikasi',
            body: Center(
              child: Padding(
                padding: EdgeInsets.all(16),
                child: Text('Sesi berakhir. Silakan masuk kembali.'),
              ),
            ),
          )
        : _AccountNotifications(key: ObjectKey(account), account: account);
  }
}

class _AccountNotifications extends ConsumerStatefulWidget {
  const _AccountNotifications({required this.account, super.key});

  final AuthUser account;

  @override
  ConsumerState<_AccountNotifications> createState() =>
      _NotificationCenterState();
}

class _NotificationCenterState extends ConsumerState<_AccountNotifications> {
  bool get _active =>
      mounted &&
      identical(ref.read(authControllerProvider).user, widget.account);
  final _pages = <String?>[null];
  String? _unavailable;
  bool _busy = false;

  String _message(Object error) {
    if (error is ApiException) {
      if (error.failure == ApiFailure.unauthenticated) {
        return 'Sesi berakhir. Silakan masuk kembali.';
      }
      if (error.statusCode == 403 || error.statusCode == 404) {
        return 'Data ini tidak tersedia untuk akun Anda.';
      }
      if (error.failure == ApiFailure.server) {
        return 'Layanan notifikasi sedang mengalami kendala.';
      }
      if (error.statusCode == 429) {
        return 'Terlalu banyak permintaan. Coba kembali sebentar lagi.';
      }
    }
    return 'Data belum dapat dimuat. Periksa koneksi dan coba kembali.';
  }

  Future<void> _perform(Future<void> Function() action) async {
    if (_busy || !_active) return;
    setState(() {
      _busy = true;
      _unavailable = null;
    });
    try {
      await action();
    } catch (error) {
      if (mounted && _active) {
        if (error is ApiException &&
            (error.statusCode == 403 || error.statusCode == 404)) {
          setState(() => _unavailable = _message(error));
          return;
        }
        ScaffoldMessenger.of(context).showSnackBar(
          serviceFeedback(context, _message(error), FeedbackTone.error),
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _refresh() async {
    if (_busy || !_active) return;
    setState(() {
      _unavailable = null;
      _pages.removeRange(1, _pages.length);
    });
    ref.invalidate(notificationPageProvider);
    ref.invalidate(unreadNotificationsProvider);
    try {
      await ref.read(notificationPageProvider(null).future);
    } catch (_) {
      // Kesalahan ditampilkan oleh provider halaman.
    }
  }

  Future<void> _read(String? id) => _perform(() async {
    await ref.read(notificationRepositoryProvider).read(id);
    if (!mounted || !_active) return;
    ref.invalidate(notificationPageProvider);
    ref.invalidate(unreadNotificationsProvider);
  });

  Future<void> _open(CampusNotification item) => _perform(() async {
    final Widget detail;
    switch (item.type) {
      case 'report':
        await ref
            .refresh(reportDetailProvider(item.resource).future)
            .then<void>((_) {});
        detail = ReportDetailScreen(reportId: item.resource);
      case 'event_reg':
        detail = const MyEvents();
      case 'event_submission':
        ScaffoldMessenger.of(context).showSnackBar(
          serviceFeedback(
            context,
            'Buka Riwayat pengajuan agenda di Web Mahasiswa.',
            FeedbackTone.info,
          ),
        );
        return;
      case 'reservation':
        await ref
            .refresh(reservationDetail(item.resource).future)
            .then<void>((_) {});
        detail = ReservationDetailScreen(id: item.resource);
      case 'lost_found_item':
      case 'lf_claim_owner':
        await ref
            .refresh(myLostFoundItemProvider(item.resource).future)
            .then<void>((_) {});
        detail = MyLostFoundItemDetailScreen(id: item.resource);
      case 'lost_found_claim':
        await ref
            .refresh(myLostFoundClaimProvider(item.resource).future)
            .then<void>((_) {});
        detail = MyLostFoundClaimDetailScreen(id: item.resource);
      default:
        throw const ApiException(
          failure: ApiFailure.unexpected,
          statusCode: 404,
        );
    }
    if (!mounted || !_active) return;
    await Navigator.of(context)
        .push<void>(MaterialPageRoute(builder: (_) => detail));
  });

  String _date(BuildContext context, DateTime instant) {
    final date = notificationTimeInJakarta(instant);
    final locale = MaterialLocalizations.of(context);
    return '${locale.formatMediumDate(date)} · '
        '${locale.formatTimeOfDay(TimeOfDay.fromDateTime(date), alwaysUse24HourFormat: true)} WIB';
  }

  @override
  Widget build(BuildContext context) {
    final provider = notificationPageProvider(_pages.last);
    final state = ref.watch(provider);
    final unread = ref.watch(unreadNotificationsProvider);
    return CarePage(
      title: 'Notifikasi',
      actions: [
        IconButton(
          tooltip: 'Tandai semua sudah dibaca',
          onPressed: _busy || state.asData?.value.items.isNotEmpty != true
              ? null
              : () => _read(null),
          icon: const Icon(Icons.done_all),
        ),
      ],
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: ListView(
          key: ValueKey(_pages.last),
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 28),
          children: [
            if (state.asData?.value.items.isEmpty != true)
              CareBanner(
                'mail',
                'Kabar layanan',
                unread.when(
                  data: (count) => count == 0
                      ? 'Semua sudah dibaca'
                      : '$count notifikasi belum dibaca',
                  loading: () => 'Memuat jumlah notifikasi…',
                  error: (_, _) => 'Jumlah notifikasi belum dapat dimuat',
                ),
                'Notifikasi dalam aplikasi',
              ),
            if (_unavailable != null) V4Feedback(_unavailable!),
            if (_busy)
              const Padding(
                padding: EdgeInsets.only(bottom: 16),
                child: ServiceProgress('Memproses notifikasi…'),
              ),
            state.when(
              loading: () =>
                  const Center(child: ServiceProgress('Memuat notifikasi…')),
              error: (error, _) => Column(
                children: [
                  V4Feedback(_message(error)),
                  TextButton(
                    onPressed: () => ref.invalidate(provider),
                    child: const Text('Coba lagi'),
                  ),
                ],
              ),
              data: (page) => Column(
                children: [
                  if (page.items.isEmpty) ...[
                    const CareArt('mail', size: 180),
                    Text(
                      'Belum ada notifikasi.',
                      style: Theme.of(context).textTheme.titleLarge,
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 8),
                    const Text(
                      'Pembaruan reservasi dan laporan akan muncul di sini.',
                      textAlign: TextAlign.center,
                    ),
                  ],
                  for (final item in page.items)
                    _NotificationCard(
                      item: item,
                      date: _date(context, item.timestamp),
                      onOpen: _busy ? null : () => _open(item),
                      onRead: _busy ? null : () => _read(item.id),
                    ),
                  Wrap(
                    children: [
                      if (_pages.length > 1)
                        TextButton(
                          onPressed: _busy
                              ? null
                              : () => setState(_pages.removeLast),
                          child: const Text('Sebelumnya'),
                        ),
                      if (page.next != null && !_pages.contains(page.next))
                        TextButton(
                          onPressed: _busy
                              ? null
                              : () => setState(() => _pages.add(page.next)),
                          child: const Text('Berikutnya'),
                        ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _NotificationCard extends StatelessWidget {
  const _NotificationCard({
    required this.item,
    required this.date,
    required this.onOpen,
    required this.onRead,
  });

  final CampusNotification item;
  final String date;
  final VoidCallback? onOpen, onRead;

  @override
  Widget build(BuildContext context) {
    final (category, icon) = switch (item.type) {
      'report' => ('Laporan fasilitas', Icons.assignment_outlined),
      'event_reg' ||
      'event_submission' => ('Agenda kampus', Icons.event_available_outlined),
      'reservation' => ('Reservasi ruang', Icons.event_seat_outlined),
      'lost_found_item' => ('Lost & Found', Icons.inventory_2_outlined),
      'lf_claim_owner' ||
      'lost_found_claim' => ('Klaim barang', Icons.fact_check_outlined),
      _ => ('Notifikasi', Icons.notifications_outlined),
    };
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final accent = item.read ? colors.onSurfaceVariant : colors.primary;
    final compact =
        MediaQuery.textScalerOf(context).scale(16) > 22 ||
        MediaQuery.sizeOf(context).width < 355;
    final symbol = switch (item.type) {
      'reservation' => SvgPicture.asset(
        'assets/home_v4/classroom.svg',
        width: 42,
        height: 42,
        excludeFromSemantics: true,
      ),
      'report' => const CareArt('kit', size: 42),
      'lost_found_item' => const CareArt('tas', size: 42),
      'lf_claim_owner' ||
      'lost_found_claim' => const CareArt('kunci', size: 42),
      _ => Icon(icon, color: accent),
    };
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        InkWell(
          onTap: onOpen,
          borderRadius: BorderRadius.circular(14),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 14),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (!compact) ...[
                  Container(
                    decoration: BoxDecoration(
                      border: Border(
                        left: BorderSide(
                          width: 3,
                          color: item.read ? Colors.transparent : accent,
                        ),
                      ),
                    ),
                    padding: const EdgeInsets.only(left: 6),
                    child: symbol,
                  ),
                  const SizedBox(width: 10),
                ],
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Wrap(
                        spacing: 8,
                        runSpacing: 6,
                        crossAxisAlignment: WrapCrossAlignment.center,
                        children: [
                          if (compact) Icon(icon, size: 18, color: accent),
                          Text(
                            category,
                            style: theme.textTheme.labelLarge?.copyWith(
                              color: accent,
                            ),
                          ),
                          if (!item.read)
                            Icon(Icons.circle, size: 7, color: accent),
                          Text(
                            item.read ? 'Sudah dibaca' : 'Belum dibaca',
                            style: theme.textTheme.labelMedium?.copyWith(
                              color: accent,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Text(
                        item.title,
                        style: theme.textTheme.titleMedium?.copyWith(
                          fontWeight: item.read
                              ? FontWeight.w600
                              : FontWeight.w800,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        item.message,
                        style: theme.textTheme.bodyMedium?.copyWith(
                          height: 1.5,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        date,
                        style: theme.textTheme.bodySmall?.copyWith(
                          color: colors.onSurfaceVariant,
                        ),
                      ),
                    ],
                  ),
                ),
                Icon(
                  Icons.chevron_right_rounded,
                  color: colors.onSurfaceVariant,
                  size: 20,
                ),
              ],
            ),
          ),
        ),
        if (!item.read)
          Align(
            alignment: Alignment.centerRight,
            child: TextButton.icon(
              style: TextButton.styleFrom(minimumSize: const Size(48, 48)),
              onPressed: onRead,
              icon: const Icon(Icons.done, size: 18),
              label: const Text('Tandai sudah dibaca'),
            ),
          ),
        Divider(height: 1, color: colors.outlineVariant),
      ],
    );
  }
}
