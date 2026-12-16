import 'loading_popup.dart';
import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:pdfx/pdfx.dart';

import '../core/strings.dart';
import '../services/pdf_reading_session.dart';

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
  });

  final String path;
  final bool english;
  final String? recordId;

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
    } catch (_) {
      if (mounted) {
        setState(() => _error = _t(
          'تعذر فتح ملف PDF. تأكد أن الملف متاح وغير تالف.',
          'Cannot open this PDF. Check that the file is available and valid.'));
      }
    }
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
        child: Text(_error!, textAlign: TextAlign.center),
      ));
    }
    if (_controller == null) {
      return const LoadingPopup(active:true,child:SizedBox.expand());
    }
    return LoadingPopup(active:!_viewerReady,child:Column(children: [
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
        onDocumentError: (_) {
          if (mounted) {
            setState(() => _error = _t(
              'تعذر عرض صفحات هذا الملف.', 'Could not render PDF pages.'));
          }
        },
      )),
    ]));
  }
}
