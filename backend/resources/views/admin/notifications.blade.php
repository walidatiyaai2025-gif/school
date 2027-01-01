<x-shell title="School PDF: Notification log">
@php
 $types = ['daily_fact'=>['معلومة كل يوم','Daily fact'],'campaign'=>['حملة','Campaign'],'test'=>['تجربة','Test']];
 $readiness = fn ($d) => match (true) {
    !$d->notifications_enabled => ['الإشعارات مغلقة','Notifications off'],
    !$d->push_opt_in => ['لا توجد موافقة','Opted out'],
    !$d->has_token => ['لا يوجد رمز','No token'],
    (bool) $d->push_token_invalid_at => ['رمز غير صالح','Invalid token'],
    default => null,
 };
@endphp
<h1 data-v4-ar="سجل الإشعارات" data-v4-en="Notification log">سجل الإشعارات</h1>
<p class="muted" data-v4-ar="يبدأ السجل من تاريخ تثبيت هذا الإصدار ولا يشمل الإشعارات السابقة. الأوقات بالتوقيت العالمي UTC."
 data-v4-en="Logging starts when this version is installed. Earlier sends are not included. Times are in UTC.">يبدأ السجل من تاريخ تثبيت هذا الإصدار ولا يشمل الإشعارات السابقة. الأوقات بالتوقيت العالمي UTC.</p>
@include('admin.notification-feedback')
<div class="grid">
 @foreach([['إشعارات اليوم','Sends today',$today->sends],['أجهزة أُرسل إليها اليوم','Devices reached today',$today->sent],['حالات الفشل اليوم','Failures today',$today->failed],['إشعارات قابلة لإعادة المحاولة','Sends with retryable failures',$retryableSends]] as [$ar,$en,$n])
 <div class="card">
  <span class="muted" data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</span>
  <div class="metric {{ $loop->iteration === 3 && $n ? 'text-danger' : '' }}">{{ $n }}</div>
 </div>
 @endforeach
