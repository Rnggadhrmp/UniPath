class CampusEvent {
  const CampusEvent({
    required this.id,
    required this.title,
    required this.category,
    required this.organizer,
    required this.startsAt,
    required this.endsAt,
    required this.startsAtWib,
    required this.endsAtWib,
    required this.location,
    required this.posterUrl,
    required this.informationUrl,
    this.registration,
    this.description,
    this.building,
  });

  final String id;
  final String title;
  final String category;
  final String organizer;
  final DateTime startsAt;
  final DateTime endsAt;
  final String startsAtWib;
  final String endsAtWib;
  final String location;
  final String? posterUrl;
  final String? informationUrl;
  final Map<String, dynamic>? registration;
  final String? description;
  final EventBuilding? building;

  factory CampusEvent.fromJson(Map<String, dynamic> json) => CampusEvent(
    id: _requiredString(json, 'id'),
    title: _requiredString(json, 'title'),
    category: _requiredString(json, 'category'),
    organizer: _requiredString(json, 'organizer'),
    startsAt: DateTime.parse(_requiredString(json, 'starts_at')),
    endsAt: DateTime.parse(_requiredString(json, 'ends_at')),
    startsAtWib: _requiredString(json, 'starts_at_wib'),
    endsAtWib: _requiredString(json, 'ends_at_wib'),
    location: _requiredString(json, 'location'),
    posterUrl: _optionalString(json['poster_url']),
    informationUrl: _optionalString(json['information_url']),
    registration: json['registration'] as Map<String, dynamic>?,
    description: _optionalString(json['description']),
    building: json['building'] is Map<String, dynamic>
        ? EventBuilding.fromJson(json['building'] as Map<String, dynamic>)
        : null,
  );
}

class EventBuilding {
  const EventBuilding({
    required this.name,
    required this.navigationAvailable,
    this.id,
  });
  final String name;
  final bool navigationAvailable;
  final String? id;

  factory EventBuilding.fromJson(Map<String, dynamic> json) => EventBuilding(
    name: _requiredString(json, 'name'),
    navigationAvailable: json['navigation_available'] == true,
    id: _optionalString(json['id']),
  );
}

class CampusEventPage {
  const CampusEventPage({
    required this.items,
    required this.currentPage,
    required this.lastPage,
    required this.publishedTotal,
  });
  final List<CampusEvent> items;
  final int currentPage;
  final int lastPage;
  final int publishedTotal;
}

String _requiredString(Map<String, dynamic> json, String key) {
  final value = json[key];
  if (value is String && value.isNotEmpty) return value;
  throw FormatException('Field kegiatan "$key" tidak valid.');
}

String? _optionalString(dynamic value) =>
    value is String && value.isNotEmpty ? value : null;
