import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:path/path.dart' as p;

import 'package:school_pdf/core/brand.dart';
import 'package:school_pdf/data/app_store.dart';
import 'package:school_pdf/data/models.dart';
import 'package:school_pdf/services/public_pdf_service.dart';
import 'package:school_pdf/widgets/pdf_location_card.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('Download export metadata is validated; no private path is claimed', () {
    final result = PublicPdfCopy.fromPlatform({
      'location': 'Download/SchoolPDF/homework.pdf',
      'uri': 'content://media/external/downloads/42',
    });
    expect(result.location, 'Download/SchoolPDF/homework.pdf');
    expect(result.uri, startsWith('content://'));
    expect(() => PublicPdfCopy.fromPlatform({
      'location': '/data/user/0/schoolpdf/pdf/private.pdf',
      'uri': 'file:///private.pdf',
    }), throwsFormatException);
  });

  test('public export location persists and private files remain separate',
      () async {
    SharedPreferences.setMockInitialValues({});
    final dir = await Directory.systemTemp.createTemp('schoolpdf-export-test-');
    addTearDown(() async {
      if (await dir.exists()) await dir.delete(recursive: true);
    });
    final internal = File(p.join(dir.path, 'math.pdf'));
    await internal.writeAsString('%PDF-test');
    final store = await AppStore.load();
    expect(store.settings.autoExportToDownloads, isFalse);
    final record = PdfRecord(id: 'pdf1', filename: 'math.pdf',
      path: internal.path, student: 'Student', schoolClass: 'A',
      subject: 'Math', level: 'primary', createdAt: DateTime(2026,12,1),
      pageCount: 1, bytes: 9);
    await store.addRecord(record);
    final published = await store.notePublicExport('pdf1',
      location: 'Download/SchoolPDF/math.pdf',
      uri: 'content://media/external/downloads/42');
    expect(published.path, internal.path);
    expect(published.publicLocation, 'Download/SchoolPDF/math.pdf');
    final restored = await AppStore.load();
    expect(restored.records.single.publicLocation,
        'Download/SchoolPDF/math.pdf');
    expect(restored.records.single.publicUri,
        'content://media/external/downloads/42');
    await restored.rename('pdf1', 'renamed');
    expect(restored.records.single.filename, 'renamed.pdf');
    // A public copy keeps the name it had when the user saved it.
    expect(restored.records.single.publicLocation,
        'Download/SchoolPDF/math.pdf');
    expect(await File(restored.records.single.path).exists(), isTrue);
  });

  testWidgets('location card advertises the correct platform destination without claiming export',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final store = await AppStore.load();
    await tester.pumpWidget(MaterialApp(theme: Brand.theme,
      home: Scaffold(body: SingleChildScrollView(
        child: PdfLocationCard(store: store),
      )),
    ));
    expect(find.byKey(const Key('pdf-folder-path')), findsOneWidget);
    expect(find.text(Platform.isAndroid ? 'Download/SchoolPDF' :
      'Choose a folder in Files'), findsOneWidget);
    expect(find.textContaining('The original is private'), findsOneWidget);
    expect(find.byKey(const Key('pdf-save-to-downloads')), findsNothing);
  });

  test('automatic public export is explicit opt-in and survives reload',
      () async {
    SharedPreferences.setMockInitialValues({});
    final store = await AppStore.load();
    expect(store.settings.autoExportToDownloads, false);
    store.settings.autoExportToDownloads = true;
    await store.saveSettings();
    final reopened = await AppStore.load();
    expect(reopened.settings.autoExportToDownloads, true);
  });
}
