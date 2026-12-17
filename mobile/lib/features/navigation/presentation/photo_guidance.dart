import 'dart:math' as math;

import 'package:flutter/material.dart';

// AR-MM/web/scenes.js. Coordinates relative to the uncropped 960 × 1280 photos.
typedef GuidanceScene = ({
  String instruction,
  Offset near,
  Offset far,
  double width,
  double tip,
  double degrees,
  double depth,
  int count,
});
const guidanceScenes = <GuidanceScene>[
  (
    instruction: 'Ikuti jalur halaman',
    near: Offset(0.71, 0.694),
    far: Offset(0.718, 0.552),
    width: 0.1,
    tip: 0.049,
    degrees: 3,
    depth: 0.28,
    count: 4,
  ),
  (
    instruction: 'Masuk melalui lobi',
    near: Offset(0.49, 0.695),
    far: Offset(0.513, 0.588),
    width: 0.205,
    tip: 0.088,
    degrees: 0,
    depth: 0.36,
    count: 4,
  ),
  (
    instruction: 'Naiki tangga',
    near: Offset(0.55, 0.695),
    far: Offset(0.535, 0.469),
    width: 0.207,
    tip: 0.099,
    degrees: -4,
    depth: 0.64,
    count: 4,
  ),
  (
    instruction: 'Ikuti belokan tangga',
    near: Offset(0.613, 0.695),
    far: Offset(0.48, 0.505),
    width: 0.19,
    tip: 0.079,
    degrees: -19,
    depth: 0.61,
    count: 4,
  ),
  (
    instruction: 'Lewati area terbuka',
    near: Offset(0.477, 0.695),
    far: Offset(0.46, 0.557),
    width: 0.207,
    tip: 0.075,
    degrees: -3,
    depth: 0.34,
    count: 4,
  ),
  (
    instruction: 'Ikuti koridor',
    near: Offset(0.48, 0.695),
    far: Offset(0.533, 0.485),
    width: 0.192,
    tip: 0.041,
    degrees: 4,
    depth: 0.42,
    count: 4,
  ),
  (
    instruction: 'Dekati area laboratorium',
    near: Offset(0.459, 0.69),
    far: Offset(0.488, 0.636),
    width: 0.117,
    tip: 0.07,
    degrees: 7,
    depth: 0.37,
    count: 2,
  ),
  (
    instruction: 'Pintu Lab. Multimedia',
    near: Offset(0.55, 0.445),
    far: Offset(0.55, 0.445),
    width: 0.13,
    tip: 0.13,
    degrees: 0,
    depth: 1,
    count: 0,
  ),
];

double smoothStep(double t) => t * t * (3 - 2 * t);

class PhotoGuidance extends CustomPainter {
  const PhotoGuidance(this.scene, this.progress, this.alignment, this.reduced);
  final int scene;
  final double progress;
  final Alignment alignment;
  final bool reduced;
  static const _indigo = Color(0xff5741df);
  static const _white = Color(0xfffaf9ff);
  static final _arrow = Path()
    ..moveTo(-49, 8)
    ..lineTo(0, -50)
    ..lineTo(49, 8)
    ..lineTo(19, 8)
    ..lineTo(19, 47)
    ..lineTo(-19, 47)
    ..lineTo(-19, 8)
    ..close();
  static final _chevron = Path()
    ..moveTo(-50, 4)
    ..lineTo(0, -35)
    ..lineTo(50, 4)
    ..lineTo(50, 34)
    ..lineTo(0, -3)
    ..lineTo(-50, 34)
    ..close();
  static final _frame = Path()
    ..moveTo(432, 1090)
    ..lineTo(432, 344)
    ..lineTo(693, 242)
    ..lineTo(693, 953);
  static final _pin = Path()
    ..quadraticBezierTo(-58, -60, -58, -98)
    ..arcToPoint(const Offset(58, -98), radius: const Radius.circular(58))
    ..quadraticBezierTo(58, -60, 0, 0)
    ..close();
  static final _stairs = Path()
    ..moveTo(-32, 25)
    ..lineTo(-10, 25)
    ..lineTo(-10, 3)
    ..lineTo(12, 3)
    ..lineTo(12, -19)
    ..lineTo(33, -19)
    ..moveTo(-30, 0)
    ..lineTo(-2, -28)
    ..moveTo(-26, -28)
    ..lineTo(-2, -28)
    ..lineTo(-2, -6);
  static final _turn = Path()
    ..moveTo(22, 26)
    ..lineTo(22, -2)
    ..quadraticBezierTo(22, -19, 5, -19)
    ..lineTo(-27, -19)
    ..moveTo(-7, -38)
    ..lineTo(-27, -19)
    ..lineTo(-7, 1);

