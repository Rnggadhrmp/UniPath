import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_tokens.dart';
import '../application/navigation_providers.dart';
import '../domain/navigation_models.dart';
import 'navigation_components.dart';
import 'navigation_map_screen.dart';

class BuildingNavigationScreen extends ConsumerWidget {
  const BuildingNavigationScreen({required this.buildingId, super.key});

  final String buildingId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final building = ref.watch(buildingDetailProvider(buildingId));
    final graph = ref.watch(navigationGraphProvider(buildingId));

    return Scaffold(
      appBar: AppBar(title: const Text('Pilih tujuan')),
      body: SafeArea(
        child: building.when(
          loading: () =>
              const NavigationLoading(label: 'Memuat detail gedung...'),
          error: (error, _) => NavigationErrorPanel(
            error: error,
            onRetry: () {
              ref.invalidate(buildingDetailProvider(buildingId));
              ref.invalidate(navigationGraphProvider(buildingId));
            },
          ),
          data: (buildingData) => graph.when(
            loading: () =>
                const NavigationLoading(label: 'Memuat denah dan graph...'),
            error: (error, _) => NavigationErrorPanel(
              error: error,
              onRetry: () =>
                  ref.invalidate(navigationGraphProvider(buildingId)),
            ),
            data: (graphData) =>
                _BuildingContent(building: buildingData, graph: graphData),
          ),
        ),
      ),
    );
  }
}

class _BuildingContent extends StatelessWidget {
  const _BuildingContent({required this.building, required this.graph});

  final NavigationBuilding building;
  final NavigationGraph graph;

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
              floorsById.containsKey(destination.floorId),
        )
        .toList(growable: false);

    return ListView(
      padding: const EdgeInsets.all(AppSpacing.x4),
      children: [
        Text(
          building.name,
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: AppSpacing.x3),
        if (building.isSimulation || graph.isSimulation)
          const SimulationBadge(),
        const SizedBox(height: AppSpacing.x4),
        Text(
          '${graph.floors.length} lantai · Versi peta ${graph.graphVersion}',
          style: Theme.of(context).textTheme.bodyMedium
              ?.copyWith(color: AppColors.textSecondary),
        ),
        const SizedBox(height: AppSpacing.x4),
        for (final floor in building.floors)
          Card(
            child: ListTile(
              leading: const Icon(Icons.layers_outlined),
              title: Text(floor.label),
              subtitle: Text(
                floor.widthM == null || floor.heightM == null
                    ? 'Dimensi denah belum tersedia'
                    : '${floor.widthM} × ${floor.heightM} m',
              ),
            ),
          ),
        const SizedBox(height: AppSpacing.x4),
        Text(
          'Pilih ruangan tujuan',
          style: Theme.of(context).textTheme.titleLarge
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: AppSpacing.x2),
        if (destinations.isEmpty)
          const Text('Belum ada tujuan navigasi yang tersedia.')
        else
          for (final destination in destinations)
            Card(
              clipBehavior: Clip.antiAlias,
              child: ListTile(
                minVerticalPadding: AppSpacing.x3,
                leading: const Icon(
                  Icons.room_outlined,
                  color: AppColors.brandPrimary,
                ),
                title: Text(destination.code ?? destination.label),
                subtitle: Text(
                  [
                    destination.label,
                    floorsById[destination.floorId]?.label ?? 'Lantai',
                  ].join(' · '),
                ),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => NavigationMapScreen(
                      buildingId: building.id,
                      destinationNodeId: destination.nodeId,
                    ),
                  ),
                ),
              ),
            ),
        const SizedBox(height: AppSpacing.x4),
        const Text(
          'Rute adalah estimasi berbasis data simulasi dan belum diverifikasi di lapangan.',
          style: TextStyle(color: AppColors.textSecondary),
        ),
      ],
    );
  }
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
