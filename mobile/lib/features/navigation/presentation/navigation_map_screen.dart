import 'dart:convert';
import 'dart:math' as math;
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../../../core/theme/app_tokens.dart';
import '../application/navigation_providers.dart';
import '../domain/dijkstra_service.dart';
import '../domain/navigation_models.dart';
import '../domain/qr_checkpoint.dart';
import 'map_viewport_geometry.dart';
import 'navigation_components.dart';
import 'qr_scanner_screen.dart';

class NavigationMapScreen extends ConsumerStatefulWidget {
  const NavigationMapScreen({
    required this.buildingId,
    required this.destinationNodeId,
    this.initialStartNodeId,
    super.key,
  });

  final String buildingId;
  final String destinationNodeId;
  final String? initialStartNodeId;

  @override
  ConsumerState<NavigationMapScreen> createState() =>
      _NavigationMapScreenState();
}

class _NavigationMapScreenState extends ConsumerState<NavigationMapScreen> {
  String? _startNodeId;
  String? _floorId;
  int _floorPickerRevision = 0;
  NavigationRoute? _route;
  RouteFailure? _routeFailure;

  NavigationGraph? _cachedGraph;
  String? _cachedStart;
  String? _cachedDestination;
  void _chooseStart(String nodeId) {
    setState(() => _startNodeId = nodeId);
  }

  void _resolveRoute(NavigationGraph graph, String? start) {
    if (identical(_cachedGraph, graph) &&
        _cachedStart == start &&
        _cachedDestination == widget.destinationNodeId) {
      return;
    }
    _cachedGraph = graph;
    _cachedStart = start;
    _cachedDestination = widget.destinationNodeId;
    _route = null;
    _routeFailure = null;
    if (start == null) return;
    try {
      _route = const DijkstraService().findRoute(
        graph,
        startNodeId: start,
        destinationNodeId: widget.destinationNodeId,
      );
    } on RouteException catch (error) {
      _routeFailure = error.failure;
    }
  }

  Future<void> _scanQr(NavigationGraph graph) async {
    final checkpoint = await Navigator.of(context).push<QrCheckpointResolution>(
      MaterialPageRoute(
        builder: (_) => QrScannerScreen(
          buildingId: widget.buildingId,
          graph: graph,
          repository: ref.read(navigationRepositoryProvider),
        ),
      ),
    );
    if (!mounted || checkpoint == null) return;
    setState(() => _floorId = checkpoint.floorId);
    _chooseStart(checkpoint.nodeId);
  }

  void _confirmFloorChange(
    BuildContext context,
    NavigationGraph graph,
    String floorId,
  ) {
    if (_floorId == floorId) return;
    // DropdownButtonFormField manages its own selected value; re-key it so a
    // cancelled confirmation restores the currently displayed floor.
    setState(() => _floorPickerRevision++);
    final floorLabel =
        _firstOrNull(graph.floors.where((floor) => floor.id == floorId))
            ?.label ??
        'lantai tujuan';
    showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        scrollable: true,
        title: const Text('Pindah tampilan lantai?'),
        content: Text(
          'Tampilkan segmen rute pada $floorLabel. Petunjuk tangga atau lift mengikuti data koneksi yang tersedia.',
        ),
        actions: [
          TextButton(
            style: TextButton.styleFrom(minimumSize: const Size.square(48)),
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Batal'),
          ),
          FilledButton(
            style: FilledButton.styleFrom(
              minimumSize: const Size.square(48),
              textStyle: Theme.of(dialogContext).textTheme.labelLarge,
            ),
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: const Text('Lanjutkan'),
          ),
        ],
      ),
    ).then((confirmed) {
      if (!mounted) return;
      setState(() {
        if (confirmed == true) _floorId = floorId;
        _floorPickerRevision++;
      });
    });
  }

  @override
  Widget build(BuildContext context) {
    final building = ref.watch(buildingDetailProvider(widget.buildingId));
    final graph = ref.watch(navigationGraphProvider(widget.buildingId));

    return ExplorerSurface(
      child: Scaffold(
        appBar: AppBar(title: const Text('Navigasi kampus')),
        body: SafeArea(
          child: building.when(
            loading: () => const NavigationLoading(label: 'Memuat gedung...'),
            error: (error, _) => NavigationErrorPanel(
              error: error,
              onRetry: () =>
                  ref.invalidate(buildingDetailProvider(widget.buildingId)),
            ),
            data: (buildingData) => graph.when(
              loading: () => const NavigationLoading(label: 'Memuat graph...'),
              error: (error, _) => NavigationErrorPanel(
                error: error,
                onRetry: () =>
                    ref.invalidate(navigationGraphProvider(widget.buildingId)),
              ),
              data: (graphData) {
                if (buildingData.graphVersion != graphData.graphVersion ||
                    graphData.buildingId != widget.buildingId) {
                  return _VersionMismatch(
                    onReload: () {
                      ref.invalidate(buildingDetailProvider(widget.buildingId));
                      ref.invalidate(
                        navigationGraphProvider(widget.buildingId),
                      );
                    },
                  );
                }
                final destination = _firstOrNull(
                  graphData.nodes.where(
                    (node) => node.id == widget.destinationNodeId,
                  ),
                );
                if (destination == null || !destination.active) {
                  return const _InvalidDestination();
                }
                final requestedStartId =
                    _startNodeId ?? widget.initialStartNodeId;
                final initialStartNode = requestedStartId == null
                    ? null
                    : _firstOrNull(
                        graphData.nodes.where(
                          (node) => node.id == requestedStartId,
                        ),
                      );
                final floor =
                    _firstOrNull(
                      graphData.floors.where(
                        (item) =>
                            item.id ==
                            (_floorId ??
                                initialStartNode?.floorId ??
                                destination.floorId),
                      ),
                    ) ??
                    _firstOrNull(graphData.floors);
                if (floor == null || graphData.floors.isEmpty) {
                  return const _InvalidDestination();
                }
                _floorId = floor.id;
                _resolveRoute(graphData, requestedStartId);
                return Builder(
                  builder: (explorerContext) => _NavigationMapContent(
                    building: buildingData,
                    graph: graphData,
                    floor: floor,
                    floorPickerRevision: _floorPickerRevision,
                    destination: destination,
                    startNodeId: requestedStartId,
                    route: _route,
                    routeFailure: _routeFailure,
                    onFloorChanged: (id) =>
                        _confirmFloorChange(explorerContext, graphData, id),
                    onStartSelected: (id) => _chooseStart(id),
                    onScanQr: () => _scanQr(graphData),
                    onRetry: () {
                      ref.invalidate(buildingDetailProvider(widget.buildingId));
                      ref.invalidate(
                        navigationGraphProvider(widget.buildingId),
                      );
                    },
                  ),
                );
              },
            ),
          ),
        ),
      ),
    );
  }
}

