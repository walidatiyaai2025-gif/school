import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/services/pdf_reading_session.dart';
import 'package:school_pdf/widgets/resumable_pdf_reader.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('Go to page accepts only one-based pages inside document', () {
    expect(PdfPageTarget.parse('1', 25), 1);
    expect(PdfPageTarget.parse(' 25 ', 25), 25);
    expect(PdfPageTarget.parse('٢٥', 25), 25);
    expect(PdfPageTarget.parse('۲۵', 25), 25);
    expect(PdfPageTarget.parse('0', 25), isNull);
    expect(PdfPageTarget.parse('26', 25), isNull);
    expect(PdfPageTarget.parse('-2', 25), isNull);
    expect(PdfPageTarget.parse('abc', 25), isNull);
    expect(PdfPageTarget.parse('2', 0), isNull);
  });

  test('generated PDF page survives app restart; explicit Back disables auto-resume',
      () async {
    SharedPreferences.setMockInitialValues({});
    final root = await Directory.systemTemp.createTemp('schoolpdf-pdf-state-');
    addTearDown(() => root.delete(recursive: true));
    final docs = await Directory('${root.path}/documents').create();
    final support = await Directory('${root.path}/support').create();
    final file = File('${docs.path}/homework.pdf');
    await file.writeAsString('%PDF-1.4 test fixture');
    final opened = await PdfReadingSession.start(file.path,
      documentsDirectory: docs, supportDirectory: support,
      recordId: 'file-123');
    expect(opened.page, 1);
    expect(opened.path, file.path);
    await PdfReadingSession.setPage(opened.path, 18);
    final recovered = await PdfReadingSession.active();
    expect(recovered?.page, 18);
    expect(recovered?.recordId, 'file-123');
    await PdfReadingSession.leave();
    expect(await PdfReadingSession.active(), isNull);
    final reopened = await PdfReadingSession.start(file.path,
      documentsDirectory: docs, supportDirectory: support);
    expect(reopened.page, 18);
  });

  test('imported cache PDF remains readable after cache is erased', () async {
    SharedPreferences.setMockInitialValues({});
    final root = await Directory.systemTemp.createTemp('schoolpdf-pdf-cache-');
    addTearDown(() => root.delete(recursive: true));
    final docs = await Directory('${root.path}/documents').create();
    final support = await Directory('${root.path}/support').create();
    final cache = await Directory('${root.path}/cache').create();
    final incoming = File('${cache.path}/user-selected.pdf');
    await incoming.writeAsString('%PDF-1.4 private data');
    final state = await PdfReadingSession.start(incoming.path,
      documentsDirectory: docs, supportDirectory: support);
    expect(state.path, isNot(incoming.path));
    expect(state.path, contains('last-selected.pdf'));
    await PdfReadingSession.setPage(state.path, 7);
    await incoming.delete();
    final resumed = await PdfReadingSession.active();
    expect(resumed?.page, 7);
    expect(await File(resumed!.path).readAsString(), '%PDF-1.4 private data');
    // Cold start provides the durable path, not the lost picker-cache path.
    final coldStart = await PdfReadingSession.start(resumed.path,
      documentsDirectory: docs, supportDirectory: support);
    expect(coldStart.page, 7);
    // A different imported PDF must never inherit the previous one's page.
    final other = File('${cache.path}/another-document.pdf');
    await other.writeAsString('%PDF-1.4 another fixture');
    final newDocument = await PdfReadingSession.start(other.path,
      documentsDirectory: docs, supportDirectory: support);
    expect(newDocument.page, 1);
    await PdfReadingSession.clearForProfileDeletion(supportDirectory: support);
    expect(await PdfReadingSession.active(), isNull);
    expect(await File(state.path).exists(), isFalse);
  });

  test('large PDFs above the old 80 MiB cap are accepted; oversized and empty files are rejected', () async {
    SharedPreferences.setMockInitialValues({});
    final root = await Directory.systemTemp.createTemp('schoolpdf-large-pdf-');
    addTearDown(() => root.delete(recursive: true));
    final docs = await Directory('${root.path}/documents').create();
    final support = await Directory('${root.path}/support').create();
    final file = File('${docs.path}/large.pdf');
    await file.writeAsString('%PDF-1.4 test');
    final handle = await file.open(mode: FileMode.append);
    await handle.truncate(81 * 1024 * 1024);
    await handle.close();
    final position = await PdfReadingSession.start(file.path,
      documentsDirectory: docs, supportDirectory: support);
    expect(position.path, file.path);
    final oversized = File('${docs.path}/oversized.pdf');
    final oversizedHandle = await oversized.open(mode: FileMode.write);
    await oversizedHandle.truncate(PdfReadingSession.maxPdfBytes + 1);
    await oversizedHandle.close();
    await expectLater(PdfReadingSession.start(oversized.path,
      documentsDirectory: docs, supportDirectory: support),
      throwsA(isA<FileSystemException>()));
    final empty = await File('${docs.path}/empty.pdf').create();
    await expectLater(PdfReadingSession.start(empty.path,
      documentsDirectory: docs, supportDirectory: support),
      throwsA(isA<FormatException>()));
    // A delayed viewer error must not deactivate a different current PDF.
    await PdfReadingSession.leave(expectedPath: oversized.path);
    expect((await PdfReadingSession.active())?.path, file.path);
    await PdfReadingSession.leave(expectedPath: file.path);
    expect(await PdfReadingSession.active(), isNull);
  });

  test('stale or missing PDF does not keep reopening on cold start', () async {
    SharedPreferences.setMockInitialValues({});
    final root = await Directory.systemTemp.createTemp('schoolpdf-pdf-missing-');
    addTearDown(() => root.delete(recursive: true));
    final docs = await Directory('${root.path}/documents').create();
    final support = await Directory('${root.path}/support').create();
    final file = File('${docs.path}/deleted.pdf');
    await file.writeAsString('%PDF-1.4 test');
    await PdfReadingSession.start(file.path,
      documentsDirectory: docs, supportDirectory: support);
    await file.delete();
    expect(await PdfReadingSession.active(), isNull);
    final prefs = await SharedPreferences.getInstance();
    expect(prefs.getString(PdfReadingSession.key), isNull);
  });
}
