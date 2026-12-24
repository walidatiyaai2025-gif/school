# Android 1.1.21 (build 30)

- First launch after update asks mothers/parents to confirm they are 16 or older, or close the app. Confirmation is saved once and unlocks all tabs/features; ads remain subject to existing approval/config and privacy gates. Separate analytics/Meta opt-ins are not auto-consented.
- Removed age-category selection and age-based tab locking. Grade 6/7 practice content remains for mothers/parents.

# Android 1.1.20 (build 29)

- Practice: send JSON bodies as explicit UTF-8 bytes, including Arabic curriculum names, searches and answers.
- PDF reader: increase the supported file-size limit from 80 to 250 MiB, check empty/incomplete copies, prevent auto-resume after renderer failure, and offer retry or an installed external viewer. Files remain on-device.
- Encrypted, malformed or unsupported PDFs are not claimed to be repairable by this change.
- Web/dashboard version unchanged.

# Source handoff — v1.0.0 (2026-11-18)

Deliverable: cross-platform Flutter source prototype implementing the planned offline document-scan and PDF workflow plus brand assets and integration layers. Unverified compile/runtime status. There are no signed release builds, Firebase project settings, live ad configuration or App Store submissions attached. The accompanying QA matrix records the remaining acceptance checks.
