<x-shell title="School PDF — Mobile App Updates">
 <div class="row" style="justify-content:space-between">
  <div><h1>📱 تحديثات تطبيق School PDF</h1><p class="muted">App Store / Google Play update controls</p></div>
  <div class="row"><a class="btn secondary" href="{{ route('admin.dashboard') }}">العودة للداشبورد</a><a class="btn secondary" href="{{ route('admin.updates') }}">تحديثات الداشبورد</a></div>
 </div>
 @if(session('ok'))<p class="ok">{{ session('ok') }}</p>@endif
 @if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
 <div class="card">
  <h2>⚠️ قواعد التفعيل</h2>
  <p>التحديث الإجباري لا يتم تفعيله إلا بعد نشر نسخة جديدة فعلًا في المتجر والتأكد أن المتجر يعرضها للمستخدمين. ابدأ دائمًا بترك Force Update غير مفعل، ثم سجل رقم Build المنشور، وبعدها فعل الحد الأدنى المسموح.</p>
  <p class="muted">لن يظهر الحظر الإجباري عندما يكون المستخدم على الإصدار الأدنى أو أحدث. عند عدم توفر الإنترنت تفشل المراجعة بأمان حتى لا تتوقف أدوات PDF المحلية.</p>
 </div>
 <div data-admin-tabs="mobile">
 @foreach(['android'=>'Google Play — Android','ios'=>'Apple App Store — iOS'] as $platform=>$name)
 @php $policy=$policies[$platform]??null; @endphp
 <div class="card" data-admin-panel="{{ $platform }}" data-tab-ar="{{ $name }}" data-tab-en="{{ $name }}"><h2>{{ $name }}</h2>
  <form method="post" action="{{ route('admin.mobile-updates.save') }}">@csrf
   <input type="hidden" name="platform" value="{{ $platform }}">
   <label>آخر رقم Build متاح فعليًا في المتجر</label>
   <input name="latest_build" type="number" min="0" max="2000000000" value="{{ old('latest_build',$policy->latest_build??0) }}" required>
   <label>أقل رقم Build مسموح بالدخول</label>
   <input name="min_supported_build" type="number" min="0" max="2000000000" value="{{ old('min_supported_build',$policy->min_supported_build??0) }}" required>
   <label>الرابط الرسمي للتحديث</label>
   <input name="store_url" type="url" maxlength="512"
    placeholder="{{ $platform==='android'?'https://play.google.com/store/apps/details?id=com.fiftysols.schoolpdf':'https://apps.apple.com/.../app/...' }}"
    value="{{ old('store_url',$policy->store_url??'') }}">
   <label class="option"><input class="small-checkbox" type="checkbox" name="release_published" value="1" {{ old('release_published',$policy->release_published??false)?'checked':'' }}>
    تم نشر النسخة فعليًا في المتجر (Confirmed published)</label>
   <label class="option"><input class="small-checkbox" type="checkbox" name="force_update" value="1" {{ old('force_update',$policy->force_update??false)?'checked':'' }}>
    تفعيل التحديث الإجباري للإصدارات الأقل من الحد الأدنى</label>
   <p><button>حفظ سياسة {{ $platform==='android'?'Android':'iOS' }}</button></p>
  </form>
 </div>
 @endforeach
 </div>
</x-shell>
