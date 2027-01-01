<x-shell title="School PDF: Notification details">
@php
 $types = ['daily_fact'=>['معلومة كل يوم','Daily fact'],'campaign'=>['حملة','Campaign'],'test'=>['تجربة','Test']];
 $triggers = ['scheduler'=>['المجدول','Scheduler'],'admin_save'=>['حفظ الإدارة','Admin save'],'api'=>['واجهة التطبيق','API'],'admin_test'=>['تجربة الإدارة','Admin test'],'retry'=>['إعادة المحاولة','Retry']];
 $states = ['failed'=>['فشل','Failed'],'queued'=>['في الانتظار','Queued'],'sent'=>['نجح','Sent'],'skipped'=>['تم التخطي','Skipped']];
 [$typeAr,$typeEn] = $types[$item->event_type];
 [$triggerAr,$triggerEn] = $triggers[$item->triggered_by];
 $permanent = max(0, $item->failed_count - $retryable);
 $batch = min(100, $retryable);
@endphp
<a href="{{ route('admin.notifications.index') }}" data-v4-ar="سجل الإشعارات" data-v4-en="Notification log">سجل الإشعارات</a>
<h1 class="mt-2"><bdi>{{ $item->title }}</bdi> <span class="pill" data-v4-ar="{{ $typeAr }}" data-v4-en="{{ $typeEn }}">{{ $typeAr }}</span></h1>
@include('admin.notification-feedback')
<section class="card">
 <div class="row muted">
  <span><span data-v4-ar="وقت البدء" data-v4-en="Started">وقت البدء</span> <bdi>{{ $item->started_at }} UTC</bdi></span>
  <span><span data-v4-ar="المصدر" data-v4-en="Triggered by">المصدر</span> <strong data-v4-ar="{{ $triggerAr }}" data-v4-en="{{ $triggerEn }}">{{ $triggerAr }}</strong></span>
  <span><span data-v4-ar="بواسطة" data-v4-en="Attempted by">بواسطة</span> <bdi>{{ $item->operator ?? '—' }}</bdi></span>
  <span><span data-v4-ar="مرات إعادة المحاولة" data-v4-en="Retry runs">مرات إعادة المحاولة</span> <strong>{{ $item->retry_count }}</strong></span>
 </div>
 <p dir="auto" class="mt-3 text-break">{{ $item->body_preview }}</p>
 <div class="row mb-2">
  @foreach([['الأجهزة','Targets',$item->total_targets],['نجح','Sent',$item->sent_count],['فشل','Failed',$item->failed_count],['تم التخطي','Skipped',$item->skipped_count]] as [$ar,$en,$n])
   <span class="pill {{ $loop->iteration === 3 && $n ? 'text-danger' : '' }}"><span data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</span> <strong>{{ $n }}</strong></span>
  @endforeach
 </div>
 @if($item->status === 'sending')
  <p class="muted" data-v4-ar="جاري الإرسال" data-v4-en="Sending in progress">جاري الإرسال</p>
 @elseif($retryable)
  <form method="post" class="mt-3" action="{{ route('admin.notifications.retry',$item->id) }}"
    onsubmit="return confirm('إعادة المحاولة لـ {{ $batch }} من {{ $item->failed_count }} جهاز فشل إرساله؟ / Retry {{ $batch }} of {{ $item->failed_count }} failed devices?')">
   @csrf
   <button type="submit" @disabled(!$configured) data-v4-ar="إعادة المحاولة لـ {{ $batch }} جهاز" data-v4-en="Retry {{ $batch }} devices">إعادة المحاولة لـ {{ $batch }} جهاز</button>
   <span class="muted" data-v4-ar="قابل لإعادة المحاولة {{ $retryable }} · أخطاء دائمة {{ $permanent }}" data-v4-en="Retryable {{ $retryable }} · Permanent failures {{ $permanent }}">قابل لإعادة المحاولة {{ $retryable }} · أخطاء دائمة {{ $permanent }}</span>
  </form>
 @elseif($permanent)
  @if($allInvalid)
   <p class="error mt-3" data-v4-ar="كل الأجهزة الفاشلة توكنها غير صالح، مش هينفع إعادة إرسال" data-v4-en="All failed devices have invalid tokens. They cannot be retried.">كل الأجهزة الفاشلة توكنها غير صالح، مش هينفع إعادة إرسال</p>
  @else
   <p class="muted" data-v4-ar="لا يوجد ما يمكن إعادة إرساله. أخطاء دائمة: {{ $permanent }}" data-v4-en="Nothing to retry. Permanent failures: {{ $permanent }}">لا يوجد ما يمكن إعادة إرساله. أخطاء دائمة: {{ $permanent }}</p>
  @endif
 @endif
