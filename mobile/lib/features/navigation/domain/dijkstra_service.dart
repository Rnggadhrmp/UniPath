import 'navigation_models.dart';

enum RouteFailure {
  invalidGraph,
  invalidStart,
  invalidDestination,
  unreachable,
}

class RouteException implements Exception {
  const RouteException(this.failure);

  final RouteFailure failure;
}

class RouteFloorSegment {
  const RouteFloorSegment({
    required this.floorId,
    required this.nodeIds,
    required this.edgeIds,
  });

  final String floorId;
  final List<String> nodeIds;
  final List<String> edgeIds;
}

class FloorTransition {
  const FloorTransition({
    required this.edgeId,
    required this.fromFloorId,
    required this.toFloorId,
    required this.connectionType,
    required this.weight,
  });

  final String edgeId;
  final String fromFloorId;
  final String toFloorId;
  final String connectionType;
  final double weight;
}

class NavigationRoute {
  const NavigationRoute({
    required this.nodePath,
    required this.edgePath,
    required this.totalWeight,
    required this.floorSegments,
    required this.floorTransitions,
  });

  final List<String> nodePath;
  final List<String> edgePath;
  final double totalWeight;
  final List<RouteFloorSegment> floorSegments;
  final List<FloorTransition> floorTransitions;
}

class DijkstraService {
  const DijkstraService();

  NavigationRoute findRoute(
    NavigationGraph graph, {
    required String startNodeId,
    required String destinationNodeId,
  }) {
    final nodes = _validateGraph(graph);
    final activeNodes = nodes.values.where((node) => node.active).toList();
    final start = nodes[startNodeId];
    final destination = nodes[destinationNodeId];
    if (start == null || !start.active) {
      throw const RouteException(RouteFailure.invalidStart);
    }
    if (destination == null || !destination.active) {
      throw const RouteException(RouteFailure.invalidDestination);
    }
    if (startNodeId == destinationNodeId) {
      return _buildRoute(graph, [startNodeId], const [], 0);
    }

    final adjacency = <String, List<_Arc>>{
      for (final node in activeNodes) node.id: <_Arc>[],
    };
    for (final edge in graph.edges.where((edge) => edge.active)) {
      adjacency[edge.source]!.add(_Arc(edge.target, edge));
      if (edge.bidirectional) {
        adjacency[edge.target]!.add(_Arc(edge.source, edge));
      }
    }
    for (final arcs in adjacency.values) {
      arcs.sort((a, b) {
        final targetOrder = a.targetId.compareTo(b.targetId);
        return targetOrder == 0 ? a.edge.id.compareTo(b.edge.id) : targetOrder;
      });
    }

    final distances = <String, double>{startNodeId: 0};
    final paths = <String, List<String>>{
      startNodeId: [startNodeId],
    };
    final previous = <String, _Previous>{};
    final unvisited = activeNodes.map((node) => node.id).toSet();

    while (unvisited.isNotEmpty) {
      final current = unvisited.where(distances.containsKey).fold<String?>(
        null,
        (best, candidate) {
          if (best == null) return candidate;
          final distanceOrder = distances[candidate]!.compareTo(
            distances[best]!,
          );
          return distanceOrder < 0 ||
                  (distanceOrder == 0 && candidate.compareTo(best) < 0)
              ? candidate
              : best;
        },
      );
      if (current == null) break;
      unvisited.remove(current);
      if (current == destinationNodeId) break;

      for (final arc in adjacency[current] ?? const <_Arc>[]) {
        if (!unvisited.contains(arc.targetId)) continue;
        final candidateDistance = distances[current]! + arc.edge.distanceMeters;
        final candidatePath = [...paths[current]!, arc.targetId];
        final oldDistance = distances[arc.targetId];
        final oldPath = paths[arc.targetId];
        final isBetter =
            oldDistance == null ||
            candidateDistance < oldDistance ||
            (candidateDistance == oldDistance &&
                _comparePaths(candidatePath, oldPath!) < 0);
        if (isBetter) {
          distances[arc.targetId] = candidateDistance;
          paths[arc.targetId] = candidatePath;
          previous[arc.targetId] = _Previous(current, arc.edge);
        }
      }
    }

    final total = distances[destinationNodeId];
    if (total == null) throw const RouteException(RouteFailure.unreachable);

    final edgePath = <String>[];
    var current = destinationNodeId;
    while (current != startNodeId) {
      final step = previous[current];
      if (step == null) throw const RouteException(RouteFailure.invalidGraph);
      edgePath.add(step.edge.id);
      current = step.previousNodeId;
    }

    return _buildRoute(
      graph,
      paths[destinationNodeId]!,
      edgePath.reversed.toList(growable: false),
      total,
    );
  }

