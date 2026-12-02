import 'dart:typed_data';

import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/core/network/binary_api.dart';
import 'package:unipath/core/network/json_api.dart';
import 'package:unipath/core/network/multipart_api.dart';
import 'package:unipath/core/storage/token_storage.dart';
import 'package:unipath/features/lost_found/data/lost_found_repository.dart';

void main() {
  test(
    'public browse sends only supported filters and parses pagination',
    () async {
      final api = _FakeJsonApi();
      final repository = _repository(api: api);

      final page = await repository.browse(
        page: 2,
        type: 'found',
        category: 'keys',
        query: '  kunci  ',
      );

      expect(api.path, contains('type=found'));
      expect(api.path, contains('category=keys'));
      expect(api.path, contains('q=kunci'));
      expect(page.currentPage, 2);
      expect(page.lastPage, 3);
      expect(page.total, 41);
      expect(page.items, isEmpty);
      expect(api.token, isNull);
    },
  );

  test('private data and photo requests fail closed without a token', () async {
    final api = _FakeJsonApi();
    final binary = _FakeBinaryApi();
    final repository = _repository(
      api: api,
      binary: binary,
      tokens: _FakeTokens(null),
    );
    const id = '11111111-1111-4111-8111-111111111111';

    await expectLater(repository.myItems(1), throwsA(isA<ApiException>()));
    await expectLater(repository.myClaims(1), throwsA(isA<ApiException>()));
    await expectLater(repository.myItem(id), throwsA(isA<ApiException>()));
    await expectLater(repository.myClaim(id), throwsA(isA<ApiException>()));
    await expectLater(repository.myItemPhoto(id), throwsA(isA<ApiException>()));
    await expectLater(
      repository.myClaimEvidence(id),
      throwsA(isA<ApiException>()),
    );

    expect(api.requestCount, 0);
    expect(binary.requestCount, 0);
  });

  test(
    'private list requires and attaches the current Sanctum token',
    () async {
      final api = _FakeJsonApi();
      final tokens = _FakeTokens('authorized-token');
      final repository = _repository(api: api, tokens: tokens);

      final page = await repository.myItems(1);

      expect(api.path, '/lost-found/my/items?page=1&per_page=20');
      expect(api.token, 'authorized-token');
      expect(page.items, isEmpty);
    },
  );

  test('claim photo uses the backend evidence_photo multipart field', () async {
    final multipart = _FakeMultipartApi();
    final repository = _repository(multipart: multipart);

    await repository.submitClaim(
      itemId: '11111111-1111-4111-8111-111111111111',
      evidenceDescription: 'Tanda khusus yang dapat diverifikasi pemilik.',
      photo: Uint8List.fromList([1, 2, 3]),
      fileName: 'bukti.webp',
      contentType: 'image/webp',
    );

    expect(multipart.upload?.path, contains('/claims'));
    expect(multipart.upload?.fileFieldName, 'evidence_photo');
    expect(
      multipart.upload?.fields['evidence_description'],
      'Tanda khusus yang dapat diverifikasi pemilik.',
    );
  });

  test(
    'private item identifiers are validated before requesting the API',
    () async {
      final api = _FakeJsonApi();
      final repository = _repository(api: api);

      await expectLater(repository.myItem('not-a-uuid'), throwsFormatException);
      expect(api.path, isEmpty);
    },
  );
}

LostFoundRepository _repository({
  _FakeJsonApi? api,
  _FakeMultipartApi? multipart,
  _FakeBinaryApi? binary,
  _FakeTokens? tokens,
}) => LostFoundRepository(
  api: api ?? _FakeJsonApi(),
  multipartApi: multipart ?? _FakeMultipartApi(),
  binaryApi: binary ?? _FakeBinaryApi(),
  tokenStorage: tokens ?? _FakeTokens('authorized-token'),
);

class _FakeJsonApi implements JsonApi {
  String path = '';
  String? token;
  int requestCount = 0;

  @override
  Future<Map<String, dynamic>> request({
    required String method,
    required String path,
    String? bearerToken,
    Map<String, Object?>? body,
  }) async {
    requestCount++;
    this.path = path;
    token = bearerToken;
    return {
      'success': true,
      'data': <dynamic>[],
      'meta': {'current_page': 2, 'last_page': 3, 'total': 41},
    };
  }
}

class _FakeMultipartApi implements MultipartApi {
  MultipartUpload? upload;

  @override
  Future<Map<String, dynamic>> sendMultipart(MultipartUpload upload) async {
    this.upload = upload;
    return {
      'success': true,
      'data': {
        'id': '22222222-2222-4222-8222-222222222222',
        'status': 'pending',
        'status_label': 'Menunggu tinjauan',
        'created_at': '2026-12-01T00:00:00Z',
      },
    };
  }
}

class _FakeBinaryApi implements BinaryApi {
  int requestCount = 0;

  @override
  Future<BinaryApiResponse> getBytes({
    required String path,
    String? bearerToken,
  }) async {
    requestCount++;
    return BinaryApiResponse(bytes: Uint8List(0), contentType: 'image/jpeg');
  }
}

class _FakeTokens implements TokenStorage {
  _FakeTokens(this.value);
  final String? value;

  @override
  Future<String?> readToken() async => value;

  @override
  Future<void> writeToken(String token) async {}

  @override
  Future<void> deleteToken() async {}
}
