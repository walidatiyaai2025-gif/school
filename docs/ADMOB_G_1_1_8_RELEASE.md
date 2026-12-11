# School PDF 1.1.8+13 — G-rated AdMob policy and consent regression

## Confirmed live configuration (11 December 2026)
Public `https://sclpdf.50sols.com/api/v1/config` returned AdMob enabled, `max_content_rating: G`, `families_safe: true`, and approved distinct Android banner/interstitial/rewarded ad unit IDs. Unit identities are kept in admin settings. Changing the AdMob blocking-controls UI to G does not override or activate backend approval, Google consent requirements, or fill availability.

## Mobile changes
- Distinguish *known teen* from *child / unknown* in Google Mobile Ads `AgeRestrictedTreatment`: teen -> `teen`; unknown/child -> `child`; explicitly adult -> `unspecified`.
- Preserve UMP `tagForUnderAgeOfConsent` for teens, unknown and children; do not permit personalized advertising or Android AD_ID permission.
- Unify `RequestConfiguration(maxAdContentRating: G)` for Banner, Interstitial and optional adult Rewarded.
- Keep one reserved persistent banner in the global footer; non-personalized AdRequests, Super Admin approval, remote stop, UMP and consent remain authoritative.
- Version bump Android from 1.1.7+12 to 1.1.8+13, never reuse versionCode 12.
- Add Flutter tests for child/teen/adult/unknown treatment and G rating.

## Release gates
- Verify all Flutter tests / release AAB job / emulator startup on **exact head**; no signing on PR.
- Sign *exact tested AAB* through protected existing Google Play upload key. Fail if certificate differs from established 1.1.3 and 1.1.4 signed upload certificate.
- Compare cert fingerprint with Play Console; run Internal testing before production rollout.
- Mobile-only release must not imply installation of backend PR #49 or an admin web update. Server-side `min_android_build` remains disabled unless deployed and user-accepted release is available.
- The approved remote ad config is not proof of a fill, impression, monetization, or Google Play review outcome.
