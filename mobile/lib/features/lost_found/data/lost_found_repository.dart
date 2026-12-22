import 'dart:typed_data';

import '../../../core/network/api_exception.dart';
import '../../../core/network/binary_api.dart';
import '../../../core/network/json_api.dart';
import '../../../core/network/multipart_api.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/lost_found_models.dart';

class LostFoundRepository {
  const LostFoundRepository({
    this.demo = false,
    required this.api,
    required this.multipartApi,
    required this.binaryApi,
    required this.tokenStorage,
  });

  final bool demo;
  final JsonApi api;
  final MultipartApi multipartApi;
  final BinaryApi binaryApi;
  final TokenStorage tokenStorage;

  Future<String> _token() async {
    final token = await tokenStorage.readToken();
    if (token == null || token.isEmpty) {
      throw const ApiException(failure: ApiFailure.unauthenticated);
    }
    return token;
  }

  Future<Map<String, String>> getCategories() async {
    final result = await api.request(
      method: 'GET',
      path: '/lost-found/categories',
    );
    final data = _object(result['data']);
    final raw = _object(data['categories']);
    return raw.map((key, value) => MapEntry(key, value.toString()));
  }

  Future<LostFoundPage<LostFoundItem>> browse({
    required int page,
    String? type,
    String? category,
    String? query,
  }) async {
    final params = <String, String>{'page': '$page', 'per_page': '20'};
    if (demo) params['demo'] = 'public';
    if (type != null) params['type'] = type;
    if (category != null) params['category'] = category;
    if (query != null && query.trim().isNotEmpty) params['q'] = query.trim();
    final response = await api.request(
      method: 'GET',
      path: '/lost-found/items?${Uri(queryParameters: params).query}',
    );
    return _page(response, page, LostFoundItem.fromJson);
  }

  Future<LostFoundItem> publicItem(String id) async {
    final response = await api.request(
      method: 'GET',
      path:
          '/lost-found/items/${Uri.encodeComponent(id)}${demo ? '?demo=public' : ''}',
    );
    return LostFoundItem.fromJson(_object(response['data']));
  }

  Future<LostFoundPage<LostFoundItem>> myItems(int page) async {
    final response = await _privateRequest(
      '/lost-found/my/items?page=$page&per_page=20',
    );
    return _page(response, page, LostFoundItem.fromJson);
  }

  Future<LostFoundItem> myItem(String id) async => LostFoundItem.fromJson(
    _object((await _privateRequest('/lost-found/my/items/${_id(id)}'))['data']),
  );

  Future<LostFoundPage<LostFoundClaim>> myClaims(int page) async {
    final response = await _privateRequest(
      '/lost-found/my/claims?page=$page&per_page=20',
    );
    return _page(response, page, LostFoundClaim.fromJson);
  }

  Future<LostFoundClaim> myClaim(String id) async => LostFoundClaim.fromJson(
    _object(
      (await _privateRequest('/lost-found/my/claims/${_id(id)}'))['data'],
    ),
  );

  Future<LostFoundItem> submitItem({
    required String type,
    required String category,
    required String title,
    required String description,
    required String location,
    required String incidentDate,
    List<UploadPart> photos = const [],
    Map<String, String> traits = const {},
    Uint8List? photo,
    String? fileName,
    String? contentType,
  }) async {
    final response = await multipartApi.sendMultipart(
      MultipartUpload(
        path: '/lost-found/my/items',
        bearerToken: await _token(),
        fields: {
          for (final key in ['brand', 'color', 'features'])
            if (traits[key]?.trim().isNotEmpty == true)
              key: traits[key]!.trim(),
          'type': type,
          'category': category,
          'title': title.trim(),
          'description': description.trim(),
          'location_description': location.trim(),
          'incident_date': incidentDate,
        },
        photos: photos,
        bytes: photo,
        fileName: fileName,
        contentType: contentType,
      ),
    );
    return LostFoundItem.fromJson(_object(response['data']));
  }

  Future<LostFoundClaim> submitClaim({
    required String itemId,
    required String evidenceDescription,
    Uint8List? photo,
    String? fileName,
    String? contentType,
  }) async {
    final response = await multipartApi.sendMultipart(
      MultipartUpload(
        path: '/lost-found/items/${_id(itemId)}/claims',
        bearerToken: await _token(),
        fields: {'evidence_description': evidenceDescription.trim()},
        bytes: photo,
        fileName: fileName,
        contentType: contentType,
        fileFieldName: 'evidence_photo',
      ),
    );
    return LostFoundClaim.fromJson(_object(response['data']));
  }

  Future<BinaryApiResponse> myItemPhoto(String id) async => binaryApi.getBytes(
    path: '/lost-found/my/items/${_id(id)}/photo',
    bearerToken: await _token(),
  );

  Future<BinaryApiResponse> myClaimEvidence(String id) async =>
      binaryApi.getBytes(
        path: '/lost-found/my/claims/${_id(id)}/evidence',
        bearerToken: await _token(),
      );

  Future<Map<String, dynamic>> _privateRequest(String path) async =>
      api.request(method: 'GET', path: path, bearerToken: await _token());

  String _id(String id) {
    if (!RegExp(r'^[0-9a-fA-F-]{36}$').hasMatch(id)) {
      throw const FormatException('Identitas barang tidak valid.');
    }
    return Uri.encodeComponent(id);
  }

  LostFoundPage<T> _page<T>(
    Map<String, dynamic> response,
    int fallbackPage,
    T Function(Map<String, dynamic>) parse,
  ) {
    final rows = response['data'];
    final meta = _object(response['meta']);
    if (rows is! List) {
      throw const FormatException('Daftar barang tidak valid.');
    }
    int number(String key, int fallback) =>
        int.tryParse(meta[key].toString()) ?? fallback;
    return LostFoundPage(
      items: rows
          .whereType<Map<String, dynamic>>()
          .map(parse)
          .toList(growable: false),
      currentPage: number('current_page', fallbackPage),
      lastPage: number('last_page', fallbackPage),
      total: number('total', 0),
    );
  }

  Map<String, dynamic> _object(dynamic value) {
    if (value is Map<String, dynamic>) return value;
    throw const FormatException('Respons barang tidak valid.');
  }
}
