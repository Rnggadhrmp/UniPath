import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import '../config/api_config.dart';
import 'api_exception.dart';
import 'binary_api.dart';
import 'json_api.dart';
import 'multipart_api.dart';

class ApiClient implements JsonApi, BinaryApi, MultipartApi {
  ApiClient({
    required this.config,
    HttpClient? httpClient,
    this.onUnauthorized,
    this.timeout = const Duration(seconds: 12),
  }) : _httpClient = httpClient ?? HttpClient();

  final Future<void> Function(String token)? onUnauthorized;

  Future<void> _checkSession(HttpClientResponse response, String? token) async {
    if (response.statusCode == 401 && token != null && token.isNotEmpty) {
      await onUnauthorized?.call(token);
    }
  }

  final ApiConfig config;
  final HttpClient _httpClient;
  final Duration timeout;

  @override
  Future<BinaryApiResponse> getBytes({
    required String path,
    String? bearerToken,
  }) async {
    try {
      final request = await _httpClient
          .getUrl(config.endpoint(path))
          .timeout(timeout);
      request.headers
        ..set(HttpHeaders.acceptHeader, 'image/*')
        ..set(HttpHeaders.cacheControlHeader, 'no-cache');
      if (bearerToken != null && bearerToken.isNotEmpty) {
        request.headers.set(
          HttpHeaders.authorizationHeader,
          'Bearer $bearerToken',
        );
      }
      final response = await request.close().timeout(timeout);
      await _checkSession(response, bearerToken);
      final body = BytesBuilder(copy: false);
      await for (final chunk in response.timeout(timeout)) {
        body.add(chunk);
      }
      final bytes = body.takeBytes();

      if (response.statusCode < 200 || response.statusCode >= 300) {
        String? code;
        try {
          final decoded = jsonDecode(utf8.decode(bytes));
          if (decoded is Map<String, dynamic>) {
            code = decoded['code']?.toString();
          }
        } on FormatException {
          // Non-JSON error bodies are deliberately not exposed to callers.
        }
        throw ApiException.fromStatus(response.statusCode, code);
      }

      return BinaryApiResponse(
        bytes: Uint8List.fromList(bytes),
        contentType: response.headers.contentType?.mimeType ?? '',
      );
    } on ApiException {
      rethrow;
    } on SocketException {
      throw const ApiException(failure: ApiFailure.connection);
    } on TimeoutException {
      throw const ApiException(failure: ApiFailure.connection);
    } on HttpException {
      throw const ApiException(failure: ApiFailure.connection);
    } on HandshakeException {
      throw const ApiException(failure: ApiFailure.connection);
    } on FormatException {
      throw const ApiException(failure: ApiFailure.unexpected);
    }
  }

