import 'package:google_mobile_ads/google_mobile_ads.dart';

/// A conservative 16+ ad policy. Unknown/child ages still receive child
/// treatment; an explicitly selected teen receives the SDK's teen protections.
/// The separate UMP under-age-of-consent flag remains on for teens.
enum FamiliesAgeTreatment { child, teen, adult }

class FamiliesAdPolicy {
  static FamiliesAgeTreatment forAgeGroup(String? ageGroup) => switch (ageGroup) {
    'adult' => FamiliesAgeTreatment.adult,
    'teen' => FamiliesAgeTreatment.teen,
    _ => FamiliesAgeTreatment.child,
  };

  static bool requiresUnderAgeConsentTreatment(String? ageGroup) =>
      forAgeGroup(ageGroup) != FamiliesAgeTreatment.adult;

  /// Set this before SDK initialization AND before any ad is requested.
  /// All ad formats share the same general-audiences cap.
  static RequestConfiguration requestConfiguration(String? ageGroup) =>
      RequestConfiguration(
        ageRestrictedTreatment: switch (forAgeGroup(ageGroup)) {
          FamiliesAgeTreatment.child => AgeRestrictedTreatment.child,
          FamiliesAgeTreatment.teen => AgeRestrictedTreatment.teen,
          FamiliesAgeTreatment.adult => AgeRestrictedTreatment.unspecified,
        },
        maxAdContentRating: MaxAdContentRating.g,
      );

  static const bool personalizedAds = false;
  static const String maximumRating = 'G';
  static const bool usesAdvertisingIdPermission = false;
  static const bool usesOtherMediationAdapters = false;
}
