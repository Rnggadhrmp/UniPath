class LostFoundCategory {
  const LostFoundCategory({required this.key, required this.label});

  final String key;
  final String label;
}

class LostFoundItem {
  const LostFoundItem({
    required this.id,
    required this.type,
    required this.typeLabel,
    required this.category,
    required this.categoryLabel,
    required this.title,
    required this.location,
    required this.incidentDate,
    required this.createdAt,
    this.description,
    this.status,
    this.statusLabel,
    this.photoUrl,
    this.images = const [],
    this.photoStatus,
    this.traits = const {},
    this.rejectionReason,
    this.resolutionNote,
    this.hasApprovedClaim,
    this.timeline = const [],
  });

  final String id, type, typeLabel, category, categoryLabel, title, location;
  final String? photoStatus;
  final List<String> images;
  final Map<String, String> traits;
  final String? description, status, statusLabel, photoUrl;
  final String? rejectionReason, resolutionNote;
  final DateTime? incidentDate, createdAt;
  final bool? hasApprovedClaim;
  final List<LostFoundTimelineEntry> timeline;

  factory LostFoundItem.fromJson(Map<String, dynamic> json) => LostFoundItem(
    id: _required(json, 'id'),
    type: _required(json, 'type'),
    typeLabel: _required(json, 'type_label'),
    category: _required(json, 'category'),
    categoryLabel: _required(json, 'category_label'),
    title: _required(json, 'title'),
    location: _required(json, 'location'),
    incidentDate: _date(json['incident_date']),
    createdAt: _date(json['created_at']),
    description: _optional(json['description']),
    status: _optional(json['status']),
    statusLabel: _optional(json['status_label']),
    photoStatus: _optional(json['photo_status']),
    photoUrl: _optional(json['photo_url']),
    images: (json['images'] as List? ?? [])
        .whereType<String>()
        .where((v) => RegExp(r'^[0-9A-Fa-f-]{36}$').hasMatch(v))
        .take(3)
        .toList(),
    traits: json['characteristics'] is Map
        ? Map<String, String>.from(json['characteristics'] as Map)
        : const {},
    rejectionReason: _optional(json['rejection_reason']),
    resolutionNote: _optional(json['resolution_note']),
    hasApprovedClaim: json['has_approved_claim'] as bool?,
    timeline: _timeline(json['timeline']),
  );
}

class LostFoundClaim {
  const LostFoundClaim({
    required this.id,
    required this.status,
    required this.statusLabel,
    required this.createdAt,
    this.item,
    this.reviewedAt,
    this.evidenceDescription,
    this.evidenceUrl,
    this.rejectionReason,
    this.timeline = const [],
  });

  final String id, status, statusLabel;
  final LostFoundItem? item;
  final DateTime? createdAt, reviewedAt;
  final String? evidenceDescription, evidenceUrl, rejectionReason;
  final List<LostFoundTimelineEntry> timeline;

  factory LostFoundClaim.fromJson(Map<String, dynamic> json) => LostFoundClaim(
    id: _required(json, 'id'),
    status: _required(json, 'status'),
    statusLabel: _required(json, 'status_label'),
    createdAt: _date(json['created_at']),
    reviewedAt: _date(json['reviewed_at']),
    item: json['item'] is Map<String, dynamic>
        ? LostFoundItem.fromJson(json['item'] as Map<String, dynamic>)
        : null,
    evidenceDescription: _optional(json['evidence_description']),
    evidenceUrl: _optional(json['evidence_url']),
    rejectionReason: _optional(json['rejection_reason']),
    timeline: _timeline(json['timeline']),
  );
}

class LostFoundTimelineEntry {
  const LostFoundTimelineEntry({
    required this.status,
    required this.statusLabel,
    required this.at,
  });

  final String status, statusLabel;
  final DateTime? at;

  factory LostFoundTimelineEntry.fromJson(Map<String, dynamic> json) =>
      LostFoundTimelineEntry(
        status: _required(json, 'status'),
        statusLabel: _optional(json['status_label']) ?? 'Status diperbarui',
        at: _date(json['at']),
      );
}

class LostFoundPage<T> {
  const LostFoundPage({
    required this.items,
    required this.currentPage,
    required this.lastPage,
    required this.total,
  });

  final List<T> items;
  final int currentPage, lastPage, total;
}

String _required(Map<String, dynamic> json, String key) {
  final value = json[key];
  if (value is! String || value.isEmpty) {
    throw FormatException('Data barang tidak memuat $key.');
  }
  return value;
}

String? _optional(dynamic value) =>
    value is String && value.isNotEmpty ? value : null;

DateTime? _date(dynamic value) {
  if (value is! String || value.isEmpty) return null;
  if (!value.contains('T') && !value.contains(' ')) {
    return DateTime.tryParse('${value}T00:00:00');
  }
  final normalized = value.replaceFirst(' ', 'T');
  final hasZone = RegExp(r'(Z|[+-]\d{2}:?\d{2})$').hasMatch(normalized);
  return DateTime.tryParse(hasZone ? normalized : '${normalized}Z');
}

List<LostFoundTimelineEntry> _timeline(dynamic value) => value is List
    ? value
          .whereType<Map<String, dynamic>>()
          .map(LostFoundTimelineEntry.fromJson)
          .toList(growable: false)
    : const [];
