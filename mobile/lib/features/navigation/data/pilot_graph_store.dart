import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:crypto/crypto.dart';
import 'package:path_provider/path_provider.dart';

import '../domain/navigation_models.dart';

/// Local, pilot-only graph snapshot. The image itself is never stored here.
class PilotGraphSnapshot {
  const PilotGraphSnapshot({
    required this.imageSha256,
    required this.nodes,
    required this.edges,
  });

  static const schemaVersion = 2;
  static const packageScope = 'id.ac.unp.unipath.pilot';
  static const floorId = 'pilot-floor';
  static const supportedNodeTypes = {
    'area',
    'entrance',
    'junction',
    'stairs',
    'lift',
  };
  static const supportedEdgeTypes = {'corridor', 'stairs', 'lift'};

  final String imageSha256;
  final List<NavigationNode> nodes;
  final List<NavigationEdge> edges;

  static String fingerprint(Uint8List imageBytes) =>
      sha256.convert(imageBytes).toString();

  Map<String, Object?> toJson() => {
    'schema_version': schemaVersion,
    'package_scope': packageScope,
    'image_sha256': imageSha256,
    'nodes': nodes.map(_nodeToJson).toList(growable: false),
    'edges': edges.map(_edgeToJson).toList(growable: false),
  };

  factory PilotGraphSnapshot.fromJson(Object? value) {
    if (value is! Map<String, dynamic>) {
      throw const FormatException('Snapshot harus berupa objek JSON.');
    }
    final version = value['schema_version'];
    if (version != 1 && version != schemaVersion) {
      throw const FormatException('Versi graf tersimpan tidak didukung.');
    }
    if (value['package_scope'] != packageScope) {
      throw const FormatException('Graf ini bukan milik pilot UniPath.');
    }
    final fingerprint = value['image_sha256'];
    if (fingerprint is! String ||
        !RegExp(r'^[a-f0-9]{64}$').hasMatch(fingerprint)) {
      throw const FormatException('Identitas PNG pada graf tidak valid.');
    }
    final nodesValue = value['nodes'];
    final edgesValue = value['edges'];
    if (nodesValue is! List || edgesValue is! List) {
      throw const FormatException('Daftar titik atau sambungan tidak valid.');
    }

    final nodes = nodesValue
        .map((item) => _nodeFromJson(_object(item, 'titik')))
        .toList(growable: false);
    final nodeIds = nodes.map((node) => node.id).toSet();
    if (nodeIds.length != nodes.length) {
      throw const FormatException('ID titik pada graf tersimpan berulang.');
    }

    final edges = edgesValue
        .map(
          (item) => _edgeFromJson(
            _object(item, 'sambungan'),
            legacyMetersField: version == 1,
          ),
        )
        .toList(growable: false);
    final edgeIds = edges.map((edge) => edge.id).toSet();
    if (edgeIds.length != edges.length) {
      throw const FormatException('ID sambungan pada graf tersimpan berulang.');
    }
    for (final edge in edges) {
      if (!nodeIds.contains(edge.source) || !nodeIds.contains(edge.target)) {
        throw const FormatException(
          'Sambungan merujuk ke titik yang tidak tersedia.',
        );
      }
      if (edge.source == edge.target) {
        throw const FormatException(
          'Sambungan tidak boleh kembali ke titik yang sama.',
        );
      }
    }

    return PilotGraphSnapshot(
      imageSha256: fingerprint,
      nodes: nodes,
      edges: edges,
    );
  }

  static Map<String, Object?> _nodeToJson(NavigationNode node) => {
    'id': node.id,
    'floor_id': node.floorId,
    'name': node.name,
    'type': node.type,
    'x': node.x,
    'y': node.y,
    'active': node.active,
  };

  static Map<String, Object?> _edgeToJson(NavigationEdge edge) => {
    'id': edge.id,
    'source': edge.source,
    'target': edge.target,
    // Satu unit adalah satu sambungan konseptual, bukan ukuran meter.
    'route_weight': edge.distanceMeters,
    'connection_type': edge.connectionType,
    'bidirectional': edge.bidirectional,
    'active': edge.active,
  };

