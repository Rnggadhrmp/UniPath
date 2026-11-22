import 'dart:async';
import 'dart:convert';
import 'dart:io';

import '../config/api_config.dart';
import 'api_exception.dart';
import 'json_api.dart';

class ApiClient implements JsonApi {
  ApiClient({
    required this.config,
    HttpClient? httpClient,
    this.timeout = const Duration(seconds: 12),
  }) : _httpClient = httpClient ?? HttpClient();

  final ApiConfig config;
  final HttpClient _httpClient;
  final Duration timeout;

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
      final responseText = await utf8.decoder
          .bind(response)
          .join()
          .timeout(timeout);
      final responseData = _decode(responseText);

      if (response.statusCode < 200 || response.statusCode >= 300) {
        throw ApiException.fromStatus(
          response.statusCode,
          responseData['code']?.toString(),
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
