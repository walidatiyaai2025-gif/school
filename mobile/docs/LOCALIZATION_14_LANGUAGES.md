# School PDF — Mobile localization to 14 languages

Arabic (`ar`) and English (`en`) remain the original baseline. Twelve additional
offline locales are packaged with Flutter: `id`, `hi`, `pt-BR`, `es-419`, `vi`,
`bn`, `tr`, `ur`, `th`, `fr`, `de`, `fil`.

## How it works

- On a fresh installation, `auto` follows the device locale. Unsupported phone
  locales fall back to English. Previously saved English/Arabic choices migrate
  without resetting student profiles, PDFs or local progress.
- An in-app language sheet is accessible on onboarding, the header, and settings.
  Changes persist in `StudentSettings.languageCode`; no extra backend or Internet
  connection is required.
- Urdu and Arabic render right-to-left; other languages use left-to-right.
- Text dictionaries are in `mobile/assets/translations/<code>.json`, bundled
  within the app (no third-party translation requests from the running app).
- The original Arabic/English strings are unchanged; only the display copy uses
  localized text. Stable subject identifiers and stored PDF records are preserved.

## Coverage and release checks

The 12 dictionaries contain 280 extracted English UI entries each. The
`mobile/tool/verify_translations.py` gate checks every extractable static
`S.t`, `tr`, `_t` text entry, and built-in subject names against every
bundled language, and runs in Full Stack checks and the Google Play AAB build.
The catalogs were machine-generated for secondary copy and essential primary
actions were manually reviewed. A native-speaker proofread is recommended
for promotional copy and safety-related statements before advertising.

**Known boundary:** Interpolated text built at runtime and some hard-coded
third-party system/notification strings may remain in English. Those do not
prevent core PDF creation. The Laravel landing website and Google Play
store listings are separate localization scopes and are not translated by this
change. No cPanel site update is required to deliver mobile locale assets.

For QA: verify automatic device-locale selection, manually switch among all
14 languages, restart, ensure settings persist, use camera > review > save PDF,
check My Files and sharing, games and Office import, and inspect Arabic/Urdu RTL
on a real device. Verify signed AAB and live rollout separately.
