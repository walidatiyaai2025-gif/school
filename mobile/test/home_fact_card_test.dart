import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/core/brand.dart';
import 'package:school_pdf/core/language_catalog.dart';
import 'package:school_pdf/core/strings.dart';
import 'package:school_pdf/data/app_store.dart';
import 'package:school_pdf/data/daily_facts.dart';
import 'package:school_pdf/main.dart';
import 'package:school_pdf/screens/daily_fact_screen.dart';
import 'package:school_pdf/screens/home_screen.dart';
import 'package:school_pdf/services/daily_fact_service.dart';
import 'package:school_pdf/services/fact_reward.dart';
import 'package:school_pdf/services/notifications_service.dart';
import 'package:school_pdf/services/pdf_service.dart';

class _Ad implements FactReward {
  _Ad(this.result);
  final FactAdResult result;
  int shows = 0;
  @override
  void dispose() {}
  @override
  Future<FactAdResult> show({
    required VoidCallback onEarned,
    required bool Function() eligible,
    required ValueChanged<bool> visibility,
  }) async {
    expect(eligible(), isTrue);
    shows++;
    visibility(true);
    if (result == FactAdResult.earned) onEarned();
    visibility(false);
    return result;
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  setUpAll(LanguageCatalog.load);
  late AppStore store;
  late DailyFactService service;
  late NotificationService notifications;
  const fact = DailyFact(
    id: 7,
    date: '2027-01-02',
    question: 'Why do we see the same face of the Moon?',
    teaser: 'Hint',
    body: 'A complete answer',
    deeper: 'Additional details',
    category: 'science',
    sourceUrl: 'https://science.nasa.gov/moon/facts/',
    linkUrl: 'https://science.nasa.gov/moon/',
    linkText: 'Explore the Moon',
  );
  const past = DailyFact(
    id: 6,
    date: '2027-01-01',
    question: 'Old question',
    teaser: 'Old hint',
    body: 'Old answer',
    deeper: 'Old details',
    sourceUrl: 'https://science.nasa.gov/',
  );
  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    store = await AppStore.load();
    store.settings
      ..ageGroup = 'adult'
      ..age16Confirmed = true
      ..languageCode = 'en'
      ..name = 'Demo'
      ..schoolClass = 'Year 7'
      ..introDone = true;
    S.activeLanguageCode = 'en';
    notifications = NotificationService();
    service = DailyFactService(
      notifications,
      clock: () => DateTime(2027, 1, 2),
      fetch: (_) async =>
          const DailyFactFeed(enabled: true, today: fact, archive: [past]),
    );
    await service.refresh(store.settings, 'en');
  });

  testWidgets(
    '360x640 home fits the card above recent files and opens the answer',
    (tester) async {
      tester.view.physicalSize = const Size(360, 640);
      tester.view.devicePixelRatio = 1;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });
      await tester.pumpWidget(
        MaterialApp(
          theme: Brand.theme,
          home: Builder(
            builder: (context) => Scaffold(
              body: HomeScreen(
                store: store,
                scanner: ScanEngine(),
                notifications: notifications,
                onGoFiles: () {},
                facts: service,
                onOpenFact: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => DailyFactScreen(
                      service: service,
                      settings: store.settings,
                    ),
                  ),
                ),
              ),
              bottomNavigationBar: const SizedBox(height: 160),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();
      final card = find.byKey(const Key('home-daily-fact'));
      expect(find.text(fact.question), findsOneWidget);
      expect(tester.getSize(card).height, lessThan(120));
      expect(
        tester.getBottomLeft(card).dy,
        lessThanOrEqualTo(
          tester.getTopLeft(find.byKey(const Key('home-recent-heading'))).dy,
        ),
      );
      await tester.ensureVisible(card);
      await tester.pumpAndSettle();
      await tester.tap(card);
      await tester.pumpAndSettle();
      expect(find.byType(DailyFactScreen), findsOneWidget);
      expect(find.text(fact.body), findsOneWidget);
      expect(find.text(fact.linkText), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );

  testWidgets(
    'notification tap routes both cold and warm launches and keeps one eligible footer',
    (tester) async {
      notifications.initialDocumentId = 'fact:${fact.date}';
      await tester.pumpWidget(
        SchoolPdfApp(
          store: store,
          notifications: notifications,
          facts: service,
        ),
      );
      await tester.pump();
      await tester.pumpAndSettle();
      expect(find.byType(DailyFactScreen), findsOneWidget);
      expect(find.byKey(const Key('persistent-school-banner')), findsOneWidget);
      expect(notifications.initialDocumentId, isNull);
      await tester.pageBack();
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('persistent-school-banner')), findsOneWidget);
      notifications.onTap!('fact:${past.date}');
      await tester.pump();
      await tester.pumpAndSettle();
      expect(find.text(past.question), findsOneWidget);
      await tester.pumpWidget(const SizedBox.shrink());
    },
  );

  testWidgets('swipe through facts and narrow the results by category', (tester) async {
    store.settings.ageGroup = 'child';
    await tester.pumpWidget(MaterialApp(home: DailyFactScreen(
      service: service, settings: store.settings,
      loadReward: (_, _) async => null,
    )));
    await tester.pumpAndSettle();
    await tester.fling(find.text(fact.question), const Offset(-300, 0), 900);
    await tester.pumpAndSettle();
    expect(find.text(past.body), findsOneWidget);
    await tester.tap(find.text('All categories'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Science').last);
    await tester.pumpAndSettle();
    expect(find.text(fact.body), findsOneWidget);
    expect(find.text(past.question), findsNothing);
  });

  for (final age in ['unknown', 'child', 'teen', 'adult']) {
    testWidgets(
      'free for $age when no ad is available, optional link stays independent',
      (tester) async {
        store.settings.ageGroup = age;
        var requests = 0;
        await tester.pumpWidget(
          MaterialApp(
            home: DailyFactScreen(
              service: service,
              settings: store.settings,
              loadReward: (_, _) async {
                requests++;
                return null;
              },
            ),
          ),
        );
        await tester.pumpAndSettle();
        expect(find.text(fact.deeper), findsOneWidget);
        expect(find.text('Watch an ad'), findsNothing);
        expect(find.text(fact.linkText), findsOneWidget);
        await tester.scrollUntilVisible(find.text(past.question), 120,
            scrollable: find.byType(Scrollable).first);
        await tester.pumpAndSettle();
        await tester.tap(find.text(past.question));
        await tester.pumpAndSettle();
        expect(find.text(past.body), findsOneWidget);
        expect(find.text(past.deeper), findsOneWidget);
        expect(find.byKey(const Key('fact-extra-link')), findsNothing);
        expect(requests, age == 'adult' ? 2 : 0);
        expect(service.unlocked(fact.id, 'adult'), isFalse);
      },
    );
  }

  for (final outcome in FactAdResult.values) {
    testWidgets('archive content and persisted reward on ${outcome.name}', (
      tester,
    ) async {
      final ad = _Ad(outcome);
      final visibility = <bool>[];
      await tester.pumpWidget(
        MaterialApp(
          home: DailyFactScreen(
            service: service,
            settings: store.settings,
            date: past.date,
            onFullscreenVisibilityChanged: visibility.add,
            loadReward: (_, _) async => ad,
          ),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text(past.teaser), findsOneWidget);
      expect(find.text(past.body), findsNothing);
      expect(ad.shows, 0);
      await tester.tap(find.text('Watch an ad'));
      await tester.pumpAndSettle();
      expect(ad.shows, 0);
      await tester.tap(
        find.descendant(
          of: find.byType(AlertDialog),
          matching: find.text('Watch an ad'),
        ),
      );
      await tester.pumpAndSettle();
      expect(visibility, [true, false]);
      expect(ad.shows, 1);
      expect(find.text('Watch an ad'), findsNothing);
      expect(
        find.text(past.body),
        outcome == FactAdResult.dismissed ? findsNothing : findsOneWidget,
      );
      expect(
        service.unlocked(past.id, 'adult'),
        outcome == FactAdResult.earned,
      );
      expect(service.unlocked(fact.id, 'adult'), isFalse);
    });
  }

  testWidgets(
    'declining leaves the free answer, source and extra link accessible',
    (tester) async {
      final ad = _Ad(FactAdResult.earned);
      await tester.pumpWidget(
        MaterialApp(
          home: DailyFactScreen(
            service: service,
            settings: store.settings,
            loadReward: (_, _) async => ad,
          ),
        ),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.text('Not now'));
      await tester.pumpAndSettle();
      expect(ad.shows, 0);
      expect(find.text(fact.body), findsOneWidget);
      expect(find.text('Source'), findsOneWidget);
      expect(find.text(fact.linkText), findsOneWidget);
      expect(find.text(fact.deeper), findsNothing);
      expect(find.text('Watch an ad'), findsNothing);
    },
  );
}