  @override
  Future<Map<String, dynamic>> sendMultipart(MultipartUpload upload) async {
    final boundary = 'unipath-${DateTime.now().microsecondsSinceEpoch}';
    final body = BytesBuilder(copy: false);
    for (final entry in upload.fields.entries) {
      body
        ..add(utf8.encode('--$boundary\r\n'))
        ..add(
          utf8.encode(
            'Content-Disposition: form-data; name="${entry.key}"\r\n\r\n',
          ),
        )
        ..add(utf8.encode('${entry.value}\r\n'));
    }
    if (upload.bytes != null) {
      final fileName = (upload.fileName ?? 'lampiran').replaceAll(
        RegExp(r'[^A-Za-z0-9._-]'),
        '_',
      );
      body
        ..add(utf8.encode('--$boundary\r\n'))
        ..add(
          utf8.encode(
            'Content-Disposition: form-data; name="${upload.fileFieldName}"; filename="$fileName"\r\n',
          ),
        )
        ..add(
          utf8.encode(
            'Content-Type: ${upload.contentType ?? 'application/octet-stream'}\r\n\r\n',
          ),
        )
        ..add(upload.bytes!)
        ..add(utf8.encode('\r\n'));
    }
    for (final part in upload.photos) {
      final name = part.name.replaceAll(RegExp(r'[^A-Za-z0-9._-]'), '_');
      if (!const [
        'image/jpeg',
        'image/png',
        'image/webp',
      ].contains(part.mime)) {
        throw const ApiException(failure: ApiFailure.unexpected);
      }
      body
        ..add(
          utf8.encode(
            '--$boundary\r\nContent-Disposition: form-data; name="photos[]"; filename="$name"\r\nContent-Type: ${part.mime}\r\n\r\n',
          ),
        )
        ..add(part.bytes)
        ..add(utf8.encode('\r\n'));
    }
    body.add(utf8.encode('--$boundary--\r\n'));
    try {
      final request = await _httpClient
          .postUrl(config.endpoint(upload.path))
          .timeout(timeout);
      request.headers
        ..set(HttpHeaders.acceptHeader, 'application/json')
        ..set(HttpHeaders.authorizationHeader, 'Bearer ${upload.bearerToken}')
        ..contentType = ContentType(
          'multipart',
          'form-data',
          parameters: {'boundary': boundary},
        );
      request.add(body.takeBytes());
      final response = await request.close().timeout(timeout);
      await _checkSession(response, upload.bearerToken);
      final responseText = await utf8.decoder
          .bind(response)
          .join()
          .timeout(timeout);
      final responseData = _decode(responseText);
      if (response.statusCode < 200 || response.statusCode >= 300) {
        final errors = <String, String>{};
        final rawErrors = responseData['errors'];
        if (rawErrors is Map<String, dynamic>) {
          for (final entry in rawErrors.entries) {
            if (entry.value is List && (entry.value as List).isNotEmpty) {
              errors[entry.key] = (entry.value as List).first.toString();
            }
          }
        }
        throw ApiException.fromStatus(
          response.statusCode,
          responseData['code']?.toString(),
          message: responseData['message']?.toString(),
          errors: errors,
        );
      }
      return responseData;
    } on ApiException {
      rethrow;
    } on SocketException {
      throw const ApiException(failure: ApiFailure.connection);
    } on TimeoutException {
      throw const ApiException(failure: ApiFailure.connection);
    } on HttpException {
      throw const ApiException(failure: ApiFailure.connection);
    } on HandshakeException {
      throw const ApiException(failure: ApiFailure.connection);
    } on FormatException {
      throw const ApiException(failure: ApiFailure.unexpected);
    }
  }

  @override
  Future<Map<String, dynamic>> request({
    required String method,
    required String path,
    String? bearerToken,
    Map<String, Object?>? body,
  }) async {
    try {
      final request = await _httpClient
          .openUrl(method, config.endpoint(path))
          .timeout(timeout);
      request.headers
        ..set(HttpHeaders.acceptHeader, 'application/json')
        ..contentType = ContentType.json;
      if (bearerToken != null && bearerToken.isNotEmpty) {
        request.headers.set(
          HttpHeaders.authorizationHeader,
          'Bearer $bearerToken',
        );
      }
      if (body != null) {
        request.write(jsonEncode(body));
      }

      final response = await request.close().timeout(timeout);
      await _checkSession(
        response,
        path == 'auth/logout' || path == 'auth/login' ? null : bearerToken,
      );
      final responseText = await utf8.decoder
          .bind(response)
          .join()
          .timeout(timeout);
      final responseData = _decode(responseText);

      if (response.statusCode < 200 || response.statusCode >= 300) {
        final errors = <String, String>{};
        final rawErrors = responseData['errors'];
        if (rawErrors is Map<String, dynamic>) {
          for (final entry in rawErrors.entries) {
            if (entry.value is List && (entry.value as List).isNotEmpty) {
              errors[entry.key] = (entry.value as List).first.toString();
            }
          }
        }
        throw ApiException.fromStatus(
          response.statusCode,
          responseData['code']?.toString(),
          message: responseData['message']?.toString(),
          errors: errors,
        );
      }

      return responseData;
    } on ApiException {
      rethrow;
    } on SocketException {
      throw const ApiException(failure: ApiFailure.connection);
    } on TimeoutException {
      throw const ApiException(failure: ApiFailure.connection);
    } on HttpException {
      throw const ApiException(failure: ApiFailure.connection);
    } on HandshakeException {
      throw const ApiException(failure: ApiFailure.connection);
    } on FormatException {
      throw const ApiException(failure: ApiFailure.unexpected);
    }
  }

  Map<String, dynamic> _decode(String text) {
    if (text.trim().isEmpty) return <String, dynamic>{};
    final decoded = jsonDecode(text);
    if (decoded is! Map<String, dynamic>) {
      throw const FormatException('Respons API bukan objek JSON.');
    }
    return decoded;
  }

  void close() => _httpClient.close(force: true);
}