class _NavigationMapContent extends ConsumerWidget {
  const _NavigationMapContent({
    required this.building,
    required this.graph,
    required this.floor,
    required this.floorPickerRevision,
    required this.destination,
    required this.startNodeId,
    required this.route,
    required this.routeFailure,
    required this.onFloorChanged,
    required this.onStartSelected,
    required this.onScanQr,
    required this.onRetry,
  });

  final NavigationBuilding building;
  final NavigationGraph graph;
  final NavigationFloor floor;
  final int floorPickerRevision;
  final NavigationNode destination;
  final String? startNodeId;
  final NavigationRoute? route;
  final RouteFailure? routeFailure;
  final ValueChanged<String> onFloorChanged;
  final ValueChanged<String> onStartSelected;
  final VoidCallback onScanQr;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final floorplan = ref.watch(floorplanProvider(floor));
    final destinationLabel =
        _firstOrNull(
          graph.destinations
              .where((item) => item.nodeId == destination.id)
              .map((item) => item.label),
        ) ??
        destination.name ??
        'Tujuan';
    final destinationCode = _firstOrNull(
      graph.destinations
          .where((item) => item.nodeId == destination.id)
          .map((item) => item.code),
    );
    final floorLabels = {for (final item in graph.floors) item.id: item.label};
    final nextTransition = route == null
        ? null
        : _firstOrNull(
            route!.floorTransitions.where(
              (item) => item.fromFloorId == floor.id,
            ),
          );

