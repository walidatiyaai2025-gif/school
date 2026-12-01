# School PDF — Google Play localized text assets

Fourteen Play Console listing translations, sourced from the 14 Flutter app languages at main `5822976743e0`. Arabic + English are original; 12 additional translations were added to the app.

## How to use

1. Verify a signed and tested 14-language AAB is ready for release. Do not publish claims about a language before its release is live.
2. In Google Play Console → School PDF → Grow users → Store presence → Store listings → Manage translations, add the locale, then copy `appName`, `shortDescription` and `fullDescription` from `listings/<locale>.json`.
3. Use `listings-all.json` for a single consolidated reference. These JSON files are NOT a directly supported Play Console upload format, and a GitHub merge does not publish them.
4. Localize authentic screenshots separately when possible; have a native speaker review marketing phrasing before publishing.

## Flutter locale → Google Play locale

- `en` → `en-US`
- `ar` → `ar`
- `id` → `id`
- `hi` → `hi-IN`
- `pt-BR` → `pt-BR`
- `es-419` → `es-419`
- `vi` → `vi`
- `bn` → `bn-BD`
- `tr` → `tr-TR`
- `ur` → `ur`
- `th` → `th`
- `fr` → `fr-FR`
- `de` → `de-DE`
- `fil` → `fil`

The descriptions use natural local-language search terms, avoid lists of keyword-stuffed language names, and do not promise offline operation for optional online services, analytics or ads.

Validation: `python3 store/google-play/validate_listings.py`. Limits: appName 30 characters, shortDescription 80, fullDescription 4000. Store approval and ranking are not guaranteed.

References: [Google Play listing limits](https://support.google.com/googleplay/android-developer/answer/9859152), [localize](https://support.google.com/googleplay/android-developer/answer/9844778), [metadata policy](https://support.google.com/googleplay/android-developer/answer/9898842).
