import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/network/api_exception.dart';
import '../reporting/application/report_providers.dart';
import '../reporting/presentation/reporting_screens.dart';
import '../reservations/reservation_repository.dart';
import '../reservations/reservation_screens.dart';
import '../lost_found/application/lost_found_providers.dart';
import '../lost_found/presentation/lost_found_screens.dart';
import 'notification_repository.dart';

class NotificationCenter extends ConsumerStatefulWidget {
  const NotificationCenter({super.key});

  @override
  ConsumerState<NotificationCenter> createState() => _NotificationCenterState();
}

class _NotificationCenterState extends ConsumerState<NotificationCenter> {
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
      if (error.statusCode == 429) {
        return 'Terlalu banyak permintaan. Coba kembali sebentar lagi.';
      }
    }
    return 'Data belum dapat dimuat. Periksa koneksi dan coba kembali.';
  }

  Future<void> _perform(Future<void> Function() action) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      await action();
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(_message(error))));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _refresh() async {
    if (_busy) return;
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
    if (!mounted) return;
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
    if (!mounted) return;
    await Navigator.of(context)
        .push<void>(MaterialPageRoute(builder: (_) => detail));
  });

  String _date(BuildContext context, DateTime instant) {
    final date = instant.toUtc().add(const Duration(hours: 7));
    final locale = MaterialLocalizations.of(context);
    return '${locale.formatMediumDate(date)} · '
        '${locale.formatTimeOfDay(TimeOfDay.fromDateTime(date), alwaysUse24HourFormat: true)} WIB';
  }

  @override
  Widget build(BuildContext context) {
    final provider = notificationPageProvider(_pages.last);
    final state = ref.watch(provider);
    return Scaffold(
      appBar: AppBar(
        title: const Text('Notifikasi'),
        actions: [
          IconButton(
            tooltip: 'Tandai semua sudah dibaca',
            onPressed: _busy || state.asData?.value.items.isNotEmpty != true
                ? null
                : () => _read(null),
            icon: const Icon(Icons.done_all),
          ),
        ],
      ),
      body: SafeArea(
        child: RefreshIndicator(
          onRefresh: _refresh,
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
            children: [
              if (_busy) const LinearProgressIndicator(),
              state.when(
                loading: () => const Center(child: CircularProgressIndicator()),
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
                      Card(
                        child: ListTile(
                          onTap: _busy ? null : () => _open(item),
                          leading: Icon(
                            item.read
                                ? Icons.notifications_none
                                : Icons.notifications_active_outlined,
                          ),
                          title: Text(
                            item.title,
                            style: item.read
                                ? null
                                : const TextStyle(fontWeight: FontWeight.bold),
                          ),
                          subtitle: Text(
                            '${item.message}\n${_date(context, item.timestamp)}'
                            '${item.read ? '' : '\nBelum dibaca'}',
                          ),
                          trailing: item.read
                              ? null
                              : IconButton(
                                  tooltip: 'Tandai sudah dibaca',
                                  onPressed: _busy
                                      ? null
                                      : () => _read(item.id),
                                  icon: const Icon(Icons.done),
                                ),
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
      ),
    );
  }
}
