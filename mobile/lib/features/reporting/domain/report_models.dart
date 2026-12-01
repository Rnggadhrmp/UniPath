class ReportCategoryOption {
  const ReportCategoryOption({required this.id, required this.name});
  final int id;
  final String name;
  factory ReportCategoryOption.fromJson(Map<String, dynamic> json) =>
      ReportCategoryOption(id: int.parse(json['id'].toString()), name: json['name'] as String);
}

class CampusReport {
  const CampusReport({required this.id, required this.title, required this.status,
    required this.createdAt, this.category, this.location, this.description,
    this.rejectionReason, this.resolutionNote, this.timeline = const [], this.attachments = const []});
  final String id;
  final String title;
  final String status;
  final DateTime createdAt;
  final String? category;
  final Map<String, dynamic>? location;
  final String? description;
  final String? rejectionReason;
  final String? resolutionNote;
  final List<ReportHistoryEntry> timeline;
  final List<ReportAttachmentInfo> attachments;

  factory CampusReport.fromJson(Map<String, dynamic> json) => CampusReport(
    id: json['id']?.toString() ?? '',
    title: json['title'] as String? ?? '',
    status: json['status'] as String? ?? '',
    createdAt: DateTime.tryParse(json['created_at']?.toString() ?? '') ??
        DateTime.fromMillisecondsSinceEpoch(0),
    category: json['category'] as String?,
    location: json['location'] is Map<String, dynamic> ? json['location'] as Map<String, dynamic> : null,
    description: json['description'] as String?,
    rejectionReason: json['rejection_reason'] as String?,
    resolutionNote: json['resolution_note'] as String?,
    timeline: (json['timeline'] as List? ?? const []).whereType<Map<String, dynamic>>()
        .map(ReportHistoryEntry.fromJson).toList(growable: false),
    attachments: (json['attachments'] as List? ?? const []).whereType<Map<String, dynamic>>()
        .map(ReportAttachmentInfo.fromJson).toList(growable: false),
  );
}

class ReportHistoryEntry {
  const ReportHistoryEntry({required this.status, required this.at, this.note});
  final String status;
  final DateTime at;
  final String? note;
  factory ReportHistoryEntry.fromJson(Map<String, dynamic> json) => ReportHistoryEntry(
    status: json['status'] as String? ?? '',
    at: DateTime.tryParse(json['at']?.toString() ?? '') ?? DateTime.fromMillisecondsSinceEpoch(0),
    note: json['note'] as String?,
  );
}

class ReportAttachmentInfo {
  const ReportAttachmentInfo({required this.id, required this.url});
  final int id;
  final String url;
  factory ReportAttachmentInfo.fromJson(Map<String, dynamic> json) =>
      ReportAttachmentInfo(id: int.parse(json['id'].toString()), url: json['url'] as String? ?? '');
}

String reportStatusLabel(String status) => switch (status) {
  'pending_verification' => 'Diajukan',
  'verified' => 'Ditinjau',
  'in_repair' => 'Diproses',
  'completed' => 'Selesai',
  'rejected' => 'Ditolak',
  _ => 'Status belum dikenal',
};

String reportLocationLabel(Map<String, dynamic>? location) {
  if (location == null) return 'Lokasi belum dirinci';
  final parts = [location['building'], location['floor'], location['room'], location['detail']]
      .whereType<String>().where((value) => value.trim().isNotEmpty).toList();
  return parts.isEmpty ? 'Lokasi belum dirinci' : parts.join(' · ');
}
