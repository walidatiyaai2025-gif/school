<x-homework-layout :lang="$lang" title="School PDF — Student Access">
@php $en=$lang==='en'; @endphp
<div class="card" style="max-width:510px;margin:40px auto;text-align:center">
 <h1>{{ $en?'Opening your homework':'فتح واجباتك' }}</h1>
 <p class="muted">{{ $en?'Your personal link signs you in once and opens your homework directly.':'رابطك الشخصي بيسجل دخولك مرة واحدة ويفتح صفحة الواجبات مباشرة.' }}</p>
 <form id="student-access-redeem" method="post" action="{{ route('homework.student.access.redeem',['token'=>$token]) }}">
  @csrf
  <button style="width:100%">{{ $en?'Open my homework':'فتح واجباتي' }}</button>
 </form>
 <p class="muted">{{ $en?'If your homework does not open automatically, tap the button above.':'لو الواجبات ما فتحتش تلقائيًا، اضغط الزر الموجود فوق.' }}</p>
</div>
<script>
/* The short-lived bearer link is never redeemed by GET/link unfurl previews.
 * Browsers perform a CSRF-protected POST instead. Never send this token to
 * third-party analytics, images or scripts. */
document.getElementById('student-access-redeem').submit();
</script>
</x-homework-layout>
