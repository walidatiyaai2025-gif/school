<x-homework-layout :lang="$lang" title="School PDF — Choose Homework Access">
@php
 $en=$lang==='en';
 // Use a Chrome Intent bound to our app's package to avoid token interception.
 // Failed launches return to the same page without redeeming the bearer token.
 $fallbackUrl=route('homework.student.access',['token'=>$token]).'?app=unsupported';
 $appUrl=$androidDevice
    ? 'intent://homework/access/'.$token.'#Intent;scheme=schoolpdf;package=com.fiftysols.schoolpdf;S.browser_fallback_url='.rawurlencode($fallbackUrl).';end'
    : 'schoolpdf://homework/access/'.$token;
@endphp
<div class="card" style="max-width:570px;margin:40px auto;text-align:center">
 <h1>{{ $en?'How would you like to open your homework?':'تحب تفتح واجباتك إزاي؟' }}</h1>
 <p class="muted">{{ $en?'Choose one of these two options. Your private link is used only after you choose where to sign in.':'اختار واحدة من الطريقتين. رابطك الخاص مش هيتستخدم غير لما تختار طريقة الدخول.' }}</p>
 <div class="grid" style="margin-top:22px">
  <div class="card" style="margin:0;background:#F2F8FF">
   <div style="font-size:34px" aria-hidden="true">🌐</div>
   <h2>{{ $en?'Open on the Web':'فتح من المتصفح (Web)' }}</h2>
   <p class="muted">{{ $en?'Sign in and open your homework right here in your browser.':'دخول مباشر لواجباتك في المتصفح من غير كتابة الباسورد.' }}</p>
   <form method="post" action="{{ route('homework.student.access.redeem',['token'=>$token]) }}">
    @csrf
    <button style="width:100%">{{ $en?'Continue on Web':'الدخول من الويب' }}</button>
   </form>
  </div>
  <div class="card" style="margin:0;background:#F2FFF8">
   <div style="font-size:34px" aria-hidden="true">📱</div>
   <h2>{{ $en?'Open in the Mobile App':'فتح في تطبيق الموبايل' }}</h2>
   <p class="muted">{{ $en?'Open the School PDF app and jump directly to your Homework tab. The app must be installed.':'يفتح تطبيق School PDF على تبويب الواجبات مباشرة؛ لازم التطبيق يكون متثبت.' }}</p>
   <a class="btn" style="width:100%" href="{{ $appUrl }}">{{ $en?'Continue in School PDF App':'الدخول من التطبيق' }}</a>
   @if($appLaunchFailed)
    <p role="alert" style="margin-top:14px;color:#9a3412;font-weight:600">{{ $en?'School PDF could not open. Install or update it from Google Play, then try again. You can still use the Web option above.':'تعذر فتح تطبيق School PDF. ثبّت التطبيق أو حدّثه من Google Play ثم جرّب تاني، أو اختار الدخول من الويب فوق.' }}</p>
   @endif
  </div>
 </div>
 <p class="muted" style="margin-top:17px">{{ $en?'One-time personal link, valid for 72 hours. Signing in on one device signs out the previous device automatically. If the app is not installed, choose Web.':'رابط خاص لمرة واحدة صالح ٧٢ ساعة. الدخول على جهاز جديد ينهي جلسة الجهاز القديم تلقائيًا. لو التطبيق مش متثبت، اختار الويب.' }}</p>
</div>
</x-homework-layout>
