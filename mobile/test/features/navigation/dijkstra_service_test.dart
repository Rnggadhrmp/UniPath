import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/navigation/domain/dijkstra_service.dart';
import 'package:unipath/features/navigation/domain/navigation_models.dart';

void main() {
  const service = DijkstraService();

  test('chooses the lowest accumulated edge weight', () {
    final graph = _graph(
      nodes: [
        _node('1', '1'),
        _node('2', '1'),
        _node('3', '1'),
        _node('4', '1'),
      ],
      edges: [
        _edge('1', '1', '2', 10),
        _edge('2', '2', '4', 10),
        _edge('3', '1', '3', 2),
        _edge('4', '3', '4', 3),
      ],
    );

    final route = service.findRoute(
      graph,
      startNodeId: '1',
      destinationNodeId: '4',
    );

    expect(route.nodePath, ['1', '3', '4']);
    expect(route.edgePath, ['3', '4']);
    expect(route.totalWeight, 5);
    expect(route.floorSegments.single.nodeIds, ['1', '3', '4']);
  });

  test('handles cross-floor stairs and creates floor segments', () {
    final graph = _graph(
      nodes: [_node('1', '1'), _node('2', '1'), _node('3', '2')],
      edges: [
        _edge('10', '1', '2', 4),
        _edge('11', '2', '3', 8, type: 'stairs'),
      ],
    );

    final route = service.findRoute(
      graph,
      startNodeId: '1',
      destinationNodeId: '3',
    );

    expect(route.nodePath, ['1', '2', '3']);
    expect(route.edgePath, ['10', '11']);
    expect(route.totalWeight, 12);
    expect(route.floorSegments.map((segment) => segment.floorId), ['1', '2']);
    expect(route.floorSegments[0].edgeIds, ['10']);
    expect(route.floorSegments[1].edgeIds, isEmpty);
    expect(route.floorTransitions.single.connectionType, 'stairs');
  });

  test('respects directed and bidirectional edge semantics', () {
    final directed = _graph(
      nodes: [_node('1', '1'), _node('2', '1')],
      edges: [_edge('1', '1', '2', 3, bidirectional: false)],
    );
    expect(
      () =>
          service.findRoute(directed, startNodeId: '2', destinationNodeId: '1'),
      throwsA(
        isA<RouteException>().having(
          (error) => error.failure,
          'failure',
          RouteFailure.unreachable,
        ),
      ),
    );

    final bidirectional = _graph(
      nodes: [_node('1', '1'), _node('2', '1')],
      edges: [_edge('1', '1', '2', 3)],
    );
    expect(
      service
          .findRoute(bidirectional, startNodeId: '2', destinationNodeId: '1')
          .edgePath,
      ['1'],
    );
  });

  test('ignores inactive edges and reports an unreachable destination', () {
    final graph = _graph(
      nodes: [_node('1', '1'), _node('2', '1'), _node('3', '1')],
      edges: [_edge('1', '1', '2', 2, active: false), _edge('2', '2', '3', 2)],
    );
    expect(
      () => service.findRoute(graph, startNodeId: '1', destinationNodeId: '3'),
      throwsA(
        isA<RouteException>().having(
          (error) => error.failure,
          'failure',
          RouteFailure.unreachable,
        ),
      ),
    );
  });

  test('rejects invalid graph and inactive start or destination', () {
    final invalidGraph = _graph(
      nodes: [_node('1', '1', x: 1.1), _node('2', '1')],
      edges: [_edge('1', '1', '2', 1)],
    );
    expect(
      () => service.findRoute(
        invalidGraph,
        startNodeId: '1',
        destinationNodeId: '2',
      ),
      throwsA(
        isA<RouteException>().having(
          (error) => error.failure,
          'failure',
          RouteFailure.invalidGraph,
        ),
      ),
    );

    final inactive = _graph(
      nodes: [_node('1', '1', active: false), _node('2', '1')],
      edges: [],
    );
    expect(
      () =>
          service.findRoute(inactive, startNodeId: '1', destinationNodeId: '2'),
      throwsA(
        isA<RouteException>().having(
          (error) => error.failure,
          'failure',
          RouteFailure.invalidStart,
        ),
      ),
    );
    expect(
      () =>
          service.findRoute(inactive, startNodeId: '2', destinationNodeId: '1'),
      throwsA(
        isA<RouteException>().having(
          (error) => error.failure,
          'failure',
          RouteFailure.invalidDestination,
        ),
      ),
    );
  });

  test('start equal to destination returns a zero length route', () {
    final graph = _graph(nodes: [_node('1', '1')], edges: []);
    final route = service.findRoute(
      graph,
      startNodeId: '1',
      destinationNodeId: '1',
    );
    expect(route.nodePath, ['1']);
    expect(route.edgePath, isEmpty);
    expect(route.totalWeight, 0);
  });

  test('uses deterministic node id tie breaking for equal routes', () {
    final graph = _graph(
      nodes: [
        _node('1', '1'),
        _node('2', '1'),
        _node('3', '1'),
        _node('4', '1'),
      ],
      edges: [
        _edge('1', '1', '3', 1),
        _edge('2', '3', '4', 1),
        _edge('3', '1', '2', 1),
        _edge('4', '2', '4', 1),
      ],
    );
    final route = service.findRoute(
      graph,
      startNodeId: '1',
      destinationNodeId: '4',
    );
    expect(route.nodePath, ['1', '2', '4']);
  });

  test(
    'simulation V2 can route between floors through both stair connectors',
    () {
      final graph = _v2Graph();

      final westRoute = service.findRoute(
        graph,
        startNodeId: 'SIM-N-03',
        destinationNodeId: 'SIM-N-09',
      );
      expect(westRoute.nodePath, contains('SIM-S-L1-A'));
      expect(westRoute.nodePath, contains('SIM-S-L2-A'));
      expect(westRoute.nodePath, isNot(contains('SIM-S-L1-B')));
      expect(westRoute.floorTransitions.single.connectionType, 'stairs');
      expect(westRoute.totalWeight, closeTo(25.067, 0.001));

      final eastRoute = service.findRoute(
        graph,
        startNodeId: 'SIM-N-05',
        destinationNodeId: 'SIM-N-11',
      );
      expect(eastRoute.nodePath, contains('SIM-S-L1-B'));
      expect(eastRoute.nodePath, contains('SIM-S-L2-B'));
      expect(eastRoute.nodePath, isNot(contains('SIM-S-L1-A')));
      expect(eastRoute.floorTransitions.single.connectionType, 'stairs');
      expect(eastRoute.totalWeight, closeTo(25.867, 0.001));
    },
  );
}

