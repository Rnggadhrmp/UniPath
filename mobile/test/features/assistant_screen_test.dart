import 'dart:async';
import 'dart:io';
import 'dart:ui' as ui;

import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/core/network/api_providers.dart';
import 'package:unipath/core/network/json_api.dart';
import 'package:unipath/core/storage/token_storage.dart';
import 'package:unipath/core/theme/app_theme.dart';
import 'package:unipath/core/widgets/unipath_bottom_pill.dart';
import 'package:unipath/features/assistant/assistant_screen.dart';
import 'package:unipath/features/auth/application/auth_controller.dart';
import 'package:unipath/features/auth/application/auth_state.dart';
import 'package:unipath/features/auth/domain/auth_user.dart';

void main() {
  final captures = Platform.environment['UNIPATH_ASSISTANT_VISUAL_DIR'];
  if (captures != null) {
    setUpAll(() async {
      await (FontLoader(
        'Plus Jakarta Sans',
      )..addFont(rootBundle.load('assets/fonts/jakarta.ttf'))).load();
      final sdk = Platform.environment['FLUTTER_ROOT'];
      if (sdk != null) {
        final font = File(
          '$sdk/bin/cache/artifacts/material_fonts/MaterialIcons-Regular.otf',
        );
        if (await font.exists()) {
          await (FontLoader(
            'MaterialIcons',
          )..addFont(font.readAsBytes().then(ByteData.sublistView))).load();
        }
      }
    });
    for (final brightness in Brightness.values) {
      testWidgets('capture assistant ${brightness.name}', (tester) async {
        final restoreShadows = debugDisableShadows;
        debugDisableShadows = false;
        try {
          tester.view.devicePixelRatio = 1;
          tester.view.physicalSize = const Size(390, 844);
          tester.platformDispatcher.platformBrightnessTestValue = brightness;
          addTearDown(tester.view.resetPhysicalSize);
          addTearDown(tester.view.resetDevicePixelRatio);
          addTearDown(tester.view.resetViewInsets);
          addTearDown(
            tester.platformDispatcher.clearPlatformBrightnessTestValue,
          );
          final api = _Api();
          await _open(tester, api, withPill: true);
          await tester.pumpAndSettle();
          final emblem = find.byKey(const ValueKey('assistant-emblem'));
          await tester.runAsync(() async {
            await precacheImage(
              const AssetImage('assets/branding/unipath-symbol.png'),
              tester.element(emblem),
              onError: (error, _) =>
                  throw StateError('Aset emblem gagal: $error'),
            );
          });
          await tester.pumpAndSettle();
          expect(
            find.descendant(of: emblem, matching: find.byType(RawImage)),
            findsOneWidget,
          );
          expect(
            tester.getSize(find.byKey(const ValueKey('assistant-header'))),
            const Size(350, 48),
          );
          final composer = tester.getSize(
            find.byKey(const ValueKey('assistant-composer')),
          );
          expect(composer.width, 350);
          expect(composer.height, inInclusiveRange(48, 56));
          await _capture(tester, captures, '${brightness.name}-welcome');
          await tester.enterText(
            find.byType(TextField),
            'Cari agenda 2026-12-18',
          );
          tester.view.viewInsets = const FakeViewPadding(bottom: 280);
          await tester.pumpAndSettle();
          await _capture(tester, captures, '${brightness.name}-ime-inset');
          tester.view.resetViewInsets();
          await tester.pumpAndSettle();
          await tester.tap(find.byTooltip('Kirim pertanyaan'));
          await tester.pump();
          api.reply.complete({
            'success': true,
            'data': {
              'message': 'Pencarian kampus selesai.',
              'items': [
                {
                  'title': 'Agenda Sintetis G2',
                  'label': 'Agenda',
                  'detail': '18/12/2026 10:00–11:00 WIB · Ruang Uji',
                },
              ],
              'source': 'local',
            },
          });
          await tester.pumpAndSettle();
          await _capture(tester, captures, '${brightness.name}-result');
          api.reply = Completer();
          await tester.enterText(find.byType(TextField), 'Di mana gedung itu?');
          await tester.pump();
          await tester.tap(find.byTooltip('Kirim pertanyaan'));
          await tester.pump();
          api.reply.complete({
            'success': true,
            'data': {
              'message':
                  'Pertanyaan ini perlu ditafsirkan oleh penyedia eksternal.',
              'pending': {'token': 'synthetic-permit', 'provider': 'gemini'},
            },
          });
          await tester.pumpAndSettle();
          await _capture(tester, captures, '${brightness.name}-consent');
          expect(api.calls, ['POST assistant/ask', 'POST assistant/ask']);
          expect(tester.takeException(), isNull);
        } finally {
          debugDisableShadows = restoreShadows;
        }
      });
    }
  }
  testWidgets('suggestions prefill a supported question without sending', (
    tester,
  ) async {
    final api = _Api();
    await _open(tester, api);
    expect(find.text('Cari ruang kosong'), findsOneWidget);
    await tester.tap(find.text('Ada agenda besok?'));
    await tester.pumpAndSettle();
    final field = tester.widget<TextField>(find.byType(TextField));
    expect(field.controller?.text, 'Cari agenda besok');
    expect(field.focusNode?.hasFocus, isTrue);
    expect(api.calls, isEmpty);
  });

  testWidgets('the same structured result is equally compact in both themes', (
    tester,
  ) async {
    tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
    addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
    final api = _Api();
    await _open(tester, api);
    await tester.enterText(find.byType(TextField), 'Cari agenda besok');
    await tester.pump();
    await tester.tap(find.byTooltip('Kirim pertanyaan'));
    await tester.pump();
    api.reply.complete({
      'success': true,
      'data': {
        'message': 'Pencarian kampus selesai.',
        'items': [
          {
            'title': 'Agenda sintetis',
            'label': 'Agenda',
            'detail': '18 Desember',
          },
        ],
      },
    });
    await tester.pumpAndSettle();
    final result = find.byKey(const ValueKey('assistant-result-card'));
    final darkHeight = tester.getSize(result).height;
    expect(darkHeight, lessThan(222));
    tester.platformDispatcher.platformBrightnessTestValue = Brightness.light;
    await tester.pumpAndSettle();
    expect(tester.getSize(result).height, darkHeight);
  });

  testWidgets('short viewport keeps composer visible at 200 percent', (
    tester,
  ) async {
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(320, 480);
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetViewInsets);
    final api = _Api();
    await _open(tester, api, textScale: 2, withPill: true);
    final header = find.byKey(const ValueKey('assistant-header'));
    expect(tester.getSize(header), const Size(280, 48));
    final welcome = find.byKey(const ValueKey('assistant-welcome'));
    expect(tester.getSize(welcome).width, 280);
    expect(tester.getSize(welcome).height, greaterThanOrEqualTo(132));
    await tester.enterText(
      find.byType(TextField),
      List.filled(18, 'Cari agenda berikut').join(' '),
    );
    tester.view.viewInsets = const FakeViewPadding(bottom: 250);
    await tester.pumpAndSettle();
    final composer = find.byKey(const ValueKey('assistant-composer'));
    expect(tester.getBottomRight(composer).dy, lessThanOrEqualTo(230));
    expect(find.byType(UniPathBottomPill), findsNothing);
    tester.view.resetViewInsets();
    await tester.enterText(find.byType(TextField), 'Di mana gedung itu?');
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('Kirim pertanyaan'));
    await tester.pump();
    api.reply.complete({
      'success': true,
      'data': {
        'message': 'Pertanyaan ini perlu ditafsirkan oleh penyedia eksternal.',
        'pending': {'token': 'synthetic-permit', 'provider': 'gemini'},
      },
    });
    await tester.pumpAndSettle();
    expect(find.text('Setujui dan kirim').hitTestable(), findsOneWidget);
    expect(find.text('Batalkan pengiriman').hitTestable(), findsOneWidget);
    expect(api.calls, ['POST assistant/ask']);
    expect(tester.takeException(), isNull);
  });
  testWidgets('preserves draft on failure and retries only on tap', (
    tester,
  ) async {
    final api = _Api();
    await _open(tester, api);
    await tester.enterText(find.byType(TextField), 'Cari agenda 2026-12-18');
    await tester.pump();
    await tester.tap(find.byTooltip('Kirim pertanyaan'));
    await tester.pump();
    expect(find.text('Sedang memproses pertanyaan…'), findsOneWidget);
    expect(api.calls, ['POST assistant/ask']);
    api.reply.completeError(const ApiException(failure: ApiFailure.connection));
    await tester.pumpAndSettle();
    expect(find.textContaining('Koneksi terputus'), findsOneWidget);
    expect(
      tester.widget<TextField>(find.byType(TextField)).controller?.text,
      'Cari agenda 2026-12-18',
    );

    api.reply = Completer();
    await tester.tap(find.byTooltip('Kirim pertanyaan'));
    await tester.pump();
    api.reply.complete({
      'success': true,
      'data': {
        'message': 'Pencarian kampus selesai.',
        'items': [
          {'title': 'Agenda sintetis', 'detail': '18 Desember'},
        ],
        'source': 'local',
      },
    });
    await tester.pumpAndSettle();
    expect(find.textContaining('Agenda sintetis'), findsOneWidget);
    expect(api.calls, ['POST assistant/ask', 'POST assistant/ask']);
  });

  testWidgets(
    'settings revoke account permission without starting a new chat',
    (tester) async {
      final api = _Api();
      await _open(tester, api);
      await tester.tap(find.byTooltip('Pengaturan asisten'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Cabut izin Gemini'));
      await tester.pump();
      await tester.pump(const Duration(milliseconds: 500));
      expect(api.calls.last, 'POST assistant/revoke');
      api.reply.complete({
        'success': true,
        'data': {'message': 'Izin Gemini dicabut.'},
      });
      await tester.pumpAndSettle();
      expect(find.text('Izin Gemini dicabut.'), findsOneWidget);
    },
  );

  testWidgets(
    'external processing needs explicit consent and clears expired chat',
    (tester) async {
      final api = _Api();
      await _open(tester, api);
      await tester.enterText(find.byType(TextField), 'Di mana gedung itu?');
      await tester.pump();
      await tester.tap(find.byTooltip('Kirim pertanyaan'));
      await tester.pump();
      api.reply.complete({
        'success': true,
        'data': {
          'message': 'Pertanyaan ini membutuhkan penyedia eksternal.',
          'pending': {'token': 'synthetic-permit', 'provider': 'gemini'},
        },
      });
      await tester.pumpAndSettle();
      expect(api.calls, ['POST assistant/ask']);
      api.reply = Completer();
      await tester.ensureVisible(find.text('Setujui dan kirim'));
      await tester.tap(find.text('Setujui dan kirim'));
      await tester.pump();
      expect(api.calls.last, 'POST assistant/confirm');
      expect(api.body, {
        'pending': 'synthetic-permit',
        'consent': true,
        'remember': true,
      });
      api.reply.completeError(
        const ApiException(failure: ApiFailure.unauthenticated),
      );
      await tester.pumpAndSettle();
      expect(
        find.text('Sesi berakhir. Silakan masuk kembali.'),
        findsOneWidget,
      );
      expect(find.byType(TextField), findsNothing);
      expect(find.text('Di mana gedung itu?'), findsNothing);
    },
  );
  for (final brightness in Brightness.values) {
    testWidgets(
      'Persetujuan panjang tetap terbaca dan dapat dibatalkan $brightness',
      (tester) async {
        tester.view.devicePixelRatio = 1;
        tester.view.physicalSize = const Size(320, 480);
        tester.platformDispatcher.platformBrightnessTestValue = brightness;
        addTearDown(tester.view.resetPhysicalSize);
        addTearDown(tester.view.resetDevicePixelRatio);
        addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
        final api = _Api();
        await _open(tester, api, textScale: 2, withPill: true);
        await tester.enterText(
          find.byType(TextField),
          List.filled(9, 'Di mana gedung itu?').join(' '),
        );
        await tester.pumpAndSettle();
        await tester.tap(find.byTooltip('Kirim pertanyaan'));
        api.reply.complete({
          'success': true,
          'data': {
            'message': 'Izin eksternal',
            'pending': {'token': 'synthetic-permit', 'provider': 'gemini'},
          },
        });
        await tester.pumpAndSettle();
        expect(
          find.bySemanticsLabel(
            RegExp('Kirim pertanyaan ini ke Google Gemini'),
          ),
          findsOneWidget,
        );
        expect(find.text('Setujui dan kirim').hitTestable(), findsOneWidget);
        final scroll = find.byKey(const ValueKey('consent-information'));
        await tester.drag(scroll, const Offset(0, -1200));
        await tester.pumpAndSettle();
        expect(find.textContaining('ditinjau manusia'), findsOneWidget);
        expect(find.text('Batalkan pengiriman').hitTestable(), findsOneWidget);
        api.reply = Completer();
        await tester.tap(find.text('Batalkan pengiriman'));
        await tester.pump();
        expect(api.body, {'pending': 'synthetic-permit', 'cancel': '1'});
        api.reply.complete({
          'success': true,
          'data': {'message': 'Dibatalkan'},
        });
        await tester.pumpAndSettle();
        expect(tester.takeException(), isNull);
      },
    );
  }
  testWidgets('Kapsul tidak menimpa draf tanpa persetujuan', (tester) async {
    final api = _Api();
    await _open(tester, api);
    await tester.enterText(find.byType(TextField), 'Draf lama');
    await tester.ensureVisible(find.text('Cari lokasi kampus'));
    await tester.tap(find.text('Cari lokasi kampus'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Batal'));
    await tester.pumpAndSettle();
    String draft() =>
        tester.widget<TextField>(find.byType(TextField)).controller!.text;
    expect(draft(), 'Draf lama');
    for (final pair in [
      ('Cari lokasi kampus', 'Di mana Laboratorium Multimedia?'),
      (
        'Cari ruang kosong',
        'Cari ruang besok pukul 10.00 WIB selama 1 jam untuk 8 orang',
      ),
    ]) {
      await tester.ensureVisible(find.text(pair.$1));
      await tester.pumpAndSettle();
      await tester.tap(find.text(pair.$1));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Ganti draf'));
      await tester.pumpAndSettle();
      expect(draft(), pair.$2);
      expect(api.calls, isEmpty);
    }
  });
  testWidgets('Dosen mendapat saran lokasi dan agenda saja', (tester) async {
    await _open(tester, _Api(), role: 'lecturer');
    expect(find.text('Cari ruang kosong'), findsNothing);
    expect(find.text('Ada agenda besok?'), findsOneWidget);
    expect(find.text('Cari lokasi kampus'), findsOneWidget);
  });
}

Future<void> _open(
  WidgetTester tester,
  _Api api, {
  double textScale = 1,
  bool withPill = false,
  String role = 'student',
}) async {
  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        authControllerProvider.overrideWith(() => _SignedIn(role)),
        jsonApiProvider.overrideWithValue(api),
        tokenStorageProvider.overrideWithValue(_Token()),
      ],
      child: MaterialApp(
        theme: AppTheme.light,
        darkTheme: AppTheme.dark,
        builder: (context, child) => MediaQuery(
          data: MediaQuery.of(context)
              .copyWith(textScaler: TextScaler.linear(textScale)),
          child: child!,
        ),
        home: RepaintBoundary(
          key: const ValueKey('assistant-visual'),
          child: Builder(
            builder: (context) => withPill
                ? Scaffold(
                    body: AssistantScreen(onLogin: () {}, onBack: () {}),
                    bottomNavigationBar:
                        MediaQuery.viewInsetsOf(context).bottom > 0
                        ? null
                        : UniPathBottomPill(
                            labels: const [
                              'Beranda',
                              'Jelajah',
                              'Asisten AI',
                              'Agenda',
                              'Akun',
                            ],
                            icons: const [
                              Icons.home_outlined,
                              Icons.map_outlined,
                              Icons.auto_awesome,
                              Icons.event_outlined,
                              Icons.person_outline_rounded,
                            ],
                            selectedIndex: 2,
                            onSelected: (_) {},
                          ),
                  )
                : AssistantScreen(onLogin: () {}),
          ),
        ),
      ),
    ),
  );
}

