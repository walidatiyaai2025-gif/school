## School PDF Web 1.1.39

- سجل إشعارات في الإدارة يعرض كل إرسال ونتيجة كل جهاز وتفاصيل أخطاء FCM.
- إرسال تجريبي للأجهزة المعلّمة كأجهزة اختبار فقط بحد أقصى 10 أجهزة، وإعادة محاولة للأجهزة الفاشلة فقط.
- تصحيح حالة إشعارات المعلومة اليومية وواجهة عربية وإنجليزية. ترقية موقعة من 1.1.38 تحافظ على بيانات الموقع.

## School PDF Web 1.1.38

- جدولة إشعارات معلومة كل يوم: يُرسل إشعار FCM مرة واحدة للأجهزة الموافقة على الإشعارات، بلغة كل جهاز، عند حلول تاريخ المعلومة والوقت المضبوط في الإدارة (الافتراضي 09:00 بتوقيت الكويت).
- المعلومة المحفوظة لليوم تُرسل فورًا إذا كان وقتها قد حان، وإعادة جدولة معلومة لتاريخ آخر تعيد تفعيل إشعارها. لا تُرسل إشعارات للمعلومات الماضية عند الترقية.
- ترقية موقعة من 1.1.37 تضيف جداول/أعمدة إشعارات المعلومات وتحافظ على بيانات الموقع.

## School PDF Web 1.1.37

- معلومة كل يوم مع 14 معلومة علمية موثقة، وجدول نشر وتحرير بالعربية والإنجليزية، ونص مترجم لرابط إضافي اختياري.
- تعرض الواجهة العامة معلومة اليوم والأرشيف والمعاينات القادمة دون نصوص الإجابات المستقبلية. يمكن إيقاف الميزة من لوحة الإدارة.
- ترقية موقعة من 1.1.36 تشمل مكتبات التشغيل كاملة لتحديث التحقق من البريد إلى 4.0.7. تضيف الترقية جدولي daily_facts وdaily_fact_settings وتحافظ على بيانات الموقع.
- ارفع ملف التحديث الداخلي بعد التحقق من النسخة الاحتياطية والتوقيع. ملف التثبيت مخصص للمواقع الجديدة فقط.

# Dashboard 1.1.33

- إحصائيات ديناميكية على صفحات الهبوط من أسئلة التدريب المنشورة فقط، مع توزيع المواد والمراحل والدول.
- فصل قوالب استيراد التدريب والمدرسين ومنع استيراد القالب المخصص للنظام الآخر، مع الحفاظ على القوالب القديمة والبيانات الحالية.
- اختبارات عزل بنك الأسئلة، صلاحيات المدرسين، وإحصائيات النشر؛ ترقية موقعة من 1.1.32.

# Dashboard 1.1.32 / Android 1.1.20 (build 29)

- إصدار صيانة للداشبورد بناءً على طلب المالك، من المصدر المدمج الحالي. لا توجد تغييرات جديدة في وظائف Laravel أو قاعدة البيانات؛ إصلاح UTF-8 وقارئ PDF خاص بتطبيق Android 1.1.20.
- ترقية موقّعة Ed25519 من الإصدار 1.1.31 باستخدام حزمة Setup الإنتاجية الأصلية المختبرة، مع حفظ الإعدادات وملفات المستخدمين وقاعدة البيانات والتحقق من التثبيت النظيف والترقية والاسترجاع.
- لا تغيير في إصدار تطبيق Android أو إعدادات الإعلان.

# Dashboard 1.1.31 / Android unchanged (1.1.19 build 28)

- تعميم محرر الصور إلى PDF على اللغات الـ14 المدعومة، بما فيها كامل أدوات التعديل ورسائل الخطأ والمحتوى التسويقي والـSEO.
- صفحة مستقلة لإعدادات Google AdSense (ربط الحساب، أكواد التحقق وads.txt، المراجعة والخصوصية)، مع فصلها عن AdMob ووسم التحقق على كل اللغات دون تفعيل عرض الإعلانات.
- دعم RTL للعربية والأردية، روابط محلية وcanonical وhreflang متبادلة و117 عنواناً في Sitemap. الحد 20 صفحة والمعالجة المحلية دون رفع أو إعلانات كما هو.
- ترقية موقّعة من حزمة Setup 1.1.30 المثبتة في CI؛ اختبارات المتصفح لكل لغة، والتثبيت النظيف والترقية الفعلية قبل التسليم.

# Dashboard 1.1.30 / Android unchanged (1.1.19 build 28)

