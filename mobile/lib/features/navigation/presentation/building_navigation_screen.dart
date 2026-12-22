import '../../reservations/reservation_screens.dart';

import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_tokens.dart';
import '../application/navigation_providers.dart';
import '../domain/navigation_models.dart' as nav;
import '../domain/qr_checkpoint.dart';
import 'navigation_components.dart';
import 'navigation_map_screen.dart';
import 'photo_navigation.dart';
import '../../auth/application/auth_controller.dart';
import '../../classroom_finder/presentation/classroom_finder_screen.dart';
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
  String _category = 'Semua';
  String _term = '';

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
                category: _category,
                term: _term,
                onCategory: (value) => setState(() => _category = value),
                onSearch: (value) => setState(
                  () => _term = value
                      .trim()
                      .toLowerCase()
                      .replaceFirst(RegExp(r'^lab\b\.?'), 'laboratorium')
                      .replaceAll('mushola', 'musala'),
                ),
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
    required this.category,
    required this.term,
    required this.onCategory,
    required this.onSearch,
    required this.onScanForStart,
  });

  final nav.NavigationBuilding building;
  final nav.NavigationGraph graph;
  final QrCheckpointResolution? initialCheckpoint;
  final VoidCallback onScanForStart;
  final String? selectedFloorId;
  final String category, term;
  final ValueChanged<String> onCategory, onSearch;
  final ValueChanged<String?> onFloorSelected;

  @override
  Widget build(BuildContext context) {
    if (building.graphVersion != graph.graphVersion ||
        building.id != graph.buildingId) {
      return const _GraphChangedMessage();
    }

    final floorsById = {for (final floor in graph.floors) floor.id: floor};
    final nodesById = {for (final node in graph.nodes) node.id: node};
    final catalog = graph.destinations.where((d) => d.directory != null);
    final destinations = graph.destinations
        .where(
          (d) =>
              (category == 'Semua' ||
                  category == d.directory?['category'] ||
                  (category == 'Tujuan utama' &&
                      d.directory?['featured'] == true)) &&
              '${d.code} ${d.label}'.toLowerCase().contains(term),
        )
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
              if (catalog.isNotEmpty) ...[
                const Text(
                  'Direktori simulasi · Posisi, kapasitas dan denah bukan data resmi FT UNP.',
                ),
                const SizedBox(height: 12),
                TextField(
                  onChanged: onSearch,
                  decoration: const InputDecoration(
                    labelText: 'Nama atau kode ruang',
                    prefixIcon: Icon(Icons.search),
                  ),
                ),
                const SizedBox(height: 8),
                DropdownButton<String>(
                  isExpanded: true,
                  value: category,
                  items:
                      {
                            'Semua',
                            'Tujuan utama',
                            ...catalog.map(
                              (d) => d.directory!['category'] as String,
                            ),
                          }
                          .map(
                            (v) => DropdownMenuItem(
                              value: v,
                              child: Text(v == 'Semua' ? 'Semua kategori' : v),
                            ),
                          )
                          .toList(),
                  onChanged: (v) {
                    if (v != null) onCategory(v);
                  },
                ),
              ],
              if (destinations.isEmpty)
                const Text('Belum ada tujuan navigasi yang tersedia.')
              else
                for (var index = 0; index < destinations.length; index++) ...[
                  _DestinationRow(
                    destination: destinations[index],
                    buildingId: building.id,
                    start: initialCheckpoint?.nodeId,
                    buildingName: building.name,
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
  final String buildingId;
  final String? start;
  const _DestinationRow({
    required this.buildingId,
    this.start,
    required this.destination,
    required this.buildingName,
    required this.floorLabel,
    required this.onTap,
  });

  final nav.NavigationDestination destination;
  final String buildingName;

  final String floorLabel;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Material(
    color: Colors.transparent,
    child: InkWell(
      onTap: destination.directory == null
          ? onTap
          : () => Navigator.push(
              context,
              MaterialPageRoute<void>(
                builder: (_) => RoomPage(
                  buildingId: buildingId,
                  roomId: destination.roomId,
                  start: start,
                ),
              ),
            ),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: AppSpacing.x3),
        child: Row(
          children: [
            if (destination.directory != null)
              RoomPhoto(id: destination.roomId, label: destination.label)
            else
              const Icon(Icons.place_outlined),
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
                    destination.directory == null
                        ? floorLabel
                        : '$floorLabel · ${RoomPhoto.captionFor(destination.roomId)}',
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.onSurfaceVariant,
                      fontSize: 12,
                    ),
                  ),
                  if (destination.directory != null)
                    Text(
                      'Lihat detail ruangan',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: Theme.of(context).colorScheme.primary,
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

const _roomPhotos = <String, (String, String)>{
  '1': ('Ruang Presentasi Teknik A01', 'new15'),
  '3': ('Ruang Presentasi Teknik A02', 'pic11'),
  '5': ('Ruang Diskusi Teknik A03', 'pic66'),
  '7': ('Ruang Diskusi Teknik A04', 'pic25'),
  '9': ('Ruang Kuliah Teknik A05', 'pic0'),
  '11': ('Ruang Kuliah Teknik A06', 'new1'),
  '13': ('Ruang Kuliah Teknik A07', 'new3'),
  '15': ('Ruang Kuliah Teknik A08', 'new15'),
  '17': ('Ruang Kuliah Teknik A09', 'pic0'),
  '2': ('Ruang Kuliah Teknik A10', 'new1'),
  '4': ('Ruang Kuliah Teknik A11', 'new3'),
  '6': ('Ruang Kuliah Teknik A12', 'new15'),
  '8': ('Ruang Kuliah Teknik A13', 'pic0'),
  '10': ('Ruang Kuliah Teknik A14', 'new1'),
  '12': ('Ruang Kuliah Teknik A15', 'new3'),
  '14': ('Ruang Kuliah Teknik A16', 'new15'),
  '16': ('Laboratorium Multimedia dan Augmented Reality (FTK61)', 'ftk61'),
  '18': ('Lobi Dekanat', 'pic52'),
  '19': ('Ruang Sidang Dekanat', 'pic27'),
  '21': ('Laboratorium Komputer', 'lab'),
  '23': ('Ruang Seminar', 'pic11'),
  '25': ('Ruang Rapat', 'pic25'),
  '27': ('Ruang Kuliah Teknik B05', 'new3'),
  '29': ('Ruang Kuliah Teknik B06', 'new15'),
  '31': ('Ruang Dekan dan Ruang Wakil Dekan', 'pic37'),
  '33': ('Ruang Staf dan Ruang Tata Usaha', 'pic36'),
  '35': ('Ruang Pelayanan Akademik dan Kemahasiswaan', 'pic44'),
  '20': ('Ruang Kuliah Teknik B10', 'new15'),
  '22': ('Ruang Kuliah Teknik B11', 'pic0'),
  '24': ('Ruang Kuliah Teknik B12', 'new1'),
  '26': ('Ruang Kuliah Teknik B13', 'new3'),
  '28': ('Ruang Kuliah Teknik B14', 'new15'),
  '30': ('Ruang Kuliah Teknik B15', 'pic0'),
  '32': ('Toilet Pria', 'pic54'),
  '34': ('Toilet Wanita', 'pic57'),
  '36': ('Musala', 'pic61'),
};

class RoomPhoto extends StatelessWidget {
  const RoomPhoto({
    required this.id,
    required this.label,
    this.large = false,
    super.key,
  });
  final String id, label;
  final bool large;
  static String captionFor(String id) => _roomPhotos[id]?.$2 == 'ftk61'
      ? 'Foto asli akses FTK61'
      : 'Foto representatif';
  static String? idFor(String name) =>
      _roomPhotos.entries.where((e) => e.value.$1 == name).firstOrNull?.key;
  @override
  Widget build(BuildContext context) {
    final match = _roomPhotos[id];
    if (match == null || match.$1 != label) return const SizedBox.shrink();
    final real = match.$2 == 'ftk61';
    final caption = real ? 'Foto asli akses FTK61' : 'Foto representatif';
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(14),
          child: Image.asset(
            real
                ? 'assets/photo_mm/7.webp'
                : 'assets/rooms/${match.$2}${large ? '' : '-sm'}.webp',
            width: large ? double.infinity : 70,
            height: large ? 218 : 52,
            cacheWidth: large ? 900 : 200,
            fit: real ? BoxFit.contain : BoxFit.cover,
            semanticLabel: caption,
            errorBuilder: (_, _, _) => const Text('Foto tidak tersedia'),
          ),
        ),
        if (large)
          Text(caption, style: Theme.of(context).textTheme.labelMedium),
      ],
    );
  }
}

class RoomPage extends ConsumerWidget {
  const RoomPage({
    required this.buildingId,
    required this.roomId,
    this.start,
    super.key,
  });
  final String buildingId, roomId;
  final String? start;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final theme = Theme.of(context);
    final role = ref.watch(authControllerProvider).user?.role;
    final building = ref.watch(buildingDetailProvider(buildingId));
    final graph = ref.watch(navigationGraphProvider(buildingId));
    const unavailable = Center(child: Text('Detail ruangan tidak tersedia.'));
    return Scaffold(
      appBar: AppBar(title: const Text('Detail ruangan')),
      body: SafeArea(
        child: building.when(
          error: (_, _) => unavailable,
          loading: () => const Center(child: CircularProgressIndicator()),
          data: (place) => graph.when(
            error: (_, _) => unavailable,
            loading: () => const Center(child: CircularProgressIndicator()),
            data: (map) {
              final destination = map.destinations
                  .where((d) => d.roomId == roomId)
                  .firstOrNull;
              if (destination == null ||
                  map.graphVersion != place.graphVersion ||
                  map.buildingId != place.id) {
                return unavailable;
              }
              final data = destination.directory;
              final buildingName = place.name;
              final floorLabel =
                  map.floors
                      .where((f) => f.id == destination.floorId)
                      .firstOrNull
                      ?.label ??
                  '';
              if (data == null) {
                return NavigationMapScreen(
                  buildingId: buildingId,
                  destinationNodeId: destination.nodeId,
                );
              }
              final ar = data['photo_route'] == true;
              final related = map.destinations
                  .where(
                    (d) =>
                        d.floorId == destination.floorId &&
                        d.roomId != roomId &&
                        d.directory?['category'] == data['category'],
                  )
                  .take(2);
              final book =
                  data['searchable'] == true &&
                  (role == 'student' || role == 'lecturer');
              final colors = theme.colorScheme;
              final facilities = (data['facilities'] as String).split(', ');
              Widget fact(IconData icon, String label) => Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(icon, color: colors.primary, size: 19),
                  const SizedBox(width: 7),
                  Flexible(
                    child: Text(
                      label,
                      style: theme.textTheme.bodyMedium?.copyWith(
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              );
              void open(Widget child) =>
                  Navigator.of(context)
                      .push(MaterialPageRoute<void>(builder: (_) => child));
              return ListView(
                padding: const EdgeInsets.fromLTRB(20, 4, 20, 28),
                children: [
                  _RoomGallery(id: roomId, label: destination.label, ar: ar),
                  const SizedBox(height: 18),
                  Text(
                    "${data['category']} · ${destination.code}",
                    style: theme.textTheme.labelLarge?.copyWith(
                      color: colors.primary,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    destination.label,
                    style: theme.textTheme.titleLarge?.copyWith(
                      fontSize: 22,
                      fontWeight: FontWeight.w800,
                      height: 1.23,
                    ),
                  ),
                  const SizedBox(height: 10),
                  Text(buildingName, style: theme.textTheme.bodyMedium),
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 18,
                    runSpacing: 9,
                    children: [
                      fact(Icons.place_outlined, floorLabel),
                      if (data['searchable'] == true &&
                          data['capacity'] != null)
                        fact(Icons.people_outline, "${data['capacity']} orang"),
                    ],
                  ),
                  const SizedBox(height: 16),
                  Text(
                    data['description'] as String,
                    style: theme.textTheme.bodyMedium?.copyWith(height: 1.55),
                  ),
                  const SizedBox(height: 16),
                  Text(
                    'Fasilitas',
                    style: theme.textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 16,
                    runSpacing: 10,
                    children: [
                      for (final f in facilities)
                        fact(_amenity(f), f[0].toUpperCase() + f.substring(1)),
                    ],
                  ),
                  const SizedBox(height: 22),
                  if (ar) ...[
                    _RoomAction(
                      label: 'Mulai Navigasi AR',
                      icon: Icons.view_in_ar_outlined,
                      action: () =>
                          open(const PhotoNavigation(startRoute: true)),
                    ),
                    const SizedBox(height: 10),
                  ],
                  OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(48, 48),
                    ),
                    icon: const Icon(Icons.map_outlined),
                    label: const Text('Lihat lokasi'),
                    onPressed: () => open(
                      NavigationMapScreen(
                        buildingId: buildingId,
                        destinationNodeId: destination.nodeId,
                        initialStartNodeId: start,
                      ),
                    ),
                  ),
                  ExpansionTile(
                    tilePadding: EdgeInsets.zero,
                    title: Text(
                      ar ? 'Tentang simulasi foto' : 'Panduan navigasi',
                    ),
                    childrenPadding: const EdgeInsets.only(bottom: 14),
                    children: [
                      Text(
                        ar
                            ? 'Delapan foto memperlihatkan jalur menuju laboratorium. Simulasi ini tidak memakai kamera atau melacak posisi.'
                            : 'Pilih Lihat lokasi, lalu tentukan titik awal di denah untuk melihat rute menuju ruangan ini.',
                      ),
                    ],
                  ),
                  if (book) ...[
                    const SizedBox(height: 12),
                    Text(
                      'Penggunaan ruang',
                      style: theme.textTheme.titleMedium,
                    ),
                    const Text(
                      'Periksa jadwal untuk waktu yang kamu pilih. Hasil mengikuti data yang tercatat.',
                    ),
                    const SizedBox(height: 12),
                    _RoomAction(
                      label: 'Cek ketersediaan',
                      icon: Icons.event_available_outlined,
                      action: () => open(const ClassroomFinderScreen()),
                    ),
                    if (data['reservable'] == true && role == 'student')
                      TextButton(
                        onPressed: () =>
                            open(ReservationForm(initialRoom: roomId)),
                        child: const Text('Reservasi ruangan'),
                      ),
                  ],
                  const SizedBox(height: 14),
                  Text(
                    'Informasi direktori · Penempatan ruang, kode, fasilitas dan kapasitas digunakan untuk demonstrasi. Konfirmasikan kondisi aktual kepada pihak fakultas.',
                    style: theme.textTheme.bodySmall?.copyWith(
                      color: colors.onSurfaceVariant,
                      height: 1.5,
                    ),
                  ),
                  if (related.isNotEmpty) ...[
                    const Divider(height: 32),
                    Text(
                      'Ruangan terkait di $floorLabel',
                      style: theme.textTheme.titleMedium,
                    ),
                    for (final d in related)
                      ListTile(
                        contentPadding: EdgeInsets.zero,
                        title: Text(d.label),
                        trailing: const Icon(Icons.chevron_right),
                        onTap: () => open(
                          RoomPage(
                            buildingId: buildingId,
                            roomId: d.roomId,
                            start: start,
                          ),
                        ),
                      ),
                  ],
                ],
              );
            },
          ),
        ),
      ),
    );
  }
}

// Only the exhibition catalogue is bundled. Always resolve the live public graph before display.
class ExhibitionRoomLink extends StatelessWidget {
  const ExhibitionRoomLink({
    super.key,
    required this.id,
    required this.name,
    required this.building,
  });
  final String id, name, building;
  @override
  Widget build(BuildContext context) {
    if (building != 'Gedung Dekanat Fakultas Teknik UNP' ||
        RoomPhoto.idFor(name.split(' (sebelumnya ').first) != id) {
      return const SizedBox.shrink();
    }
    return TextButton(
      onPressed: () => Navigator.push(
        context,
        MaterialPageRoute<void>(
          builder: (_) => RoomPage(buildingId: '5', roomId: id),
        ),
      ),
      child: const Text('Lihat detail ruangan'),
    );
  }
}

IconData _amenity(String label) {
  final f = label.toLowerCase();
  if (f.contains('kursi')) return Icons.chair_alt_outlined;
  if (f.contains('meja')) return Icons.table_restaurant_outlined;
  if (f.contains('jaringan')) return Icons.wifi;
  if (f.contains('wudu') || f.contains('wastafel')) {
    return Icons.water_drop_outlined;
  }
  if (RegExp('layar|komputer|papan|proyektor').hasMatch(f)) {
    return Icons.desktop_windows_outlined;
  }
  return Icons.layers_outlined;
}

class _RoomAction extends StatelessWidget {
  const _RoomAction({
    required this.label,
    required this.icon,
    required this.action,
  });
  final String label;
  final IconData icon;
  final VoidCallback action;
  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(
      borderRadius: BorderRadius.circular(14),
      gradient: const LinearGradient(
        begin: Alignment.topCenter,
        end: Alignment.bottomCenter,
        colors: [Color(0xff6253da), Color(0xff4734b7)],
      ),
    ),
    child: FilledButton.icon(
      style: FilledButton.styleFrom(
        minimumSize: const Size(48, 50),
        backgroundColor: Colors.transparent,
        foregroundColor: Colors.white,
      ),
      onPressed: action,
      icon: Icon(icon),
      label: Text(label),
    ),
  );
}

