class ClassroomSearch {
  const ClassroomSearch({
    required this.date,
    required this.startTime,
    required this.endTime,
    this.buildingId,
    this.minCapacity,
  });

  final DateTime date;
  final String startTime;
  final String endTime;
  final String? buildingId;
  final int? minCapacity;

  String get dateQuery =>
      '${date.year.toString().padLeft(4, '0')}-'
      '${date.month.toString().padLeft(2, '0')}-'
      '${date.day.toString().padLeft(2, '0')}';
}

class AvailabilityCoverage {
  const AvailabilityCoverage({
    required this.eligible,
    required this.withSchedule,
    required this.completenessVerified,
  });

  final int eligible;
  final int withSchedule;
  final bool completenessVerified;

  factory AvailabilityCoverage.fromJson(Map<String, dynamic> json) =>
      AvailabilityCoverage(
        eligible: _intValue(json['eligible']),
        withSchedule: _intValue(json['with_schedule']),
        completenessVerified: json['completeness_verified'] == true,
      );
}

class AvailableClassroom {
  const AvailableClassroom({
    required this.id,
    required this.name,
    required this.building,
    required this.floor,
    required this.status,
    this.code,
  });

  final String id;
  final String name;
  final String building;
  final String floor;
  final String status;
  final String? code;

  factory AvailableClassroom.fromJson(Map<String, dynamic> json) =>
      AvailableClassroom(
        id: _requiredString(json['id'], 'id'),
        name: _requiredString(json['name'], 'name'),
        code: _optionalString(json['code']),
        building: _requiredString(json['building'], 'building'),
        floor: _requiredString(json['floor'], 'floor'),
        status: _requiredString(json['status'], 'status'),
      );
}

class AvailabilityResult {
  const AvailabilityResult({
    required this.items,
    required this.message,
    required this.timezone,
    required this.coverage,
  });

  final List<AvailableClassroom> items;
  final String message;
  final String timezone;
  final AvailabilityCoverage coverage;

  factory AvailabilityResult.fromJson(Map<String, dynamic> json) {
    final rawCoverage = json['coverage'];
    final rawItems = json['data'];
    if (rawCoverage is! Map<String, dynamic> || rawItems is! List) {
      throw const FormatException('Respons pencarian ruang tidak lengkap.');
    }

    return AvailabilityResult(
      items: rawItems
          .map((item) {
            if (item is! Map<String, dynamic>) {
              throw const FormatException('Data ruang tidak valid.');
            }
            return AvailableClassroom.fromJson(item);
          })
          .toList(growable: false),
      message: _requiredString(json['message'], 'message'),
      timezone: _requiredString(json['timezone'], 'timezone'),
      coverage: AvailabilityCoverage.fromJson(rawCoverage),
    );
  }
}

int _intValue(dynamic value) =>
    value is int ? value : int.tryParse(value?.toString() ?? '') ?? 0;

String _requiredString(dynamic value, String field) {
  if (value is String && value.isNotEmpty) return value;
  if (value is int) return value.toString();
  throw FormatException('Field $field pada respons ruang tidak valid.');
}

String? _optionalString(dynamic value) =>
    value is String && value.isNotEmpty ? value : null;
