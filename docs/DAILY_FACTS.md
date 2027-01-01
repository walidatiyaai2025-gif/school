# Daily facts

Manage content at `/admin/daily-facts`. Each enabled day has one entry. The source must be an HTTPS URL. For an additional action, supply an HTTPS destination and short Arabic and English button labels. The English label is the fallback. Leave the destination and labels blank to omit the button. Both links are available without a reward. Upcoming previews contain no answer or extra link.

## Release order

1. Use the verified signed web update from the matching main commit, after checking the installed version, trusted key and backup in System Updates. The 1.1.37 package includes production dependencies. Reserve Setup for an empty site.
2. Check the public Arabic endpoint at `/api/v1/facts?locale=ar&days=7`. Require an enabled feed with today's complete question. Check both languages, the coverage strip and the optional action. Switching the feature off clears fact reminders and widget content on the next successful refresh.
3. Verify the Android widget, date rollover with the process closed, warm and cold taps, approximate reminder time, opt-out, offline reading, and both age-policy paths on a physical phone. Use test inventory for reward testing. Never interact with live ads to run a test.
4. Dispatch the signed main build for Internal only after the backend check. Repeat on a Play-installed copy. Review the store screenshots, ads, age and data disclosures and merged permissions with the owner before progressive release. There are no new runtime permissions. The Android widget and notification contain generic educational content only. Fact fetches use locale, range and archive options. The four consent-dependent events carry no fact text or student fields.

## iOS

iOS supports in-app reading and local reminders. A WidgetKit extension would need a new Xcode target, an App Group and shared storage readable by the extension, plus provisioning for both targets. That extension is outside this release.
