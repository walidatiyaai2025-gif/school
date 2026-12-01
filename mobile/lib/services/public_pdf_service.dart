import 'dart:io';
import 'package:flutter/services.dart';
import '../data/models.dart';

/// A verified, user-visible copy stored through Android MediaStore.
/// Does not grant broad storage permissions and never exposes the app-private
/// original path to third-party apps.
class PublicPdfCopy {
  const PublicPdfCopy({required this.location, required this.uri});
  final String location;
  final String uri;

  factory PublicPdfCopy.fromPlatform(Map<Object?, Object?> raw) {
    final location = raw['location'];
    final uri = raw['uri'];
    if (location is! String || !location.startsWith('Download/SchoolPDF/') ||
        uri is! String || !uri.startsWith('content://')) {
      throw const FormatException('Public PDF export was not confirmed');
    }
    return PublicPdfCopy(location: location, uri: uri);
  }
}

class PublicPdfService {
  static const downloadFolder = 'Download/SchoolPDF';
  static const MethodChannel _channel =
      MethodChannel('com.fiftysols.schoolpdf/public_pdf');

  /// Returns null on iOS or pre-Android-10: the user may still use Share/Export.
  /// On Android 10+, MediaStore provides a public Downloads copy accessible
  /// through the system Files app without READ/WRITE storage permissions.
  static Future<PublicPdfCopy?> saveToDownloads(PdfRecord record) async {
    if (!Platform.isAndroid) return null;
    try {
      final response = await _channel.invokeMethod<Map<Object?, Object?>>(
          'saveToDownloads', {'path': record.path});
      if (response == null) throw const FormatException('No save confirmation');
      return PublicPdfCopy.fromPlatform(response);
    } on PlatformException catch (error) {
      if (error.code == 'UNSUPPORTED_ANDROID_VERSION') return null;
      rethrow;
    }
  }
}