  Map<String, NavigationNode> _validateGraph(NavigationGraph graph) {
    final floorIds = graph.floors.map((floor) => floor.id).toSet();
    if (floorIds.length != graph.floors.length || floorIds.isEmpty) {
      throw const RouteException(RouteFailure.invalidGraph);
    }

    final nodes = <String, NavigationNode>{};
    for (final node in graph.nodes) {
      if (nodes.containsKey(node.id) ||
          !floorIds.contains(node.floorId) ||
          !node.x.isFinite ||
          !node.y.isFinite ||
          node.x < 0 ||
          node.x > 1 ||
          node.y < 0 ||
          node.y > 1) {
        throw const RouteException(RouteFailure.invalidGraph);
      }
      nodes[node.id] = node;
    }

    final edgeIds = <String>{};
    for (final edge in graph.edges.where((edge) => edge.active)) {
      final source = nodes[edge.source];
      final target = nodes[edge.target];
      if (!edgeIds.add(edge.id) ||
          source == null ||
          target == null ||
          !source.active ||
          !target.active ||
          !edge.distanceMeters.isFinite ||
          edge.distanceMeters <= 0 ||
          (source.floorId != target.floorId &&
              edge.connectionType != 'stairs' &&
              edge.connectionType != 'lift')) {
        throw const RouteException(RouteFailure.invalidGraph);
      }
    }
    if (nodes.isEmpty) throw const RouteException(RouteFailure.invalidGraph);
    return nodes;
  }

  NavigationRoute _buildRoute(
    NavigationGraph graph,
    List<String> nodePath,
    List<String> edgePath,
    double total,
  ) {
    final nodes = {for (final node in graph.nodes) node.id: node};
    final edges = {for (final edge in graph.edges) edge.id: edge};
    final segmentNodes = <List<String>>[];
    final segmentEdges = <List<String>>[];
    final segmentFloors = <String>[];
    final transitions = <FloorTransition>[];

    for (var index = 0; index < nodePath.length; index++) {
      final node = nodes[nodePath[index]]!;
      if (segmentFloors.isEmpty || segmentFloors.last != node.floorId) {
        segmentFloors.add(node.floorId);
        segmentNodes.add([node.id]);
        segmentEdges.add([]);
        if (index > 0) {
          final previousNode = nodes[nodePath[index - 1]]!;
          final edge = edges[edgePath[index - 1]]!;
          transitions.add(
            FloorTransition(
              edgeId: edge.id,
              fromFloorId: previousNode.floorId,
              toFloorId: node.floorId,
              connectionType: edge.connectionType,
              weight: edge.distanceMeters,
            ),
          );
        }
      } else {
        segmentNodes.last.add(node.id);
        segmentEdges.last.add(edgePath[index - 1]);
      }
    }

    return NavigationRoute(
      nodePath: List.unmodifiable(nodePath),
      edgePath: List.unmodifiable(edgePath),
      totalWeight: total,
      floorSegments: List.generate(
        segmentFloors.length,
        (index) => RouteFloorSegment(
          floorId: segmentFloors[index],
          nodeIds: List.unmodifiable(segmentNodes[index]),
          edgeIds: List.unmodifiable(segmentEdges[index]),
        ),
        growable: false,
      ),
      floorTransitions: List.unmodifiable(transitions),
    );
  }

  int _comparePaths(List<String> left, List<String> right) =>
      left.join('\u0000').compareTo(right.join('\u0000'));
}

class _Arc {
  const _Arc(this.targetId, this.edge);

  final String targetId;
  final NavigationEdge edge;
}

class _Previous {
  const _Previous(this.previousNodeId, this.edge);

  final String previousNodeId;
  final NavigationEdge edge;
}
