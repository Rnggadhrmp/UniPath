import 'dart:async';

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
