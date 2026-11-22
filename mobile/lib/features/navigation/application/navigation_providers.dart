import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_providers.dart';
import '../data/navigation_repository.dart';
import '../domain/navigation_models.dart';

final navigationRepositoryProvider = Provider<NavigationRepository>((ref) {
  return NavigationRepository(
    api: ref.watch(jsonApiProvider),
    binaryApi: ref.watch(binaryApiProvider),
  );
});

final navigationBuildingsProvider = FutureProvider<List<NavigationBuilding>>(
  (ref) => ref.watch(navigationRepositoryProvider).getBuildings(),
);

final locationSearchProvider =
    FutureProvider.family<List<LocationSearchResult>, String>(
      (ref, query) =>
          ref.watch(navigationRepositoryProvider).searchLocations(query),
    );

final buildingDetailProvider =
    FutureProvider.family<NavigationBuilding, String>(
      (ref, buildingId) =>
          ref.watch(navigationRepositoryProvider).getBuilding(buildingId),
    );

final navigationGraphProvider = FutureProvider.family<NavigationGraph, String>(
  (ref, buildingId) =>
      ref.watch(navigationRepositoryProvider).getGraph(buildingId),
);

final floorplanProvider =
    FutureProvider.family<FloorplanAsset, NavigationFloor>(
      (ref, floor) =>
          ref.watch(navigationRepositoryProvider).getFloorplan(floor),
    );