- إصلاح حدود استيراد Excel بفصل المعاينة والتأكيد، دون تعطيل التحقق من التكرار.
- بطاقات أعداد بنك الأسئلة وتقارير توزيع المحتوى حسب المنهج والنشر.
- محرر PDF محلي مجاني حتى 20 صفحة بالعربية والإنجليزية، مع الترتيب والتدوير والقص وضبط الصورة دون رفع الملفات.
- تحسين صفحات التسويق والفهرسة، وإعداد تحقق AdSense وads.txt مستقل عن AdMob؛ لا طلبات إعلانية للويب حتى اعتماد سياسة الخصوصية وموافقة Google.
- Signed web update baseline: verified 1.1.29. Exact-HEAD fresh install, real update, security and recovery gates required. No change to mobile version.

# Dashboard 1.1.29 / Android 1.1.18 (build 27)

- Canonical bilingual Kuwait curriculum labels and safe existing-topic migration; repair published-question visibility for the affected Grade 7 catalog without publishing draft questions.
- Whole filtered subject practice, actual total question counts, compact editable curriculum path, discard unfinished practice without counting it, red resume, three progress KPI cards and simplified full-width home.
- Dashboard 1.1.29 must be installed before the new Android app. Upgrade baseline: verified 1.1.28 Setup, signed ZIP and exact-head tests required.

# Dashboard 1.1.28 / Android 1.1.17 (build 26)

- فلاتر التدريب اختيارية ومستقلة، وعدد الأسئلة المنشورة الفعلي لكل موضوع، والبحث عبر جميع الصفحات.
- Optional curriculum filters, published question counts, server-side topic search, and eligible question count choices.
- Install dashboard update before the new Android app. Existing app catalog contract is preserved.

# School PDF Dashboard 1.1.27 / Android 1.1.16 (build 25)

- Premium compact app shell, retained Home promotional hero, flat capture cards, learning shortcuts, topic search and grouping, fixed quiz navigation and question status, and student Homework summary.
- Neutral age screen; child, teen and unknown profiles have PDF-only access without AdMob requests. Adult ads remain G-rated, non-personalized, consent- and dashboard-approval-gated. No new ad frequency claim.
- Homework and Practice for eligible adult profiles require notification access; the tabs lock again on permission revocation, with an explanation. PDF and privacy controls remain available.
- Practice profile deletion is available from Settings, independent of tab access. Updated Arabic/English privacy and deletion disclosures.
- Signed Dashboard upgrade baseline: verified 1.1.26. Do not publish until exact-head CI, signed AAB, signed Setup/Update ZIP acceptance, and Google Play audience/Data Safety/Families declarations are verified. Self-declared age is not proof of adulthood.

# School PDF Dashboard 1.1.26 / Android 1.1.15 (build 24)

- New public practice enrollment accepts a syntactically valid email without OTP. The email is an unverified label, with a random device-bound profile and private session; existing verified accounts are never accessible by entering their address. Legacy clients retain their previous verification endpoint for compatibility.
- Premium practice cards, academic breadcrumbs, selected questions, differentiated request errors and email form; full-width home, scrolling only as needed on constrained viewports.
- Admin filters include unverified email labels and identify their status; privacy/deletion disclosures updated. Existing attempts, settings and verified sessions preserved.
- Signed ZIP upgrade baseline: verified Dashboard 1.1.25. Deploy backend before the new Android build. Review privacy/guardian/store disclosures before public enablement. CI and signed artifacts must pass on exact release SHA.

# School PDF Dashboard v1.1.25 — Fixed-root asset delivery and professional administration

- إصلاح السبب الجذري لعدم ظهور Bootstrap والتابات في cPanel: نقل أصول الإدارة والترجمة إلى نطاق /assets/schoolpdf المدعوم مسبقاً في Web Bridge.
- شريط جانبي RTL/LTR، Top Bar، مساحة محتوى كاملة، مؤشرات ولوحات نشاط متجاوبة، بنك أسئلة منظم مع الإجراءات الجماعية.
- اختبار HTTP GET/HEAD لنوع MIME ومطابقة ملفات CSS وJavaScript الفعلية من مسار Web Bridge بعد الترقية الموقعة، دون تعديل Document Root أو مفاتيح الإنتاج.
- Signed upgrade from verified Dashboard 1.1.24. No mobile change.

# School PDF Dashboard v1.1.24 — Admin workspace

