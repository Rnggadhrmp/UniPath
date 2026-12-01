enum ApiFailure {
  connection,
  invalidCredentials,
  accessDenied,
  validation,
  rateLimited,
  unauthenticated,
  server,
  unexpected,
}

class ApiException implements Exception {
  const ApiException({
    required this.failure,
    this.statusCode,
    this.code,
    this.message,
    this.errors = const {},
  });

  final ApiFailure failure;
  final int? statusCode;
  final String? code;
  final String? message;
  final Map<String, String> errors;

  factory ApiException.fromStatus(
    int statusCode,
    String? code, {
    String? message,
    Map<String, String> errors = const {},
  }) {
    final failure = switch (statusCode) {
      401 when code == 'INVALID_CREDENTIALS' => ApiFailure.invalidCredentials,
      401 => ApiFailure.unauthenticated,
      403 => ApiFailure.accessDenied,
      422 => ApiFailure.validation,
      429 => ApiFailure.rateLimited,
      >= 500 => ApiFailure.server,
      _ => ApiFailure.unexpected,
    };

    return ApiException(
      failure: failure,
      statusCode: statusCode,
      code: code,
      message: message,
      errors: errors,
    );
  }

  @override
  String toString() => 'ApiException(${failure.name}, HTTP $statusCode)';
}
