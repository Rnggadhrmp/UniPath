import 'dart:async';
import 'dart:io';
import 'dart:math' as math;
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/theme/app_tokens.dart';
import '../data/pilot_graph_store.dart';
import '../domain/dijkstra_service.dart';
import '../domain/navigation_models.dart';
import 'navigation_map_screen.dart';
import 'navigation_components.dart';

/// Graf pilot dapat disimpan secara eksplisit di penyimpanan privat aplikasi.
class NavigationPilotScreen extends StatefulWidget {
  const NavigationPilotScreen({
    super.key,
    this.initialImageBytes,
    this.graphStore,
    this.imageBytesPicker,
  });

  final Uint8List? initialImageBytes;
  final PilotGraphStore? graphStore;
  final Future<Uint8List?> Function()? imageBytesPicker;

  @override
  State<NavigationPilotScreen> createState() => _NavigationPilotScreenState();
}

class _NavigationPilotScreenState extends State<NavigationPilotScreen> {
  static const _floor = NavigationFloor(
    id: 'pilot-floor',
    number: 1,
    label: 'Denah konseptual',
    floorplanUrl: '',
  );
  final _name = TextEditingController();
  final _x = TextEditingController();
  final _y = TextEditingController();
  final _nodes = <NavigationNode>[];
  final _edges = <NavigationEdge>[];
  late final PilotGraphStore _graphStore;
  Uint8List? _image;
  String? _selectedNodeId;
  String? _startId;
  String? _destinationId;
  String? _edgeSourceId;
  String? _edgeTargetId;
  Offset? _pendingPosition;
  bool _bidirectional = true;
  int _nextNode = 1;
  int _nextEdge = 1;
  String _nodeType = 'area';
  String? _message;
  String? _xError;
  String? _yError;
  String? _nameError;
  bool _hasSavedGraph = false;
  bool _isDirty = false;

  @override
  void initState() {
    super.initState();
    _image = widget.initialImageBytes;
    _graphStore = widget.graphStore ?? PilotGraphStore();
    unawaited(_refreshSavedGraphStatus());
  }

  @override
  void dispose() {
    _name.dispose();
    _x.dispose();
    _y.dispose();
    super.dispose();
  }

  Future<void> _chooseImage() async {
    try {
      final file = await ImagePicker().pickImage(source: ImageSource.gallery);
      if (file == null) return;
      final bytes = await file.readAsBytes();
      if (!mounted) return;
      if (!_isPng(bytes)) {
        setState(
          () => _message = 'Pilih PNG yang dapat dibaca (maksimal 4 MB).',
        );
        return;
      }
      if (_image != null &&
          PilotGraphSnapshot.fingerprint(_image!) ==
              PilotGraphSnapshot.fingerprint(bytes)) {
        setState(() => _message = 'PNG yang sama sudah dipilih.');
        return;
      }
      if (_hasUnsavedGraph &&
          !await _confirm(
            title: 'Ganti denah?',
            message: 'Perubahan graf yang belum disimpan akan dibuang dari sesi ini. Graf tersimpan tetap terkait dengan PNG asalnya.',
            confirmLabel: 'Ganti denah',
          )) {
        return;
      }
      setState(() {
        _image = bytes;
        _nodes.clear();
        _edges.clear();
        _selectedNodeId = null;
        _startId = null;
        _destinationId = null;
        _edgeSourceId = null;
        _edgeTargetId = null;
        _pendingPosition = null;
        _name.clear();
        _x.clear();
        _y.clear();
        _xError = null;
        _yError = null;
        _nameError = null;
        _isDirty = false;
        _message = 'Denah diganti; graf tersimpan tetap terikat pada PNG asal.';
      });
    } catch (_) {
      if (mounted) setState(() => _message = 'Gambar tidak dapat dibuka.');
    }
  }

  bool get _hasNodeDraft {
    final selected = _nodes.where((node) => node.id == _selectedNodeId);
    if (selected.isNotEmpty) {
      final node = selected.first;
      final x = double.tryParse(_x.text.trim());
      final y = double.tryParse(_y.text.trim());
      return _name.text.trim() != (node.name ?? '') ||
          _nodeType != node.type ||
          x == null ||
          y == null ||
          (x - node.x).abs() > .0000005 ||
          (y - node.y).abs() > .0000005;
    }
    return _pendingPosition != null ||
        _name.text.trim().isNotEmpty ||
        _x.text.trim().isNotEmpty ||
        _y.text.trim().isNotEmpty;
  }

