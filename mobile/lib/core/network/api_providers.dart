import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../config/api_config.dart';
import 'api_client.dart';
import 'binary_api.dart';
import 'json_api.dart';

final apiConfigProvider = Provider<ApiConfig>(
  (ref) => ApiConfig.fromEnvironment(),
);

// Satu penangan per ProviderScope tanpa menyimpan token.
class SessionEvents {
  Future<void> Function(String)? handler;
  Future<void> unauthorized(String token) async => handler?.call(token);
}

final sessionEventsProvider = Provider((ref) => SessionEvents());

final apiClientProvider = Provider<ApiClient>((ref) {
  final client = ApiClient(
    config: ref.watch(apiConfigProvider),
    onUnauthorized: ref.watch(sessionEventsProvider).unauthorized,
  );
  ref.onDispose(client.close);
  return client;
});

final jsonApiProvider = Provider<JsonApi>(
  (ref) => ref.watch(apiClientProvider),
);

final binaryApiProvider = Provider<BinaryApi>(
  (ref) => ref.watch(apiClientProvider),
);
