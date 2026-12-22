import 'dart:typed_data';

typedef UploadPart = ({Uint8List bytes, String name, String mime});

class MultipartUpload {
  const MultipartUpload({
    required this.path,
    required this.bearerToken,
    required this.fields,
    this.bytes,
    this.fileName,
    this.contentType,
    this.fileFieldName = 'photo',
    this.photos = const [],
  });

  final String path;
  final String bearerToken;
  final Map<String, String> fields;
  final Uint8List? bytes;
  final String? fileName;
  final String? contentType;
  final String fileFieldName;
  final List<UploadPart> photos;
}

abstract interface class MultipartApi {
  Future<Map<String, dynamic>> sendMultipart(MultipartUpload upload);
}