  bool get _hasUnsavedGraph => _isDirty || _hasNodeDraft;

  bool _isPng(Uint8List bytes) =>
      bytes.length >= 24 &&
      bytes.length <= 4 * 1024 * 1024 &&
      bytes[0] == 0x89 &&
      bytes[1] == 0x50 &&
      bytes[2] == 0x4e &&
      bytes[3] == 0x47;

  Future<bool> _confirm({
    required String title,
    required String message,
    required String confirmLabel,
  }) async =>
      await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
          title: Text(title),
          content: Text(message),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: Text(confirmLabel),
            ),
          ],
        ),
      ) ??
      false;

  Future<void> _refreshSavedGraphStatus() async {
    try {
      final hasGraph = await _graphStore.hasSavedGraph();
      if (mounted) setState(() => _hasSavedGraph = hasGraph);
    } on FileSystemException {
      if (mounted) {
        setState(() => _message = 'Status graf tersimpan tidak dapat dibaca.');
      }
    }
  }

  Future<void> _saveGraph() async {
    final image = _image;
    if (image == null) {
      setState(() => _message = 'Pilih PNG sebelum menyimpan graf.');
      return;
    }
    if (_hasNodeDraft) {
      setState(
        () => _message =
            'Simpan atau batalkan edit titik sebelum menyimpan graf.',
      );
      return;
    }
    if (_hasSavedGraph &&
        !await _confirm(
          title: 'Ganti graf tersimpan?',
          message: 'Snapshot lokal yang lama akan diganti dengan titik dan sambungan pada sesi ini.',
          confirmLabel: 'Ganti dan simpan',
        )) {
      return;
    }
    try {
      await _graphStore.save(
        PilotGraphSnapshot(
          imageSha256: PilotGraphSnapshot.fingerprint(image),
          nodes: List.unmodifiable(_nodes),
          edges: List.unmodifiable(_edges),
        ),
      );
      if (!mounted) return;
      setState(() {
        _hasSavedGraph = true;
        _isDirty = false;
        _message = _nodes.isEmpty && _edges.isEmpty
            ? 'Graf kosong disimpan untuk PNG ini.'
            : 'Graf konseptual disimpan hanya di perangkat ini.';
      });
    } on FileSystemException {
      if (mounted) {
        setState(() => _message = 'Graf tidak dapat disimpan di perangkat.');
      }
    }
  }

  Future<void> _loadGraph() async {
    try {
      final snapshot = await _graphStore.load();
      if (!mounted) return;
      if (snapshot == null) {
        setState(() => _message = 'Belum ada graf tersimpan di perangkat ini.');
        return;
      }
      if (_hasUnsavedGraph &&
          !await _confirm(
            title: 'Ganti perubahan sesi?',
            message:
                'Memuat snapshot akan mengganti titik dan sambungan sesi ini.',
            confirmLabel: 'Muat graf',
          )) {
        return;
      }

      var image = _image;
      if (image == null) {
        image = await _pickImageBytes();
        if (!mounted || image == null) return;
      }
      if (PilotGraphSnapshot.fingerprint(image) != snapshot.imageSha256) {
        setState(() {
          _message = 'Graf tersimpan milik PNG lain. Pilih PNG yang sama untuk memuatnya.';
        });
        return;
      }

      setState(() {
        _image = image;
        _nodes
          ..clear()
          ..addAll(snapshot.nodes);
        _edges
          ..clear()
          ..addAll(snapshot.edges);
        _nextNode = _nextNumericId(_nodes.map((node) => node.id), 'P');
        _nextEdge = _nextNumericId(_edges.map((edge) => edge.id), 'S');
        _selectedNodeId = null;
        _startId = null;
        _destinationId = null;
        _edgeSourceId = null;
        _edgeTargetId = null;
        _pendingPosition = null;
        _name.clear();
        _x.clear();
        _y.clear();
        _xError = null;
        _yError = null;
        _nameError = null;
        _isDirty = false;
        _hasSavedGraph = true;
        _message = snapshot.nodes.isEmpty && snapshot.edges.isEmpty
            ? 'Graf kosong dimuat untuk PNG ini.'
            : 'Graf dimuat; identitas PNG cocok.';
      });
    } on FormatException catch (error) {
      if (mounted) setState(() => _message = error.message);
    } on FileSystemException {
      if (mounted) {
        setState(() => _message = 'Graf tersimpan tidak dapat dibaca.');
      }
    }
  }

  Future<Uint8List?> _pickImageBytes() async {
    try {
      final bytes = widget.imageBytesPicker == null
          ? await _pickImageFromGallery()
          : await widget.imageBytesPicker!();
      if (bytes == null) return null;
      if (!_isPng(bytes)) {
        if (mounted) {
          setState(
            () => _message = 'Pilih PNG yang dapat dibaca (maksimal 4 MB).',
          );
        }
        return null;
      }
      return bytes;
    } catch (_) {
      if (mounted) setState(() => _message = 'Gambar tidak dapat dibuka.');
      return null;
    }
  }

  Future<Uint8List?> _pickImageFromGallery() async {
    final file = await ImagePicker().pickImage(source: ImageSource.gallery);
    if (file == null) return null;
    return file.readAsBytes();
  }

  Future<void> _deleteSavedGraph() async {
    if (!_hasSavedGraph) {
      setState(() => _message = 'Belum ada graf tersimpan untuk dihapus.');
      return;
    }
    if (!await _confirm(
      title: 'Hapus graf tersimpan?',
      message: 'Snapshot graf lokal akan dihapus dari perangkat. Titik pada sesi ini tidak ikut terhapus.',
      confirmLabel: 'Hapus graf',
    )) {
      return;
    }
    try {
      await _graphStore.delete();
      if (mounted) {
        setState(() {
          _hasSavedGraph = false;
          _message = 'Graf tersimpan di perangkat ini telah dihapus.';
        });
      }
    } on FileSystemException {
      if (mounted) {
        setState(() => _message = 'Graf tersimpan tidak dapat dihapus.');
      }
    }
  }

  int _nextNumericId(Iterable<String> ids, String prefix) {
    var next = 1;
    for (final id in ids) {
      if (id.startsWith(prefix)) {
        final value = int.tryParse(id.substring(prefix.length));
        if (value != null && value >= next) next = value + 1;
      }
    }
    return next;
  }

  void _selectNode(String? id) {
    final node = _nodes.where((item) => item.id == id).firstOrNull;
    setState(() {
      _selectedNodeId = node?.id;
      _pendingPosition = node == null ? null : Offset(node.x, node.y);
      _name.text = node?.name ?? '';
      _x.text = node == null ? '' : node.x.toStringAsFixed(6);
      _y.text = node == null ? '' : node.y.toStringAsFixed(6);
      _nodeType = node?.type ?? 'area';
      _message = null;
      _xError = null;
      _yError = null;
      _nameError = null;
    });
  }

  void _saveNode() {
    final x = double.tryParse(_x.text.trim());
    final y = double.tryParse(_y.text.trim());
    final point = x == null || y == null ? null : Offset(x, y);
    final name = _name.text.trim();
    final xError = _validateCoordinate(_x.text, 'X');
    final yError = _validateCoordinate(_y.text, 'Y');
    final nameError = name.isEmpty && _nodeType != 'junction'
        ? 'Label wajib diisi untuk jenis titik ini.'
        : null;
    if (xError != null ||
        yError != null ||
        nameError != null ||
        point == null) {
      setState(() {
        _xError = xError;
        _yError = yError;
        _nameError = nameError;
        _message = 'Titik tidak disimpan. Periksa nilai yang ditandai.';
      });
      return;
    }
    final id = _selectedNodeId ?? 'P${_nextNode++}';
    final node = NavigationNode(
      id: id,
      floorId: _floor.id,
      name: name.isEmpty ? null : name,
      type: _nodeType,
      x: point.dx,
      y: point.dy,
      active: true,
    );
    setState(() {
      final index = _nodes.indexWhere((item) => item.id == id);
      if (index < 0) {
        _nodes.add(node);
      } else {
        _nodes[index] = node;
      }
      _selectedNodeId = null;
      _pendingPosition = null;
      _name.clear();
      _x.clear();
      _y.clear();
      _xError = null;
      _yError = null;
      _nameError = null;
      _nodeType = 'area';
      _isDirty = true;
      _message = 'Titik $id tersimpan dalam memori pilot.';
    });
  }

  String? _validateCoordinate(String value, String label) {
    if (value.trim().isEmpty) return 'Koordinat $label wajib diisi.';
    final parsed = double.tryParse(value.trim());
    if (parsed == null) return 'Koordinat $label harus berupa angka.';
    if (!parsed.isFinite) return 'Koordinat $label harus bernilai terbatas.';
    if (parsed < 0 || parsed > 1) {
      return 'Koordinat $label harus berada di antara 0 dan 1.';
    }
    return null;
  }

  void _coordinateChanged({required bool isX}) {
    final currentError = isX ? _xError : _yError;
    if (currentError == null && _message == null) return;
    setState(() {
      if (isX) {
        _xError = null;
      } else {
        _yError = null;
      }
      _message = null;
    });
  }

  void _addEdge() {
    final source = _edgeSourceId;
    final target = _edgeTargetId;
    if (source == null || target == null || source == target) {
      setState(() => _message = 'Pilih dua titik berbeda untuk sambungan.');
      return;
    }
    if (_edges.any(
      (edge) =>
          (edge.source == source && edge.target == target) ||
          (edge.source == target &&
              edge.target == source &&
              (edge.bidirectional || _bidirectional)),
    )) {
      setState(() => _message = 'Sambungan tersebut sudah ada.');
      return;
    }
    setState(() {
      _edges.add(
        NavigationEdge(
          id: 'S${_nextEdge++}',
          source: source,
          target: target,
          // Bobot satu hop dipakai hanya oleh Dijkstra dalam pilot ini.
          // Tidak ditampilkan atau disimpan sebagai jarak fisik.
          distanceMeters: 1,
          connectionType: 'corridor',
          bidirectional: _bidirectional,
          active: true,
        ),
      );
      _isDirty = true;
      _message = 'Sambungan konseptual ditambahkan; belum diverifikasi.';
    });
  }

  void _deleteEdge(NavigationEdge edge) => setState(() {
    _edges.remove(edge);
    _isDirty = true;
    _message = 'Sambungan dihapus dari graf sesi.';
  });

  Future<void> _deleteSelectedNode() async {
    final nodeId = _selectedNodeId;
    if (nodeId == null) return;
    if (!await _confirm(
      title: 'Hapus titik $nodeId?',
      message: 'Titik ini dan semua sambungan terkait akan dihapus dari sesi. Graf tersimpan tidak berubah sampai Anda menyimpannya.',
      confirmLabel: 'Hapus titik',
    )) {
      return;
    }
    setState(() {
      _nodes.removeWhere((node) => node.id == nodeId);
      _edges.removeWhere(
        (edge) => edge.source == nodeId || edge.target == nodeId,
      );
      if (_startId == nodeId) _startId = null;
      if (_destinationId == nodeId) _destinationId = null;
      if (_edgeSourceId == nodeId) _edgeSourceId = null;
      if (_edgeTargetId == nodeId) _edgeTargetId = null;
      _selectedNodeId = null;
      _pendingPosition = null;
      _name.clear();
      _x.clear();
      _y.clear();
      _xError = null;
      _yError = null;
      _nameError = null;
      _isDirty = true;
      _message =
          'Titik $nodeId dan sambungan terkait dihapus dari sesi; graf tersimpan belum berubah.';
    });
  }

  String _edgePreview() {
    final source = _nodes.where((node) => node.id == _edgeSourceId).firstOrNull;
    final target = _nodes.where((node) => node.id == _edgeTargetId).firstOrNull;
    if (source == null || target == null) {
      return 'Pilih dua titik valid untuk melihat pratinjau sambungan.';
    }
    if (source.id == target.id) {
      return 'Pratinjau ditolak: titik awal dan akhir harus berbeda.';
    }
    if (_edges.any(
      (edge) =>
          (edge.source == source.id && edge.target == target.id) ||
          (edge.source == target.id &&
              edge.target == source.id &&
              (edge.bidirectional || _bidirectional)),
    )) {
      return 'Pratinjau ditolak: sambungan tersebut sudah ada.';
    }
    final arrow = _bidirectional ? '↔' : '→';
    final direction = _bidirectional ? 'dua arah' : 'satu arah';
    return 'Pratinjau sambungan: ${source.id} $arrow ${target.id} · $direction · 1 langkah konseptual.';
  }

  NavigationGraph get _graph => NavigationGraph(
    buildingId: 'pilot-local',
    graphVersion: 0,
    isSimulation: true,
    floors: const [_floor],
    nodes: List.unmodifiable(_nodes),
    edges: List.unmodifiable(_edges),
    destinations: const [],
  );

  NavigationRoute? _route(NavigationGraph graph) {
    if (_startId == null || _destinationId == null) return null;
    try {
      return const DijkstraService().findRoute(
        graph,
        startNodeId: _startId!,
        destinationNodeId: _destinationId!,
      );
    } on RouteException {
      return null;
    }
  }

  @override
  Widget build(BuildContext context) {
    final graph = _graph;
    final route = _route(graph);
    return ExplorerSurface(
      child: Scaffold(
        appBar: AppBar(title: const Text('Pilot denah satu lantai')),
        body: SafeArea(
          child: LayoutBuilder(
            builder: (context, bounds) {
              final wide = bounds.maxWidth >= 720;
              final map = _image == null
                  ? Center(
                      child: TextButton.icon(
                        onPressed: _chooseImage,
                        icon: const Icon(Icons.image_outlined),
                        label: const Text(
                          'Pilih PNG asli dari galeri perangkat',
                        ),
                      ),
                    )
                  : NavigationFloorplanCanvas(
                      asset: FloorplanAsset(
                        bytes: _image!,
                        contentType: 'image/png',
                      ),
                      floor: _floor,
                      graph: graph,
                      isSimulation: true,
                      startNodeId: _startId,
                      destinationNodeId: _destinationId ?? '',
                      route: route,
                      selectedNodeId: _selectedNodeId,
                      allowMissingDimensions: true,
                      showAllNodes: true,
                      onStartSelected: _selectNode,
                      onMapTap: (point) => setState(() {
                        _pendingPosition = point;
                        _x.text = point.dx.toStringAsFixed(6);
                        _y.text = point.dy.toStringAsFixed(6);
                        _xError = null;
                        _yError = null;
                        _message = null;
                      }),
                    );
              final controls = Builder(
                builder: (context) => _controls(context, route),
              );
              if (wide) {
                return Row(
                  children: [
                    Expanded(child: map),
                    SizedBox(width: 350, child: controls),
                  ],
                );
              }
              return Column(
                children: [
                  Expanded(child: map),
                  SizedBox(
                    height: math.min(320, bounds.maxHeight * .44),
                    child: controls,
                  ),
                ],
              );
            },
          ),
        ),
      ),
    );
  }

  Widget _controls(BuildContext context, NavigationRoute? route) => Material(
    elevation: 3,
    borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
    clipBehavior: Clip.antiAlias,
    color: Theme.of(context).colorScheme.surface,
    child: ListView(
      padding: const EdgeInsets.all(AppSpacing.x3),
      children: [
        if (route != null)
          Container(
            padding: const EdgeInsets.all(14),
            margin: const EdgeInsets.only(bottom: 12),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(16),
              color: Theme.of(context).colorScheme.primary
                  .withValues(alpha: .1),
            ),
            child: Text(
              'Uji rute lokal  \u00b7  ${route.edgePath.length} sambungan\n${route.nodePath.join(" \u2192 ")}',
              style: const TextStyle(fontWeight: FontWeight.w800),
            ),
          ),
        Text(
          'KONSEPTUAL · LOKAL · BELUM DIVERIFIKASI',
          style: TextStyle(
            color: AppColors.warningFor(Theme.of(context).brightness),
            fontWeight: FontWeight.bold,
          ),
        ),
        const SizedBox(height: AppSpacing.x2),
        const Text(
          'Pilih PNG asli dari galeri perangkat. Graf hanya disimpan setelah Anda memilih Simpan Graf. Rute menghitung jumlah sambungan, bukan meter.',
        ),
        const SizedBox(height: AppSpacing.x2),
        OutlinedButton.icon(
          onPressed: _chooseImage,
          icon: const Icon(Icons.image_outlined),
          label: const Text('Pilih PNG asli dari galeri'),
        ),
        const SizedBox(height: AppSpacing.x1),
        OutlinedButton.icon(
          key: const Key('pilot-save-graph'),
          onPressed: _image == null ? null : _saveGraph,
          icon: const Icon(Icons.save_outlined),
          label: const Text('Simpan Graf'),
        ),
        OutlinedButton.icon(
          key: const Key('pilot-load-graph'),
          onPressed: _loadGraph,
          icon: const Icon(Icons.restore_outlined),
          label: const Text('Muat Graf Tersimpan'),
        ),
        OutlinedButton.icon(
          key: const Key('pilot-delete-graph'),
          onPressed: _hasSavedGraph ? _deleteSavedGraph : null,
          icon: const Icon(Icons.delete_outline),
          label: const Text('Hapus Graf Tersimpan'),
        ),
        Text(
          _hasSavedGraph
              ? 'Graf tersimpan lokal dan hanya cocok dengan PNG yang sama.'
              : 'Graf belum disimpan. Data lokal dapat hilang jika penyimpanan aplikasi dihapus atau pilot di-uninstall.',
          style: Theme.of(context).textTheme.bodySmall,
        ),
        const Divider(),
        Text(
          'Titik (${_nodes.length})',
          style: const TextStyle(fontWeight: FontWeight.bold),
        ),
        DropdownButtonFormField<String>(
          key: ValueKey('pilot-edit-node-${_selectedNodeId ?? 'new'}'),
          isExpanded: true,
          initialValue: _selectedNodeId,
          decoration: const InputDecoration(labelText: 'Titik untuk disunting'),
          items: _nodes
              .map(
                (node) => DropdownMenuItem(
                  value: node.id,
                  child: Text(
                    '${node.id} · ${node.name ?? 'Persimpangan'}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              )
              .toList(),
          onChanged: _selectNode,
        ),
        TextButton(
          onPressed: () => _selectNode(null),
          child: const Text('Titik baru'),
        ),
        TextField(
          key: const Key('pilot-label'),
          controller: _name,
          decoration: InputDecoration(
            labelText: 'Label titik (opsional untuk simpang/koridor)',
            errorText: _nameError,
            errorMaxLines: 2,
          ),
          onChanged: (_) {
            if (_nameError == null) return;
            setState(() {
              _nameError = null;
              _message = null;
            });
          },
        ),
        DropdownButtonFormField<String>(
          key: ValueKey(_nodeType),
          isExpanded: true,
          initialValue: _nodeType,
          decoration: const InputDecoration(labelText: 'Jenis titik'),
          items: const [
            DropdownMenuItem(value: 'area', child: Text('Area')),
            DropdownMenuItem(value: 'entrance', child: Text('Pintu masuk')),
            DropdownMenuItem(
              value: 'junction',
              child: Text(
                'Simpang / koridor',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
            DropdownMenuItem(value: 'stairs', child: Text('Tangga')),
            DropdownMenuItem(value: 'lift', child: Text('Lift')),
          ],
          onChanged: (value) => setState(() => _nodeType = value ?? 'area'),
        ),
        Text(
          _pendingPosition == null
              ? 'Ketuk denah atau isi koordinat X/Y antara 0 dan 1.'
              : 'Posisi: X ${_pendingPosition!.dx.toStringAsFixed(6)}, Y ${_pendingPosition!.dy.toStringAsFixed(6)}',
        ),
        Row(
          children: [
            Expanded(
              child: TextField(
                key: const Key('pilot-x'),
                controller: _x,
                keyboardType: const TextInputType.numberWithOptions(
                  decimal: true,
                ),
                decoration: InputDecoration(
                  labelText: 'X (0–1)',
                  errorText: _xError,
                  errorMaxLines: 2,
                ),
                onChanged: (_) => _coordinateChanged(isX: true),
              ),
            ),
            const SizedBox(width: AppSpacing.x2),
            Expanded(
              child: TextField(
                key: const Key('pilot-y'),
                controller: _y,
                keyboardType: const TextInputType.numberWithOptions(
                  decimal: true,
                ),
                decoration: InputDecoration(
                  labelText: 'Y (0–1)',
                  errorText: _yError,
                  errorMaxLines: 2,
                ),
                onChanged: (_) => _coordinateChanged(isX: false),
              ),
            ),
          ],
        ),
        FilledButton(
          key: const Key('pilot-save-node'),
          onPressed: _image == null ? null : _saveNode,
          child: const Text('Simpan titik lokal'),
        ),
        if (_selectedNodeId != null)
          TextButton.icon(
            key: const Key('pilot-delete-node'),
            onPressed: _deleteSelectedNode,
            icon: const Icon(Icons.delete_outline),
            label: const Text('Hapus titik dari sesi'),
          ),
        const Divider(),
        Text(
          'Sambungan (${_edges.length})',
          style: const TextStyle(fontWeight: FontWeight.bold),
        ),
        const Text(
          'Tempatkan titik pada pintu, koridor, dan persimpangan. Hubungkan hanya jalur yang terlihat dapat dilalui.',
        ),
        const Text(
          'Ketukan denah hanya menyiapkan posisi; titik dan sambungan tetap harus disimpan atau ditambahkan manual. Jalur ini belum diverifikasi di lapangan.',
        ),
        const Text(
          'Peta: lingkaran = titik; belah ketupat = waypoint; garis tipis = sambungan; garis tebal = rute.',
        ),
        _nodePicker(
          'Dari',
          _edgeSourceId,
          (id) => setState(() => _edgeSourceId = id),
        ),
        _nodePicker(
          'Ke',
          _edgeTargetId,
          (id) => setState(() => _edgeTargetId = id),
        ),
        SwitchListTile(
          contentPadding: EdgeInsets.zero,
          title: const Text('Dua arah'),
          value: _bidirectional,
          onChanged: (value) => setState(() => _bidirectional = value),
        ),
        Text(
          _edgePreview(),
          key: const Key('pilot-edge-preview'),
          style: Theme.of(context).textTheme.bodySmall,
        ),
        FilledButton.tonal(
          key: const Key('pilot-add-edge'),
          onPressed: _nodes.length < 2 ? null : _addEdge,
          child: const Text('Tambah sambungan lokal'),
        ),
        ..._edges.map(
          (edge) => ListTile(
            dense: true,
            title: Text(
              '${edge.source} ${edge.bidirectional ? '↔' : '→'} ${edge.target}',
            ),
            trailing: IconButton(
              tooltip: 'Hapus sambungan ${edge.id}',
              icon: const Icon(Icons.delete_outline),
              onPressed: () => _deleteEdge(edge),
            ),
          ),
        ),
        const Divider(),
        const Text(
          'Uji rute lokal',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
        _nodePicker(
          'Titik awal',
          _startId,
          (id) => setState(() => _startId = id),
        ),
        _nodePicker(
          'Tujuan',
          _destinationId,
          (id) => setState(() => _destinationId = id),
        ),
        Text(
          _startId == null || _destinationId == null
              ? 'Pilih titik awal dan tujuan.'
              : route == null
              ? 'Belum ada rute melalui sambungan yang dibuat.'
              : 'Rute konseptual: ${route.nodePath.join(' → ')} · ${route.edgePath.length} sambungan. Bukan jarak meter.',
        ),
        if (_message != null)
          Padding(
            padding: const EdgeInsets.only(top: AppSpacing.x2),
            child: Text(
              _message!,
              style: TextStyle(
                color: AppColors.warningFor(Theme.of(context).brightness),
              ),
            ),
          ),
      ],
    ),
  );

  Widget _nodePicker(
    String label,
    String? value,
    ValueChanged<String?> changed,
  ) => DropdownButtonFormField<String>(
    key: Key('pilot-picker-$label-$value'),
    isExpanded: true,
    initialValue: value,
    decoration: InputDecoration(labelText: label),
    items: _nodes
        .map(
          (node) => DropdownMenuItem(
            value: node.id,
            child: Text(
              '${node.id} · ${node.name ?? 'Persimpangan'}',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        )
        .toList(),
    onChanged: _nodes.isEmpty ? null : changed,
  );
}
