<x-shell title="School PDF — App News">
 <div class="row"><h1>أخبار التطبيق / App News</h1><a class="btn" href="{{ route('admin.dashboard') }}">Dashboard</a></div>
 @if(session('ok'))<p class="ok">{{ session('ok') }}</p>@endif
 @if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
 <div class="card"><h2>إعدادات الشريط / News settings</h2>
 <form method="post" action="{{ route('admin.app-news.settings') }}">@csrf
 <label>حالة الشريط / Enabled</label><select name="enabled"><option value="1" @selected($settings->enabled)>Enabled</option><option value="0" @selected(!$settings->enabled)>Disabled</option></select>
 <label>سرعة الحركة / Pixels per second</label><input type="number" name="speed" min="15" max="100" value="{{ $settings->speed }}" required>
 <p><button>حفظ / Save</button></p></form></div>
 <p class="muted">الأخبار تظهر حسب الترتيب المحدد، ثم رقم الخبر. مواعيد العرض بتوقيت الخادم. / News displays by order, then ID. Schedule uses server time. Destinations are allowlisted.</p>
 @include('admin.app-news-form',['item'=>null])
 @foreach($items as $item)
 @include('admin.app-news-form',['item'=>$item])
 @endforeach
 {{ $items->links() }}
</x-shell>
