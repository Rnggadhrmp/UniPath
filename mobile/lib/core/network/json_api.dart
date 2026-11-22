abstract interface class JsonApi {
  Future<Map<String, dynamic>> request({
    required String method,
    required String path,
    String? bearerToken,
    Map<String, Object?>? body,
  });
}
