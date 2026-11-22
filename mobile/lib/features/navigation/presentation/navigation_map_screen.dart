import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../../../core/theme/app_tokens.dart';
import '../application/navigation_providers.dart';
import '../domain/dijkstra_service.dart';
import '../domain/navigation_models.dart';
import 'map_viewport_geometry.dart';
import 'navigation_components.dart';

class NavigationMapScreen extends ConsumerStatefulWidget {
  const NavigationMapScreen({
    required this.buildingId,
    required this.destinationNodeId,
    super.key,
  });

  final String buildingId;
  final String destinationNodeId;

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

  void _chooseStart(NavigationGraph graph, String nodeId) {
    setState(() {
      _startNodeId = nodeId;
      try {
        _route = const DijkstraService().findRoute(
          graph,
          startNodeId: nodeId,
          destinationNodeId: widget.destinationNodeId,
        );
        _routeFailure = null;
      } on RouteException catch (error) {
        _route = null;
        _routeFailure = error.failure;
      }
    });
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
        title: const Text('Pindah tampilan lantai?'),
        content: Text(
          'Tampilkan segmen rute pada $floorLabel. Ikuti petunjuk tangga atau lift pada rute simulasi.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Batal'),
          ),
          FilledButton(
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

    return Scaffold(
      appBar: AppBar(title: const Text('Peta dan petunjuk rute')),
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
                    ref.invalidate(navigationGraphProvider(widget.buildingId));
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
              final floor =
                  _firstOrNull(
                    graphData.floors.where(
                      (item) => item.id == (_floorId ?? destination.floorId),
                    ),
                  ) ??
                  _firstOrNull(graphData.floors);
              if (floor == null || graphData.floors.isEmpty) {
                return const _InvalidDestination();
              }
              _floorId = floor.id;

              return _NavigationMapContent(
                building: buildingData,
                graph: graphData,
                floor: floor,
                floorPickerRevision: _floorPickerRevision,
                destination: destination,
                startNodeId: _startNodeId,
                route: _route,
                routeFailure: _routeFailure,
                onFloorChanged: (id) =>
                    _confirmFloorChange(context, graphData, id),
                onStartSelected: (id) => _chooseStart(graphData, id),
                onRetry: () {
                  ref.invalidate(buildingDetailProvider(widget.buildingId));
                  ref.invalidate(navigationGraphProvider(widget.buildingId));
                },
              );
            },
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
    final floorLabels = {for (final item in graph.floors) item.id: item.label};
    final nextTransition = route == null
        ? null
        : _firstOrNull(
            route!.floorTransitions.where(
              (item) => item.fromFloorId == floor.id,
            ),
          );

    return Stack(
      fit: StackFit.expand,
      children: [
        floorplan.when(
          loading: () => const NavigationLoading(label: 'Memuat denah...'),
          error: (error, _) => Padding(
            padding: const EdgeInsets.all(AppSpacing.x4),
            child: NavigationErrorPanel(error: error, onRetry: onRetry),
          ),
          data: (asset) => _InteractiveFloorplan(
            asset: asset,
            floor: floor,
            graph: graph,
            startNodeId: startNodeId,
            destinationNodeId: destination.id,
            route: route,
            onStartSelected: onStartSelected,
          ),
        ),
        Positioned(
          top: AppSpacing.x3,
          left: AppSpacing.x3,
          right: AppSpacing.x3,
          child: _MapHeader(
            isSimulation: building.isSimulation || graph.isSimulation,
            floor: floor,
            floors: graph.floors,
            pickerRevision: floorPickerRevision,
            onFloorChanged: onFloorChanged,
          ),
        ),
        Positioned(
          left: AppSpacing.x3,
          right: AppSpacing.x3,
          bottom: AppSpacing.x3,
          child: _RouteSheet(
            destinationLabel: destinationLabel,
            startNodeId: startNodeId,
            route: route,
            routeFailure: routeFailure,
            floorLabel: floorLabels[floor.id] ?? floor.label,
            nextTransition: nextTransition,
            nextFloorLabel: nextTransition == null
                ? null
                : floorLabels[nextTransition.toFloorId],
            onFloorChanged: onFloorChanged,
          ),
        ),
      ],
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
    color: AppColors.surface.withValues(alpha: 0.97),
    elevation: 1,
    borderRadius: BorderRadius.circular(AppRadius.card),
    child: Padding(
      padding: const EdgeInsets.all(AppSpacing.x3),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          if (isSimulation) const SimulationBadge(),
          const SizedBox(height: AppSpacing.x2),
          DropdownButtonFormField<String>(
            key: ValueKey('${floor.id}-$pickerRevision'),
            initialValue: floor.id,
            decoration: const InputDecoration(
              labelText: 'Lantai denah',
              isDense: true,
              contentPadding: EdgeInsets.symmetric(
                horizontal: AppSpacing.x3,
                vertical: AppSpacing.x2,
              ),
            ),
            items: floors
                .map(
                  (item) =>
                      DropdownMenuItem(value: item.id, child: Text(item.label)),
                )
                .toList(growable: false),
            onChanged: (value) {
              if (value != null) onFloorChanged(value);
            },
          ),
        ],
      ),
    ),
  );
}

