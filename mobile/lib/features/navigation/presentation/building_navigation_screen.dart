import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_tokens.dart';
import '../application/navigation_providers.dart';
import '../domain/navigation_models.dart' as nav;
import '../domain/qr_checkpoint.dart';
import 'navigation_components.dart';
import 'navigation_map_screen.dart';
import 'qr_scanner_screen.dart';

class BuildingNavigationScreen extends ConsumerStatefulWidget {
  const BuildingNavigationScreen({
    required this.buildingId,
    this.highlightQr = false,
    super.key,
  });

  final String buildingId;
  final bool highlightQr;

  @override
  ConsumerState<BuildingNavigationScreen> createState() =>
      _BuildingNavigationScreenState();
}

class _BuildingNavigationScreenState
    extends ConsumerState<BuildingNavigationScreen> {
  QrCheckpointResolution? _initialCheckpoint;
  String? _selectedFloorId;

  Future<void> _scanForStart(
    nav.NavigationBuilding building,
    nav.NavigationGraph graph,
  ) async {
    final checkpoint = await Navigator.of(context).push<QrCheckpointResolution>(
      MaterialPageRoute(
        builder: (_) => QrScannerScreen(
          buildingId: building.id,
          graph: graph,
          repository: ref.read(navigationRepositoryProvider),
        ),
      ),
    );
    if (!mounted || checkpoint == null) return;
    setState(() => _initialCheckpoint = checkpoint);
  }

  @override
  Widget build(BuildContext context) {
    final building = ref.watch(buildingDetailProvider(widget.buildingId));
    final graph = ref.watch(navigationGraphProvider(widget.buildingId));

    return ExplorerSurface(
      child: Scaffold(
        appBar: AppBar(
          title: Text(building.asData?.value.name ?? 'Detail gedung'),
          actions: [
            if (widget.highlightQr)
              if (building.asData?.value case final nav.NavigationBuilding data)
                if (graph.asData?.value case final nav.NavigationGraph map)
                  if (map.buildingId == data.id &&
                      map.graphVersion == data.graphVersion)
                    IconButton(
                      tooltip: 'Pindai QR untuk posisi awal',
                      icon: const Icon(Icons.qr_code_scanner_rounded),
                      onPressed: () => _scanForStart(data, map),
                    ),
          ],
        ),
        body: SafeArea(
          child: building.when(
            loading: () =>
                const NavigationLoading(label: 'Memuat detail gedung...'),
            error: (error, _) => NavigationErrorPanel(
              error: error,
              onRetry: () {
                ref.invalidate(buildingDetailProvider(widget.buildingId));
                ref.invalidate(navigationGraphProvider(widget.buildingId));
              },
            ),
            data: (buildingData) => graph.when(
              loading: () =>
                  const NavigationLoading(label: 'Memuat denah dan graph...'),
              error: (error, _) => NavigationErrorPanel(
                error: error,
                onRetry: () =>
                    ref.invalidate(navigationGraphProvider(widget.buildingId)),
              ),
              data: (graphData) => _BuildingContent(
                building: buildingData,
                graph: graphData,
                initialCheckpoint: _initialCheckpoint,
                selectedFloorId:
                    graphData.floors.any(
                      (floor) => floor.id == _selectedFloorId,
                    )
                    ? _selectedFloorId
                    : null,
                onFloorSelected: (floorId) =>
                    setState(() => _selectedFloorId = floorId),
                onScanForStart: () => _scanForStart(buildingData, graphData),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _BuildingContent extends StatelessWidget {
  const _BuildingContent({
    required this.building,
    required this.graph,
    required this.initialCheckpoint,
    required this.selectedFloorId,
    required this.onFloorSelected,
    required this.onScanForStart,
  });

  final nav.NavigationBuilding building;
  final nav.NavigationGraph graph;
  final QrCheckpointResolution? initialCheckpoint;
  final VoidCallback onScanForStart;
  final String? selectedFloorId;
  final ValueChanged<String?> onFloorSelected;

  @override
  Widget build(BuildContext context) {
    if (building.graphVersion != graph.graphVersion ||
        building.id != graph.buildingId) {
      return const _GraphChangedMessage();
    }

    final floorsById = {for (final floor in graph.floors) floor.id: floor};
    final nodesById = {for (final node in graph.nodes) node.id: node};
    final destinations = graph.destinations
        .where(
          (destination) =>
              nodesById[destination.nodeId]?.active == true &&
              floorsById.containsKey(destination.floorId) &&
              (selectedFloorId == null ||
                  destination.floorId == selectedFloorId),
        )
        .toList(growable: false);

    final isSimulation = building.isSimulation || graph.isSimulation;

    return ListView(
      padding: const EdgeInsets.fromLTRB(0, 0, 0, AppSpacing.x8),
      children: [
        Container(
          margin: const EdgeInsets.symmetric(horizontal: 20, vertical: 8),
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: const Color(0xff302459),
            borderRadius: BorderRadius.circular(22),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          building.code.toUpperCase(),
                          style: const TextStyle(
                            color: Color(0xffd1c7ff),
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Text(
                          building.name,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 20,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ],
                    ),
                  ),
                  if (MediaQuery.textScalerOf(context).scale(14) < 20)
                    SvgPicture.asset(
                      'assets/home_v4/floor.svg',
                      width: MediaQuery.sizeOf(context).width < 360 ? 96 : 144,
                      height: 96,
                      excludeFromSemantics: true,
                    ),
                ],
              ),
              Wrap(
                spacing: 8,
                runSpacing: 4,
                children: [
                  _InfoChip(
                    icon: Icons.layers_outlined,
                    label: '${graph.floors.length} lantai',
                  ),
                  _InfoChip(
                    icon: Icons.route_outlined,
                    label: 'Peta v${graph.graphVersion}',
                  ),
                ],
              ),
            ],
          ),
        ),
        if (isSimulation)
          const Padding(
            padding: EdgeInsets.symmetric(horizontal: 20),
            child: NavigationVerificationBadge(),
          ),
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.x5,
            AppSpacing.x5,
            AppSpacing.x5,
            0,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const _EditorialSectionTitle(
                eyebrow: 'DENAH',
                title: 'Lantai gedung',
              ),
              const SizedBox(height: AppSpacing.x2),
              Wrap(
                spacing: AppSpacing.x2,
                runSpacing: AppSpacing.x2,
                children: [
                  for (final floor in building.floors)
                    _FloorMetadata(
                      label: floor.label,
                      dimensions: isSimulation
                          ? 'Denah konseptual'
                          : floor.widthM == null || floor.heightM == null
                          ? 'Dimensi belum tersedia'
                          : '${floor.widthM} × ${floor.heightM} m',
                    ),
                ],
              ),
              const SizedBox(height: 12),
              SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  onPressed: onScanForStart,
                  style: FilledButton.styleFrom(
                    minimumSize: const Size(48, 52),
                  ),
                  icon: const Icon(Icons.qr_code_scanner_rounded),
                  label: Text(
                    initialCheckpoint == null
                        ? 'Pindai QR untuk posisi awal'
                        : 'Pindai ulang posisi awal',
                  ),
                ),
              ),
              if (initialCheckpoint != null) ...[
                const SizedBox(height: AppSpacing.x2),
                Semantics(
                  liveRegion: true,
                  child: Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: Theme.of(context).colorScheme.primary
                          .withValues(alpha: .09),
                      borderRadius: BorderRadius.circular(16),
                    ),
                    child: Text(
                      'Posisi awal: ${initialCheckpoint!.label}. Sekarang pilih tujuan.\nPosisi tidak dilacak secara langsung.',
                      style: TextStyle(
                        color: AppColors.successFor(
                          Theme.of(context).brightness,
                        ),
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ),
              ],
              const SizedBox(height: AppSpacing.x4),
              if (graph.floors.length > 1)
                Wrap(
                  spacing: AppSpacing.x2,
                  runSpacing: AppSpacing.x1,
                  children: [
                    ChoiceChip(
                      label: const Text('Semua lantai'),
                      selected: selectedFloorId == null,
                      onSelected: (_) => onFloorSelected(null),
                    ),
                    for (final floor in graph.floors)
                      ChoiceChip(
                        label: Text(floor.label),
                        selected: selectedFloorId == floor.id,
                        onSelected: (selected) =>
                            onFloorSelected(selected ? floor.id : null),
                      ),
                  ],
                ),
              const SizedBox(height: AppSpacing.x6),
              _EditorialSectionTitle(
                eyebrow: '${destinations.length} TUJUAN AKTIF',
                title: 'Pilih ruangan tujuan',
              ),
              const SizedBox(height: AppSpacing.x1),
              Text(
                'Pilih tujuan untuk melihat denah dan menentukan titik awal.',
                style: TextStyle(
                  color: Theme.of(context).colorScheme.onSurfaceVariant,
                ),
              ),
              const SizedBox(height: AppSpacing.x2),
              if (destinations.isEmpty)
                const Text('Belum ada tujuan navigasi yang tersedia.')
              else
                for (var index = 0; index < destinations.length; index++) ...[
                  _DestinationRow(
                    destination: destinations[index],
                    floorLabel:
                        floorsById[destinations[index].floorId]?.label ??
                        'Lantai',
                    onTap: () => Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => NavigationMapScreen(
                          buildingId: building.id,
                          destinationNodeId: destinations[index].nodeId,
                          initialStartNodeId: initialCheckpoint?.nodeId,
                        ),
                      ),
                    ),
                  ),
                  if (index < destinations.length - 1)
                    Divider(
                      height: 1,
                      color: Theme.of(context).colorScheme.outlineVariant,
                    ),
                ],
              if (building.isSimulation || graph.isSimulation) ...[
                const SizedBox(height: AppSpacing.x5),
                Text(
                  'Rute adalah estimasi dari data navigasi dan belum diverifikasi di lapangan.',
                  style: TextStyle(
                    color: Theme.of(context).colorScheme.onSurfaceVariant,
                  ),
                ),
              ],
            ],
          ),
        ),
      ],
    );
  }
}

