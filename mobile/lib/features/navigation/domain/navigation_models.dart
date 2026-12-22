import 'dart:typed_data';

class NavigationBuilding {
  const NavigationBuilding({
    required this.id,
    required this.code,
    required this.name,
    required this.latitude,
    required this.longitude,
    required this.graphVersion,
    required this.isSimulation,
    this.description,
    this.status,
    this.floors = const [],
  });

  final String id;
  final String code;
  final String name;
  final double latitude;
  final double longitude;
  final int graphVersion;
  final bool isSimulation;
  final String? description;
  final String? status;
  final List<NavigationFloor> floors;

  factory NavigationBuilding.fromJson(
    Map<String, dynamic> json,
  ) => NavigationBuilding(
    id: _id(json['id'], 'building.id'),
    code: _string(json['code'], 'building.code'),
    name: _string(json['name'], 'building.name'),
    latitude: _number(json['latitude'], 'building.latitude'),
    longitude: _number(json['longitude'], 'building.longitude'),
    graphVersion: _integer(json['graph_version'], 'building.graph_version'),
    isSimulation: _boolean(json['is_simulation'], 'building.is_simulation'),
    description: _optionalString(json['description'], 'building.description'),
    status: _optionalString(json['status'], 'building.status'),
    floors: json.containsKey('floors')
        ? _list(json['floors'], 'building.floors')
              .map((item) => NavigationFloor.fromJson(_object(item, 'floor')))
              .toList(growable: false)
        : const [],
  );
}

class NavigationFloor {
  const NavigationFloor({
    required this.id,
    required this.number,
    required this.label,
    required this.floorplanUrl,
    this.widthM,
    this.heightM,
  });

  final String id;
  final int number;
  final String label;
  final String floorplanUrl;
  final double? widthM;
  final double? heightM;

  factory NavigationFloor.fromJson(Map<String, dynamic> json) =>
      NavigationFloor(
        id: _id(json['id'], 'floor.id'),
        number: _integer(json['number'], 'floor.number'),
        label: _string(json['label'], 'floor.label'),
        floorplanUrl: _string(json['floorplan_url'], 'floor.floorplan_url'),
        widthM: _optionalNumber(json['width_m'], 'floor.width_m'),
        heightM: _optionalNumber(json['height_m'], 'floor.height_m'),
      );
}

class NavigationNode {
  const NavigationNode({
    required this.id,
    required this.floorId,
    required this.name,
    required this.type,
    required this.x,
    required this.y,
    required this.active,
    this.roomId,
  });

  final String id;
  final String floorId;
  final String? roomId;
  final String? name;
  final String type;
  final double x;
  final double y;
  final bool active;

  factory NavigationNode.fromJson(Map<String, dynamic> json) => NavigationNode(
    id: _id(json['id'], 'node.id'),
    floorId: _id(json['floor_id'], 'node.floor_id'),
    roomId: json['room_id'] == null
        ? null
        : _id(json['room_id'], 'node.room_id'),
    name: _optionalString(json['name'], 'node.name'),
    type: _string(json['type'], 'node.type'),
    x: _number(json['x'], 'node.x'),
    y: _number(json['y'], 'node.y'),
    active: _boolean(json['active'], 'node.active'),
  );
}

class NavigationEdge {
  const NavigationEdge({
    required this.id,
    required this.source,
    required this.target,
    required this.distanceMeters,
    required this.connectionType,
    required this.bidirectional,
    required this.active,
  });

  final String id;
  final String source;
  final String target;
  final double distanceMeters;
  final String connectionType;
  final bool bidirectional;
  final bool active;

  factory NavigationEdge.fromJson(Map<String, dynamic> json) => NavigationEdge(
    id: _id(json['id'], 'edge.id'),
    source: _id(json['source'], 'edge.source'),
    target: _id(json['target'], 'edge.target'),
    distanceMeters: _number(json['distance_meters'], 'edge.distance_meters'),
    connectionType: _string(json['connection_type'], 'edge.connection_type'),
    bidirectional: _boolean(json['bidirectional'], 'edge.bidirectional'),
    active: _boolean(json['active'], 'edge.active'),
  );
}

class NavigationDestination {
  const NavigationDestination({
    required this.roomId,
    required this.nodeId,
    required this.label,
    required this.floorId,
    this.directory,
    this.code,
  });

  final String roomId;
  final String nodeId;
  final String label;
  final String floorId;
  final String? code;

  final Map<String, dynamic>? directory;

