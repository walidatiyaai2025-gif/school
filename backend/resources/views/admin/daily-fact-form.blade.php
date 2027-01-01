@php
 $text=$item?json_decode($item->translations,true):[];
 $key=(string)($item->id??'new');
 $restore=old('_fact_form')===$key;
 $value=fn($path,$default)=>$restore?old($path,$default):$default;
 $selectedDate=request()->query('date');
 $defaultDate=is_string($selectedDate)&&in_array($selectedDate,array_column($coverage,'date'),true)?$selectedDate:today()->toDateString();
 $labels=['question'=>['السؤال','Question'],'teaser'=>['تلميح','Teaser'],'body'=>['الإجابة','Answer'],'deeper'=>['تفاصيل إضافية','Go deeper']];
@endphp
<div class="card fact-edit">
 <details id="fact-{{ $key }}" @if(!$item || request()->integer('edit')===$item->id || $restore) open @endif>
  <summary>
   @if($item)
    <bdi class="pill">{{ $item->publish_date }}</bdi>
    @if(!$item->enabled)<span class="muted" data-v4-ar="مسودة" data-v4-en="Draft">مسودة</span>@endif
    @if($send = $sends->get($item->id))
     <a class="pill" href="{{ route('admin.notifications.show', $send->id) }}"
        data-v4-ar="نجح {{ $send->sent_count }} / فشل {{ $send->failed_count }}"
        data-v4-en="Sent {{ $send->sent_count }} / Failed {{ $send->failed_count }}">نجح {{ $send->sent_count }} / فشل {{ $send->failed_count }}</a>
    @else
     <span class="muted" data-v4-ar="لم يُرسل بعد" data-v4-en="Not sent yet">لم يُرسل بعد</span>
    @endif
    <span data-v4-ar="{{ $text['ar']['question'] }}" data-v4-en="{{ $text['en']['question'] }}">{{ $text['ar']['question'] }}</span>
   @else
    <span data-v4-ar="إضافة معلومة" data-v4-en="Add a fact">إضافة معلومة</span>
   @endif
  </summary>
  <form method="post" action="{{ $item?route('admin.daily-facts.update',$item->id):route('admin.daily-facts.create') }}">
   @csrf
   <input type="hidden" name="_fact_form" value="{{ $key }}">
   <div class="grid">
    <label><span data-v4-ar="تاريخ النشر" data-v4-en="Publish date">تاريخ النشر</span>
     <input type="date" name="publish_date" required value="{{ $value('publish_date',$item->publish_date??$defaultDate) }}">
    </label>
    <label><span data-v4-ar="التصنيف" data-v4-en="Category">التصنيف</span>
     <select name="category">
      <option value="" data-v4-ar="عام" data-v4-en="General">عام</option>
      @foreach(\App\Http\Controllers\Admin\DailyFactController::CATEGORIES as $code=>[$ar,$en])
       <option value="{{ $code }}" @selected($value('category',$item->category??'')===$code) data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</option>
      @endforeach
     </select>
    </label>
    <label><span data-v4-ar="الحالة" data-v4-en="Status">الحالة</span>
     <select name="enabled">
      <option value="1" @selected($value('enabled',$item->enabled??true)) data-v4-ar="مفعّلة" data-v4-en="Enabled">مفعّلة</option>
      <option value="0" @selected(!$value('enabled',$item->enabled??true)) data-v4-ar="مسودة" data-v4-en="Draft">مسودة</option>
     </select>
    </label>
   </div>
   <label><span data-v4-ar="رابط المصدر الموثوق (HTTPS)" data-v4-en="Verified source URL (HTTPS)">رابط المصدر الموثوق (HTTPS)</span>
    <input dir="ltr" type="url" pattern="https://.+" name="source_url" maxlength="2048" required value="{{ $value('source_url',$item->source_url??'') }}">
   </label>
   <label><span data-v4-ar="رابط إضافي اختياري (HTTPS)" data-v4-en="Optional extra link (HTTPS)">رابط إضافي اختياري (HTTPS)</span>
    <input dir="ltr" type="url" pattern="https://.+" name="link_url" maxlength="2048" value="{{ $value('link_url',$item->link_url??'') }}">
   </label>
   <p class="muted" data-v4-ar="عند إضافة رابط، اكتب نصه بالعربية والإنجليزية ليظهر مع المعلومة مجانًا." data-v4-en="For an extra link, add Arabic and English link text. The link appears in the free section.">عند إضافة رابط، اكتب نصه بالعربية والإنجليزية ليظهر مع المعلومة مجانًا.</p>
   <p class="muted" data-v4-ar="العربية والإنجليزية مطلوبتان. تُستخدم الإنجليزية للحقول المترجمة الفارغة." data-v4-en="Arabic and English are required. Missing translations use English.">العربية والإنجليزية مطلوبتان. تُستخدم الإنجليزية للحقول المترجمة الفارغة.</p>
   @foreach(\App\Http\Controllers\Admin\DailyFactController::LOCALES as $locale)
    @php $needed=in_array($locale,['ar','en'],true); @endphp
    <details @if($needed || $errors->has("translations.$locale.*")) open @endif>
     <summary><bdi>{{ $locale }}</bdi> {{ $needed?'*':'' }}</summary>
     <div class="grid">
      @foreach(\App\Http\Controllers\Admin\DailyFactController::LIMITS as $field=>$limit)
       <label><span data-v4-ar="{{ $labels[$field][0] }}" data-v4-en="{{ $labels[$field][1] }}">{{ $labels[$field][0] }}</span>
        <textarea name="translations[{{ $locale }}][{{ $field }}]" dir="auto" maxlength="{{ $limit }}" @required($needed)>{{ $value("translations.$locale.$field",$text[$locale][$field]??'') }}</textarea>
       </label>
      @endforeach
     </div>
     <label><span data-v4-ar="نص الرابط الإضافي" data-v4-en="Extra link text">نص الرابط الإضافي</span>
      <input dir="auto" type="text" name="translations[{{ $locale }}][link_text]" maxlength="100" value="{{ $value("translations.$locale.link_text",$text[$locale]['link_text']??'') }}">
     </label>
    </details>
   @endforeach
   <button type="submit" class="mt-3" data-v4-ar="حفظ المعلومة" data-v4-en="Save fact">حفظ المعلومة</button>
  </form>
  @if($item)
   <form method="post" action="{{ route('admin.daily-facts.destroy',$item->id) }}" onsubmit="return confirm(document.documentElement.lang==='en'?'Delete this fact?':'حذف المعلومة؟')">
    @csrf @method('DELETE')
    <button type="submit" class="danger mt-2" data-v4-ar="حذف" data-v4-en="Delete">حذف</button>
   </form>
  @endif
 </details>
</div>
