import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/navigation/domain/navigation_models.dart';
import 'package:unipath/features/navigation/domain/qr_checkpoint.dart';

void main() {
  group('QrCheckpointResolution', () {
    test('parses the documented response fields', () {
      final checkpoint = QrCheckpointResolution.fromJson(_response());

      expect(checkpoint.checkpointId, '51');
      expect(checkpoint.nodeId, '44');
      expect(checkpoint.floorId, '3');
      expect(checkpoint.buildingId, '12');
      expect(checkpoint.graphVersion, 3);
      expect(checkpoint.isSimulation, isTrue);
    });

    test('rejects malformed identifiers and missing response values', () {
      expect(
        () => QrCheckpointResolution.fromJson({..._response(), 'node_id': 44}),
        throwsFormatException,
      );
      expect(
        () => QrCheckpointResolution.fromJson({
          ..._response(),
          'graph_version': '3',
        }),
        throwsFormatException,
      );
    });

    test('accepts a matching active node in the selected graph', () {
      QrCheckpointResolution.fromJson(_response())
          .validateForGraph(_graph(), selectedBuildingId: '12');
    });

    test('rejects a checkpoint for another building', () {
      expect(
        () =>
            QrCheckpointResolution.fromJson(_response())
                .validateForGraph(_graph(), selectedBuildingId: '99'),
        throwsA(
          isA<QrResolutionValidationException>().having(
            (error) => error.issue,
            'issue',
            QrResolutionIssue.buildingMismatch,
          ),
        ),
      );
    });

    test('rejects graph version and floor mismatches', () {
      final checkpoint = QrCheckpointResolution.fromJson(_response());
      expect(
        () => checkpoint.validateForGraph(
          _graph(version: 4),
          selectedBuildingId: '12',
        ),
        throwsA(
          isA<QrResolutionValidationException>().having(
            (error) => error.issue,
            'issue',
            QrResolutionIssue.graphVersionMismatch,
          ),
        ),
      );
      expect(
        () =>
            QrCheckpointResolution.fromJson({..._response(), 'floor_id': '999'})
                .validateForGraph(_graph(), selectedBuildingId: '12'),
        throwsA(
          isA<QrResolutionValidationException>().having(
            (error) => error.issue,
            'issue',
            QrResolutionIssue.floorMismatch,
          ),
        ),
      );
    });

    test('rejects missing, inactive, or floor-inconsistent nodes', () {
      final checkpoint = QrCheckpointResolution.fromJson(_response());
      for (final graph in [
        _graph(nodes: const []),
        _graph(nodeActive: false),
        _graph(nodeFloorId: '4'),
      ]) {
        expect(
          () => checkpoint.validateForGraph(graph, selectedBuildingId: '12'),
          throwsA(
            isA<QrResolutionValidationException>().having(
              (error) => error.issue,
              'issue',
              QrResolutionIssue.nodeUnavailable,
            ),
          ),
        );
      }
    });
  });
}

Map<String, dynamic> _response() => {
  'checkpoint_id': '51',
  'node_id': '44',
  'floor_id': '3',
  'building_id': '12',
  'label': 'Pintu simulasi',
  'graph_version': 3,
  'is_simulation': true,
};

NavigationGraph _graph({
  int version = 3,
  List<NavigationNode>? nodes,
  bool nodeActive = true,
  String nodeFloorId = '3',
}) => NavigationGraph(
  buildingId: '12',
  graphVersion: version,
  isSimulation: true,
  floors: const [
    NavigationFloor(
      id: '3',
      number: 1,
      label: 'Lantai 1',
      floorplanUrl: '/api/v1/buildings/12/floors/3/floorplan',
    ),
    NavigationFloor(
      id: '4',
      number: 2,
      label: 'Lantai 2',
      floorplanUrl: '/api/v1/buildings/12/floors/4/floorplan',
    ),
  ],
  nodes:
      nodes ??
      [
        NavigationNode(
          id: '44',
          floorId: nodeFloorId,
          name: 'Koridor',
          type: 'corridor',
          x: .3,
          y: .4,
          active: nodeActive,
        ),
      ],
  edges: const [],
  destinations: const [],
);
