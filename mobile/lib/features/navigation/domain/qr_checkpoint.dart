import 'navigation_models.dart';

enum QrResolutionIssue {
  buildingMismatch,
  graphVersionMismatch,
  floorMismatch,
  nodeUnavailable,
}

class QrResolutionValidationException implements Exception {
  const QrResolutionValidationException(this.issue);

  final QrResolutionIssue issue;
}

class QrCheckpointResolution {
  const QrCheckpointResolution({
    required this.checkpointId,
    required this.nodeId,
    required this.floorId,
    required this.buildingId,
    required this.label,
    required this.graphVersion,
    required this.isSimulation,
  });

  final String checkpointId;
  final String nodeId;
  final String floorId;
  final String buildingId;
  final String label;
  final int graphVersion;
  final bool isSimulation;

  factory QrCheckpointResolution.fromJson(Map<String, dynamic> json) {
    return QrCheckpointResolution(
      checkpointId: _qrId(json['checkpoint_id'], 'checkpoint_id'),
      nodeId: _qrId(json['node_id'], 'node_id'),
      floorId: _qrId(json['floor_id'], 'floor_id'),
      buildingId: _qrId(json['building_id'], 'building_id'),
      label: _qrString(json['label'], 'label'),
      graphVersion: _qrInt(json['graph_version'], 'graph_version'),
      isSimulation: _qrBool(json['is_simulation'], 'is_simulation'),
    );
  }

  void validateForGraph(
    NavigationGraph graph, {
    required String selectedBuildingId,
  }) {
    if (buildingId != selectedBuildingId || graph.buildingId != buildingId) {
      throw const QrResolutionValidationException(
        QrResolutionIssue.buildingMismatch,
      );
    }
    if (graphVersion != graph.graphVersion) {
      throw const QrResolutionValidationException(
        QrResolutionIssue.graphVersionMismatch,
      );
    }
    if (!graph.floors.any((floor) => floor.id == floorId)) {
      throw const QrResolutionValidationException(
        QrResolutionIssue.floorMismatch,
      );
    }
    NavigationNode? node;
    for (final candidate in graph.nodes) {
      if (candidate.id == nodeId) {
        node = candidate;
        break;
      }
    }
    if (node == null || !node.active || node.floorId != floorId) {
      throw const QrResolutionValidationException(
        QrResolutionIssue.nodeUnavailable,
      );
    }
  }
}

String _qrId(Object? value, String field) {
  if (value is String && RegExp(r'^\d+$').hasMatch(value)) return value;
  throw FormatException('QR $field tidak valid.');
}

String _qrString(Object? value, String field) {
  if (value is String && value.isNotEmpty) return value;
  throw FormatException('QR $field tidak valid.');
}

int _qrInt(Object? value, String field) {
  if (value is int && value >= 0) return value;
  throw FormatException('QR $field tidak valid.');
}

bool _qrBool(Object? value, String field) {
  if (value is bool) return value;
  throw FormatException('QR $field tidak valid.');
}