class _RoomGallery extends StatelessWidget {
  const _RoomGallery({required this.id, required this.label, required this.ar});
  final String id, label;
  final bool ar;
  @override
  Widget build(BuildContext context) {
    final photo = _roomPhotos[id];
    if (photo == null || photo.$1 != label) return const SizedBox.shrink();
    Widget frame(String path, String alt) => Material(
      color: Theme.of(context).colorScheme.surfaceContainerHigh,
      child: InkWell(
        onTap: () => Navigator.push(
          context,
          MaterialPageRoute<void>(
            fullscreenDialog: true,
            builder: (ctx) => Scaffold(
              backgroundColor: Colors.black,
              appBar: AppBar(title: Text(alt), leading: const CloseButton()),
              body: Center(
                child: InteractiveViewer(
                  maxScale: 4,
                  child: Image.asset(path, semanticLabel: alt),
                ),
              ),
            ),
          ),
        ),
        child: Stack(
          fit: StackFit.expand,
          children: [
            Image.asset(
              path,
              semanticLabel: 'Perbesar foto $alt',
              fit: BoxFit.cover,
              cacheWidth: 900,
              errorBuilder: (_, _, _) =>
                  const Center(child: Text('Foto tidak tersedia')),
            ),
            const Positioned(
              right: 8,
              top: 8,
              child: CircleAvatar(
                radius: 15,
                backgroundColor: Colors.black54,
                child: Icon(Icons.fullscreen, size: 20, color: Colors.white),
              ),
            ),
          ],
        ),
      ),
    );
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(18),
          child: AspectRatio(
            aspectRatio: ar ? 1.32 : 1.62,
            child: ar
                ? Row(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Expanded(
                        flex: 5,
                        child: frame(
                          'assets/photo_mm/7.webp',
                          'Pintu laboratorium',
                        ),
                      ),
                      const SizedBox(width: 4),
                      Expanded(
                        flex: 3,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Expanded(
                              child: frame('assets/photo_mm/5.webp', 'Koridor'),
                            ),
                            const SizedBox(height: 4),
                            Expanded(
                              child: frame('assets/photo_mm/2.webp', 'Tangga'),
                            ),
                          ],
                        ),
                      ),
                    ],
                  )
                : frame('assets/rooms/${photo.$2}.webp', label),
          ),
        ),
        const SizedBox(height: 6),
        Text(
          RoomPhoto.captionFor(id),
          style: Theme.of(context).textTheme.labelMedium,
        ),
      ],
    );
  }
}
