import 'package:unipath/core/network/multipart_api.dart';

import 'dart:async';
import 'dart:typed_data';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/features/lost_found/application/lost_found_providers.dart';
import 'package:unipath/features/lost_found/data/lost_found_repository.dart';
import 'package:unipath/features/lost_found/domain/lost_found_models.dart';
import 'package:unipath/features/lost_found/presentation/lost_found_screens.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/widgets/campus_service_page.dart';

void main() {
  for (final brightness in Brightness.values) {
    testWidgets(
      'Pengiriman terkunci dan terbaca pada tema ${brightness.name}',
      (tester) async {
        tester.platformDispatcher.platformBrightnessTestValue = brightness;
        addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
        tester.view.devicePixelRatio = 1;
        tester.view.physicalSize = const Size(320, 640);
        addTearDown(tester.view.reset);
        tester.platformDispatcher.textScaleFactorTestValue = 2;
        addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
        var calls = 0;
        await tester.pumpWidget(
          MaterialApp(
            home: CampusServicePage(
              title: 'Laporan',
              body: ServiceSubmit(
                label: 'Kirim laporan',
                busy: true,
                onPressed: () => calls++,
              ),
            ),
          ),
        );
        final button = find.byType(FilledButton);
        expect(tester.widget<FilledButton>(button).onPressed, isNull);
        await tester.tap(button);
        await tester.tap(button);
        expect(calls, 0);
        expect(find.bySemanticsLabel('Sedang mengirim…'), findsOneWidget);
        final bg = tester
            .widget<FilledButton>(button)
            .style!
            .backgroundColor!
            .resolve({WidgetState.disabled})!
            .computeLuminance();
        final ink = tester
            .widget<Text>(find.text('Sedang mengirim…'))
            .style!
            .color!;
        final fg = ink.computeLuminance();
        expect(
          (fg > bg ? (fg + .05) / (bg + .05) : (bg + .05) / (fg + .05)),
          greaterThanOrEqualTo(4.5),
        );
        expect(
          tester
              .widget<CircularProgressIndicator>(
                find.byType(CircularProgressIndicator),
              )
              .color,
          ink,
        );
        expect(tester.takeException(), isNull);
      },
    );
  }

  for (final claim in [false, true]) {
    testWidgets(
      'Pengiriman ${claim ? 'klaim' : 'laporan barang'} terkunci dan dapat dicoba kembali',
      (tester) async {
        tester.view.devicePixelRatio = 1;
        tester.view.physicalSize = const Size(768, 1600);
        addTearDown(tester.view.reset);
        final repository = _PendingLostFound();
        await tester.pumpWidget(
          ProviderScope(
            overrides: [
              lostFoundCategoriesProvider.overrideWith(
                (_) async => {'keys': 'Kunci'},
              ),
              lostFoundRepositoryProvider.overrideWithValue(repository),
            ],
            child: MaterialApp(
              home: claim
                  ? const LostFoundClaimScreen(item: _item)
                  : const LostFoundSubmitScreen(),
            ),
          ),
        );
        await tester.pumpAndSettle();
        if (claim) {
          await tester.enterText(
            find.byType(TextFormField),
            'Gantungan khusus berwarna biru.',
          );
        } else {
          await tester.tap(find.byType(DropdownButtonFormField<String>));
          await tester.pumpAndSettle();
          await tester.tap(find.text('Kunci').last);
          await tester.pumpAndSettle();
          for (final (index, value) in [
            (0, 'Kunci uji'),
            (1, 'Ruang uji'),
            (2, 'Gantungan berwarna biru'),
          ]) {
            await tester.enterText(find.byType(TextFormField).at(index), value);
          }
        }
        final send = find.text(
          claim ? 'Kirim klaim untuk ditinjau' : 'Kirim untuk ditinjau',
        );
        if (send.evaluate().isEmpty) {
          await tester.scrollUntilVisible(
            send,
            220,
            scrollable: find.byType(Scrollable).first,
          );
        }
        await tester.ensureVisible(send);
        await tester.pumpAndSettle();
        final point = tester.getCenter(send);
        await tester.tapAt(point);
        await tester.tapAt(point);
        await tester.pump();
        await tester.tapAt(point);
        expect(repository.calls, 1);
        expect(find.bySemanticsLabel('Sedang mengirim…'), findsOneWidget);
        repository.pending.completeError(
          const ApiException(failure: ApiFailure.connection),
        );
        await tester.pumpAndSettle();
        expect(
          find.textContaining('Hasil pengiriman belum dapat dipastikan'),
          findsOneWidget,
        );
        expect(
          tester
              .widget<FilledButton>(
                find.ancestor(of: send, matching: find.byType(FilledButton)),
              )
              .onPressed,
          isNotNull,
        );
      },
    );
  }
}

const _item = LostFoundItem(
  id: 'fixture',
  type: 'found',
  typeLabel: 'Barang temuan',
  category: 'keys',
  categoryLabel: 'Kunci',
  title: 'Kunci uji',
  location: 'Ruang uji',
  incidentDate: null,
  createdAt: null,
);

class _PendingLostFound extends Fake implements LostFoundRepository {
  final pending = Completer<Never>();
  int calls = 0;

  @override
  Future<LostFoundItem> submitItem({
    required String type,
    required String category,
    required String title,
    required String description,
    required String location,
    required String incidentDate,
    List<UploadPart> photos = const [],
    Map<String, String> traits = const {},
    Uint8List? photo,
    String? fileName,
    String? contentType,
  }) {
    calls++;
    return pending.future;
  }

  @override
  Future<LostFoundClaim> submitClaim({
    required String itemId,
    required String evidenceDescription,
    Uint8List? photo,
    String? fileName,
    String? contentType,
  }) {
    calls++;
    return pending.future;
  }
}
