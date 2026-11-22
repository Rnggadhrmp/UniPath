import 'package:flutter_test/flutter_test.dart';
import 'package:flutter/material.dart';
import 'package:unipath/features/navigation/presentation/map_viewport_geometry.dart';

void main() {
  test(
    'contains a landscape map in a portrait viewport and letterboxes it',
    () {
      final geometry = MapViewportGeometry.contain(const Size(360, 640), 1.5);
      expect(geometry.contentRect.width, 360);
      expect(geometry.contentRect.height, 240);
      expect(geometry.contentRect.top, 200);
      expect(geometry.mapPoint(0, 0), const Offset(0, 200));
      expect(geometry.mapPoint(1, 1), const Offset(360, 440));
    },
  );

  test('normalized graph coordinates round trip after viewport resize', () {
    final geometry = MapViewportGeometry.contain(const Size(800, 480), 1.5);
    final point = geometry.mapPoint(1 / 7, 0.5);
    expect(point.dx, closeTo(142.857143, 0.001));
    expect(point.dy, 240);
    final normalized = geometry.normalizedPoint(point);
    expect(normalized.dx, closeTo(1 / 7, 1e-10));
    expect(normalized.dy, closeTo(0.5, 1e-10));
  });

  test('rejects an invalid viewport or aspect ratio', () {
    expect(
      () => MapViewportGeometry.contain(const Size(0, 100), 1.5),
      throwsArgumentError,
    );
    expect(
      () => MapViewportGeometry.contain(const Size(100, 100), 0),
      throwsArgumentError,
    );
  });
}
