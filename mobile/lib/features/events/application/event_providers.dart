import 'dart:typed_data';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_providers.dart';
import '../../auth/application/auth_controller.dart';
import '../data/event_repository.dart';
import '../domain/event_models.dart';

final eventRepositoryProvider = Provider<EventRepository>(
  (ref) => EventRepository(
    demo: ref.watch(demoSessionProvider),
    api: ref.watch(jsonApiProvider),
    binaryApi: ref.watch(binaryApiProvider),
  ),
);

typedef EventListFilter = ({String? category, String? period, int page});
typedef EventMonthFilter = ({String month, String? category});

final campusEventMonthProvider = FutureProvider.autoDispose
    .family<List<CampusEvent>, EventMonthFilter>(
      (ref, filter) => ref
          .watch(eventRepositoryProvider)
          .getMonth(filter.month, filter.category),
    );

final eventCategoriesProvider = FutureProvider<List<String>>(
  (ref) => ref.watch(eventRepositoryProvider).getCategories(),
);
final campusEventsProvider =
    FutureProvider.family<CampusEventPage, EventListFilter>(
      (ref, filter) => ref
          .watch(eventRepositoryProvider)
          .getEvents(
            page: filter.page,
            category: filter.category,
            period: filter.period,
          ),
    );
final campusEventDetailProvider = FutureProvider.family<CampusEvent, String>(
  (ref, id) => ref.watch(eventRepositoryProvider).getEvent(id),
);
final campusEventPosterProvider = FutureProvider.family<Uint8List, String>(
  (ref, url) => ref.watch(eventRepositoryProvider).getPoster(url),
);
