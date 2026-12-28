import 'loading_popup.dart';
import 'dart:async';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:pdfx/pdfx.dart';
import 'package:open_filex/open_filex.dart';

import '../core/strings.dart';
import '../services/pdf_reading_session.dart';
import '../data/app_store.dart';
import '../services/ads_service.dart';

/// Consistent one-based page numbering across the reader, dialog and storage.
class PdfPageTarget {
  static int? parse(String text, int count) {
    // Accept Western, Arabic-Indic and Eastern Arabic/Persian numerals.
    final digits = text.trim().replaceAllMapped(
      RegExp(r'[٠-٩۰-۹]'), (match) {
        final code = match.group(0)!.codeUnitAt(0);
        final value = code >= 0x06F0 ? code - 0x06F0 : code - 0x0660;
        return value.toString();
      });
    final page = int.tryParse(digits);
    if (page == null || page < 1 || count < 1 || page > count) {
      return null;
    }
    return page;
  }
}

/// Offline reader for generated PDFs and files opened through Android SAF.
/// Keeps the original PDF UI layout; adds page navigation and session recovery.
class ResumablePdfReader extends StatefulWidget {
  const ResumablePdfReader({
    super.key,
    required this.path,
    required this.english,
    this.recordId,
    this.store,
  });

  final String path;
  final bool english;
  final String? recordId;
  final AppStore? store;

  @override
  State<ResumablePdfReader> createState() => _ResumablePdfReaderState();
}

