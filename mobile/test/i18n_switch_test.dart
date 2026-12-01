import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/core/strings.dart';
import 'package:school_pdf/core/language_catalog.dart';
import 'package:school_pdf/data/app_store.dart';
import 'package:school_pdf/widgets/language_toggle.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('legacy English/Arabic strings remain compatible', () {
    S.activeLanguageCode = 'en';
    expect(S(true).pdfReadyBody, 'Your PDF is ready to share');
    expect(S(false).pdfReadyBody, 'ملف PDF جاهز للمشاركة');
    expect(S(true).reminderBody, 'Time to review your homework 📚');
    expect(S(false).reminderBody, 'وقت مراجعة واجباتك 📚');
  });

  test('new profiles follow device and old saved bilingual settings migrate', () {
    expect(LanguageCatalog.resolved('auto', 'hi-IN'), 'hi');
    expect(LanguageCatalog.resolved('auto', 'pt-PT'), 'pt-BR');
    expect(LanguageCatalog.resolved('auto', 'es-MX'), 'es-419');
    expect(LanguageCatalog.resolved('auto', 'zh-CN'), 'en');
    expect(LanguageCatalog.isRtl('ur'), isTrue);
    expect(LanguageCatalog.isRtl('ar'), isTrue);
    expect(LanguageCatalog.isRtl('hi'), isFalse);
  });

  testWidgets('language picker persists selected global locale', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final store = await AppStore.load();
    expect(store.settings.languageCode, 'auto');
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: StatefulBuilder(
        builder: (context, setState) => LanguageToggle(
          store: store, onChanged: () => setState(() {}),
        ),
      )),
    ));
    await tester.tap(find.byKey(const Key('language-toggle')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('language-id')));
    await tester.pumpAndSettle();
    expect(store.settings.languageCode, 'id');
    final restored = await AppStore.load();
    expect(restored.settings.languageCode, 'id');
    await tester.tap(find.byKey(const Key('language-toggle')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('language-ar')));
    await tester.pumpAndSettle();
    expect(store.settings.english, isFalse);
    expect((await AppStore.load()).settings.languageCode, 'ar');
    S.activeLanguageCode = 'en';
  });
}
