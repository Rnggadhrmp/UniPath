import 'dart:async';

import 'package:unipath/features/reservations/reservation_repository.dart';
import 'package:unipath/features/reservations/reservation_screens.dart';

import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/features/auth/application/auth_controller.dart';
import 'package:unipath/features/auth/application/auth_state.dart';
import 'package:unipath/features/auth/domain/auth_user.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/notifications/notification_center.dart';
import 'package:unipath/features/notifications/notification_repository.dart';

void main() {
  for (final status in [403, 404]) {
    testWidgets('Tujuan $status tetap belum dibaca pada teks besar', (
      tester,
    ) async {
      tester.view.physicalSize = const Size(320, 740);
      tester.view.devicePixelRatio = 1;
      tester.platformDispatcher.textScaleFactorTestValue = 2;
      addTearDown(tester.view.reset);
      addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
      await tester.pumpWidget(
        ProviderScope(
          retry: (_, _) => null,
          overrides: [
            authControllerProvider.overrideWith(TestSession.new),
            unreadNotificationsProvider.overrideWith((_) async => 1),
            notificationPageProvider(null).overrideWith(
              (_) async => (
                items: [
                  CampusNotification({
                    'id': '90',
                    'resource_type': 'reservation',
                    'resource_id': '42',
                    'title': 'Detail privat',
                    'message': 'Pemberitahuan layanan kampus. ' * 10,
                    'created_at': '2026-12-14T08:00:00Z',
                    'read_at': null,
                  }),
                ],
                next: null,
              ),
            ),
            reservationDetail('42').overrideWith(
              (_) async => throw ApiException(
                failure: ApiFailure.accessDenied,
                statusCode: status,
              ),
            ),
          ],
          child: MaterialApp(
            theme: status == 403 ? ThemeData.dark() : ThemeData.light(),
            home: const NotificationCenter(),
          ),
        ),
      );
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.text('Detail privat'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Detail privat'));
      await tester.pumpAndSettle();
      expect(
        find.text('Data ini tidak tersedia untuk akun Anda.'),
        findsOneWidget,
      );
      expect(find.text('Belum dibaca'), findsOneWidget);
      expect(find.byType(ReservationDetailScreen), findsNothing);
      expect(tester.takeException(), isNull);
    });
  }

  testWidgets('Notifikasi reservasi membuka detail milik resource yang benar', (
    tester,
  ) async {
    await tester.pumpWidget(
      ProviderScope(
        retry: (_, _) => null,
        overrides: [
          authControllerProvider.overrideWith(TestSession.new),
          unreadNotificationsProvider.overrideWith((_) async => 1),
          notificationPageProvider(null).overrideWith(
            (_) async => (
              items: [
                CampusNotification({
                  'id': '81',
                  'resource_type': 'reservation',
                  'resource_id': '42',
                  'title': 'Reservasi disetujui',
                  'message': 'Buka detail',
                  'created_at': '2026-12-14T09:00:00Z',
                  'read_at': null,
                }),
              ],
              next: null,
            ),
          ),
          reservationDetail('42').overrideWith(
            (_) async => Reservation({
              'id': '42',
              'room': {'code': 'A01', 'name': 'Kelas A'},
              'status': 'confirmed',
              'purpose': 'meeting',
              'participant_count': 5,
              'starts_at': '2026-12-15T09:00:00+07:00',
              'ends_at': '2026-12-15T10:00:00+07:00',
              'can_cancel': false,
            }),
          ),
        ],
        child: const MaterialApp(home: NotificationCenter()),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Reservasi disetujui'));
    await tester.pumpAndSettle();
    expect(
      tester
          .widget<ReservationDetailScreen>(find.byType(ReservationDetailScreen))
          .id,
      '42',
    );
    expect(find.text('Disetujui'), findsOneWidget);
    expect(find.text('Batalkan pengajuan'), findsNothing);
  });

  testWidgets('Pusat Notifikasi menampilkan keadaan kosong', (tester) async {
    await tester.pumpWidget(
      ProviderScope(
        retry: (_, _) => null,
        overrides: [
          authControllerProvider.overrideWith(TestSession.new),
          unreadNotificationsProvider.overrideWith((_) async => 0),
          notificationPageProvider(null).overrideWith(
            (ref) async => (items: <CampusNotification>[], next: null),
          ),
        ],
        child: const MaterialApp(home: NotificationCenter()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Belum ada notifikasi.'), findsOneWidget);
    expect(find.byType(Card), findsNothing);
    final markAll = tester.widget<IconButton>(
      find.byWidgetPredicate(
        (widget) =>
            widget is IconButton &&
            widget.tooltip == 'Tandai semua sudah dibaca',
      ),
    );
    expect(markAll.onPressed, isNull);
  });

  testWidgets('Pusat Notifikasi menampilkan instant UTC sebagai waktu WIB', (
    tester,
  ) async {
    await tester.pumpWidget(
      ProviderScope(
        retry: (_, _) => null,
        overrides: [
          authControllerProvider.overrideWith(TestSession.new),
          unreadNotificationsProvider.overrideWith((_) async => 0),
          notificationPageProvider(null).overrideWith(
            (ref) async => (
              items: [
                CampusNotification({
                  'id': '1',
                  'resource_type': 'report',
                  'resource_id': 'report-1',
                  'title': 'Laporan diverifikasi',
                  'message': 'Buka laporan untuk melihat tindak lanjut.',
                  'created_at': '2026-12-02T18:30:00Z',
                  'read_at': null,
                }),
              ],
              next: null,
            ),
          ),
        ],
        child: const MaterialApp(home: NotificationCenter()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.textContaining('Thu, Dec 3 · 01:30 WIB'), findsOneWidget);
  });

  testWidgets('Aksi baca menolak aktivasi ganda dan pulih setelah gagal', (
    tester,
  ) async {
    final repo = PendingNotifications();
    await tester.pumpWidget(
      ProviderScope(
        retry: (_, _) => null,
        overrides: [
          authControllerProvider.overrideWith(TestSession.new),
          notificationRepositoryProvider.overrideWithValue(repo),
        ],
        child: const MaterialApp(home: NotificationCenter()),
      ),
    );
    await tester.pumpAndSettle();
    final action = find.text('Tandai sudah dibaca');
    await tester.ensureVisible(action);
    await tester.pumpAndSettle();
    final point = tester.getCenter(action);
    await tester.tapAt(point);
    await tester.tapAt(point);
    await tester.pump();
    expect(repo.ids, ['fixture']);
    expect(find.bySemanticsLabel('Memproses notifikasi…'), findsOneWidget);
    repo.pending.completeError(
      const ApiException(failure: ApiFailure.connection),
    );
    await tester.pumpAndSettle();
    expect(find.textContaining('Periksa koneksi'), findsOneWidget);
    expect(
      tester
          .widget<TextButton>(
            find.ancestor(of: action, matching: find.byType(TextButton)),
          )
          .onPressed,
      isNotNull,
    );
    expect(find.text('Jumlah notifikasi belum dapat dimuat'), findsOneWidget);
  });

  testWidgets('Penggantian akun menutup data privat lama', (tester) async {
    final session = TestSession();
    await tester.pumpWidget(
      ProviderScope(
        retry: (_, _) => null,
        overrides: [
          authControllerProvider.overrideWith(() => session),
          notificationRepositoryProvider.overrideWith((ref) {
            final account = ref.watch(authControllerProvider).user;
            return PendingNotifications(title: account?.name ?? '');
          }),
        ],
        child: const MaterialApp(home: NotificationCenter()),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text(testAccount.name), findsOneWidget);
    session.change(
      const AuthUser(
        id: '2',
        role: 'lecturer',
        loginId: 'fixture',
        name: 'Akun Kedua',
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text(testAccount.name), findsNothing);
    expect(find.text('Akun Kedua'), findsOneWidget);
    session.change(null);
    await tester.pumpAndSettle();
    expect(find.text('Akun Kedua'), findsNothing);
    expect(find.text('Sesi berakhir. Silakan masuk kembali.'), findsOneWidget);
  });
  testWidgets(
    'Paginasi, baca semua, dan pembaruan hitung belum dibaca memakai provider yang sama',
    (tester) async {
      final repo = PendingNotifications();
      final requests = <String?>[];
      var counts = 0;
      await tester.pumpWidget(
        ProviderScope(
          retry: (_, _) => null,
          overrides: [
            authControllerProvider.overrideWith(TestSession.new),
            notificationRepositoryProvider.overrideWithValue(repo),
            notificationPageProvider.overrideWith((ref, cursor) async {
              requests.add(cursor);
              final data = await repo.page(cursor);
              return (
                items: data.items,
                next: cursor == null ? 'berikut' : null,
              );
            }),
            unreadNotificationsProvider.overrideWith(
              (ref) async => counts++ == 0 ? 1 : 0,
            ),
          ],
          child: const MaterialApp(home: NotificationCenter()),
        ),
      );
      await tester.pumpAndSettle();
      final next = find.text('Berikutnya');
      await tester.scrollUntilVisible(next, 180);
      await Scrollable.ensureVisible(tester.element(next), alignment: .5);
      await tester.pumpAndSettle();
      await tester.tap(next);
      await tester.pumpAndSettle();
      expect(requests, [null, 'berikut']);
      await tester.tap(find.byTooltip('Tandai semua sudah dibaca'));
      await tester.pump();
      expect(repo.ids, [null]);
      repo.pending.complete();
      await tester.pumpAndSettle();
      expect(requests.last, 'berikut');
      expect(counts, 2);
      await tester.drag(find.byType(ListView), const Offset(0, 800));
      await tester.pumpAndSettle();
      expect(requests.last, isNull);
      expect(counts, 3);
    },
  );
}

const testAccount = AuthUser(
  id: '1',
  role: 'student',
  loginId: 'fixture',
  name: 'Akun Pertama',
);

class TestSession extends AuthController {
  @override
  AuthState build() => const AuthState(user: testAccount);
  void change(AuthUser? user) => state = AuthState(user: user);
}

class PendingNotifications extends Fake implements NotificationRepository {
  PendingNotifications({this.title = 'Judul uji'});
  final String title;
  final ids = <String?>[];
  final pending = Completer<void>();

  @override
  Future<({List<CampusNotification> items, String? next})> page(
    String? cursor,
  ) async => (
    items: [
      CampusNotification({
        'id': 'fixture',
        'resource_type': 'report',
        'resource_id': 'report',
        'title': title,
        'message': 'Pesan sintetis',
        'created_at': '2026-12-02T18:30:00Z',
        'read_at': null,
      }),
    ],
    next: null,
  );

  @override
  Future<int> unread() async =>
      throw const ApiException(failure: ApiFailure.connection);

  @override
  Future<void> read(String? id) {
    ids.add(id);
    return pending.future;
  }
}
