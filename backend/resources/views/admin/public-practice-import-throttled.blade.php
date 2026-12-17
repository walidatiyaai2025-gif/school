<x-shell title="School PDF — Import retry">
<div class="card"><h1>تم الوصول إلى حد الطلبات / Import rate limit reached</h1>
<p>حماية مؤقتة للسيرفر. انتظر {{ $seconds }} ثانية ثم أعد المحاولة من الصفحة التالية. لم يتم تنفيذ هذا الطلب.</p>
<p>Temporary server protection. Wait {{ $seconds }} seconds before retrying from the next page. This request was not executed.</p>
<a class="btn" href="{{ route($resume) }}">العودة للاستيراد / Return to import</a></div>
</x-shell>
