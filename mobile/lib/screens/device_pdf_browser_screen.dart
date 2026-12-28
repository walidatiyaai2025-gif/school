import '../widgets/loading_popup.dart';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../core/strings.dart';
import '../services/device_pdf_browser.dart';
import '../data/app_store.dart';
import '../services/ads_service.dart';
import 'incoming_document_screen.dart';

/// Private PDF library. Uses SAF persisted folder grants rather than broad
/// storage access, and renders selected PDFs inside School PDF.
class DevicePdfBrowserScreen extends StatefulWidget {
  const DevicePdfBrowserScreen({super.key, required this.english, this.active=true, this.store});
  final bool english,active;
  final AppStore? store;

  @override
  State<DevicePdfBrowserScreen> createState() => _DevicePdfBrowserScreenState();
}

class _DevicePdfBrowserScreenState extends State<DevicePdfBrowserScreen> {
  static const _recentRootKey = 'schoolpdf_recent_browse_root_v1';
  List<DevicePdfNode> _roots = [];
  List<DevicePdfNode> _items = [];
  final List<DevicePdfNode> _path = [];
  bool _busy = Platform.isAndroid;
  String? _error;
  String? _recentRoot;

  String _t(String ar, String en) => S(widget.english).t(ar, en);

  @override
  void initState() {
    super.initState();
    if (Platform.isAndroid) _refreshRoots();
  }

