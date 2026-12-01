import '../../../core/network/api_exception.dart';
import '../../../core/network/json_api.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/availability_models.dart';

class ClassroomAvailabilityRepository {
  const ClassroomAvailabilityRepository({
    required this.api,
    required this.tokenStorage,
  });

  final JsonApi api;
  final TokenStorage tokenStorage;

  Future<AvailabilityResult> search(ClassroomSearch search) async {
    final token = await tokenStorage.readToken();
    if (token == null || token.isEmpty) {
      throw const ApiException(failure: ApiFailure.unauthenticated);
    }

    final parameters = <String, String>{
      'date': search.dateQuery,
      'start_time': search.startTime,
      'end_time': search.endTime,
      'timezone': 'Asia/Jakarta',
    };
    if (search.buildingId != null) {
      parameters['building_id'] = search.buildingId!;
    }
    if (search.minCapacity != null) {
      parameters['min_capacity'] = search.minCapacity!.toString();
    }

    final response = await api.request(
      method: 'GET',
      path: '/rooms/availability?${Uri(queryParameters: parameters).query}',
      bearerToken: token,
    );
    return AvailabilityResult.fromJson(response);
  }
}
