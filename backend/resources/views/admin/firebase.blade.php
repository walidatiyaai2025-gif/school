<x-shell title="School PDF — Firebase Push">
<div class="row" style="justify-content:space-between">
  <h1>🔔 إعدادات Firebase للإشعارات</h1>
  <a class="btn" href="{{ route('admin.dashboard') }}">← لوحة الإدارة</a>
</div>
@if(session('status'))<p class="ok">{{ session('status') }}</p>@endif
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
<div data-admin-tabs="firebase">
  <section class="card" data-admin-panel="connection" data-tab-ar="حالة الاتصال" data-tab-en="Connection">
    <h2>حالة الاتصال</h2>
    @if($settings)
      <p class="ok">تم حفظ حساب الخدمة بشكل مشفر ✓</p>
      <p>Firebase Project: <strong dir="ltr">{{ $settings->project_id }}</strong></p>
      <p class="muted">آخر اختبار مصادقة: {{ $settings->last_verified_at?->format('Y-m-d H:i') ?? 'لم يُختبر' }}</p>
      <form action="{{ route('admin.firebase.verify') }}" method="post">
        @csrf
        <button>اختبار اتصال Google OAuth</button>
      </form>
      <p class="muted">الاختبار يؤكد صلاحية المصادقة فقط؛ نجاح توصيل إشعار FCM يحتاج تجربة إرسال منفصلة.</p>
    @else
      <p class="error">لم يتم رفع حساب خدمة Firebase من لوحة الإدارة.</p>
    @endif
  </section>
  <section class="card" data-admin-panel="connect" data-tab-ar="الربط" data-tab-en="Connect">
    <h2>ربط Firebase بدون cPanel</h2>
    <p>Firebase Console → Project Settings → Service Accounts → Generate New Private Key. ارفع ملف JSON هنا مباشرة؛ سيتم فحصه ثم تشفيره على خادم الموقع.</p>
    <form action="{{ route('admin.firebase.save') }}" method="post" enctype="multipart/form-data">
      @csrf
      <label for="service_account">Firebase Admin Service Account (.json)</label>
      <input id="service_account" name="service_account" type="file" accept=".json,application/json" required>
      <p class="muted">الحد الأقصى 128KB. الملف لا يُحفظ في public_html، ولا يُعرض المفتاح الخاص في الصفحة أو في GitHub.</p>
      <button>تحقق من الحساب واحفظه بأمان</button>
    </form>
  </section>
@if($settings)
<section class="card" data-admin-panel="remove" data-tab-ar="إزالة الربط" data-tab-en="Remove connection">
  <h2>إزالة إعدادات Firebase المخزنة في لوحة الإدارة</h2>
  <p class="muted">يمكنك استبدال المفتاح برفع JSON جديد. الإزالة توقف الاعتماد على المفتاح المخزن، لكنها لا تغير إعدادات الاستضافة القديمة إن وُجدت.</p>
  <form action="{{ route('admin.firebase.remove') }}" method="post" onsubmit="return confirm('إزالة بيانات اعتماد Firebase المخزنة؟')">
    @csrf
    <button class="danger">إزالة البيانات المخزنة</button>
  </form>
</section>
@endif
</div></x-shell>
