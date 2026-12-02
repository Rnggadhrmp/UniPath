import 'dart:io';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/navigation/data/pilot_graph_store.dart';
import 'package:unipath/features/navigation/domain/navigation_models.dart';
import 'package:unipath/features/navigation/presentation/navigation_pilot_screen.dart';

void main() {
  final original = File(
    '../design/references/Denah Lantai Gedung Berwarna Pastel.png',
  );
  late Directory directory;
  late _MemoryPilotGraphStore store;
  late List<int> imageBytes;

  setUp(() async {
    directory = await Directory.systemTemp.createTemp('unipath-pilot-widget-');
    store = _MemoryPilotGraphStore();
    imageBytes = original.readAsBytesSync();
  });

  tearDown(() async {
    if (await directory.exists()) await directory.delete(recursive: true);
  });

  Future<void> pumpPilot(
    WidgetTester tester, {
    List<int>? bytes,
    bool withoutImage = false,
    Future<Uint8List?> Function()? imageBytesPicker,
  }) async {
    tester.view.physicalSize = const Size(800, 900);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(
      MaterialApp(
        home: NavigationPilotScreen(
          initialImageBytes: withoutImage
              ? null
              : Uint8List.fromList(bytes ?? imageBytes),
          graphStore: store,
          imageBytesPicker: imageBytesPicker,
        ),
      ),
    );
    await tester.pumpAndSettle();
  }

  Future<void> scrollTo(WidgetTester tester, Finder finder) async {
    final listView = find.byType(ListView).first;
    await tester.drag(listView, const Offset(0, 1500));
    await tester.pumpAndSettle();
    for (var attempt = 0; attempt < 20; attempt++) {
      final matches = finder.evaluate().toList(growable: false);
      if (matches.isNotEmpty &&
          tester.getRect(finder).overlaps(tester.getRect(listView))) {
        break;
      }
      await tester.drag(listView, const Offset(0, -180));
      await tester.pumpAndSettle();
    }
    if (finder.evaluate().isEmpty) {
      throw TestFailure('Elemen tidak ditemukan di panel: $finder');
    }
    await Scrollable.ensureVisible(tester.element(finder), alignment: .3);
    await tester.pumpAndSettle();
  }

  testWidgets('invalid edit is visible and retains the last valid position', (
    tester,
  ) async {
    store.snapshot = PilotGraphSnapshot(
      imageSha256: PilotGraphSnapshot.fingerprint(
        Uint8List.fromList(imageBytes),
      ),
      nodes: [_node('P1', 'Kelas', .25)],
      edges: const [],
    );
    await pumpPilot(tester);
    final load = find.byKey(const Key('pilot-load-graph'));
    await scrollTo(tester, load);
    await tester.tap(load);
    await tester.pumpAndSettle();
    await scrollTo(tester, find.text('Titik (1)'));
    expect(find.text('Titik (1)'), findsOneWidget);

    final editorAfterSave = find.byKey(const ValueKey('pilot-edit-node-new'));
    await scrollTo(tester, editorAfterSave);
    await tester.tap(editorAfterSave);
    await tester.pumpAndSettle();
    await tester.tap(find.textContaining('P1 · Kelas').last);
    await tester.pumpAndSettle();

    final xField = find.byKey(const Key('pilot-x'));
    await scrollTo(tester, xField);
    await tester.enterText(xField, '1.5');
    final saveNode = find.byKey(const Key('pilot-save-node'));
    await scrollTo(tester, saveNode);
    await tester.tap(saveNode);
    await tester.pumpAndSettle();

    expect(
      find.text('Koordinat X harus berada di antara 0 dan 1.'),
      findsOneWidget,
    );
    await scrollTo(tester, find.text('Titik (1)'));
    expect(find.text('Titik (1)'), findsOneWidget);
    await scrollTo(tester, find.textContaining('Posisi: X 0.250000'));
    expect(find.textContaining('Posisi: X 0.250000'), findsOneWidget);

    await scrollTo(tester, xField);
    await tester.enterText(xField, '0.5');
    await tester.pumpAndSettle();
    expect(
      find.text('Koordinat X harus berada di antara 0 dan 1.'),
      findsNothing,
    );
    await scrollTo(tester, saveNode);
    await tester.tap(saveNode);
    await tester.pumpAndSettle();
    final editor = find.byKey(const ValueKey('pilot-edit-node-new'));
    await scrollTo(tester, editor);
    await tester.tap(editor);
    await tester.pumpAndSettle();
    await tester.tap(find.textContaining('P1 · Kelas').last);
    await tester.pumpAndSettle();
    expect(tester.widget<TextField>(xField).controller!.text, '0.500000');
  });

  testWidgets('saved graph loads after a new screen session for the same PNG', (
    tester,
  ) async {
    final imageSha256 = PilotGraphSnapshot.fingerprint(
      Uint8List.fromList(imageBytes),
    );
    store.snapshot = _snapshot(imageSha256: imageSha256);
    await pumpPilot(tester);

    final load = find.byKey(const Key('pilot-load-graph'));
    await scrollTo(tester, load);
    await tester.tap(load);
    await tester.pumpAndSettle();

    await scrollTo(tester, find.text('Titik (2)'));
    expect(find.text('Titik (2)'), findsOneWidget);
    await scrollTo(
      tester,
      find.textContaining('Graf dimuat; identitas PNG cocok.'),
    );
    expect(
      find.textContaining('Graf dimuat; identitas PNG cocok.'),
      findsOneWidget,
    );
  });

  testWidgets('snapshot for another PNG is refused', (tester) async {
    store.snapshot = _snapshot(
      imageSha256: PilotGraphSnapshot.fingerprint(
        Uint8List.fromList([7, 8, 9]),
      ),
    );
    await pumpPilot(tester);

    final load = find.byKey(const Key('pilot-load-graph'));
    await scrollTo(tester, load);
    await tester.tap(load);
    await tester.pumpAndSettle();

    await scrollTo(
      tester,
      find.text(
        'Graf tersimpan milik PNG lain. Pilih PNG yang sama untuk memuatnya.',
      ),
    );
    expect(
      find.text(
        'Graf tersimpan milik PNG lain. Pilih PNG yang sama untuk memuatnya.',
      ),
      findsOneWidget,
    );
    await scrollTo(tester, find.text('Titik (0)'));
    expect(find.text('Titik (0)'), findsOneWidget);
  });

  testWidgets(
    'a mismatched PNG is not attached when loading without an image',
    (tester) async {
      final differentBytes = Uint8List.fromList(imageBytes);
      differentBytes[100] ^= 1;
      store.snapshot = _snapshot(
        imageSha256: PilotGraphSnapshot.fingerprint(
          Uint8List.fromList(imageBytes),
        ),
      );
      await pumpPilot(
        tester,
        withoutImage: true,
        imageBytesPicker: () async => differentBytes,
      );

      final load = find.byKey(const Key('pilot-load-graph'));
      await scrollTo(tester, load);
      await tester.tap(load);
      await tester.pumpAndSettle();

      await scrollTo(
        tester,
        find.text(
          'Graf tersimpan milik PNG lain. Pilih PNG yang sama untuk memuatnya.',
        ),
      );
      expect(
        find.byWidgetPredicate(
          (widget) => widget is Image && widget.image is MemoryImage,
        ),
        findsNothing,
      );
      await scrollTo(tester, find.text('Titik (0)'));
      expect(find.text('Titik (0)'), findsOneWidget);
    },
  );

  testWidgets('saving a different snapshot asks before replacing it', (
    tester,
  ) async {
    store.snapshot = _snapshot();
    await pumpPilot(tester);

    final save = find.byKey(const Key('pilot-save-graph'));
    await scrollTo(tester, save);
    await tester.tap(save);
    await tester.pumpAndSettle();
    expect(find.text('Ganti graf tersimpan?'), findsOneWidget);

    await tester.tap(find.text('Batal'));
    await tester.pumpAndSettle();
    expect(store.snapshot!.nodes, hasLength(2));
  });

  testWidgets('loading asks before replacing unsaved graph edits', (
    tester,
  ) async {
    store.snapshot = _snapshot(
      imageSha256: PilotGraphSnapshot.fingerprint(
        Uint8List.fromList(imageBytes),
      ),
    );
    await pumpPilot(tester);

    final load = find.byKey(const Key('pilot-load-graph'));
    await scrollTo(tester, load);
    await tester.tap(load);
    await tester.pumpAndSettle();

    final deleteEdge = find.byTooltip('Hapus sambungan S1');
    await scrollTo(tester, deleteEdge);
    await tester.tap(deleteEdge);
    await tester.pumpAndSettle();
    await scrollTo(tester, find.text('Sambungan (0)'));
    expect(find.text('Sambungan (0)'), findsOneWidget);

    await scrollTo(tester, load);
    await tester.tap(load);
    await tester.pumpAndSettle();
    expect(find.text('Ganti perubahan sesi?'), findsOneWidget);
    await tester.tap(find.text('Batal'));
    await tester.pumpAndSettle();
    await scrollTo(tester, find.text('Sambungan (0)'));
    expect(find.text('Sambungan (0)'), findsOneWidget);

    await scrollTo(tester, load);
    await tester.tap(load);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Muat graf'));
    await tester.pumpAndSettle();
    await scrollTo(tester, find.text('Sambungan (1)'));
    expect(find.text('Sambungan (1)'), findsOneWidget);
  });

  testWidgets('deleting a saved snapshot requires confirmation', (
    tester,
  ) async {
    store.snapshot = _snapshot();
    await pumpPilot(tester);

    final delete = find.byKey(const Key('pilot-delete-graph'));
    await scrollTo(tester, delete);
    await tester.tap(delete);
    await tester.pumpAndSettle();
    expect(find.text('Hapus graf tersimpan?'), findsOneWidget);

    await tester.tap(find.text('Batal'));
    await tester.pumpAndSettle();
    expect(await store.hasSavedGraph(), isTrue);

    await tester.tap(delete);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Hapus graf'));
    await tester.pumpAndSettle();
    expect(await store.hasSavedGraph(), isFalse);
  });
}

class _MemoryPilotGraphStore extends PilotGraphStore {
  _MemoryPilotGraphStore()
    : super(directoryProvider: () async => Directory('.'));

  PilotGraphSnapshot? snapshot;

  @override
  Future<bool> hasSavedGraph() async => snapshot != null;

  @override
  Future<void> save(PilotGraphSnapshot value) async {
    snapshot = value;
  }

  @override
  Future<PilotGraphSnapshot?> load() async => snapshot;

  @override
  Future<void> delete() async {
    snapshot = null;
  }
}

PilotGraphSnapshot _snapshot({String? imageSha256}) => PilotGraphSnapshot(
  imageSha256: imageSha256 ?? 'b' * 64,
  nodes: [_node('P1', 'Kelas', .2), _node('P2', 'Lab', .8)],
  edges: [
    NavigationEdge(
      id: 'S1',
      source: 'P1',
      target: 'P2',
      distanceMeters: 1,
      connectionType: 'corridor',
      bidirectional: false,
      active: true,
    ),
  ],
);

NavigationNode _node(String id, String name, double x) => NavigationNode(
  id: id,
  floorId: 'pilot-floor',
  name: name,
  type: 'area',
  x: x,
  y: .5,
  active: true,
);