Future<void> _capture(
  WidgetTester tester,
  String directory,
  String name,
) async {
  final boundary = tester.renderObject<RenderRepaintBoundary>(
    find.byKey(const ValueKey('assistant-visual')),
  );
  await tester.runAsync(() async {
    final image = await boundary.toImage();
    try {
      final bytes = (await image.toByteData(format: ui.ImageByteFormat.png))!;
      await Directory(directory).create(recursive: true);
      await File('$directory/$name.png')
          .writeAsBytes(bytes.buffer.asUint8List());
    } finally {
      image.dispose();
    }
  });
}

class _SignedIn extends AuthController {
  _SignedIn(this.role);
  final String role;
  @override
  AuthState build() => AuthState(
    user: AuthUser(
      id: 'synthetic',
      role: role,
      loginId: 'synthetic',
      name: 'Pengguna uji',
    ),
  );
}

class _Token implements TokenStorage {
  @override
  Future<String?> readToken() async => 'synthetic-bearer';

  @override
  Future<void> writeToken(String token) async {}

  @override
  Future<void> deleteToken() async {}
}

class _Api implements JsonApi {
  final calls = <String>[];
  Map<String, Object?>? body;
  Completer<Map<String, dynamic>> reply = Completer();

  @override
  Future<Map<String, dynamic>> request({
    required String method,
    required String path,
    String? bearerToken,
    Map<String, Object?>? body,
  }) {
    expect(bearerToken, 'synthetic-bearer');
    calls.add('$method $path');
    this.body = body;
    return reply.future;
  }
}