class _InteractiveFloorplan extends StatelessWidget {
  const _InteractiveFloorplan({
    required this.asset,
    required this.floor,
    required this.graph,
    required this.startNodeId,
    required this.destinationNodeId,
    required this.route,
    required this.onStartSelected,
  });

  final FloorplanAsset asset;
  final NavigationFloor floor;
  final NavigationGraph graph;
  final String? startNodeId;
  final String destinationNodeId;
  final NavigationRoute? route;
  final ValueChanged<String> onStartSelected;

  @override
  Widget build(BuildContext context) {
    final width = floor.widthM;
    final height = floor.heightM;
    if (width == null || height == null || width <= 0 || height <= 0) {
      return const Center(child: Text('Dimensi denah belum tersedia.'));
    }

    return LayoutBuilder(
      builder: (context, constraints) {
        final viewport = Size(constraints.maxWidth, constraints.maxHeight);
        final geometry = MapViewportGeometry.contain(viewport, width / height);
        return GestureDetector(
          behavior: HitTestBehavior.opaque,
          onTapUp: (details) {
            if (!geometry.contentRect.contains(details.localPosition)) return;
            final candidate =
                graph.nodes
                    .where((node) => node.active && node.floorId == floor.id)
                    .map(
                      (node) => (
                        node: node,
                        point: geometry.mapPoint(node.x, node.y),
                      ),
                    )
                    .where(
                      (item) =>
                          (item.point - details.localPosition).distance <= 28,
                    )
                    .toList()
                  ..sort(
                    (a, b) => (a.point - details.localPosition).distance
                        .compareTo((b.point - details.localPosition).distance),
                  );
            if (candidate.isNotEmpty) onStartSelected(candidate.first.node.id);
          },
          child: Stack(
            fit: StackFit.expand,
            children: [
              SvgPicture.memory(
                asset.bytes,
                fit: BoxFit.contain,
                alignment: Alignment.center,
                semanticsLabel: 'Denah ${floor.label}, data simulasi',
                errorBuilder: (context, error, stackTrace) => const Center(
                  child: Text('Denah SVG tidak dapat ditampilkan.'),
                ),
              ),
              CustomPaint(
                painter: _RouteOverlayPainter(
                  graph: graph,
                  floorId: floor.id,
                  geometry: geometry,
                  startNodeId: startNodeId,
                  destinationNodeId: destinationNodeId,
                  route: route,
                ),
                size: viewport,
              ),
            ],
          ),
        );
      },
    );
  }
}

class _RouteOverlayPainter extends CustomPainter {
  const _RouteOverlayPainter({
    required this.graph,
    required this.floorId,
    required this.geometry,
    required this.startNodeId,
    required this.destinationNodeId,
    required this.route,
  });

