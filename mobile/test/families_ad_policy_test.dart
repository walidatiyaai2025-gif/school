import 'package:flutter_test/flutter_test.dart';
import 'package:google_mobile_ads/google_mobile_ads.dart';
import 'package:school_pdf/services/families_ad_policy.dart';

void main() {
  test('unknown and child are restricted: never infer adult status', () {
    for (final age in [null, '', 'unknown', 'child', 'invalid']) {
      expect(FamiliesAdPolicy.forAgeGroup(age), FamiliesAgeTreatment.child);
      expect(FamiliesAdPolicy.requiresUnderAgeConsentTreatment(age), isTrue);
      expect(FamiliesAdPolicy.requestConfiguration(age).ageRestrictedTreatment,
          AgeRestrictedTreatment.child);
    }
  });

  test('teen receives explicit teen signal without removing UMP safeguards', () {
    expect(FamiliesAdPolicy.forAgeGroup('teen'), FamiliesAgeTreatment.teen);
    expect(FamiliesAdPolicy.requiresUnderAgeConsentTreatment('teen'), isTrue);
    expect(FamiliesAdPolicy.requestConfiguration('teen').ageRestrictedTreatment,
        AgeRestrictedTreatment.teen);
  });

  test('only adult gets unspecified treatment; no inferred adult', () {
    expect(FamiliesAdPolicy.forAgeGroup('adult'), FamiliesAgeTreatment.adult);
    expect(FamiliesAdPolicy.requiresUnderAgeConsentTreatment('adult'), isFalse);
    expect(FamiliesAdPolicy.requestConfiguration('adult').ageRestrictedTreatment,
        AgeRestrictedTreatment.unspecified);
  });

  test('all ages cap SDK ad content rating at G', () {
    for (final age in ['unknown', 'child', 'teen', 'adult']) {
      expect(FamiliesAdPolicy.requestConfiguration(age).maxAdContentRating,
          MaxAdContentRating.g);
    }
    expect(FamiliesAdPolicy.personalizedAds, isFalse);
    expect(FamiliesAdPolicy.maximumRating, 'G');
    expect(FamiliesAdPolicy.usesAdvertisingIdPermission, isFalse);
    expect(FamiliesAdPolicy.usesOtherMediationAdapters, isFalse);
  });
}
