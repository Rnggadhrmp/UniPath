import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/binary_api.dart';
import '../../../core/network/api_providers.dart';
import '../../auth/application/auth_controller.dart';
import '../data/report_repository.dart';
import '../domain/report_models.dart';

final reportRepositoryProvider = Provider<ReportRepository>((ref) {
  ref.watch(authControllerProvider.select((state) => state.user));
  return ReportRepository(
    api: ref.watch(jsonApiProvider),
    multipartApi: ref.watch(apiClientProvider),
    binaryApi: ref.watch(binaryApiProvider),
    tokenStorage: ref.watch(tokenStorageProvider),
  );
});

final reportCategoriesProvider = FutureProvider<List<ReportCategoryOption>>(
  (ref) => ref.watch(reportRepositoryProvider).getCategories(),
);
final myReportsProvider = FutureProvider.autoDispose.family<ReportPage, int>(
  (ref, page) => ref.watch(reportRepositoryProvider).getMyReports(page),
);
final reportDetailProvider = FutureProvider.autoDispose
    .family<CampusReport, String>(
      (ref, id) => ref.watch(reportRepositoryProvider).getReport(id),
    );
final reportAttachmentProvider = FutureProvider.autoDispose
    .family<BinaryApiResponse, String>(
      (ref, url) => ref.watch(reportRepositoryProvider).getAttachment(url),
    );
