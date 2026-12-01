import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/campus_route_pattern.dart';
import '../application/navigation_providers.dart';
import '../domain/navigation_models.dart';
import 'building_navigation_screen.dart';
import 'navigation_components.dart';
import 'navigation_map_screen.dart';

class NavigationDiscoveryScreen extends ConsumerStatefulWidget {
  const NavigationDiscoveryScreen({this.embedded = false, super.key});

  final bool embedded;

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
    setState(() {});
    _debounce = Timer(const Duration(milliseconds: 300), () {
      if (mounted) setState(() => _query = value.trim());
    });
  }

  void _clearSearch() {
    _debounce?.cancel();
    _searchController.clear();
    setState(() => _query = '');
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

  void _openBuilding(NavigationBuilding building) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => BuildingNavigationScreen(buildingId: building.id),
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

    final content = SafeArea(
      bottom: false,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(0, 0, 0, 120),
        children: [
          _DiscoveryHero(
            searchController: _searchController,
            onChanged: _onSearchChanged,
            onClear: _clearSearch,
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(
              AppSpacing.x5,
              AppSpacing.x6,
              AppSpacing.x5,
              0,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (searching) ...[
                  const _SectionLabel(
                    eyebrow: 'PENCARIAN',
                    title: 'Hasil lokasi',
                  ),
                  const SizedBox(height: AppSpacing.x2),
                  asyncLocations!.when(
                    loading: () =>
                        const NavigationLoading(label: 'Mencari lokasi...'),
                    error: (error, _) => NavigationErrorPanel(
                      error: error,
                      onRetry: () =>
                          ref.invalidate(locationSearchProvider(_query)),
                    ),
                    data: (locations) => locations.isEmpty
                        ? const _EmptyMessage(
                            text: 'Lokasi tidak ditemukan. Periksa kata kunci.',
                          )
                        : Column(
                            children: [
                              for (
                                var index = 0;
                                index < locations.length;
                                index++
                              )
                                _LocationTile(
                                  result: locations[index],
                                  last: index == locations.length - 1,
                                  onTap: () => _openLocation(locations[index]),
                                ),
                            ],
                          ),
                  ),
                ] else ...[
                  const _SectionLabel(
                    eyebrow: 'LOKASI PUBLIK',
                    title: 'Gedung tersedia',
                  ),
                  const SizedBox(height: AppSpacing.x2),
                  asyncBuildings!.when(
                    loading: () =>
                        const NavigationLoading(label: 'Memuat gedung...'),
                    error: (error, _) => NavigationErrorPanel(
                      error: error,
                      onRetry: () =>
                          ref.invalidate(navigationBuildingsProvider),
                    ),
                    data: (buildings) => buildings.isEmpty
                        ? const _EmptyMessage(
                            text: 'Belum ada gedung yang tersedia.',
                          )
                        : Column(
                            children: [
                              for (
                                var index = 0;
                                index < buildings.length;
                                index++
                              )
                                _BuildingTile(
                                  building: buildings[index],
                                  last: index == buildings.length - 1,
                                  onTap: () => _openBuilding(buildings[index]),
                                ),
                            ],
                          ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
    if (widget.embedded) return content;
    return Scaffold(body: content);
  }
}

class _DiscoveryHero extends StatelessWidget {
  const _DiscoveryHero({
    required this.searchController,
    required this.onChanged,
    required this.onClear,
  });

  final TextEditingController searchController;
  final ValueChanged<String> onChanged;
  final VoidCallback onClear;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.fromLTRB(
      AppSpacing.x5,
      AppSpacing.x5,
      AppSpacing.x5,
      AppSpacing.x4,
    ),
    decoration: const BoxDecoration(
      gradient: LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [AppColors.brandDeep, AppColors.brandPrimary],
      ),
      borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)),
    ),
    child: Stack(
      children: [
        const Positioned(
          top: 0,
          right: 0,
          width: 104,
          height: 92,
          child: CampusRoutePattern(
            style: CampusPatternStyle.route,
            onBrand: true,
          ),
        ),
        Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'JELAJAHI KAMPUS',
              style: TextStyle(
                color: AppColors.brandSoft,
                fontSize: 11,
                fontWeight: FontWeight.w800,
                letterSpacing: 1.3,
              ),
            ),
            const SizedBox(height: AppSpacing.x2),
            Text(
              'Temukan\ntujuanmu.',
              style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                color: Colors.white,
                fontWeight: FontWeight.w800,
                height: 1.02,
                letterSpacing: -.8,
              ),
            ),
            const SizedBox(height: AppSpacing.x2),
            const Text(
              'Pilih gedung atau cari ruang berdasarkan kode dan nama.',
              style: TextStyle(color: AppColors.brandSoft, height: 1.35),
            ),
            const SizedBox(height: AppSpacing.x4),
            TextField(
              controller: searchController,
              textInputAction: TextInputAction.search,
              onChanged: onChanged,
              decoration: InputDecoration(
                filled: true,
                fillColor: AppColors.surface,
                labelText: 'Gedung atau ruangan',
                hintText: 'Cari berdasarkan kode atau nama gedung',
                prefixIcon: const Icon(Icons.search_rounded),
                suffixIcon: searchController.text.isEmpty
                    ? null
                    : IconButton(
                        tooltip: 'Hapus pencarian',
                        onPressed: onClear,
                        icon: const Icon(Icons.close_rounded),
                      ),
              ),
            ),
          ],
        ),
      ],
    ),
  );
}

