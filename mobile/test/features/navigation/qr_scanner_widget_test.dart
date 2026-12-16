import 'dart:async';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/core/network/binary_api.dart';
import 'package:unipath/core/network/json_api.dart';
import 'package:unipath/features/navigation/data/navigation_repository.dart';
import 'package:unipath/features/navigation/domain/navigation_models.dart';
import 'package:unipath/features/navigation/presentation/qr_scanner_screen.dart';

void main() {
  testWidgets('late checkpoint after back does not pop the host', (
    tester,
  ) async {
    final api = _FakeJsonApi();
    await tester.pumpWidget(_host(api: api, simulateDetection: true));
    await tester.tap(find.text('Buka scan'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 350));
    expect(api.calls, 1);
    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();
    api.complete(_response());
    await tester.pumpAndSettle();
    expect(find.text('Buka scan'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('scanner fallback fits a 320x640 viewport', (tester) async {
    tester.view.physicalSize = const Size(320, 640);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(_host());
    await tester.tap(find.text('Buka scan'));
    await tester.pumpAndSettle();

    expect(find.text('Pindai checkpoint'), findsOneWidget);
    expect(find.text('Pilih posisi manual'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('duplicate detections create one request and resolve once', (
    tester,
  ) async {
    final api = _FakeJsonApi();
    await tester.pumpWidget(_host(api: api, simulateDetection: true));
    await tester.tap(find.text('Buka scan'));
    // The progress indicator animates until the fake response completes.
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 350));

    expect(find.text('Memeriksa checkpoint...'), findsOneWidget);
    expect(api.calls, 1);
    api.complete(_response());
    await tester.pumpAndSettle();
    expect(find.text('Buka scan'), findsOneWidget);
    expect(api.calls, 1);
    expect(tester.takeException(), isNull);
  });

  testWidgets(
    'a failed QR resolution keeps the scanner open and offers retry',
    (tester) async {
      final api = _FakeJsonApi(
        failure: const ApiException(
          failure: ApiFailure.unexpected,
          statusCode: 404,
          code: 'QR_NOT_FOUND',
        ),
      );
      await tester.pumpWidget(_host(api: api, simulateDetection: true));
      await tester.tap(find.text('Buka scan'));
      await tester.pumpAndSettle();
      await tester.pumpAndSettle();

      expect(
        find.text('QR tidak dikenali atau checkpoint tidak aktif.'),
        findsOneWidget,
      );
      expect(find.text('Coba pindai lagi'), findsOneWidget);
      expect(find.text('Pilih posisi manual'), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );
}

Widget _host({_FakeJsonApi? api, bool simulateDetection = false}) =>
    MaterialApp(
      home: Builder(
        builder: (context) => Scaffold(
          body: Center(
            child: TextButton(
              onPressed: () => Navigator.of(context).push<dynamic>(
                MaterialPageRoute(
                  builder: (_) => QrScannerScreen(
                    buildingId: '12',
                    graph: _graph,
                    repository: NavigationRepository(
                      api: api ?? _FakeJsonApi(completedResponse: _response()),
                      binaryApi: _FakeBinaryApi(),
                    ),
                    previewBuilder: (context, onCode) => _FakeScannerPreview(
                      onCode: onCode,
                      detectOnMount: simulateDetection,
                    ),
                  ),
                ),
              ),
              child: const Text('Buka scan'),
            ),
          ),
        ),
      ),
    );

Map<String, dynamic> _response() => {
  'success': true,
  'data': {
    'checkpoint_id': '51',
    'node_id': '44',
    'floor_id': '3',
    'building_id': '12',
    'label': 'Pintu simulasi',
    'graph_version': 3,
    'is_simulation': true,
  },
};

const _floor = NavigationFloor(
  id: '3',
  number: 1,
  label: 'Lantai 1',
  floorplanUrl: '/api/v1/buildings/12/floors/3/floorplan',
);

const _graph = NavigationGraph(
  buildingId: '12',
  graphVersion: 3,
  isSimulation: true,
  floors: [_floor],
  nodes: [
    NavigationNode(
      id: '44',
      floorId: '3',
      name: 'Koridor',
      type: 'corridor',
      x: .3,
      y: .4,
      active: true,
    ),
  ],
  edges: [],
  destinations: [],
);

class _FakeJsonApi implements JsonApi {
  _FakeJsonApi({this.failure, this.completedResponse})
    : _completer = Completer<Map<String, dynamic>>() {
    if (completedResponse != null) _completer.complete(completedResponse);
  }

  final ApiException? failure;
  final Map<String, dynamic>? completedResponse;
  final Completer<Map<String, dynamic>> _completer;
  int calls = 0;

  void complete(Map<String, dynamic> response) {
    if (!_completer.isCompleted) _completer.complete(response);
  }

  @override
  Future<Map<String, dynamic>> request({
    required String method,
    required String path,
    String? bearerToken,
    Map<String, Object?>? body,
  }) {
    expect(method, 'GET');
    expect(path, '/qr/sample_code-01');
    calls++;
    if (failure != null) return Future.error(failure!);
    return _completer.future;
  }
}

class _FakeScannerPreview extends StatefulWidget {
  const _FakeScannerPreview({
    required this.onCode,
    required this.detectOnMount,
  });

  final ValueChanged<String> onCode;
  final bool detectOnMount;

  @override
  State<_FakeScannerPreview> createState() => _FakeScannerPreviewState();
}

class _FakeScannerPreviewState extends State<_FakeScannerPreview> {
  bool _sent = false;

  @override
  void initState() {
    super.initState();
    if (!widget.detectOnMount) return;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted || _sent) return;
      _sent = true;
      widget.onCode('sample_code-01');
      widget.onCode('sample_code-01');
    });
  }

  @override
  Widget build(BuildContext context) => const Center(
    child: Text('Preview kamera uji', style: TextStyle(color: Colors.white)),
  );
}

class _FakeBinaryApi implements BinaryApi {
  @override
  Future<BinaryApiResponse> getBytes({
    required String path,
    String? bearerToken,
  }) async =>
      BinaryApiResponse(bytes: Uint8List(0), contentType: 'image/svg+xml');
}
