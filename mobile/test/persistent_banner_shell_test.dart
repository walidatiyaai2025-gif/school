import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/core/language_catalog.dart';
import 'package:school_pdf/data/app_store.dart';
import 'package:school_pdf/main.dart';
import 'package:school_pdf/services/ads_service.dart';
import 'package:school_pdf/services/notifications_service.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  setUpAll(() async {
    await LanguageCatalog.load();
  });

  testWidgets('one banner element survives all standard tab changes',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final store = await AppStore.load();
    store.settings
      ..name = 'Student'
      ..schoolClass = 'Year 6'
      ..level = 'primary'
      ..ageGroup = 'adult'
      ..age16Confirmed = true
      ..introDone = true
      ..languageCode = 'en';

    await tester.pumpWidget(SchoolPdfApp(
      store: store, notifications: NotificationService()..permissionGranted=true));
    await tester.pump();

    final banner = find.byKey(const Key('persistent-school-banner'));
    expect(banner, findsOneWidget);
    expect(find.byType(SchoolBanner), findsOneWidget);
    final original = tester.element(banner);

    for (final tab in <int>[1, 2, 3, 0]) {
      await tester.tap(find.byType(NavigationDestination).at(tab));
      await tester.pump();
      expect(tester.element(banner), same(original),
          reason: 'tab $tab must reuse the same banner state');
      expect(find.byType(SchoolBanner), findsOneWidget);
    }
    await tester.pumpWidget(const SizedBox.shrink());
  });
}
