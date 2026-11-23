import 'dart:typed_data';

import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/core/network/binary_api.dart';
import 'package:unipath/core/network/json_api.dart';
import 'package:unipath/features/navigation/data/navigation_repository.dart';
import 'package:unipath/features/navigation/domain/navigation_models.dart';

void main() {
  test('uses documented paths, envelope, and string identifiers', () async {
    final api = _FakeJsonApi({
      '/buildings': {
        'success': true,
        'data': [_buildingJson()],
      },
      '/buildings/12': {'success': true, 'data': _buildingJson(id: '12')},
      '/buildings/12/graph': {'success': true, 'data': _graphJson()},
      '/locations/search?q=Ruang+A': {
        'success': true,
        'data': [
          {
            'type': 'room',
            'id': '91',
            'code': 'FTK-001',
            'name': 'Ruang A',
            'building_id': '12',
            'floor_id': '3',
            'destination_node_id': '44',
          },
        ],
      },
    });
    final repository = NavigationRepository(
      api: api,
      binaryApi: _FakeBinaryApi(),
    );

    expect((await repository.getBuildings()).single.id, '1');
    expect((await repository.getBuilding('12')).id, '12');
    final graph = await repository.getGraph('12');
    expect(graph.nodes.single.id, '44');
    expect(graph.destinations.single.code, 'FTK-001');
    final search = await repository.searchLocations(' Ruang A ');
    expect(search.single.destinationNodeId, '44');
    expect(search.single.code, 'FTK-001');
    expect(search.single.name, 'Ruang A');
    expect(api.paths, [
      '/buildings',
      '/buildings/12',
      '/buildings/12/graph',
      '/locations/search?q=Ruang+A',
    ]);
  });

  test(
    'does not call search API for queries shorter than two characters',
    () async {
      final api = _FakeJsonApi({});
      final repository = NavigationRepository(
        api: api,
        binaryApi: _FakeBinaryApi(),
      );
      expect(await repository.searchLocations(' x '), isEmpty);
      expect(api.paths, isEmpty);
    },
  );

  test(
    'accepts legacy room responses that omit the optional code field',
    () async {
      final graph = _graphJson();
      graph['destinations'] = [
        {
          'room_id': '91',
          'node_id': '44',
          'label': 'Ruang Lama',
          'floor_id': '3',
        },
      ];
      final repository = NavigationRepository(
        api: _FakeJsonApi({
          '/locations/search?q=Old': {
            'success': true,
            'data': [
              {
                'type': 'room',
                'id': '91',
                'name': 'Ruang Lama',
                'building_id': '12',
                'floor_id': '3',
                'destination_node_id': '44',
              },
            ],
          },
          '/buildings/12/graph': {'success': true, 'data': graph},
        }),
        binaryApi: _FakeBinaryApi(),
      );

      expect((await repository.searchLocations('Old')).single.code, isNull);
      expect(
        (await repository.getGraph('12')).destinations.single.code,
        isNull,
      );
    },
  );

  test(
    'downloads only relative API floorplan path and validates SVG content type',
    () async {
      final binary = _FakeBinaryApi();
      final repository = NavigationRepository(
        api: _FakeJsonApi({}),
        binaryApi: binary,
      );
      final floor = NavigationFloor(
        id: '3',
        number: 1,
        label: 'Lantai 1',
        floorplanUrl: '/api/v1/buildings/12/floors/3/floorplan',
      );

      final asset = await repository.getFloorplan(floor);
      expect(binary.paths.single, '/buildings/12/floors/3/floorplan');
      expect(asset.contentType, 'image/svg+xml');
      expect(asset.bytes, isNotEmpty);

      final unsafe = NavigationFloor(
        id: '3',
        number: 1,
        label: 'Lantai 1',
        floorplanUrl: 'https://example.invalid/file.svg',
      );
      await expectLater(repository.getFloorplan(unsafe), throwsFormatException);

      final wrongMime = NavigationRepository(
        api: _FakeJsonApi({}),
        binaryApi: _FakeBinaryApi(contentType: 'text/html'),
      );
      await expectLater(wrongMime.getFloorplan(floor), throwsFormatException);
    },
  );

  test('rejects invalid JSON identifiers and unsuccessful envelopes', () async {
    final invalidId = _FakeJsonApi({
      '/buildings': {
        'success': true,
        'data': [_buildingJson(id: 1)],
      },
    });
    final repository = NavigationRepository(
      api: invalidId,
      binaryApi: _FakeBinaryApi(),
    );
    await expectLater(repository.getBuildings(), throwsFormatException);

    final failed = NavigationRepository(
      api: _FakeJsonApi({
        '/buildings': {'success': false, 'code': 'GRAPH_UNAVAILABLE'},
      }),
      binaryApi: _FakeBinaryApi(),
    );
    await expectLater(
      failed.getBuildings(),
      throwsA(
        isA<ApiException>().having(
          (error) => error.code,
          'code',
          'GRAPH_UNAVAILABLE',
        ),
      ),
    );
  });
}

Map<String, dynamic> _buildingJson({Object id = '1'}) => {
  'id': id,
  'code': 'BLD-A',
  'name': 'Building A',
  'latitude': -0.1,
  'longitude': 100.1,
  'graph_version': 2,
  'is_simulation': true,
  'status': 'published',
  'description': null,
  'floors': [
    {
      'id': '3',
      'number': 1,
      'label': 'Lantai 1',
      'floorplan_url': '/api/v1/buildings/12/floors/3/floorplan',
      'width_m': 70,
      'height_m': 46.667,
    },
  ],
};

Map<String, dynamic> _graphJson() => {
  'building_id': '12',
  'graph_version': 2,
  'is_simulation': true,
  'floors': [
    {
      'id': '3',
      'number': 1,
      'label': 'Lantai 1',
      'floorplan_url': '/api/v1/buildings/12/floors/3/floorplan',
      'width_m': 70,
      'height_m': 46.667,
    },
  ],
  'nodes': [
    {
      'id': '44',
      'floor_id': '3',
      'room_id': null,
      'name': 'Koridor',
      'type': 'corridor',
      'x': 0.5,
      'y': 0.5,
      'active': true,
    },
  ],
  'edges': [],
  'destinations': [
    {
      'room_id': '91',
      'node_id': '44',
      'code': 'FTK-001',
      'label': 'Ruang A',
      'floor_id': '3',
    },
  ],
};

class _FakeJsonApi implements JsonApi {
  _FakeJsonApi(this.responses);

  final Map<String, Map<String, dynamic>> responses;
  final List<String> paths = [];

  @override
  Future<Map<String, dynamic>> request({
    required String method,
    required String path,
    String? bearerToken,
    Map<String, Object?>? body,
  }) async {
    expect(method, 'GET');
    paths.add(path);
    final response = responses[path];
    if (response == null) throw StateError('Unexpected API path.');
    return response;
  }
}

class _FakeBinaryApi implements BinaryApi {
  _FakeBinaryApi({this.contentType = 'image/svg+xml'});

  final String contentType;
  final List<String> paths = [];

  @override
  Future<BinaryApiResponse> getBytes({required String path}) async {
    paths.add(path);
    return BinaryApiResponse(
      bytes: Uint8List.fromList('<svg/>'.codeUnits),
      contentType: contentType,
    );
  }
}
