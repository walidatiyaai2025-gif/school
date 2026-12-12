# School PDF Web v1.1.13 — Super Admin Homework Oversight

## العربية
- إضافة قسم **المدرسون والواجبات** إلى لوحة Super Admin الحالية، دون تعديل واجهة التطبيق أو شاشات الطالب والمدرس.
- قائمة عامة بكل المدرسين مع البحث بالاسم أو البريد وحالة الحساب وعدد المجموعات والطلاب والواجبات.
- عرض تفاصيل كل مدرس، مجموعاته وبنك الأسئلة بالتصنيفات والتاجات.
- عرض طلاب كل مجموعة والواجبات ومواعيد التسليم ونسبة الإنجاز.
- عرض درجات الطلاب والأسئلة والإجابات الصحيحة لكل واجب.
- صفحات قراءة فقط؛ لا صلاحية لانتحال حساب المدرس أو الطالب، ولا عرض كلمات المرور أو الرموز السرية أو رموز الإشعارات.
- استخدام صلاحية super_admin الموجودة دون فتح بيانات المدرسين للمستخدمين العاديين.
- دعم العربية والإنجليزية RTL/LTR، مع صفحات تحتوي على جداول وفلاتر وترقيم صفحات.
- ملف تحديث ZIP موقّع من الإصدار **1.1.12 إلى 1.1.13**، يحافظ على قاعدة البيانات والإعدادات والملفات.

## English
- Added **Teachers & Homework** read-only monitoring inside the existing Super Admin dashboard.
- Global teachers directory, search, teacher/group/student/assignment statistics and teacher question-bank inspection.
- Group student and homework lists; per-assignment submission status, grades and answer-key review.
- Role-protected, no impersonation and no student password/session/FCM secrets.
- Bilingual RTL/LTR admin views. Existing Flutter mobile application is unchanged.
- The signed dashboard Update ZIP supports **1.1.12 → 1.1.13** only, with previous-version data and recovery testing.

## Release acceptance
The full Setup ZIP and signed Update ZIP must be built from the same tested SHA;
pass MariaDB fresh install and real prior Setup ZIP upgrade plus ZIP tamper, backup,
data-preservation and recovery checks. Never use a fresh Setup ZIP to update a live site.
All actual cPanel installation and Google Play acceptance remain separate owner gates.

---

## Previous: v1.1.12

# School PDF — Homework System V3 / Web 1.1.12 / Android 1.1.9+14

## الجديد (AR)
- إضافة تبويب **الواجبات** فقط إلى تطبيق الموبايل؛ جميع وظائف وشاشات PDF والألعاب والإعدادات الأصلية محفوظة.
- دخول مدرس مستقل تمامًا عن Super Admin، وإنشاء مجموعات الطلاب وإدارتها.
- إنشاء حساب فردي للطالب بكود دخول فريد وكلمة مرور عشوائية، مع إعادة تعيين كلمة المرور وإنهاء الجلسة والحذف.
- بنك أسئلة للمدرس: تصنيف، وسوم (Tags)، اختيار من متعدد وصح أو خطأ، درجات ونموذج إجابة.
- تجميع واجب من الأسئلة ونشره لمجموعة، مشاركة رابط الواجب عبر واتساب يدويًا، وإرسال بيانات الطالب بشكل فردي.
- حل الواجب من الويب أو الموبايل وتصحيحه وحفظ نتيجته تلقائيًا، مع منع تسليم الواجب مرتين.
- جلسة واحدة فقط للطالب: الدخول الجديد يُبطل جلسة الويب أو الموبايل السابقة من الخادم.
- إشعارات داخل النظام، مع FCM اختياري عند توفر بيانات Firebase وQueue وتفعيل الطالب.
- صفحات المدرس والطالب باللغتين العربية والإنجليزية (RTL/LTR).
- صفحات الخصوصية وحذف البيانات توضّح الحسابات الإلكترونية وحماية بيانات الطلاب.
- تحديث الاعتماديات المصحّحة: Laravel 12.77.0 وGuzzle 7.18.0.

## English
- One extra **Homework** tab only, preserving existing PDF scanner, files, games, settings, ads and style.
- Separate teacher account/portal and student sign-in; teacher-controlled groups and credentials.
- Tagged and categorized question bank, automatic MCQ / True-False grading, teacher results.
- Student homework on web or mobile, one active session, optional notifications and manual WhatsApp sharing.
- Server-side group isolation, password hashing, in-app notice persistence, encrypted optional push tokens.

## Delivery and safety
- Web Setup ZIP: **SchoolPDF-Setup-v1.1.12.zip** for fresh installation ONLY.
- Dashboard signed upgrade ZIP: **SchoolPDF-Update-v1.1.12.zip**, only from verified v1.1.11.
- Both archives must originate from the same tested release SHA with checksum and Ed25519 signature;
  migration, data preservation and recovery must pass on actual ZIP artifacts before production acceptance.
- Android **1.1.9 / versionCode 14** must pass CI, advertising policy checks and Play upload-key signature verification.
- CI success does not prove live cPanel deployment or Google Play approval; live deployment and policy declarations require owner verification.

---

## Previous: v1.1.11

# School PDF Web v1.1.11 — إصلاح التحقق من رابط AdMob SSV

- إصلاح HTTP 403 عند الضغط على Verify URL في Google AdMob لو كانت حقول User ID وCustom data الاختيارية فارغة.
- السماح **فقط** بطلب اختبار AdMob الموقّع بتوقيع ECDSA صالح من Google بالحصول على HTTP 200 دون تسجيل محاولة مكافأة أو منح نجوم/تلميحات/تخطي مراحل.
- دعم قيمة Custom data التجريبية غير المطابقة لرمز مكافأة صادر من السيرفر؛ الرد عليها HTTP 200 بعد فحص توقيع Google فقط وبدون منح أي مكافأة.
- استمرار رفض الروابط غير الموقعة والتوقيعات المزورة؛ واستمرار اشتراط nonce صادر من الخادم، ووحدة Rewarded معتمدة، وتوقيت صالح، وtransaction_id فريد قبل تأكيد مكافأة فعلية.
- اختبارات Laravel للحالتين التجريبيتين الموقّعتين، والتوقيع غير الصحيح، وتكرار المحاولة والوحدات غير المعتمدة، وعدم إنشاء أي صفوف مكافآت عند إجراء التحقق من URL.
- رابط SSV لم يتغير: https://sclpdf.50sols.com/api/v1/ads/rewarded/ssv
- ترقية WEB_VERSION من 1.1.10 إلى 1.1.11 عبر SchoolPDF-Update-v1.1.11.zip الموقّع؛ بدون إعادة تثبيت، مع الحفاظ على .env وقاعدة البيانات والمستخدمين والملفات المرفوعة وapp-ads.txt.
- يجب اختبار Setup ZIP الجديد وUpdate ZIP نفسه ضد النسخة الإنتاجية الموقعة 1.1.10، ولا يُعتبر التحديث منشورًا على الاستضافة قبل تركيبه والتحقق الفعلي من Google AdMob.
