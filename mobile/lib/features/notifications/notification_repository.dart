import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/network/api_exception.dart';
import '../../core/network/api_providers.dart';
import '../../core/network/json_api.dart';
import '../../core/storage/token_storage.dart';
import '../auth/application/auth_controller.dart';

class CampusNotification {
  CampusNotification(Map<String, dynamic> row)
    : id = row['id'].toString(),
      type = row['resource_type'] as String,
      resource = row['resource_id'] as String,
      title = row['title'] as String,
      message = row['message'] as String,
      timestamp = parseNotificationTimestamp(row['created_at']),
      read = row['read_at'] != null;

  final String id, type, resource, title, message;
  final DateTime timestamp;
  final bool read;
}

DateTime parseNotificationTimestamp(Object? value) {
  if (value is! String || value.trim().isEmpty) {
    throw const FormatException('Waktu notifikasi tidak tersedia.');
  }

  final normalized = value.trim().replaceFirst(' ', 'T');
  final hasTimezone = RegExp(
    r'(?:Z|[+-]\d{2}:?\d{2})$',
    caseSensitive: false,
  ).hasMatch(normalized);
  return DateTime.parse(hasTimezone ? normalized : '${normalized}Z').toUtc();
}

DateTime notificationTimeInJakarta(DateTime instant) =>
    instant.toUtc().add(const Duration(hours: 7));

class NotificationRepository {
  NotificationRepository(this.api, this.tokens);
  final JsonApi api;
  final TokenStorage tokens;

  Future<Map<String, dynamic>> _request(
    String path, [
    String method = 'GET',
  ]) async {
    final token = await tokens.readToken();
    if (token == null || token.isEmpty) {
      throw const ApiException(failure: ApiFailure.unauthenticated);
    }
    return api.request(
      method: method,
      path: '/notifications$path',
      bearerToken: token,
    );
  }

  Future<({List<CampusNotification> items, String? next})> page(
    String? cursor,
  ) async {
    final response = await _request(
      cursor == null ? '' : '?cursor=${Uri.encodeQueryComponent(cursor)}',
    );
    return (
      items: (response['data'] as List)
          .cast<Map<String, dynamic>>()
          .map(CampusNotification.new)
          .toList(),
      next: response['meta']['next_cursor'] as String?,
    );
  }

  Future<int> unread() async =>
      (await _request('/unread-count'))['data']['unread_count'] as int;
  Future<void> read(String? id) async {
    await _request(id == null ? '/read-all' : '/$id/read', 'PATCH');
  }
}

final notificationRepositoryProvider = Provider((ref) {
  ref.watch(authControllerProvider.select((state) => state.user?.id));
  return NotificationRepository(
    ref.watch(jsonApiProvider),
    ref.watch(tokenStorageProvider),
  );
});
final unreadNotificationsProvider = FutureProvider.autoDispose(
  (ref) => ref.watch(notificationRepositoryProvider).unread(),
);
final notificationPageProvider = FutureProvider.autoDispose.family(
  (ref, String? cursor) =>
      ref.watch(notificationRepositoryProvider).page(cursor),
);
