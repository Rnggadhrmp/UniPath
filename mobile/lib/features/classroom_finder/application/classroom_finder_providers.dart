import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_providers.dart';
import '../../auth/application/auth_controller.dart';
import '../../navigation/application/navigation_providers.dart';
import '../data/classroom_availability_repository.dart';

final classroomAvailabilityRepositoryProvider =
    Provider<ClassroomAvailabilityRepository>(
      (ref) => ClassroomAvailabilityRepository(
        api: ref.watch(jsonApiProvider),
        tokenStorage: ref.watch(tokenStorageProvider),
      ),
    );

final classroomBuildingsProvider = navigationBuildingsProvider;
