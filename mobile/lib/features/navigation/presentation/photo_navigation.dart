import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../core/theme/app_tokens.dart';
import 'photo_guidance.dart';

const _room = 'Lab. Multimedia FTK61';

const _start = 'Mulai Navigasi AR';
const _demo = 'Simulasi AR · Demo lokal';

class _ArButton extends StatelessWidget {
  const _ArButton(this.onPressed);
  final VoidCallback onPressed;
  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(
      borderRadius: BorderRadius.circular(15),
      border: Border.all(color: const Color(0xffaa9aff)),
      gradient: const LinearGradient(
        begin: Alignment.topCenter,
        end: Alignment.bottomCenter,
        colors: [Color(0xff8977ff), Color(0xff614aea), Color(0xff4731bd)],
      ),
    ),
    child: TextButton(
      style: TextButton.styleFrom(
        minimumSize: const Size(0, 48),
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        foregroundColor: Colors.white,
      ),
      onPressed: onPressed,
      child: const Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Flexible(
            child: Text(
              _start,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontFamily: 'Plus Jakarta Sans',
                fontSize: 13,
                fontWeight: FontWeight.w800,
              ),
            ),
          ),
          SizedBox(width: 6),
          Icon(Icons.arrow_forward, size: 18),
        ],
      ),
    ),
  );
}