class _EditorialSectionTitle extends StatelessWidget {
  const _EditorialSectionTitle({required this.eyebrow, required this.title});

  final String eyebrow;
  final String title;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(
        eyebrow,
        style: TextStyle(
          color: Theme.of(context).colorScheme.onSurfaceVariant,
          fontSize: 10,
          fontWeight: FontWeight.w800,
          letterSpacing: 1.2,
        ),
      ),
      const SizedBox(height: AppSpacing.x1),
      Text(
        title,
        style: Theme.of(context).textTheme.titleLarge
            ?.copyWith(fontWeight: FontWeight.w800),
      ),
    ],
  );
}

class _FloorMetadata extends StatelessWidget {
  const _FloorMetadata({required this.label, required this.dimensions});

  final String label;
  final String dimensions;

  @override
  Widget build(BuildContext context) => Container(
    constraints: const BoxConstraints(minHeight: AppSizes.touchTarget + 12),
    padding: const EdgeInsets.symmetric(
      horizontal: AppSpacing.x3,
      vertical: AppSpacing.x2,
    ),
    decoration: BoxDecoration(
      color: Theme.of(context).colorScheme.secondaryContainer,
      borderRadius: BorderRadius.circular(AppRadius.control),
    ),
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(
          Icons.layers_outlined,
          size: 18,
          color: Theme.of(context).colorScheme.onSecondaryContainer,
        ),
        const SizedBox(width: AppSpacing.x2),
        Flexible(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: TextStyle(
                  color: Theme.of(context).colorScheme.onSecondaryContainer,
                  fontWeight: FontWeight.w800,
                ),
              ),
              Text(
                dimensions,
                style: TextStyle(
                  color: Theme.of(context).colorScheme.onSurfaceVariant,
                  fontSize: 11,
                ),
              ),
            ],
          ),
        ),
      ],
    ),
  );
}

