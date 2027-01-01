<x-shell title="School PDF — Daily facts">
<style>
 .fact-days{display:grid;gap:7px;grid-template-columns:repeat(7,minmax(0,1fr))}
 .fact-days a{display:flex;flex-direction:column;align-items:center;border-radius:12px;padding:9px 2px;border:1px solid #9ddbc4;color:#07634a;background:#e9faf1;text-decoration:none;font-size:13px}
 .fact-days a.empty{border-color:#f1bfc4;background:#fff1f2;color:#9f2040}
 .fact-days a:hover,.fact-days a:focus-visible{outline:2px solid currentColor}
 .fact-edit summary{cursor:pointer;line-height:1.8;font-weight:600}
 .fact-edit details[open]>summary{margin-bottom:12px}
 .fact-edit :target{scroll-margin-top:80px}
 .fact-edit textarea{min-height:72px}
 @media(max-width:620px){.fact-days{grid-template-columns:repeat(auto-fit,minmax(76px,1fr))}}
</style>
<h1 data-v4-ar="معلومة كل يوم" data-v4-en="Daily facts">معلومة كل يوم</h1>
@if(session('ok'))
 @php $ok=['Fact saved.'=>'تم حفظ المعلومة.','Fact deleted.'=>'تم حذف المعلومة.','Fact settings saved.'=>'تم حفظ الإعدادات.'][session('ok')]??session('ok'); @endphp
 <p class="ok" data-v4-ar="{{ $ok }}" data-v4-en="{{ session('ok') }}">{{ $ok }}</p>
@endif
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
<section class="card">
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
  <h2 data-v4-ar="جدول النشر لأسبوعين" data-v4-en="Two-week schedule">جدول النشر لأسبوعين</h2>
  <span class="muted" data-v4-ar="اختر يومًا للتعديل أو الإضافة بتوقيت الخادم" data-v4-en="Select a day to edit or add a fact in server time">اختر يومًا للتعديل أو الإضافة بتوقيت الخادم</span>
 </div>
 <div class="fact-days">
  @foreach($coverage as $day)
   @php
    $filled=$day['has_fact'];
    $params=$filled?['panel'=>'list','edit'=>$day['fact_id']]:['panel'=>'new','date'=>$day['date']];
    $target=$filled?'fact-'.$day['fact_id']:'fact-new';
   @endphp
   <a class="{{ $filled?'published':'empty' }}" href="{{ route('admin.daily-facts.index',$params) }}#{{ $target }}">
    <strong dir="ltr"><time datetime="{{ $day['date'] }}">{{ substr($day['date'],8) }}/{{ substr($day['date'],5,2) }}</time></strong>
    <span data-v4-ar="{{ $filled?'مجدولة':'فارغ' }}" data-v4-en="{{ $filled?'Scheduled':'Empty' }}">{{ $filled?'مجدولة':'فارغ' }}</span>
   </a>
  @endforeach
 </div>
</section>
<div data-admin-tabs="facts" data-default-panel="list">
 <section data-admin-panel="list" data-tab-ar="بنك المعلومات" data-tab-en="Fact bank">
  @foreach($items as $item)
   @include('admin.daily-fact-form',['item'=>$item])
  @endforeach
  <x-admin-pager :paginator="$items" panel="list" />
 </section>
 <section data-admin-panel="new" data-tab-ar="معلومة جديدة" data-tab-en="New fact">
  @include('admin.daily-fact-form',['item'=>null])
 </section>
 <section class="card" data-admin-panel="settings" data-tab-ar="الإعدادات" data-tab-en="Settings">
  <form method="post" action="{{ route('admin.daily-facts.settings') }}">@csrf
   <div class="grid">
    <label><span data-v4-ar="عرض الميزة" data-v4-en="Daily facts">عرض الميزة</span>
     <select name="enabled">
      <option value="1" @selected($settings->enabled) data-v4-ar="مفعّل" data-v4-en="Enabled">مفعّل</option>
      <option value="0" @selected(!$settings->enabled) data-v4-ar="معطّل" data-v4-en="Disabled">معطّل</option>
     </select>
    </label>
    <label><span data-v4-ar="مدة الأرشيف بالأيام" data-v4-en="Archive days">مدة الأرشيف بالأيام</span>
     <input type="number" name="archive_days" min="7" max="90" value="{{ $settings->archive_days }}" required>
    </label>
    <label><span data-v4-ar="إشعار معلومة جديدة" data-v4-en="New-fact push notification">إشعار معلومة جديدة</span>
     <select name="push_enabled">
      <option value="1" @selected($settings->push_enabled ?? true) data-v4-ar="مفعّل" data-v4-en="Enabled">مفعّل</option>
      <option value="0" @selected(!($settings->push_enabled ?? true)) data-v4-ar="معطّل" data-v4-en="Disabled">معطّل</option>
     </select>
    </label>
    <label><span data-v4-ar="وقت إرسال الإشعار" data-v4-en="Push send time">وقت إرسال الإشعار</span>
     <input type="time" name="push_time" value="{{ $settings->push_time ?? '09:00' }}" required>
    </label>
    <label><span data-v4-ar="المنطقة الزمنية للإشعار" data-v4-en="Push timezone">المنطقة الزمنية للإشعار</span>
     <input dir="ltr" type="text" name="push_timezone" list="fact-timezones" maxlength="64" value="{{ $settings->push_timezone ?? 'Asia/Kuwait' }}" required>
     <datalist id="fact-timezones">
      @foreach(['Asia/Kuwait','Asia/Riyadh','Africa/Cairo','Asia/Dubai','Europe/London','UTC'] as $zone)<option value="{{ $zone }}">@endforeach
     </datalist>
    </label>
   </div>
   <p class="muted" data-v4-ar="يُرسل الإشعار مرة واحدة للأجهزة الموافقة على الإشعارات، بلغة كل جهاز، عند حلول تاريخ المعلومة والوقت المحدد. المعلومة المحفوظة لليوم تُرسل فورًا إذا كان وقتها قد حان." data-v4-en="The push is sent once to opted-in devices, in each device's language, when the fact date and time arrive. A fact saved for today sends immediately if its time has come.">يُرسل الإشعار مرة واحدة للأجهزة الموافقة على الإشعارات، بلغة كل جهاز، عند حلول تاريخ المعلومة والوقت المحدد.</p>
   <button type="submit" data-v4-ar="حفظ الإعدادات" data-v4-en="Save settings">حفظ الإعدادات</button>
  </form>
 </section>
</div>
</x-shell>