class _SectionLabel extends StatelessWidget {
  const _SectionLabel({required this.eyebrow, required this.title});

  final String eyebrow;
  final String title;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(
        eyebrow,
        style: const TextStyle(
          color: AppColors.textMuted,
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

class _BuildingTile extends StatelessWidget {
  const _BuildingTile({
    required this.building,
    required this.last,
    required this.onTap,
  });

  final NavigationBuilding building;
  final bool last;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Column(
    children: [
      Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(AppRadius.card),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: AppSpacing.x4),
            child: Row(
              children: [
                Container(
                  width: 54,
                  height: 54,
                  decoration: BoxDecoration(
                    color: AppColors.brandTint,
                    borderRadius: BorderRadius.circular(18),
                  ),
                  child: const Icon(
                    Icons.apartment_rounded,
                    color: AppColors.brandDeep,
                  ),
                ),
                const SizedBox(width: AppSpacing.x3),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        building.isSimulation
                            ? 'BELUM DIVERIFIKASI · ${building.code}'
                            : building.code,
                        style: const TextStyle(
                          color: AppColors.textMuted,
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                          letterSpacing: .4,
                        ),
                      ),
                      const SizedBox(height: AppSpacing.x1),
                      Text(
                        building.name,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: Theme.of(context).textTheme.titleMedium
                            ?.copyWith(fontWeight: FontWeight.w800),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: AppSpacing.x2),
                const Icon(
                  Icons.arrow_forward_rounded,
                  color: AppColors.brandPrimary,
                ),
              ],
            ),
          ),
        ),
      ),
      if (!last) const Divider(height: 1, color: AppColors.border),
    ],
  );
}

class _LocationTile extends StatelessWidget {
  const _LocationTile({
    required this.result,
    required this.last,
    required this.onTap,
  });

  final LocationSearchResult result;
  final bool last;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Column(
    children: [
      Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(AppRadius.card),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: AppSpacing.x4),
            child: Row(
              children: [
                Icon(
                  result.type == 'room'
                      ? Icons.meeting_room_outlined
                      : Icons.apartment_outlined,
                  size: 24,
                  color: AppColors.brandPrimary,
                ),
                const SizedBox(width: AppSpacing.x3),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (result.code != null)
                        Text(
                          result.code!,
                          style: const TextStyle(
                            color: AppColors.brandPrimary,
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            letterSpacing: .7,
                          ),
                        ),
                      if (result.code != null)
                        const SizedBox(height: AppSpacing.x1),
                      Text(
                        result.name,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: Theme.of(context).textTheme.titleMedium
                            ?.copyWith(fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: AppSpacing.x1),
                      Text(
                        result.type == 'room' ? 'Ruangan' : 'Gedung',
                        style: const TextStyle(
                          color: AppColors.textSecondary,
                          fontSize: 12,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: AppSpacing.x2),
                const Icon(
                  Icons.arrow_forward_rounded,
                  color: AppColors.textMuted,
                  size: 20,
                ),
              ],
            ),
          ),
        ),
      ),
      if (!last) const Divider(height: 1, color: AppColors.border),
    ],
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
