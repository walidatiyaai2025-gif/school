import 'dart:io';
import 'package:google_mlkit_text_recognition/google_mlkit_text_recognition.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';
import 'package:pdf/pdf.dart' hide PdfDocument;
import 'package:pdf/widgets.dart' as pw;
import 'package:pdfx/pdfx.dart';
import '../data/app_store.dart';
import '../data/models.dart';

class PdfToolsService {
  PdfToolsService(this.store);
  final AppStore store;

  Future<PdfRecord> merge(List<String> paths) async {
    if (paths.length < 2) throw const FormatException('Select at least two PDFs');
    final out = pw.Document(compress: true);
    var pages = 0;
    for (final path in paths) {
      final doc = await PdfDocument.openFile(path);
      try {
        for (var i = 1; i <= doc.pagesCount; i++) {
          final page = await doc.getPage(i);
          try {
            final scale = 1600 / page.width;
            final rendered = await page.render(
              width: 1600, height: page.height * scale,
              format: PdfPageImageFormat.jpeg, quality: 88);
            if (rendered == null) throw const FormatException('Could not render PDF page');
            final image = pw.MemoryImage(rendered.bytes);
            out.addPage(pw.Page(pageFormat: PdfPageFormat.a4, margin: pw.EdgeInsets.zero,
              build: (_) => pw.Center(child: pw.Image(image, fit: pw.BoxFit.contain))));
            pages++;
          } finally { await page.close(); }
        }
      } finally { await doc.close(); }
    }
    if (pages == 0) throw const FormatException('No pages found');
    final root = Directory(p.join((await getApplicationDocumentsDirectory()).path, 'schoolpdf', 'pdf'));
    await root.create(recursive: true);
    final now = DateTime.now();
    final filename = 'SchoolPDF_Merged_${now.millisecondsSinceEpoch}.pdf';
    final file = File(p.join(root.path, filename));
    await file.writeAsBytes(await out.save(), flush: true);
    final record = PdfRecord(id: now.microsecondsSinceEpoch.toString(), filename: filename,
      path: file.path, student: store.settings.name, schoolClass: store.settings.schoolClass,
      subject: 'Merged PDF', level: store.settings.level, createdAt: now,
      pageCount: pages, bytes: await file.length());
    await store.addRecord(record);
    return record;
  }

  Future<String> recognizeText(String imagePath) async {
    final recognizer = TextRecognizer(script: TextRecognitionScript.latin);
    try {
      final result = await recognizer.processImage(InputImage.fromFilePath(imagePath));
      return result.text.trim();
    } finally { await recognizer.close(); }
  }
}