- Full-width administration workspace with locally bundled Bootstrap 5.3.8 RTL/LTR styling, compact navigation and section tabs.
- Correct pagination rendering, ten rows by default, selectable 10/25/50/100 rows; server pagination for large question/student/topic/report/oversight lists.
- Public question bank filters and server-side ordering across the filtered dataset; other rendered tables have local sorting and current-page search, clearly identified.
- Explicit selected-question bulk publish/unpublish/category/tag actions, Super Admin only, bounded transactional selection. No deletion or changes to attempt snapshots.
- Signed dashboard upgrade from verified 1.1.23. Android version remains unchanged (1.1.14+23).
- Bootstrap license is included; no CDN or external browser dependency.

# School PDF — Smart Learning & Public Practice V4
## Dashboard 1.1.23 / Android 1.1.14 (build 23)

- تدريبات عامة بهوية بريد موثقة، تصنيف أكاديمي، أربعة أنواع أسئلة، سجل التحصيل، المفضلة، أهداف يومية وشارات.
- تقارير فردية وتجميعية بفلاتر أكاديمية وزمنية، CSV وطباعة PDF، ومسودات محلية آمنة تستعاد بعد إعادة التحقق من الجلسة.
- شريط أخبار متعدد اللغات وإدارة المحتوى، وتوسعة استيراد Excel للتصنيف الأكاديمي.
- تبقى التدريبات العامة معطلة افتراضياً حتى تحقق مسؤول النظام من البريد الفعلي ومراجعة الخصوصية وموافقة ولي الأمر وسياسات المتجر.
- الترقية المدعومة: Dashboard 1.1.22 → 1.1.23 باستخدام حزمة ZIP موقعة ومختبرة مع نفس مفتاح الثقة السابق. لا تستخدم Setup فوق موقع قائم.
- Android 1.1.14+23 supersedes the separate build 22 internal candidate. Release requires the protected existing Google Play upload key; do not enable force update before confirmed store availability.
- Production acceptance requires exact-source CI, fresh installation and real archive upgrade, signature and SHA-256 verification. No live deployment or store approval is implied.

## Previous releases

# Android v1.1.12 (Build 21) — Homework reliability hotfix (candidate)

- Settings now shows the installed version and build from native package metadata.
- Fixed persistent previous/next controls and visible answered/remaining counters; matching cannot reuse a selected choice. Validation identifies the incomplete question.
- Attempt history remains accessible even when no attempts exist. A committed submission is not reported as failed if the subsequent results refresh fails.
- Dashboard remains v1.1.22; no backend schema changes. Signed AAB requires exact-head CI and the protected Play upload key. Do not force an update before Play availability is verified.

# School PDF Dashboard v1.1.22 + Android v1.1.11 (Build 20)

## العربية
- تطبيق الطالب: تحت كل واجب ملخص واضح بعدد المحاولات والنتيجة الأخيرة وأفضل درجة، وأيقونة لعرض نتيجة كل محاولة في نافذة تفاصيل.
- شاشة الإجابة: أزرار بسهم وعناوين صريحة «السؤال السابق» و«السؤال التالي» مع الحفاظ على تقدم الطالب وإمكانية العودة.
- أيقونة PDF على كل واجب: إنتاج ملف A4 قابل للطباعة أو المشاركة من الهاتف، يدعم العربية والإنجليزية والاختيار من متعدد والوصل والترتيب، **بدون نموذج الإجابة أو بيانات دخول الطالب**.
- لوحة المدرس: أيقونة تذكير لكل واجب منشور لم يسلّمه بعض الطلاب؛ ينشئ تنبيهًا داخل التطبيق فقط لغير المسلّمين، ويرسل Push للموافقين عليه عند تشغيل Queue/FCM. يمنع التذكير المتكرر لنفس الطالب خلال ٢٤ ساعة، ولا يغير الدرجات.
- لوحة Super Admin: صفحة Mobile App Updates لتحديد النسخة المنشورة رسميًا في Google Play أو Apple App Store، وحد الدعم الأدنى، ورابط المتجر المعتمد. يمنع تفعيل Force Update قبل تأكيد النشر بالمتجر.
- Android: استخدام Google Play In-App Updates للتحقق من وجود تحديث فعلي عند تشغيل التطبيق أو عودته للواجهة، وإظهار نافذة التحديث والانتقال للمتجر. عدم الاتصال أو اختبار APK غير المنشور لا يعطل أدوات PDF المحلية.
- تحديث لوحة الإدارة ZIP **1.1.21 → 1.1.22** باستخدام مفتاح توقيع إنتاج مطابق للإصدار السابق، واختبارات التثبيت والتحديث والاسترجاع وحفظ قاعدة البيانات والملفات.
- تطبيق Google Play **1.1.11+20** يتطلب AAB موقّعًا باعتماد مفتاح Google Play ونجاح اختبارات Android/iOS. لا تفعل إجبار تحديث البناء ٢٠ حتى يكون متاحًا فعلًا في المتجر.