</div>
<div data-admin-tabs="notifications" data-default-panel="log">
 <section class="card" data-admin-panel="log" data-tab-ar="السجل" data-tab-en="Log">
  <form class="row align-items-end mb-3" method="get" action="{{ route('admin.notifications.index') }}">
   <input type="hidden" name="panel" value="log">
   <input type="hidden" name="size_notifications_page" value="{{ $items->perPage() }}">
   <label><span data-v4-ar="النوع" data-v4-en="Type">النوع</span>
    <select name="type">
     <option value="" data-v4-ar="كل الأنواع" data-v4-en="All types">كل الأنواع</option>
     @foreach($types as $key=>[$ar,$en])
      <option value="{{ $key }}" @selected(($filters['type'] ?? '') === $key) data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</option>
     @endforeach
    </select>
   </label>
   <label><span data-v4-ar="النتيجة" data-v4-en="Outcome">النتيجة</span>
    <select name="status">
     @foreach(['all'=>['الكل','All'],'sent_only'=>['نجح بالكامل','All sent'],'has_failures'=>['به حالات فشل','Has failures']] as $key=>[$ar,$en])
      <option value="{{ $key }}" @selected(($filters['status'] ?? 'all') === $key) data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</option>
     @endforeach
    </select>
   </label>
   <label><span data-v4-ar="من" data-v4-en="From">من</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
   <label><span data-v4-ar="إلى" data-v4-en="To">إلى</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
   <input type="hidden" name="test" value="0">
   <label class="align-self-center"><input type="checkbox" name="test" value="1" @checked($includeTests)> <span data-v4-ar="تضمين التجارب" data-v4-en="Include tests">تضمين التجارب</span></label>
   <button type="submit" data-v4-ar="تصفية" data-v4-en="Filter">تصفية</button>
   <a class="btn" href="{{ route('admin.notifications.index') }}" data-v4-ar="مسح الفلاتر" data-v4-en="Reset">مسح الفلاتر</a>
  </form>
  <table data-server-grid="true">
   <thead><tr>
    @foreach([['الوقت','Time'],['النوع','Type'],['العنوان','Title'],['الأجهزة','Targets'],['نجح','Sent'],['فشل','Failed'],['تخطي','Skipped'],['الحالة','Status'],['التفاصيل','Details']] as [$ar,$en])
     <th scope="col"><span data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</span></th>
    @endforeach
   </tr></thead>
   <tbody>
   @forelse($items as $item)
    @php
     [$ar,$en] = $types[$item->event_type];
     $finished = $item->status === 'finished';
    @endphp
    <tr>
     <td dir="ltr">{{ $item->started_at }}</td>
     <td><span class="pill" data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</span></td>
     <td><bdi>{{ $item->title }}</bdi></td>
     <td>{{ $item->total_targets }}</td>
     <td class="text-success">{{ $item->sent_count }}</td>
     <td class="{{ $item->failed_count ? 'text-danger fw-bold' : '' }}">{{ $item->failed_count }}</td>
     <td>{{ $item->skipped_count }}</td>
     <td><span data-v4-ar="{{ $finished?'مكتمل':'جاري الإرسال' }}" data-v4-en="{{ $finished?'Finished':'Sending' }}">{{ $finished?'مكتمل':'جاري الإرسال' }}</span></td>
     <td><a href="{{ route('admin.notifications.show',$item->id) }}" data-v4-ar="التفاصيل" data-v4-en="Details">التفاصيل</a></td>
    </tr>
   @empty
    <tr class="admin-empty-row"><td colspan="9" class="muted" data-v4-ar="لا توجد إشعارات لعرضها" data-v4-en="No sends to display">لا توجد إشعارات لعرضها</td></tr>
   @endforelse
   </tbody>
  </table>
  <x-admin-pager :paginator="$items" panel="log" />
 </section>
 <section class="card" data-admin-panel="test" data-tab-ar="تجربة إرسال" data-tab-en="Test send">
  <h2 data-v4-ar="تجربة إرسال" data-v4-en="Test send">تجربة إرسال</h2>
  <p data-v4-ar="الإرسال التجريبي بيتبعت للأجهزة المعلّمة كتجربة بس. مفيش إرسال لأي جهاز تاني." data-v4-en="Only marked test devices can receive this message.">الإرسال التجريبي بيتبعت للأجهزة المعلّمة كتجربة بس. مفيش إرسال لأي جهاز تاني.</p>
  <form method="post" action="{{ route('admin.notifications.test-send') }}">@csrf
   <label><span data-v4-ar="العنوان" data-v4-en="Title">العنوان</span>
    <input type="text" dir="auto" name="title" maxlength="140" required value="{{ old('title') }}">
   </label>
   <label><span data-v4-ar="نص الإشعار" data-v4-en="Message">نص الإشعار</span>
    <textarea dir="auto" name="body" maxlength="500" required>{{ old('body') }}</textarea>
   </label>
   <p class="muted mt-3" data-v4-ar="اختر من جهاز واحد إلى 10 أجهزة. راجع اختيارك إذا زاد العدد عن 5." data-v4-en="Choose 1–10 devices. Double-check your selection above 5.">اختر من جهاز واحد إلى 10 أجهزة. راجع اختيارك إذا زاد العدد عن 5.</p>
   @if($marked->count() > 5)
    <p class="alert alert-warning" data-v4-ar="لديك أكثر من 5 أجهزة معلّمة. تأكد من اختيار الأجهزة المقصودة فقط." data-v4-en="More than 5 devices are marked. Select only the intended recipients.">لديك أكثر من 5 أجهزة معلّمة. تأكد من اختيار الأجهزة المقصودة فقط.</p>
   @endif
   <div class="grid mb-3">
    @forelse($marked as $device)
     @php $warning = $readiness($device); @endphp
     <label class="border rounded p-3 m-0">
      <input type="checkbox" name="device_ids[]" value="{{ $device->id }}" @disabled($warning)>
      <bdi>{{ $device->test_label }}</bdi> <code dir="ltr">{{ $device->masked_id }}…</code>
      <span class="d-block muted" dir="ltr">{{ $device->platform }} · {{ $device->app_version }} · {{ $device->locale }}</span>
      <small><span data-v4-ar="آخر ظهور" data-v4-en="Last seen">آخر ظهور</span> <bdi>{{ $device->last_seen_at }}</bdi></small>
      @if($warning)<span class="d-block text-danger" data-v4-ar="{{ $warning[0] }}" data-v4-en="{{ $warning[1] }}">{{ $warning[0] }}</span>@endif
     </label>
    @empty
     <a href="{{ route('admin.notifications.index', ['panel'=>'devices']) }}" data-v4-ar="علّم جهاز تجربة أولًا" data-v4-en="Mark a test device first">علّم جهاز تجربة أولًا</a>
    @endforelse
   </div>
   <button type="submit" @disabled(!$configured || !$marked->contains(fn($d) => !$readiness($d))) data-v4-ar="إرسال تجربة" data-v4-en="Send test">إرسال تجربة</button>
  </form>
 </section>
 <section class="card" data-admin-panel="devices" data-tab-ar="أجهزة التجربة" data-tab-en="Test devices">
  <h2 data-v4-ar="آخر 25 جهازًا ظهروا" data-v4-en="25 most recently seen devices">آخر 25 جهازًا ظهروا</h2>
  <p data-v4-ar="افتح التطبيق، انتظر دقيقة، ثم حدّث الصفحة ليظهر جهازك في الأعلى. قد لا يظهر إذا كانت الإشعارات مغلقة أو لم تُكمل تأكيد العمر."
     data-v4-en="Open the app, wait a minute, then refresh to find your device at the top. It may be absent if notifications are off or age confirmation is incomplete.">افتح التطبيق، انتظر دقيقة، ثم حدّث الصفحة ليظهر جهازك في الأعلى. قد لا يظهر إذا كانت الإشعارات مغلقة أو لم تُكمل تأكيد العمر.</p>
  <table>
   <thead><tr>
    @foreach([['الجهاز','Device'],['النظام','Platform'],['الإصدار','Version'],['اللغة','Locale'],['البلد','Country'],['آخر ظهور','Last seen'],['الجاهزية','Readiness'],['الإجراء','Action']] as [$ar,$en])
     <th scope="col"><span data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</span></th>
    @endforeach
   </tr></thead>
   <tbody>
   @forelse($recent as $device)
    @php $warning = $readiness($device); @endphp
    <tr>
     <td><code dir="ltr">{{ $device->masked_id }}…</code><br><bdi>{{ $device->test_label }}</bdi></td>
     <td>{{ $device->platform }}</td><td>{{ $device->app_version }}</td><td>{{ $device->locale }}</td>
     <td>{{ $device->country_code ?? '—' }}</td><td dir="ltr">{{ $device->last_seen_at }}</td>
     <td><span class="{{ $warning?'text-danger':'text-success' }}" data-v4-ar="{{ $warning[0] ?? 'جاهز' }}" data-v4-en="{{ $warning[1] ?? 'Ready' }}">{{ $warning[0] ?? 'جاهز' }}</span></td>
     <td>
      <form class="d-flex flex-wrap gap-2 align-items-center" method="post" action="{{ route('admin.notifications.test-devices') }}">@csrf
       <input type="hidden" name="device_id" value="{{ $device->id }}">
       @if($device->is_test_device)
        <button class="danger" type="submit" name="action" value="unmark" data-v4-ar="إلغاء التعليم" data-v4-en="Unmark">إلغاء التعليم</button>
       @else
        <label class="m-0"><span class="muted" data-v4-ar="اسم اختياري" data-v4-en="Optional label">اسم اختياري</span><input name="test_label" type="text" maxlength="40" dir="auto"></label>
        <button type="submit" name="action" value="mark" data-v4-ar="تعليم للتجربة" data-v4-en="Mark for testing">تعليم للتجربة</button>
       @endif
      </form>
     </td>
    </tr>
   @empty
    <tr class="admin-empty-row"><td colspan="8" data-v4-ar="لا توجد أجهزة" data-v4-en="No devices">لا توجد أجهزة</td></tr>
   @endforelse
   </tbody>
  </table>
  @foreach($marked->whereNotIn('id', $recent->pluck('id')) as $device)
   <form method="post" class="row mt-2" action="{{ route('admin.notifications.test-devices') }}">@csrf
    <input type="hidden" name="device_id" value="{{ $device->id }}">
    <span data-v4-ar="جهاز تجربة أقدم" data-v4-en="Older test device">جهاز تجربة أقدم</span>
    <code dir="ltr">{{ $device->masked_id }}…</code><bdi>{{ $device->test_label }}</bdi>
    <button type="submit" class="danger" name="action" value="unmark" data-v4-ar="إلغاء التعليم" data-v4-en="Unmark">إلغاء التعليم</button>
   </form>
  @endforeach
 </section>
</div>
</x-shell>
