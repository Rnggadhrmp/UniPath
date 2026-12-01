import 'dart:typed_data';

class BinaryApiResponse {
  const BinaryApiResponse({required this.bytes, required this.contentType});

  final Uint8List bytes;
  final String contentType;
}

abstract interface class BinaryApi {
  Future<BinaryApiResponse> getBytes({
    required String path,
    String? bearerToken,
  });
}
