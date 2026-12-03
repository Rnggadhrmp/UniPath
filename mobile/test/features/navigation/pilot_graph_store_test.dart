import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/navigation/data/pilot_graph_store.dart';
import 'package:unipath/features/navigation/domain/dijkstra_service.dart';
import 'package:unipath/features/navigation/domain/navigation_models.dart';

void main() {
  late Directory directory;
  late PilotGraphStore store;

  setUp(() async {
    directory = await Directory.systemTemp.createTemp('unipath-pilot-graph-');
    store = PilotGraphStore(directoryProvider: () async => directory);
  });

  tearDown(() async {
    if (await directory.exists()) await directory.delete(recursive: true);
  });

  test('save and restore preserves stable nodes and directed edges', () async {
    final snapshot = _snapshot();
    await store.save(snapshot);

    final newSessionStore = PilotGraphStore(
      directoryProvider: () async => directory,
    );
    final restored = await newSessionStore.load();

    expect(restored, isNotNull);
    expect(restored!.imageSha256, snapshot.imageSha256);
    expect(restored.nodes.map((node) => node.id), ['P1', 'P2']);
    expect(restored.edges.single.source, 'P1');
    expect(restored.edges.single.target, 'P2');
    expect(restored.edges.single.bidirectional, isFalse);
    final savedEdge = (snapshot.toJson()['edges'] as List).single as Map;
    expect(savedEdge, containsPair('route_weight', 1));
    expect(savedEdge, isNot(contains('distance_meters')));
    expect(
      () => const DijkstraService().findRoute(
        _graph(restored),
        startNodeId: 'P2',
        destinationNodeId: 'P1',
      ),
      throwsA(isA<RouteException>()),
    );
  });

  test('restored bidirectional edge still routes both ways', () async {
    final snapshot = _snapshot(bidirectional: true);
    await store.save(snapshot);
    final restored = (await store.load())!;
    final graph = _graph(restored);

    expect(
      const DijkstraService()
          .findRoute(graph, startNodeId: 'P1', destinationNodeId: 'P2')
          .nodePath,
      ['P1', 'P2'],
    );
    expect(
      const DijkstraService()
          .findRoute(graph, startNodeId: 'P2', destinationNodeId: 'P1')
          .nodePath,
      ['P2', 'P1'],
    );
  });

  test('corridor route follows explicit directed waypoints only', () {
    final snapshot = _corridorSnapshot();
    final service = const DijkstraService();
    final graph = _graph(snapshot);

    final route = service.findRoute(
      graph,
      startNodeId: 'A',
      destinationNodeId: 'B',
    );
    expect(route.nodePath, ['A', 'J1', 'B']);
    expect(route.edgePath, ['S1', 'S2']);
    expect(route.totalWeight, 2);
    expect(
      snapshot.edges.any((edge) => edge.source == 'A' && edge.target == 'B'),
      isFalse,
    );
    expect(
      () => service.findRoute(graph, startNodeId: 'B', destinationNodeId: 'A'),
      throwsA(
        isA<RouteException>().having(
          (error) => error.failure,
          'failure',
          RouteFailure.unreachable,
        ),
      ),
    );
    expect(
      () => service.findRoute(graph, startNodeId: 'A', destinationNodeId: 'D'),
      throwsA(isA<RouteException>()),
    );

    final withoutOneEdge = _graph(
      _corridorSnapshot(edges: snapshot.edges.take(1).toList()),
    );
    expect(
      () => service.findRoute(
        withoutOneEdge,
        startNodeId: 'A',
        destinationNodeId: 'B',
      ),
      throwsA(isA<RouteException>()),
    );

    final withoutWaypoint = _corridorSnapshot(
      nodes: snapshot.nodes.where((node) => node.id != 'J1').toList(),
      edges: snapshot.edges
          .where((edge) => edge.source != 'J1' && edge.target != 'J1')
          .toList(),
    );
    expect(
      () => service.findRoute(
        _graph(withoutWaypoint),
        startNodeId: 'A',
        destinationNodeId: 'B',
      ),
      throwsA(isA<RouteException>()),
    );
  });

  test('empty graph can be saved, loaded, and deleted', () async {
    await store.save(_snapshot(nodes: const [], edges: const []));
    expect(await store.hasSavedGraph(), isTrue);
    expect((await store.load())!.nodes, isEmpty);
    await store.delete();
    expect(await store.hasSavedGraph(), isFalse);
    expect(await store.load(), isNull);
  });

  test('saving again replaces the previous complete snapshot', () async {
    await store.save(_snapshot(nodes: [_node('P1', .2)], edges: const []));
    await store.save(_snapshot());

    final restored = (await store.load())!;
    expect(restored.nodes, hasLength(2));
    expect(restored.edges.single.id, 'S1');
  });

  test('failed atomic save preserves the previous valid snapshot', () async {
    await store.save(_snapshot(nodes: [_node('P1', .2)], edges: const []));
    final temporaryPath =
        '${directory.path}${Platform.pathSeparator}${PilotGraphStore.fileName}.tmp';
    await Directory(temporaryPath).create();

    await expectLater(
      store.save(_snapshot()),
      throwsA(isA<FileSystemException>()),
    );

    final restored = await store.load();
    expect(restored, isNotNull);
    expect(restored!.nodes.map((node) => node.id), ['P1']);
    expect(restored.edges, isEmpty);
  });

  test('fingerprint changes when PNG bytes change', () {
    final original = PilotGraphSnapshot.fingerprint(
      Uint8List.fromList([1, 2, 3]),
    );
    final different = PilotGraphSnapshot.fingerprint(
      Uint8List.fromList([1, 2, 4]),
    );

    expect(original, hasLength(64));
    expect(different, isNot(original));
  });

  test('missing snapshot is a safe empty state', () async {
    expect(await store.hasSavedGraph(), isFalse);
    expect(await store.load(), isNull);
  });

  test('malformed JSON and unsupported versions are rejected', () async {
    final file = File(
      '${directory.path}${Platform.pathSeparator}${PilotGraphStore.fileName}',
    );
    await file.writeAsString('{broken');
    await expectLater(store.load(), throwsA(isA<FormatException>()));

    final unsupported = _snapshot().toJson()..['schema_version'] = 7;
    await file.writeAsString(jsonEncode(unsupported));
    await expectLater(store.load(), throwsA(isA<FormatException>()));
  });

  test('version 1 snapshots migrate without losing saved pilot data', () async {
    final legacy = _snapshot().toJson()..['schema_version'] = 1;
    final legacyEdge = (legacy['edges'] as List).single as Map;
    legacyEdge['distance_meters'] = legacyEdge.remove('route_weight');

    final restored = PilotGraphSnapshot.fromJson(legacy);

    expect(restored.nodes.map((node) => node.id), ['P1', 'P2']);
    expect(restored.edges.single.bidirectional, isFalse);
    expect(restored.edges.single.distanceMeters, 1);
    expect(restored.toJson()['schema_version'], 2);
    final migratedEdge = (restored.toJson()['edges'] as List).single as Map;
    expect(migratedEdge, containsPair('route_weight', 1));
    expect(migratedEdge, isNot(contains('distance_meters')));
  });

  test(
    'duplicate node IDs, bad coordinates, and missing endpoints are rejected',
    () {
      final duplicateNodes = _snapshot().toJson();
      duplicateNodes['nodes'] = [
        ...(duplicateNodes['nodes'] as List),
        (duplicateNodes['nodes'] as List).first,
      ];
      expect(
        () => PilotGraphSnapshot.fromJson(duplicateNodes),
        throwsA(isA<FormatException>()),
      );

      final duplicateEdges = _snapshot(bidirectional: true).toJson();
      duplicateEdges['edges'] = [
        ...(duplicateEdges['edges'] as List),
        (duplicateEdges['edges'] as List).first,
      ];
      expect(
        () => PilotGraphSnapshot.fromJson(duplicateEdges),
        throwsA(isA<FormatException>()),
      );

      final invalidCoordinates = _snapshot().toJson();
      (invalidCoordinates['nodes'] as List).first['x'] = 1.5;
      expect(
        () => PilotGraphSnapshot.fromJson(invalidCoordinates),
        throwsA(isA<FormatException>()),
      );

      final invalidWeight = _snapshot().toJson();
      (invalidWeight['edges'] as List).single['route_weight'] = 2;
      expect(
        () => PilotGraphSnapshot.fromJson(invalidWeight),
        throwsA(isA<FormatException>()),
      );

      final missingEndpoint = _snapshot().toJson();
      (missingEndpoint['edges'] as List).single['target'] = 'P404';
      expect(
        () => PilotGraphSnapshot.fromJson(missingEndpoint),
        throwsA(isA<FormatException>()),
      );
    },
  );
}

