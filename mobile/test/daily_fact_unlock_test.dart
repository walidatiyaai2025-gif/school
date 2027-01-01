import 'dart:async';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/data/daily_facts.dart';
import 'package:school_pdf/data/models.dart';
import 'package:school_pdf/services/notifications_service.dart';
import 'package:school_pdf/services/daily_fact_service.dart';

class _Notifications extends NotificationService {
  String? scheduled;
  int cancellations = 0;
  @override
  Future<void> cancelDailyFacts() async {
    cancellations++;
    scheduled = null;
  }

  @override
  Future<void> scheduleDailyFacts({
    required List<DailyFact> facts,
    required String time,
    required bool english,
  }) async {
    scheduled = time;
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  setUp(() => SharedPreferences.setMockInitialValues({}));
  const today = DailyFact(
    id: 7,
    date: '2027-01-01',
    question: 'Why?',
    teaser: 'Hint',
    body: 'Answer',
    deeper: 'More',
    sourceUrl: 'https://science.nasa.gov/',
  );
  const tomorrow = DailyFact(
    id: 8,
    date: '2027-01-02',
    question: 'How?',
    teaser: 'Hint',
    sourceUrl: 'https://science.nasa.gov/',
  );
  const feed = DailyFactFeed(enabled: true, today: today, upcoming: [tomorrow]);
  test(
    'age policy gives free access, earned and seen state survive reload, reset erases both',
    () async {
      final settings = StudentSettings();
      final n = _Notifications();
      DailyFactService make() => DailyFactService(
        n,
        fetch: (_) async => feed,
        clock: () => DateTime(2027),
      );
      final service = make();
      await service.refresh(settings, 'en');
      for (final age in ['child', 'teen', 'unknown', '']) {
        expect(service.unlocked(7, age), isTrue);
      }
      expect(service.unlocked(7, 'adult'), isFalse);
      expect(service.unlocked(7, 'confirmed16'), isFalse);
      await service.markSeen(today.date);
      await service.earned(7);
      final next = make();
      await next.refresh(settings, 'en');
      expect(next.unlocked(7, 'adult'), isTrue);
      expect(next.unlocked(8, 'adult'), isFalse);
      expect(next.hasSeen(today.date), isTrue);
      await next.reset();
      expect(next.unlocked(7, 'adult'), isFalse);
      expect(next.today, isNull);
      expect(
        (await SharedPreferences.getInstance()).getKeys().where(
          (k) => k.startsWith('daily_fact'),
        ),
        isEmpty,
      );
    },
  );
  test(
    'six-hour cache, offline rollover, opt-out, locale reload and kill switch',
    () async {
      final settings = StudentSettings()..factNotifications = true;
      final n = _Notifications()..permissionGranted = true;
      var now = DateTime(2027);
      var result = feed;
      var calls = 0;
      final service = DailyFactService(
        n,
        clock: () => now,
        fetch: (_) async {
          calls++;
          return result;
        },
      );
      await service.refresh(settings, 'en');
      expect(n.scheduled, '09:00');
      now = now.add(const Duration(hours: 5));
      settings.factNotificationTime = '14:20';
      await service.refresh(settings, 'en');
      expect(calls, 1);
      expect(n.scheduled, '14:20');
      settings.factNotifications = false;
      await service.refresh(settings, 'ar');
      expect(n.scheduled, isNull);
      expect(calls, 2);
      result = DailyFactFeed.empty;
      now = DateTime(2027, 1, 2);
      await service.refresh(settings, 'ar');
      expect(service.today?.id, 8);
      expect(service.archive.single.id, 7);
      result = const DailyFactFeed();
      await service.refresh(settings, 'ar');
      expect(service.today, isNull);
      expect(service.archive, isEmpty);
      expect(n.scheduled, isNull);
      expect(n.cancellations, greaterThan(0));
    },
  );
  test('a late network response cannot resurrect a disabled feed', () async {
    final old = Completer<DailyFactFeed>();
    final started = Completer<void>();
    final service = DailyFactService(
      _Notifications(),
      fetch: (code) async {
        if (code == 'en') {
          started.complete();
          return old.future;
        }
        return const DailyFactFeed();
      },
    );
    final pending = service.refresh(StudentSettings(), 'en');
    await started.future;
    await service.refresh(StudentSettings(), 'ar');
    old.complete(feed);
    await pending;
    expect(service.enabled, isFalse);
  });
}
