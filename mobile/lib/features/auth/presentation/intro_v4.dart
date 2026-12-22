import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../../../core/theme/v4.dart';
import '../../../core/theme/display_preferences.dart';
import '../../../core/widgets/unipath_brand.dart';
import '../../../core/widgets/service_feedback.dart';
import '../application/auth_controller.dart';

class IntroStorage {
  static const _key = 'unipath_intro_v4';
  static const _channel = MethodChannel('id.ac.unp.unipath/install');
  final _storage = const FlutterSecureStorage();
  Future<bool> shouldIntroduce() async {
    try {
      if (await _storage.read(key: _key) != null ||
          await _storage.containsKey(key: DisplayStorage.key)) {
        return false;
      }
      return await _channel.invokeMethod<bool>('isFreshInstall') == true;
    } catch (_) {
      // Tidak mengganggu instalasi lama jika status pemasangan tidak tersedia.
      return false;
    }
  }

  Future<void> complete() => _storage.write(key: _key, value: 'done');
}

final initialIntroProvider = Provider((_) => false);
final introStorageProvider = Provider((_) => IntroStorage());
final introProvider = NotifierProvider<IntroController, bool>(
  IntroController.new,
);

class IntroController extends Notifier<bool> {
  @override
  bool build() {
    ref.listen(authControllerProvider, (_, s) {
      if (state &&
          (s.user != null || s.expired || s.isGuest || s.sessionCheckFailed)) {
        state = false;
        ref.read(introStorageProvider).complete().catchError((Object _) {});
      }
    });
    final s = ref.read(authControllerProvider);
    return ref.read(initialIntroProvider) &&
        s.user == null &&
        !s.isGuest &&
        !s.expired &&
        !s.sessionCheckFailed;
  }

  Future<void> finish() async {
    await ref.read(introStorageProvider).complete();
    if (ref.mounted) state = false;
  }
}

class StartupIntro extends StatefulWidget {
  const StartupIntro({super.key});
  @override
  State<StartupIntro> createState() => _StartupIntroState();
}

