import 'package:flutter/material.dart' hide NavigationDestination;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/navigation/application/navigation_providers.dart';
import 'package:unipath/features/navigation/domain/navigation_models.dart';
import 'package:unipath/features/navigation/presentation/building_navigation_screen.dart';
import 'package:unipath/features/navigation/presentation/navigation_discovery_screen.dart';

void main() {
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

    expect(find.text('Gedung Demo'), findsOneWidget);
    expect(find.textContaining('SIMULASI'), findsOneWidget);
    await tester.tap(find.text('Gedung Demo'));
    await tester.pumpAndSettle();

    expect(find.byType(BuildingNavigationScreen), findsOneWidget);
    expect(find.textContaining('SIMULASI'), findsOneWidget);
    expect(find.text('Pilih ruangan tujuan'), findsOneWidget);
    expect(find.text('Ruang 101'), findsOneWidget);
    expect(find.text('Lantai 1'), findsWidgets);
  });
}

const _building = NavigationBuilding(
  id: '1',
  code: 'BLD-A',
  name: 'Gedung Demo',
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
      floorId: '1',
    ),
  ],
);
