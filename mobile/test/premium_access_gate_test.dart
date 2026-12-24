import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/core/language_catalog.dart';
import 'package:school_pdf/data/app_store.dart';
import 'package:school_pdf/main.dart';
import 'package:school_pdf/services/ads_service.dart';
import 'package:school_pdf/services/notifications_service.dart';

class TestNotifications extends NotificationService {
  bool allowed = false;
  @override
  Future<bool> requestPermission() async {
    allowed = true;
    permissionGranted = true;
    return true;
  }
  @override
  Future<void> refreshPermissionStatus() async {
    permissionGranted = allowed;
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  setUpAll(() async { await LanguageCatalog.load(); });

  Future<AppStore> profile(String age, {bool confirmed = true}) async {
    SharedPreferences.setMockInitialValues({});
    final store = await AppStore.load();
    store.settings
      ..name = 'Student'
      ..schoolClass = 'Grade 7'
      ..level = 'primary'
      ..ageGroup = age
      ..ageScreenCompleted = true
      ..age16Confirmed = confirmed
      ..introDone = true
      ..languageCode = 'en';
    return store;
  }

  Future<void> animate(WidgetTester tester) async {
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pump();
  }

  testWidgets('legacy profiles confirm 16+ once, then all tabs unlock', (tester) async {
    final store = await profile('teen', confirmed: false);
    await tester.pumpWidget(SchoolPdfApp(store:store,notifications:TestNotifications()));
    await animate(tester);
    expect(find.text('Age confirmation'), findsOneWidget);
    expect(find.textContaining('mothers and parents'), findsOneWidget);
    expect(find.byKey(const Key('age16-confirm')), findsOneWidget);
    expect(find.byKey(const Key('age16-close')), findsOneWidget);
    expect(find.textContaining('Under 16'), findsNothing);
    expect(find.byType(NavigationBar), findsNothing);
    await tester.tap(find.byKey(const Key('age16-confirm')));
    await animate(tester);
    expect(store.settings.age16Confirmed, isTrue);
    expect(store.settings.ageGroup, 'confirmed16');
    expect(store.settings.analyticsConsent, isFalse);
    expect(store.settings.metaAdsConsent, isFalse);
    expect(find.byType(NavigationBar), findsOneWidget);
    // PDF tab is no longer age-locked.
    await tester.tap(find.byType(NavigationDestination).at(1));
    await animate(tester);
    expect(tester.widget<NavigationBar>(find.byType(NavigationBar)).selectedIndex, 1);
    await tester.pumpWidget(const SizedBox.shrink());
  });

  testWidgets('adult study tab requires explicit permission and relocks on revoke', (tester) async {
    final store = await profile('adult');
    final notifications = TestNotifications();
    await tester.pumpWidget(SchoolPdfApp(store:store,notifications:notifications));
    await animate(tester);
    await tester.tap(find.byType(NavigationDestination).at(2));
    await animate(tester);
    expect(find.text('Enable study notifications'), findsOneWidget);
    await tester.tap(find.text('Not now'));
    await animate(tester);
    expect(tester.widget<NavigationBar>(find.byType(NavigationBar)).selectedIndex, 0);
    await tester.tap(find.byType(NavigationDestination).at(2));
    await animate(tester);
    await tester.tap(find.text('Enable notifications').last);
    await animate(tester);
    expect(tester.widget<NavigationBar>(find.byType(NavigationBar)).selectedIndex, 2);
    notifications.allowed = false;
    tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.paused);
    tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
    await animate(tester);
    expect(find.text('Study notifications disabled'), findsOneWidget);
    await tester.tap(find.text('OK'));
    await animate(tester);
    expect(tester.widget<NavigationBar>(find.byType(NavigationBar)).selectedIndex, 0);
    await tester.pumpWidget(const SizedBox.shrink());
  });
}
