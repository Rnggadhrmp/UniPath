import 'dart:async';

import 'package:unipath/features/navigation/domain/navigation_models.dart'
    show NavigationBuilding;

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/core/network/json_api.dart';
import 'package:unipath/core/storage/token_storage.dart';
import 'package:unipath/features/classroom_finder/application/classroom_finder_providers.dart';
import 'package:unipath/features/classroom_finder/data/classroom_availability_repository.dart';
import 'package:unipath/features/classroom_finder/presentation/classroom_finder_screen.dart';
import 'package:unipath/features/reservations/reservation_repository.dart';
import 'package:unipath/features/reservations/reservation_screens.dart';

Future<void> choosePurpose(
  WidgetTester tester, [
  String label = 'Belajar kelompok',
]) async {
  final dropdown = find.byType(DropdownButton<String>);
  await reveal(tester, dropdown);
  await tester.tap(dropdown);
  await tester.pumpAndSettle();
  await tester.tap(find.text(label).last);
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('Room and date changes reset dependent selections', (
    tester,
  ) async {
    viewport(tester, width: 390);
    tester.view.physicalSize = const Size(390, 844);
    final api = SpacesApi()..twoRooms = true;
    await tester.pumpWidget(spacesFixture(api, testForm()));
    await tester.pumpAndSettle();
    await choosePurpose(tester);
    await tester.ensureVisible(find.text('SIM-42'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('SIM-42'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('SIM-43 · Studio'));
    await tester.pumpAndSettle();
    expect(find.text('Pilih tujuan'), findsOneWidget);
    expect(find.text('Maks. 6 orang'), findsOneWidget);
    await choosePurpose(tester, 'Pertemuan');
    await tester.ensureVisible(find.text('Mulai'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Mulai'));
    await tester.pumpAndSettle();
    Navigator.pop(
      tester.element(find.byType(TimePickerDialog)),
      const TimeOfDay(hour: 8, minute: 30),
    );
    await tester.pumpAndSettle();
    expect(find.text('08:30'), findsOneWidget);
    await tester.tap(find.byIcon(Icons.calendar_month_outlined));
    await tester.pumpAndSettle();
    Navigator.pop(
      tester.element(find.byType(DatePickerDialog)),
      fixtureDate.add(const Duration(days: 1)),
    );
    await tester.pumpAndSettle();
    expect(find.text('Pilih ruangan'), findsOneWidget);
    expect(find.text('Pertemuan'), findsNothing);
    expect(find.text('Kirim pengajuan'), findsNothing);
    expect(api.submissions, 0);
  });
  testWidgets('From history: no preselection, room and time are editable', (
    tester,
  ) async {
    viewport(tester, width: 421);
    tester.view.physicalSize = const Size(421, 937);
    await tester.pumpWidget(
      spacesFixture(SpacesApi(), const ReservationsScreen()),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Ajukan Reservasi'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Pilih ruangan'));
    await tester.pumpAndSettle();
    await tester.tap(find.textContaining('SIM-42 ·'));
    await tester.pumpAndSettle();
    expect(find.text('Pilih waktu'), findsNWidgets(2));
    expect(find.text('Pilih tujuan'), findsOneWidget);
  });
  for (final status in [409, 500]) {
    testWidgets('Participant boundaries and submission response $status', (
      tester,
    ) async {
      viewport(tester, width: 421);
      tester.view.physicalSize = const Size(421, 937);
      final api = SpacesApi()..submitStatus = status;
      await tester.pumpWidget(spacesFixture(api, testForm()));
      await tester.pumpAndSettle();
      await choosePurpose(tester);
      final input = find.byType(TextField);
      final plus = find.byTooltip('Tambah peserta'),
          minus = find.byTooltip('Kurangi peserta');
      await reveal(tester, plus);
      expect(tester.getSize(plus).shortestSide, greaterThanOrEqualTo(48));
      await tester.tap(plus);
      await tester.pumpAndSettle();
      expect(tester.widget<TextField>(input).controller!.text, '1');
      expect(
        tester
            .widget<IconButton>(find.widgetWithIcon(IconButton, Icons.remove))
            .onPressed,
        isNull,
      );
      expect(tester.getSize(minus).shortestSide, greaterThanOrEqualTo(48));
      await tester.enterText(input, '23');
      await tester.pumpAndSettle();
      await tester.tap(plus);
      await tester.pumpAndSettle();
      expect(tester.widget<TextField>(input).controller!.text, '24');
      expect(
        tester
            .widget<IconButton>(find.widgetWithIcon(IconButton, Icons.add))
            .onPressed,
        isNull,
      );
      final action = find.widgetWithText(FilledButton, 'Kirim pengajuan');
      await reveal(tester, action);
      expect(tester.getSize(action).height, 56);
      await tapScrolled(tester, 'Kirim pengajuan');
      expect(api.submissions, 1);
      expect(
        api.lastPayload!['request_id'],
        matches(RegExp(r'^[a-f0-9]{32}$')),
      );
      expect(api.lastPayload!['participant_count'], 24);
      expect(api.lastPayload!['purpose'], 'study_group');
      await reveal(tester, action);
      await tester.pumpAndSettle();
      expect(
        tester.widget<FilledButton>(action).onPressed,
        status == 409 ? isNotNull : isNull,
      );
      expect(
        find.textContaining(
          status == 409 ? 'Status sudah berubah' : 'belum dapat dipastikan',
        ),
        findsOneWidget,
      );
    });
  }
  testWidgets('Reservation at 320 x 568, 200% text and reduced motion', (
    tester,
  ) async {
    viewport(tester, width: 320, scale: 2);
    tester.view.physicalSize = const Size(320, 568);
    tester.platformDispatcher.accessibilityFeaturesTestValue =
        const FakeAccessibilityFeatures(disableAnimations: true);
    addTearDown(tester.platformDispatcher.clearAccessibilityFeaturesTestValue);
    await tester.pumpWidget(spacesFixture(SpacesApi(), testForm()));
    await tester.pumpAndSettle();
    await reveal(tester, find.byTooltip('Tambah peserta'));
    await reveal(tester, find.text('Kirim pengajuan'));
    expect(find.byType(TweenAnimationBuilder<double>), findsNothing);
    expect(tester.takeException(), isNull);
  });

  for (final size in [
    const Size(390, 844),
    const Size(421, 937),
    const Size(320, 568),
  ]) {
    testWidgets('Kapasitas opsional, batas dan minim gerak $size', (
      tester,
    ) async {
      viewport(tester, width: size.width, scale: size.width == 320 ? 2 : 1);
      tester.view.physicalSize = size;
      tester.binding.platformDispatcher.accessibilityFeaturesTestValue =
          const FakeAccessibilityFeatures(disableAnimations: true);
      addTearDown(
        tester.binding.platformDispatcher.clearAccessibilityFeaturesTestValue,
      );
      await tester.pumpWidget(
        spacesFixture(SpacesApi(), const ClassroomFinderScreen()),
      );
      await tester.pumpAndSettle();
      final input = find.byType(TextField);
      final plus = find.byTooltip('Tambah kapasitas');
      final minus = find.byTooltip('Kurangi kapasitas');
      await reveal(tester, plus);
      final controller = tester.widget<TextField>(input).controller!;
      expect(controller.text, isEmpty);
      for (final control in [plus, minus]) {
        expect(tester.getSize(control).shortestSide, greaterThanOrEqualTo(48));
      }
      await tester.tap(plus);
      await tester.pumpAndSettle();
      expect(controller.text, '1');
      await tester.tap(minus);
      await tester.pumpAndSettle();
      expect(controller.text, isEmpty);
      await tester.enterText(input, '65534');
      await tester.pumpAndSettle();
      await tester.ensureVisible(plus);
      await tester.pumpAndSettle();
      await tester.tap(plus);
      await tester.pumpAndSettle();
      expect(controller.text, '65535');
      expect(
        tester
            .widget<IconButton>(find.widgetWithIcon(IconButton, Icons.add))
            .onPressed,
        isNull,
      );
      await tester.enterText(input, '');
      await tester.pump();
      expect(controller.text, isEmpty);
      await reveal(tester, find.text('Cari ruang kelas'));
      expect(
        find.descendant(
          of: find.byType(IgnorePointer),
          matching: find.byType(TweenAnimationBuilder<double>),
        ),
        findsNothing,
      );
      expect(tester.takeException(), isNull);
    });
  }

  for (final entry in statuses.entries) {
    testWidgets('Detail V4: ${entry.key}, no permission to cancel', (
      tester,
    ) async {
      viewport(tester, width: 390);
      final api = SpacesApi()
        ..canCancel = false
        ..currentStatus = entry.key;
      await tester.pumpWidget(
        spacesFixture(api, const ReservationDetailScreen(id: '7')),
      );
      await tester.pumpAndSettle();
      expect(find.text(entry.value), findsWidgets);
      expect(find.text('Riwayat keputusan'), findsOneWidget);
      expect(find.text('Batalkan pengajuan'), findsNothing);
      expect(tester.takeException(), isNull);
    });
  }
  testWidgets(
    'Finder V4 validates upper capacity and sends selected building',
    (tester) async {
      viewport(tester, width: 421);
      final api = SpacesApi();
      await tester.pumpWidget(
        spacesFixture(api, const ClassroomFinderScreen()),
      );
      await tester.pumpAndSettle();
      await chooseTime(
        tester,
        'Mulai (WIB)',
        const TimeOfDay(hour: 9, minute: 0),
      );
      await chooseTime(
        tester,
        'Selesai (WIB)',
        const TimeOfDay(hour: 10, minute: 0),
      );
      final input = find.byType(TextField);
      await tester.enterText(input, '65536');
      await tapScrolled(tester, 'Cari ruang kelas');
      expect(
        find.text('Masukkan kapasitas antara 1 dan 65.535.'),
        findsOneWidget,
      );
      expect(api.searches, isEmpty);
      await tester.enterText(input, '20');
      await tester.ensureVisible(find.byType(DropdownButton<String>));
      await tester.tap(find.byType(DropdownButton<String>));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Gedung A').last);
      await tester.pumpAndSettle();
      await tapScrolled(tester, 'Cari ruang kelas');
      expect(api.searches.single.queryParameters['building_id'], '9');
      expect(api.searches.single.queryParameters['min_capacity'], '20');
    },
  );

  for (final width in [320.0, 360.0, 390.0, 412.0, 768.0]) {
    for (final scale in [1.0, 1.5, 2.0]) {
      testWidgets('Smart Spaces fits $width dp with text scale $scale', (
        tester,
      ) async {
        viewport(tester, width: width, scale: scale);
        final api = SpacesApi();
        final finder = const ClassroomFinderScreen();
        await tester.pumpWidget(spacesFixture(api, finder));
        await tester.pumpAndSettle();
        final search = find.text('Cari ruang kelas');
        await reveal(tester, search);
        expect(Theme.of(tester.element(search)).brightness, Brightness.dark);
        await tester.tap(search);
        await tester.pumpAndSettle();
        expect(find.text('Pilih waktu mulai.'), findsOneWidget);
        expect(api.searches, isEmpty);
        expect(tester.takeException(), isNull);

        await tester.pumpWidget(const SizedBox());
        await tester.pumpWidget(spacesFixture(api, testForm()));
        await tester.pumpAndSettle();
        final submit = find.text('Kirim pengajuan');
        await reveal(tester, submit);
        expect(submit.hitTestable(), findsOneWidget);
        expect(
          tester
              .getSize(find.widgetWithText(FilledButton, 'Kirim pengajuan'))
              .height,
          greaterThanOrEqualTo(48),
        );
        expect(tester.takeException(), isNull);
      });
    }
  }

  for (final brightness in Brightness.values) {
    for (final width in [320.0, 390.0, 768.0]) {
      testWidgets(
        'pending search is readable and locked at $width dp in ${brightness.name}',
        (tester) async {
          viewport(tester, width: width, scale: 2);
          tester.platformDispatcher.platformBrightnessTestValue = brightness;
          final semantics = tester.ensureSemantics();
          try {
            final api = SpacesApi();
            final pending = Completer<Payload>();
            api.pendingAvailability = pending.future;
            await tester.pumpWidget(
              spacesFixture(api, const ClassroomFinderScreen()),
            );
            await tester.pumpAndSettle();

            await chooseTime(
              tester,
              'Mulai (WIB)',
              const TimeOfDay(hour: 9, minute: 0),
              delta: 180,
            );
            await chooseTime(
              tester,
              'Selesai (WIB)',
              const TimeOfDay(hour: 10, minute: 0),
              delta: 180,
            );
            final search = find.widgetWithText(
              FilledButton,
              'Cari ruang kelas',
            );
            await reveal(tester, search);
            final originalSize = tester.getSize(search);
            await tester.tap(search);
            await tester.pump();
            await tester.pump(const Duration(milliseconds: 250));
            final loading = find.widgetWithText(FilledButton, 'Mencari…');
            final button = tester.widget<FilledButton>(loading);
            final background = button.style!.backgroundColor!.resolve({
              WidgetState.disabled,
            })!;
            final ink = tester
                .widget<Text>(find.text('Mencari…'))
                .style!
                .color!;
            final progress = tester.widget<CircularProgressIndicator>(
              find.descendant(
                of: loading,
                matching: find.byType(CircularProgressIndicator),
              ),
            );
            expect(_contrast(ink, background), greaterThanOrEqualTo(4.5));
            expect(
              _contrast(progress.color!, background),
              greaterThanOrEqualTo(3),
            );
            expect(tester.getSize(loading), originalSize);
            expect(originalSize.height, greaterThanOrEqualTo(48));
            expect(button.onPressed, isNull);
            expect(
              find.bySemanticsLabel('Pencarian ruang sedang berlangsung'),
              findsOneWidget,
            );
            await tester.tap(loading);
            await tester.tap(loading);
            await tester.pump();
            expect(api.searches, hasLength(1));

            pending.completeError(
              const ApiException(failure: ApiFailure.connection),
            );
            await tester.pumpAndSettle();
            expect(
              find.bySemanticsLabel('Pencarian ruang sedang berlangsung'),
              findsNothing,
            );
            api.pendingAvailability = null;
            api.hasCandidates = false;
            await tapScrolled(tester, 'Coba lagi');
            expect(api.searches, hasLength(2));
            expect(
              find.text('Tidak ada kandidat pada interval ini.'),
              findsOneWidget,
            );
            expect(tester.takeException(), isNull);
          } finally {
            semantics.dispose();
          }
        },
      );
    }
  }

  testWidgets(
    'finder preserves WIB interval and separates results from coverage and connection failures',
    (tester) async {
      viewport(tester);
      final api = SpacesApi();
      await tester.pumpWidget(
        spacesFixture(api, const ClassroomFinderScreen()),
      );
      await tester.pumpAndSettle();
      await tester.tap(
        find
            .ancestor(
              of: find.text('Tanggal (WIB)'),
              matching: find.byType(InkWell),
            )
            .first,
      );
      await tester.pumpAndSettle();
      final calendar = find.byType(DatePickerDialog);
      expect(Theme.of(tester.element(calendar)).brightness, Brightness.dark);
      Navigator.pop(tester.element(calendar), fixtureDate);
      await tester.pumpAndSettle();
      await chooseTime(
        tester,
        'Mulai (WIB)',
        const TimeOfDay(hour: 9, minute: 0),
      );
      await chooseTime(
        tester,
        'Selesai (WIB)',
        const TimeOfDay(hour: 8, minute: 0),
      );
      await tapScrolled(tester, 'Cari ruang kelas');
      expect(
        find.text('Waktu selesai harus setelah waktu mulai.'),
        findsOneWidget,
      );
      expect(api.searches, isEmpty);
      await chooseTime(
        tester,
        'Selesai (WIB)',
        const TimeOfDay(hour: 10, minute: 0),
      );
      final pending = Completer<Payload>();
      api.pendingAvailability = pending.future;
      final search = find.text('Cari ruang kelas');
      await reveal(tester, search);
      await tester.tap(search);
      await tester.pump();
      expect(find.text('Mencari…'), findsOneWidget);
      pending.complete(availability());
      await tester.pumpAndSettle();
      await reveal(tester, find.text('Periksa pilihan reservasi'));
      expect(find.text('Kapasitas 24 orang'), findsOneWidget);
      expect(api.searches.single.queryParameters['timezone'], 'Asia/Jakarta');
      expect(api.searches.single.queryParameters['start_time'], '09:00');
      await tapScrolled(tester, 'Periksa pilihan reservasi');
      expect(find.byType(ReservationForm), findsOneWidget);
      expect(find.bySemanticsLabel('Waktu mulai · 09:00 WIB'), findsOneWidget);
      expect(find.text('09:00'), findsOneWidget);
      expect(find.text('10:00'), findsOneWidget);
      Navigator.pop(tester.element(find.byType(ReservationForm)));
      await tester.pumpAndSettle();

      api.pendingAvailability = null;
      api.coverage = 0;
      await tapScrolled(tester, 'Cari ruang kelas', delta: -180);
      expect(
        find.textContaining('Data jadwal untuk periode ini'),
        findsOneWidget,
      );
      api.coverage = 1;
      api.hasCandidates = false;
      await tapScrolled(tester, 'Cari ruang kelas', delta: -180);
      expect(
        find.text('Tidak ada kandidat pada interval ini.'),
        findsOneWidget,
      );
      api.offline = true;
      await tapScrolled(tester, 'Cari ruang kelas', delta: -180);
      expect(find.textContaining('Periksa jaringan Anda.'), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );

  testWidgets(
    'history renders unavailable location and cancellation follows the API flag',
    (tester) async {
      viewport(tester);
      final api = SpacesApi();
      await tester.pumpWidget(spacesFixture(api, const ReservationsScreen()));
      await tester.pumpAndSettle();
      await tapScrolled(tester, 'Ruang tidak tersedia');
      expect(find.text('Diajukan'), findsWidgets);
      await tapScrolled(tester, 'Batalkan pengajuan');
      final dialog = find.byType(AlertDialog);
      expect(Theme.of(tester.element(dialog)).brightness, Brightness.dark);
      await tester.tap(
        find.descendant(of: dialog, matching: find.text('Kembali')),
      );
      await tester.pumpAndSettle();
      expect(api.cancellations, 0);
      await tapScrolled(tester, 'Batalkan pengajuan');
      await tester.tap(
        find.descendant(of: dialog, matching: find.text('Batalkan pengajuan')),
      );
      await tester.pumpAndSettle();
      expect(api.cancellations, 1);
      expect(find.text('Dibatalkan'), findsWidgets);
      expect(find.text('Batalkan pengajuan'), findsNothing);
    },
  );

  testWidgets('uncertain submit outcome does not permit a second submission', (
    tester,
  ) async {
    viewport(tester);
    final api = SpacesApi()..failSubmit = true;
    await tester.pumpWidget(spacesFixture(api, testForm()));
    await tester.pumpAndSettle();
    await tapScrolled(tester, 'Kirim pengajuan');
    expect(find.text('Jumlah peserta harus antara 1 dan 24.'), findsOneWidget);
    final count = find.byType(TextField);
    await tester.ensureVisible(count);
    await tester.enterText(count, '4');
    final purpose = find.byType(DropdownButton<String>).last;
    await tester.ensureVisible(purpose);
    await tester.tap(purpose);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Belajar kelompok').last);
    await tester.pumpAndSettle();
    await tapScrolled(tester, 'Kirim pengajuan');
    expect(api.submissions, 1);
    expect(
      find.textContaining('Hasil pengajuan belum dapat dipastikan'),
      findsOneWidget,
    );
    expect(
      tester
          .widget<FilledButton>(
            find.widgetWithText(FilledButton, 'Kirim pengajuan'),
          )
          .onPressed,
      isNull,
    );
    expect(api.lastPayload?['participant_count'], 4);
    expect(api.lastPayload?['request_id'], matches(RegExp(r'^[0-9a-f]{32}$')));
  });
  for (final brightness in Brightness.values) {
    testWidgets(
      'Pending reservation submission remains readable and locked in ${brightness.name}',
      (tester) async {
        viewport(tester, width: 320, scale: 2);
        tester.platformDispatcher.platformBrightnessTestValue = brightness;
        final pending = Completer<Payload>();
        final api = SpacesApi()..pendingSubmit = pending.future;
        bool? saved;
        await tester.pumpWidget(
          spacesFixture(
            api,
            Builder(
              builder: (context) => Scaffold(
                body: TextButton(
                  onPressed: () async {
                    saved = await Navigator.of(
                      context,
                    ).push<bool>(MaterialPageRoute(builder: (_) => testForm()));
                  },
                  child: const Text('Buka formulir'),
                ),
              ),
            ),
          ),
        );
        await tester.tap(find.text('Buka formulir'));
        await tester.pumpAndSettle();
        final count = find.byType(TextField);
        await reveal(tester, count);
        await tester.enterText(count, '4');
        final purpose = find.byType(DropdownButton<String>).last;
        await tester.ensureVisible(purpose);
        await tester.pumpAndSettle();
        await reveal(tester, purpose);
        await tester.tap(purpose);
        await tester.pumpAndSettle();
        await tester.tap(find.text('Belajar kelompok').last);
        await tester.pumpAndSettle();
        final action = find.widgetWithText(FilledButton, 'Kirim pengajuan');
        await reveal(tester, action);
        final size = tester.getSize(action);
        final position = tester.getCenter(action);
        await tester.tapAt(position);
        await tester.pump();
        await tester.tapAt(position);
        await _expectPendingReservation(
          tester,
          'Mengirim pengajuan…',
          FilledButton,
          size,
        );
        expect(api.submissions, 1);
        pending.complete({'data': api.reservation});
        await tester.pumpAndSettle();
        expect(saved, isTrue);
        expect(find.byType(ReservationForm), findsNothing);
      },
    );
    testWidgets(
      'Pending cancellation is locked and can be retried in ${brightness.name}',
      (tester) async {
        viewport(tester, width: 320, scale: 2);
        tester.platformDispatcher.platformBrightnessTestValue = brightness;
        final pending = Completer<Payload>();
        final api = SpacesApi()..pendingCancel = pending.future;
        await tester.pumpWidget(spacesFixture(api, const ReservationsScreen()));
        await tester.pumpAndSettle();
        await tapScrolled(tester, 'Ruang tidak tersedia');
        final action = find.widgetWithText(
          OutlinedButton,
          'Batalkan pengajuan',
        );
        await reveal(tester, action);
        final size = tester.getSize(action);
        await tapScrolled(tester, 'Batalkan pengajuan');
        final dialog = find.byType(AlertDialog);
        await tester.tap(
          find.descendant(
            of: dialog,
            matching: find.text('Batalkan pengajuan'),
          ),
        );
        await tester.pump();
        await tester.pump(const Duration(milliseconds: 400));
        await _expectPendingReservation(
          tester,
          'Membatalkan pengajuan…',
          OutlinedButton,
          size,
        );
        final busyAction = find.widgetWithText(
          OutlinedButton,
          'Membatalkan pengajuan…',
        );
        await tester.tap(busyAction);
        expect(api.cancellations, 1);
        pending.completeError(
          const ApiException(failure: ApiFailure.connection),
        );
        await tester.pumpAndSettle();
        expect(find.text('Batalkan pengajuan'), findsOneWidget);
        api.pendingCancel = null;
        await tapScrolled(tester, 'Batalkan pengajuan');
        await tester.tap(
          find.descendant(
            of: dialog,
            matching: find.text('Batalkan pengajuan'),
          ),
        );
        await tester.pumpAndSettle();
        expect(api.cancellations, 2);
      },
    );
  }
}

Future<void> _expectPendingReservation(
  WidgetTester tester,
  String label,
  Type buttonType,
  Size size,
) async {
  final button = find.widgetWithText(buttonType, label);
  expect(tester.getSize(button), size);
  final widget = tester.widget<ButtonStyleButton>(button);
  expect(widget.onPressed, isNull);
  final background = widget.style!.backgroundColor!.resolve({
    WidgetState.disabled,
  })!;
  final text = tester.widget<Text>(find.text(label));
  expect(_contrast(text.style!.color!, background), greaterThanOrEqualTo(4.5));
  final progress = tester.widget<CircularProgressIndicator>(
    find.descendant(
      of: button,
      matching: find.byType(CircularProgressIndicator),
    ),
  );
  expect(_contrast(progress.color!, background), greaterThanOrEqualTo(3));
  expect(find.bySemanticsLabel(label), findsOneWidget);
  expect(tester.takeException(), isNull);
}

double _contrast(Color foreground, Color background) {
  final first = foreground.computeLuminance();
  final second = background.computeLuminance();
  return first > second
      ? (first + .05) / (second + .05)
      : (second + .05) / (first + .05);
}

final fixtureDate = DateTime.now().toUtc().add(const Duration(days: 2));
const roomName = 'Ruang Simulasi dengan Nama Panjang untuk Pengujian';

ReservationForm testForm() => ReservationForm(
  initialRoom: '42',
  initialDate: fixtureDate,
  initialStart: '09:00',
  initialEnd: '10:00',
);

void viewport(WidgetTester tester, {double width = 412, double scale = 1}) {
  tester.view.physicalSize = Size(width, 780);
  tester.view.devicePixelRatio = 1;
  tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
  tester.platformDispatcher.textScaleFactorTestValue = scale;
  addTearDown(tester.view.resetPhysicalSize);
  addTearDown(tester.view.resetDevicePixelRatio);
  addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
  addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
}

Future<void> reveal(
  WidgetTester tester,
  Finder target, {
  double delta = 180,
}) async {
  await tester.dragUntilVisible(
    target.hitTestable(),
    find.byType(Scrollable).first,
    Offset(0, -delta),
  );
  await tester.pump();
}

Future<void> tapScrolled(
  WidgetTester tester,
  String label, {
  double delta = 180,
}) async {
  final target = find.text(label);
  await reveal(tester, target, delta: delta);
  await tester.tap(target);
  await tester.pumpAndSettle();
}

Future<void> chooseTime(
  WidgetTester tester,
  String label,
  TimeOfDay time, {
  double delta = -180,
}) async {
  final field = find
      .ancestor(of: find.text(label), matching: find.byType(InkWell))
      .first;
  await reveal(tester, field, delta: delta);
  await tester.tap(field);
  await tester.pumpAndSettle();
  final picker = find.byType(TimePickerDialog);
  expect(
    Theme.of(tester.element(picker)).brightness,
    tester.platformDispatcher.platformBrightness,
  );
  Navigator.pop(tester.element(picker), time);
  await tester.pumpAndSettle();
}

Widget spacesFixture(SpacesApi api, Widget home) => ProviderScope(
  overrides: [
    classroomBuildingsProvider.overrideWith(
      (ref) async => [
        const NavigationBuilding(
          id: '9',
          code: 'A',
          name: 'Gedung A',
          latitude: 0,
          longitude: 0,
          graphVersion: 1,
          isSimulation: true,
        ),
      ],
    ),
    classroomAvailabilityRepositoryProvider.overrideWithValue(
      ClassroomAvailabilityRepository(api: api, tokenStorage: FixtureToken()),
    ),
    reservationRepo.overrideWithValue(
      ReservationRepository(api, FixtureToken()),
    ),
  ],
  child: MaterialApp(debugShowCheckedModeBanner: false, home: home),
);

Payload availability({int coverage = 1, bool hasCandidates = true}) => {
  'data': [
    if (coverage > 0 && hasCandidates)
      {
        'id': '42',
        'name': roomName,
        'code': 'SIM-42',
        'building': 'Gedung Simulasi',
        'floor': 'Lantai 2',
        'status': 'Tidak ada bentrok tercatat',
      },
  ],
  'message': 'Tidak ada kandidat pada interval ini.',
  'timezone': 'Asia/Jakarta',
  'coverage': {
    'eligible': 1,
    'with_schedule': coverage,
    'completeness_verified': false,
  },
};

class SpacesApi implements JsonApi {
  Future<Payload>? pendingAvailability;
  Future<Payload>? pendingSubmit, pendingCancel;
  bool offline = false,
      hasCandidates = true,
      failSubmit = false,
      canCancel = true;
  int coverage = 1, cancellations = 0, submissions = 0;
  bool cancelled = false;
  String currentStatus = 'pending';
  bool twoRooms = false;
  int? submitStatus;
  final searches = <Uri>[];
  Map<String, Object?>? lastPayload;

  Payload get reservation => {
    'id': '7',
    'room': null,
    'building': null,
    'status': cancelled ? 'cancelled' : currentStatus,
    'purpose': 'study_group',
    'starts_at': '2027-02-12T09:00:00+07:00',
    'ends_at': '2027-02-12T10:00:00+07:00',
    'participant_count': 4,
    'can_cancel': canCancel && !cancelled,
    'history': [
      {'status': 'pending', 'created_at': '2027-02-11T09:00:00+07:00'},
    ],
  };

  @override
  Future<Payload> request({
    required String method,
    required String path,
    String? bearerToken,
    Map<String, Object?>? body,
  }) async {
    expect(bearerToken, 'synthetic');
    final uri = Uri.parse(path);
    if (uri.path == '/rooms/availability') {
      searches.add(uri);
      if (offline) throw const ApiException(failure: ApiFailure.connection);
      return pendingAvailability ??
          availability(coverage: coverage, hasCandidates: hasCandidates);
    }
    if (uri.path == '/reservations/rooms') {
      return {
        'data': [
          {
            'id': '42',
            'name': roomName,
            'code': 'SIM-42',
            'building': 'Gedung Simulasi',
            'capacity': 24,
            'hours': {'open': '08:00', 'close': '17:00'},
            'purposes': {'study_group': 'Belajar kelompok'},
          },
          if (twoRooms)
            {
              'id': '43',
              'code': 'SIM-43',
              'name': 'Studio',
              'building': 'Gedung B',
              'capacity': 6,
              'hours': {'open': '08:00', 'close': '17:00'},
              'purposes': {'meeting': 'Pertemuan'},
            },
        ],
      };
    }
    if (method == 'POST' && uri.path == '/reservations') {
      submissions++;
      lastPayload = body;
      if (submitStatus case final status?) {
        throw ApiException(failure: ApiFailure.server, statusCode: status);
      }
      if (pendingSubmit case final pending?) return pending;
      if (failSubmit) throw const ApiException(failure: ApiFailure.connection);
    }
    if (method == 'PATCH' && uri.path == '/reservations/7/cancel') {
      cancellations++;
      if (pendingCancel case final pending?) return pending;
      cancelled = true;
    }
    if (method == 'GET' && uri.path == '/reservations') {
      return {
        'data': [reservation],
        'meta': {'last_page': 2},
      };
    }
    return {'data': reservation};
  }
}

class FixtureToken implements TokenStorage {
  @override
  Future<String?> readToken() async => 'synthetic';
  @override
  Future<void> writeToken(String token) async {}
  @override
  Future<void> deleteToken() async {}
}
