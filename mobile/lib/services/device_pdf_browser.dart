import 'package:flutter/services.dart';

/// Android Storage Access Framework: only folders/files explicitly selected
/// by the user are visible. Never request MANAGE_EXTERNAL_STORAGE.
class DevicePdfBrowser {
  static const _channel = MethodChannel(
    'com.fiftysols.schoolpdf/pdf_browser');

  static Future<String?> chooseFolder() =>
      _channel.invokeMethod<String>('chooseFolder');

  static Future<String?> pickPdf() =>
      _channel.invokeMethod<String>('pickPdf');

  static Future<List<DevicePdfNode>> roots() async {
    final result = await _channel.invokeMethod<List<dynamic>>('listRoots');
    return (result ?? []).map(DevicePdfNode.fromPlatform).toList();
  }

  static Future<List<DevicePdfNode>> children(DevicePdfNode folder) async {
    final result = await _channel.invokeMethod<List<dynamic>>(
      'listChildren', {'rootUri': folder.rootUri, 'id': folder.id});
    return (result ?? []).map(DevicePdfNode.fromPlatform).toList();
  }

  static Future<String> openPdf(DevicePdfNode file) async {
    final path = await _channel.invokeMethod<String>(
      'openPdf', {'rootUri': file.rootUri, 'id': file.id});
    if (path == null || path.isEmpty) {
      throw StateError('Document could not be opened.');
    }
    return path;
  }
}

class DevicePdfNode {
  const DevicePdfNode({
    required this.rootUri,
    required this.id,
    required this.name,
    required this.directory,
    required this.modified,
  });

  final String rootUri;
  final String id;
  final String name;
  final bool directory;
  final DateTime? modified;

  static DevicePdfNode fromPlatform(dynamic value) {
    final m = Map<dynamic, dynamic>.from(value as Map);
    final milliseconds = (m['modified'] as num?)?.toInt() ?? 0;
    return DevicePdfNode(
      rootUri: (m['rootUri'] ?? '').toString(),
      id: (m['id'] ?? '').toString(),
      name: (m['name'] ?? 'Folder').toString(),
      directory: m['directory'] == true,
      modified: milliseconds > 0
          ? DateTime.fromMillisecondsSinceEpoch(milliseconds)
          : null,
    );
  }

  /// Most recently modified folders or files come first.
  static List<DevicePdfNode> newestFirst(Iterable<DevicePdfNode> values) =>
      values.toList()..sort((a, b) {
        final dates = (b.modified?.millisecondsSinceEpoch ?? 0)
            .compareTo(a.modified?.millisecondsSinceEpoch ?? 0);
        return dates != 0 ? dates : a.name.compareTo(b.name);
      });
}