## English
- Student homework cards show attempt count, latest/best grades, full attempt-history dialog, explicit Previous question / Next question actions, and answer-free printable/shareable PDF worksheets.
- Teacher can remind non-submitters only, with durable one-per-24h per-student control, in-app notices and opt-in FCM.
- Super Admin can manage a validated official-store update policy with confirmed publication gate. Android checks official Play Core API for actually available updates.
- Dashboard signed ZIP upgrade is **1.1.21 → 1.1.22**; Android AAB is **1.1.11+20**. Production artifacts require CI on the same final source commit.
- A system update does not itself publish the mobile app to Google Play or change an already installed website.

## Previous: v1.1.21

# School PDF Web v1.1.21 — Bulk Assign Question Subjects by Category or Tag

## العربية
- إضافة أداة في **لوحة المدرس → بنك الأسئلة** لإعادة تعيين مادة جميع الأسئلة المطابقة لتصنيف أو تاج أو عدة تصنيفات/تاجات دفعة واحدة، مع خيار الاقتصار على مادة حالية محددة.
- اختيار المادة المستهدفة ومعاينة عدد الأسئلة، توزيعها على المواد الحالية وعينات الأسئلة قبل تأكيد النقل. عند اختيار تصنيفات وتاجات معاً تكون المطابقة بطريقة «أو» مع إزالة التكرار.
- التأكيد محمي بصلاحيات المدرس وCSRF ورمز لمرة واحدة؛ يُعاد التحقق من حالة بنك الأسئلة قبل أي تعديل ويُرفض التأكيد إذا تغيرت الأسئلة بين المعاينة والنقل.
- إعادة التصنيف تغيّر عمود `subject_id` **في بنك الأسئلة فقط**؛ لا تلمس نص السؤال أو الإجابات أو نسخ الواجبات والاختبارات المنشورة أو درجات ومحاولات الطلاب.
- الحزمة الموقّعة لهذا الإصدار تدعم التحديث **1.1.20 → 1.1.21**، وتُعتمد فقط بعد اختبار نفس ZIP على التثبيت النظيف والتحديث والحفاظ على البيانات والنسخ الاحتياطي والاسترجاع.

## English
- Teacher Question Bank now supports bulk subject reassignment using selected categories and/or tags, optionally scoped to an existing source subject.
- Exact preview with counts, originating subjects and question samples; one-time explicit confirmation with owner-only access and stale-preview rejection.
- Existing homework snapshots and grades remain immutable; only the question bank `subject_id` changes.
- Production signed ZIP update targets **1.1.20 → 1.1.21** after exact-archive release gates.

## Previous: v1.1.20

# School PDF Web v1.1.20 — Quiz Question Count & Teacher Results

## العربية
- شاشة النتائج تعرض فلترة حسب المجموعة أو الطالب أو الواجب/الاختبار مع إظهار آخر درجة وأفضل درجة وعدد المحاولات والطلاب الذين لم يسلّموا.
- تصدير النتائج المختارة إلى Excel CSV مع حماية البيانات بحيث يرى المدرس طلابه وواجباته فقط، ومنع حقن صيغ Excel الخطرة.
- يمكن اختيار عدد أسئلة الاختبار عشوائيًا بدون تكرار من المادة المحددة: من سؤال واحد إلى عدد الأسئلة المتاحة (حد تشغيلي آمن ٢٠٠٠ سؤال للاختبار، و٥٠ للواجب).
- تصنيفات وتاجات اختيار الأسئلة تظهر المتاح من **المادة المختارة فقط**؛ إخفاء الخيارات الخالية وإلغاء اختيار الأسئلة من مادة أخرى. هذا يعالج ظهور «لا توجد أسئلة مطابقة» عندما يكون التصنيف موجودًا في مادة أخرى.
- اختبار التحديث الموقّع من **1.1.19 إلى 1.1.20** بواسطة الحزمة الفعلية والاحتفاظ ببيانات الموقع وإعداداته ونتائج الطلاب.

## English
- Teacher reports now filter by student, group, and published assignment, show latest/best scores, attempts, and pending submissions, and export private Excel-compatible CSV.
- Select an exact randomized question count for quizzes within the selected subject, with no duplicates and clear insufficient-pool errors. Maximum 2000 for quizzes and 50 for homework.
- Subject-aware picker counts and tags prevent misleading global category counts and cross-subject selections.
- Signed cPanel admin ZIP update targets **1.1.19 → 1.1.20**; no new Android app build is necessary for teacher-web-only changes. Deliver only after exact-head CI verification.

## Previous: v1.1.19