  Future<void> _refreshRoots() async {
    setState(() { _busy = true; _error = null; });
    try {
      final prefs = await SharedPreferences.getInstance();
      final roots = DevicePdfNode.newestFirst(await DevicePdfBrowser.roots());
      final recent = prefs.getString(_recentRootKey);
      if (!mounted) return;
      roots.sort((a, b) {
        if (a.rootUri == recent) return -1;
        if (b.rootUri == recent) return 1;
        return (b.modified?.millisecondsSinceEpoch ?? 0)
            .compareTo(a.modified?.millisecondsSinceEpoch ?? 0);
      });
      setState(() {
        _roots = roots;
        _recentRoot = recent;
        _path.clear();
        _items = [];
      });
    } catch (_) {
      if (mounted) setState(() => _error = _t(
        'تعذر الوصول للمجلدات المسموح بها على هذا الجهاز.',
        'The selected folders are unavailable on this device.'));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _openFolder(DevicePdfNode folder) async {
    if (_busy) return;
    setState(() { _busy = true; _error = null; });
    try {
      final children = DevicePdfNode.newestFirst(
        await DevicePdfBrowser.children(folder));
      if (!mounted) return;
      if (_path.isEmpty) {
        _recentRoot = folder.rootUri;
        final prefs = await SharedPreferences.getInstance();
        await prefs.setString(_recentRootKey, folder.rootUri);
      }
      if (!mounted) return;
      setState(() { _path.add(folder); _items = children; });
    } catch (_) {
      if (mounted) setState(() => _error = _t(
        'المجلد غير متاح. يمكنك اختيار المجلد مرة أخرى.',
        'Folder access is unavailable. Select it again.'));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _up() async {
    if (_path.length <= 1) return _refreshRoots();
    final parent = _path[_path.length - 2];
    setState(() => _path.removeLast());
    // Reload in place without adding the parent twice.
    setState(() { _busy = true; _error = null; });
    try {
      final items = await DevicePdfBrowser.children(parent);
      if (mounted) setState(() =>
          _items = DevicePdfNode.newestFirst(items));
    } catch (_) {
      if (mounted) setState(() => _error = _t(
        'تعذرت قراءة المجلد.', 'Could not read folder.'));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _addFolder() async {
    if (_busy) return;
    try {
      final selected = await DevicePdfBrowser.chooseFolder();
      if (selected != null && mounted) await _refreshRoots();
    } on PlatformException {
      if (mounted) setState(() => _error = _t(
        'تعذر منح إذن المجلد. حاول اختيار مجلد آخر.',
        'Folder permission was not granted. Try another folder.'));
    }
  }

  Future<void> _pickPdf() async {
    if (_busy) return;
    try {
      final path = await DevicePdfBrowser.pickPdf();
      if (path != null && mounted) await _preview(path);
    } on PlatformException catch (error) {
      if (mounted) setState(() => _error = _pdfOpenError(error));
    }
  }

  Future<void> _openPdf(DevicePdfNode file) async {
    if (_busy) return;
    setState(() { _busy = true; _error = null; });
    try {
      final path = await DevicePdfBrowser.openPdf(file);
      if (mounted) await _preview(path);
    } catch (error) {
      if (mounted) setState(() => _error = _pdfOpenError(error));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  String _pdfOpenError(Object error) =>
      error is PlatformException && error.code == 'PDF_TOO_LARGE'
      ? _t('الملف أكبر من 250 ميبي بايت. افتحه في قارئ PDF آخر.',
          'This file exceeds 250 MiB. Open it in another PDF reader.')
      : _t('تعذر فتح PDF المحدد. تأكد من تنزيله وإتاحة الوصول إليه.',
          'Unable to open the selected PDF. Check that it is downloaded and accessible.');

  Future<void> _preview(String path) =>
      Navigator.of(context).push(MaterialPageRoute<void>(
        builder: (_) => IncomingDocumentScreen(
          path: path, english: widget.english, store: widget.store)));

  @override
  Widget build(BuildContext context) {
    if (Platform.isIOS) {
      return SafeArea(child: Column(children: [
        if (widget.store != null) SchoolBanner(key:const Key('pdf-tab-top-banner'),store:widget.store!),
        Expanded(child: Center(child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            const Icon(Icons.picture_as_pdf_rounded, size: 56, color: Color(0xFFE34B52)),
            const SizedBox(height: 14),
            Text(_t('ملفات PDF على الآيفون', 'PDFs on this iPhone'),
              style: Theme.of(context).textTheme.titleLarge, textAlign: TextAlign.center),
            const SizedBox(height: 8),
            Text(_t('اختر أي ملف PDF من تطبيق الملفات أو iCloud وسيفتح داخل School PDF.',
                'Choose any PDF from Files or iCloud and it will open inside School PDF.'),
              textAlign: TextAlign.center),
            if (_error != null) Padding(padding: const EdgeInsets.only(top: 12),
              child: Text(_error!, style: const TextStyle(color: Colors.red), textAlign: TextAlign.center)),
            const SizedBox(height: 18),
            FilledButton.icon(
              key: const Key('ios-pdf-pick-file'),
              onPressed: _busy ? null : _pickPdf,
              icon: const Icon(Icons.folder_open_rounded),
              label: Text(_t('اختيار PDF من الملفات', 'Choose PDF from Files')),
            ),
          ]),
        ))),
      ]));
    }
    final viewing = _path.isNotEmpty;
    final entries = viewing ? _items : _roots;
    return LoadingPopup(active:widget.active&&_busy,child:SafeArea(child: Column(children: [
      if (widget.store != null) SchoolBanner(key:const Key('pdf-tab-top-banner'),store:widget.store!),
      Padding(
        padding: const EdgeInsets.fromLTRB(12, 8, 12, 5),
        child: Row(children: [
          if (viewing)
            IconButton(
              key: const Key('pdf-browser-back'),
              onPressed: _busy ? null : _up,
              icon: const Icon(Icons.arrow_back),
            ),
          Expanded(child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(viewing ? _path.last.name :
                _t('ملفات PDF على الجهاز', 'PDFs on this device'),
                overflow: TextOverflow.ellipsis,
                style: Theme.of(context).textTheme.titleMedium),
              Text(_t('المجلدات التي اخترتها فقط • أحدث الملفات أولًا',
                'Your allowed folders only • newest files first'),
                maxLines: 2,
                style: Theme.of(context).textTheme.bodySmall),
            ],
          )),
          IconButton(
            tooltip: _t('تحديث', 'Refresh'),
            onPressed: _busy ? null :
                viewing ? () => _reloadCurrent() : _refreshRoots,
            icon: const Icon(Icons.refresh)),
        ]),
      ),
      Padding(
        padding: const EdgeInsets.symmetric(horizontal: 12),
        child: Row(children: [
          Expanded(child: FilledButton.icon(
            key: const Key('pdf-browser-add-folder'),
            onPressed: _busy ? null : _addFolder,
            icon: const Icon(Icons.create_new_folder_outlined, size: 18),
            label: Text(_t('إضافة مجلد', 'Add folder'),
              maxLines: 1, overflow: TextOverflow.ellipsis),
          )),
          const SizedBox(width: 8),
          Expanded(child: OutlinedButton.icon(
            key: const Key('pdf-browser-pick-file'),
            onPressed: _busy ? null : _pickPdf,
            icon: const Icon(Icons.picture_as_pdf_outlined, size: 18),
            label: Text(_t('فتح PDF', 'Open PDF'),
              maxLines: 1, overflow: TextOverflow.ellipsis),
          )),
        ]),
      ),
      if (_error != null) Padding(
        padding: const EdgeInsets.all(8),
        child: Text(_error!, style: const TextStyle(color: Colors.red)),
      ),
      Expanded(child: entries.isEmpty && !_busy
        ? Center(child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 22),
          child: Text(viewing
            ? _t('لا توجد ملفات PDF أو مجلدات متاحة هنا.',
                'No PDFs or accessible subfolders here.')
            : _t('اضغط «إضافة مجلد» وحدد مجلدًا من مدير ملفات أندرويد. لا يمكن اختيار جذور التخزين أو جذر التنزيلات على بعض الإصدارات.',
                'Tap Add folder to grant access through Android Files. Android restricts selecting storage and Downloads roots.'),
            textAlign: TextAlign.center),
        ))
        : ListView.builder(
          key: const Key('pdf-browser-list'),
          itemCount: entries.length,
          itemBuilder: (context, i) {
            final node = entries[i];
            return ListTile(
              key: Key('pdf-node-${node.id}'),
              leading: Icon(node.directory ?
                  Icons.folder_rounded : Icons.picture_as_pdf_rounded,
                color: node.directory ?
                  const Color(0xFF1687DE) : const Color(0xFFE34B52)),
              title: Text(node.name,
                maxLines: 1, overflow: TextOverflow.ellipsis),
              subtitle: Text([
                if (!viewing && node.rootUri == _recentRoot)
                  _t('آخر مجلد تم فتحه', 'Most recently opened folder'),
                if (node.modified != null)
                  '${node.modified!.year}-${node.modified!.month.toString().padLeft(2, '0')}-${node.modified!.day.toString().padLeft(2, '0')}',
              ].join(' • ')),
              trailing: Icon(node.directory
                  ? Icons.chevron_right : Icons.visibility_outlined),
              enabled: !_busy,
              onTap: node.directory ? () => _openFolder(node)
                  : () => _openPdf(node),
            );
          },
        )),
      Padding(
        padding: const EdgeInsets.fromLTRB(12, 4, 12, 9),
        child: Text(_t(
          'لفتح ملفات PDF تلقائيًا: من مدير ملفات أندرويد افتح PDF ثم اختر School PDF ← دائمًا، إذا ظهر هذا الاختيار.',
          'To make School PDF your PDF viewer: open a PDF from Android Files and choose School PDF → Always, when offered.'),
          textAlign: TextAlign.center,
          style: Theme.of(context).textTheme.bodySmall),
      ),
    ])));
  }

  Future<void> _reloadCurrent() async {
    if (_path.isEmpty) return _refreshRoots();
    final folder = _path.last;
    setState(() { _busy = true; _error = null; });
    try {
      final children = await DevicePdfBrowser.children(folder);
      if (mounted) setState(() =>
          _items = DevicePdfNode.newestFirst(children));
    } catch (_) {
      if (mounted) setState(() => _error = _t(
        'تعذرت قراءة المجلد.', 'Could not read folder.'));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }
}
