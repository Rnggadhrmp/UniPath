import 'dart:math' as math;

import 'package:flutter/material.dart';

class MapViewportGeometry {
  const MapViewportGeometry({required this.contentRect});

  factory MapViewportGeometry.contain(Size viewport, double aspectRatio) {
    if (!viewport.width.isFinite ||
        !viewport.height.isFinite ||
        viewport.width <= 0 ||
        viewport.height <= 0 ||
        !aspectRatio.isFinite ||
        aspectRatio <= 0) {
      throw ArgumentError('Ukuran viewport dan rasio denah harus positif.');
    }

    final width = math.min(viewport.width, viewport.height * aspectRatio);
    final height = width / aspectRatio;
    return MapViewportGeometry(
      contentRect: Rect.fromLTWH(
        (viewport.width - width) / 2,
        (viewport.height - height) / 2,
        width,
        height,
      ),
    );
  }

  final Rect contentRect;

  Offset mapPoint(double x, double y) => Offset(
    contentRect.left + x * contentRect.width,
    contentRect.top + y * contentRect.height,
  );

  Offset normalizedPoint(Offset point) => Offset(
    (point.dx - contentRect.left) / contentRect.width,
    (point.dy - contentRect.top) / contentRect.height,
  );
}
