import 'dart:async';

import 'package:flutter/material.dart' hide NavigationDestination;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/features/navigation/application/navigation_providers.dart';
import 'package:unipath/features/navigation/domain/navigation_models.dart';
import 'package:unipath/features/navigation/presentation/building_navigation_screen.dart';
import 'package:unipath/features/navigation/presentation/navigation_discovery_screen.dart';

void main() {
  testWidgets('building discovery exposes loading and empty states', (
    tester,
  ) async {
    final buildings = Completer<List<NavigationBuilding>>();
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          navigationBuildingsProvider.overrideWith((ref) => buildings.future),
        ],
        child: const MaterialApp(home: NavigationDiscoveryScreen()),
      ),
    );

    await tester.pump();
    expect(find.text('Memuat gedung...'), findsOneWidget);

    buildings.complete(const []);
    await tester.pumpAndSettle();
    expect(find.text('Belum ada gedung yang tersedia.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('building discovery shows a recoverable connection error', (
    tester,
  ) async {
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          navigationBuildingsProvider.overrideWith(
            (ref) async =>
                throw const ApiException(failure: ApiFailure.connection),
          ),
        ],
        child: const MaterialApp(home: NavigationDiscoveryScreen()),
      ),
    );
    await tester.pumpAndSettle();

    expect(
      find.text('Koneksi ke layanan kampus bermasalah. Periksa jaringan Anda.'),
      findsOneWidget,
    );
    expect(find.text('Coba lagi'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('search result shows API room code and name', (tester) async {
    tester.view.physicalSize = const Size(320, 640);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          locationSearchProvider('FTK').overrideWith(
            (ref) async => [
              const LocationSearchResult(
                type: 'room',
                id: '101',
                code: 'FTK-001',
                name: 'Ruang Multimedia',
                buildingId: '1',
                floorId: '1',
                destinationNodeId: '1',
              ),
            ],
          ),
        ],
        child: const MaterialApp(home: NavigationDiscoveryScreen()),
      ),
    );
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), 'FTK');
    await tester.pump(const Duration(milliseconds: 350));
    await tester.pumpAndSettle();

    expect(find.text('Ruang Multimedia'), findsOneWidget);
    expect(find.text('FTK-001'), findsOneWidget);
    expect(find.text('Ruangan'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('loads API buildings and opens the destination list', (
    tester,
  ) async {
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          navigationBuildingsProvider.overrideWith((ref) async => [_building]),
          buildingDetailProvider('1').overrideWith((ref) async => _building),
          navigationGraphProvider('1').overrideWith((ref) async => _graph),
        ],
        child: const MaterialApp(home: NavigationDiscoveryScreen()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Gedung FTK'), findsOneWidget);
    expect(find.text('BELUM DIVERIFIKASI · BLD-A'), findsOneWidget);
    await tester.tap(find.text('Gedung FTK'));
    await tester.pumpAndSettle();

    expect(find.byType(BuildingNavigationScreen), findsOneWidget);
    expect(find.text('BELUM DIVERIFIKASI · BUKAN DENAH RESMI'), findsOneWidget);
    expect(find.text('Pilih ruangan tujuan'), findsOneWidget);
    expect(find.text('Ruang 101'), findsOneWidget);
    expect(find.text('FTK-001'), findsOneWidget);
    expect(find.text('Lantai 1'), findsWidgets);
    expect(find.text('Denah konseptual'), findsOneWidget);
    expect(find.text('70.0 × 46.667 m'), findsNothing);
  });

  testWidgets('non-simulation building still displays floor dimensions', (
    tester,
  ) async {
    final building = NavigationBuilding(
      id: _building.id,
      code: _building.code,
      name: _building.name,
      latitude: _building.latitude,
      longitude: _building.longitude,
      graphVersion: _building.graphVersion,
      isSimulation: false,
      status: _building.status,
      floors: _floors,
    );
    final graph = NavigationGraph(
      buildingId: _graph.buildingId,
      graphVersion: _graph.graphVersion,
      isSimulation: false,
      floors: _floors,
      nodes: _graph.nodes,
      edges: _graph.edges,
      destinations: _graph.destinations,
    );
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          buildingDetailProvider('1').overrideWith((ref) async => building),
          navigationGraphProvider('1').overrideWith((ref) async => graph),
        ],
        child: const MaterialApp(
          home: BuildingNavigationScreen(buildingId: '1'),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('70.0 × 46.667 m'), findsOneWidget);
    expect(find.text('Denah konseptual'), findsNothing);
  });
}

const _building = NavigationBuilding(
  id: '1',
  code: 'BLD-A',
  name: 'Gedung FTK',
  latitude: -0.1,
  longitude: 100.1,
  graphVersion: 2,
  isSimulation: true,
  status: 'published',
  floors: _floors,
);

const _floors = [
  NavigationFloor(
    id: '1',
    number: 1,
    label: 'Lantai 1',
    floorplanUrl: '/api/v1/buildings/1/floors/1/floorplan',
    widthM: 70,
    heightM: 46.667,
  ),
];

const _graph = NavigationGraph(
  buildingId: '1',
  graphVersion: 2,
  isSimulation: true,
  floors: _floors,
  nodes: [
    NavigationNode(
      id: '1',
      floorId: '1',
      roomId: '10',
      name: 'Ruang 101',
      type: 'room',
      x: 0.5,
      y: 0.5,
      active: true,
    ),
  ],
  edges: [],
  destinations: [
    NavigationDestination(
      roomId: '10',
      nodeId: '1',
      label: 'Ruang 101',
      code: 'FTK-001',
      floorId: '1',
    ),
  ],
);
