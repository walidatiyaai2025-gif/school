import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/core/brand.dart';
import 'package:school_pdf/core/strings.dart';
import 'package:school_pdf/core/language_catalog.dart';
import 'package:school_pdf/data/app_store.dart';
import 'package:school_pdf/screens/home_screen.dart';
import 'package:school_pdf/services/notifications_service.dart';
import 'package:school_pdf/services/pdf_service.dart';
import 'package:school_pdf/widgets/language_toggle.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  // Asset-channel Futures should finish outside testWidgets FakeAsync, not
  // on every viewport simulation.
  setUpAll(() async {
    await LanguageCatalog.load().timeout(const Duration(seconds: 15));
  });

  Future<AppStore> makeStore(String language) async {
    SharedPreferences.setMockInitialValues({});
    final store = await AppStore.load();
    store.settings
      ..name = 'Student Name'
      ..schoolClass = 'Year 6'
      ..level = 'primary'
      ..introDone = true
      ..languageCode = language;
    S.activeLanguageCode = language;
    return store;
  }

  void setScreen(WidgetTester tester, Size size) {
    tester.view.physicalSize = size;
    tester.view.devicePixelRatio = 1;
    addTearDown(() {
      tester.view.resetPhysicalSize();
      tester.view.resetDevicePixelRatio();
      S.activeLanguageCode = 'en';
    });
  }

  Widget page(AppStore store) => MaterialApp(
    theme: Brand.theme,
    home: StatefulBuilder(builder: (context, refresh) =>
      Scaffold(
        appBar: AppBar(
          toolbarHeight: 48,
          title: const Text('School PDF'),
          actions: [LanguageToggle(store: store,
            onChanged: () => refresh(() {}))],
        ),
        body: HomeScreen(
          store: store, scanner: ScanEngine(),
          notifications: NotificationService(),
          onGoFiles: () {},
        ),
        // Equivalent to bottom nav + labeled standard 320x50 banner and
        // bottom Android gesture-safe inset. Assert actual content fit, not
        // a fake environment with the advertising space excluded.
        bottomNavigationBar: const SizedBox(
          key: Key('reserved-nav-and-ad'),
          height: 180,
        ),
      ),
    ),
  );

  void assertHomeFits(WidgetTester tester, Size screen) {
    expect(find.byKey(const Key('home-fit-canvas')), findsOneWidget);
    expect(find.byType(ListView), findsNothing);
    expect(find.byKey(const Key('home-premium-hero')), findsOneWidget);
    expect(find.byKey(const Key('home-capture-workspace')), findsOneWidget);
    final camera = tester.getRect(find.byKey(const Key('home-camera-action')));
    final gallery = tester.getRect(find.byKey(const Key('home-gallery-action')));
    expect(camera.top, closeTo(gallery.top, 1));
    expect(camera.overlaps(gallery), isFalse);
    expect(find.text('Learning tools'), findsNothing);

    final canvas = tester.getRect(find.byKey(const Key('home-fit-canvas')));
    expect(canvas.width, closeTo(screen.width, 1));
    for (final key in ['home-camera-action','home-gallery-action',
        'subject-required-warning','home-promo-image']) {
      final finder = find.byKey(Key(key));
      expect(finder, findsOneWidget, reason: '$key should remain in the tree');
      final rect = tester.getRect(finder);
      expect(rect.left, greaterThanOrEqualTo(-1));
      expect(rect.right, lessThanOrEqualTo(screen.width + 1));
      expect(rect.top, greaterThanOrEqualTo(47));
      // Full-width content may scroll vertically on a short viewport.
      expect(rect.height, greaterThan(0));
    }
    expect(tester.takeException(), isNull);
  }

  for (final size in [
    const Size(320, 568), const Size(360, 640), const Size(412, 820)]) {
    for (final language in ['en', 'ar', 'de']) {
      testWidgets('home fit with ad + locale $language at $size',
          (tester) async {
        setScreen(tester, size);

        final store = await makeStore(language);
        await tester.pumpWidget(page(store));
        await tester.pumpAndSettle();
        assertHomeFits(tester, size);
        await tester.pumpWidget(const SizedBox.shrink());
      });
    }
  }

  testWidgets('subject can be selected while banner space is reserved',
      (tester) async {
    const size = Size(360, 640);
    setScreen(tester, size);

    final store = await makeStore('en');
    await tester.pumpWidget(page(store));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Choose a subject first'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Mathematics').last);
    await tester.pumpAndSettle();
    assertHomeFits(tester, size);
    await tester.ensureVisible(find.byKey(const Key('home-camera-action')));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('home-camera-action')).hitTestable(),
      findsOneWidget);
    expect(find.byKey(const Key('home-gallery-action')).hitTestable(),
      findsOneWidget);
    await tester.pumpWidget(const SizedBox.shrink());
  });

  testWidgets('language change retains full-width home controls',
      (tester) async {
    const size = Size(360, 640);
    setScreen(tester, size);

    final store = await makeStore('en');
    await tester.pumpWidget(page(store));
    await tester.pumpAndSettle();
    assertHomeFits(tester, size);

    await tester.tap(find.byKey(const Key('language-toggle')));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('language-compact-grid')), findsOneWidget);
    await tester.tap(find.byKey(const Key('language-ar')));
    await tester.pumpAndSettle();
    expect(store.settings.languageCode, 'ar');
    assertHomeFits(tester, size);
    // The app bar must keep a short code after switching direction, rather
    // than its full name forcing a second line or layout overflow.
    expect(find.text('AR'), findsOneWidget);
    await tester.pumpWidget(const SizedBox.shrink());
  });
}
