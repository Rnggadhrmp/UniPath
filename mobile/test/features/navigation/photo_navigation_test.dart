import 'dart:io';
import 'dart:ui' as ui;

import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/config/api_config.dart';
import 'package:unipath/features/navigation/domain/navigation_models.dart';
import 'package:unipath/features/auth/presentation/home_screen.dart';
import 'package:unipath/features/events/application/event_providers.dart';
import 'package:unipath/features/events/domain/event_models.dart';
import 'package:unipath/core/network/api_providers.dart';
import 'package:unipath/features/navigation/application/navigation_providers.dart';
import 'package:unipath/features/navigation/presentation/navigation_discovery_screen.dart';
import 'package:unipath/features/navigation/presentation/photo_navigation.dart';
import 'package:unipath/features/navigation/presentation/photo_guidance.dart';

const capture = String.fromEnvironment('PHOTO_CAPTURE');
const key = ValueKey('screen');
Future<void> shot(WidgetTester t, String name) async {
  if (capture.isEmpty) return;
  await t.pump();
  final b = t.renderObject<RenderRepaintBoundary>(find.byKey(key));
  await t.runAsync(() async {
    final image = await b.toImage();
    final bytes = await image.toByteData(format: ui.ImageByteFormat.png);
    File('$capture/$name.png').writeAsBytesSync(bytes!.buffer.asUint8List());
    image.dispose();
  });
}

Future<void> show(
  WidgetTester t, {
  Size size = const Size(390, 844),
  bool dark = false,
  bool large = false,
  bool qr = false,
  bool demo = true,
  bool home = false,
}) async {
  t.view.devicePixelRatio = 1;
  t.view.physicalSize = size;
  addTearDown(() {
    t.view.resetDevicePixelRatio();
    t.view.resetPhysicalSize();
  });
  await t.pumpWidget(
    ProviderScope(
      overrides: [
        apiConfigProvider.overrideWithValue(
          demo
              ? ApiConfig.exhibition(
                  baseUrl:
                      'http://127.0.0.1:18083/UniPath/backend/public/api/v1',
                  viaUsb: true,
                )
              : ApiConfig(baseUrl: 'http://localhost/api/v1'),
        ),
        navigationBuildingsProvider.overrideWith(
          (ref) async => const [
            NavigationBuilding(
              id: 'd',
              code: 'PUSAT-PAMERAN',
              name: 'Pusat Layanan Pameran',
              latitude: 0,
              longitude: 0,
              graphVersion: 1,
              isSimulation: true,
            ),
          ],
        ),
        campusEventsProvider.overrideWith(
          (ref, arg) async => const CampusEventPage(
            items: [],
            currentPage: 1,
            lastPage: 1,
            publishedTotal: 0,
          ),
        ),
      ],
      child: MaterialApp(
        theme: ThemeData(
          brightness: dark ? Brightness.dark : Brightness.light,
          fontFamily: 'Plus Jakarta Sans',
        ),
        builder: (context, child) => MediaQuery(
          data: MediaQuery.of(context).copyWith(
            platformBrightness: dark ? Brightness.dark : Brightness.light,
            padding: const EdgeInsets.only(top: 24, bottom: 12),
            textScaler: TextScaler.linear(large ? 2 : 1),
            disableAnimations: large,
          ),
          child: RepaintBoundary(key: key, child: child),
        ),
        home: home
            ? const HomeScreen()
            : Scaffold(body: NavigationDiscoveryScreen(selectForQr: qr)),
      ),
    ),
  );
  await t.pumpAndSettle();
}

Future<void> ready(WidgetTester t) async {
  for (int i = 0; i < 3; i++) {
    await t.runAsync(() async {
      await Future<void>.delayed(const Duration(milliseconds: 55));
    });
    await t.pump();
  }
}

Future<void> tap(WidgetTester t, String text) async {
  await t.tap(find.text(text).last);
  await t.pump();
  await t.pump();
}

