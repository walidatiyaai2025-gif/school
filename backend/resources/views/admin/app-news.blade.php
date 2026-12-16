<x-shell title="School PDF — App News">
 <div class="row"><h1><span data-v4-ar="أخبار التطبيق" data-v4-en="App News">أخبار التطبيق</span></h1><a class="btn" href="{{ route('admin.dashboard') }}"><span data-v4-ar="لوحة الإدارة" data-v4-en="Dashboard">لوحة الإدارة</span></a></div>
 @if(session('ok'))<p class="ok">{{ session('ok') }}</p>@endif
 @if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
 <div data-admin-tabs="news" data-default-panel="list"><div class="card" data-admin-panel="settings" data-tab-ar="الإعدادات" data-tab-en="Settings"><h2><span data-v4-ar="إعدادات الشريط" data-v4-en="News settings">إعدادات الشريط</span></h2>
 <form method="post" action="{{ route('admin.app-news.settings') }}">@csrf
 <label><span data-v4-ar="حالة الشريط" data-v4-en="Enabled">حالة الشريط</span></label><select name="enabled"><option value="1" @selected($settings->enabled) data-v4-ar="مفعّل" data-v4-en="Enabled">مفعّل</option><option value="0" @selected(!$settings->enabled) data-v4-ar="معطّل" data-v4-en="Disabled">معطّل</option></select>
 <label><span data-v4-ar="سرعة الحركة (بكسل/ثانية)" data-v4-en="Pixels per second">سرعة الحركة (بكسل/ثانية)</span></label><input type="number" name="speed" min="15" max="100" value="{{ $settings->speed }}" required>
 <p><button><span data-v4-ar="حفظ" data-v4-en="Save">حفظ</span></button></p></form></div>
 <p class="muted"><span data-v4-ar="الأخبار تظهر حسب الترتيب ثم رقم الخبر. المواعيد بتوقيت الخادم. الوجهات محددة مسبقًا." data-v4-en="News displays by order, then ID. Schedule uses server time. Destinations are allowlisted.">الأخبار تظهر حسب الترتيب ثم رقم الخبر. المواعيد بتوقيت الخادم. الوجهات محددة مسبقًا.</span></p>
 <section data-admin-panel="new" data-tab-ar="خبر جديد" data-tab-en="New news">@include('admin.app-news-form',['item'=>null])</section><section data-admin-panel="list" data-tab-ar="الأخبار الحالية" data-tab-en="Existing news">
 @foreach($items as $item)
 @include('admin.app-news-form',['item'=>$item])
 @endforeach
 <x-admin-pager :paginator="$items" panel="list" />
</section></div></x-shell>
