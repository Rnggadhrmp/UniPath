import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/notifications/notification_center.dart';
import 'package:unipath/features/notifications/notification_repository.dart';

void main() {
  testWidgets('Pusat Notifikasi menampilkan keadaan kosong', (tester) async {
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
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
        overrides: [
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
}
