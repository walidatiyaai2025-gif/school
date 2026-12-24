import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/core/language_catalog.dart';
import 'package:school_pdf/data/app_store.dart';
import 'package:school_pdf/main.dart';
import 'package:school_pdf/screens/history_screen.dart';
import 'package:school_pdf/screens/settings_screen.dart';
import 'package:school_pdf/screens/homework_screen.dart';
import 'package:school_pdf/services/notifications_service.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUpAll(() async {
    await LanguageCatalog.load();
  });

  for (final language in <String>['en', 'ar']) {
    testWidgets(
      'Play release: five footer tabs and working header files/settings in $language',
      (tester) async {
        SharedPreferences.setMockInitialValues({});
        FlutterSecureStorage.setMockInitialValues({});
        final store = await AppStore.load();
        store.settings
          ..name = 'Student'
          ..schoolClass = 'Year 6'
          ..level = 'primary'
          ..ageGroup = 'adult'
          ..age16Confirmed = true
          ..introDone = true
          ..languageCode = language;

        await tester.pumpWidget(SchoolPdfApp(
          store: store, notifications: NotificationService()..permissionGranted=true));
        await tester.pump();

        final navFinder = find.byType(NavigationBar);
        expect(navFinder, findsOneWidget);
        final nav = tester.widget<NavigationBar>(navFinder);
        final destinations = nav.destinations.cast<NavigationDestination>();
        expect(destinations, hasLength(5),
          reason: 'Footer must contain Home, PDF Reader, Homework, Practice and Games');
        expect(destinations[0].label, isNotEmpty);
        expect(destinations[1].label, isNotEmpty);
        expect(destinations[2].label,
          language == 'ar' ? 'الواجبات' : 'Homework');
        expect(destinations[3].label, language == 'ar' ? 'اتدرب' : 'Practice');
        expect(destinations[4].label, isNotEmpty);
        expect(nav.selectedIndex, 0);

        // PDF Reader remains the second footer tab.
        await tester.tap(find.byType(NavigationDestination).at(1));
        await tester.pump();
        expect(tester.widget<NavigationBar>(navFinder).selectedIndex, 1);

        // Homework is prominently shown as the third footer tab.
        await tester.tap(find.byType(NavigationDestination).at(2));
        await tester.pump();
        expect(tester.widget<NavigationBar>(navFinder).selectedIndex, 2);
        expect(find.byType(HomeworkScreen), findsOneWidget);
        // An empty mocked secure store completes the real session restore.
        await tester.pumpAndSettle();
        expect(find.byKey(const Key('app-loading-popup')), findsNothing);

        // Existing PDF file records are available via the header overflow.
        final menu = find.byKey(const Key('schoolpdf-header-more-menu'));
        expect(menu, findsOneWidget);
        await tester.tap(menu);
        // The PopupMenu route is scheduled during the first frame. Its entry
        // animation needs an additional frame before items can be hit-tested.
        await tester.pump();
        await tester.pump(const Duration(milliseconds: 350));
        await tester.pump();
        final filesItem = find.byKey(const Key('schoolpdf-header-files-item'));
        final settingsItem = find.byKey(const Key('schoolpdf-header-settings-item'));
        expect(filesItem, findsOneWidget);
        expect(settingsItem, findsOneWidget);
        await tester.tap(filesItem);
        await tester.pump();
        await tester.pump(const Duration(milliseconds: 500));
        expect(find.byType(HistoryScreen), findsOneWidget);
        // System Back is locale-neutral; widget_tester.pageBack looks for
        // English/Cupertino back controls that may differ under Arabic RTL.
        await tester.binding.handlePopRoute();
        // Reverse route transition is scheduled on the next frame; wait until
        // the root header is back onscreen before tapping its menu again.
        await tester.pump();
        await tester.pump(const Duration(milliseconds: 500));
        await tester.pump();
        expect(tester.widget<NavigationBar>(navFinder).selectedIndex, 2,
          reason: 'Returning from PDF files must preserve the selected tab');

        // Settings are reachable too, with the same shared store.
        await tester.tap(menu);
        // The PopupMenu route is scheduled during the first frame. Its entry
        // animation needs an additional frame before items can be hit-tested.
        await tester.pump();
        await tester.pump(const Duration(milliseconds: 350));
        await tester.pump();
        await tester.tap(find.byKey(const Key('schoolpdf-header-settings-item')));
        await tester.pump();
        await tester.pump(const Duration(milliseconds: 500));
        expect(find.byType(SettingsScreen), findsOneWidget);
        // System Back is locale-neutral; widget_tester.pageBack looks for
        // English/Cupertino back controls that may differ under Arabic RTL.
        await tester.binding.handlePopRoute();
        // Reverse route transition is scheduled on the next frame; wait until
        // the root header is back onscreen before tapping its menu again.
        await tester.pump();
        await tester.pump(const Duration(milliseconds: 500));
        await tester.pump();
        expect(tester.widget<NavigationBar>(navFinder).selectedIndex, 2);
        expect(tester.takeException(), isNull);

        await tester.pumpWidget(const SizedBox.shrink());
      },
    );
  }
}
