import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/navigation/presentation/map_viewport_geometry.dart';
import 'package:unipath/features/navigation/presentation/navigation_pilot_screen.dart';

void main() {
  final original = File(
    '../design/references/Denah Lantai Gedung Berwarna Pastel.png',
  );

  testWidgets('pilot renders the original PNG and keeps its image geometry', (
    tester,
  ) async {
    expect(original.existsSync(), isTrue);
    final bytes = original.readAsBytesSync();
    expect(bytes.length, greaterThan(1000000));
    expect(bytes.sublist(16, 24), [0, 0, 5, 168, 0, 0, 4, 62]);

    tester.view.physicalSize = const Size(800, 600);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(
      MaterialApp(home: NavigationPilotScreen(initialImageBytes: bytes)),
    );
    await tester.pumpAndSettle();

    final image = tester.widget<Image>(find.byType(Image));
    expect((image.image as MemoryImage).bytes, bytes);
    final viewport = tester.getSize(find.byType(InteractiveViewer));
    final paint = tester
        .widgetList<CustomPaint>(find.byType(CustomPaint))
        .firstWhere(
          (item) =>
              item.painter.runtimeType.toString() == '_RouteOverlayPainter',
        );
    final geometry = (paint.painter as dynamic).geometry as MapViewportGeometry;
    expect(
      geometry.contentRect,
      MapViewportGeometry.contain(viewport, 1448 / 1086).contentRect,
    );
    expect(find.textContaining('KONSEPTUAL'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('manual nodes remain disconnected until an edge is authored', (
    tester,
  ) async {
    final bytes = original.readAsBytesSync();
    tester.view.physicalSize = const Size(800, 600);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(
      MaterialApp(home: NavigationPilotScreen(initialImageBytes: bytes)),
    );
    await tester.pumpAndSettle();

    final viewer = tester.getRect(find.byType(InteractiveViewer));
    final imageRect = MapViewportGeometry.contain(
      viewer.size,
      1448 / 1086,
    ).contentRect;
    Future<void> addNode(String label, double x) async {
      await tester.tapAt(
        viewer.topLeft +
            Offset(
              imageRect.left + imageRect.width * x,
              imageRect.top + imageRect.height * .5,
            ),
      );
      await tester.pumpAndSettle();
      await tester.drag(find.byType(ListView), const Offset(0, 1500));
      await tester.pumpAndSettle();
      await tester.scrollUntilVisible(
        find.byKey(const Key('pilot-label')),
        200,
        scrollable: find.byType(Scrollable).first,
      );
      await tester.enterText(find.byKey(const Key('pilot-label')), label);
      await tester.scrollUntilVisible(
        find.byKey(const Key('pilot-save-node')),
        200,
        scrollable: find.byType(Scrollable).first,
      );
      await Scrollable.ensureVisible(
        tester.element(find.byKey(const Key('pilot-save-node'))),
        alignment: 0.3,
      );
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('pilot-save-node')));
      await tester.pumpAndSettle();
    }

    await addNode('Kelas', .25);
    await addNode('Lab', .75);
    await tester.drag(find.byType(ListView), const Offset(0, 600));
    await tester.pumpAndSettle();
    expect(find.text('Titik (2)'), findsOneWidget);

    Future<void> choose(String label, String id) async {
      final picker = find.byKey(Key('pilot-picker-$label-null'));
      await tester.drag(find.byType(ListView), const Offset(0, 1500));
      await tester.pumpAndSettle();
      await tester.scrollUntilVisible(
        picker,
        250,
        scrollable: find.byType(Scrollable).first,
      );
      await Scrollable.ensureVisible(tester.element(picker), alignment: 0.3);
      await tester.pumpAndSettle();
      await tester.tap(picker);
      await tester.pumpAndSettle();
      await tester.tap(find.textContaining('$id ·').last);
      await tester.pumpAndSettle();
    }

    await choose('Titik awal', 'P1');
    await choose('Tujuan', 'P2');
    final noRoute = find.text('Belum ada rute melalui sambungan yang dibuat.');
    await tester.scrollUntilVisible(
      noRoute,
      250,
      scrollable: find.byType(Scrollable).first,
    );
    expect(noRoute, findsOneWidget);
    await choose('Dari', 'P1');
    await choose('Ke', 'P2');
    await tester.drag(find.byType(ListView), const Offset(0, 1500));
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(
      find.byKey(const Key('pilot-add-edge')),
      250,
      scrollable: find.byType(Scrollable).first,
    );
    await Scrollable.ensureVisible(
      tester.element(find.byKey(const Key('pilot-add-edge'))),
      alignment: 0.3,
    );
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('pilot-add-edge')));
    await tester.pumpAndSettle();
    final routeLabel = find.textContaining('Rute konseptual: P1 → P2');
    await tester.scrollUntilVisible(
      routeLabel,
      250,
      scrollable: find.byType(Scrollable).first,
    );
    expect(routeLabel, findsOneWidget);
    final routePaint = tester
        .widgetList<CustomPaint>(find.byType(CustomPaint))
        .firstWhere(
          (item) =>
              item.painter.runtimeType.toString() == '_RouteOverlayPainter',
        );
    expect((routePaint.painter as dynamic).route.edgePath, ['S1']);
    expect(tester.takeException(), isNull);
  });

  testWidgets(
    'narrow layout keeps zoom usable and rejects taps outside image',
    (tester) async {
      tester.view.physicalSize = const Size(320, 640);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      await tester.pumpWidget(
        MaterialApp(
          home: NavigationPilotScreen(
            initialImageBytes: original.readAsBytesSync(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      final viewer = tester.getRect(find.byType(InteractiveViewer));
      final imageRect = MapViewportGeometry.contain(
        viewer.size,
        1448 / 1086,
      ).contentRect;
      expect(imageRect.height, lessThan(viewer.height));
      await tester.tapAt(viewer.topLeft + Offset(viewer.width / 2, 2));
      await tester.pumpAndSettle();
      final emptyPosition = find.text(
        'Ketuk denah atau isi koordinat X/Y antara 0 dan 1.',
      );
      await tester.scrollUntilVisible(
        emptyPosition,
        200,
        scrollable: find.byType(Scrollable).first,
      );
      expect(emptyPosition, findsOneWidget);
      await tester.tap(find.byTooltip('Perbesar denah'));
      await tester.pumpAndSettle();
      expect(find.byType(InteractiveViewer), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );
}