# School PDF Web v1.1.19 — Subjects, Homework Quiz Navigation & Retakes

## العربية
- المواد الدراسية (Subjects) أصبحت أساس تنظيم بنك الأسئلة والواجبات والاختبارات في لوحة المدرس، وصفحة الطالب وتطبيق Flutter.
- المدرس يستطيع إنشاء المواد وتغيير أسمائها وربط الأسئلة والواجبات القديمة بمادة محددة دون حذف سجلات التسليم أو النتائج.
- استيراد Excel يتطلب اختيار المادة؛ إنشاء واجب جديد يتطلب تحديد المادة ونوع المحتوى (Homework / Quiz)، مع منع إضافة أسئلة من مادة أخرى.
- شاشة حل الواجبات والاختبارات تعرض سؤالاً واحداً في كل مرة، مع أزرار السابق والتالي، مؤشر تقدم، وعدّاد الأسئلة المجابة والمتبقية، ودعم السحب يمين/يسار في Flutter.
- نافذة نتائج بعد التسليم تعرض الدرجة، أعلى درجة، عدد المحاولات، سجل كل محاولة ومراجعة الإجابات.
- كل محاولة Retake تُظهر ترتيب أسئلة مختلفًا عن المحاولة السابقة عندما يحتوي الواجب على سؤالين فأكثر، مع ثبات ترتيب الأسئلة أثناء المحاولة وحفظ الدرجات السابقة.
- إصلاح تصحيح Matching (وصل العمودين): منح درجات جزئية متناسبة مع كل زوج صحيح، مع دعم درجتين عشريتين وحفظهما في سجل المحاولات، وإظهار عدد الأزواج الصحيحة داخل نافذة مراجعة النتائج. سؤال ترتيب الجمل يظل بنظام الدرجة الكاملة فقط. درجات المحاولات التاريخية لا تُعدَّل تلقائيًا حفاظًا على سلامة السجل الأكاديمي.
- ترقية ويب موقّعة من **1.1.18 إلى 1.1.19** فقط بعد نجاح اختبارات التثبيت النظيف والتحديث الحقيقي والنسخ الاحتياطي والاسترجاع على نفس Commit.
- تطبيق Android الجديد **1.1.10+19** يحتاج AAB موقّعًا بمفتاح Google Play الحالي قبل رفعه إلى المتجر. لا ترفع ملفًا غير موقّع.

## English
- Teacher-owned subjects group question bank items, existing and new homework, and quizzes.
- Excel import and question creation assign every question to its owner-validated subject.
- Published assignments can be reclassified while preserving immutable grading snapshots and student attempt history.
- Student web/Flutter flows select a subject first, then navigate one question at a time with progress and previous/next controls.
- Each retake produces a new question order, stable during the attempt; grading remains keyed by immutable question IDs.
- Matching now awards proportional partial marks for each correct pair, storing two-decimal scores and showing earned pairs in results. Ordering stays all-or-nothing. Historical results are preserved and not silently regraded.
- Results modal shows latest/best score, total attempts, all attempt scores and answer review.
- Release **1.1.19** requires exact-signer trusted signed ZIP from verified **1.1.18** production base; do not use Setup ZIP on an installed site.

## Previous: v1.1.18

# School PDF Web v1.1.18 — المدرس وولي الأمر وواجبات Excel واللغات

## العربية
- إضافة مساحة تسويقية متجاوبة لرحلة **المدرس / ولي الأمر → قالب أسئلة Excel → تعبئة اختيارية بمساعدة أدوات ذكاء اصطناعي خارجية → مراجعة واستيراد بنك الأسئلة → إنشاء واجب أو تدريب → مشاركة رابط الطالب**.
- توضيح أن School PDF **أداة لبناء وإرسال التدريبات** وليس بنكًا جاهزًا لأسئلة من داخل التطبيق، وأن استخدام ChatGPT خارجي واختياري ولا يغني عن مراجعة الإجابات.
- زر تسجيل واضح بأيقونة قبعة التخرج في الهيدر وصفحات المحتوى، يصل إلى حساب المدرس التعليمي الموجود بالفعل (يستخدمه ولي الأمر كذلك) بدون تعديل صلاحيات Super Admin.
- عرض أربعة أنواع أسئلة يدعمها المحرك الحالي: اختيار من متعدد، صح أو خطأ، وصل عمودين، وترتيب الجمل؛ مع نماذج رسومية توضح Excel → AI → Question Bank → Homework.
- تعريب وترجمة الرسائل التسويقية الجديدة للغات موقع School PDF الأربع عشرة، مع بقاء بوابة حسابات المدرسين عربية/إنجليزية في هذا الإصدار.
- إصدار ويب **1.1.18** يتضمن Setup ZIP نظيفًا و**Update ZIP موقّعًا من 1.1.17 إلى 1.1.18**. ليس تحديثًا لتطبيق Android، ولا يضيف توليد أسئلة آلي داخل السيرفر.

