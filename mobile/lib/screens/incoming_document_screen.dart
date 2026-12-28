import '../widgets/loading_popup.dart';
import '../core/strings.dart';
import 'dart:io';
import '../widgets/clean_3d_dialog.dart';
import 'package:flutter/material.dart';
import '../services/pdf_reading_session.dart';
import '../widgets/resumable_pdf_reader.dart';
import 'package:open_filex/open_filex.dart';
import 'package:printing/printing.dart';
import '../services/incoming_documents.dart';
import '../data/app_store.dart';
import '../services/office_text_reader.dart';
import '../services/office_conversion_service.dart';


/// Explicit, privacy-first choice between on-device preview and server conversion.
/// Server conversion is disabled on shared hosting unless explicitly enabled in a verified build.
class OfficePreviewChoice extends StatelessWidget {
  const OfficePreviewChoice({super.key, required this.english,
    required this.onLocal, required this.onExternal, required this.onServer});
  final bool english;
  final VoidCallback onLocal;
  final VoidCallback onExternal;
  final VoidCallback onServer;
  static const serverEnabled = bool.fromEnvironment('SCHOOLPDF_SERVER_CONVERSION_ENABLED', defaultValue: false);

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.all(18),
    child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Text(S(english).t('اختر طريقة عرض المستند', 'Choose how to view this document'),
        style: Theme.of(context).textTheme.titleLarge),
      const SizedBox(height: 14),
      Card(child: Padding(padding: const EdgeInsets.all(14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(S(english).t('١. على هذا الجهاز — خاص', '1. On this device — private'),
            style: const TextStyle(fontWeight: FontWeight.bold)),
          Text(S(english).t('بدون رفع الملف. اعرض النص داخل التطبيق، أو افتح الأصل بتطبيق متوافق مثبت. قد يختلف تنسيق المعاينة النصية.', 'No upload. View extracted text here, or open the original in a compatible installed app. Formatting in the text preview may differ.')),
          const SizedBox(height: 10),
          FilledButton(onPressed: onLocal,
            child: Text(S(english).t('معاينة على الجهاز', 'Preview on device'))),
          TextButton(onPressed: onExternal,
            child: Text(S(english).t('فتح في تطبيق آخر', 'Open in another app'))),
        ]))),
      const SizedBox(height: 10),
      Card(child: Padding(padding: const EdgeInsets.all(14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(S(english).t('٢. تحويل إلى PDF عبر الخادم', '2. Server PDF conversion'),
            style: const TextStyle(fontWeight: FontWeight.bold)),
          Text(serverEnabled
              ? S(english).t(
                  'بعد موافقتك الصريحة، سيُرفع هذا الملف عبر HTTPS لتحويله إلى PDF. لا ترفع ملفات حساسة.',
                  'With your explicit approval, this file will be uploaded over HTTPS for PDF conversion. Do not upload sensitive files.')
              : S(english).t(
                  'غير متاح على الاستضافة المشتركة الحالية. لن يتم رفع أي ملف. استخدم المعاينة على الجهاز أو تطبيق عرض متوافق.',
                  'Unavailable on the current shared hosting. No document will be uploaded. Use the on-device preview or a compatible viewer.')),
          const SizedBox(height: 10),
          FilledButton(onPressed: serverEnabled ? onServer : null,
            child: Text(serverEnabled
                ? S(english).t('تحويل عبر الخادم', 'Convert via server')
                : S(english).t('التحويل عبر الخادم غير متاح حاليًا', 'Server conversion unavailable'))),
        ]))),
    ]),
  );
}

class IncomingDocumentScreen extends StatefulWidget {
  const IncomingDocumentScreen({super.key, required this.path, required this.english, this.store});
  final String path;
  final bool english;
  final AppStore? store;

  @override
  State<IncomingDocumentScreen> createState() => _IncomingDocumentScreenState();
}

class _IncomingDocumentScreenState extends State<IncomingDocumentScreen> {
  bool localSelected = false;
  String? convertedPath;
  bool converting = false;
  String? conversionError;

