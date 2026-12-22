import 'dart:io';

import 'package:unipath/core/network/api_providers.dart';
import 'package:unipath/core/network/json_api.dart';
import 'package:unipath/core/storage/token_storage.dart';

import 'dart:ui' as ui;

import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/auth/application/auth_controller.dart';
import 'package:unipath/features/auth/application/auth_state.dart';
import 'package:unipath/features/auth/domain/auth_user.dart';
import 'package:unipath/features/events/domain/event_models.dart';
import 'package:unipath/features/events/application/event_providers.dart';
import 'package:unipath/features/events/presentation/event_screens.dart';

class _Fixture implements JsonApi, TokenStorage {
  bool registered = false;
  int writes = 0;
  @override
  Future<String?> readToken() async => 'synthetic';
  @override
  Future<void> writeToken(String token) async =>
      throw StateError('Unexpected write');
  @override
  Future<void> deleteToken() async => throw StateError('Unexpected removal');
  @override
  Future<Map<String, dynamic>> request({
    required String method,
    required String path,
    String? bearerToken,
    Map<String, Object?>? body,
  }) async {
    expect(bearerToken, 'synthetic');
    if (method == 'POST') {
      expect(body?['confirm'], true);
      expect(body?['request_id'], matches(RegExp(r'^[0-9a-f-]{36}$')));
      expect(
        path,
        registered
            ? '/me/event-registrations/p/cancel'
            : '/events/a/registrations',
      );
      registered = !registered;
      writes++;
    }
    final row = {
      'id': 'p',
      'event_id': 'a',
      'label': registered ? 'Terdaftar' : 'Dibatalkan',
      'status': registered ? 'registered' : 'cancelled_by_student',
      'can_cancel': registered,
      'can_register': !registered,
      'title': 'Lokakarya',
      'location': 'A',
      'starts_at': '2026-12-23T03:00Z',
      'registered_at': '2026-12-20T03:00Z',
    };
    if (method == 'POST') return {'data': row};
    if (path.endsWith('my-registration')) {
      return {
        'data': {'registration': registered ? row : null},
      };
    }
    expect(path, '/me/event-registrations?page=1');
    return {
      'data': [row],
      'meta': {'last_page': 1},
    };
  }
}

class _Session extends AuthController {
  _Session(this.role);
  final String role;
  @override
  AuthState build() => AuthState(
    user: AuthUser(
      id: '01',
      role: role,
      loginId: '123456',
      name: 'Mahasiswa Uji',
    ),
  );
}

