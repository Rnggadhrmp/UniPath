import 'dart:ui' show Tristate;
import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/features/events/application/event_providers.dart';
import 'package:unipath/features/events/domain/event_models.dart';
import 'package:unipath/features/events/presentation/event_screens.dart';
import 'package:unipath/features/events/presentation/event_calendar_grid.dart';

final event = CampusEvent(
  id: 'fixture',
  title: 'Seminar pengembangan keterampilan dan orientasi mahasiswa fakultas teknik',
  category: 'Seminar',
  organizer: 'Panitia kegiatan dan pengembangan keterampilan mahasiswa',
  startsAt: DateTime.utc(2026, 12, 5, 18),
  endsAt: DateTime.utc(2026, 12, 6, 3),
  startsAtWib: '06 Des 2026 01:00 WIB',
  endsAtWib: '06 Des 2026 10:00 WIB',
  location: 'Ruang pertemuan lantai dua gedung kegiatan mahasiswa',
  posterUrl: null,
  informationUrl: null,
  description: 'Deskripsi kegiatan untuk fixture.\nInformasi lebih lanjut disampaikan oleh penyelenggara.',
);
const empty = CampusEventPage(
  items: [],
  currentPage: 1,
  lastPage: 1,
  publishedTotal: 0,
);

void main() {
  test('Batas waktu agenda mengikuti interval publik', () {
    expect(
      eventPhase(event, event.startsAt.subtract(const Duration(seconds: 1))),
      'Akan datang',
    );
    expect(eventPhase(event, event.startsAt), 'Berlangsung');
    expect(eventPhase(event, event.endsAt), 'Berlangsung');
    expect(
      eventPhase(event, event.endsAt.add(const Duration(seconds: 1))),
      'Selesai',
    );
  });
  testWidgets(
    'Agenda publik menggabungkan periode dan kategori tanpa memerlukan akun',
    (tester) async {
      final filters = <EventListFilter>[];
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            eventCategoriesProvider.overrideWith((_) async => ['Seminar']),
            campusEventsProvider.overrideWith((_, filter) async {
              filters.add(filter);
              return empty;
            }),
          ],
          child: const MaterialApp(home: CampusEventsScreen()),
        ),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.text('Selesai'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Semua kategori').first);
      await tester.pumpAndSettle();
      await tester.tap(find.text('Seminar').last);
      await tester.pumpAndSettle();
      expect(filters.last, (period: 'past', category: 'Seminar', page: 1));
    },
  );
  testWidgets(
    'Poster kosong memakai ilustrasi dan detail tetap menampilkan jadwal WIB',
    (tester) async {
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            campusEventDetailProvider.overrideWith((_, id) async => event),
          ],
          child: MaterialApp(home: CampusEventDetailScreen(eventId: event.id)),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Ilustrasi kegiatan'), findsOneWidget);
      expect(find.text(event.title), findsOneWidget);
      await tester.scrollUntilVisible(
        find.textContaining(event.startsAtWib),
        140,
      );
      expect(find.textContaining(event.endsAtWib), findsOneWidget);
    },
  );

  testWidgets('Agenda tetap dapat dibuka pada layar sempit dengan teks besar', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(320, 820);
    tester.view.devicePixelRatio = 1;
    tester.platformDispatcher.textScaleFactorTestValue = 2;
    tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
    addTearDown(tester.view.reset);
    addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
    addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
    final filters = <EventListFilter>[];
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          eventCategoriesProvider.overrideWith((_) async => ['Seminar']),
          campusEventsProvider.overrideWith((_, arg) async {
            filters.add(arg);
            return CampusEventPage(
              items: [event],
              currentPage: 1,
              lastPage: 1,
              publishedTotal: 1,
            );
          }),
          campusEventDetailProvider.overrideWith((_, id) async {
            expect(id, event.id);
            return event;
          }),
        ],
        child: const MaterialApp(home: CampusEventsScreen()),
      ),
    );
    await tester.pumpAndSettle();
    final title = find.text(event.title);
    expect(title, findsOneWidget);
    await Scrollable.ensureVisible(tester.element(title), alignment: .5);
    await tester.pumpAndSettle();
    await tester.tap(title);
    await tester.pumpAndSettle();
    expect(find.text('Detail kegiatan'), findsOneWidget);
    final schedule = find.textContaining(event.startsAtWib);
    await tester.scrollUntilVisible(schedule, 180);
    expect(schedule, findsOneWidget);
    expect(tester.takeException(), isNull);
    expect(filters.single.period, 'upcoming');
  });
  testWidgets(
    'Agenda membedakan memuat, offline, dan hasil kosong setelah mencoba lagi',
    (tester) async {
      final pending = Completer<CampusEventPage>();
      var calls = 0;
      await tester.pumpWidget(
        ProviderScope(
          retry: (_, _) => null,
          overrides: [
            eventCategoriesProvider.overrideWith((_) async => []),
            campusEventsProvider.overrideWith(
              (_, filter) async => ++calls == 1 ? pending.future : empty,
            ),
          ],
          child: const MaterialApp(home: CampusEventsScreen()),
        ),
      );
      await tester.pump();
      expect(find.bySemanticsLabel('Memuat kegiatan…'), findsOneWidget);
      pending.completeError(const ApiException(failure: ApiFailure.connection));
      await tester.pumpAndSettle();
      expect(find.textContaining('Periksa jaringan'), findsOneWidget);
      await tester.tap(find.text('Coba lagi'));
      await tester.pumpAndSettle();
      expect(
        find.text('Belum ada kegiatan yang dipublikasikan.'),
        findsOneWidget,
      );
      expect(calls, 2);
    },
  );

  testWidgets(
    'Kalender sempit menampilkan tombol bulan dan memberi akses ke Minggu',
    (tester) async {
      tester.view.devicePixelRatio = 1;
      tester.view.physicalSize = const Size(320, 820);
      tester.platformDispatcher.textScaleFactorTestValue = 2;
      addTearDown(tester.view.reset);
      addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
      final navigated = <int>[];
      final selected = <DateTime>[];
      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: EventCalendarGrid(
              selected: DateTime.utc(2026, 12, 6),
              eventDays: const {6},
              onSelected: selected.add,
              onMonthChange: navigated.add,
            ),
          ),
        ),
      );
      await tester.tap(find.byTooltip('Bulan sebelumnya'));
      await tester.tap(find.byTooltip('Bulan berikutnya'));
      expect(navigated, [-1, 1]);
      final grid = find.byType(SingleChildScrollView);
      await tester.drag(grid, const Offset(-500, 0));
      await tester.pumpAndSettle();
      final sunday = find.bySemanticsLabel(
        RegExp('Sunday.*December 6.*ada kegiatan'),
      );
      expect(sunday.hitTestable(), findsOneWidget);
      final node = tester.getSemantics(sunday);
      expect(
        node.getSemanticsData().flagsCollection.isSelected,
        Tristate.isTrue,
      );
      expect(node.rect.width, greaterThanOrEqualTo(48));
      expect(node.rect.height, greaterThanOrEqualTo(48));
      await tester.tap(sunday);
      expect(selected, [DateTime.utc(2026, 12, 6)]);
      expect(tester.takeException(), isNull);
    },
  );

  testWidgets('Kalender lebar menampilkan tujuh kolom sekaligus', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: EventCalendarGrid(
            selected: DateTime.utc(2026, 12, 6),
            eventDays: const {},
            onSelected: (_) {},
            onMonthChange: (_) {},
          ),
        ),
      ),
    );
    expect(find.byType(SingleChildScrollView), findsNothing);
    for (final label in ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']) {
      expect(find.text(label).hitTestable(), findsOneWidget);
    }
  });
}
