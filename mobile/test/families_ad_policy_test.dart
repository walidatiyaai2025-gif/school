import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/services/families_ad_policy.dart';

void main() {
  test('only confirmed 16+ or legacy adult may request ads', () {
    for (final age in [null, '', 'unknown', 'child', 'teen', 'invalid']) {
      expect(FamiliesAdPolicy.canRequestAds(age), false);
    }
    expect(FamiliesAdPolicy.canRequestAds('adult'), true);
    expect(FamiliesAdPolicy.canRequestAds('confirmed16'), true);
  });
  test('unknown, child, teen are always child-directed with safe default', () {
    for (final age in [null, '', 'unknown', 'child', 'teen', 'invalid']) {
      expect(FamiliesAdPolicy.forAgeGroup(age), FamiliesAgeTreatment.child);
      expect(FamiliesAdPolicy.requiresUnderAgeConsentTreatment(age), true);
    }
  });
  test('confirmed 16+ and explicit adult get adult treatment', () {
    expect(FamiliesAdPolicy.forAgeGroup('adult'), FamiliesAgeTreatment.adult);
    expect(FamiliesAdPolicy.requiresUnderAgeConsentTreatment('adult'), false);
    expect(FamiliesAdPolicy.forAgeGroup('confirmed16'), FamiliesAgeTreatment.adult);
    expect(FamiliesAdPolicy.requiresUnderAgeConsentTreatment('confirmed16'), false);
  });
  test('all audiences prohibit personalization and apply G rating', () {
    expect(FamiliesAdPolicy.personalizedAds, false);
    expect(FamiliesAdPolicy.maximumRating, 'G');
    expect(FamiliesAdPolicy.usesAdvertisingIdPermission, false);
    expect(FamiliesAdPolicy.usesOtherMediationAdapters, true);
    expect(FamiliesAdPolicy.approvedMediationPartners,
        ['meta_audience_network']);
  });
}