void main() {
  const data = {
    'id': 'a',
    'title': 'Lokakarya desain antarmuka',
    'category': 'Lokakarya',
    'organizer': 'Komunitas Studi',
    'location': 'Ruang A',
    'description': 'Praktik desain antarmuka aplikasi kampus.',
    'starts_at': '2026-12-23T03:00Z',
    'ends_at': '2026-12-23T06:00Z',
    'starts_at_wib': '23 Des 2026 10:00 WIB',
    'ends_at_wib': '23 Des 2026 13:00 WIB',
  };
  test(
    'Agenda lama tanpa aturan tetap informatif',
    () => expect(CampusEvent.fromJson(data).registration, isNull),
  );
  for (final scenario in [
    'open',
    'openDark',
    'full',
    'closed',
    'early',
    'external',
    'lecturer',
  ]) {
    testWidgets('Pendaftaran agenda $scenario', (tester) async {
      final state = scenario == 'openDark' ? 'open' : scenario;
      const out = String.fromEnvironment('EVENT_RENDER');
      if (out.isNotEmpty) {
        await tester.runAsync(() async {
          await (FontLoader('MaterialIcons')
                ..addFont(rootBundle.load('fonts/MaterialIcons-Regular.otf')))
              .load();
          await (FontLoader(
            'Plus Jakarta Sans',
          )..addFont(rootBundle.load('assets/fonts/jakarta.ttf'))).load();
        });
      }
      tester.platformDispatcher.platformBrightnessTestValue =
          scenario == 'openDark' || state == 'full' || state == 'early'
          ? Brightness.dark
          : Brightness.light;
      addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
      tester.view.devicePixelRatio = 1;
      tester.view.physicalSize = Size(state == 'full' ? 320 : 390, 844);
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      final event = CampusEvent.fromJson({
        ...data,
        'registration': state == 'external'
            ? {'mode': 'external', 'external_url': 'https://example.org/'}
            : {
                'mode': 'internal',
                'state': state == 'lecturer' ? 'open' : state,
                'remaining': state == 'full' ? 0 : 12,
                'quota': 40,
                'opens_at': '2026-12-14T02:00Z',
                'closes_at': '2026-12-22T04:00Z',
                'allow_cancel': true,
              },
      });
      final key = GlobalKey();
      final api = _Fixture();
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            jsonApiProvider.overrideWithValue(api),
            tokenStorageProvider.overrideWithValue(api),
            authControllerProvider.overrideWith(
              () => _Session(state == 'lecturer' ? 'lecturer' : 'student'),
            ),
            campusEventDetailProvider(event.id)
                .overrideWith((_) async => event),
          ],
          child: RepaintBoundary(
            key: key,
            child: MaterialApp(
              debugShowCheckedModeBanner: false,
              theme: ThemeData(
                fontFamily: 'Plus Jakarta Sans',
                brightness: state == 'full'
                    ? Brightness.dark
                    : Brightness.light,
                colorSchemeSeed: const Color(0xff5042ca),
              ),
              home: CampusEventDetailScreen(eventId: event.id),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();
      await tester.drag(find.byType(ListView), const Offset(0, -500));
      await tester.pumpAndSettle();
      expect(
        find.text('Daftar Event'),
        state == 'open' ? findsOneWidget : findsNothing,
      );
      if (state == 'external') {
        expect(find.text('Buka pendaftaran resmi'), findsOneWidget);
      }
      if (state == 'full') expect(find.text('Kuota penuh'), findsOneWidget);
      Future<void> capture(String name) async {
        if (out.isEmpty) return;
        if (scenario == 'openDark') name = '$name-dark';
        await tester.runAsync(() async {
          final image =
              await (key.currentContext!.findRenderObject()
                      as RenderRepaintBoundary)
                  .toImage();
          final bytes = await image.toByteData(format: ui.ImageByteFormat.png);
          await File('$out/$name.png')
              .writeAsBytes(bytes!.buffer.asUint8List());
          image.dispose();
        });
      }

      await capture(state);
      if (state == 'open') {
        await tester.tap(find.text('Daftar Event'));
        await tester.pumpAndSettle();
        expect(find.text('Konfirmasi pendaftaran'), findsOneWidget);
        await capture('dialog');
        await tester.tap(find.text('Kembali'));
        await tester.pumpAndSettle();
      }
      if (state == 'open') {
        expect(api.writes, 0);
        Future<void> tap(String label) async {
          await tester.tap(find.text(label).last);
          await tester.pumpAndSettle();
        }

        await tap('Daftar Event');
        await tap('Konfirmasi');
        expect(find.text('Anda sudah terdaftar.'), findsOneWidget);
        expect(find.text('Event Saya').hitTestable(), findsOneWidget);
        await capture('feedback');
        await tap('Event Saya');
        await tap('Detail pendaftaran');
        for (final value in ['Lokakarya', 'Terdaftar']) {
          final label = find
              .descendant(of: find.byType(ListView), matching: find.text(value))
              .first;
          final element = tester.element(label);
          final color = tester.widget<Text>(label).style!.color!;
          final surface = Theme.of(element).scaffoldBackgroundColor;
          final a = color.computeLuminance() + 0.05;
          final b = surface.computeLuminance() + 0.05;
          expect(
            a > b ? a / b : b / a,
            greaterThanOrEqualTo(4.5),
            reason: value,
          );
        }
        await capture('mine');
        await tap('Batalkan pendaftaran');
        await tap('Ya, batalkan');
        expect(api.registered, isFalse);
        expect(api.writes, 2);
      }
      expect(tester.takeException(), isNull);
    });
  }
}
