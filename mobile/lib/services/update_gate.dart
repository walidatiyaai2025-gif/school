import 'dart:convert';
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:package_info_plus/package_info_plus.dart';

/// Server-controlled minimum build. Default 0 until signed AAB is live.
class UpdateGate {
  static const api = String.fromEnvironment('SCHOOLPDF_API_BASE',
      defaultValue: 'https://sclpdf.50sols.com/api');
  static final playStoreUrl = Uri.parse(
      'https://play.google.com/store/apps/details?id=com.fiftysols.schoolpdf');

  static bool requiresUpdate(Object? payload, int currentBuild) {
    if (payload is! Map || payload['updates'] is! Map) return false;
    final raw = (payload['updates'] as Map)['min_android_build'];
    final minimum = raw is int ? raw : 0;
    return minimum > 0 && currentBuild > 0 && currentBuild < minimum;
  }

  /// Null = network unavailable, not an authoritative clearance of an update.
  static Future<bool?> check() async {
    if (!Platform.isAndroid) return false;
    final uri = Uri.tryParse('$api/v1/config');
    if (uri == null || uri.scheme != 'https') return null;
    final client = HttpClient()..connectionTimeout = const Duration(seconds: 5);
    try {
      final info = await PackageInfo.fromPlatform();
      final current = int.tryParse(info.buildNumber) ?? 0;
      if (current <= 0) return null;
      final req = await client.getUrl(uri).timeout(const Duration(seconds: 6));
      final resp = await req.close().timeout(const Duration(seconds: 8));
      if (resp.statusCode != HttpStatus.ok) return null;
      final payload = jsonDecode(await utf8.decoder.bind(resp).join()
          .timeout(const Duration(seconds: 8)));
      return requiresUpdate(payload, current);
    } catch (error) {
      debugPrint('[SchoolPDF/Update] Check unavailable: ${error.runtimeType}');
      return null;
    } finally { client.close(force: true); }
  }
}
