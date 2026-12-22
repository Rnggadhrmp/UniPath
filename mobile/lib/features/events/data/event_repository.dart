import 'dart:typed_data';

import '../../../core/network/binary_api.dart';
import '../../../core/network/json_api.dart';
import '../domain/event_models.dart';

class EventRepository {
  const EventRepository({
    required this.api,
    required this.binaryApi,
    this.demo = false,
  });
  final bool demo;
  String _scope(String path) =>
      demo ? '$path${path.contains('?') ? '&' : '?'}demo=public' : path;
  final JsonApi api;
  final BinaryApi binaryApi;

  Future<List<String>> getCategories() async {
    final response = await api.request(
      method: 'GET',
      path: _scope('/events/categories'),
    );
    return _list(response['data']).whereType<String>().toList(growable: false);
  }

  Future<CampusEventPage> getEvents({
    required int page,
    String? category,
    String? period,
    String? month,
    int perPage = 15,
    String? keyword,
  }) async {
    final query = <String, String>{'page': '$page', 'per_page': '$perPage'};
    if (category != null && category.isNotEmpty) query['category'] = category;
    if (period != null && period.isNotEmpty) query['period'] = period;
    if (month != null) query['month'] = month;
    if (keyword != null) query['q'] = keyword;
    final response = await api.request(
      method: 'GET',
      path: _scope('/events?${Uri(queryParameters: query).query}'),
    );
    final meta = _object(response['meta']);
    return CampusEventPage(
      items: _list(response['data'])
          .map((item) => CampusEvent.fromJson(_object(item)))
          .toList(growable: false),
      currentPage: int.tryParse(meta['current_page'].toString()) ?? page,
      lastPage: int.tryParse(meta['last_page'].toString()) ?? page,
      publishedTotal: int.tryParse(meta['published_total'].toString()) ?? 0,
    );
  }

  Future<List<CampusEvent>> getMonth(String month, String? category) async {
    final events = <String, CampusEvent>{};
    var page = 1;
    while (true) {
      final result = await getEvents(
        page: page,
        category: category,
        month: month,
        perPage: 30,
      );
      for (final event in result.items) {
        events[event.id] = event;
      }
      if (page >= result.lastPage) return events.values.toList(growable: false);
      page++;
    }
  }

  Future<CampusEvent> getEvent(String id) async {
    final response = await api.request(
      method: 'GET',
      path: _scope('/events/${Uri.encodeComponent(id)}'),
    );
    return CampusEvent.fromJson(_object(response['data']));
  }

  Future<Uint8List> getPoster(String url) async {
    final uri = Uri.tryParse(url);
    if (uri == null ||
        uri.hasScheme ||
        uri.hasAuthority ||
        uri.hasQuery ||
        uri.hasFragment ||
        !RegExp(r'^/api/v1/events/[0-9a-fA-F-]{36}/poster$')
            .hasMatch(uri.path)) {
      throw const FormatException('Tautan poster kegiatan tidak valid.');
    }
    final response = await binaryApi.getBytes(
      path: _scope(uri.path.substring('/api/v1'.length)),
    );
    if (!const {
          'image/jpeg',
          'image/png',
          'image/webp',
        }.contains(response.contentType.toLowerCase()) ||
        response.bytes.isEmpty) {
      throw const FormatException('Berkas poster tidak dapat ditampilkan.');
    }
    return response.bytes;
  }

  List<dynamic> _list(dynamic value) {
    if (value is List) return value;
    throw const FormatException('Daftar kegiatan tidak valid.');
  }

  Map<String, dynamic> _object(dynamic value) {
    if (value is Map<String, dynamic>) return value;
    throw const FormatException('Respons kegiatan tidak valid.');
  }
}
