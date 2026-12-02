import 'dart:typed_data';

class MultipartUpload {
  const MultipartUpload({
    required this.path,
    required this.bearerToken,
    required this.fields,
    this.bytes,
    this.fileName,
    this.contentType,
    this.fileFieldName = 'photo',
  });

  final String path;
  final String bearerToken;
  final Map<String, String> fields;
  final Uint8List? bytes;
  final String? fileName;
  final String? contentType;
  final String fileFieldName;
}

abstract interface class MultipartApi {
  Future<Map<String, dynamic>> sendMultipart(MultipartUpload upload);
}
