import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/core/strings.dart';
import 'package:school_pdf/data/app_store.dart';
import 'package:school_pdf/screens/home_screen.dart';
import 'package:school_pdf/services/notifications_service.dart';
import 'package:school_pdf/services/pdf_service.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  Future<AppStore> newStore() async {
    SharedPreferences.setMockInitialValues({});
    S.activeLanguageCode = 'en';
    final store = await AppStore.load();
    store.settings
      ..name = 'Student'
      ..schoolClass = '7A'
      ..level = 'primary'
      ..introDone = true
      ..languageCode = 'en';
    return store;
  }

  Future<void> showHome(WidgetTester tester, AppStore store) async {
    tester.view.physicalSize = const Size(360, 640);
    tester.view.devicePixelRatio = 1;
    addTearDown(() {
      tester.view.resetPhysicalSize();
      tester.view.resetDevicePixelRatio();
      S.activeLanguageCode = 'en';
    });
    await tester.pumpWidget(MaterialApp(home: Scaffold(
      body: HomeScreen(
        store: store,
        scanner: ScanEngine(),
        notifications: NotificationService(),
        onGoFiles: () {},
      ),
      bottomNavigationBar: const SizedBox(height: 180),
    )));
    await tester.pumpAndSettle();
  }

  Future<void> openAddSubject(WidgetTester tester) async {
    await tester.tap(find.text('Choose a subject first'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Add subject').last);
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('home-new-subject-dialog')), findsOneWidget);
  }

  testWidgets('add custom subject in dropdown and select it immediately',
      (tester) async {
    final store = await newStore();
    await showHome(tester, store);
    await openAddSubject(tester);

    final save = find.byKey(const Key('home-new-subject-save'));
    expect(tester.widget<FilledButton>(save).onPressed, isNull);
    await tester.enterText(
      find.byKey(const Key('home-new-subject-name')), '  Robotics   Lab  ');
    await tester.pump();
    expect(tester.widget<FilledButton>(save).onPressed, isNotNull);
    await tester.tap(save);
    await tester.pumpAndSettle();

    expect(store.settings.customSubjects, contains('Robotics Lab'));
    expect(find.text('Robotics Lab'), findsOneWidget);
    expect(find.byKey(const Key('home-camera-action')).hitTestable(),
        findsOneWidget);
    expect(find.byKey(const Key('home-gallery-action')).hitTestable(),
        findsOneWidget);
    final reopened = await AppStore.load();
    expect(reopened.settings.customSubjects, contains('Robotics Lab'));
    expect(tester.takeException(), isNull);
  });

  testWidgets('cancel add keeps previous selected subject', (tester) async {
    final store = await newStore();
    await showHome(tester, store);
    await tester.tap(find.text('Choose a subject first'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Mathematics').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Mathematics'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Add subject').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Cancel').last);
    await tester.pumpAndSettle();
    expect(find.text('Mathematics'), findsOneWidget);
    expect(store.settings.customSubjects, isEmpty);
    expect(tester.takeException(), isNull);
  });

  testWidgets('built-in displayed subject cannot be added a second time',
      (tester) async {
    final store = await newStore();
    await showHome(tester, store);
    await openAddSubject(tester);
    await tester.enterText(
        find.byKey(const Key('home-new-subject-name')), 'Mathematics');
    await tester.pump();
    await tester.tap(find.byKey(const Key('home-new-subject-save')));
    await tester.pumpAndSettle();
    expect(store.settings.customSubjects, isEmpty);
    expect(find.text('Subject already exists'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
