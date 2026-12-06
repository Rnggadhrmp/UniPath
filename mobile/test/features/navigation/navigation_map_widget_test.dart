import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart' hide NavigationDestination;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/features/navigation/application/navigation_providers.dart';
import 'package:unipath/features/navigation/domain/navigation_models.dart';
import 'package:unipath/features/navigation/presentation/map_viewport_geometry.dart';
import 'package:unipath/features/navigation/presentation/navigation_map_screen.dart';

void main() {
  for (final width in [320.0, 360.0, 390.0, 412.0, 768.0]) {
    for (final scale in [1.0, 1.5, 2.0]) {
      testWidgets(
        'indoor viewport $width dp has usable controls at scale $scale',
        (tester) async {
          tester.view.physicalSize = Size(width, 640);
          tester.view.devicePixelRatio = 1;
          tester.platformDispatcher.platformBrightnessTestValue =
              Brightness.dark;
          tester.platformDispatcher.textScaleFactorTestValue = scale;
          addTearDown(tester.view.resetPhysicalSize);
          addTearDown(tester.view.resetDevicePixelRatio);
          addTearDown(
            tester.platformDispatcher.clearPlatformBrightnessTestValue,
          );
          addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
          await tester.pumpWidget(_mapApp());
          await tester.pumpAndSettle();
          final map = find.byType(InteractiveViewer);
          expect(tester.getSize(map).height, greaterThan(200));
          expect(Theme.of(tester.element(map)).brightness, Brightness.dark);
          expect(
            find.byTooltip('Perbesar denah').hitTestable(),
            findsOneWidget,
          );
          final scan = find.text('Pindai QR posisi awal');
          await tester.ensureVisible(scan);
          expect(scan.hitTestable(), findsOneWidget);
          expect(tester.takeException(), isNull);
        },
      );
    }
  }

  testWidgets(
    'map badge stays readable and map controls fit a 320x640 screen',
    (tester) async {
      tester.view.physicalSize = const Size(320, 640);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);

      await tester.pumpWidget(_mapApp());
      await tester.pumpAndSettle();

      expect(find.byType(InteractiveViewer), findsOneWidget);
      expect(find.text('BELUM DIVERIFIKASI'), findsOneWidget);
      expect(find.byTooltip('Perbesar denah'), findsOneWidget);
      expect(find.byTooltip('Sesuaikan denah ke layar'), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );

  testWidgets('aligns a 4:3 PNG with the overlay after resize and zoom', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(
      _mapApp(
        floorplanBytes: base64Decode(
          'iVBORw0KGgoAAAANSUhEUgAAAAQAAAADCAYAAAC09K7GAAAAD0lEQVR4nGP4jwYYCAoAAMOnL9EbOor0AAAAAElFTkSuQmCC',
        ),
        floorplanContentType: 'image/png',
      ),
    );
    await tester.pumpAndSettle();

    expect(find.byType(Image), findsOneWidget);
    _expectImageAspect(tester, 4 / 3);
    tester.view.physicalSize = const Size(800, 600);
    await tester.pumpAndSettle();
    _expectImageAspect(tester, 4 / 3);
    await tester.tap(find.byTooltip('Perbesar denah'));
    await tester.pumpAndSettle();
    _expectImageAspect(tester, 4 / 3);
    expect(tester.takeException(), isNull);
  });

  testWidgets(
    'aligns an SVG viewBox when floor dimensions have another ratio',
    (tester) async {
      await tester.pumpWidget(
        _mapApp(
          floorplanBytes: Uint8List.fromList(
            utf8.encode(
              '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300"></svg>',
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();
      _expectImageAspect(tester, 4 / 3);
      expect(tester.takeException(), isNull);
    },
  );

  testWidgets('missing floor plan preserves recovery and route controls', (
    tester,
  ) async {
    await tester.pumpWidget(_mapApp(missingFloorplan: true));
    await tester.pumpAndSettle();
    expect(
      find.text(
        'Data lokasi tidak ditemukan atau belum tersedia untuk publik.',
      ),
      findsOneWidget,
    );
    expect(find.text('Coba lagi'), findsOneWidget);
    expect(find.byType(InteractiveViewer), findsNothing);
    expect(find.text('Pindai QR posisi awal'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('shows a safe error for invalid raster bytes', (tester) async {
    await tester.pumpWidget(
      _mapApp(
        floorplanBytes: Uint8List.fromList([1, 2, 3]),
        floorplanContentType: 'image/png',
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Denah tidak dapat ditampilkan.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('route overlay and manual hit target stay aligned after zoom', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(320, 640);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(_mapApp());
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('Perbesar denah'));
    await tester.pumpAndSettle();

    final viewport = tester.getRect(find.byType(InteractiveViewer));
    await tester.tapAt(viewport.center);
    await tester.pumpAndSettle();

    expect(find.text('Kamu berada di titik tujuan.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('an initial QR node is reused as the Dijkstra start', (
    tester,
  ) async {
    await tester.pumpWidget(_mapApp(initialStartNodeId: '1'));
    await tester.pumpAndSettle();

    expect(find.text('Kamu berada di titik tujuan.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}

void _expectImageAspect(WidgetTester tester, double aspectRatio) {
  final viewport = tester.getSize(find.byType(InteractiveViewer));
  final paint = tester
      .widgetList<CustomPaint>(find.byType(CustomPaint))
      .firstWhere(
        (widget) =>
            widget.painter.runtimeType.toString() == '_RouteOverlayPainter',
      );
  final geometry = (paint.painter as dynamic).geometry as MapViewportGeometry;
  final expected = MapViewportGeometry.contain(viewport, aspectRatio);
  expect(geometry.contentRect, expected.contentRect);
}

Widget _mapApp({
  String? initialStartNodeId,
  Uint8List? floorplanBytes,
  bool missingFloorplan = false,
  String floorplanContentType = 'image/svg+xml',
}) => ProviderScope(
  overrides: [
    buildingDetailProvider('1').overrideWith((ref) async => _building),
    navigationGraphProvider('1').overrideWith((ref) async => _graph),
    floorplanProvider(_floor).overrideWith((ref) async {
      if (missingFloorplan) {
        throw const ApiException(
          failure: ApiFailure.unexpected,
          statusCode: 404,
        );
      }
      return FloorplanAsset(
        bytes: floorplanBytes ?? Uint8List.fromList(utf8.encode(_svg)),
        contentType: floorplanContentType,
      );
    }),
  ],
  child: MaterialApp(
    home: NavigationMapScreen(
      buildingId: '1',
      destinationNodeId: '1',
      initialStartNodeId: initialStartNodeId,
    ),
  ),
);

const _floor = NavigationFloor(
  id: '1',
  number: 1,
  label: 'Lantai Simulasi 1',
  floorplanUrl: '/api/v1/buildings/1/floors/1/floorplan',
  widthM: 70,
  heightM: 46.667,
);

const _building = NavigationBuilding(
  id: '1',
  code: 'SIM-BLD-A',
  name: 'Gedung Simulasi A',
  latitude: -0.1,
  longitude: 100.1,
  graphVersion: 3,
  isSimulation: true,
  status: 'published',
  floors: [_floor],
);

const _graph = NavigationGraph(
  buildingId: '1',
  graphVersion: 3,
  isSimulation: true,
  floors: [_floor],
  nodes: [
    NavigationNode(
      id: '1',
      floorId: '1',
      roomId: '101',
      name: 'Ruang Simulasi',
      type: 'room',
      x: 0.5,
      y: 0.5,
      active: true,
    ),
  ],
  edges: [],
  destinations: [
    NavigationDestination(
      roomId: '101',
      nodeId: '1',
      label: 'Ruang Simulasi',
      code: 'FTK-001',
      floorId: '1',
    ),
  ],
);

const _svg = '''
<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="800" viewBox="0 0 1200 800">
  <rect width="1200" height="800" fill="#ffffff"/>
</svg>
''';
