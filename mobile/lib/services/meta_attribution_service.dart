import 'package:facebook_app_events/facebook_app_events.dart';
import 'package:flutter/foundation.dart';
import '../data/models.dart';

/// Optional Meta App Events for adults who independently opt in.
/// This is intentionally separate from the first-party anonymous device registry.
///
/// Disabled unless the release is explicitly built with
/// --dart-define=SCHOOLPDF_META_APP_EVENTS_ENABLED=true and the native
/// Facebook app ID/client token are configured. No identifier is sent for
/// children, teens, unknown ages, or anyone who has not opted in.
class MetaAttributionService {
  static const enabled = bool.fromEnvironment(
    'SCHOOLPDF_META_APP_EVENTS_ENABLED', defaultValue: false);

  static final FacebookAppEvents _events = FacebookAppEvents();
  static bool _initialized = false;
  static bool _sending = false;
  static bool _activatedThisForeground = false;

  static bool consentEligible(StudentSettings settings) =>
      settings.ageGroup == 'adult' && settings.metaAdsConsent;

  static bool canSend(StudentSettings settings) =>
      enabled && consentEligible(settings);

  /// Log a manual app activation only after adult consent and SDK init.
  /// Explicitly disable automatic events and advertiser ID collection so
  /// changing the age group or revoking consent will not start passive logs.
  static Future<void> sync(StudentSettings settings) async {
    if (!canSend(settings) || _sending || _activatedThisForeground) return;
    _sending = true;
    try {
      if (!_initialized) {
        await _events.initializeSdk();
        await _events.setAutoLogAppEventsEnabled(false);
        await _events.setAdvertiserIdCollectionEnabled(false);
        _initialized = true;
      }
      // Consent can be revoked while initialization is in flight.
      if (!canSend(settings)) return;
      await _events.activateApp();
      _activatedThisForeground = true;
    } catch (error) {
      debugPrint('Optional Meta app measurement unavailable: ${error.runtimeType}');
    } finally {
      _sending = false;
    }
  }

  static void resetLifecycle() {
    _activatedThisForeground = false;
  }
}
