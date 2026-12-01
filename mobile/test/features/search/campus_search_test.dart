import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/core/network/api_providers.dart';
import 'package:unipath/core/network/json_api.dart';
import 'package:unipath/features/search/campus_search_screen.dart';

class _PublicApi implements JsonApi {
  final calls = <Uri>[];
  bool offline = false;

  @override
  Future<Map<String, dynamic>> request({
    required String method,
    required String path,
    String? bearerToken,
    Map<String, Object?>? body,
  }) async {
    expect(bearerToken, isNull);
    expect(method, 'GET');
    final uri = Uri.parse(path);
    calls.add(uri);
    if (offline) throw const ApiException(failure: ApiFailure.connection);
    return {
      'success': true,
      'data': [
        if (uri.queryParameters['type'] == 'room')
          {
            'type': 'room',
            'id': '20',
            'name': 'Ruang A',
            'code': 'A-20',
            'building_id': '3',
            'building_name': 'Gedung A',
            'floor_id': '5',
            'floor_label': 'Lantai 2',
            'destination_node_id': '7',
          },
      ],
      'meta': {'current_page': 1, 'last_page': 1, 'published_total': 0},
    };
  }
}

void main() {
  testWidgets(
    'Pencarian menunda permintaan dan memetakan ruang publik per filter',
    (tester) async {
      final api = _PublicApi();
      await tester.pumpWidget(
        ProviderScope(
          overrides: [jsonApiProvider.overrideWithValue(api)],
          child: const MaterialApp(home: CampusSearchScreen()),
        ),
      );
      await tester.enterText(find.byType(TextField), 'a');
      await tester.pump(const Duration(milliseconds: 400));
      expect(api.calls, isEmpty);
      await tester.enterText(find.byType(TextField), 'Ruang A');
      await tester.pump(const Duration(milliseconds: 200));
      expect(api.calls, isEmpty);
      await tester.pumpAndSettle(const Duration(milliseconds: 200));
      expect(api.calls, hasLength(3));
      expect(find.widgetWithText(ListTile, 'Ruang A'), findsOneWidget);
      expect(find.text('A-20 · Gedung A · Lantai 2'), findsOneWidget);

      await tester.tap(find.widgetWithText(ChoiceChip, 'Kegiatan'));
      await tester.pumpAndSettle();
      expect(find.widgetWithText(ListTile, 'Ruang A'), findsNothing);
      expect(
        find.text('Belum ada hasil pencarian yang tersedia.'),
        findsOneWidget,
      );

      api.offline = true;
      await tester.enterText(find.byType(TextField), 'agenda');
      await tester.pumpAndSettle(const Duration(milliseconds: 400));
      expect(
        find.text('Tidak dapat terhubung. Periksa koneksi.'),
        findsOneWidget,
      );
      expect(
        find.text('Belum ada hasil pencarian yang tersedia.'),
        findsNothing,
      );
      expect(api.calls.last.queryParameters['q'], 'agenda');
    },
  );
}