## English
- Responsive, localized educator/parent onboarding and a truthful Excel → optional external AI → reviewed question import → shareable homework flow on the public homepages.
- Prominent teacher/parent registration CTA, the four supported interactive question types, and functional account entry links.
- Signed administrator ZIP update **1.1.17 → 1.1.18**. The student and educator portals remain operationally Arabic/English; AI completion is external and requires human review.

## Production acceptance
Only distribute the final GitHub Actions **VERIFIED** update after Ed25519 trust-key continuity, SHA-256 validation, real previous-version 1.1.17 Setup-to-1.1.18 Update CI test, clean Setup ZIP installation, data/upload retention and backup/recovery checks pass on the same final commit. Never overwrite the installed site with a Setup ZIP, and do not claim a live cPanel deployment before the administrator actually installs the Update ZIP.

---

## Previous: v1.1.17

# School PDF Web v1.1.17 — إصلاح زر فتح واجبات الطالب في التطبيق

## العربية
- إصلاح زر **الدخول من التطبيق** في صفحة رابط الطالب الشخصي على متصفح Chrome في أندرويد باستخدام Android Intent موجّه صراحةً إلى حزمة School PDF الرسمية `com.fiftysols.schoolpdf`.
- لو الجهاز لا يستطيع تشغيل التطبيق أو كانت النسخة قديمة، يرجع الطالب إلى صفحة الاختيار مع رسالة واضحة تطلب تثبيت/تحديث School PDF أو اختيار الدخول من الويب.
- الرجوع للويب لا يستهلك رابط الدخول الشخصي. يظل الرابط صالحًا لمرة واحدة ولمدة 72 ساعة، ولا تُرسل بيانات الدخول إلى Google Play أو جهات خارجية.
- دعم iPhone واختيار الدخول من المتصفح وباقي بيانات الطلاب والواجبات يظل كما هو.
- إصدار ويب جديد **1.1.17** بملف Setup ZIP للتثبيت الجديد وملف Update ZIP موقّع للترقية المدعومة من **1.1.16 إلى 1.1.17**، بعد اختبار الحزمتين من نفس Commit.
- يلزم توفر نسخة School PDF للهاتف التي تدعم استقبال روابط الواجبات؛ تحديث الموقع وحده لا يضيف هذه الإمكانية إلى نسخة قديمة من التطبيق.

## English
- Android Chrome student access button now uses an explicit package-scoped `intent://` deep link, with a secure same-site fallback and actionable error text.
- A failed app launch never consumes the one-time student invite or discloses it to the app store. Web login and iOS behavior are unchanged.
- Signed cPanel update path: **1.1.16 → 1.1.17**. The app installed on the phone must already support student homework deep links.

## Production gates
Require Laravel regressions, trusted Ed25519 signer, SHA-256, exact verified **1.1.16 Setup → 1.1.17 Update** preservation/rollback tests, fresh install tests, and same-final-commit CI. A GitHub build alone does not establish successful deployment to live cPanel or installation of the compatible Android app. Never use Setup ZIP over an installed site.

---

## Previous: v1.1.16

# School PDF Web v1.1.16 — Advanced Search, Editable Homework, Matching & Ordering

## Two new interactive question formats
- **وصل العمودين / Matching:** the teacher enters 2–8 correct left/right pairs; students match shuffled right-column choices on the Web and in the mobile app.
- **ترتيب الجمل / Ordering:** the teacher enters 2–8 sentences in the correct order, and the student reorders the shuffled presentation with up/down controls.
- Both formats are graded automatically with all-or-nothing per-question points. Question keys are not returned to the student before submission.
- **Excel sample upgrade:** Questions sheet now includes left_1..left_8, right_1..right_8, sentence_1..sentence_8. Examples and bilingual ChatGPT instructions explain both types; the old 12-column Excel import remains accepted for MCQ/TrueFalse.
- This feature uses additive, snapshot-safe fields for question type and answer key; previously assigned homework and attempt history are not rewritten.



