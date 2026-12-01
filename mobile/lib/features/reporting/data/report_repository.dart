import 'dart:typed_data';
import '../../../core/network/api_exception.dart';
import '../../../core/network/binary_api.dart';
import '../../../core/network/json_api.dart';
import '../../../core/network/multipart_api.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/report_models.dart';

class ReportPage {
  const ReportPage({required this.items, required this.currentPage, required this.lastPage});
  final List<CampusReport> items;
  final int currentPage;
  final int lastPage;
}

class ReportRepository {
  const ReportRepository({required this.api, required this.multipartApi,
    required this.binaryApi, required this.tokenStorage});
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

  Future<List<ReportCategoryOption>> getCategories() async {
    final response = await api.request(method: 'GET', path: '/report-categories',
      bearerToken: await _token());
    return _list(response['data']).map(ReportCategoryOption.fromJson).toList(growable: false);
  }

  Future<ReportPage> getMyReports(int page) async {
    final response = await api.request(method: 'GET', path: '/reports?page=$page&per_page=20',
      bearerToken: await _token());
    final meta = response['meta'] as Map<String, dynamic>? ?? const {};
    return ReportPage(items: _list(response['data']).map(CampusReport.fromJson).toList(growable: false),
      currentPage: int.tryParse(meta['current_page'].toString()) ?? page,
      lastPage: int.tryParse(meta['last_page'].toString()) ?? page);
  }

  Future<CampusReport> getReport(String id) async {
    final response = await api.request(method: 'GET',
      path: '/reports/${Uri.encodeComponent(id)}', bearerToken: await _token());
    return CampusReport.fromJson(_object(response['data']));
  }

  Future<CampusReport> createReport({required String title, required String description,
    required int categoryId, required String location, Uint8List? photoBytes,
    String? fileName, String? contentType}) async {
    final response = await multipartApi.sendMultipart(MultipartUpload(
      path: '/reports', bearerToken: await _token(),
      fields: {'title': title.trim(), 'description': description.trim(),
        'report_category_id': categoryId.toString(), 'location_detail': location.trim()},
      bytes: photoBytes, fileName: fileName, contentType: contentType));
    return CampusReport.fromJson(_object(response['data']));
  }

  Future<BinaryApiResponse> getAttachment(String url) async {
    final uri = Uri.tryParse(url);
    if (uri == null || uri.hasScheme || uri.hasAuthority ||
        !uri.path.startsWith('/api/v1/reports/')) {
      throw const FormatException('Path foto laporan tidak valid.');
    }
    return binaryApi.getBytes(path: uri.path.replaceFirst('/api/v1/', '/'),
      bearerToken: await _token());
  }

  List<Map<String, dynamic>> _list(dynamic value) {
    if (value is! List) throw const FormatException('Daftar laporan tidak valid.');
    return value.whereType<Map<String, dynamic>>().toList(growable: false);
  }

  Map<String, dynamic> _object(dynamic value) {
    if (value is! Map<String, dynamic>) throw const FormatException('Data laporan tidak valid.');
    return value;
  }
}
