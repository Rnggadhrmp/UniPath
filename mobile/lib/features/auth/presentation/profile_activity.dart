import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_tokens.dart';
import '../../reporting/application/report_providers.dart';
import '../../reporting/domain/report_models.dart';
import '../../reporting/presentation/reporting_screens.dart';
import '../../reservations/reservation_repository.dart';
import '../../reservations/reservation_screens.dart';
import '../application/auth_controller.dart';
import '../domain/auth_user.dart';

void requireProfileSession(AuthUser? active, AuthUser requested) {
  if (!identical(active, requested)) {
    throw const ApiException(failure: ApiFailure.unauthenticated);
  }
}

final profileReportsProvider = FutureProvider.autoDispose
    .family<List<CampusReport>, AuthUser>((ref, account) async {
      requireProfileSession(
        ref.watch(authControllerProvider.select((state) => state.user)),
        account,
      );
      final page = await ref.watch(reportRepositoryProvider).getMyReports(1);
      return page.items.take(3).toList(growable: false);
    });

final profileReservationsProvider = FutureProvider.autoDispose
    .family<List<Reservation>, AuthUser>((ref, account) async {
      requireProfileSession(
        ref.watch(authControllerProvider.select((state) => state.user)),
        account,
      );
      final page = await ref.watch(reservationRepo).list(1);
      return page.items.take(3).toList(growable: false);
    });

class ProfileActivity extends ConsumerWidget {
  const ProfileActivity({
    required this.account,
    this.compact = false,
    super.key,
  });

  final AuthUser account;
  final bool compact;

  void _open(BuildContext context, Widget screen) {
    Navigator.of(context).push<void>(MaterialPageRoute(builder: (_) => screen));
  }

  String _date(BuildContext context, DateTime timestamp) {
    final wib = timestamp.toUtc().add(const Duration(hours: 7));
    return '${MaterialLocalizations.of(context).formatMediumDate(wib)} WIB';
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final active = ref.watch(
      authControllerProvider.select((state) => state.user),
    );
    if (!identical(active, account)) return const SizedBox.shrink();
    final reports = profileReportsProvider(account);
    final reservations = profileReservationsProvider(account);
    final reportState = ref.watch(reports);
    final reservationState = ref.watch(reservations);
    final expired = [reportState.error, reservationState.error].any(
      (error) =>
          error is ApiException && error.failure == ApiFailure.unauthenticated,
    );

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text('Aktivitas Saya', style: Theme.of(context).textTheme.titleLarge),
        const SizedBox(height: AppSpacing.x2),
        if (expired) ...[
          const Text(
            'Sesi Anda telah berakhir. Masuk kembali untuk melihat aktivitas.',
          ),
          TextButton(
            onPressed: () =>
                ref.read(authControllerProvider.notifier).continueToLogin(),
            child: const Text('Kembali ke Login'),
          ),
        ] else ...[
          _ActivitySection<CampusReport>(
            title: 'Laporan terbaru',
            link: 'Buka Laporan Saya',
            empty: 'Belum ada laporan kampus.',
            state: reportState,
            limit: compact ? 1 : 3,
            retry: () => ref.invalidate(reports),
            openAll: () => _open(context, const MyReportsScreen()),
            item: (report) => ListTile(
              title: Text(report.title),
              subtitle: Text(
                '${reportStatusLabel(report.status)} · ${_date(context, report.createdAt)}',
              ),
              trailing: const Icon(Icons.chevron_right),
              onTap: () =>
                  _open(context, ReportDetailScreen(reportId: report.id)),
            ),
          ),
          const SizedBox(height: AppSpacing.x3),
          _ActivitySection<Reservation>(
            title: 'Reservasi terbaru',
            link: 'Buka Reservasi Saya',
            empty: 'Belum ada pengajuan reservasi.',
            state: reservationState,
            limit: compact ? 1 : 3,
            retry: () => ref.invalidate(reservations),
            openAll: () => _open(context, const ReservationsScreen()),
            item: (reservation) => ListTile(
              title: Text(
                reservation.room.isEmpty
                    ? 'Ruang tidak tersedia'
                    : reservation.room,
              ),
              subtitle: Text(
                '${reservation.status} · ${_date(context, DateTime.parse(reservation.start))}',
              ),
              trailing: const Icon(Icons.chevron_right),
              onTap: () =>
                  _open(context, ReservationDetailScreen(id: reservation.id)),
            ),
          ),
        ],
      ],
    );
  }
}

class _ActivitySection<T> extends StatelessWidget {
  const _ActivitySection({
    required this.title,
    required this.link,
    required this.empty,
    required this.state,
    required this.retry,
    required this.openAll,
    required this.item,
    required this.limit,
  });

  final String title, link, empty;
  final int limit;
  final AsyncValue<List<T>> state;
  final VoidCallback retry, openAll;
  final Widget Function(T) item;

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    final body = state.when(
      skipLoadingOnRefresh: false,
      loading: () => Semantics(
        liveRegion: true,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Memuat aktivitas…'),
            const SizedBox(height: 8),
            LinearProgressIndicator(
              color: colors.onSurface,
              backgroundColor: colors.surface,
            ),
          ],
        ),
      ),
      error: (error, _) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(switch (error) {
            ApiException(failure: ApiFailure.accessDenied) =>
              'Akun ini tidak memiliki akses ke aktivitas tersebut.',
            ApiException(failure: ApiFailure.connection) =>
              'Tidak dapat terhubung. Periksa koneksi internet.',
            _ => 'Aktivitas belum dapat dimuat.',
          }),
          TextButton(onPressed: retry, child: const Text('Coba lagi')),
        ],
      ),
      data: (items) => items.isEmpty
          ? Text(empty)
          : Column(
              children: items.take(limit).map(item).toList(growable: false),
            ),
    );

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.x2),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Padding(
              padding: const EdgeInsets.all(AppSpacing.x2),
              child: Text(
                title,
                style: Theme.of(context).textTheme.titleMedium,
              ),
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: AppSpacing.x2),
              child: body,
            ),
            TextButton(onPressed: openAll, child: Text(link)),
          ],
        ),
      ),
    );
  }
}