  Rect photoRect(Size size) {
    final scale = math.max(size.width / 960, size.height / 1280);
    return alignment.inscribe(
      Size(960 * scale, 1280 * scale),
      Offset.zero & size,
    );
  }

  @override
  void paint(Canvas canvas, Size size) {
    final rect = photoRect(size);
    canvas.save();
    canvas.clipRect(Offset.zero & size);
    canvas.translate(rect.left, rect.top);
    canvas.scale(rect.width / 960);
    final fill = Paint();
    final stroke = Paint()
      ..style = PaintingStyle.stroke
      ..strokeJoin = StrokeJoin.round
      ..strokeCap = StrokeCap.round;
    void shape(Path path, Color face, Color edge, double width) {
      canvas.drawPath(path, fill..color = face);
      canvas.drawPath(
        path,
        stroke
          ..color = edge
          ..strokeWidth = width,
      );
    }

    final cfg = guidanceScenes[scene];
    if (scene == 7) {
      canvas.drawPath(
        _frame,
        stroke
          ..strokeWidth = 15
          ..color = const Color(0xff433296),
      );
      canvas.drawPath(
        _frame,
        stroke
          ..strokeWidth = 6
          ..color = const Color(0xffd9d1ff),
      );
      canvas.translate(cfg.near.dx * 960, cfg.near.dy * 1280);
      if (!reduced) {
        canvas.scale(
          .72 +
              .28 * smoothStep(math.min(1, progress * 1.8)) +
              .07 * math.sin(progress * math.pi * 4) * (1 - progress),
        );
      }
      canvas.drawCircle(Offset.zero, 26, stroke..color = _white);
      shape(_pin, _indigo, Colors.white, 6);
      canvas.drawCircle(const Offset(0, -98), 20, fill..color = Colors.white);
    } else {
      for (var i = 0; i < cfg.count; i++) {
        final t = i / (cfg.count - 1);
        final r = t * (1.35 - .35 * t);
        final at = Offset.lerp(cfg.near, cfg.far, r)!;
        final w = 9.6 * (cfg.width + r * (cfg.tip - cfg.width));
        final path = i == cfg.count - 1 ? _arrow : _chevron;
        canvas.save();
        canvas.translate(at.dx * 960, at.dy * 1280);
        canvas.rotate(cfg.degrees * math.pi / 180);
        canvas.scale(w, w * cfg.depth);
        canvas.translate(0, 10);
        shape(path, const Color(0xff342586), const Color(0xffcec6ff), 3);
        canvas.translate(0, -10);
        shape(path, _indigo, _white, 4);
        if (!reduced) {
          final light = math.max(
            0.0,
            math.cos((progress * 2 - i / cfg.count) * math.pi * 2),
          );
          if (light > 0) {
            canvas.drawPath(
              path,
              fill
                ..color = const Color(0xffbfb0ff)
                    .withValues(alpha: .86 * light * light * light),
            );
          }
        }
        canvas.restore();
      }
      if (scene == 2 || scene == 3) {
        final alpha = reduced ? 1.0 : smoothStep(math.min(1, progress * 2));
        final white = Colors.white.withValues(alpha: alpha);
        canvas.translate(scene == 2 ? 525 : 432, scene == 2 ? 483 : 515);
        final panel = RRect.fromRectAndRadius(
          const Rect.fromLTWH(-54, -52, 108, 104),
          const Radius.circular(30),
        );
        canvas.drawRRect(
          panel,
          fill..color = const Color(0xff35296c).withValues(alpha: alpha),
        );
        canvas.drawRRect(
          panel,
          stroke
            ..color = white
            ..strokeWidth = 5,
        );
        canvas.drawPath(scene == 2 ? _stairs : _turn, stroke..strokeWidth = 9);
      }
    }
    canvas.restore();
  }

  @override
  bool shouldRepaint(PhotoGuidance old) =>
      old.scene != scene ||
      old.alignment != alignment ||
      old.reduced != reduced ||
      (!reduced && old.progress != progress);
}
