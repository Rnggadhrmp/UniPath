import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/network/api_exception.dart';
import '../../core/widgets/campus_service_page.dart';
import '../auth/application/auth_controller.dart';
import '../auth/domain/auth_user.dart';
import '../reporting/application/report_providers.dart';
import '../reporting/presentation/reporting_screens.dart';
import '../reservations/reservation_repository.dart';
import '../reservations/reservation_screens.dart';
import '../lost_found/application/lost_found_providers.dart';
import '../lost_found/presentation/lost_found_screens.dart';
import 'notification_repository.dart';

class NotificationCenter extends ConsumerWidget {
  const NotificationCenter({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final account = ref.watch(
      authControllerProvider.select((state) => state.user),
    );
    return account == null
        ? const CampusServicePage(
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
    setState(() => _busy = true);
    try {
      await action();
    } catch (error) {
      if (mounted && _active) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(_message(error))));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _refresh() async {
    if (_busy || !_active) return;
    setState(() => _pages.removeRange(1, _pages.length));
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
    return CampusServicePage(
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
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(16),
          children: [
            ServiceGuidance(
              unread.when(
                data: (count) => count == 0
                    ? 'Tidak ada notifikasi belum dibaca'
                    : '$count notifikasi belum dibaca',
                loading: () => 'Memuat jumlah notifikasi…',
                error: (_, _) => 'Jumlah notifikasi belum dapat dimuat',
              ),
              icon: Icons.notifications_outlined,
            ),
            const SizedBox(height: 16),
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
                  Text(_message(error)),
                  TextButton(
                    onPressed: () => ref.invalidate(provider),
                    child: const Text('Coba lagi'),
                  ),
                ],
              ),
              data: (page) => Column(
                children: [
                  if (page.items.isEmpty)
                    const Padding(
                      padding: EdgeInsets.symmetric(vertical: 32),
                      child: Text('Belum ada notifikasi.'),
                    ),
                  for (final item in page.items)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: _NotificationCard(
                        item: item,
                        date: _date(context, item.timestamp),
                        onOpen: _busy ? null : () => _open(item),
                        onRead: _busy ? null : () => _read(item.id),
                      ),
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
                      if (page.next != null)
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
      'reservation' => ('Reservasi ruang', Icons.event_seat_outlined),
      'lost_found_item' => ('Lost & Found', Icons.inventory_2_outlined),
      'lf_claim_owner' ||
      'lost_found_claim' => ('Klaim barang', Icons.fact_check_outlined),
      _ => ('Notifikasi', Icons.notifications_outlined),
    };
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    return Card(
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          InkWell(
            onTap: onOpen,
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Wrap(
                    spacing: 8,
                    runSpacing: 4,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    children: [
                      Icon(icon, color: colors.primary, size: 20),
                      Text(category, style: theme.textTheme.labelLarge),
                      if (item.read)
                        Text('Sudah dibaca', style: theme.textTheme.labelMedium)
                      else
                        Chip(
                          backgroundColor: colors.secondaryContainer,
                          label: Text(
                            'Belum dibaca',
                            style: TextStyle(
                              color: colors.onSecondaryContainer,
                            ),
                          ),
                        ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    item.title,
                    style: theme.textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(item.message),
                  const SizedBox(height: 8),
                  Text(date, style: theme.textTheme.bodyMedium),
                ],
              ),
            ),
          ),
          if (!item.read)
            Padding(
              padding: const EdgeInsets.fromLTRB(12, 0, 12, 8),
              child: TextButton.icon(
                style: TextButton.styleFrom(minimumSize: const Size(48, 48)),
                onPressed: onRead,
                icon: const Icon(Icons.done),
                label: const Text('Tandai sudah dibaca'),
              ),
            ),
        ],
      ),
    );
  }
}
