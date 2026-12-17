<x-shell title="School PDF — Google AdSense">
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
<h1 data-v4-ar="إعدادات إعلانات الموقع — Google AdSense" data-v4-en="Website advertising — Google AdSense">إعدادات إعلانات الموقع — Google AdSense</h1>
<a class="btn btn-outline-primary" href="{{ route('admin.ads') }}" data-v4-ar="إعدادات AdMob للتطبيق" data-v4-en="App AdMob settings">إعدادات AdMob للتطبيق</a>
</div>
@if(session('ok'))<div class="ok" role="status">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
<div class="row g-3 mb-3">
<div class="col-md-4"><div class="card h-100"><span data-v4-ar="معرّف الناشر" data-v4-en="Publisher ID">معرّف الناشر</span><strong dir="ltr">{{ $publisher ?? '—' }}</strong></div></div>
<div class="col-md-4"><div class="card h-100"><span data-v4-ar="ملفات التحقق المحلية" data-v4-en="Local verification configuration">ملفات التحقق المحلية</span><strong data-v4-ar="{{ $publisher?'مهيأة محلياً':'غير مهيأة' }}" data-v4-en="{{ $publisher?'Configured locally':'Not configured' }}">{{ $publisher?'مهيأة محلياً':'غير مهيأة' }}</strong></div></div>
<div class="col-md-4"><div class="card h-100"><span data-v4-ar="عرض الإعلانات" data-v4-en="Ad serving">عرض الإعلانات</span><strong data-v4-ar="متوقف — التحقق فقط" data-v4-en="OFF — verification only">متوقف — التحقق فقط</strong></div></div>
</div>
<div data-admin-tabs="adsense" data-default-panel="connection">
<section class="card" data-admin-panel="connection" data-tab-ar="ربط الحساب" data-tab-en="Account connection">
<h2 data-v4-ar="ربط الموقع بحساب AdSense" data-v4-en="Connect the website to AdSense">ربط الموقع بحساب AdSense</h2>
<p data-v4-ar="أدخل معرّف الناشر من حساب AdSense؛ لا تستخدم AdMob App ID أو رقم الوحدة الإعلانية. سننشئ وسيلة التحقق وملف ads.txt تلقائياً." data-v4-en="Enter your AdSense publisher ID, not an AdMob App ID or ad unit. The verification tag and ads.txt record are generated automatically.">أدخل معرّف الناشر من حساب AdSense؛ لا تستخدم AdMob App ID أو رقم الوحدة الإعلانية. سننشئ وسيلة التحقق وملف ads.txt تلقائياً.</p>
<form method="post" action="{{ route('admin.ads.web-verification') }}">@csrf
<label for="web-publisher">AdSense Publisher ID</label>
<input class="form-control" id="web-publisher" name="publisher" dir="ltr" autocomplete="off" maxlength="23" placeholder="ca-pub-0000000000000000" pattern="(ca-)?pub-[0-9]{16}" value="{{ old('publisher',$publisher) }}">
<p class="muted" data-v4-ar="اتركه فارغاً واحفظ لإزالة التحقق. لا يتم تفعيل الإعلانات بهذا الحفظ." data-v4-en="Save an empty field to remove verification. Saving does not enable ads.">اتركه فارغاً واحفظ لإزالة التحقق. لا يتم تفعيل الإعلانات بهذا الحفظ.</p>
<button type="submit" class="btn btn-success" data-v4-ar="حفظ إعدادات AdSense" data-v4-en="Save AdSense settings">حفظ إعدادات AdSense</button>
</form>
<p class="mt-3"><a href="https://adsense.google.com/" target="_blank" rel="noopener noreferrer">Google AdSense Console</a></p>
</section>
<section class="card" data-admin-panel="verification" data-tab-ar="أكواد التحقق و ads.txt" data-tab-en="Verification & ads.txt">
<h2 data-v4-ar="أكواد التحقق الناتجة" data-v4-en="Generated verification records">أكواد التحقق الناتجة</h2>
<label for="adsense-meta">HTML meta tag</label><textarea id="adsense-meta" dir="ltr" rows="2" readonly>{{ $publisher?'<meta name="google-adsense-account" content="'.$publisher.'">':'' }}</textarea>
<label for="adsense-seller">ads.txt</label><textarea id="adsense-seller" dir="ltr" rows="2" readonly>{{ $publisher?'google.com, '.substr($publisher,3).', DIRECT, f08c47fec0942fa0':'' }}</textarea>
<p><a href="{{ url('/ads.txt') }}" target="_blank" rel="noopener noreferrer">{{ url('/ads.txt') }}</a></p>
<p><a href="{{ url('/') }}" target="_blank" rel="noopener noreferrer">{{ url('/') }}</a> · <a href="{{ url('/sitemap.xml') }}" target="_blank" rel="noopener noreferrer">Sitemap</a> · <a href="{{ url('/robots.txt') }}" target="_blank" rel="noopener noreferrer">robots.txt</a></p>
<p data-v4-ar="وسم التحقق يضاف إلى الصفحات التسويقية ومحرر PDF العام، دون تحميل سكربت الإعلانات. إذا طلب Google النطاق الرئيسي 50sols.com، يجب ضبط التحقق وads.txt عليه أيضاً؛ هذه اللوحة لا تعدل نطاقاً آخر." data-v4-en="The verification tag is added to public marketing and PDF pages without loading ad scripts. If Google requires the root domain 50sols.com, configure verification and ads.txt there too; this dashboard cannot modify another domain.">وسم التحقق يضاف إلى الصفحات التسويقية ومحرر PDF العام، دون تحميل سكربت الإعلانات. إذا طلب Google النطاق الرئيسي 50sols.com، يجب ضبط التحقق وads.txt عليه أيضاً؛ هذه اللوحة لا تعدل نطاقاً آخر.</p>
<a href="https://support.google.com/adsense/answer/12169212" target="_blank" rel="noopener noreferrer">Google: site verification</a>
</section>
<section class="card" data-admin-panel="review" data-tab-ar="المراجعة والخصوصية" data-tab-en="Review & privacy">
<h2 data-v4-ar="خطوات التقديم والموافقة" data-v4-en="Review and approval checklist">خطوات التقديم والموافقة</h2>
<ol>
<li data-v4-ar="أضف الموقع أو النطاق المقبول داخل Sites في AdSense." data-v4-en="Add the eligible site or root domain in AdSense Sites.">أضف الموقع أو النطاق المقبول داخل Sites في AdSense.</li>
<li data-v4-ar="اختر Meta tag أو ads.txt للتحقق ثم اطلب المراجعة من Google." data-v4-en="Select meta tag or ads.txt verification and request Google's review.">اختر Meta tag أو ads.txt للتحقق ثم اطلب المراجعة من Google.</li>
<li data-v4-ar="تأكد من ظهور Ready في حساب Google؛ الحالة لا يتم التحقق منها تلقائياً هنا." data-v4-en="Confirm Ready in your Google account; this dashboard does not automatically check Google's status.">تأكد من ظهور Ready في حساب Google؛ الحالة لا يتم التحقق منها تلقائياً هنا.</li>
<li data-v4-ar="اضبط منصة موافقة معتمدة CMP عند الحاجة، وراجع سياسة الخصوصية والجمهور القاصر." data-v4-en="Configure a certified CMP where required and review privacy and minor-audience protections.">اضبط منصة موافقة معتمدة CMP عند الحاجة، وراجع سياسة الخصوصية والجمهور القاصر.</li>
<li data-v4-ar="الإعلانات غير مفعلة حالياً. لا تعرض إعلانات بجوار رفع الصور أو التنزيل أو في صفحات الطلاب والإدارة." data-v4-en="Ad serving is currently disabled. Do not place ads beside upload/download controls or on student or admin pages.">الإعلانات غير مفعلة حالياً. لا تعرض إعلانات بجوار رفع الصور أو التنزيل أو في صفحات الطلاب والإدارة.</li>
</ol>
<p><a href="https://support.google.com/adsense/answer/13554116" target="_blank" rel="noopener noreferrer">Google certified CMP</a> · <a href="{{ url('/privacy') }}" target="_blank" rel="noopener noreferrer">Privacy</a> · <a href="{{ url('/terms') }}" target="_blank" rel="noopener noreferrer">Terms</a></p>
</section>
</div>
</x-shell>
