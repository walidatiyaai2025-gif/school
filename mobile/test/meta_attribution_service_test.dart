import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/data/models.dart';
import 'package:school_pdf/services/meta_attribution_service.dart';

void main() {
  test('Meta consent defaults off even for adult profiles', () {
    final profile = StudentSettings()..ageGroup = 'adult';
    expect(profile.metaAdsConsent, isFalse);
    expect(MetaAttributionService.consentEligible(profile), isFalse);
  });

  test('Meta measurement never eligible for children, teens, unknown age', () {
    for (final group in ['child', 'teen', 'unknown']) {
      final profile = StudentSettings()
        ..ageGroup = group
        ..metaAdsConsent = true;
      expect(MetaAttributionService.consentEligible(profile), isFalse);
      expect(MetaAttributionService.canSend(profile), isFalse);
    }
  });

  test('adult consent is distinct from anonymous install analytics', () {
    final profile = StudentSettings()
      ..ageGroup = 'adult'
      ..analyticsConsent = false
      ..metaAdsConsent = true;
    expect(MetaAttributionService.consentEligible(profile), isTrue);
    // A test/default build has no Meta credentials and sends no events.
    expect(MetaAttributionService.enabled, isFalse);
    expect(MetaAttributionService.canSend(profile), isFalse);
  });

  test('legacy settings do not opt in to Meta', () {
    final profile = StudentSettings.fromJson({
      'ageGroup': 'adult',
      'analyticsConsent': true,
    });
    expect(profile.metaAdsConsent, isFalse);
  });
}
