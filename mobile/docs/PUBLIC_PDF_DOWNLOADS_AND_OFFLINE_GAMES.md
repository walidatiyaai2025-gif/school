# Public PDF copies and offline game progression

## Where to find a PDF

The original PDF is stored under the app's private documents directory and
never exposed as a made-up public file path. The **My Files** page now
prominently shows **`Download/SchoolPDF`** above the document list. An
individual PDF's actual public location is shown only after Android confirms
a successful MediaStore copy; older records remain usable with one-tap export.

- Android **10+**: **Save copy to Downloads** creates an ordinary PDF in
  `Internal storage > Download > SchoolPDF` using MediaStore Downloads.
  No `MANAGE_EXTERNAL_STORAGE`, broad photo/media permissions, or legacy
  `WRITE_EXTERNAL_STORAGE` are required.
- The **Settings > PDF options > Automatically save new PDFs to Downloads**
  toggle is **OFF by default** to avoid accidentally exposing student content
  to other apps. When enabled, future PDFs keep the private original and also
  receive an Android 10+ public copy. Export failures never abort PDF creation.
- Android 9 and earlier and iOS: use the existing OS Share/Save to Files
  flow. The app does not claim a folder it cannot verify.
- Copies in Downloads can outlive app deletion and may remain after
  clearing School PDF's local profile. The UI explicitly discloses this.
  Deleting or renaming an app-private original does not silently delete or
  rename a public copy.
- When a public PDF is moved or deleted externally, its displayed location
  is the **last confirmed export location**, not a promise it still exists.

## Game progression when ads are unavailable

**All four games are playable offline.** Each stage unlock is persisted when
the student meets that game's win/completion criteria. No interstitial,
Internet connection, ad fill, UMP consent, or backend advertising approval is
needed to earn progress or press **Next Stage**.

XO alone optionally shows a Families-safe approved interstitial after every
six completed rounds, when a preloaded ad exists. If not ready or not
approved, it skips immediately. An SDK that does not call back is bounded by
a short timeout, not a two-minute indefinite wait. Only a confirmed
on-screen ad resets the stored XO ad counter. No app should promise a
specific AdMob fill rate or claim monetization without live verification.

## QA acceptance

1. Android 10+ permission audit: no broad storage permission; create PDF,
   verify private copy; tap Save copy to Downloads and check with system Files
   that the PDF appears under `Download/SchoolPDF`; open from another app.
2. Reopen app; verify saved location label. Rename or delete app copy and
   verify external copy is not silently removed.
3. Enable auto-save; create a new PDF and verify both copies. Disable it
   and verify the next PDF stays app-private until explicitly exported.
4. Revoke consent/network and simulate AdMob no-fill; finish qualifying XO,
   Math, Sudoku and Word Hunt stages; Next Stage is usable and saved after
   restart. Test an optional ad dismissal too.
5. Test Android 9 and iOS picker fallback, Flutter widget/unit tests,
   Android debug and release startup CI before any signed store release.