    return LayoutBuilder(
      builder: (context, constraints) {
        // Layout controls outside the gesture surface. Scroll the guidance
        // independently at large text sizes so the map keeps usable space.
        return Padding(
          padding: const EdgeInsets.symmetric(vertical: 4),
          child: Column(
            children: [
              ConstrainedBox(
                constraints: BoxConstraints(
                  maxHeight: constraints.maxHeight * .24,
                ),
                child: SingleChildScrollView(
                  child: _MapHeader(
                    isSimulation: building.isSimulation || graph.isSimulation,
                    floor: floor,
                    floors: graph.floors,
                    pickerRevision: floorPickerRevision,
                    onFloorChanged: onFloorChanged,
                  ),
                ),
              ),
              const SizedBox(height: AppSpacing.x2),
              Expanded(
                child: floorplan.when(
                  loading: () =>
                      const NavigationLoading(label: 'Memuat denah...'),
                  error: (error, _) => SingleChildScrollView(
                    child: NavigationErrorPanel(
                      error: error,
                      onRetry: onRetry,
                      compact: true,
                    ),
                  ),
                  data: (asset) => NavigationFloorplanCanvas(
                    asset: asset,
                    floor: floor,
                    graph: graph,
                    isSimulation: building.isSimulation || graph.isSimulation,
                    startNodeId: startNodeId,
                    destinationNodeId: destination.id,
                    route: route,
                    onStartSelected: onStartSelected,
                  ),
                ),
              ),
              const SizedBox(height: AppSpacing.x2),
              ConstrainedBox(
                constraints: BoxConstraints(
                  maxHeight: math.min(
                    312,
                    constraints.maxHeight *
                        (constraints.maxHeight < 600 ? .33 : .4),
                  ),
                ),
                child: SingleChildScrollView(
                  child: _RouteSheet(
                    destinationLabel: destinationLabel,
                    destinationCode: destinationCode,
                    isSimulation: building.isSimulation || graph.isSimulation,
                    startNodeId: startNodeId,
                    route: route,
                    routeFailure: routeFailure,
                    floorLabel: floorLabels[floor.id] ?? floor.label,
                    nextTransition: nextTransition,
                    nextFloorLabel: nextTransition == null
                        ? null
                        : floorLabels[nextTransition.toFloorId],
                    onFloorChanged: onFloorChanged,
                    onScanQr: onScanQr,
                  ),
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _MapHeader extends StatelessWidget {
  const _MapHeader({
    required this.isSimulation,
    required this.floor,
    required this.floors,
    required this.pickerRevision,
    required this.onFloorChanged,
  });

  final bool isSimulation;
  final NavigationFloor floor;
  final List<NavigationFloor> floors;
  final int pickerRevision;
  final ValueChanged<String> onFloorChanged;

  @override
  Widget build(BuildContext context) => Material(
    color: Theme.of(context).colorScheme.surface,
    elevation: AppElevation.l1,
    borderRadius: BorderRadius.circular(AppRadius.card),
    child: Padding(
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.x3,
        vertical: AppSpacing.x2,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (floors.length == 2 &&
              MediaQuery.sizeOf(context).width >= 360 &&
              MediaQuery.textScalerOf(context).scale(14) <= 17 &&
              floors.every((item) => item.label.length <= 14))
            Row(
              children: [
                for (final item in floors)
                  Expanded(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                      child: Semantics(
                        selected: item.id == floor.id,
                        child: TextButton(
                          style: TextButton.styleFrom(
                            minimumSize: const Size(48, 48),
                            backgroundColor: item.id == floor.id
                                ? Theme.of(context).colorScheme.primary
                                      .withValues(alpha: .14)
                                : Theme.of(context).scaffoldBackgroundColor,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(14),
                            ),
                          ),
                          onPressed: () => onFloorChanged(item.id),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                item.label,
                                style: TextStyle(
                                  fontWeight: item.id == floor.id
                                      ? FontWeight.w800
                                      : FontWeight.w500,
                                ),
                              ),
                              const SizedBox(height: 3),
                              Container(
                                width: 20,
                                height: 3,
                                color: item.id == floor.id
                                    ? Theme.of(context).colorScheme.primary
                                    : Colors.transparent,
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ),
              ],
            )
          else
            DropdownButtonFormField<String>(
              key: ValueKey('${floor.id}-$pickerRevision'),
              initialValue: floor.id,
              isExpanded: true,
              isDense: false,
              itemHeight: null,
              decoration: const InputDecoration(
                labelText: 'Lantai',
                prefixIcon: Icon(Icons.layers_outlined),
              ),
              items: floors
                  .map(
                    (item) => DropdownMenuItem(
                      value: item.id,
                      child: Padding(
                        padding: const EdgeInsets.symmetric(
                          vertical: AppSpacing.x2,
                        ),
                        child: Text(item.label),
                      ),
                    ),
                  )
                  .toList(growable: false),
              onChanged: (value) {
                if (value != null) onFloorChanged(value);
              },
            ),
          if (isSimulation) ...[
            const SizedBox(height: AppSpacing.x2),
            Text(
              'BELUM DIVERIFIKASI',
              style: Theme.of(context).textTheme.labelSmall?.copyWith(
                color: AppColors.warningFor(Theme.of(context).brightness),
              ),
            ),
          ],
        ],
      ),
    ),
  );
}

class NavigationFloorplanCanvas extends StatefulWidget {
  const NavigationFloorplanCanvas({
    super.key,
    required this.asset,
    required this.floor,
    required this.graph,
    required this.isSimulation,
    required this.startNodeId,
    required this.destinationNodeId,
    required this.route,
    required this.onStartSelected,
    this.onMapTap,
    this.selectedNodeId,
    this.showAllNodes = false,
    this.allowMissingDimensions = false,
  });

  final FloorplanAsset asset;
  final NavigationFloor floor;
  final NavigationGraph graph;
  final bool isSimulation;
  final String? startNodeId;
  final String destinationNodeId;
  final NavigationRoute? route;
  final ValueChanged<String> onStartSelected;
  final ValueChanged<Offset>? onMapTap;
  final String? selectedNodeId;
  final bool showAllNodes;
  final bool allowMissingDimensions;

  @override
  State<NavigationFloorplanCanvas> createState() =>
      _NavigationFloorplanCanvasState();
}

class _NavigationFloorplanCanvasState extends State<NavigationFloorplanCanvas> {
  final TransformationController _transformController =
      TransformationController();
  late double? _imageAspectRatio;

  @override
  void initState() {
    super.initState();
    _imageAspectRatio = _readImageAspectRatio(widget.asset);
  }

  @override
  void didUpdateWidget(covariant NavigationFloorplanCanvas oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.floor.id != widget.floor.id) {
      _transformController.value = Matrix4.identity();
    }
    if (!identical(oldWidget.asset.bytes, widget.asset.bytes) ||
        oldWidget.asset.contentType != widget.asset.contentType) {
      _imageAspectRatio = _readImageAspectRatio(widget.asset);
    }
  }

  double? _readImageAspectRatio(FloorplanAsset asset) {
    try {
      if (asset.contentType == 'image/svg+xml') {
        final source = utf8.decode(asset.bytes);
        final root = RegExp(
          r'<svg\b[^>]*>',
          caseSensitive: false,
          dotAll: true,
        ).firstMatch(source)?.group(0);
        if (root == null) return null;
        final width = RegExp(
          r'''\bwidth\s*=\s*["']([0-9]+(?:\.[0-9]+)?)(?:px)?["']''',
          caseSensitive: false,
        ).firstMatch(root)?.group(1);
        final height = RegExp(
          r'''\bheight\s*=\s*["']([0-9]+(?:\.[0-9]+)?)(?:px)?["']''',
          caseSensitive: false,
        ).firstMatch(root)?.group(1);
        if (width != null && height != null) {
          return _validAspectRatio(double.parse(width), double.parse(height));
        }
        final viewBox = RegExp(
          r'''viewBox\s*=\s*["']([^"']+)["']''',
          caseSensitive: false,
        ).firstMatch(root)?.group(1);
        if (viewBox == null) return null;
        final values = viewBox.trim().split(RegExp(r'[\s,]+'));
        if (values.length != 4) return null;
        final viewBoxWidth = double.tryParse(values[2]);
        final viewBoxHeight = double.tryParse(values[3]);
        if (viewBoxWidth == null || viewBoxHeight == null) return null;
        return _validAspectRatio(viewBoxWidth, viewBoxHeight);
      }

      final bytes = asset.bytes;
      final data = ByteData.sublistView(bytes);
      if (asset.contentType == 'image/png') {
        if (bytes.length < 24 ||
            bytes[0] != 0x89 ||
            bytes[1] != 0x50 ||
            bytes[2] != 0x4e ||
            bytes[3] != 0x47 ||
            String.fromCharCodes(bytes.sublist(12, 16)) != 'IHDR') {
          return null;
        }
        return _validAspectRatio(
          data.getUint32(16, Endian.big),
          data.getUint32(20, Endian.big),
        );
      }
      if (asset.contentType == 'image/jpeg') {
        if (bytes.length < 4 || bytes[0] != 0xff || bytes[1] != 0xd8) {
          return null;
        }
        var offset = 2;
        while (offset + 3 < bytes.length) {
          if (bytes[offset] != 0xff) return null;
          while (offset < bytes.length && bytes[offset] == 0xff) {
            offset++;
          }
          if (offset >= bytes.length) return null;
          final marker = bytes[offset++];
          if (marker == 0xd9 || marker == 0xda) break;
          if (marker == 0x01 || (marker >= 0xd0 && marker <= 0xd7)) {
            continue;
          }
          if (offset + 2 > bytes.length) return null;
          final length = data.getUint16(offset, Endian.big);
          if (length < 2 || offset + length > bytes.length) return null;
          if ({
                0xc0,
                0xc1,
                0xc2,
                0xc3,
                0xc5,
                0xc6,
                0xc7,
                0xc9,
                0xca,
                0xcb,
                0xcd,
                0xce,
                0xcf,
              }.contains(marker) &&
              length >= 7) {
            return _validAspectRatio(
              data.getUint16(offset + 5, Endian.big),
              data.getUint16(offset + 3, Endian.big),
            );
          }
          offset += length;
        }
        return null;
      }
      if (asset.contentType == 'image/webp') {
        if (bytes.length < 30 ||
            String.fromCharCodes(bytes.sublist(0, 4)) != 'RIFF' ||
            String.fromCharCodes(bytes.sublist(8, 12)) != 'WEBP') {
          return null;
        }
        final chunk = String.fromCharCodes(bytes.sublist(12, 16));
        if (chunk == 'VP8X') {
          return _validAspectRatio(
            1 + bytes[24] + (bytes[25] << 8) + (bytes[26] << 16),
            1 + bytes[27] + (bytes[28] << 8) + (bytes[29] << 16),
          );
        }
        if (chunk == 'VP8L' && bytes[20] == 0x2f) {
          return _validAspectRatio(
            1 + bytes[21] + ((bytes[22] & 0x3f) << 8),
            1 +
                (bytes[22] >> 6) +
                (bytes[23] << 2) +
                ((bytes[24] & 0x0f) << 10),
          );
        }
        if (chunk == 'VP8 ' &&
            bytes[23] == 0x9d &&
            bytes[24] == 0x01 &&
            bytes[25] == 0x2a) {
          return _validAspectRatio(
            data.getUint16(26, Endian.little) & 0x3fff,
            data.getUint16(28, Endian.little) & 0x3fff,
          );
        }
      }
      return null;
    } catch (_) {
      return null;
    }
  }

  double? _validAspectRatio(num width, num height) {
    if (width <= 0 || height <= 0) return null;
    final ratio = width / height;
    return ratio.isFinite && ratio > 0 ? ratio : null;
  }

  @override
  void dispose() {
    _transformController.dispose();
    super.dispose();
  }

  void _zoomIn(Size viewport) {
    final currentScale = _transformController.value.getMaxScaleOnAxis();
    final nextScale = math.min(currentScale + 0.25, 2.5);
    if (nextScale <= currentScale) return;

    final factor = nextScale / currentScale;
    final center = Offset(viewport.width / 2, viewport.height / 2);
    _transformController.value = Matrix4.identity()
      ..translateByDouble(center.dx, center.dy, 0, 1)
      ..scaleByDouble(factor, factor, 1, 1)
      ..translateByDouble(-center.dx, -center.dy, 0, 1)
      ..multiply(_transformController.value);
  }

  @override
  Widget build(BuildContext context) {
    final width = widget.floor.widthM;
    final height = widget.floor.heightM;
    if (!widget.allowMissingDimensions &&
        (width == null || height == null || width <= 0 || height <= 0)) {
      return const Center(child: Text('Dimensi denah belum tersedia.'));
    }

    final aspectRatio = _imageAspectRatio;
    if (aspectRatio == null || !aspectRatio.isFinite || aspectRatio <= 0) {
      return const Center(child: Text('Denah tidak dapat ditampilkan.'));
    }
    return LayoutBuilder(
      builder: (context, constraints) {
        final viewport = Size(constraints.maxWidth, constraints.maxHeight);
        final geometry = MapViewportGeometry.contain(viewport, aspectRatio);
        return Stack(
          fit: StackFit.expand,
          children: [
            InteractiveViewer(
              transformationController: _transformController,
              constrained: true,
              minScale: 1,
              maxScale: 2.5,
              boundaryMargin: EdgeInsets.zero,
              child: GestureDetector(
                behavior: HitTestBehavior.opaque,
                onTapUp: (details) {
                  if (!geometry.contentRect.contains(details.localPosition)) {
                    return;
                  }
                  final candidate =
                      widget.graph.nodes
                          .where(
                            (node) =>
                                node.active && node.floorId == widget.floor.id,
                          )
                          .map(
                            (node) => (
                              node: node,
                              point: geometry.mapPoint(node.x, node.y),
                            ),
                          )
                          .where(
                            (item) =>
                                (item.point - details.localPosition).distance <=
                                28,
                          )
                          .toList()
                        ..sort(
                          (a, b) => (a.point - details.localPosition).distance
                              .compareTo(
                                (b.point - details.localPosition).distance,
                              ),
                        );
                  if (candidate.isNotEmpty) {
                    widget.onStartSelected(candidate.first.node.id);
                  } else {
                    widget.onMapTap?.call(
                      geometry.normalizedPoint(details.localPosition),
                    );
                  }
                },
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    RepaintBoundary(
                      child: _FloorplanImage(
                        asset: widget.asset,
                        label: widget.isSimulation
                            ? 'Denah ${widget.floor.label}, belum diverifikasi di lapangan'
                            : 'Denah ${widget.floor.label}',
                      ),
                    ),
                    CustomPaint(
                      painter: _RouteOverlayPainter(
                        graph: widget.graph,
                        floorId: widget.floor.id,
                        geometry: geometry,
                        startNodeId: widget.startNodeId,
                        destinationNodeId: widget.destinationNodeId,
                        route: widget.route,
                        selectedNodeId: widget.selectedNodeId,
                        showAllNodes: widget.showAllNodes,
                      ),
                      size: viewport,
                    ),
                  ],
                ),
              ),
            ),
            Positioned(
              top: AppSpacing.x2,
              right: AppSpacing.x2,
              child: Column(
                children: [
                  _MapActionButton(
                    tooltip: 'Perbesar denah',
                    icon: Icons.add_rounded,
                    onPressed: () => _zoomIn(viewport),
                  ),
                  const SizedBox(height: AppSpacing.x2),
                  _MapActionButton(
                    tooltip: 'Sesuaikan denah ke layar',
                    icon: Icons.fit_screen_rounded,
                    onPressed: () {
                      _transformController.value = Matrix4.identity();
                    },
                  ),
                ],
              ),
            ),
          ],
        );
      },
    );
  }
}

class _FloorplanImage extends StatelessWidget {
  const _FloorplanImage({required this.asset, required this.label});

  final FloorplanAsset asset;
  final String label;

  @override
  Widget build(BuildContext context) {
    final image = asset.contentType == 'image/svg+xml'
        ? SvgPicture.memory(
            asset.bytes,
            fit: BoxFit.contain,
            alignment: Alignment.center,
            semanticsLabel: label,
            errorBuilder: (context, error, stackTrace) =>
                const Center(child: Text('Denah tidak dapat ditampilkan.')),
          )
        : Image.memory(
            asset.bytes,
            fit: BoxFit.contain,
            alignment: Alignment.center,
            semanticLabel: label,
            errorBuilder: (context, error, stackTrace) =>
                const Center(child: Text('Denah tidak dapat ditampilkan.')),
          );

    return image;
  }
}

class _MapActionButton extends StatelessWidget {
  const _MapActionButton({
    required this.tooltip,
    required this.icon,
    required this.onPressed,
  });

  final String tooltip;
  final IconData icon;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) => SizedBox(
    width: AppSizes.touchTarget,
    height: AppSizes.touchTarget,
    child: Material(
      color: AppColors.surface,
      elevation: AppElevation.l1,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      child: IconButton(
        tooltip: tooltip,
        onPressed: onPressed,
        icon: Icon(icon, color: AppColors.brandDeep),
      ),
    ),
  );
}

class _RouteOverlayPainter extends CustomPainter {
  const _RouteOverlayPainter({
    required this.graph,
    required this.floorId,
    required this.geometry,
    required this.startNodeId,
    required this.destinationNodeId,
    required this.route,
    this.selectedNodeId,
    this.showAllNodes = false,
  });

  final NavigationGraph graph;
  final String floorId;
  final MapViewportGeometry geometry;
  final String? startNodeId;
  final String destinationNodeId;
  final NavigationRoute? route;
  final String? selectedNodeId;
  final bool showAllNodes;

  @override
  void paint(Canvas canvas, Size size) {
    final nodes = {for (final node in graph.nodes) node.id: node};
    final edges = {for (final edge in graph.edges) edge.id: edge};
    final routePaint = Paint()
      ..color = const Color(0xff4338ca)
      ..strokeWidth = 5
      ..strokeCap = StrokeCap.round
      ..style = PaintingStyle.stroke;

    if (showAllNodes) {
      final authoredEdgePaint = Paint()
        ..color = AppColors.textMuted
        ..strokeWidth = 2.5
        ..strokeCap = StrokeCap.round;
      for (final edge in graph.edges.where((edge) => edge.active)) {
        final source = nodes[edge.source];
        final target = nodes[edge.target];
        if (source == null ||
            target == null ||
            !source.active ||
            !target.active ||
            source.floorId != floorId ||
            target.floorId != floorId) {
          continue;
        }
        final from = geometry.mapPoint(source.x, source.y);
        final to = geometry.mapPoint(target.x, target.y);
        canvas.drawLine(from, to, authoredEdgePaint);
        _drawArrow(canvas, from, to, authoredEdgePaint.color);
        if (edge.bidirectional) {
          _drawArrow(canvas, to, from, authoredEdgePaint.color);
        }
      }
    }

    if (route != null) {
      for (var index = 0; index < route!.edgePath.length; index++) {
        final source = nodes[route!.nodePath[index]];
        final target = nodes[route!.nodePath[index + 1]];
        final edge = edges[route!.edgePath[index]];
        if (source == null ||
            target == null ||
            edge == null ||
            source.floorId != floorId ||
            target.floorId != floorId) {
          continue;
        }
        final from = geometry.mapPoint(source.x, source.y);
        final to = geometry.mapPoint(target.x, target.y);
        canvas.drawLine(
          from,
          to,
          Paint()
            ..color = Colors.white
            ..strokeWidth = 9
            ..strokeCap = StrokeCap.round,
        );
        canvas.drawLine(from, to, routePaint);
        _drawArrow(canvas, from, to, routePaint.color);
      }
    }

    if (!showAllNodes) {
      final dot = Paint()..color = const Color(0xff766c99);
      final halo = Paint()..color = Colors.white;
      for (final node in graph.nodes.where(
        (n) => n.active && n.floorId == floorId,
      )) {
        final point = geometry.mapPoint(node.x, node.y);
        canvas.drawCircle(point, 4, halo);
        canvas.drawCircle(point, 3, dot);
      }
    }
    if (showAllNodes) {
      for (final node in graph.nodes.where(
        (node) => node.active && node.floorId == floorId,
      )) {
        _drawMarker(
          canvas,
          geometry.mapPoint(node.x, node.y),
          node.id,
          node.type == 'junction' ? AppColors.info : AppColors.brandDeep,
          node.type == 'junction',
          selected: node.id == selectedNodeId,
        );
      }
    }

    final start = startNodeId == null ? null : nodes[startNodeId];
    if (start?.floorId == floorId) {
      _drawMarker(
        canvas,
        geometry.mapPoint(start!.x, start.y),
        'A',
        const Color(0xff08765c),
        false,
        selected: start.id == selectedNodeId,
      );
    }
    final destination = nodes[destinationNodeId];
    if (destination?.floorId == floorId) {
      _drawMarker(
        canvas,
        geometry.mapPoint(destination!.x, destination.y),
        'B',
        const Color(0xff4338ca),
        true,
        selected: destination.id == selectedNodeId,
      );
    }
  }

  void _drawArrow(Canvas canvas, Offset from, Offset to, Color color) {
    final vector = to - from;
    if (vector.distance < 18) return;
    final direction = vector / vector.distance;
    final normal = Offset(-direction.dy, direction.dx);
    final tip = from + vector * 0.62;
    final base = tip - direction * 12;
    final paint = Paint()
      ..color = color
      ..strokeWidth = 3
      ..strokeCap = StrokeCap.round;
    canvas.drawLine(tip, base + normal * 6, paint);
    canvas.drawLine(tip, base - normal * 6, paint);
  }

  void _drawMarker(
    Canvas canvas,
    Offset center,
    String label,
    Color color,
    bool diamond, {
    bool selected = false,
  }) {
    final markerPaint = Paint()..color = color;
    final haloPaint = Paint()..color = Colors.white;
    if (selected) {
      canvas.drawCircle(
        center,
        22,
        Paint()
          ..color = AppColors.warning
          ..style = PaintingStyle.stroke
          ..strokeWidth = 3,
      );
    }
    if (diamond) {
      final halo = Path()
        ..moveTo(center.dx, center.dy - 17)
        ..lineTo(center.dx + 17, center.dy)
        ..lineTo(center.dx, center.dy + 17)
        ..lineTo(center.dx - 17, center.dy)
        ..close();
      final shape = Path()
        ..moveTo(center.dx, center.dy - 13)
        ..lineTo(center.dx + 13, center.dy)
        ..lineTo(center.dx, center.dy + 13)
        ..lineTo(center.dx - 13, center.dy)
        ..close();
      canvas.drawPath(halo, haloPaint);
      canvas.drawPath(shape, markerPaint);
    } else {
      canvas.drawCircle(center, 17, haloPaint);
      canvas.drawCircle(center, 13, markerPaint);
    }
    final text = TextPainter(
      text: TextSpan(
        text: label,
        style: const TextStyle(
          fontFamily: 'Plus Jakarta Sans',
          color: Colors.white,
          fontSize: 11,
          fontWeight: FontWeight.w800,
        ),
      ),
      textDirection: TextDirection.ltr,
    )..layout();
    text.paint(canvas, center - Offset(text.width / 2, text.height / 2));
  }

  @override
  bool shouldRepaint(covariant _RouteOverlayPainter oldDelegate) =>
      oldDelegate.graph != graph ||
      oldDelegate.floorId != floorId ||
      oldDelegate.startNodeId != startNodeId ||
      oldDelegate.destinationNodeId != destinationNodeId ||
      oldDelegate.route != route ||
      oldDelegate.selectedNodeId != selectedNodeId ||
      oldDelegate.showAllNodes != showAllNodes ||
      oldDelegate.geometry.contentRect != geometry.contentRect;
}

class _RouteSheet extends StatelessWidget {
  const _RouteSheet({
    required this.destinationLabel,
    required this.destinationCode,
    required this.isSimulation,
    required this.startNodeId,
    required this.route,
    required this.routeFailure,
    required this.floorLabel,
    required this.nextTransition,
    required this.nextFloorLabel,
    required this.onFloorChanged,
    required this.onScanQr,
  });

  final String destinationLabel;
  final String? destinationCode;
  final bool isSimulation;
  final String? startNodeId;
  final NavigationRoute? route;
  final RouteFailure? routeFailure;
  final String floorLabel;
  final FloorTransition? nextTransition;
  final String? nextFloorLabel;
  final ValueChanged<String> onFloorChanged;
  final VoidCallback onScanQr;

  @override
  Widget build(BuildContext context) => Material(
    color: Theme.of(context).colorScheme.surface,
    elevation: AppElevation.l2,
    borderRadius: BorderRadius.circular(AppRadius.card),
    child: Padding(
      padding: const EdgeInsets.fromLTRB(20, 12, 20, 16),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Tujuan',
            style: Theme.of(context).textTheme.labelLarge?.copyWith(
              color: Theme.of(context).colorScheme.primary,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: AppSpacing.x1),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (destinationCode != null)
                      Text(
                        destinationCode!,
                        style: TextStyle(
                          color: Theme.of(context).colorScheme.primary,
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                          letterSpacing: .7,
                        ),
                      ),
                    Text(
                      destinationLabel,
                      style: Theme.of(context).textTheme.titleLarge
                          ?.copyWith(fontWeight: FontWeight.w800),
                    ),
                  ],
                ),
              ),
              if (route != null)
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: AppSpacing.x2,
                    vertical: AppSpacing.x1,
                  ),
                  decoration: BoxDecoration(
                    color: Theme.of(context).colorScheme.secondaryContainer,
                    borderRadius: BorderRadius.circular(99),
                  ),
                  child: Text(
                    '${route!.nodePath.length} TITIK',
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.onSecondaryContainer,
                      fontSize: 10,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: AppSpacing.x1),
          const Wrap(
            spacing: AppSpacing.x3,
            children: [Text('A: titik awal'), Text('B: tujuan')],
          ),
          if (startNodeId == null)
            const Text('Ketuk node pada denah untuk memilih titik awal manual.')
          else if (routeFailure != null)
            Text(_routeFailureMessage(routeFailure!))
          else if (route != null && route!.nodePath.length == 1)
            const Text('Kamu berada di titik tujuan.')
          else if (route != null) ...[
            Text(
              isSimulation
                  ? 'Rute konseptual · $floorLabel'
                  : 'Rute ditemukan · ${route!.totalWeight.toStringAsFixed(0)} m · $floorLabel',
              style: TextStyle(
                color: Theme.of(context).colorScheme.onSurfaceVariant,
                fontWeight: FontWeight.w600,
              ),
            ),
            if (nextTransition != null) ...[
              const SizedBox(height: AppSpacing.x2),
              Text(
                'Lanjut ke ${nextFloorLabel ?? 'lantai berikutnya'} melalui ${nextTransition!.connectionType == 'lift' ? 'lift' : 'tangga'}.',
              ),
              const SizedBox(height: AppSpacing.x2),
              FilledButton.icon(
                style: FilledButton.styleFrom(
                  minimumSize: const Size(double.infinity, 52),
                ),
                onPressed: nextFloorLabel == null
                    ? null
                    : () => onFloorChanged(nextTransition!.toFloorId),
                icon: const Icon(Icons.stairs_outlined),
                label: Text('Tampilkan ${nextFloorLabel ?? 'lantai tujuan'}'),
              ),
            ],
          ],
          const SizedBox(height: AppSpacing.x2),
          OutlinedButton.icon(
            onPressed: onScanQr,
            style: OutlinedButton.styleFrom(
              minimumSize: const Size(double.infinity, 52),
            ),
            icon: const Icon(Icons.qr_code_scanner_rounded),
            label: const Text('Pindai QR posisi awal'),
          ),
          if (isSimulation) ...[
            const SizedBox(height: AppSpacing.x2),
            Text(
              'Denah dan rute bersifat konseptual. Jarak belum diukur di lapangan.',
              style: TextStyle(
                color: Theme.of(context).colorScheme.onSurfaceVariant,
                fontSize: 12,
              ),
            ),
          ],
        ],
      ),
    ),
  );
}

