import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/notifications/notification_repository.dart';

void main() {
  group('parseNotificationTimestamp', () {
    test('accepts explicit UTC and converts the WIB date boundary', () {
      final timestamp = parseNotificationTimestamp('2026-12-02T18:30:00Z');

      expect(timestamp, DateTime.utc(2026, 12, 2, 18, 30));
      expect(
        notificationTimeInJakarta(timestamp),
        DateTime.utc(2026, 12, 3, 1, 30),
      );
    });

    test('accepts an explicit offset and normalizes to UTC', () {
      expect(
        parseNotificationTimestamp('2026-12-03T01:30:00+07:00'),
        DateTime.utc(2026, 12, 2, 18, 30),
      );
    });

    test('parses timestamps across notification types', () {
      for (final type in ['report', 'reservation', 'lost_found_claim']) {
        final notification = CampusNotification({
          'id': '1',
          'resource_type': type,
          'resource_id': 'resource-1',
          'title': 'Pembaruan',
          'message': 'Buka detail untuk melihat pembaruan.',
          'created_at': '2026-12-02T18:30:00Z',
          'read_at': null,
        });

        expect(notification.type, type);
        expect(notification.timestamp, DateTime.utc(2026, 12, 2, 18, 30));
      }
    });

    test('treats a legacy timezone-free API value as UTC', () {
      expect(
        parseNotificationTimestamp('2026-12-02 18:30:00'),
        DateTime.utc(2026, 12, 2, 18, 30),
      );
    });

    test('rejects missing and malformed values', () {
      expect(() => parseNotificationTimestamp(null), throwsFormatException);
      expect(
        () => parseNotificationTimestamp('not-a-date'),
        throwsFormatException,
      );
    });
  });
}