  Future<void> convertWithConsent() async {
    final english = widget.english;
    final accepted = await showClean3DDialog<bool>(context: context, builder: (ctx) => AlertDialog(
      title: Text(S(english).t('هل توافق على رفع هذا المستند؟', 'Upload this document?')),
      content: Text(S(english).t('سيُرسل هذا المستند فقط عبر HTTPS للتحويل. يجب أن يحذف الخادم الملفات المؤقتة بعد التحويل. لا ترفع ملفات سرية. هل تريد المتابعة؟', 'Only this selected document will be sent over HTTPS for conversion. The server should delete temporary files after conversion. Do not upload confidential files. Continue?')),
      actions: [TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(S(english).t('إلغاء', 'Cancel'))),
        FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(S(english).t('أوافق على الرفع', 'I agree, upload')))],
    ));
    if (accepted != true || !mounted) return;
    setState(() { converting = true; conversionError = null; });
    try {
      final pdf = await OfficeConversionService.convert(widget.path);
      if (mounted) setState(() { convertedPath = pdf; localSelected = true; });
    } catch (_) {
      if (mounted) setState(() { conversionError = S(english).t('التحويل عبر الخادم غير متاح. يمكنك استخدام المعاينة على الجهاز.', 'Server conversion is unavailable. You can still use the on-device option.'); });
    } finally {
      if (mounted) setState(() => converting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final ext = IncomingDocuments.extension(widget.path);
    final file = File(widget.path);
    final english = widget.english;
    final path = widget.path;
    final title = S(english).t('فتح المستند', 'Open document');
    Widget content;
    if (convertedPath != null) {
      content = ResumablePdfReader(path: convertedPath!, english: english, store: widget.store);
    } else if (ext == 'pdf') {
      content = ResumablePdfReader(path: path, english: english, store: widget.store);
    } else if (const {'jpg','jpeg','png','webp'}.contains(ext)) {
      content = InteractiveViewer(child: Center(child: Image.file(file)));
    } else {
      if (const {'docx','xlsx','pptx'}.contains(ext)) {
        content = FutureBuilder<String>(
          future: OfficeTextReader.read(path),
          builder: (context, snapshot) {
            if (!snapshot.hasData && !snapshot.hasError) {
              return const LoadingPopup(active:true,child:SizedBox.expand());
            }
            if (snapshot.hasError) {
              return Center(child: Padding(
                padding: const EdgeInsets.all(24),
                child: Text(S(english).t('تعذرت معاينة ملف Office: ${snapshot.error}', 'Could not preview this Office file: ${snapshot.error}')),
              ));
            }
            return ListView(padding: const EdgeInsets.all(20), children: [
              const SizedBox(height: 8),
              FilledButton.icon(
                onPressed: () async {
                  final result = await OpenFilex.open(path);
                  if (!context.mounted) return;
                  if (result.type != ResultType.done) {
                    ScaffoldMessenger.of(context).showSnackBar(SnackBar(
                      content: Text(S(english).t('لا يوجد تطبيق متوافق لعرض المستند على هذا الجهاز.', 'No compatible document viewer is available on this device.')),
                    ));
                  }
                },
                icon: const Icon(Icons.open_in_new),
                label: Text(S(english).t('عرض التنسيق الأصلي في تطبيق متوافق', 'View original formatting in a compatible app')),
              ),
              Text(S(english).t('معاينة نصية فقط؛ تنسيق ملف Office الأصلي غير محفوظ.', 'Text-only preview. Original Office formatting is not preserved.'),
                style: const TextStyle(fontWeight: FontWeight.bold)),
              const SizedBox(height: 14),
              SelectableText(snapshot.data!),
            ]);
          },
        );
      } else {
        content = Center(child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Text(S(english).t('مستندات Office القديمة تحتاج تطبيق عرض متوافق.', 'Legacy Office documents require a compatible viewer.'),
              textAlign: TextAlign.center),
            const SizedBox(height: 16),
            FilledButton.icon(
              onPressed: () async {
                final result = await OpenFilex.open(path);
                if (!context.mounted) return;
                if (result.type != ResultType.done) {
                  ScaffoldMessenger.of(context).showSnackBar(SnackBar(
                    content: Text(S(english).t('لا يوجد تطبيق عرض متوافق مثبت', 'No compatible viewer installed')),
                  ));
                }
              },
              icon: const Icon(Icons.open_in_new),
              label: Text(S(english).t('فتح المستند الأصلي', 'Open original document')),
            ),
          ]),
        ));
      }
    }
    if (const {'doc','docx','xls','xlsx','ppt','pptx'}.contains(ext) && !localSelected && convertedPath == null) {
      content = converting ? const LoadingPopup(active:true,child:SizedBox.expand()) : SingleChildScrollView(child: Column(children: [
        if (conversionError != null) Padding(padding: const EdgeInsets.all(12), child: Text(conversionError!)),
        OfficePreviewChoice(
        english: english,
        onLocal: () => setState(() => localSelected = true),
        onServer: convertWithConsent,
        onExternal: () async {
          final result = await OpenFilex.open(path);
          if (!mounted || result.type == ResultType.done) return;
          ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(
            S(english).t('لا يوجد تطبيق عرض متوافق مثبت', 'No compatible viewer installed'))));
        },
      )]));
    }
    return PopScope(
      onPopInvokedWithResult: (didPop, _) {
        if (didPop && (ext == 'pdf' || convertedPath != null)) {
          PdfReadingSession.leave();
        }
      },
      child: Scaffold(
      appBar: AppBar(title: Text(title), actions: [
        // PdfPreview previously provided sharing by default. Preserve it.
        if (ext == 'pdf' || convertedPath != null)
          IconButton(
            tooltip: S(english).t('مشاركة', 'Share'),
            icon: const Icon(Icons.share_outlined),
            onPressed: () async {
              final pdf = File(convertedPath ?? path);
              try {
                await Printing.sharePdf(
                  bytes: await pdf.readAsBytes(),
                  filename: pdf.uri.pathSegments.last,
                );
              } catch (_) {
                if (!context.mounted) return;
                ScaffoldMessenger.of(context).showSnackBar(SnackBar(
                  content: Text(S(english).t('حدث خطأ. جرّب مرة أخرى.',
                    'Something went wrong. Please retry.')),
                ));
              }
            },
          ),
      ]),
      body: FutureBuilder<bool>(
        future: file.exists(),
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return const LoadingPopup(active:true,child:SizedBox.expand());
          }
          if (snapshot.data != true || ext == null) {
            return Center(child: Text(S(english).t('الملف غير موجود أو غير مدعوم', 'File unavailable or unsupported')));
          }
          return content;
        },
      ),
    ));
  }
}
