import 'dart:io';
import 'package:flutter/material.dart';
import '../core/brand.dart';
import '../core/strings.dart';
import '../data/app_store.dart';
import '../data/models.dart';
import '../services/public_pdf_service.dart';
import '../services/sharing_service.dart';
import 'brand_widgets.dart';

/// Clearly distinguishes a public Downloads copy from the private original.
/// Existing PDFs can be exported without re-creating or re-uploading them.
class PdfLocationCard extends StatefulWidget {
  const PdfLocationCard({super.key, required this.store, this.record});
  final AppStore store;
  final PdfRecord? record;

  @override
  State<PdfLocationCard> createState() => _PdfLocationCardState();
}

class _PdfLocationCardState extends State<PdfLocationCard> {
  bool saving = false;

  Future<void> _save(PdfRecord record) async {
    if (saving) return;
    setState(() => saving = true);
    try {
      final exported = await PublicPdfService.saveToDownloads(record);
      if (exported != null) {
        await widget.store.notePublicExport(
          record.id, location: exported.location, uri: exported.uri);
        if (mounted) feedback(context, S(widget.store.settings.english).t(
          'تم حفظ نسخة يمكن فتحها من تطبيق الملفات',
          'Saved a copy accessible from the Files app'));
      } else {
        // On older Android and iOS the OS owns the folder selection.
        await SharingService(widget.store).export(record);
        if (mounted) feedback(context, S(widget.store.settings.english).t(
          'اختر حفظ الملف في تطبيق الملفات؛ لا يوجد مسار مؤكد بعد',
          'Choose Save to Files. The destination is not yet confirmed.'));
      }
    } catch (_) {
      if (mounted) feedback(context, S(widget.store.settings.english).t(
        'لم يتم حفظ النسخة العامة. الملف الأصلي آمن داخل التطبيق.',
        'Could not save a public copy. The original is safe in the app.'));
    } finally {
      if (mounted) setState(() => saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = S(widget.store.settings.english);
    final record = widget.record == null ? null :
        widget.store.records.where((r) => r.id == widget.record!.id).firstOrNull;
    final location = record?.publicLocation;
    final suggestedLocation = Platform.isAndroid
      ? PublicPdfService.downloadFolder
      : s.t('اختر مجلدًا من تطبيق الملفات', 'Choose a folder in Files');
    return WhitePanel(child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(children: [
          const Icon(Icons.folder_open_rounded, color: Brand.blue),
          const SizedBox(width: 9),
          Expanded(child: Text(s.t('مكان حفظ ملفات PDF', 'PDF file location'),
            style: const TextStyle(fontWeight: FontWeight.w800,
                color: Brand.navy))),
        ]),
        const SizedBox(height: 7),
        SelectableText(location ?? suggestedLocation,
          key: Key(record == null ? 'pdf-folder-path' : 'pdf-file-path'),
          textDirection: TextDirection.ltr,
          style: const TextStyle(fontWeight: FontWeight.w800,
              fontSize: 13, color: Brand.blue)),
        const SizedBox(height: 5),
        Text(location != null
          ? s.t('هذه آخر نسخة عامة محفوظة؛ قد تتغير إذا نقلتها من تطبيق الملفات.',
              'Last saved public copy. It may move if renamed in the Files app.')
          : Platform.isAndroid
              ? s.t(
                  'الملف الأصلي خاص داخل التطبيق. لحفظ نسخة تصل إليها التطبيقات الأخرى، اختر حفظ في التنزيلات.',
                  'The original is private. Save a copy in Downloads to access it from other apps.')
              : s.t(
                  'الملف الأصلي خاص داخل التطبيق. اختر حفظ نسخة في تطبيق الملفات وحدد المجلد.',
                  'The original is private. Choose Save to Files and select a folder.'),
          style: const TextStyle(fontSize: 11, color: Brand.muted)),
        if (record != null) ...[
          const SizedBox(height: 7),
          Align(alignment: AlignmentDirectional.centerStart,
            child: OutlinedButton.icon(
              key: const Key('pdf-save-to-downloads'),
              onPressed: saving ? null : () => _save(record),
              icon: const Icon(Icons.save_alt_rounded, size: 17),
              label: Text(s.t('حفظ نسخة في التنزيلات',
                  'Save copy to Downloads')),
            )),
        ],
      ],
    ));
  }
}
