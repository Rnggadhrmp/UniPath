DateTime jakartaCalendarDay(DateTime instant) {
  final wib = instant.toUtc().add(const Duration(hours: 7));
  return DateTime.utc(wib.year, wib.month, wib.day);
}

String eventMonthKey(DateTime day) =>
    '${day.year.toString().padLeft(4, '0')}-${day.month.toString().padLeft(2, '0')}';

bool overlapsJakartaDay(DateTime startsAt, DateTime endsAt, DateTime day) {
  final midnight = DateTime.utc(day.year, day.month, day.day, -7);
  final nextMidnight = midnight.add(const Duration(days: 1));
  return endsAt.isAfter(startsAt) &&
      startsAt.isBefore(nextMidnight) &&
      endsAt.isAfter(midnight);
}
