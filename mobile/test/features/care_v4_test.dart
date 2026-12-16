import 'dart:async';
import 'dart:io';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/widgets/care_v4.dart';
import 'package:unipath/features/reporting/application/report_providers.dart';
import 'package:unipath/features/reporting/data/report_repository.dart';
import 'package:unipath/features/reporting/domain/report_models.dart';
import 'package:unipath/features/reporting/presentation/reporting_screens.dart';
import 'package:unipath/features/lost_found/application/lost_found_providers.dart';
import 'package:unipath/features/lost_found/presentation/lost_found_screens.dart';

class _Reports implements ReportRepository {
  int calls = 0;
  final pending = Completer<CampusReport>();
  @override
  Future<CampusReport> createReport({
    required String title,
    required String description,
    required int categoryId,
    required String location,
    Uint8List? photoBytes,
    String? fileName,
    String? contentType,
  }) {
    expect(categoryId, 1);
    expect(location, 'Lantai dua');
    expect(title, 'Lampu rusak');
    expect(description, 'Lampu berkedip terus');
    calls++;
    return pending.future;
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

void main() {
  testWidgets(
    'Pratinjau privat membatasi dekode dan melepas cache saat diganti atau ditutup',
    (tester) async {
      final data = File('assets/branding/unipath-symbol.png').readAsBytesSync();
      Future<ImageProvider> showPhoto() async {
        await tester.pumpWidget(
          MaterialApp(
            home: CarePhoto(
              MemoryImage(Uint8List.fromList(data)),
              errorBuilder: (_, _, _) => const Text('Gagal'),
            ),
          ),
        );
        await tester.pump();
        final image =
            tester.widget<Image>(find.byType(Image)).image as ResizeImage;
        expect(image.width, 840);
        expect(image.height, 840);
        return image;
      }

      final first = await showPhoto();
      final key = await first.obtainKey(ImageConfiguration.empty);
      expect(imageCache.containsKey(key), isTrue);
      final second = await showPhoto();
      expect(imageCache.containsKey(key), isFalse);
      final secondKey = await second.obtainKey(ImageConfiguration.empty);
      expect(imageCache.containsKey(secondKey), isTrue);
      await tester.pumpWidget(const SizedBox.shrink());
      await tester.pump();
      expect(imageCache.containsKey(secondKey), isFalse);
    },
  );
  testWidgets('Validasi fasilitas dan cegah dua pengiriman bersamaan', (
    tester,
  ) async {
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(420, 1250);
    addTearDown(tester.view.reset);
    final repo = _Reports();
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          reportRepositoryProvider.overrideWithValue(repo),
          reportCategoriesProvider.overrideWith(
            (_) async => const [ReportCategoryOption(id: 1, name: 'Listrik')],
          ),
        ],
        child: MaterialApp(
          home: Builder(
            builder: (context) => TextButton(
              onPressed: () => Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const CreateReportScreen()),
              ),
              child: const Text('Buka'),
            ),
          ),
        ),
      ),
    );
    await tester.tap(find.text('Buka'));
    await tester.pumpAndSettle();
    final send = find.text('Kirim laporan');
    await tester.tap(send);
    await tester.pumpAndSettle();
    expect(find.text('Pilih kategori laporan.'), findsOneWidget);
    expect(repo.calls, 0);
    await tester.tap(
      find.byType(DropdownButtonFormField<ReportCategoryOption>),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Listrik').last);
    await tester.pumpAndSettle();
    for (final (i, value) in [
      'Lampu rusak',
      'Lantai dua',
      'Lampu berkedip terus',
    ].indexed) {
      await tester.enterText(find.byType(TextFormField).at(i), value);
    }
    await tester.tap(send);
    await tester.tap(send);
    await tester.pump();
    expect(repo.calls, 1);
    repo.pending.complete(
      CampusReport(
        id: '1',
        title: 'Lampu rusak',
        status: 'submitted',
        createdAt: DateTime(2026),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Buka'), findsOneWidget);
  });
  for (final size in const [Size(320, 480), Size(390, 844), Size(421, 937)]) {
    for (final brightness in Brightness.values) {
      testWidgets('V4 $size $brightness formulir dan riwayat', (tester) async {
        tester.view.devicePixelRatio = 1;
        tester.view.physicalSize = size;
        addTearDown(tester.view.reset);
        tester.platformDispatcher.platformBrightnessTestValue = brightness;
        addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
        for (final screen in const [
          MyReportsScreen(),
          CreateReportScreen(),
          LostFoundSubmitScreen(),
        ]) {
          await tester.pumpWidget(
            ProviderScope(
              overrides: [
                myReportsProvider.overrideWith(
                  (ref, page) async => ReportPage(
                    items: [
                      CampusReport(
                        id: '1',
                        title: 'Lampu koridor ' * 10,
                        status: 'submitted',
                        createdAt: DateTime(2026),
                      ),
                    ],
                    currentPage: 1,
                    lastPage: 1,
                  ),
                ),
                reportCategoriesProvider.overrideWith(
                  (_) async => const [
                    ReportCategoryOption(id: 1, name: 'Lampu'),
                  ],
                ),
                lostFoundCategoriesProvider.overrideWith(
                  (_) async => {'keys': 'Kunci'},
                ),
              ],
              child: MaterialApp(
                builder: (context, child) => MediaQuery(
                  data: MediaQuery.of(context).copyWith(
                    textScaler: TextScaler.linear(size.width == 320 ? 2 : 1),
                    padding: const EdgeInsets.only(bottom: 20),
                  ),
                  child: child!,
                ),
                home: screen,
              ),
            ),
          );
          await tester.pumpAndSettle();
          expect(find.byType(CarePage), findsOneWidget);
          expect(
            Theme.of(tester.element(find.byType(Scaffold))).brightness,
            brightness,
          );
          await tester.fling(
            find.byType(ListView).first,
            const Offset(0, -1800),
            2000,
          );
          await tester.pumpAndSettle();
          expect(tester.takeException(), isNull);
          await tester.pumpWidget(const SizedBox.shrink());
        }
      });
    }
  }
}
