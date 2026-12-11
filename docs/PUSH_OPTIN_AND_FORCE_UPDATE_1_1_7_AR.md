# School PDF Android v1.1.7+12 — Push permission and update gate

- Google Play declared audience 16+ on December 9, 2026. This does not mean all users are adults or allow turning off advertising/privacy protections.
- Notifications require independent OS permission and service-updates opt-in. The Laravel device register endpoint supports push-only users without adult analytics, country profiling, student name, or PDF data.
- Deployment requires a compatible signed Dashboard Update ZIP and verified backup under the existing cPanel release standard; never install Setup ZIP on an active site.
- The server minimum build `SCHOOLPDF_MIN_ANDROID_BUILD` defaults to **0**. Do not set it to **12** until signed Android version 1.1.7+12 is published and fully available in Google Play.
- Existing builds lacking a remote update check cannot be forced by a newer AAB; no remote change can retrofit code already installed. A supported new build shows a blocking Play update screen when online and below the server floor.
- Maintain AdMob G-rated, nonpersonalized, approval, UMP, age-sensitive treatment, and no AD_ID. Age-target updates do not activate AdMob or imply notification opt-in.
- Required acceptance: CI at exact commit, upload signature compared with Play certificate, backend Laravel test suite, signed compatible web Update ZIP and live acceptance, FCM on opted-in 16–17 and adults, Play privacy/Data Safety audit.