Future<void> open(WidgetTester t) async {
  await t.ensureVisible(find.byType(PhotoDemoEntry));
  await t.pumpAndSettle();
  await t.tap(find.byType(PhotoDemoEntry));
  await t.pumpAndSettle();
  await ready(t);
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  setUpAll(() async {
    await (FontLoader(
      'Plus Jakarta Sans',
    )..addFont(rootBundle.load('assets/fonts/jakarta.ttf'))).load();
    await (FontLoader(
      'MaterialIcons',
    )..addFont(rootBundle.load('fonts/MaterialIcons-Regular.otf'))).load();
  });
  PhotoGuidance guidance(WidgetTester t) => t
      .widgetList<CustomPaint>(find.byType(CustomPaint))
      .map((w) => w.foregroundPainter)
      .whereType<PhotoGuidance>()
      .first;
  test('AR projection matches cover crop in each orientation', () {
    expect(guidanceScenes, hasLength(8));
    expect(guidanceScenes.map((s) => s.count), [4, 4, 4, 4, 4, 4, 2, 0]);
    for (final size in [
      const Size(390, 844),
      const Size(421, 937),
      const Size(320, 568),
      const Size(844, 390),
    ]) {
      const original = Size(960, 1280);
      const a = Alignment(.377, -.04);
      final fitted = applyBoxFit(BoxFit.cover, original, size);
      final crop = a.inscribe(fitted.source, Offset.zero & original);
      final projected = const PhotoGuidance(0, 0, a, false).photoRect(size);
      for (final s in guidanceScenes) {
        final point = s.near;
        final expected = Offset(
          (point.dx * 960 - crop.left) * size.width / crop.width,
          (point.dy * 1280 - crop.top) * size.height / crop.height,
        );
        expect(
          (projected.topLeft +
                  Offset(
                    point.dx * projected.width,
                    point.dy * projected.height,
                  ) -
                  expected)
              .distance,
          lessThan(.001),
        );
      }
    }
  });
  testWidgets('AR crossfade keeps both layers attached and freezes progress', (
    t,
  ) async {
    await show(t);
    await open(t);
    await tap(t, 'Mulai Navigasi AR');
    await ready(t);
    final frame = find.byWidgetPredicate(
      (widget) =>
          widget is Image &&
          widget.image == const ExactAssetImage('assets/photo_mm/0.webp'),
    );
    final pixels = t.widget<Image>(frame);
    await t.pump(const Duration(milliseconds: 2500));
    expect(t.widget<Image>(frame), same(pixels));
    await tap(t, 'Jeda');
    final frozen = guidance(t);
    expect(frozen.progress, closeTo(2500 / 3100, .01));
    final paints = t
        .widgetList<CustomPaint>(find.byType(CustomPaint))
        .map((w) => w.foregroundPainter)
        .whereType<PhotoGuidance>()
        .toList();
    expect(paints.map((v) => v.scene), [0, 1]);
    expect(paints.last.progress, greaterThan(0));
    await t.pump(const Duration(seconds: 2));
    expect(guidance(t).progress, frozen.progress);
    await tap(t, '1×');
    await tap(t, 'Lanjutkan');
    await t.pump(const Duration(milliseconds: 340));
    await ready(t);
    expect(guidance(t).scene, 1);
    t.view.physicalSize = const Size(320, 568);
    await t.pump();
    expect(guidance(t).scene, 1);
    await t.binding.handlePopRoute();
    await t.pumpAndSettle();
    await t.binding.handlePopRoute();
    await t.pumpAndSettle();
    expect(t.binding.transientCallbackCount, 0);
  });
  testWidgets('AR retains the discovery theme above the legacy navigator', (
    t,
  ) async {
    await t.pumpWidget(
      MaterialApp(
        theme: ThemeData.light(),
        home: Theme(
          data: ThemeData.dark(),
          child: const Scaffold(body: PhotoDemoEntry()),
        ),
      ),
    );
    await t.tap(find.byType(PhotoDemoEntry));
    await t.pumpAndSettle();
    await ready(t);
    expect(
      Theme.of(t.element(find.byType(PhotoNavigation))).brightness,
      Brightness.dark,
    );
    await t.pumpWidget(const SizedBox.shrink());
  });

  testWidgets('Home actions remain accessible at 200 percent', (t) async {
    await show(t, home: true, large: true, size: const Size(320, 568));
    for (final label in ['Pindai QR', 'Mulai Navigasi AR']) {
      await t.ensureVisible(find.text(label));
      await t.pumpAndSettle();
      expect(find.text(label).hitTestable(), findsOneWidget);
    }
    expect(t.takeException(), isNull);
  });
  testWidgets('Regular Home retains indoor lead without photo demo', (t) async {
    await show(t, home: true, demo: false);
    expect(find.byType(PhotoDemoEntry), findsNothing);
    expect(find.text('Pindai QR'), findsOneWidget);
  });
  testWidgets('Home QR action still opens the checkpoint selector', (t) async {
    await show(t, home: true);
    await t.tap(find.text('Pindai QR'));
    await t.pumpAndSettle();
    expect(
      find.text('Pilih gedung tempat QR checkpoint berada.'),
      findsOneWidget,
    );
    expect(find.byType(PhotoDemoEntry), findsNothing);
  });
  for (final dark in [true, false]) {
    testWidgets('Exhibition Home opens preparation and AR dark=$dark', (
      t,
    ) async {
      await show(t, home: true, dark: dark);
      expect(find.text('Simulasi AR · Demo lokal'), findsOneWidget);
      await ready(t);
      expect(
        Theme.of(t.element(find.byType(PhotoDemoEntry))).brightness,
        dark ? Brightness.dark : Brightness.light,
      );
      await shot(t, 'home-$dark');
      await t.tap(find.text('Mulai Navigasi AR'));
      await t.pumpAndSettle();
      await ready(t);
      expect(find.text('Pratinjau arah'), findsOneWidget);
      await shot(t, 'prep-$dark');
      await tap(t, 'Mulai Navigasi AR');
      await ready(t);
      expect(find.text('01 / 08'), findsOneWidget);
      await t.pumpWidget(const SizedBox.shrink());
    });
    testWidgets(
      'Explorer retains secondary building and opens FTK61 dark=$dark',
      (t) async {
        await show(t, dark: dark);
        await ready(t);
        expect(
          t.getTopLeft(find.text('FTK61')).dy,
          lessThan(t.getTopLeft(find.text('Pusat Layanan Pameran')).dy),
        );
        await shot(t, 'explorer-$dark');
        await open(t);
        expect(find.text('Lab. Multimedia FTK61'), findsOneWidget);
        await t.tap(find.text('Simulasi berbasis foto'));
        await t.pump();
        expect(find.text('Pratinjau arah'), findsOneWidget);
      },
    );
  }
  testWidgets('Local entry excluded from regular inventory and QR', (t) async {
    await show(t, qr: true);
    expect(find.byType(PhotoDemoEntry), findsNothing);
    await t.pumpWidget(const SizedBox());
    await show(t, demo: false);
    expect(find.byType(PhotoDemoEntry), findsNothing);
  });
  for (final dark in [false, true]) {
    testWidgets('Offline sequence, finish and replay dark=$dark', (t) async {
      await show(
        t,
        dark: dark,
        size: dark ? const Size(421, 937) : const Size(390, 844),
      );
      await open(t);
      var impacts = 0;
      final messenger = t.binding.defaultBinaryMessenger;
      messenger.setMockMethodCallHandler(SystemChannels.platform, (call) async {
        if (call.method == 'HapticFeedback.vibrate' &&
            call.arguments == 'HapticFeedbackType.lightImpact') {
          impacts++;
        }
        return null;
      });
      addTearDown(
        () => messenger.setMockMethodCallHandler(SystemChannels.platform, null),
      );
      final suffix = dark ? 'dark' : 'light';
      await shot(t, 'entry-$suffix');
      await tap(t, 'Mulai Navigasi AR');
      const durations = [3100, 2600, 2700, 2600, 2500, 3300, 2500, 3800];
      for (int i = 0; i < 8; i++) {
        await ready(t);
        expect(find.text('0${i + 1} / 08'), findsOneWidget);
        expect(
          t.widgetList<Image>(find.byType(Image)).map((w) => w.image),
          contains(ExactAssetImage('assets/photo_mm/$i.webp')),
        );
        await t.pump(Duration(milliseconds: 1000));
        expect(guidance(t).scene, i);
        expect(find.text(guidanceScenes[i].instruction), findsOneWidget);
        final photo = t.widgetList<Image>(find.byType(Image)).first;
        expect(photo.alignment, guidance(t).alignment);
        await shot(t, 'scene-$i-$suffix');
        if (i == 5) await shot(t, 'journey-$suffix');
        await t.pump(Duration(milliseconds: durations[i] - 1000 + 17));
        await t.pump();
      }
      await t.pumpAndSettle();
      expect(find.text('Anda telah sampai!'), findsOneWidget);
      expect(find.text('Lab. Multimedia FTK61'), findsOneWidget);
      expect(find.text('Selesai'), findsOneWidget);
      expect(impacts, 1);
      await shot(t, 'finish-$suffix');
      await tap(t, 'Ulangi Navigasi');
      expect(find.text('01 / 08'), findsOneWidget);
      await t.binding.handlePopRoute();
      await t.pumpAndSettle();
      expect(find.text('Mulai Navigasi AR'), findsOneWidget);
      await t.binding.handlePopRoute();
      await t.pumpAndSettle();
      expect(find.byType(PhotoNavigation), findsNothing);
      expect(impacts, 1);
    });
  }
  testWidgets('Pause, inspect, step, resume, rate, inactive and exit', (
    t,
  ) async {
    await show(t);
    await open(t);
    await tap(t, 'Mulai Navigasi AR');
    await ready(t);
    await tap(t, 'Jeda');
    await t.pump(const Duration(seconds: 6));
    expect(find.text('01 / 08'), findsOneWidget);
    await t.tapAt(const Offset(100, 200));
    await t.pump();
    expect(t.widget<Image>(find.byType(Image).first).fit, BoxFit.contain);
    await t.tapAt(const Offset(100, 200));
    await t.pump();
    await t.tap(find.byTooltip('Lokasi berikutnya'));
    await ready(t);
    expect(find.text('02 / 08'), findsOneWidget);
    await t.tap(find.byTooltip('Lokasi sebelumnya'));
    await ready(t);
    await tap(t, '1×');
    await tap(t, '2×');
    expect(find.text('4×'), findsOneWidget);
    await tap(t, 'Lanjutkan');
    await t.pump(const Duration(milliseconds: 800));
    expect(find.text('02 / 08'), findsOneWidget);
    t.binding.handleAppLifecycleStateChanged(AppLifecycleState.inactive);
    await t.pump();
    t.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
    await t.pumpAndSettle();
    expect(find.text('Lanjutkan'), findsOneWidget);
    await tap(t, 'Keluar');
    expect(find.text('Mulai Navigasi AR'), findsOneWidget);
  });
  testWidgets('Small viewport, large text and reduced motion', (t) async {
    await show(t, size: const Size(320, 568), large: true);
    await open(t);
    await tap(t, 'Mulai Navigasi AR');
    await ready(t);
    await t.pump(const Duration(seconds: 1));
    await tap(t, 'Jeda');
    expect(t.takeException(), isNull);
    expect(guidance(t).reduced, isTrue);
    await shot(t, 'small');
  });
  testWidgets('Paused final scene waits for completion with reduced motion', (
    t,
  ) async {
    await show(t, size: const Size(320, 568), large: true);
    await open(t);
    await tap(t, 'Mulai Navigasi AR');
    await ready(t);
    await tap(t, 'Jeda');
    for (var i = 0; i < 7; i++) {
      final next = find.byTooltip('Lokasi berikutnya');
      await t.ensureVisible(next);
      await t.tap(next);
      await ready(t);
    }
    await t.pump(const Duration(seconds: 5));
    expect(find.text('08 / 08'), findsOneWidget);
    expect(find.text('Anda telah sampai!'), findsNothing);
    await t.ensureVisible(find.text('Lanjutkan'));
    await tap(t, 'Lanjutkan');
    await t.pump(const Duration(seconds: 4));
    await t.pumpAndSettle();
    expect(find.text('Anda telah sampai!'), findsOneWidget);
    await t.ensureVisible(find.text('Selesai'));
    await t.pumpAndSettle();
    await tap(t, 'Selesai');
    await t.pumpAndSettle();
    expect(find.text('Mulai Navigasi AR'), findsOneWidget);
    expect(find.text('Anda telah sampai!'), findsNothing);
  });
  testWidgets('Missing photo allows leaving and retrying', (t) async {
    await show(t);
    final messenger = t.binding.defaultBinaryMessenger;
    messenger.setMockMessageHandler('flutter/assets', (data) async => null);
    addTearDown(() => messenger.setMockMessageHandler('flutter/assets', null));
    await open(t);
    expect(find.text('Coba lagi'), findsOneWidget);
  });
}
