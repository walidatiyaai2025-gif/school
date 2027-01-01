import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/data/daily_facts.dart';
import 'package:school_pdf/data/models.dart';
import 'package:school_pdf/services/notifications_service.dart';
import 'package:timezone/data/latest.dart' as tzdata;
import 'package:timezone/timezone.dart' as tz;

void main() {
  tzdata.initializeTimeZones();
  final zone = tz.getLocation('America/New_York');
  final facts = List.generate(
    8,
    (i) => DailyFact(
      id: i + 1,
      date: factDate(DateTime(2027, 3, 12 + i)),
      question: '🌍' * 130,
      teaser: 'Hint',
      sourceUrl: 'https://science.nasa.gov/',
    ),
  );
  test(
    '7 local calendar days across summer time, skip past slots and handle missing days',
    () {
      final slots = dailyFactSchedule(
        facts,
        tz.TZDateTime(zone, 2027, 3, 12, 10),
        '09:00',
      );
      expect(slots.map((s) => s.id), [
        9301,
        9302,
        9303,
        9304,
        9305,
        9306,
        9307,
      ]);
      expect(slots.first.payload, 'fact:2027-03-13');
      expect(slots.last.payload, 'fact:2027-03-19');
      expect(slots.every((s) => s.at.hour == 9 && s.at.minute == 0), isTrue);
      expect(slots.first.question.runes.length, 120);
      expect(slots.first.question.endsWith('…'), isTrue);
      final partial = dailyFactSchedule(
        [facts.first, facts[3]],
        tz.TZDateTime(zone, 2027, 3, 12, 8),
        '09:00',
      );
      expect(partial.map((x) => x.id), [9301, 9304]);
      expect(partial.first.payload, 'fact:2027-03-12');
      expect(
        dailyFactSchedule(facts, tz.TZDateTime.now(zone), '24:00'),
        isEmpty,
      );
    },
  );
  test(
    'legacy settings opt out by default and invalid times never break the picker',
    () {
      final settings = StudentSettings.fromJson({
        'factNotificationTime': 'bad',
      });
      expect(settings.factNotifications, isFalse);
      expect(settings.factNotificationTime, '09:00');
      settings
        ..factNotifications = true
        ..factNotificationTime = '18:45';
      final restored = StudentSettings.fromJson(settings.toJson());
      expect(restored.factNotifications, isTrue);
      expect(restored.factNotificationTime, '18:45');
    },
  );
}
