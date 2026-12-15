import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/data/models.dart';
import 'package:school_pdf/services/meta_attribution_service.dart';

void main() {
  test('old and minor profiles are never eligible', () {
    for (final age in ['unknown', 'child', 'teen', 'adult']) {
      final settings = StudentSettings.fromJson({
        'ageGroup': age, 'name': 'Test', 'schoolClass': 'A', 'introDone': true,
      });
      expect(settings.metaAdsConsent, isFalse);
      expect(MetaAttributionService.eligible(settings), isFalse);
      settings.metaAdsConsent = true;
      if (age != 'adult') {
        expect(MetaAttributionService.eligible(settings), isFalse);
        expect(settings.toJson()['metaAdsConsent'], isFalse);
      }
    }
  });

  test('adult consent persists separately and revocation is respected', () {
    final settings = StudentSettings.fromJson({
      'ageGroup': 'adult', 'name': 'Test', 'schoolClass': 'A',
      'introDone': true, 'metaAdsConsent': true,
    });
    expect(settings.metaAdsConsent, isTrue);
    expect(settings.analyticsConsent, isFalse);
    expect(MetaAttributionService.eligible(settings), settings.ready);
    settings.metaAdsConsent = false;
    expect(MetaAttributionService.eligible(settings), isFalse);
  });
}