class _ResumablePdfReaderState extends State<ResumablePdfReader>
    with WidgetsBindingObserver {
  PdfControllerPinch? _controller;
  String? _stablePath;
  String? _error;
  int _page = 1;
  int _pageCount = 0;
  bool _viewerReady = false;
  Future<void> _writes = Future<void>.value();

  String _t(String ar, String en) => S(widget.english).t(ar, en);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    unawaited(_open());
  }

  Future<void> _open() async {
    try {
      final position = await PdfReadingSession.start(
        widget.path, recordId: widget.recordId);
      _stablePath = position.path;
      final document = await PdfDocument.openFile(position.path);
      if (!mounted) {
        await document.close();
        return;
      }
      final count = document.pagesCount;
      if (count < 1) {
        await document.close();
        throw const FormatException('PDF contains no pages');
      }
      final page = position.page.clamp(1, count).toInt();
      final controller = PdfControllerPinch(
        document: Future<PdfDocument>.value(document),
        initialPage: page,
      );
      setState(() {
        _stablePath = position.path;
        _controller = controller;
        _pageCount = count;
        _page = page;
      });
      _queueSave(page);
    } catch (error) {
      _showFailure(error);
    }
  }

  void _showFailure(Object error) {
    if (!mounted) return;
    final details = error.toString().toLowerCase();
    final message = details.contains('250 mib')
        ? _t('الملف أكبر من 250 ميبي بايت. افتحه في قارئ PDF آخر.',
             'This file exceeds 250 MiB. Open it in another PDF reader.')
        : details.contains('password') || details.contains('encrypted')
        ? _t('قد يكون الملف محميًا بكلمة مرور. افتحه في قارئ يدعم الملفات المحمية.',
             'This PDF may be password protected. Open it in a reader that supports protected files.')
        : details.contains('empty') || details.contains('no pages')
        ? _t('الملف فارغ أو لا يحتوي على صفحات.',
             'This PDF is empty or contains no pages.')
        : _t('تعذر فتح ملف PDF. قد يكون غير مكتمل أو غير مدعوم في القارئ الداخلي.',
             'Cannot open this PDF. It may be incomplete or unsupported by the built-in reader.');
    final path = _stablePath;
    if (path != null) {
      // Do not resume a document whose renderer could not open it.
      unawaited(PdfReadingSession.leave(expectedPath: path).catchError((Object _) {}));
    }
    setState(() { _error = message; _viewerReady = false; });
  }

  Future<void> _retry() async {
    _controller?.dispose();
    setState(() {
      _controller = null;
      _error = null;
      _stablePath = null;
      _viewerReady = false;
    });
    await _open();
  }

  Future<void> _openExternal() async {
    try {
      final stable = _stablePath;
      final path = stable != null && await File(stable).exists()
          ? stable : widget.path;
      final result = await OpenFilex.open(path, type: 'application/pdf');
      if (result.type == ResultType.done) return;
    } catch (_) {
      // A missing or incompatible external viewer must not crash the reader.
    }
    if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(
      content: Text(_t('تعذر فتح الملف في تطبيق آخر. تأكد من وجود قارئ PDF متوافق.',
        'Unable to open this file in another app. Check that a compatible PDF reader is installed.')),
    ));
  }

  void _queueSave(int page) {
    final path = _stablePath;
    if (path == null) return;
    _writes = _writes.then((_) =>
        PdfReadingSession.setPage(path, page)).catchError((Object _) {});
  }

  void _pageChanged(int page) {
    if (!mounted || page < 1 || page > _pageCount) return;
    if (page != _page) setState(() => _page = page);
    _queueSave(page);
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.inactive ||
        state == AppLifecycleState.paused ||
        state == AppLifecycleState.detached) {
      _queueSave(_page);
    }
  }

  Future<void> _goTo(int page) async {
    if (!_viewerReady || _controller == null || page < 1 || page > _pageCount) return;
    _controller!.jumpToPage(page);
    _pageChanged(page);
  }

  Future<void> _showPagePicker() async {
    if (!_viewerReady || _controller == null || _pageCount < 1) return;
    final field = TextEditingController(text: '$_page');
    String? error;
    final selected = await showDialog<int>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (ctx, update) {
          void submit() {
            final page = PdfPageTarget.parse(field.text, _pageCount);
            if (page == null) {
              update(() => error = _t(
                'أدخل رقم صفحة من 1 إلى $_pageCount.',
                'Enter a page between 1 and $_pageCount.'));
            } else {
              Navigator.of(ctx).pop(page);
            }
          }
          return AlertDialog(
            title: Text(_t('انتقل إلى صفحة', 'Go to page')),
            content: TextField(
              key: const Key('pdf-reader-page-input'),
              controller: field,
              autofocus: true,
              keyboardType: TextInputType.number,
              inputFormatters: [FilteringTextInputFormatter.allow(
                RegExp(r'[0-9٠-٩۰-۹]'))],
              maxLength: 6,
              decoration: InputDecoration(
                labelText: _t('رقم الصفحة', 'Page number'),
                helperText: '1 - $_pageCount',
                errorText: error,
              ),
              onSubmitted: (_) => submit(),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(ctx).pop(),
                child: Text(_t('إلغاء', 'Cancel')),
              ),
              FilledButton(
                key: const Key('pdf-reader-page-confirm'),
                onPressed: submit,
                child: Text(_t('انتقال', 'Go')),
              ),
            ],
          );
        },
      ),
    );
    // Dispose after the dialog has been removed and its TextField is gone.
    WidgetsBinding.instance.addPostFrameCallback((_) => field.dispose());
    if (selected != null && mounted) await _goTo(selected);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _queueSave(_page);
    _controller?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (_error != null) {
      return Center(child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Text(_error!, textAlign: TextAlign.center),
          const SizedBox(height: 16),
          FilledButton.icon(
            onPressed: _retry,
            icon: const Icon(Icons.refresh),
            label: Text(_t('إعادة المحاولة', 'Retry')),
          ),
          TextButton.icon(
            onPressed: _openExternal,
            icon: const Icon(Icons.open_in_new),
            label: Text(_t('فتح في تطبيق آخر', 'Open in another app')),
          ),
        ]),
      ));
    }
    if (_controller == null) {
      return const LoadingPopup(active:true,child:SizedBox.expand());
    }
    return LoadingPopup(active:!_viewerReady,child:Column(children: [
      if (widget.store != null) SchoolBanner(key:const Key('pdf-viewer-top-banner'),store:widget.store!),
      Container(
        padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 3),
        child: Row(mainAxisAlignment: MainAxisAlignment.center, children: [
          IconButton(
            key: const Key('pdf-reader-first-page'),
            tooltip: _t('الصفحة الأولى', 'First page'),
            onPressed: _viewerReady && _page > 1 ? () => _goTo(1) : null,
            icon: const Icon(Icons.first_page),
          ),
          IconButton(
            key: const Key('pdf-reader-prev-page'),
            tooltip: _t('الصفحة السابقة', 'Previous page'),
            onPressed: _viewerReady && _page > 1 ? () => _goTo(_page - 1) : null,
            icon: const Icon(Icons.chevron_left),
          ),
          Expanded(child: TextButton.icon(
            key: const Key('pdf-reader-go-to-page'),
            onPressed: _viewerReady ? _showPagePicker : null,
            icon: const Icon(Icons.pin_drop_outlined, size: 18),
            label: Text(
              _t('صفحة $_page / $_pageCount', 'Page $_page / $_pageCount'),
              key: const Key('pdf-reader-page-indicator'),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          )),
          IconButton(
            key: const Key('pdf-reader-next-page'),
            tooltip: _t('الصفحة التالية', 'Next page'),
            onPressed: _viewerReady && _page < _pageCount
                ? () => _goTo(_page + 1) : null,
            icon: const Icon(Icons.chevron_right),
          ),
          IconButton(
            key: const Key('pdf-reader-last-page'),
            tooltip: _t('الصفحة الأخيرة', 'Last page'),
            onPressed: _viewerReady && _page < _pageCount
                ? () => _goTo(_pageCount) : null,
            icon: const Icon(Icons.last_page),
          ),
        ]),
      ),
      Expanded(child: PdfViewPinch(
        key: const Key('pdf-reader-view'),
        controller: _controller!,
        onDocumentLoaded: (_) {
          if (mounted) setState(() => _viewerReady = true);
        },
        onPageChanged: _pageChanged,
        onDocumentError: _showFailure,
      )),
    ]));
  }
}
