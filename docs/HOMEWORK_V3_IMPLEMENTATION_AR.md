# School PDF Homework V3 — implementation and acceptance

## Scope (non-destructive)
The original scanner, PDF files, games, settings, privacy/ads behavior and
navigation styling remain intact. Only one new Flutter destination is added:
**الواجبات / Homework**. Teacher access is a separate web portal.

## URLs and actor separation
- Teacher sign-up / sign-in: /teacher/signup and /teacher/login
- Teacher workspace: /teacher (role=teacher ONLY)
- Student web sign-in / homework: /student/login, /student
- Student authenticated JSON: /api/v1/homework/*
- Existing /admin/* remains role=super_admin ONLY, with no teacher shortcut.
- English and Arabic pages switch direction LTR/RTL, no AI grading.

## Workflow
1. A teacher creates a group. No public join code.
2. The teacher creates each student; the server generates a unique SP code
   and random password. Only a salted password hash is stored. The one-time
   plaintext credential is shown to the teacher immediately and may be shared
   privately via a user-clicked WhatsApp share link. Resetting a password revokes
   the currently active session and issues a fresh one-time credential.
3. A teacher builds MCQ/true-false questions in their own bank with a category,
   tags, correct answer and points. Search/filter uses title, category and tag.
4. The teacher picks group and questions, stores immutable question snapshots,
   and publishes. A published homework can be shared using the native WhatsApp
   share URL. Sharing in a WhatsApp group is **manual**; there is NO automatic
   third-party bulk messaging or claim of WhatsApp Business API integration.
5. Only students in the assigned group can view/submit their assignment from
   the web or Flutter tab. Submission is one-time and auto-graded using the
   answer key on the server, never a score supplied by the client.
6. The teacher can revoke a student's session, reset their password, delete
   one student, or delete an entire group (confirmation required; cascading
   deletion of associated submissions is irreversible).
7. A new student login updates active_token_hash; a prior web/mobile bearer
   becomes unauthorized. Old apps sign out on the next authenticated request
   or active-tab heartbeat (20 seconds); this is not an OS-level force quit.
8. Publish and grade events always create student-scoped in-app notices.
   Optional FCM push is queued for explicitly opted-in device tokens only when
   an asynchronous queue is configured and a working FCM account is installed.
   Mobile notification permissions are requested **only** by student action.
   In-app notices are the reliable fallback; FCM acceptance cannot be claimed
   without a real configured device test.

## Security and data constraints
- Role-based separation; server-side teacher_id and group_id scoping on every
  mutation and read; CSRF on web writes and throttles on login APIs.
- Server-generated session tokens with only SHA-256 hashes in DB; only one live
  token/student; logout and resets invalidate active tokens.
- No child email or phone required. Password never stored in plaintext;
  stored credential is not retrievable after page transition. WhatsApp sharing
  of temporary passwords is a **privacy trade-off**: teacher must choose a
  private chat and avoid reusing passwords.
- Safe relative assignment links are not authentication and do not bypass
  membership checks. Users can opt out of notifications; never mix existing
  adult-only device analytics with child student accounts.
- Teacher self-registration currently uses rate limits; before wide public
  launch, require verified teacher identity/anti-abuse, child-data retention
  policy and school/parental consent/legal review appropriate to deployment.

## Release constraints
Laravel Setup ZIP and signed ZIP Update are built by the same SHA through
.github/workflows/cpanel-update-release.yml with a verified previous-version
Setup ZIP and installed trust anchor. Never install a fresh Setup archive over
an existing site. The Play AAB must be upload-key signed and strictly checked
on that exact release commit; unsigned AABs are not uploadable.

## Required CI acceptance
1. Teacher cannot view another teacher's group, students, questions, homework.
2. Admin and teacher roles are strictly isolated; no anonymous write access.
3. Student from group A cannot access assignment from group B.
4. A login on another device invalidates the prior bearer; expired session
   gives HTTP 401; new web login signs out the old phone.
5. Server grading accepts only complete valid answers, uses immutable correct
   answers, rejects duplicate or past-deadline submissions.
6. Publish creates notices for the correct students only.
7. Deletion invalidates logins and cascades linked data.
8. AR/EN page direction and existing 12 language catalogs remain intact.
9. Exactly one mobile tab is added, with all five pre-existing tabs retained.
10. Fresh Setup ZIP, signed upgrade ZIP, real ZIP failure recovery, and
    Flutter+Laravel tests must pass on exact final SHA.
11. Signed Play AAB versionName=1.1.9, versionCode=14;
    Android 16KB, AD_ID policy and certificate match must be checked.
