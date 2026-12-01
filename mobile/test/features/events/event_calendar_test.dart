import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/events/application/event_providers.dart';
import 'package:unipath/features/events/domain/event_calendar_dates.dart';
import 'package:unipath/features/events/domain/event_models.dart';
import 'package:unipath/features/events/presentation/event_screens.dart';

void main() {
  test('Batas hari WIB tidak bergantung pada zona perangkat', () {
    final midnight = DateTime.parse('2026-12-01T00:00:00+07:00');
    expect(jakartaCalendarDay(midnight), DateTime.utc(2026, 12, 1));
    final start = midnight.subtract(const Duration(hours: 1));
    expect(
      overlapsJakartaDay(start, midnight, DateTime.utc(2026, 11, 30)),
      isTrue,
    );
    expect(
      overlapsJakartaDay(start, midnight, DateTime.utc(2026, 12, 1)),
      isFalse,
    );
    final end = midnight.add(const Duration(days: 2));
    expect(overlapsJakartaDay(start, end, DateTime.utc(2026, 12, 2)), isTrue);
    expect(overlapsJakartaDay(start, end, DateTime.utc(2026, 12, 3)), isFalse);
    expect(eventMonthKey(DateTime.utc(2027, 1)), '2027-01');
  });

  testWidgets('Kalender kosong dapat dipilih dan digeser antarbulan', (
    tester,
  ) async {
    final requests = <EventMonthFilter>[];
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          campusEventsProvider.overrideWith(
            (ref, arg) async => const CampusEventPage(
              items: [],
              currentPage: 1,
              lastPage: 1,
              publishedTotal: 0,
            ),
          ),
          eventCategoriesProvider.overrideWith((ref) async => <String>[]),
          campusEventMonthProvider.overrideWith((ref, arg) async {
            requests.add(arg);
            return <CampusEvent>[];
          }),
        ],
        child: const MaterialApp(
          locale: Locale('id', 'ID'),
          supportedLocales: [Locale('id', 'ID')],
          localizationsDelegates: GlobalMaterialLocalizations.delegates,
          home: CampusEventsScreen(),
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Kalender'));
    await tester.pumpAndSettle();
    expect(requests, hasLength(1));
    await tester.tap(find.text('1').first);
    await tester.pumpAndSettle();
    expect(requests, hasLength(1));
    expect(
      find.textContaining(
        'Tidak ada kegiatan yang dipublikasikan untuk tanggal',
      ),
      findsOneWidget,
    );
    await tester.tap(find.byTooltip('Bulan berikutnya'));
    await tester.pumpAndSettle();
    expect(requests, hasLength(2));
    expect(requests.first.month, isNot(requests.last.month));
    await tester.tap(find.text('Daftar'));
    await tester.pumpAndSettle();
    expect(
      find.text('Belum ada kegiatan yang dipublikasikan.'),
      findsOneWidget,
    );
  });
}