String _routeFailureMessage(RouteFailure failure) => switch (failure) {
  RouteFailure.invalidGraph => 'Graph tidak valid. Muat ulang data navigasi.',
  RouteFailure.invalidStart => 'Pilih titik awal yang aktif pada denah.',
  RouteFailure.invalidDestination => 'Tujuan ini tidak lagi tersedia.',
  RouteFailure.unreachable => 'Rute tidak tersedia untuk titik awal ini.',
};

T? _firstOrNull<T>(Iterable<T> values) {
  final iterator = values.iterator;
  return iterator.moveNext() ? iterator.current : null;
}

class _VersionMismatch extends StatelessWidget {
  const _VersionMismatch({required this.onReload});

  final VoidCallback onReload;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.all(AppSpacing.x4),
    child: Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        const Text(
          'Versi gedung dan graph berubah. Muat ulang sebelum menghitung rute.',
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: AppSpacing.x3),
        FilledButton(onPressed: onReload, child: const Text('Muat ulang')),
      ],
    ),
  );
}

class _InvalidDestination extends StatelessWidget {
  const _InvalidDestination();

  @override
  Widget build(BuildContext context) => const Center(
    child: Padding(
      padding: EdgeInsets.all(AppSpacing.x4),
      child: Text('Tujuan navigasi tidak tersedia pada graph ini.'),
    ),
  );
}
