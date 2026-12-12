import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/core/language_catalog.dart';
import 'package:school_pdf/data/app_store.dart';
import 'package:school_pdf/main.dart';
import 'package:school_pdf/screens/homework_screen.dart';
import 'package:school_pdf/services/notifications_service.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUpAll(() async {
    await LanguageCatalog.load();
  });

  for (final language in <String>['en', 'ar']) {
    testWidgets(
      'Play release exposes all six destinations and Homework in $language',
      (tester) async {
        SharedPreferences.setMockInitialValues({});
        final store = await AppStore.load();
        store.settings
          ..name = 'Student'
          ..schoolClass = 'Year 6'
          ..level = 'primary'
          ..ageGroup = 'adult'
          ..introDone = true
          ..languageCode = language;

        await tester.pumpWidget(SchoolPdfApp(
          store: store,
          notifications: NotificationService(),
        ));
        await tester.pump();

        final navFinder = find.byType(NavigationBar);
        expect(navFinder, findsOneWidget);
        final nav = tester.widget<NavigationBar>(navFinder);
        final destinations = nav.destinations.cast<NavigationDestination>();
        expect(destinations, hasLength(6),
          reason: 'Five legacy tabs plus one Homework tab are required');
        expect(destinations[3].label, language == 'ar' ? 'الواجبات' : 'Homework');
        expect(nav.selectedIndex, 0);

        await tester.tap(find.byType(NavigationDestination).at(3));
        await tester.pump();
        expect(tester.widget<NavigationBar>(navFinder).selectedIndex, 3);
        expect(find.byType(HomeworkScreen), findsOneWidget);
        expect(tester.takeException(), isNull);

        await tester.pumpWidget(const SizedBox.shrink());
      },
    );
  }
}