NavigationGraph _graph({
  required List<NavigationNode> nodes,
  required List<NavigationEdge> edges,
}) => NavigationGraph(
  buildingId: '1',
  graphVersion: 2,
  isSimulation: true,
  floors: const [
    NavigationFloor(
      id: '1',
      number: 1,
      label: 'Lantai 1',
      floorplanUrl: '/api/v1/buildings/1/floors/1/floorplan',
    ),
    NavigationFloor(
      id: '2',
      number: 2,
      label: 'Lantai 2',
      floorplanUrl: '/api/v1/buildings/1/floors/2/floorplan',
    ),
  ],
  nodes: nodes,
  edges: edges,
  destinations: const [],
);

NavigationGraph _v2Graph() {
  final nodes = <String, NavigationNode>{};
  final edges = <NavigationEdge>[];
  var edgeNumber = 0;

  void addNode(String code, String floorId, double x, double y, String type) {
    nodes[code] = NavigationNode(
      id: code,
      floorId: floorId,
      name: null,
      type: type,
      x: x,
      y: y,
      active: true,
    );
  }

  void addEdge(
    String source,
    String target,
    double weight, {
    String type = 'corridor',
  }) {
    edgeNumber++;
    edges.add(_edge('$edgeNumber', source, target, weight, type: type));
  }

  for (var number = 1; number <= 12; number++) {
    final floor = number <= 6 ? 1 : 2;
    final position = (number - 1) % 6 + 1;
    addNode(
      'SIM-N-${number.toString().padLeft(2, '0')}',
      '$floor',
      position / 7,
      0.5,
      'room',
    );
  }

  for (final floor in [1, 2]) {
    for (final entry in {'W': 0.36, 'M': 0.50, 'E': 0.64}.entries) {
      addNode(
        'SIM-C-L$floor-${entry.key}',
        '$floor',
        entry.value,
        0.5,
        'corridor',
      );
    }
    for (final entry in {'A': 0.36, 'B': 0.64}.entries) {
      addNode(
        'SIM-S-L$floor-${entry.key}',
        '$floor',
        entry.value,
        0.42,
        'stairs',
      );
    }
  }

  for (final entry in {
    'FRONT': (0.50, 0.14),
    'BACK': (0.50, 0.86),
    'WEST': (0.08, 0.50),
    'EAST': (0.92, 0.50),
  }.entries) {
    addNode(
      'SIM-E-L1-${entry.key}',
      '1',
      entry.value.$1,
      entry.value.$2,
      'entrance',
    );
  }

  for (final floorData in [(floor: 1, start: 1), (floor: 2, start: 7)]) {
    final floor = floorData.floor;
    final start = floorData.start;
    final spine = [
      ('SIM-N-${start.toString().padLeft(2, '0')}', 1 / 7),
      ('SIM-N-${(start + 1).toString().padLeft(2, '0')}', 2 / 7),
      ('SIM-C-L$floor-W', 0.36),
      ('SIM-N-${(start + 2).toString().padLeft(2, '0')}', 3 / 7),
      ('SIM-C-L$floor-M', 0.50),
      ('SIM-N-${(start + 3).toString().padLeft(2, '0')}', 4 / 7),
      ('SIM-C-L$floor-E', 0.64),
      ('SIM-N-${(start + 4).toString().padLeft(2, '0')}', 5 / 7),
      ('SIM-N-${(start + 5).toString().padLeft(2, '0')}', 6 / 7),
    ];
    for (var index = 0; index < spine.length - 1; index++) {
      final from = spine[index];
      final to = spine[index + 1];
      addEdge(from.$1, to.$1, (to.$2 - from.$2).abs() * 70);
    }
    addEdge('SIM-C-L$floor-W', 'SIM-S-L$floor-A', 0.08 * 46.667);
    addEdge('SIM-C-L$floor-E', 'SIM-S-L$floor-B', 0.08 * 46.667);
  }

  addEdge('SIM-S-L1-A', 'SIM-S-L2-A', 8, type: 'stairs');
  addEdge('SIM-S-L1-B', 'SIM-S-L2-B', 8, type: 'stairs');
  addEdge('SIM-E-L1-FRONT', 'SIM-C-L1-M', 0.36 * 46.667, type: 'entrance');
  addEdge('SIM-E-L1-BACK', 'SIM-C-L1-M', 0.36 * 46.667, type: 'entrance');
  addEdge('SIM-E-L1-WEST', 'SIM-N-01', (1 / 7 - 0.08) * 70, type: 'entrance');
  addEdge('SIM-E-L1-EAST', 'SIM-N-06', (0.92 - 6 / 7) * 70, type: 'entrance');

  return _graph(nodes: nodes.values.toList(), edges: edges);
}

NavigationNode _node(
  String id,
  String floorId, {
  double x = 0.5,
  bool active = true,
}) => NavigationNode(
  id: id,
  floorId: floorId,
  name: null,
  type: 'corridor',
  x: x,
  y: 0.5,
  active: active,
);

NavigationEdge _edge(
  String id,
  String source,
  String target,
  double weight, {
  String type = 'corridor',
  bool bidirectional = true,
  bool active = true,
}) => NavigationEdge(
  id: id,
  source: source,
  target: target,
  distanceMeters: weight,
  connectionType: type,
  bidirectional: bidirectional,
  active: active,
);
