import 'dart:async';

import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/v4.dart';
import '../../../core/theme/app_tokens.dart';
import '../data/navigation_repository.dart';
import '../domain/navigation_models.dart';
import '../domain/qr_checkpoint.dart';

typedef QrScannerPreviewBuilder = Widget Function(
  BuildContext context,
  ValueChanged<String> onCode,
);

class QrScannerScreen extends StatefulWidget {
  const QrScannerScreen({
    required this.buildingId,
    required this.graph,
    required this.repository,
    this.previewBuilder,
    super.key,
  });

  final String buildingId;
  final NavigationGraph graph;
  final NavigationRepository repository;
  final QrScannerPreviewBuilder? previewBuilder;

  @override
  State<QrScannerScreen> createState() => _QrScannerScreenState();
}

class _QrScannerScreenState extends State<QrScannerScreen>
    with WidgetsBindingObserver {
  bool _leaving = false;
  bool _pending = false;
  Future<void>? _stopping;
  @override
  void initState() {
    super.initState();
    if (widget.previewBuilder == null) {
      WidgetsBinding.instance.addObserver(this);
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (_leaving || !_controller.value.hasCameraPermission) return;
    if (state == AppLifecycleState.inactive) {
      _stopping = _stopCamera();
    }
    if (state == AppLifecycleState.resumed &&
        !_resolving &&
        _message == null &&
        !_permissionDenied) {
      unawaited(_retry());
    }
  }

  final MobileScannerController _controller = MobileScannerController(
    detectionSpeed: DetectionSpeed.noDuplicates,
    formats: const [BarcodeFormat.qrCode],
  );

  bool _resolving = false;
  bool _permissionDenied = false;
  bool _cameraErrorReported = false;
  String? _message;

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _leaving = true;
    unawaited(_controller.dispose());
    super.dispose();
  }

  void _onCode(String code) {
    if (_leaving ||
        !mounted ||
        _message != null ||
        _resolving ||
        _permissionDenied) {
      return;
    }
    setState(() {
      _resolving = true;
      _message = null;
    });
    if (widget.previewBuilder == null) _stopping = _stopCamera();
    unawaited(_resolveCode(code));
  }

  Future<void> _stopCamera() async {
    try {
      await _controller.stop();
    } on MobileScannerException {
      // The scanner may still be initializing when a result arrives.
    }
  }

  Future<void> _resolveCode(String code) async {
    try {
      final checkpoint = await widget.repository.resolveQr(code);
      checkpoint.validateForGraph(
        widget.graph,
        selectedBuildingId: widget.buildingId,
      );
      if (!mounted || _leaving || ModalRoute.isCurrentOf(context) != true) {
        return;
      }
      _leaving = true;
      Navigator.of(context).pop(checkpoint);
    } on FormatException {
      _showFailure(
        'QR tidak dikenali. Coba pindai ulang atau pilih posisi manual.',
      );
    } on QrResolutionValidationException catch (error) {
      _showFailure(_validationMessage(error.issue));
    } on ApiException catch (error) {
      _showFailure(_apiMessage(error));
    } catch (_) {
      _showFailure(
        'Checkpoint belum dapat diperiksa. Coba lagi atau pilih posisi manual.',
      );
    }
  }

  void _showFailure(String message) {
    if (!mounted) return;
    setState(() {
      _resolving = false;
      _message = message;
    });
  }

  Future<void> _retry() async {
    if (_pending || _leaving) return;
    _pending = true;
    await _stopping;
    if (!mounted || _leaving || _resolving) {
      _pending = false;
      return;
    }

    setState(() {
      _resolving = false;
      _permissionDenied = false;
      _cameraErrorReported = false;
      _message = null;
    });
    try {
      if (widget.previewBuilder == null) await _controller.start();
    } on MobileScannerException catch (error) {
      if (mounted) {
        setState(() {
          _permissionDenied =
              error.errorCode == MobileScannerErrorCode.permissionDenied;
          _message = _permissionDenied ? null : 'Kamera tidak dapat digunakan. Coba lagi atau pilih posisi manual.';
        });
      }
    }
    _pending = false;
  }

  void _chooseManual() {
    if (_leaving) return;
    _leaving = true;
    Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    final preview =
        widget.previewBuilder?.call(context, _onCode) ??
        MobileScanner(
          controller: _controller,
          onDetect: (capture) {
            for (final barcode in capture.barcodes) {
              if (barcode.format == BarcodeFormat.qrCode &&
                  barcode.rawValue != null) {
                _onCode(barcode.rawValue!);
                break;
              }
            }
          },
          errorBuilder: (context, error) {
            if (!_cameraErrorReported) {
              _cameraErrorReported = true;
              WidgetsBinding.instance.addPostFrameCallback((_) {
                if (!mounted) return;
                setState(() {
                  _permissionDenied =
                      error.errorCode ==
                      MobileScannerErrorCode.permissionDenied;
                  _resolving = false;
                  _message = _permissionDenied ? null : 'Kamera tidak dapat digunakan. Coba lagi atau pilih posisi manual.';
                });
              });
            }
            return const SizedBox.expand();
          },
        );

    final theme = V4.theme(context, brightness: Brightness.dark);
    final typography = theme.textTheme;
    return Theme(
      data: theme,
      child: Scaffold(
        backgroundColor: const Color(0xff151326),
        body: SafeArea(
          child: Stack(
            fit: StackFit.expand,
            children: [
              Positioned.fill(child: preview),
              Positioned.fill(
                child: IgnorePointer(
                  child: DecoratedBox(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topCenter,
                        end: Alignment.bottomCenter,
                        colors: [
                          Colors.black.withValues(alpha: .48),
                          Colors.transparent,
                          Colors.transparent,
                          Colors.black.withValues(alpha: .62),
                        ],
                        stops: const [0, .24, .56, 1],
                      ),
                    ),
                  ),
                ),
              ),
              LayoutBuilder(
                builder: (context, constraints) {
                  final frameSize = (constraints.maxHeight * .33).clamp(
                    100.0,
                    270.0,
                  );
                  return SingleChildScrollView(
                    child: ConstrainedBox(
                      constraints: BoxConstraints(
                        minHeight: constraints.maxHeight,
                      ),
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Padding(
                            padding: const EdgeInsets.fromLTRB(
                              AppSpacing.x3,
                              AppSpacing.x2,
                              AppSpacing.x4,
                              0,
                            ),
                            child: Row(
                              children: [
                                IconButton.filledTonal(
                                  tooltip: 'Tutup pemindai',
                                  onPressed: _chooseManual,
                                  style: IconButton.styleFrom(
                                    minimumSize: const Size.square(
                                      AppSizes.touchTarget,
                                    ),
                                    backgroundColor: Colors.white.withValues(
                                      alpha: .18,
                                    ),
                                    foregroundColor: Colors.white,
                                  ),
                                  icon: const Icon(Icons.close_rounded),
                                ),
                                const SizedBox(width: AppSpacing.x2),
                                Expanded(
                                  child: Text(
                                    'Pindai checkpoint',
                                    style: typography.titleLarge?.copyWith(
                                      color: Colors.white,
                                      fontSize: 20,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: AppSpacing.x4),
                          if (_permissionDenied)
                            _CameraNotice(
                              icon: Icons.no_photography_outlined,
                              title: 'Izin kamera belum tersedia',
                              message: 'Izinkan kamera untuk memindai checkpoint. Kamu tetap dapat menentukan posisi dari denah.',
                              actionLabel: 'Coba izin kamera lagi',
                              onAction: _retry,
                            )
                          else ...[
                            SizedBox.square(
                              dimension: frameSize,
                              child: CustomPaint(painter: const _ScanCorners()),
                            ),
                            const SizedBox(height: AppSpacing.x5),
                            Padding(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 40,
                              ),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  if (_resolving) ...[
                                    const SizedBox.square(
                                      dimension: 20,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                        color: Colors.white,
                                      ),
                                    ),
                                    const SizedBox(height: AppSpacing.x2),
                                  ],
                                  Semantics(
                                    liveRegion: _resolving,
                                    child: Text(
                                      _resolving ? 'Memeriksa checkpoint...' : 'Arahkan kamera ke QR checkpoint gedung ini.',
                                      textAlign: TextAlign.center,
                                      style: typography.bodyLarge?.copyWith(
                                        color: Colors.white,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            if (!_resolving && _message == null)
                              const Padding(
                                padding: EdgeInsets.symmetric(horizontal: 20),
                                child: Text(
                                  'QR menetapkan titik awal satu kali. Posisi tidak dilacak.',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(
                                    fontSize: 13,
                                    color: Colors.white,
                                  ),
                                ),
                              ),
                            if (_message != null) ...[
                              const SizedBox(height: AppSpacing.x3),
                              Padding(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: AppSpacing.x5,
                                ),
                                child: Semantics(
                                  liveRegion: true,
                                  child: Text(
                                    _message!,
                                    textAlign: TextAlign.center,
                                    style: typography.bodyMedium?.copyWith(
                                      color: Colors.white,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ),
                              ),
                              const SizedBox(height: AppSpacing.x2),
                              OutlinedButton.icon(
                                onPressed: _retry,
                                style: OutlinedButton.styleFrom(
                                  minimumSize: const Size(
                                    48,
                                    AppSizes.touchTarget,
                                  ),
                                  foregroundColor: Colors.white,
                                  textStyle: typography.labelLarge,
                                  side: const BorderSide(color: Colors.white70),
                                ),
                                icon: const Icon(Icons.refresh_rounded),
                                label: const Text('Coba pindai lagi'),
                              ),
                            ],
                          ],
                          const SizedBox(height: AppSpacing.x4),
                          Padding(
                            padding: const EdgeInsets.fromLTRB(
                              AppSpacing.x5,
                              AppSpacing.x4,
                              AppSpacing.x5,
                              AppSpacing.x4,
                            ),
                            child: SizedBox(
                              width: double.infinity,
                              child: FilledButton.icon(
                                onPressed: _chooseManual,
                                style: FilledButton.styleFrom(
                                  minimumSize: const Size(
                                    48,
                                    AppSizes.touchTarget + 4,
                                  ),
                                  backgroundColor: AppColors.surface,
                                  textStyle: typography.labelLarge,
                                  foregroundColor: AppColors.brandDeep,
                                ),
                                icon: const Icon(Icons.touch_app_rounded),
                                label: const Text('Pilih posisi manual'),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  );
                },
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _CameraNotice extends StatelessWidget {
  const _CameraNotice({
    required this.icon,
    required this.title,
    required this.message,
    required this.actionLabel,
    required this.onAction,
  });

  final IconData icon;
  final String title;
  final String message;
  final String actionLabel;
  final VoidCallback onAction;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(horizontal: AppSpacing.x5),
    child: Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, color: Colors.white, size: 40),
        const SizedBox(height: AppSpacing.x3),
        Text(
          title,
          textAlign: TextAlign.center,
          style: Theme.of(context).textTheme.titleLarge
              ?.copyWith(color: Colors.white, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: AppSpacing.x2),
        Text(
          message,
          textAlign: TextAlign.center,
          style: const TextStyle(color: Colors.white),
        ),
        const SizedBox(height: AppSpacing.x3),
        OutlinedButton(
          onPressed: onAction,
          style: OutlinedButton.styleFrom(
            minimumSize: const Size(48, AppSizes.touchTarget),
            foregroundColor: Colors.white,
            side: const BorderSide(color: Colors.white70),
          ),
          child: Text(actionLabel),
        ),
      ],
    ),
  );
}

String _validationMessage(QrResolutionIssue issue) => switch (issue) {
  QrResolutionIssue.buildingMismatch =>
    'QR ini bukan checkpoint gedung yang sedang dibuka.',
  QrResolutionIssue.graphVersionMismatch =>
    'Peta berubah. Muat ulang data gedung sebelum memindai lagi.',
  QrResolutionIssue.floorMismatch =>
    'Lantai checkpoint tidak cocok dengan peta aktif.',
  QrResolutionIssue.nodeUnavailable =>
    'Checkpoint tidak termasuk titik aktif pada peta ini.',
};

String _apiMessage(ApiException error) {
  if (error.statusCode == 404) {
    return 'QR tidak dikenali atau checkpoint tidak aktif.';
  }
  if (error.statusCode == 429 || error.failure == ApiFailure.rateLimited) {
    return 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.';
  }
  if (error.statusCode == 503 || error.failure == ApiFailure.server) {
    return 'Checkpoint belum dapat diperiksa. Coba lagi atau pilih posisi manual.';
  }
  if (error.failure == ApiFailure.connection) {
    return 'Koneksi bermasalah. Periksa jaringan lalu coba lagi.';
  }
  return 'QR belum dapat diproses. Coba lagi atau pilih posisi manual.';
}

class _ScanCorners extends CustomPainter {
  const _ScanCorners();
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = const Color(0xffd6ccff)
      ..strokeWidth = 4
      ..strokeCap = StrokeCap.round
      ..style = PaintingStyle.stroke;
    for (final x in [0.0, size.width]) {
      for (final y in [0.0, size.height]) {
        final dx = x == 0 ? 1.0 : -1.0, dy = y == 0 ? 1.0 : -1.0;
        canvas.drawPath(
          Path()
            ..moveTo(x + dx * 36, y)
            ..lineTo(x + dx * 12, y)
            ..quadraticBezierTo(x, y, x, y + dy * 12)
            ..lineTo(x, y + dy * 36),
          paint,
        );
      }
    }
  }

  @override
  bool shouldRepaint(_ScanCorners oldDelegate) => false;
}