  final NavigationGraph graph;
  final String floorId;
  final MapViewportGeometry geometry;
  final String? startNodeId;
  final String destinationNodeId;
  final NavigationRoute? route;

  @override
  void paint(Canvas canvas, Size size) {
    final nodes = {for (final node in graph.nodes) node.id: node};
    final edges = {for (final edge in graph.edges) edge.id: edge};
    final routePaint = Paint()
      ..color = AppColors.route
      ..strokeWidth = 5
      ..strokeCap = StrokeCap.round
      ..style = PaintingStyle.stroke;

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
        canvas.drawLine(from, to, routePaint);
        _drawArrow(canvas, from, to, routePaint.color);
      }
    }

    final start = startNodeId == null ? null : nodes[startNodeId];
    if (start?.floorId == floorId) {
      _drawMarker(
        canvas,
        geometry.mapPoint(start!.x, start.y),
        'A',
        AppColors.routeStart,
        false,
      );
    }
    final destination = nodes[destinationNodeId];
    if (destination?.floorId == floorId) {
      _drawMarker(
        canvas,
        geometry.mapPoint(destination!.x, destination.y),
        'B',
        AppColors.routeDestination,
        true,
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
    bool diamond,
  ) {
    final markerPaint = Paint()..color = color;
    final haloPaint = Paint()..color = Colors.white;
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
      oldDelegate.geometry.contentRect != geometry.contentRect;
}

class _RouteSheet extends StatelessWidget {
  const _RouteSheet({
    required this.destinationLabel,
    required this.startNodeId,
    required this.route,
    required this.routeFailure,
    required this.floorLabel,
    required this.nextTransition,
    required this.nextFloorLabel,
    required this.onFloorChanged,
  });

  final String destinationLabel;
  final String? startNodeId;
  final NavigationRoute? route;
  final RouteFailure? routeFailure;
  final String floorLabel;
  final FloorTransition? nextTransition;
  final String? nextFloorLabel;
  final ValueChanged<String> onFloorChanged;

  @override
  Widget build(BuildContext context) => Material(
    color: AppColors.surface,
    elevation: 3,
    borderRadius: BorderRadius.circular(AppRadius.sheet),
    child: Padding(
      padding: const EdgeInsets.all(AppSpacing.x4),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Tujuan: $destinationLabel',
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: Theme.of(context).textTheme.titleMedium
                ?.copyWith(fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: AppSpacing.x1),
          if (startNodeId == null)
            const Text('Ketuk node pada denah untuk memilih titik awal manual.')
          else if (routeFailure != null)
            Text(_routeFailureMessage(routeFailure!))
          else if (route != null && route!.nodePath.length == 1)
            const Text('Kamu berada di titik tujuan.')
          else if (route != null) ...[
            Text(
              '${route!.totalWeight.toStringAsFixed(0)} m · ${route!.nodePath.length} titik · $floorLabel',
              style: const TextStyle(color: AppColors.textSecondary),
            ),
            if (nextTransition != null) ...[
              const SizedBox(height: AppSpacing.x2),
              Text(
                'Lanjut ke ${nextFloorLabel ?? 'lantai berikutnya'} melalui ${nextTransition!.connectionType == 'lift' ? 'lift' : 'tangga'}.',
              ),
              const SizedBox(height: AppSpacing.x2),
              OutlinedButton.icon(
                onPressed: nextFloorLabel == null
                    ? null
                    : () => onFloorChanged(nextTransition!.toFloorId),
                icon: const Icon(Icons.stairs_outlined),
                label: Text('Tampilkan ${nextFloorLabel ?? 'lantai tujuan'}'),
              ),
            ],
          ],
          const SizedBox(height: AppSpacing.x2),
          const Text(
            'SIMULASI · Jarak mengikuti bobot graph, bukan pengukuran lapangan.',
            style: TextStyle(color: AppColors.textSecondary, fontSize: 12),
          ),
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