  static NavigationNode _nodeFromJson(Map<String, dynamic> json) {
    final id = _requiredString(json['id'], 'ID titik');
    final floorId = _requiredString(json['floor_id'], 'lantai titik');
    if (floorId != PilotGraphSnapshot.floorId) {
      throw const FormatException('Titik bukan bagian dari lantai pilot ini.');
    }
    final name = json['name'];
    if (name != null && name is! String) {
      throw const FormatException('Label titik tidak valid.');
    }
    final type = _requiredString(json['type'], 'jenis titik');
    if (!supportedNodeTypes.contains(type)) {
      throw const FormatException('Jenis titik pada graf tidak didukung.');
    }
    final x = _requiredNumber(json['x'], 'koordinat X');
    final y = _requiredNumber(json['y'], 'koordinat Y');
    if (x < 0 || x > 1 || y < 0 || y > 1) {
      throw const FormatException(
        'Koordinat titik harus berada di antara 0 dan 1.',
      );
    }
    if ((name == null || name.trim().isEmpty) && type != 'junction') {
      throw const FormatException('Titik selain persimpangan harus berlabel.');
    }
    return NavigationNode(
      id: id,
      floorId: floorId,
      name: name as String?,
      type: type,
      x: x,
      y: y,
      active: _requiredBool(json['active'], 'status titik'),
    );
  }

  static NavigationEdge _edgeFromJson(
    Map<String, dynamic> json, {
    required bool legacyMetersField,
  }) {
    final connectionType = _requiredString(
      json['connection_type'],
      'jenis sambungan',
    );
    if (!supportedEdgeTypes.contains(connectionType)) {
      throw const FormatException('Jenis sambungan pada graf tidak didukung.');
    }
    final weight = _requiredNumber(
      json[legacyMetersField ? 'distance_meters' : 'route_weight'],
      'bobot sambungan konseptual',
    );
    if (weight != 1) {
      throw const FormatException(
        'Bobot graf pilot harus satu untuk setiap sambungan.',
      );
    }
    return NavigationEdge(
      id: _requiredString(json['id'], 'ID sambungan'),
      source: _requiredString(json['source'], 'titik awal sambungan'),
      target: _requiredString(json['target'], 'titik akhir sambungan'),
      distanceMeters: weight,
      connectionType: connectionType,
      bidirectional: _requiredBool(json['bidirectional'], 'arah sambungan'),
      active: _requiredBool(json['active'], 'status sambungan'),
    );
  }

  static Map<String, dynamic> _object(Object? value, String label) {
    if (value is Map<String, dynamic>) return value;
    throw FormatException('Data $label pada graf tersimpan tidak valid.');
  }

  static String _requiredString(Object? value, String label) {
    if (value is String && value.trim().isNotEmpty) return value;
    throw FormatException('$label pada graf tersimpan tidak valid.');
  }

  static double _requiredNumber(Object? value, String label) {
    if (value is num) {
      final number = value.toDouble();
      if (number.isFinite) return number;
    }
    throw FormatException('$label pada graf tersimpan tidak valid.');
  }

  static bool _requiredBool(Object? value, String label) {
    if (value is bool) return value;
    throw FormatException('$label pada graf tersimpan tidak valid.');
  }
}

/// Stores one snapshot in the application-private directory of the pilot app.
class PilotGraphStore {
  PilotGraphStore({Future<Directory> Function()? directoryProvider})
    : _directoryProvider = directoryProvider ?? getApplicationSupportDirectory;

  static const fileName = 'pilot-navigation-graph-v1.json';
  final Future<Directory> Function() _directoryProvider;

  Future<File> _snapshotFile() async => File(
    '${(await _directoryProvider()).path}${Platform.pathSeparator}$fileName',
  );

  Future<bool> hasSavedGraph() async => (await _snapshotFile()).exists();

  Future<void> save(PilotGraphSnapshot snapshot) async {
    final file = await _snapshotFile();
    await file.parent.create(recursive: true);
    final temporary = File('${file.path}.tmp');
    try {
      await temporary.writeAsString(jsonEncode(snapshot.toJson()), flush: true);
      await temporary.rename(file.path);
    } finally {
      if (await temporary.exists()) await temporary.delete();
    }
  }

  Future<PilotGraphSnapshot?> load() async {
    final file = await _snapshotFile();
    if (!await file.exists()) return null;
    try {
      final decoded = jsonDecode(await file.readAsString());
      return PilotGraphSnapshot.fromJson(decoded);
    } on FormatException catch (error) {
      throw FormatException('Graf tersimpan rusak: ${error.message}');
    } on FileSystemException {
      throw const FormatException('Graf tersimpan tidak dapat dibaca.');
    }
  }

  Future<void> delete() async {
    final file = await _snapshotFile();
    if (await file.exists()) await file.delete();
  }
}
