/// Restrictive ad-treatment policy for mixed child/adult audiences.
///
/// Never infer adult status from a school level or missing profile. Underage
/// and unknown ages use child-directed treatment, G-rated inventory and no
/// interest-based ads. AdMob's Families self-certified Android SDK is the only
/// ad SDK enabled for these placements.
enum FamiliesAgeTreatment { child, adult }

class FamiliesAdPolicy {
  static FamiliesAgeTreatment forAgeGroup(String? ageGroup) =>
      (ageGroup == 'adult' || ageGroup == 'confirmed16')
          ? FamiliesAgeTreatment.adult
          : FamiliesAgeTreatment.child;

  static bool requiresUnderAgeConsentTreatment(String? ageGroup) =>
      forAgeGroup(ageGroup) == FamiliesAgeTreatment.child;

  /// Only a user who confirmed 16+ (or a legacy declared adult who also
  /// completed that confirmation in the app shell) may receive an ad request.
  static bool canRequestAds(String? ageGroup) =>
      forAgeGroup(ageGroup) == FamiliesAgeTreatment.adult;

  static const bool personalizedAds = false;
  static const String maximumRating = 'G';
  static const bool usesAdvertisingIdPermission = false;
  static const bool usesOtherMediationAdapters = false;
}
