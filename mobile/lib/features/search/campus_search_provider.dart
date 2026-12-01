import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../events/application/event_providers.dart';
import '../navigation/application/navigation_providers.dart';
import '../navigation/domain/navigation_models.dart';

enum CampusSearchKind {
  building('Gedung'),
  room('Ruangan'),
  event('Kegiatan');

  const CampusSearchKind(this.label);
  final String label;
}

typedef CampusSearchQuery = ({String term, CampusSearchKind kind, int page});

class CampusSearchItem {
  const CampusSearchItem({
    required this.kind,
    required this.id,
    required this.title,
    required this.subtitle,
    this.buildingId,
    this.destinationNodeId,
  });

  factory CampusSearchItem.location(LocationSearchResult result) {
    return CampusSearchItem(
      kind: result.type == 'room'
          ? CampusSearchKind.room
          : CampusSearchKind.building,
      id: result.id,
      title: result.name,
      subtitle: [
        result.code,
        result.buildingName,
        result.floorLabel,
      ].whereType<String>().where((part) => part.trim().isNotEmpty).join(' · '),
      buildingId: result.buildingId,
      destinationNodeId: result.destinationNodeId,
    );
  }

  final CampusSearchKind kind;
  final String id, title, subtitle;
  final String? buildingId, destinationNodeId;
}

typedef CampusSearchPage = ({
  List<CampusSearchItem> items,
  int lastPage,
  bool atLimit,
});
const locationSearchLimit = 20;

final campusSearchProvider = FutureProvider.autoDispose
    .family<CampusSearchPage, CampusSearchQuery>((ref, query) async {
      if (query.kind == CampusSearchKind.event) {
        final page = await ref
            .watch(eventRepositoryProvider)
            .getEvents(page: query.page, keyword: query.term, perPage: 15);
        return (
          items: page.items
              .map(
                (event) => CampusSearchItem(
                  kind: CampusSearchKind.event,
                  id: event.id,
                  title: event.title,
                  subtitle: '${event.category} · ${event.organizer}',
                ),
              )
              .toList(growable: false),
          lastPage: page.lastPage,
          atLimit: false,
        );
      }
      final locations = await ref
          .watch(navigationRepositoryProvider)
          .searchLocations(
            query.term,
            type: query.kind.name,
            limit: locationSearchLimit,
          );
      return (
        items: locations
            .where((location) => location.type == query.kind.name)
            .map(CampusSearchItem.location)
            .toList(growable: false),
        lastPage: 1,
        atLimit: locations.length == locationSearchLimit,
      );
    });
