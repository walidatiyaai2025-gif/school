import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:path/path.dart' as p;
import 'package:share_plus/share_plus.dart';
import '../core/brand.dart';
import '../core/strings.dart';
import '../data/app_store.dart';
import '../data/models.dart';
import '../services/device_pdf_browser.dart';
import '../services/pdf_tools_service.dart';
import '../services/sharing_service.dart';
import '../widgets/brand_widgets.dart';

enum PdfToolMode { merge, ocr }

class PdfToolsScreen extends StatefulWidget {
  const PdfToolsScreen({super.key, required this.store, required this.mode});
  final AppStore store; final PdfToolMode mode;
  @override State<PdfToolsScreen> createState() => _PdfToolsScreenState();
}
class _PdfToolsScreenState extends State<PdfToolsScreen> {
  final _files = <String>[]; bool _busy = false; String _text = ''; PdfRecord? _result;
  S get s => S(widget.store.settings.english);
  Future<void> _run(Future<void> Function() action) async {
    if (_busy) return; setState(() => _busy = true);
    try { await action(); } catch (_) {
      if (mounted) feedback(context, s.t('تعذر تنفيذ العملية. حاول مرة أخرى.', 'Could not complete this. Please try again.'));
    } finally { if (mounted) setState(() => _busy = false); }
  }
  Future<void> _addPdf() => _run(() async {
    final path = await DevicePdfBrowser.pickPdf();
    if (path != null && mounted) setState(() => _files.add(path));
  });
  Future<void> _merge() => _run(() async {
    final record = await PdfToolsService(widget.store).merge(_files);
    if (mounted) { setState(() => _result = record); feedback(context, s.t('تم دمج الملفات بنجاح', 'PDFs merged successfully')); }
  });
  Future<void> _ocr(ImageSource source) => _run(() async {
    final image = await ImagePicker().pickImage(source: source, imageQuality: 92, maxWidth: 3000);
    if (image == null) return;
    final text = await PdfToolsService(widget.store).recognizeText(image.path);
    if (mounted) setState(() => _text = text.isEmpty ? s.t('لم يتم العثور على نص واضح.', 'No clear text was found.') : text);
  });
  @override Widget build(BuildContext context) {
    final merge = widget.mode == PdfToolMode.merge;
    return Scaffold(appBar: AppBar(title: Text(merge ? s.t('دمج PDF', 'Merge PDF') : s.t('استخراج النص OCR', 'OCR Text'))),
      body: ListView(padding: const EdgeInsets.all(18), children: [
        Icon(merge ? Icons.merge_type_rounded : Icons.document_scanner_rounded, size: 64, color: Brand.blue),
        const SizedBox(height: 12),
        Text(merge ? s.t('اختر ملفين أو أكثر وادمجهم في ملف واحد.', 'Choose two or more PDFs and combine them into one file.')
          : s.t('صوّر أو اختر صورة لاستخراج النص منها.', 'Take or choose a photo to extract its text.'),
          textAlign: TextAlign.center, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
        const SizedBox(height: 20),
        if (_busy) const Center(child: CircularProgressIndicator()),
        if (merge) ...[
          FilledButton.icon(key: const Key('merge-add-pdf'), onPressed: _busy ? null : _addPdf,
            icon: const Icon(Icons.add), label: Text(s.t('إضافة ملف PDF', 'Add PDF file'))),
          const SizedBox(height: 12),
          for (var i = 0; i < _files.length; i++) Card(child: ListTile(
            leading: const Icon(Icons.picture_as_pdf, color: Colors.red),
            title: Text(p.basename(_files[i]), maxLines: 1, overflow: TextOverflow.ellipsis),
            trailing: IconButton(icon: const Icon(Icons.delete_outline), onPressed: () => setState(() => _files.removeAt(i))))),
          const SizedBox(height: 12),
          FilledButton.icon(key: const Key('merge-run'), onPressed: _busy || _files.length < 2 ? null : _merge,
            icon: const Icon(Icons.merge), label: Text(s.t('دمج الآن', 'Merge now'))),
          if (_result != null) ...[const SizedBox(height: 16),
            OutlinedButton.icon(onPressed: () => SharingService(widget.store).share(_result!, context),
              icon: const Icon(Icons.share), label: Text(s.t('مشاركة الملف المدمج', 'Share merged PDF')))],
        ] else ...[
          Row(children: [Expanded(child: FilledButton.icon(key: const Key('ocr-camera'), onPressed: _busy ? null : () => _ocr(ImageSource.camera),
            icon: const Icon(Icons.camera_alt), label: Text(s.t('تصوير', 'Camera')))),
            const SizedBox(width: 10),
            Expanded(child: OutlinedButton.icon(key: const Key('ocr-gallery'), onPressed: _busy ? null : () => _ocr(ImageSource.gallery),
            icon: const Icon(Icons.photo_library), label: Text(s.t('المعرض', 'Gallery'))))]),
          if (_text.isNotEmpty) ...[const SizedBox(height: 18),
            Container(padding: const EdgeInsets.all(16), decoration: BoxDecoration(color: Colors.white,
              borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFFE3EAF4))),
              child: SelectableText(_text)),
            const SizedBox(height: 12),
            Row(children: [Expanded(child: OutlinedButton.icon(onPressed: () async {
              await Clipboard.setData(ClipboardData(text: _text));
              if (mounted) feedback(context, s.t('تم نسخ النص', 'Text copied'));
            }, icon: const Icon(Icons.copy), label: Text(s.t('نسخ', 'Copy')))),
            const SizedBox(width: 10),
            Expanded(child: FilledButton.icon(onPressed: () => SharePlus.instance.share(ShareParams(text: _text)),
              icon: const Icon(Icons.share), label: Text(s.t('مشاركة', 'Share'))))])],
        ],
      ]));
  }
}
