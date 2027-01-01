@if(session('ok'))
 @php
  $message = session('ok');
  $english = session('ok_en') ?? ([
    'جاري الإرسال'=>'Sending is already in progress.',
    'جاري إعادة الإرسال بالفعل'=>'A retry is already running.',
    'تم تنفيذ هذه التجربة بالفعل'=>'This test was already submitted.',
  ][$message] ?? $message);
 @endphp
 <p class="ok" role="status">
  <span data-v4-ar="{{ $message }}" data-v4-en="{{ $english }}">{{ $message }}</span>
  @if(session('notification_id'))
   <a href="{{ route('admin.notifications.show', session('notification_id')) }}" data-v4-ar="عرض التفاصيل" data-v4-en="View details">عرض التفاصيل</a>
  @endif
 </p>
@endif
@if($errors->any() && !$errors->has('firebase'))<p class="error" role="alert">{{ $errors->first() }}</p>@endif
@if(!$configured || $errors->has('firebase'))
 <p class="error" role="alert">
  <span data-v4-ar="Firebase غير مربوط" data-v4-en="Firebase is not configured.">Firebase غير مربوط</span>
  <a href="{{ route('admin.firebase.index') }}" data-v4-ar="إعدادات Firebase" data-v4-en="Firebase settings">إعدادات Firebase</a>
 </p>
@endif
