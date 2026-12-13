# School PDF — Android Compatibility Contract (December 2026)

## Current Play app: one codebase, Android 7+ (API 24+)

The existing School PDF Android application uses Flutter 3.47.9, Firebase
Messaging 17, Google Mobile Ads 9, and a Flutter PDF reader. Flutter's
supported Android floor is **API 24 / Android 7.0**. The project explicitly
sets `minSdk = 24` in `mobile/tool/patch_platforms.py`; do **not** lower that
manifest field without a separate, verified build chain and dependency audit.

- **Supported OS:** Android 7.0 / API 24 and later (subject to compatible ABI
  and individual hardware performance).
- **Native ABIs:** AAB must contain `armeabi-v7a` (32-bit ARM) and the
  appropriate Flutter runtime, to retain supported older 32-bit phones. The
  Google Play workflow now verifies this.
- **Automated smoke:** release APK cold-launch checks on Android 7.0 / API 24
  and Android 14 / API 34 emulators, with both normal/ads-disabled release
  variants, alongside the existing widget/translation/release checks.
- **Production policy:** retain recent Google Play target API, upload signing,
  Families/AdMob restrictions, and the same PDF/History/Homework features.

## Galaxy Note II / Android 4.1–4.4 is NOT compatible with this AAB

The original Samsung Galaxy Note II (GT-N7100) officially runs Android 4.1
through 4.4.2 (API 16–19), *below Flutter 3.47's API 24 minimum*. Merely
changing the Android manifest `minSdk` from 24 to 19 would produce a
nonfunctional/unsupported application; bundled Flutter engine, AndroidX,
Firebase, Google Mobile Ads, modern media/PDF APIs, and Play restrictions
would need reengineering. **Do not distribute build 17 as Note II compatible.**

For Android 4.x devices, a **separate fully tested native Android Legacy
client** (or a lightweight browser-based version tested on the original
device) is a different deliverable. Requirements include offline PDF creation
and viewing, device filesystem access, no unsupported Firebase/AdMob SDKs,
user-content privacy, HTTP/TLS compatibility, tested memory usage and verified
installation on Android 4.4 physical hardware or an API 19 emulator.
A Legacy APK cannot be described as feature-equivalent to Flutter School PDF
until its own end-to-end tests pass. Do not regress the production Play app to
attempt this.

## Release check

Publish the 4-tab School PDF **1.1.9+17** AAB only when all required checks
pass on the exact merged commit, the signed AAB contains ARM32 libraries, and
its `BUILD_INFO.json` and SHA-256 have been verified. Never treat a PR's
unsigned AAB as a Play upload artifact.