## العربية
- **لوحة المدرس → بنك الأسئلة:** بحث متقدم على بنك المدرس بالكامل (مش آخر 250 سؤال فقط) بنص السؤال أو ID، التصنيف، التاج، نوع السؤال، مدى الدرجات، والترتيب؛ مع تقسيم النتائج إلى صفحات من 20 سؤالًا.
- **تعديل الأسئلة:** إمكانية تعديل نص السؤال، التصنيف والتاجات، الاختيارات، الإجابة الصحيحة والدرجة من حساب صاحب السؤال فقط. الواجبات السابقة تحتفظ بنسخ مستقلة ولا تتغير درجات الطلاب بأثر رجعي.
- **تعديل الواجب:** المدرس يقدر يغيّر العنوان والموعد والمجموعة للمسودة، ويستبدل أسئلة المسودة باختيار يدوي أو تصنيف/تاج كامل. بعد نشر الواجب، الأسئلة والمجموعة مقفولة لحماية التصحيح؛ يمكن تعديل العنوان والموعد وخيار المحاولات.
- **السماح بأكثر من محاولة:** Checkbox مستقل في إنشاء الواجب وفي تعديل إعداداته. الوضع الافتراضي = محاولة واحدة مثل السابق. عند تفعيله، يمكن للطالب إعادة التسليم قبل الموعد النهائي؛ لا يتم حذف المحاولات أو درجاتها السابقة.
- **نتائج الطالب:** سجل رقم كل محاولة ودرجتها وتاريخها وأفضل درجة وآخر درجة، على الويب وداخل تطبيق Android/iOS Build 18، مع استمرار جلسة الطالب الواحدة.
- **نتائج المدرس:** آخر نتيجة للطالب وعدد محاولاته وأفضل درجة من لوحة النتائج.
- **رابط الطالب الشخصي:** المعلم يولّد رابط دخول من لوحة المجموعة ويشاركه عبر واتساب. الرابط يعرض **خيارين للطالب: فتح الواجبات من الويب أو فتح تطبيق School PDF**؛ الدخول مباشرة بدون إدخال كلمة المرور، والاختيار من التطبيق يفتح تبويب Homework.
- كل رابط يُستخدم مرة واحدة خلال 72 ساعة، ويحفظ السيرفر بصمة الرابط لا السر الأصلي؛ يمكن للمدرس إلغاء الروابط أو تجديدها، وعند الدخول يُغلق الجهاز السابق تلقائيًا. معاينة واتساب أو تحميل صفحة الاختيار لا تستهلك الرابط.

- ترحيل تاريخي آمن إلى جدول محاولات مستقل، مع الاحتفاظ بالنتيجة الأخيرة في الجدول القديم لتوافق العملاء السابقين. الترقيات لا تحذف ملف البيئة أو ملفات المستخدمين أو قاعدة بيانات الواجبات.
- تحديث ويب موقّع من **1.1.15 إلى 1.1.16**؛ يتم رفعه من صفحة System Updates بدون إعادة تثبيت أو تشغيل Composer/Terminal على استضافة الإنتاج.

## English
- Teacher question-bank search now queries the full teacher-owned database with pagination, filters for body/ID, category, tag, question type, point range, and sorting.
- Safe teacher-only question editor and editable homework settings. Draft question sets are editable; published question keys/order and group remain immutable.
- Opt-in multiple submissions per assignment (single-attempt default), transactionally retained attempt history, latest/best grades, and student progress on web + mobile Build18.
- Legacy single-submission data is backfilled into an attempt history without changing old grades. Existing published homework snapshots stay intact.
- Teacher-generated single-use student login links offer an explicit **Web** or **Mobile App** choice. A consumed link signs into homework immediately, expires after 72 hours if unused, can be revoked, and invalidates earlier device sessions. Link previews are never redeemed.

- Verified signed update ZIP supports **1.1.15 → 1.1.16**, from the same tested SHA as the Setup ZIP.

## Production acceptance
Require Laravel tests, mobile AR/EN navigation/Flutter analysis, exact signed Setup installation, actual signed upgrade from verified 1.1.15 Setup, historical database retention/migration tests, backup recovery, manifest SHA-256/Ed25519 checks and successful final-commit CI. Do not use Setup ZIP on an installed site; keep a tested backup before upgrading.

---

## Previous: v1.1.15

# School PDF Web v1.1.15 — اختيار أسئلة الواجب بالكامل حسب التصنيف أو التاج

