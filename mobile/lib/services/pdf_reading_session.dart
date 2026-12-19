import 'dart:convert';
import 'dart:io';

import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// The most recently read PDF is private to this installation. It is never
/// uploaded and the pointer is not a general-purpose filesystem browser.
class PdfReadingPosition {
  const PdfReadingPosition({
    required this.path,
    required this.sourcePath,
    required this.page,
    required this.active,
    this.recordId,
  });

  final String path;
  final String sourcePath;
  final int page; // 1-based
  final bool active;
  final String? recordId;

  Map<String, Object?> toJson() => {
    'path': path,
    'source_path': sourcePath,
    'page': page,
    'active': active,
    'record_id': recordId,
  };

  static PdfReadingPosition? fromJson(Object? value) {
    if (value is! Map) return null;
    final path = value['path'];
    final source = value['source_path'];
    final page = value['page'];
    if (path is! String || path.isEmpty ||
        source is! String || source.isEmpty ||
        page is! int || page < 1) return null;
    return PdfReadingPosition(
      path: path, sourcePath: source, page: page,
      active: value['active'] == true,
      recordId: value['record_id'] is String
          ? value['record_id'] as String : null,
    );
  }

  PdfReadingPosition copyWith({int? page, bool? active}) =>
      PdfReadingPosition(
        path: path, sourcePath: sourcePath,
        page: page ?? this.page, active: active ?? this.active,
        recordId: recordId,
      );
}

class PdfReadingSession {
  static const key = 'schoolpdf_pdf_reader_position_v1';
  static const maxPdfBytes = 250 * 1024 * 1024;

  static Future<PdfReadingPosition?> latest() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(key);
    if (raw == null) return null;
    try {
      final position = PdfReadingPosition.fromJson(jsonDecode(raw));
      if (position != null && await File(position.path).exists()) {
        return position;
      }
    } catch (_) {
      // Broken or missing session must not prevent offline PDF scanning.
    }
    await prefs.remove(key);
    return null;
  }

  static Future<PdfReadingPosition?> active() async {
    final saved = await latest();
    return saved?.active == true ? saved : null;
  }

  static bool _within(String file, String directory) {
    final absoluteFile = p.normalize(p.absolute(file));
    final absoluteRoot = p.normalize(p.absolute(directory));
    return p.isWithin(absoluteRoot, absoluteFile);
  }

  /// Cache-backed Android SAF and incoming-file copies may vanish after the
  /// operating system clears cache. Keep only the latest opened external PDF
  /// in application support storage. Generated PDFs are not duplicated.
  static Future<PdfReadingPosition> start(String sourcePath, {
    String? recordId,
    Directory? documentsDirectory,
    Directory? supportDirectory,
  }) async {
    final file = File(sourcePath);
    if (!await file.exists() ||
        p.extension(sourcePath).toLowerCase() != '.pdf') {
      throw const FileSystemException('PDF is unavailable');
    }
    final bytes = await file.length();
    if (bytes == 0) throw const FormatException('PDF is empty');
    if (bytes > maxPdfBytes) {
      throw const FileSystemException('PDF exceeds 250 MiB');
    }
    final old = await latest();
    final docs = documentsDirectory ?? await getApplicationDocumentsDirectory();
    final support = supportDirectory ?? await getApplicationSupportDirectory();
    final stable = _within(sourcePath, docs.path) ||
        _within(sourcePath, support.path);
    var targetPath = sourcePath;
    if (!stable) {
      final folder = Directory(p.join(support.path, 'schoolpdf', 'reader'));
      await folder.create(recursive: true);
      final target = File(p.join(folder.path, 'last-selected.pdf'));
      // Never delete a source if the picker itself supplied the stored path.
      if (p.normalize(p.absolute(sourcePath)) !=
          p.normalize(p.absolute(target.path))) {
        final staging = File('${target.path}.part');
        try {
          await file.copy(staging.path);
          final copiedBytes = await staging.length();
          if (copiedBytes != bytes) {
            throw const FileSystemException('PDF changed or copy is incomplete');
          }
          if (await target.exists()) await target.delete();
          await staging.rename(target.path);
        } finally {
          if (await staging.exists()) await staging.delete();
        }
      }
      targetPath = target.path;
    }

    // A cold restart passes the durable support-storage path, while a fresh
    // system-picker copy has a different transient source. Never carry a page
    // number over to an unrelated PDF copied into the same staging filename.
    final sameFile = old != null &&
        (old.sourcePath == sourcePath ||
         (stable && old.path == sourcePath));
    final position = PdfReadingPosition(
      path: targetPath, sourcePath: sourcePath,
      page: sameFile ? old.page : 1,
      active: true, recordId: recordId,
    );
    await _save(position);
    return position;
  }

  static Future<void> setPage(String activePath, int page) async {
    if (page < 1) return;
    final old = await latest();
    if (old == null || old.path != activePath || !old.active ||
        old.page == page) return;
    await _save(old.copyWith(page: page));
  }

  static Future<void> leave({String? expectedPath}) async {
    final old = await latest();
    if (old != null && old.active &&
        (expectedPath == null || old.path == expectedPath)) {
      // Keep the last page for an intentional reopen, but do not force the
      // viewer to reappear after the user deliberately pressed Back.
      await _save(old.copyWith(active: false));
    }
  }

  static Future<void> clearForProfileDeletion({
    Directory? supportDirectory,
  }) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(key);
    final support = supportDirectory ?? await getApplicationSupportDirectory();
    final folder = Directory(p.join(support.path, 'schoolpdf', 'reader'));
    if (await folder.exists()) await folder.delete(recursive: true);
  }

  static Future<void> _save(PdfReadingPosition state) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(key, jsonEncode(state.toJson()));
  }
}
