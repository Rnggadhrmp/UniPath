import 'package:flutter/material.dart';

import '../theme/app_tokens.dart';

enum CampusPatternStyle { route, contours }

/// Static, non-interactive campus route linework for spacious header areas.
class CampusRoutePattern extends StatelessWidget {
  const CampusRoutePattern({
    required this.style,
    this.onBrand = false,
    super.key,
  });

  final CampusPatternStyle style;
  final bool onBrand;

  @override
  Widget build(BuildContext context) => IgnorePointer(
    child: ExcludeSemantics(
      child: CustomPaint(
        painter: _CampusPatternPainter(
          style: style,
          color: onBrand ? AppColors.brandSoft : AppColors.brandPrimary,
        ),
      ),
    ),
  );
}

class _CampusPatternPainter extends CustomPainter {
  const _CampusPatternPainter({required this.style, required this.color});

  final CampusPatternStyle style;
  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    if (size.isEmpty) return;
    if (style == CampusPatternStyle.route) {
      _paintRoute(canvas, size);
    } else {
      _paintContours(canvas, size);
    }
  }

  void _paintRoute(Canvas canvas, Size size) {
    final routePaint = Paint()
      ..color = color.withValues(alpha: .16)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.25
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;
    final route = Path()
      ..moveTo(size.width * .91, size.height * .16)
      ..cubicTo(
        size.width * .58,
        size.height * .14,
        size.width * .76,
        size.height * .34,
        size.width * .68,
        size.height * .43,
      )
      ..cubicTo(
        size.width * .55,
        size.height * .56,
        size.width * .82,
        size.height * .68,
        size.width * .91,
        size.height * .75,
      )
      ..quadraticBezierTo(
        size.width * 1.03,
        size.height * .82,
        size.width * .78,
        size.height * .96,
      );
    canvas.drawPath(route, routePaint);

    final nodePaint = Paint()
      ..color = color.withValues(alpha: .34)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.25;
    final nodeFill = Paint()
      ..color = color.withValues(alpha: .28)
      ..style = PaintingStyle.fill;
    for (final point in <Offset>[
      Offset(size.width * .91, size.height * .16),
      Offset(size.width * .68, size.height * .43),
      Offset(size.width * .91, size.height * .75),
    ]) {
      canvas.drawCircle(point, 4, nodePaint);
      canvas.drawCircle(point, 1.5, nodeFill);
    }
  }

  void _paintContours(Canvas canvas, Size size) {
    final contourPaint = Paint()
      ..color = color.withValues(alpha: .14)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.1
      ..strokeCap = StrokeCap.round;
    for (var index = 0; index < 3; index++) {
      final inset = index * 12.0;
      final contour = Path()
        ..moveTo(size.width * .66 + inset, -8)
        ..cubicTo(
          size.width * .40 + inset,
          size.height * .25,
          size.width * .95 - inset,
          size.height * .48,
          size.width * .68 + inset,
          size.height * .70,
        )
        ..quadraticBezierTo(
          size.width * .48 + inset,
          size.height * .86,
          size.width * .88 + inset,
          size.height + 8,
        );
      canvas.drawPath(contour, contourPaint);
    }
  }

  @override
  bool shouldRepaint(_CampusPatternPainter oldDelegate) =>
      oldDelegate.style != style || oldDelegate.color != color;
}