## العربية
- في **لوحة المدرس → الواجبات → إنشاء واجب**، أصبح ممكن اختيار **كل أسئلة تصنيف (Category)** أو **كل أسئلة وسم (Tag)** بضغطة واحدة.
- اختيار أكثر من تصنيف وأكثر من تاج في نفس الواجب يجمع النتائج **بدون أي تكرار**، مع الاحتفاظ بإضافة سؤال فردي أو استبعاد سؤال معين.
- الاختيار يشمل **بنك أسئلة المدرس كاملًا** حتى لو واجهة القائمة تعرض آخر 250 سؤال فقط؛ ولا يختار أبدًا أسئلة مدرس آخر.
- الحد الأعلى 50 سؤالًا لكل واجب، ولا تُنشأ مسودة لو لم توجد أسئلة أو تجاوز الاختيار العدد المسموح به.
- كل واجب يحتفظ بنسخة مستقلة من نص السؤال وخياراته وإجابته الصحيحة ودرجاته؛ الواجبات المنشورة ونتائج الطلاب السابقة لا تتغير.
- واجهة عربية/إنجليزية مع عدد الأسئلة لكل تصنيف أو تاج، وإمكانية اختيار مجموعات متعددة من الأسئلة.
- **تحديث ويب موقّع من 1.1.14 إلى 1.1.15**؛ لا يحتاج المدرس ولا صاحب الاستضافة إلى Terminal أو Composer عند التحديث من لوحة الإدارة.

## English
- Teacher Homework creation: choose entire categories or tags from your own question bank.
- Supports combining several categories/tags with manual inclusions and per-question exclusions; duplicate questions are included once.
- Full-bank selection, even when only 250 latest questions are rendered in the UI; server enforces teacher ownership and 50-question maximum.
- Preserves the existing question snapshots and published homework; no migrations or mobile AAB changes.
- Signed cPanel Admin Update ZIP supports **1.1.14 → 1.1.15** after exact archive upgrade and backup/recovery checks.

## Deployment acceptance
Publish Setup and signed Update ZIP from one tested SHA only after passing Laravel tests, actual 1.1.14 verified Setup → 1.1.15 Update upgrade, clean install, tamper/replay verification, backup/data preservation and recovery. Fresh Setup ZIP is **not** for upgrading installed sites.

---

## Previous: v1.1.14

# School PDF Web v1.1.14 — Teacher Question Bank Excel Import

## العربية
- **لوحة المدرس → بنك الأسئلة:** زر **تحميل نموذج Excel** مباشرة من حساب المدرس.
- قالب XLSX جاهز من ثلاث أوراق: Questions (فارغة للاستيراد)، Examples (أمثلة غير مستوردة)، Instructions (التعليمات وبرومبت ChatGPT).
- يرسل المدرس النموذج وورقة الأسئلة إلى ChatGPT ويعيد رفع ملف XLSX، ثم تظهر شاشة معاينة تعرض الأسئلة والاختيارات والإجابة الصحيحة والدرجة.
- دعم اختيار من متعدد (2–6 اختيارات) وصح/خطأ (اختياران)، وتصنيفات وتاجات باللغتين العربية والإنجليزية.
- **لا يتم الحفظ إلا بعد تأكيد المدرس**؛ أي صف به خطأ أو إجابة غير محددة يمنع الاستيراد بالكامل. حد أقصى 200 سؤال/ملف، 3 ميجابايت.
- عزل بنك كل مدرس عن الآخرين، وتخزين معاينة مؤقتة ومشفرة داخل السيرفر، ومنع الصيغ التنفيذية والروابط الخارجية وملفات Excel غير الآمنة.
- استيراد الأسئلة لا ينشئ واجبًا ولا ينشره تلقائيًا، ولا يغيّر نتائج الطلاب أو الواجبات المنشورة.
- تحديث Web ZIP موقّع من **1.1.13 → 1.1.14** مع حفظ قاعدة البيانات والإعدادات والملفات؛ يدعم استضافة cPanel دون أوامر Terminal للمستخدم.

## English
- Teacher Dashboard → Question Bank offers an **Excel template download** and XLSX upload.
- ChatGPT-ready template with an empty Questions sheet, separate Examples, and bilingual Instructions.
- Server-side validation and full preview before an explicit teacher confirmation; no partial imports, no auto-publishing.
- Teacher-scoped question bank, secure encrypted private staging, spreadsheet/formula validation, all-or-nothing database insert, and duplicate rejection.
- Verified signed Dashboard Update ZIP supports **1.1.13 → 1.1.14** only.

## Release gates
Require Laravel feature tests, exact-archive clean install, signed update of the previous verified production Setup, data preservation, ZIP tampering and signature checks, and a consistent final Git SHA. Never install a fresh-setup ZIP over an existing website. Publication to the live cPanel hosting remains an owner action and must be verified separately.

---

## Previous: v1.1.13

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

- مراجعة التدريب بعد التسليم: الإجابة الصحيحة بالأخضر والخاطئة بالأحمر، وإعجابات مستقلة وبلاغات مرتبطة بالسؤال مع عدادات وفلاتر ومراجعة البلاغات في لوحة الإدارة.