  factory NavigationDestination.fromJson(Map<String, dynamic> json) =>
      NavigationDestination(
        directory: json['directory'] as Map<String, dynamic>?,
        roomId: _id(json['room_id'], 'destination.room_id'),
        nodeId: _id(json['node_id'], 'destination.node_id'),
        label: _string(json['label'], 'destination.label'),
        floorId: _id(json['floor_id'], 'destination.floor_id'),
        code: json['code'] == null
            ? null
            : _string(json['code'], 'destination.code'),
      );
}

class NavigationGraph {
  const NavigationGraph({
    required this.buildingId,
    required this.graphVersion,
    required this.isSimulation,
    required this.floors,
    required this.nodes,
    required this.edges,
    required this.destinations,
  });

  final String buildingId;
  final int graphVersion;
  final bool isSimulation;
  final List<NavigationFloor> floors;
  final List<NavigationNode> nodes;
  final List<NavigationEdge> edges;
  final List<NavigationDestination> destinations;

  factory NavigationGraph.fromJson(Map<String, dynamic> json) =>
      NavigationGraph(
        buildingId: _id(json['building_id'], 'graph.building_id'),
        graphVersion: _integer(json['graph_version'], 'graph.graph_version'),
        isSimulation: _boolean(json['is_simulation'], 'graph.is_simulation'),
        floors: _list(json['floors'], 'graph.floors')
            .map((item) => NavigationFloor.fromJson(_object(item, 'floor')))
            .toList(growable: false),
        nodes: _list(json['nodes'], 'graph.nodes')
            .map((item) => NavigationNode.fromJson(_object(item, 'node')))
            .toList(growable: false),
        edges: _list(json['edges'], 'graph.edges')
            .map((item) => NavigationEdge.fromJson(_object(item, 'edge')))
            .toList(growable: false),
        destinations: _list(json['destinations'], 'graph.destinations')
            .map(
              (item) =>
                  NavigationDestination.fromJson(_object(item, 'destination')),
            )
            .toList(growable: false),
      );
}

class LocationSearchResult {
  const LocationSearchResult({
    required this.type,
    required this.id,
    required this.name,
    required this.buildingId,
    this.code,
    this.floorId,
    this.destinationNodeId,
    this.buildingName,
    this.floorLabel,
  });

  final String type;
  final String id;
  final String name;
  final String buildingId;
  final String? code;
  final String? floorId;
  final String? destinationNodeId;
  final String? buildingName;
  final String? floorLabel;

  factory LocationSearchResult.fromJson(Map<String, dynamic> json) =>
      LocationSearchResult(
        type: _string(json['type'], 'location.type'),
        id: _id(json['id'], 'location.id'),
        name: _string(json['name'], 'location.name'),
        code: json['code'] == null
            ? null
            : _string(json['code'], 'location.code'),
        buildingId: _id(json['building_id'], 'location.building_id'),
        buildingName: json['building_name'] as String?,
        floorLabel: json['floor_label'] as String?,
        floorId: json['floor_id'] == null
            ? null
            : _id(json['floor_id'], 'location.floor_id'),
        destinationNodeId: json['destination_node_id'] == null
            ? null
            : _id(json['destination_node_id'], 'location.destination_node_id'),
      );
}

class FloorplanAsset {
  const FloorplanAsset({required this.bytes, required this.contentType});

  final Uint8List bytes;
  final String contentType;
}

Map<String, dynamic> _object(Object? value, String field) {
  if (value is Map<String, dynamic>) return value;
  throw FormatException('$field harus berupa objek JSON.');
}

List<Object?> _list(Object? value, String field) {
  if (value is List<Object?>) return value;
  throw FormatException('$field harus berupa array JSON.');
}

String _string(Object? value, String field) {
  if (value is String) return value;
  throw FormatException('$field harus berupa string.');
}

String? _optionalString(Object? value, String field) {
  if (value == null || value is String) return value as String?;
  throw FormatException('$field harus berupa string atau null.');
}

String _id(Object? value, String field) {
  if (value is String && RegExp(r'^\d+$').hasMatch(value)) return value;
  throw FormatException('$field harus berupa ID desimal dalam format string.');
}

double _number(Object? value, String field) {
  if (value is num && value.isFinite) return value.toDouble();
  throw FormatException('$field harus berupa angka yang valid.');
}

double? _optionalNumber(Object? value, String field) {
  if (value == null) return null;
  return _number(value, field);
}

int _integer(Object? value, String field) {
  if (value is int) return value;
  if (value is num && value.isFinite && value == value.roundToDouble()) {
    return value.toInt();
  }
  throw FormatException('$field harus berupa bilangan bulat.');
}

bool _boolean(Object? value, String field) {
  if (value is bool) return value;
  throw FormatException('$field harus berupa boolean.');
}
