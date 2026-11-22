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