PilotGraphSnapshot _snapshot({
  List<NavigationNode>? nodes,
  List<NavigationEdge>? edges,
  bool bidirectional = false,
}) => PilotGraphSnapshot(
  imageSha256: 'a' * 64,
  nodes: nodes ?? [_node('P1', .2), _node('P2', .8)],
  edges:
      edges ??
      [
        NavigationEdge(
          id: 'S1',
          source: 'P1',
          target: 'P2',
          distanceMeters: 1,
          connectionType: 'corridor',
          bidirectional: bidirectional,
          active: true,
        ),
      ],
);

NavigationNode _node(String id, double x) => NavigationNode(
  id: id,
  floorId: 'pilot-floor',
  name: id,
  type: 'area',
  x: x,
  y: .5,
  active: true,
);

PilotGraphSnapshot _corridorSnapshot({
  List<NavigationNode>? nodes,
  List<NavigationEdge>? edges,
}) => PilotGraphSnapshot(
  imageSha256: 'c' * 64,
  nodes:
      nodes ??
      [
        _node('A', .1),
        const NavigationNode(
          id: 'J1',
          floorId: 'pilot-floor',
          name: null,
          type: 'junction',
          x: .5,
          y: .5,
          active: true,
        ),
        _node('B', .9),
        _node('D', .5),
      ],
  edges: edges ?? [_edge('S1', 'A', 'J1'), _edge('S2', 'J1', 'B')],
);

NavigationEdge _edge(String id, String source, String target) => NavigationEdge(
  id: id,
  source: source,
  target: target,
  distanceMeters: 1,
  connectionType: 'corridor',
  bidirectional: false,
  active: true,
);

NavigationGraph _graph(PilotGraphSnapshot snapshot) => NavigationGraph(
  buildingId: 'pilot-local',
  graphVersion: 0,
  isSimulation: true,
  floors: const [
    NavigationFloor(
      id: 'pilot-floor',
      number: 1,
      label: 'Denah konseptual',
      floorplanUrl: '',
    ),
  ],
  nodes: snapshot.nodes,
  edges: snapshot.edges,
  destinations: const [],
);
