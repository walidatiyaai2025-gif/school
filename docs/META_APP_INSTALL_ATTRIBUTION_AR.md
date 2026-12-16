# School PDF — Meta App Install Attribution (6 December 2026)

## Verified diagnosis (read-only Meta Ads connector)
- Account: `927500698622173`.
- Campaign: `120256102141450357` / School PDF - Install.
- Ad set: `120256102141460357` / APP- Install Final.
- Objective: `OUTCOME_APP_PROMOTION` and optimization goal `APP_INSTALLS`.
- Promoted Meta App ID: `1891359038946523`.
- Google Play package: `com.fiftysols.schoolpdf`.
- Action: `INSTALL_MOBILE_APP`.
- Between 2026-11-06 and 2026-12-06: 44,087 impressions, 1,529 clicks, USD 10.45 spent, zero attributed installs. A zero attributed count **does not prove zero actual installs**.
- This app had no Facebook App Events SDK/MMP measurement. Its first-party opt-in anonymous registry is unrelated to Meta attribution.

## Why this change is cautious
The app supports minors. Meta measurement is a **separate, off-by-default adult consent**, not automatically authorized by internal anonymous analytics consent or AdMob UMP. The SDK's automatic initialization, automatic event logging, advertising-ID collection and event metadata collection must remain disabled. Children/teens/unknown ages never trigger it. The `AD_ID` permission remains removed.

This branch adds **manually logged app activations only** for consenting adults. Meta installation attribution is **not guaranteed** to appear from these events alone. Do not advertise it as a fully functional Meta install integration before a real campaign click → Play install → first-open test proves it in Events Manager and Ads Manager. Do not fabricate a `MOBILE_APP_INSTALL` event or infer installs from clicks.

## Provision native credentials for an Android release
1. In Meta for Developers open Meta app `1891359038946523` and confirm that it owns the Android package `com.fiftysols.schoolpdf`, Play store URL and app event dataset.
2. Obtain the **Client Token** under Meta app settings (it is a client/public token, not the App Secret or user access token). Never commit the App Secret.
3. Add `SCHOOLPDF_META_CLIENT_TOKEN` as a GitHub Actions secret. The Android release workflow injects it into generated native resources and sets `--dart-define=SCHOOLPDF_META_APP_EVENTS_ENABLED=true` only when the token is available. Without it, the build remains fail-closed for Meta events.
4. Do not put a placeholder value in `mobile/config/firebase` or in the repository.
5. Validate that `com.facebook.sdk.AutoInitEnabled`, `AutoLogAppEventsEnabled`, `AdvertiserIDCollectionEnabled` and `AutoLogMetaDataEnabled` all resolve to false; the AAB has **no AD_ID permission**.
6. iOS builds currently use SDK 18-compatible `facebook_app_events: 0.31.1` because the older Xcode 26.3 toolchain cannot compile the latest plugin's SDK 19. Reassess a move to the latest version with Xcode 26.4+ and platform-specific CI.

## Required acceptance before merging/releasing
- `flutter analyze`, `flutter test`, Android release AAB and startup smoke checks green.
- Tests confirm defaults false, minors/unknown ages ineligible, and separate adult opt-in.
- Meta app/dataset configured, no pre-consent Meta network activity; verify via network capture.
- Privacy policy and Play Console Data Safety updated before app publication.
- Check Meta Events Manager Test Events on a real Android device (never rely on emulator-only install counts).
- Perform a real ad click → Play install → launch for an eligible consenting adult, then verify both the actual Play install and the **attributed Meta install**. Expect attribution delays and account for the 1-day click-through window currently configured.
- If App Installs stays zero despite app activation events, investigate Meta installation event measurement / partner integration rather than reporting manual activations as installs.
- Do not merge or publish until the acceptance criteria are satisfied. Old installs are not guaranteed to be backfilled.

No campaign budget, status or targeting changes are made by this branch.
