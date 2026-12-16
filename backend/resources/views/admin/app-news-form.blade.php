@php $translations=$item?json_decode($item->translations,true):[]; @endphp
<div class="card">
 <details @if(!$item) open @endif><summary>{{ $item ? '#'.$item->id.' · '.($translations['ar']??'') : 'إضافة خبر / Add news' }}</summary>
 <form method="post" action="{{ $item?route('admin.app-news.update',$item->id):route('admin.app-news.create') }}">@csrf
 @foreach(\App\Http\Controllers\Admin\AppNewsController::LOCALES as $locale)
 <label>{{ $locale }}</label><textarea name="translations[{{ $locale }}]" maxlength="500" required dir="auto">{{ $translations[$locale]??'' }}</textarea>
 @endforeach
 <label><span data-v4-ar="الوجهة" data-v4-en="Destination">الوجهة</span></label><select name="destination">
 @foreach(['text'=>'Text only','device_pdf'=>'Device PDF','teacher_signup'=>'Teacher / parent registration','games'=>'Games'] as $key=>$label)
 <option value="{{ $key }}" @selected(($item->destination??'text')===$key)>{{ $label }}</option>
 @endforeach
 </select>
 <label><span data-v4-ar="الترتيب" data-v4-en="Order">الترتيب</span></label><input type="number" name="sort_order" min="0" max="100000" value="{{ $item->sort_order??0 }}" required>
 <label><span data-v4-ar="الحالة" data-v4-en="Status">الحالة</span></label><select name="enabled"><option value="1" @selected($item->enabled??true)><span data-v4-ar="مفعّل" data-v4-en="Enabled">مفعّل</span></option><option value="0" @selected(isset($item)&&!$item->enabled)><span data-v4-ar="معطّل" data-v4-en="Disabled">معطّل</span></option></select>
 <label><span data-v4-ar="بداية العرض" data-v4-en="Starts at">بداية العرض</span></label><input type="datetime-local" name="starts_at" value="{{ isset($item->starts_at)?str_replace(' ','T',substr($item->starts_at,0,16)):'' }}">
 <label><span data-v4-ar="نهاية العرض" data-v4-en="Ends at">نهاية العرض</span></label><input type="datetime-local" name="ends_at" value="{{ isset($item->ends_at)?str_replace(' ','T',substr($item->ends_at,0,16)):'' }}">
 <p><button><span data-v4-ar="حفظ" data-v4-en="Save">حفظ</span></button></p>
 </form>
 @if($item)<form method="post" action="{{ route('admin.app-news.destroy',$item->id) }}" onsubmit="return confirm('Delete news?')">@csrf @method('DELETE')<button class="danger"><span data-v4-ar="حذف" data-v4-en="Delete">حذف</span></button></form>@endif
 </details>
</div>
