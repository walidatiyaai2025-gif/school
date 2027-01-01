import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import '../data/models.dart';
import 'package:firebase_analytics/firebase_analytics.dart';
import 'package:firebase_core/firebase_core.dart';
import '../firebase_options.dart';

/// Optional attribution, independent of anonymous analytics.
/// Never call the SDK before 16+ confirmation. On iOS the ATT prompt is
/// the consent gate; Android keeps the explicit in-app opt-in.
class MetaAttributionService {
  static const enabled = bool.fromEnvironment(
    'SCHOOLPDF_META_APP_EVENTS_ENABLED', defaultValue: false);
  static bool get available =>
      enabled && !kIsWeb &&
      (defaultTargetPlatform == TargetPlatform.android ||
          defaultTargetPlatform == TargetPlatform.iOS);
  static const _channel = MethodChannel('com.fiftysols.schoolpdf/meta_attribution');
  static bool _sending = false;
  static bool _activated = false;

  static bool eligible(StudentSettings settings) =>
      settings.age16Confirmed && settings.ready &&
      (settings.ageGroup == 'adult' || settings.ageGroup == 'confirmed16') &&
      (defaultTargetPlatform == TargetPlatform.iOS || settings.metaAdsConsent);

  static Future<void> sync(StudentSettings settings) async {
    if (!available || !eligible(settings) || _sending || _activated) return;
    _sending = true;
    try {
      if (!eligible(settings)) return;
      _activated = await _channel.invokeMethod<bool>(
        'activate', {'adultConsent': true}) ?? false;
      await _activateGoogleMeasurement();
    } catch (error) {
      debugPrint('Optional Meta measurement unavailable: ${error.runtimeType}');
    } finally {
      _sending = false;
    }
  }

  /// Google Ads / GA4 measurement via Firebase Analytics, same consent
  /// gate as Meta. Collection is disabled in the manifest/plist by
  /// default and only enabled here, after 16+ confirmation (ATT on iOS,
  /// explicit opt-in on Android). Gives Google first_open + the same
  /// post-install events for Android app campaign measurement.
  static bool _googleActivated = false;
  static Future<void> _activateGoogleMeasurement() async {
    if (_googleActivated) return;
    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp(
            options: DefaultFirebaseOptions.currentPlatform);
      }
      final analytics = FirebaseAnalytics.instance;
      await analytics.setConsent(
        adStorageConsentGranted: true,
        analyticsStorageConsentGranted: true,
        adPersonalizationSignalsConsentGranted: true,
        adUserDataConsentGranted: true,
      );
      await analytics.setAnalyticsCollectionEnabled(true);
      _googleActivated = true;
    } catch (error) {
      debugPrint('Optional Google measurement unavailable: ${error.runtimeType}');
    }
  }

  /// Post-install event for SKAdNetwork/AEM measurement. Only sent after
  /// [sync] activated the SDK (16+ confirmed; ATT on iOS, explicit opt-in
  /// on Android). No personal data or file names are attached.
  static Future<void> logEvent(String name,
      [Map<String, Object> parameters = const {}]) async {
    if (!available || !_activated) return;
    try {
      await _channel.invokeMethod<bool>(
          'logEvent', {'name': name, 'parameters': parameters});
    } catch (error) {
      debugPrint('Optional Meta event unavailable: ${error.runtimeType}');
    }
    if (_googleActivated) {
      try {
        await FirebaseAnalytics.instance.logEvent(
          name: name == 'fb_mobile_content_view' ? 'view_content' : name,
          parameters: parameters,
        );
      } catch (error) {
        debugPrint('Optional Google event unavailable: ${error.runtimeType}');
      }
    }
  }
}
