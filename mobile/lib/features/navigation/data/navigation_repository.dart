import 'dart:typed_data';

import '../../../core/network/api_exception.dart';
import '../../../core/network/binary_api.dart';
import '../../../core/network/json_api.dart';
import '../domain/navigation_models.dart';
import '../domain/qr_checkpoint.dart';

class NavigationRepository {
  static const _supportedFloorplanTypes = {
    'image/svg+xml',
    'image/png',
    'image/jpeg',
    'image/webp',
  };

  const NavigationRepository({required this.api, required this.binaryApi});

  final JsonApi api;
  final BinaryApi binaryApi;

  Future<List<NavigationBuilding>> getBuildings() async {
    final envelope = await api.request(method: 'GET', path: '/buildings');
    final data = _dataList(envelope, 'buildings');
    return data
        .map((item) => NavigationBuilding.fromJson(item))
        .toList(growable: false);
  }

  Future<QrCheckpointResolution> resolveQr(String code) async {
    if (!RegExp(r'^[A-Za-z0-9_-]{1,128}$').hasMatch(code)) {
      throw const FormatException('Format QR tidak didukung.');
    }

    final envelope = await api.request(
      method: 'GET',
      path: '/qr/${Uri.encodeComponent(code)}',
    );
    return QrCheckpointResolution.fromJson(
      _dataObject(envelope, 'qr checkpoint'),
    );
  }

  Future<NavigationBuilding> getBuilding(String buildingId) async {
    final envelope = await api.request(
      method: 'GET',
      path: '/buildings/${Uri.encodeComponent(buildingId)}',
    );
    return NavigationBuilding.fromJson(_dataObject(envelope, 'building'));
  }

  Future<NavigationGraph> getGraph(String buildingId) async {
    final envelope = await api.request(
      method: 'GET',
      path: '/buildings/${Uri.encodeComponent(buildingId)}/graph',
    );
    return NavigationGraph.fromJson(_dataObject(envelope, 'graph'));
  }

  Future<List<LocationSearchResult>> searchLocations(
    String query, {
    String? type,
    int? limit,
  }) async {
    final trimmed = query.trim();
    if (trimmed.length < 2) return const [];

    final queryString = Uri(
      queryParameters: {
        'q': trimmed,
        'type': ?type,
        if (limit != null) 'limit': '$limit',
      },
    ).query;
    final envelope = await api.request(
      method: 'GET',
      path: '/locations/search?$queryString',
    );
    return _dataList(
      envelope,
      'locations',
    ).map(LocationSearchResult.fromJson).toList(growable: false);
  }

  Future<FloorplanAsset> getFloorplan(NavigationFloor floor) async {
    final uri = Uri.tryParse(floor.floorplanUrl);
    if (uri == null ||
        uri.hasScheme ||
        uri.hasAuthority ||
        uri.hasQuery ||
        uri.hasFragment ||
        !RegExp(r'^/api/v1/buildings/\d+/floors/\d+/floorplan$')
            .hasMatch(uri.path)) {
      throw const FormatException('Path floorplan dari API tidak valid.');
    }

    // API returns an absolute path including /api/v1 while ApiConfig already
    // carries that prefix in its base URL. Pass only the resource suffix.
    final response = await binaryApi.getBytes(
      path: uri.path.substring('/api/v1'.length),
    );
    final contentType = response.contentType
        .split(';')
        .first
        .trim()
        .toLowerCase();
    if (!_supportedFloorplanTypes.contains(contentType) ||
        response.bytes.isEmpty) {
      throw const FormatException(
        'Respons denah memiliki format yang tidak didukung.',
      );
    }

    return FloorplanAsset(
      bytes: Uint8List.fromList(response.bytes),
      contentType: contentType,
    );
  }

  Map<String, dynamic> _dataObject(
    Map<String, dynamic> envelope,
    String context,
  ) {
    _assertSuccess(envelope);
    final data = envelope['data'];
    if (data is Map<String, dynamic>) return data;
    throw FormatException('Respons $context tidak memiliki objek data.');
  }

  List<Map<String, dynamic>> _dataList(
    Map<String, dynamic> envelope,
    String context,
  ) {
    _assertSuccess(envelope);
    final data = envelope['data'];
    if (data is! List<Object?>) {
      throw FormatException('Respons $context tidak memiliki array data.');
    }
    return data
        .map((item) {
          if (item is Map<String, dynamic>) return item;
          throw FormatException('Item respons $context bukan objek JSON.');
        })
        .toList(growable: false);
  }

  void _assertSuccess(Map<String, dynamic> envelope) {
    if (envelope['success'] == true) return;
    throw ApiException(
      failure: ApiFailure.unexpected,
      code: envelope['code']?.toString(),
    );
  }
}