class _StartupIntroState extends State<StartupIntro>
    with SingleTickerProviderStateMixin {
  late final _motion = AnimationController(
    vsync: this,
    duration: const Duration(seconds: 1),
  );
  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (MediaQuery.disableAnimationsOf(context)) {
      _motion.value = 1;
    } else if (_motion.isDismissed && !_motion.isAnimating) {
      _motion.forward();
    }
  }

  @override
  void dispose() {
    _motion.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final reduced = MediaQuery.disableAnimationsOf(context);
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light.copyWith(
        systemNavigationBarColor: const Color(0xff241a41),
      ),
      child: Scaffold(
        backgroundColor: const Color(0xff241a41),
        body: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              child: Semantics(
                label: 'UniPath. Memeriksa sesi...',
                child: ExcludeSemantics(
                  child: AnimatedBuilder(
                    animation: _motion,
                    builder: (context, logo) {
                      final time = _motion.value;
                      final text = const Interval(
                        .52,
                        .78,
                        curve: Curves.easeOut,
                      ).transform(time);
                      return Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          SizedBox(
                            height: 130,
                            width: 420,
                            child: CustomPaint(
                              painter: reduced ? null : _RoutePainter(time),
                              child: Center(
                                child: Opacity(
                                  opacity: const Interval(
                                    .26,
                                    .52,
                                  ).transform(time),
                                  child: logo,
                                ),
                              ),
                            ),
                          ),
                          Transform.translate(
                            offset: Offset(0, (1 - text) * 16),
                            child: Opacity(
                              opacity: text,
                              child: const Column(
                                children: [
                                  Text(
                                    'UniPath',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 38,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  Text(
                                    'Fakultas Teknik  ·  UNP',
                                    style: TextStyle(color: Color(0xffd8d0f7)),
                                  ),
                                ],
                              ),
                            ),
                          ),
                          SizedBox(
                            height: 54,
                            child: Center(
                              child: time == 1
                                  ? const Text(
                                      'Memeriksa sesi...',
                                      style: TextStyle(color: Colors.white70),
                                    )
                                  : null,
                            ),
                          ),
                        ],
                      );
                    },
                    child: const UniPathMark(size: 100),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _RoutePainter extends CustomPainter {
  const _RoutePainter(this.t);
  final double t;
  @override
  void paint(Canvas canvas, Size s) {
    final p = Paint()
      ..color = const Color(0x667f6bf2)
      ..strokeWidth = 2
      ..style = PaintingStyle.stroke;
    final w = s.width / 2;
    for (int i = 0; i < 2; i++) {
      canvas.save();
      if (i == 1) {
        canvas.translate(s.width, s.height);
        canvas.rotate(3.14159265);
      }
      final path = Path()
        ..moveTo(0, 26)
        ..lineTo(w * .36, 26)
        ..quadraticBezierTo(w * .45, 26, w * .45, 44)
        ..lineTo(w * .45, 87)
        ..quadraticBezierTo(w * .45, 105, w * .55, 105)
        ..lineTo(w - 52, 105);
      canvas.drawPath(path, p);
      final metric = path.computeMetrics().first;
      final pos = metric
          .getTangentForOffset(metric.length * Curves.easeOut.transform(t))
          ?.position;
      if (pos != null) {
        canvas.drawCircle(pos, 4, Paint()..color = const Color(0xffcdc1ff));
      }
      canvas.restore();
    }
  }

  @override
  bool shouldRepaint(_RoutePainter old) => t != old.t;
}

class OnboardingV4 extends StatefulWidget {
  const OnboardingV4({required this.onDone, super.key});
  final Future<void> Function() onDone;
  @override
  State<OnboardingV4> createState() => _OnboardingState();
}

class _OnboardingState extends State<OnboardingV4> {
  static const pages = [
    (
      'NAVIGASI KAMPUS',
      'Jelajahi kampus tanpa kebingungan.',
      'Cari ruangan, ikuti rute di denah, atau coba simulasi AR berbasis foto menuju Lab Multimedia FTK61.',
    ),
    (
      'ASISTEN KAMPUS',
      'Temukan jawaban bersama Asisten Kampus AI.',
      'Setelah masuk, tanyakan lokasi atau agenda. Kamu yang menentukan kapan AI eksternal boleh digunakan.',
    ),
    (
      'LAYANAN MAHASISWA',
      'Semua layanan kampus dalam satu genggaman.',
      'Cari ruang, ajukan reservasi, laporkan fasilitas, dan telusuri barang hilang.',
    ),
  ];
  final controller = PageController();
  int index = 0;
  bool busy = false;
  @override
  void dispose() {
    controller.dispose();
    super.dispose();
  }

  Future<void> done() async {
    if (busy) return;
    setState(() => busy = true);
    try {
      await widget.onDone();
    } catch (_) {
      if (mounted) {
        setState(() => busy = false);
        ScaffoldMessenger.of(context).showSnackBar(
          serviceFeedback(
            context,
            'Pengenalan belum tersimpan. Coba lagi.',
            FeedbackTone.error,
          ),
        );
      }
    }
  }

  void go(int i) {
    if (MediaQuery.disableAnimationsOf(context)) {
      controller.jumpToPage(i);
    } else {
      controller.animateToPage(
        i,
        duration: const Duration(milliseconds: 220),
        curve: Curves.easeOut,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = V4.theme(
      context,
      brightness: MediaQuery.platformBrightnessOf(context),
    );
    final c = theme.colorScheme;
    final large = MediaQuery.textScalerOf(context).scale(16) > 22;
    return Theme(
      data: theme,
      child: Scaffold(
        body: SafeArea(
          child: Column(
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
                child: Row(
                  children: [
                    const UniPathMark(size: 32),
                    const SizedBox(width: 8),
                    if (!large)
                      const Text(
                        'UniPath',
                        style: TextStyle(
                          fontWeight: FontWeight.w800,
                          fontSize: 19,
                        ),
                      ),
                    const Spacer(),
                    SizedBox(
                      height: 52,
                      child: index < 2
                          ? TextButton(
                              onPressed: busy ? null : done,
                              child: const Text('Lewati'),
                            )
                          : null,
                    ),
                  ],
                ),
              ),
              Expanded(
                child: PageView.builder(
                  controller: controller,
                  itemCount: 3,
                  onPageChanged: (n) => setState(() => index = n),
                  itemBuilder: (ctx, i) {
                    final p = pages[i];
                    return LayoutBuilder(
                      builder: (_, box) => ListView(
                        key: PageStorageKey('intro-$i'),
                        padding: const EdgeInsets.symmetric(horizontal: 20),
                        children: [
                          SizedBox(
                            height: (box.maxHeight * .56).clamp(124, 406),
                            child: Center(child: _IntroArt(i)),
                          ),
                          Text(
                            p.$1,
                            style: TextStyle(
                              color: c.primary,
                              fontSize: 12,
                              fontWeight: FontWeight.w800,
                              letterSpacing: .6,
                            ),
                          ),
                          const SizedBox(height: 12),
                          Semantics(
                            header: true,
                            child: Text(
                              p.$2,
                              style: const TextStyle(
                                fontSize: 29,
                                height: 1.29,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ),
                          const SizedBox(height: 16),
                          Text(
                            p.$3,
                            style: TextStyle(
                              fontSize: 16,
                              height: 1.5,
                              color: c.onSurfaceVariant,
                            ),
                          ),
                          const SizedBox(height: 12),
                        ],
                      ),
                    );
                  },
                ),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 8, 20, 20),
                child: Column(
                  children: [
                    Semantics(
                      liveRegion: true,
                      label: 'Halaman ${index + 1} dari 3',
                      child: ExcludeSemantics(
                        child: Row(
                          children: [
                            for (int i = 0; i < 3; i++)
                              Container(
                                width: index == i ? 30 : 8,
                                height: 8,
                                margin: const EdgeInsets.only(right: 8),
                                decoration: BoxDecoration(
                                  color: index == i ? c.primary : c.outline,
                                  borderRadius: BorderRadius.circular(8),
                                ),
                              ),
                            const Spacer(),
                            Text(
                              large ? '${index + 1}/3' : '0${index + 1}  /  03',
                              style: TextStyle(
                                color: c.onSurfaceVariant,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        if (index > 0) ...[
                          IconButton.outlined(
                            tooltip: 'Kembali',
                            constraints: const BoxConstraints.tightFor(
                              width: 52,
                              height: 52,
                            ),
                            onPressed: busy ? null : () => go(index - 1),
                            icon: const Icon(Icons.arrow_back),
                          ),
                          const SizedBox(width: 12),
                        ],
                        Expanded(
                          child: FilledButton(
                            onPressed: busy
                                ? null
                                : index == 2
                                ? done
                                : () => go(index + 1),
                            child: Text(
                              index == 2 ? 'Mulai sekarang' : 'Lanjut',
                              textAlign: TextAlign.center,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _IntroArt extends StatelessWidget {
  const _IntroArt(this.i);
  final int i;
  @override
  Widget build(BuildContext context) {
    final c = Theme.of(context).colorScheme;
    Widget art(String name, double x, double y, double w) => Positioned(
      left: x,
      top: y,
      width: w,
      child: SvgPicture.asset('assets/$name.svg'),
    );
    return ExcludeSemantics(
      child: FittedBox(
        child: SizedBox(
          width: 350,
          height: 300,
          child: DecoratedBox(
            decoration: BoxDecoration(
              gradient: RadialGradient(
                colors: [
                  c.primary.withValues(alpha: .12),
                  c.primary.withValues(alpha: 0),
                ],
              ),
            ),
            child: MediaQuery.withNoTextScaling(
              child: Stack(
                children: [
                  if (i == 0) art('branding/auth-campus', 0, 10, 350),
                  if (i == 1) ...[
                    art('care_v4/building', 12, 18, 125),
                    Positioned(
                      right: 0,
                      top: 56,
                      child: Material(
                        elevation: 3,
                        color: c.surface,
                        borderRadius: BorderRadius.circular(20),
                        child: const Padding(
                          padding: EdgeInsets.all(18),
                          child: Text(
                            'Ada agenda besok?',
                            style: TextStyle(
                              fontWeight: FontWeight.w800,
                              fontSize: 16,
                            ),
                          ),
                        ),
                      ),
                    ),
                    Positioned(
                      left: 25,
                      top: 155,
                      child: Material(
                        elevation: 4,
                        color: c.surface,
                        borderRadius: BorderRadius.circular(22),
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Row(
                            children: [
                              SvgPicture.asset(
                                'assets/home_v4/calendar.svg',
                                width: 66,
                              ),
                              const SizedBox(width: 8),
                              const Text(
                                'Agenda kampus',
                                style: TextStyle(fontWeight: FontWeight.w800),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                    Positioned(
                      right: 6,
                      top: 125,
                      child: Container(
                        width: 68,
                        height: 68,
                        padding: const EdgeInsets.all(13),
                        decoration: BoxDecoration(
                          color: const Color(0xff4338ca),
                          borderRadius: BorderRadius.circular(24),
                        ),
                        child: Image.asset(
                          'assets/branding/unipath-symbol.png',
                        ),
                      ),
                    ),
                  ],
                  if (i == 2) ...[
                    art('home_v4/bag', 70, 40, 215),
                    art('home_v4/calendar', 205, 4, 104),
                    art('home_v4/kit', 175, 143, 150),
                    art('home_v4/desk', 12, 132, 126),
                  ],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
