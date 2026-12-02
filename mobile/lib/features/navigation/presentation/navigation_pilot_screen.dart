import 'dart:math' as math;
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/theme/app_tokens.dart';
import '../domain/dijkstra_service.dart';
import '../domain/navigation_models.dart';
import 'navigation_map_screen.dart';

/// Titik dan sambungan pilot hanya berada dalam memori proses aplikasi.
class NavigationPilotScreen extends StatefulWidget {
  const NavigationPilotScreen({super.key, this.initialImageBytes});

  final Uint8List? initialImageBytes;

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

  @override
  void initState() {
    super.initState();
    _image = widget.initialImageBytes;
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
      if (bytes.length < 24 ||
          bytes.length > 4 * 1024 * 1024 ||
          bytes[0] != 0x89 ||
          bytes[1] != 0x50 ||
          bytes[2] != 0x4e ||
          bytes[3] != 0x47) {
        setState(
          () => _message = 'Pilih PNG yang dapat dibaca, maksimal 4 MB.',
        );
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
        _message =
            'Gambar dimuat; anotasi lama dikosongkan agar tidak bergeser.';
      });
    } catch (_) {
      if (mounted) setState(() => _message = 'Gambar tidak dapat dibuka.');
    }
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
    });
  }

  void _saveNode() {
    final x = double.tryParse(_x.text.trim());
    final y = double.tryParse(_y.text.trim());
    final point = x == null || y == null ? null : Offset(x, y);
    final name = _name.text.trim();
    if (point == null ||
        !point.dx.isFinite ||
        !point.dy.isFinite ||
        point.dx < 0 ||
        point.dx > 1 ||
        point.dy < 0 ||
        point.dy > 1 ||
        (name.isEmpty && _nodeType != 'junction')) {
      setState(
        () => _message = 'Isi label yang terlihat atau pilih persimpangan tanpa label, lalu tentukan posisi.',
      );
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
      _nodeType = 'area';
      _message = 'Titik $id tersimpan dalam memori pilot.';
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
      _message = 'Sambungan konseptual ditambahkan; belum diverifikasi.';
    });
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
    return Scaffold(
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
                      label: const Text('Pilih PNG asli dari galeri perangkat'),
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
                    allowMissingDimensions: true,
                    showAllNodes: true,
                    onStartSelected: _selectNode,
                    onMapTap: (point) => setState(() {
                      _pendingPosition = point;
                      _x.text = point.dx.toStringAsFixed(6);
                      _y.text = point.dy.toStringAsFixed(6);
                      _message = null;
                    }),
                  );
            final controls = _controls(route);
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
                  height: math.min(330, bounds.maxHeight * .49),
                  child: controls,
                ),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _controls(NavigationRoute? route) => Material(
    color: AppColors.surface,
    child: ListView(
      padding: const EdgeInsets.all(AppSpacing.x3),
      children: [
        const Text(
          'KONSEPTUAL · LOKAL · BELUM DIVERIFIKASI',
          style: TextStyle(
            color: AppColors.warning,
            fontWeight: FontWeight.bold,
          ),
        ),
        const SizedBox(height: AppSpacing.x2),
        const Text(
          'Pilih PNG asli dari galeri perangkat. Titik dan sambungan hanya tersimpan selama layar ini terbuka. Rute menghitung jumlah sambungan, bukan meter.',
        ),
        const SizedBox(height: AppSpacing.x2),
        OutlinedButton.icon(
          onPressed: _chooseImage,
          icon: const Icon(Icons.image_outlined),
          label: const Text('Pilih PNG asli dari galeri'),
        ),
        const Divider(),
        Text(
          'Titik (${_nodes.length})',
          style: const TextStyle(fontWeight: FontWeight.bold),
        ),
        DropdownButtonFormField<String>(
          key: ValueKey(_selectedNodeId),
          initialValue: _selectedNodeId,
          decoration: const InputDecoration(labelText: 'Titik untuk disunting'),
          items: _nodes
              .map(
                (node) => DropdownMenuItem(
                  value: node.id,
                  child: Text('${node.id} · ${node.name ?? 'Persimpangan'}'),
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
          decoration: const InputDecoration(
            labelText: 'Label pada denah; boleh kosong untuk persimpangan',
          ),
        ),
        DropdownButtonFormField<String>(
          key: ValueKey(_nodeType),
          initialValue: _nodeType,
          decoration: const InputDecoration(labelText: 'Jenis titik'),
          items: const [
            DropdownMenuItem(value: 'area', child: Text('Area')),
            DropdownMenuItem(value: 'entrance', child: Text('Pintu masuk')),
            DropdownMenuItem(value: 'junction', child: Text('Persimpangan')),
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
                decoration: const InputDecoration(labelText: 'X (0–1)'),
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
                decoration: const InputDecoration(labelText: 'Y (0–1)'),
              ),
            ),
          ],
        ),
        FilledButton(
          key: const Key('pilot-save-node'),
          onPressed: _image == null ? null : _saveNode,
          child: const Text('Simpan titik lokal'),
        ),
        const Divider(),
        Text(
          'Sambungan (${_edges.length})',
          style: const TextStyle(fontWeight: FontWeight.bold),
        ),
        const Text(
          'Hubungkan hanya jalur yang diperiksa pada gambar. Gunakan titik persimpangan untuk belokan; garis tidak memeriksa dinding.',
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
              onPressed: () => setState(() => _edges.remove(edge)),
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
              style: const TextStyle(color: AppColors.warning),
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
    initialValue: value,
    decoration: InputDecoration(labelText: label),
    items: _nodes
        .map(
          (node) => DropdownMenuItem(
            value: node.id,
            child: Text('${node.id} · ${node.name ?? 'Persimpangan'}'),
          ),
        )
        .toList(),
    onChanged: _nodes.isEmpty ? null : changed,
  );
}