</section>
<section class="card">
 <form class="row align-items-end mb-3" method="get" action="{{ route('admin.notifications.show',$item->id) }}">
  <input type="hidden" name="size_targets_page" value="{{ $targets->perPage() }}">
  <label><span data-v4-ar="حالة الجهاز" data-v4-en="Target status">حالة الجهاز</span>
   <select name="status">
    <option value="" data-v4-ar="الكل" data-v4-en="All">الكل</option>
    @foreach($states as $key=>[$ar,$en])
     <option value="{{ $key }}" @selected($key === $status) data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</option>
    @endforeach
   </select>
  </label>
  <button type="submit" data-v4-ar="تصفية" data-v4-en="Filter">تصفية</button>
 </form>
 <table data-server-grid="true">
  <thead><tr>
   @foreach([['الجهاز','Device'],['آخر ظهور','Last seen'],['الحالة','Status'],['المحاولات','Attempts'],['رمز الخطأ','Error code'],['حالة الخطأ','Error status'],['HTTP','HTTP'],['رسالة الخطأ','Error message'],['أول محاولة','First attempt'],['آخر محاولة','Last attempt']] as [$ar,$en])
    <th scope="col"><span data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</span></th>
   @endforeach
  </tr></thead>
  <tbody>
  @forelse($targets as $target)
   @php [$ar,$en] = $states[$target->status]; @endphp
   <tr>
    <td>
     <code dir="ltr">{{ $target->masked_id }}…</code>
     <small class="d-block text-nowrap" dir="ltr">{{ $target->platform }} · {{ $target->app_version }}</small>
     <small dir="ltr">{{ $target->locale }} · {{ $target->country_code ?? '—' }}</small>
     @if($target->push_token_invalid_at)
      <small class="d-block text-danger" data-v4-ar="رمز غير صالح" data-v4-en="Invalid token">رمز غير صالح</small>
     @endif
    </td>
    <td dir="ltr">{{ $target->last_seen_at }}</td>
    <td><span class="pill {{ $target->status === 'failed' ? 'text-danger' : '' }}" data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</span></td>
    <td>
     @if($target->attempts)
      <details>
       <summary>{{ $target->attempts }}</summary>
       @foreach($history->get($target->id, []) as $attempt)
        @php [$ar,$en] = $states[$attempt->status]; @endphp
        <div class="border-top py-1">
         <strong>#{{ $attempt->attempt_no }}</strong>
         <span data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</span>
         <small class="d-block text-nowrap" dir="ltr">{{ $attempt->created_at }}</small>
         <code dir="ltr">{{ $attempt->error_code ?? $attempt->provider_message_id }}</code>
         @if($attempt->error_message)
          <small class="d-block" dir="ltr">{{ $attempt->http_status }} {{ $attempt->error_status }} {{ $attempt->error_message }}</small>
         @endif
        </div>
       @endforeach
      </details>
     @else
      0
     @endif
    </td>
    <td dir="ltr">{{ $target->error_code ?? '—' }}</td>
    <td dir="ltr">{{ $target->error_status ?? '—' }}</td>
    <td>{{ $target->http_status ?? '—' }}</td>
    <td dir="auto">{{ $target->error_message ?? '—' }}</td>
    <td dir="ltr">{{ $target->first_attempted_at ?? '—' }}</td>
    <td dir="ltr">{{ $target->last_attempted_at ?? '—' }}</td>
   </tr>
  @empty
   <tr class="admin-empty-row"><td colspan="10" class="muted" data-v4-ar="لا توجد أجهزة مطابقة" data-v4-en="No matching devices">لا توجد أجهزة مطابقة</td></tr>
  @endforelse
  </tbody>
 </table>
 <x-admin-pager :paginator="$targets" panel="targets" />
</section>
</x-shell>
