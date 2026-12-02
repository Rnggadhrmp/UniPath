import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_providers.dart';
import '../../../core/network/binary_api.dart';
import '../../auth/application/auth_controller.dart';
import '../data/lost_found_repository.dart';
import '../domain/lost_found_models.dart';

final lostFoundRepositoryProvider = Provider<LostFoundRepository>((ref) {
  ref.watch(authControllerProvider.select((state) => state.user?.id));
  return LostFoundRepository(
    api: ref.watch(jsonApiProvider),
    multipartApi: ref.watch(apiClientProvider),
    binaryApi: ref.watch(binaryApiProvider),
    tokenStorage: ref.watch(tokenStorageProvider),
  );
});

final lostFoundCategoriesProvider = FutureProvider.autoDispose(
  (ref) => ref.watch(lostFoundRepositoryProvider).getCategories(),
);

typedef LostFoundBrowseFilter = ({
  int page,
  String? type,
  String? category,
  String? query,
});

final lostFoundBrowseProvider = FutureProvider.autoDispose
    .family<LostFoundPage<LostFoundItem>, LostFoundBrowseFilter>(
      (ref, filter) => ref
          .watch(lostFoundRepositoryProvider)
          .browse(
            page: filter.page,
            type: filter.type,
            category: filter.category,
            query: filter.query,
          ),
    );

final publicLostFoundItemProvider = FutureProvider.autoDispose
    .family<LostFoundItem, String>(
      (ref, id) => ref.watch(lostFoundRepositoryProvider).publicItem(id),
    );

final myLostFoundItemsProvider = FutureProvider.autoDispose
    .family<LostFoundPage<LostFoundItem>, int>(
      (ref, page) => ref.watch(lostFoundRepositoryProvider).myItems(page),
    );

final myLostFoundItemProvider = FutureProvider.autoDispose
    .family<LostFoundItem, String>(
      (ref, id) => ref.watch(lostFoundRepositoryProvider).myItem(id),
    );

final myLostFoundClaimsProvider = FutureProvider.autoDispose
    .family<LostFoundPage<LostFoundClaim>, int>(
      (ref, page) => ref.watch(lostFoundRepositoryProvider).myClaims(page),
    );

final myLostFoundClaimProvider = FutureProvider.autoDispose
    .family<LostFoundClaim, String>(
      (ref, id) => ref.watch(lostFoundRepositoryProvider).myClaim(id),
    );

final myLostFoundItemPhotoProvider = FutureProvider.autoDispose
    .family<BinaryApiResponse, String>(
      (ref, id) => ref.watch(lostFoundRepositoryProvider).myItemPhoto(id),
    );

final myLostFoundClaimEvidenceProvider = FutureProvider.autoDispose
    .family<BinaryApiResponse, String>(
      (ref, id) => ref.watch(lostFoundRepositoryProvider).myClaimEvidence(id),
    );
