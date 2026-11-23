import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_tokens.dart';
import '../application/navigation_providers.dart';
import '../domain/navigation_models.dart';
import 'building_navigation_screen.dart';
import 'navigation_components.dart';
import 'navigation_map_screen.dart';

class NavigationDiscoveryScreen extends ConsumerStatefulWidget {
  const NavigationDiscoveryScreen({super.key});

  @override
  ConsumerState<NavigationDiscoveryScreen> createState() =>
      _NavigationDiscoveryScreenState();
}

class _NavigationDiscoveryScreenState
    extends ConsumerState<NavigationDiscoveryScreen> {
  final _searchController = TextEditingController();
  Timer? _debounce;
  String _query = '';

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  void _onSearchChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 300), () {
      if (mounted) setState(() => _query = value.trim());
    });
  }

  void _openLocation(LocationSearchResult result) {
    if (result.type == 'room' && result.destinationNodeId != null) {
      Navigator.of(context).push(
        MaterialPageRoute<void>(
          builder: (_) => NavigationMapScreen(
            buildingId: result.buildingId,
            destinationNodeId: result.destinationNodeId!,
          ),
        ),
      );
      return;
    }
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => BuildingNavigationScreen(buildingId: result.buildingId),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final searching = _query.length >= 2;
    final asyncLocations = searching
        ? ref.watch(locationSearchProvider(_query))
        : null;
    final asyncBuildings = searching
        ? null
        : ref.watch(navigationBuildingsProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Navigasi kampus')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(AppSpacing.x4),
          children: [
            Text(
              'Temukan tujuan',
              style: Theme.of(context).textTheme.headlineSmall
                  ?.copyWith(fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: AppSpacing.x2),
            const SizedBox(height: AppSpacing.x4),
            TextField(
              controller: _searchController,
              textInputAction: TextInputAction.search,
              onChanged: _onSearchChanged,
              decoration: InputDecoration(
                labelText: 'Cari gedung atau ruangan',
                hintText: 'Ketik minimal 2 karakter',
                prefixIcon: const Icon(Icons.search_rounded),
                suffixIcon: _searchController.text.isEmpty
                    ? null
                    : IconButton(
                        tooltip: 'Hapus pencarian',
                        onPressed: () {
                          _debounce?.cancel();
                          _searchController.clear();
                          setState(() => _query = '');
                        },
                        icon: const Icon(Icons.close_rounded),
                      ),
              ),
            ),
            const SizedBox(height: AppSpacing.x6),
            if (searching) ...[
              Text(
                'Hasil pencarian',
                style: Theme.of(context).textTheme.titleMedium
                    ?.copyWith(fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: AppSpacing.x2),
              asyncLocations!.when(
                loading: () =>
                    const NavigationLoading(label: 'Mencari lokasi...'),
                error: (error, _) => NavigationErrorPanel(
                  error: error,
                  onRetry: () => ref.invalidate(locationSearchProvider(_query)),
                ),
                data: (locations) => locations.isEmpty
                    ? const _EmptyMessage(
                        text: 'Lokasi tidak ditemukan. Periksa kata kunci.',
                      )
                    : Column(
                        children: locations
                            .map(
                              (item) => _LocationTile(
                                result: item,
                                onTap: () => _openLocation(item),
                              ),
                            )
                            .toList(growable: false),
                      ),
              ),
            ] else ...[
              Text(
                'Gedung tersedia',
                style: Theme.of(context).textTheme.titleMedium
                    ?.copyWith(fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: AppSpacing.x2),
              asyncBuildings!.when(
                loading: () =>
                    const NavigationLoading(label: 'Memuat gedung...'),
                error: (error, _) => NavigationErrorPanel(
                  error: error,
                  onRetry: () => ref.invalidate(navigationBuildingsProvider),
                ),
                data: (buildings) => buildings.isEmpty
                    ? const _EmptyMessage(
                        text: 'Belum ada gedung yang tersedia.',
                      )
                    : Column(
                        children: buildings
                            .map(
                              (building) => Card(
                                clipBehavior: Clip.antiAlias,
                                child: ListTile(
                                  minVerticalPadding: AppSpacing.x3,
                                  leading: const Icon(
                                    Icons.apartment_outlined,
                                    color: AppColors.brandPrimary,
                                  ),
                                  title: Text(
                                    building.name,
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                  subtitle: Text(
                                    building.isSimulation
                                        ? 'SIMULASI · ${building.code}'
                                        : building.code,
                                  ),
                                  trailing: const Icon(
                                    Icons.chevron_right_rounded,
                                  ),
                                  onTap: () => Navigator.of(context).push(
                                    MaterialPageRoute<void>(
                                      builder: (_) => BuildingNavigationScreen(
                                        buildingId: building.id,
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                            )
                            .toList(growable: false),
                      ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _LocationTile extends StatelessWidget {
  const _LocationTile({required this.result, required this.onTap});

  final LocationSearchResult result;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Card(
    clipBehavior: Clip.antiAlias,
    child: ListTile(
      minVerticalPadding: AppSpacing.x3,
      leading: Icon(
        result.type == 'room'
            ? Icons.meeting_room_outlined
            : Icons.apartment_outlined,
        color: AppColors.brandPrimary,
      ),
      title: Text(
        result.type == 'room' ? result.code ?? result.name : result.name,
        style: const TextStyle(fontWeight: FontWeight.w600),
      ),
      subtitle: Text(
        result.type == 'room'
            ? result.code == null
                  ? 'Ruangan'
                  : result.name
            : result.code ?? 'Gedung',
      ),
      trailing: const Icon(Icons.chevron_right_rounded),
      onTap: onTap,
    ),
  );
}

class _EmptyMessage extends StatelessWidget {
  const _EmptyMessage({required this.text});

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: AppSpacing.x8),
    child: Center(child: Text(text, textAlign: TextAlign.center)),
  );
}