class _DestinationRow extends StatelessWidget {
  const _DestinationRow({
    required this.destination,
    required this.floorLabel,
    required this.onTap,
  });

  final nav.NavigationDestination destination;
  final String floorLabel;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Material(
    color: Colors.transparent,
    child: InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: AppSpacing.x3),
        child: Row(
          children: [
            Container(
              width: 42,
              height: 42,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: Theme.of(context).colorScheme.secondaryContainer,
                borderRadius: BorderRadius.circular(15),
              ),
              child: Icon(
                Icons.meeting_room_outlined,
                size: 20,
                color: Theme.of(context).colorScheme.primary,
              ),
            ),
            const SizedBox(width: AppSpacing.x3),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (destination.code != null)
                    Text(
                      destination.code!,
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.primary,
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        letterSpacing: .6,
                      ),
                    ),
                  Text(
                    destination.label,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: Theme.of(context).textTheme.titleMedium
                        ?.copyWith(fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    floorLabel,
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.onSurfaceVariant,
                      fontSize: 12,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: AppSpacing.x2),
            Icon(
              Icons.arrow_forward_rounded,
              color: Theme.of(context).colorScheme.primary,
              size: 20,
            ),
          ],
        ),
      ),
    ),
  );
}

class _InfoChip extends StatelessWidget {
  const _InfoChip({required this.icon, required this.label});

  final IconData icon;
  final String label;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(
      horizontal: AppSpacing.x3,
      vertical: AppSpacing.x2,
    ),
    decoration: BoxDecoration(
      color: Theme.of(context).colorScheme.surface,
      borderRadius: BorderRadius.circular(99),
    ),
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(
          icon,
          size: 16,
          color: Theme.of(context).colorScheme.onSecondaryContainer,
        ),
        const SizedBox(width: AppSpacing.x1),
        Text(
          label,
          style: TextStyle(
            color: Theme.of(context).colorScheme.onSecondaryContainer,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    ),
  );
}

class _GraphChangedMessage extends StatelessWidget {
  const _GraphChangedMessage();

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.all(AppSpacing.x4),
    child: Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        const Text(
          'Versi detail gedung dan graph berbeda. Muat ulang sebelum memilih rute.',
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: AppSpacing.x3),
        FilledButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Kembali dan muat ulang'),
        ),
      ],
    ),
  );
}