class PhotoDemoEntry extends StatelessWidget {
  const PhotoDemoEntry({this.onQr, super.key});
  final VoidCallback? onQr;
  @override
  Widget build(BuildContext context) {
    final home = onQr != null;
    void open() {
      final theme = Theme.of(context);
      Navigator.of(context).push(
        MaterialPageRoute<void>(
          builder: (_) => Theme(
            data: theme,
            child: PhotoNavigation(preview: home),
          ),
        ),
      );
    }

    return Padding(
      padding: home
          ? EdgeInsets.zero
          : const EdgeInsets.fromLTRB(20, 16, 20, 0),
      child: LayoutBuilder(
        builder: (context, c) {
          final wide =
              c.maxWidth >= 342 &&
              MediaQuery.textScalerOf(context).scale(13) <= 13.5;
          final qr = FilledButton.icon(
            style: FilledButton.styleFrom(
              backgroundColor: const Color(0xfffffdfa),
              foregroundColor: const Color(0xff30235d),
              padding: const EdgeInsets.symmetric(horizontal: 8),
              minimumSize: const Size(126, 48),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(15),
              ),
            ),
            onPressed: onQr,
            icon: const Icon(Icons.qr_code, size: 19),
            label: const Text(
              'Pindai QR',
              style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
            ),
          );
          return Material(
            color: const Color(0xff201837),
            borderRadius: BorderRadius.circular(23),
            clipBehavior: Clip.antiAlias,
            child: Stack(
              children: [
                Positioned.fill(
                  left: c.maxWidth * .39,
                  child: Image.asset(
                    'assets/photo_mm/7.webp',
                    cacheWidth:
                        (c.maxWidth *
                                .61 *
                                MediaQuery.devicePixelRatioOf(context))
                            .ceil()
                            .clamp(1, 960),
                    fit: BoxFit.cover,
                    alignment: const Alignment(0, -.55),
                    excludeFromSemantics: true,
                    errorBuilder: (_, _, _) => const SizedBox(),
                  ),
                ),
                Positioned.fill(
                  child: DecoratedBox(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        colors: [
                          const Color(0xff201837),
                          const Color(0xff201837),
                          Color(wide ? 0x66201837 : 0xaa201837),
                          const Color(0x44201837),
                        ],
                        stops: const [0, .4, .77, 1],
                      ),
                    ),
                  ),
                ),
                Material(
                  color: Colors.transparent,
                  child: InkWell(
                    onTap: open,
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(16, 14, 16, 13),
                      child: DefaultTextStyle(
                        style: const TextStyle(
                          fontFamily: 'Plus Jakarta Sans',
                          color: Colors.white,
                          height: 1.23,
                          fontWeight: FontWeight.w800,
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Row(
                              children: [
                                Icon(
                                  Icons.navigation_outlined,
                                  color: Color(0xffc4b6ff),
                                  size: 16,
                                ),
                                SizedBox(width: 6),
                                Flexible(
                                  child: Text(
                                    _demo,
                                    style: TextStyle(
                                      fontSize: 11,
                                      color: Color(0xffded6ff),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 9),
                            const Text(
                              'Lab. Multimedia',
                              style: TextStyle(fontSize: 21),
                            ),
                            const Text(
                              'FTK61',
                              style: TextStyle(
                                fontSize: 18,
                                color: Color(0xffd4caff),
                              ),
                            ),
                            if (!home) ...[
                              const SizedBox(height: 6),
                              const Text(
                                'Ikuti panah pada foto kampus.',
                                style: TextStyle(
                                  fontWeight: FontWeight.w500,
                                  fontSize: 12,
                                ),
                              ),
                            ],
                            SizedBox(height: home ? 9 : 17),
                            if (wide)
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  SizedBox(width: 178, child: _ArButton(open)),
                                  if (home) qr,
                                ],
                              )
                            else ...[
                              SizedBox(
                                width: double.infinity,
                                child: _ArButton(open),
                              ),
                              if (home) ...[
                                const SizedBox(height: 8),
                                SizedBox(width: double.infinity, child: qr),
                              ],
                            ],
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _Destination extends StatefulWidget {
  const _Destination(this.preview, this.start, this.back);
  final bool preview;
  final VoidCallback start, back;
  @override
  State<_Destination> createState() => _DestinationState();
}

class _DestinationState extends State<_Destination> {
  late bool stairs = widget.preview;
  Widget photo(bool steps) => CustomPaint(
    foregroundPainter: steps
        ? const PhotoGuidance(2, .55, Alignment.center, true)
        : null,
    child: Image.asset(
      'assets/photo_mm/${steps ? 2 : 7}.webp',
      width: double.infinity,
      height: double.infinity,
      fit: BoxFit.cover,
      excludeFromSemantics: true,
      errorBuilder: (_, _, _) =>
          const Center(child: Text('Foto tidak tersedia')),
    ),
  );
  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final bg = dark ? const Color(0xff1b1729) : const Color(0xfff9f7f4);
    return Scaffold(
      backgroundColor: bg,
      bottomNavigationBar: SafeArea(
        top: false,
        minimum: const EdgeInsets.fromLTRB(22, 10, 22, 20),
        child: _ArButton(widget.start),
      ),
      body: LayoutBuilder(
        builder: (context, c) {
          final height = (c.maxHeight - 240).clamp(215.0, 640.0);
          return SingleChildScrollView(
            child: Column(
              children: [
                SizedBox(
                  height: height,
                  child: Stack(
                    fit: StackFit.expand,
                    children: [
                      photo(stairs),
                      const DecoratedBox(
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            begin: Alignment.topCenter,
                            end: Alignment.bottomCenter,
                            colors: [
                              Color(0xa6140f27),
                              Colors.transparent,
                              Colors.transparent,
                              Color(0x70140f27),
                            ],
                            stops: [0, .24, .72, 1],
                          ),
                        ),
                      ),
                      Positioned(
                        bottom: 0,
                        left: 0,
                        right: 0,
                        height: 28,
                        child: DecoratedBox(
                          decoration: BoxDecoration(
                            color: bg,
                            borderRadius: const BorderRadius.vertical(
                              top: Radius.circular(28),
                            ),
                          ),
                        ),
                      ),
                      Positioned(
                        top: 0,
                        left: 20,
                        right: 20,
                        child: SafeArea(
                          bottom: false,
                          child: Padding(
                            padding: const EdgeInsets.only(top: 12),
                            child: Row(
                              children: [
                                IconButton.filled(
                                  style: IconButton.styleFrom(
                                    backgroundColor: const Color(0xe6231b39),
                                    minimumSize: const Size(48, 48),
                                  ),
                                  onPressed: widget.back,
                                  tooltip: 'Kembali',
                                  icon: const Icon(
                                    Icons.arrow_back,
                                    color: Colors.white,
                                  ),
                                ),
                                const SizedBox(width: 14),
                                Expanded(
                                  child: Text(
                                    stairs
                                        ? 'Pratinjau arah'
                                        : 'Tujuan unggulan',
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 22),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        _demo.toUpperCase(),
                        style: TextStyle(
                          color: dark
                              ? const Color(0xffc2b6ff)
                              : const Color(0xff5140cd),
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                          letterSpacing: .6,
                        ),
                      ),
                      const SizedBox(height: 8),
                      const Text(
                        _room,
                        style: TextStyle(
                          fontSize: 25,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      const SizedBox(height: 11),
                      Text(
                        stairs
                            ? 'Ikuti panah di setiap foto. Jeda kapan saja untuk melihat jalur lebih dekat.'
                            : 'Jelajahi rute menuju laboratorium melalui delapan foto asli dengan panduan arah.',
                        style: const TextStyle(fontSize: 15, height: 1.4),
                      ),
                      const SizedBox(height: 18),
                      Semantics(
                        button: true,
                        label: stairs ? 'Lihat foto tujuan' : 'Pratinjau arah',
                        child: InkWell(
                          onTap: () => setState(() => stairs = !stairs),
                          child: Row(
                            children: [
                              ClipRRect(
                                borderRadius: BorderRadius.circular(10),
                                child: SizedBox(
                                  width: 72,
                                  height: 54,
                                  child: photo(!stairs),
                                ),
                              ),
                              const SizedBox(width: 12),
                              const Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      'Simulasi berbasis foto',
                                      style: TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                    Text(
                                      'Tanpa kamera atau pelacakan posisi.',
                                      style: TextStyle(fontSize: 12),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),
                    ],
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class PhotoNavigation extends StatefulWidget {
  const PhotoNavigation({
    this.preview = false,
    this.startRoute = false,
    super.key,
  });
  final bool startRoute;
  final bool preview;
  @override
  State<PhotoNavigation> createState() => _PhotoNavigationState();
}

// UniPath (Copy), Android APP / Detail Ruangan MM. Image fills in prototype order.
// 2178:24009, 24087, 24128, 24168, 24208, 24249, 24290, 24332.
// Independent of the indoor graph. The old floor labels contradict the photos.
const _shots = [
  ('Halaman gedung', 3100, .79, .46),
  ('Lobi', 2600, .51, .48),
  ('Tangga pertama', 2700, .57, .32),
  ('Belokan tangga', 2600, .42, .32),
  ('Area terbuka', 2500, .64, .49),
  ('Koridor', 3300, .52, .50),
  ('Depan ruang', 2500, .64, .46),
  ('Pintu laboratorium', 3800, .46, .25),
];

enum _Stage { detail, playing, paused, finished }

class _PhotoNavigationState extends State<PhotoNavigation>
    with SingleTickerProviderStateMixin, WidgetsBindingObserver {
  late final AnimationController camera = AnimationController(
    vsync: this,
    animationBehavior: AnimationBehavior.preserve,
  )..addStatusListener(_advance);
  final photos = List.generate(
    _shots.length,
    (i) => ExactAssetImage('assets/photo_mm/$i.webp'),
  );
  int index = 7, speed = 1, epoch = 0;
  bool expanded = false, inspect = false, failed = false, ready = false;
  _Stage stage = _Stage.detail;
  bool get playing => stage == _Stage.playing;
  bool get detail => stage == _Stage.detail;
  bool get finished => stage == _Stage.finished;
  bool get active => !detail && !finished;
  @override
  void initState() {
    super.initState();
    if (widget.startRoute) {
      index = 0;
      stage = _Stage.playing;
    }
    WidgetsBinding.instance.addObserver(this);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) _prepare();
    });
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    camera.dispose();
    for (final p in photos) {
      p.evict();
    }
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state != AppLifecycleState.resumed && playing) {
      _toggle();
    }
  }

  Future<void> _prepare() async {
    final id = ++epoch;
    final next = detail ? 0 : index + 1;
    bool error = false;
    Future<void> load(int n) =>
        precacheImage(photos[n], context, onError: (_, _) => error = true);
    await Future.wait([load(index), if (next < photos.length) load(next)]);
    if (!mounted || epoch != id) return;
    // Drop the previous scene before allowing one more look-ahead decode.
    for (var i = 0; i < photos.length; i++) {
      if (i != index && i != next) {
        photos[i].evict();
      }
    }
    setState(() {
      ready = !error;
      failed = error;
    });
    if (active && ready && index + 2 < photos.length) {
      camera.addListener(_lookAhead);
    }
    if (playing && ready) _run();
  }

  // Decode during camera movement, away from the two-layer crossfade.
  // _prepare still checks the result on entry, including after a manual seek.
  void _lookAhead() {
    if (camera.value < .3 || !playing || !ready) return;
    camera.removeListener(_lookAhead);
    precacheImage(photos[index + 2], context, onError: (_, _) {});
  }

  void _run() {
    camera.duration = Duration(microseconds: _shots[index].$2 * 1000 ~/ speed);
    camera.forward();
  }

  void _seek(int n, _Stage to) {
    camera.removeListener(_lookAhead);
    camera.stop();
    setState(() {
      stage = to;
      index = n;
      ready = failed = expanded = inspect = false;
      if (detail) {
        speed = 1;
      }
      camera.value = 0;
    });
    _prepare();
  }

  void _advance(AnimationStatus s) {
    if (s != AnimationStatus.completed || !playing) return;
    if (index == _shots.length - 1) {
      // Leave playing before notifying. Rebuilds and inspection cannot replay it.
      setState(() => stage = _Stage.finished);
      HapticFeedback.lightImpact();
      return;
    }
    _seek(index + 1, _Stage.playing);
  }

  void _toggle() {
    if (!active) {
      _seek(0, _Stage.playing);
      return;
    }
    if (playing) camera.stop();
    setState(() {
      stage = playing ? _Stage.paused : _Stage.playing;
      expanded = inspect = false;
    });
    if (playing && ready) _run();
  }

  void _back() {
    if (inspect) {
      setState(() => inspect = false);
    } else if (!detail) {
      _seek(7, _Stage.detail);
    } else {
      Navigator.of(context).pop();
    }
  }

  Widget _viewport(bool reduced) {
    // The image and its paint boundary stay mounted as the camera moves.
    Widget layer(int i, {bool incoming = false}) {
      final (_, _, x, y) = _shots[i];
      final alignment = Alignment((x - .5) * 1.3, y - .5);
      final pixels = RepaintBoundary(
        child: Image(
          image: photos[i],
          fit: inspect ? BoxFit.contain : BoxFit.cover,
          alignment: inspect ? Alignment.center : alignment,
          excludeFromSemantics: true,
          errorBuilder: (_, _, _) => const ColoredBox(color: Color(0xff211b32)),
        ),
      );
      Widget frame(double p) {
        final v = reduced ? 0.0 : smoothStep(p);

        return FractionalTranslation(
          translation: Offset((.5 - x) * v * .03, 0),
          child: Transform.scale(
            scale: 1 + v * (i == 7 ? .075 : .115),
            alignment: Alignment(x * 2 - 1, y * 2 - 1),
            child: CustomPaint(
              foregroundPainter: inspect || detail || failed
                  ? null
                  : PhotoGuidance(i, p, alignment, reduced),
              child: pixels,
            ),
          ),
        );
      }

      if (detail || inspect) return frame(0);
      final hidden = incoming ? Opacity(opacity: 0, child: frame(0)) : null;
      return AnimatedBuilder(
        animation: camera,
        builder: (_, _) {
          final progress = camera.value;
          if (!incoming) return frame(i == 0 ? progress : .16 + .84 * progress);
          if (progress <= .73) return hidden!;
          final fade = smoothStep(((progress - .73) / .27).clamp(0.0, 1.0));
          return Opacity(opacity: fade, child: frame(fade * .16));
        },
      );
    }

    return RepaintBoundary(
      child: Stack(
        fit: StackFit.expand,
        children: [
          layer(index),
          if (index < 7 && !inspect && ready) layer(index + 1, incoming: true),
        ],
      ),
    );
  }

  Widget _button(String text, VoidCallback action) => DecoratedBox(
    decoration: BoxDecoration(
      borderRadius: BorderRadius.circular(16),
      gradient: const LinearGradient(
        begin: Alignment.topCenter,
        end: Alignment.bottomCenter,
        colors: [Color(0xff7665fb), Color(0xff4932cb)],
      ),
      border: Border.all(color: const Color(0x66ffffff)),
    ),
    child: TextButton(
      style: TextButton.styleFrom(
        foregroundColor: Colors.white,
        minimumSize: const Size(48, 48),
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 10),
      ),
      onPressed: action,
      child: Text(
        text,
        textAlign: TextAlign.center,
        style: const TextStyle(fontWeight: FontWeight.w800),
      ),
    ),
  );
  Widget _icon(IconData icon, String label, VoidCallback? tap) => IconButton(
    tooltip: label,
    constraints: const BoxConstraints(minHeight: 48, minWidth: 48),
    onPressed: tap,
    icon: Icon(icon),
  );
  Widget _arrival(bool dark, bool reduced) {
    final success = AppColors.successFor(
      dark ? Brightness.dark : Brightness.light,
    );
    final accent = dark ? const Color(0xffc9bbff) : AppColors.brandDeep;
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: reduced ? 1.0 : 0.0, end: 1.0),
      duration: reduced ? Duration.zero : const Duration(milliseconds: 380),
      curve: Curves.easeOutCubic,
      builder: (_, progress, child) => Transform.translate(
        offset: Offset(0, 32 * (1 - progress)),
        child: child,
      ),
      child: Material(
        color: dark ? const Color(0xff272238) : const Color(0xfffffdf9),
        borderRadius: BorderRadius.circular(24),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 20, 20, 12),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: TweenAnimationBuilder<double>(
                  tween: Tween(begin: reduced ? 1.0 : 0.0, end: 1.0),
                  duration: reduced
                      ? Duration.zero
                      : const Duration(milliseconds: 420),
                  curve: Curves.easeOutBack,
                  builder: (_, scale, child) =>
                      Transform.scale(scale: scale, child: child),
                  child: CircleAvatar(
                    radius: 26,
                    backgroundColor: success.withValues(alpha: .13),
                    child: Icon(Icons.check_rounded, color: success, size: 34),
                  ),
                ),
              ),
              const SizedBox(height: 12),
              Semantics(
                liveRegion: true,
                header: true,
                child: const Text(
                  'Anda telah sampai!',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontWeight: FontWeight.w800, fontSize: 22),
                ),
              ),
              const SizedBox(height: 4),
              Text(
                _room,
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: accent,
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 8),
              const Text(
                'Simulasi AR selesai. Posisi fisik Anda tidak dilacak.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 13, height: 1.45),
              ),
              const SizedBox(height: 16),
              _button('Selesai', _back),
              const SizedBox(height: 4),
              TextButton.icon(
                onPressed: _toggle,
                style: TextButton.styleFrom(
                  foregroundColor: accent,
                  minimumSize: const Size(48, 48),
                ),
                icon: const Icon(Icons.replay_rounded, size: 20),
                label: const Text(
                  'Ulangi Navigasi',
                  textAlign: TextAlign.center,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _panel(bool dark, bool large) {
    final accent = dark ? const Color(0xffc9bbff) : AppColors.brandDeep;
    final controls = [
      if (active)
        _icon(
          Icons.chevron_left,
          'Lokasi sebelumnya',
          index > 0 ? () => _seek(index - 1, stage) : null,
        ),
      if (active)
        _icon(
          Icons.chevron_right,
          'Lokasi berikutnya',
          index < 7 ? () => _seek(index + 1, stage) : null,
        ),
      if (active)
        TextButton(
          style: TextButton.styleFrom(
            minimumSize: const Size(48, 48),
            foregroundColor: accent,
            backgroundColor: dark
                ? const Color(0xff3a3354)
                : AppColors.brandTint,
            padding: const EdgeInsets.all(6),
          ),
          onPressed: () {
            setState(() => speed = speed == 4 ? 1 : speed * 2);
            if (playing && ready) _run();
          },
          child: Text('$speed×'),
        ),
      if (!detail && !playing)
        TextButton(
          style: TextButton.styleFrom(
            minimumSize: const Size(48, 48),
            foregroundColor: accent,
            padding: const EdgeInsets.all(6),
          ),
          onPressed: _back,
          child: const Text('Keluar'),
        ),
    ];
    final main = _button(
      detail
          ? _start
          : playing
          ? 'Jeda'
          : 'Lanjutkan',
      _toggle,
    );
    return Material(
      color: dark ? const Color(0xff272238) : const Color(0xfffffdf9),
      borderRadius: BorderRadius.circular(24),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(12, 14, 12, 12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              stage == _Stage.paused ? 'Dijeda · Simulasi AR' : 'Simulasi AR',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w800,
                color: accent,
              ),
            ),
            if (failed) ...[
              const Text('Foto tidak dapat dimuat.'),
              _button('Coba lagi', () => _seek(index, stage)),
              TextButton(onPressed: _back, child: const Text('Kembali')),
            ] else ...[
              if (!active)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 8),
                  child: Text(
                    _room,
                    style: TextStyle(fontWeight: FontWeight.w800, fontSize: 22),
                  ),
                )
              else
                TextButton(
                  style: TextButton.styleFrom(
                    padding: EdgeInsets.zero,
                    minimumSize: const Size(48, 48),
                    foregroundColor: dark
                        ? Colors.white
                        : AppColors.textPrimary,
                  ),
                  onPressed: () {
                    if (playing) _toggle();
                    setState(() => expanded = !expanded);
                  },
                  child: Row(
                    children: [
                      const Expanded(child: Text('Informasi tujuan')),
                      Icon(expanded ? Icons.expand_less : Icons.expand_more),
                    ],
                  ),
                ),
              if (!active || expanded)
                Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: Text(
                    detail
                        ? 'Demo lokal · Ikuti delapan foto asli menuju laboratorium. Tanpa pelacakan posisi.'
                        : 'Lab. Multimedia FTK61 · Rute foto tanpa pelacakan posisi. Ketuk foto saat dijeda untuk melihat gambar utuh.',
                    style: const TextStyle(fontSize: 13, height: 1.45),
                  ),
                ),
              if (large) ...[
                main,
                Wrap(alignment: WrapAlignment.spaceEvenly, children: controls),
              ] else
                Row(
                  children: [
                    if (active) controls.first,
                    Expanded(child: main),
                    ...controls.skip(active ? 1 : 0),
                  ],
                ),
            ],
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final reduced = MediaQuery.disableAnimationsOf(context);
    final large =
        MediaQuery.textScalerOf(context).scale(14) > 16 ||
        MediaQuery.sizeOf(context).width < 360;
    final previous = _shots.take(index).fold<int>(0, (sum, s) => sum + s.$2);
    return PopScope(
      canPop: detail,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _back();
      },
      child: Theme(
        data: Theme.of(context).copyWith(
          textTheme: Theme.of(context).textTheme
              .apply(fontFamily: 'Plus Jakarta Sans'),
        ),
        child: detail && !failed
            ? _Destination(widget.preview, _toggle, _back)
            : Scaffold(
                backgroundColor: const Color(0xff211b32),
                body: Stack(
                  fit: StackFit.expand,
                  children: [
                    Semantics(
                      label: _shots[index].$1,
                      button: !detail,
                      child: GestureDetector(
                        onTap: detail
                            ? null
                            : () {
                                if (playing) {
                                  _toggle();
                                } else {
                                  setState(() => inspect = !inspect);
                                }
                              },
                        child: _viewport(reduced),
                      ),
                    ),
                    if (!inspect)
                      const IgnorePointer(
                        child: DecoratedBox(
                          decoration: BoxDecoration(
                            gradient: LinearGradient(
                              begin: Alignment.topCenter,
                              end: Alignment.bottomCenter,
                              colors: [
                                Color(0xb3110e24),
                                Colors.transparent,
                                Colors.transparent,
                                Color(0xda110e24),
                              ],
                              stops: [0, .23, .55, 1],
                            ),
                          ),
                        ),
                      ),
                    SafeArea(
                      child: Padding(
                        padding: EdgeInsets.all(large ? 8 : 16),
                        child: LayoutBuilder(
                          builder: (context, size) => Column(
                            children: [
                              Row(
                                children: [
                                  IconButton.filled(
                                    style: IconButton.styleFrom(
                                      backgroundColor: const Color(0xd0201930),
                                      foregroundColor: Colors.white,
                                      minimumSize: const Size(48, 48),
                                    ),
                                    tooltip: 'Kembali',
                                    onPressed: _back,
                                    icon: const Icon(Icons.arrow_back),
                                  ),
                                  const SizedBox(width: 10),
                                  if (!inspect && !finished)
                                    const Expanded(
                                      child: Text(
                                        _room,
                                        style: TextStyle(
                                          color: Colors.white,
                                          fontSize: 16,
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                    ),
                                ],
                              ),
                              if (active && !inspect) ...[
                                Container(
                                  margin: const EdgeInsets.only(top: 10),
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 12,
                                    vertical: 8,
                                  ),
                                  decoration: BoxDecoration(
                                    color: const Color(0xdf211936),
                                    borderRadius: BorderRadius.circular(13),
                                  ),
                                  child: Row(
                                    children: [
                                      Expanded(
                                        child: Text(
                                          guidanceScenes[index].instruction,
                                          style: const TextStyle(
                                            color: Colors.white,
                                            fontWeight: FontWeight.w800,
                                          ),
                                        ),
                                      ),
                                      Text(
                                        '0${index + 1} / 08',
                                        style: const TextStyle(
                                          color: Colors.white,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                Padding(
                                  padding: const EdgeInsets.only(
                                    top: 8,
                                    bottom: 12,
                                  ),
                                  child: AnimatedBuilder(
                                    animation: camera,
                                    builder: (_, _) => LinearProgressIndicator(
                                      value:
                                          (previous +
                                              _shots[index].$2 * camera.value) /
                                          23100,
                                      color: Colors.white,
                                      backgroundColor: Colors.white38,
                                      semanticsLabel: 'Kemajuan simulasi',
                                    ),
                                  ),
                                ),
                              ],
                              Expanded(
                                child: Align(
                                  alignment: Alignment.bottomCenter,
                                  child: inspect
                                      ? null
                                      : ConstrainedBox(
                                          constraints: BoxConstraints(
                                            maxHeight: size.maxHeight * .70,
                                          ),
                                          child: SingleChildScrollView(
                                            reverse: !finished,
                                            child: finished
                                                ? _arrival(dark, reduced)
                                                : _panel(dark, large),
                                          ),
                                        ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
      ),
    );
  }
}
