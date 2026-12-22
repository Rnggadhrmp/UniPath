import 'package:flutter_svg/flutter_svg.dart';

import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/unipath_brand.dart';
import '../application/navigation_providers.dart';
import '../domain/navigation_models.dart';
import 'building_navigation_screen.dart';
import 'navigation_components.dart';
import 'navigation_map_screen.dart';
import 'photo_navigation.dart';

class NavigationDiscoveryScreen extends ConsumerStatefulWidget {
  const NavigationDiscoveryScreen({
    this.embedded = false,
    this.selectForQr = false,
    super.key,
  });

  final bool embedded;
  final bool selectForQr;

  @override
  ConsumerState<NavigationDiscoveryScreen> createState() =>
      _NavigationDiscoveryScreenState();
}

class _NavigationDiscoveryScreenState
    extends ConsumerState<NavigationDiscoveryScreen> {
  final _searchController = TextEditingController();
  Timer? _debounce;
  bool _hasInput = false;
  String _query = '';

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  void _onSearchChanged(String value) {
    _debounce?.cancel();
    if (_hasInput != value.isNotEmpty) {
      setState(() => _hasInput = value.isNotEmpty);
    }
    final query = value.trim();
    if (query == _query) return;
    _debounce = Timer(const Duration(milliseconds: 300), () {
      if (mounted) setState(() => _query = query);
    });
  }

  void _clearSearch() {
    _debounce?.cancel();
    _searchController.clear();
    _hasInput = false;
    setState(() => _query = '');
  }

  void _openLocation(LocationSearchResult result) {
    if (!widget.selectForQr &&
        result.type == 'room' &&
        result.destinationNodeId != null) {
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
        builder: (_) => BuildingNavigationScreen(
          buildingId: result.buildingId,
          highlightQr: widget.selectForQr,
        ),
      ),
    );
  }

  void _openBuilding(NavigationBuilding building) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => BuildingNavigationScreen(
          buildingId: building.id,
          highlightQr: widget.selectForQr,
        ),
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

    final featured =
        !widget.selectForQr &&
        !searching &&
        ref.watch(apiConfigProvider).isExhibition;
    final content = SafeArea(
      bottom: !widget.embedded,
      child: ListView(
        keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
        padding: const EdgeInsets.only(bottom: AppSpacing.x6),
        children: [
          if (widget.selectForQr)
            const Padding(
              padding: EdgeInsets.fromLTRB(20, 16, 20, 0),
              child: Text('Pilih gedung tempat QR checkpoint berada.'),
            ),
          _DiscoveryHero(
            searchController: _searchController,
            onChanged: _onSearchChanged,
            onClear: _clearSearch,
          ),
          if (featured) const PhotoDemoEntry(),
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
                                  prominent: buildings.length == 1,
                                  secondary: featured && buildings.length == 1,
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
    return ExplorerSurface(
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 680),
          child: widget.embedded
              ? content
              : Scaffold(
                  appBar: widget.selectForQr
                      ? AppBar(title: const Text("Pindai QR"))
                      : null,
                  body: content,
                ),
        ),
      ),
    );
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
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(20, 16, 20, 0),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const UniPathBrand(markSize: 36, compact: true),
        const SizedBox(height: AppSpacing.x4),
        Semantics(
          header: true,
          child: Text(
            'Jelajahi kampus',
            style: Theme.of(context).textTheme.headlineSmall
                ?.copyWith(fontWeight: FontWeight.w800),
          ),
        ),
        const SizedBox(height: AppSpacing.x2),
        const Text('Pilih gedung atau cari ruang berdasarkan kode dan nama.'),
        const SizedBox(height: AppSpacing.x4),
        TextField(
          controller: searchController,
          textInputAction: TextInputAction.search,
          onChanged: onChanged,
          decoration: InputDecoration(
            labelText: 'Gedung atau ruangan',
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

class _BuildingTile extends StatelessWidget {
  const _BuildingTile({
    required this.building,
    required this.prominent,
    required this.secondary,
    required this.last,
    required this.onTap,
  });

  final NavigationBuilding building;
  final bool prominent, secondary;
  final bool last;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = Theme.of(context).colorScheme;
    final art = SvgPicture.asset(
      'assets/branding/auth-campus.svg',
      excludeFromSemantics: true,
      height: secondary
          ? 88
          : prominent
          ? 156
          : 58,
      width: secondary
          ? 124
          : prominent
          ? 220
          : 68,
    );
    final info = Expanded(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            building.isSimulation
                ? 'BELUM DIVERIFIKASI \u00b7 ${building.code}'
                : building.code,
            style: TextStyle(
              fontWeight: FontWeight.w800,
              color: c.primary,
              fontSize: 11,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            building.name,
            style: TextStyle(
              fontSize: prominent ? 19 : 16,
              fontWeight: FontWeight.w800,
            ),
          ),
          if (prominent && building.description?.trim().isNotEmpty == true) ...[
            const SizedBox(height: 8),
            Text(
              building.description!,
              style: TextStyle(fontSize: 13, color: c.onSurfaceVariant),
            ),
          ],
        ],
      ),
    );
    return Padding(
      padding: EdgeInsets.only(bottom: last ? 0 : 12),
      child: Material(
        elevation: 2,
        shadowColor: const Color(0x33241a41),
        color: c.surface,
        borderRadius: BorderRadius.circular(22),
        child: InkWell(
          borderRadius: BorderRadius.circular(22),
          onTap: onTap,
          child: Column(
            children: [
              if (prominent)
                Container(
                  margin: const EdgeInsets.all(8),
                  height: secondary ? 93 : 166,
                  width: secondary ? 187 : null,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    color: const Color(0xff302459),
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: art,
                ),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    if (!prominent) ...[art, const SizedBox(width: 12)],
                    info,
                    Icon(Icons.chevron_right, color: c.primary),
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
        color: Theme.of(context).colorScheme.surface,
        borderRadius: BorderRadius.circular(AppRadius.card),
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(AppRadius.card),
          child: Padding(
            padding: const EdgeInsets.all(AppSpacing.x3),
            child: Row(
              children: [
                Icon(
                  result.type == 'room'
                      ? Icons.meeting_room_outlined
                      : Icons.apartment_outlined,
                  size: 24,
                  color: Theme.of(context).colorScheme.primary,
                ),
                const SizedBox(width: AppSpacing.x3),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (result.code != null)
                        Text(
                          result.code!,
                          style: TextStyle(
                            color: Theme.of(context).colorScheme.primary,
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            letterSpacing: .7,
                          ),
                        ),
                      if (result.code != null)
                        const SizedBox(height: AppSpacing.x1),
                      Text(
                        result.name,
                        style: Theme.of(context).textTheme.titleMedium
                            ?.copyWith(fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: AppSpacing.x1),
                      Text(
                        result.type == 'room' ? 'Ruangan' : 'Gedung',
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
                  color: Theme.of(context).colorScheme.onSurfaceVariant,
                  size: 20,
                ),
              ],
            ),
          ),
        ),
      ),
      if (!last) const SizedBox(height: AppSpacing.x2),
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
