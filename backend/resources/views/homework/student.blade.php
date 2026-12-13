<x-homework-layout :lang="$lang" title="School PDF — Student Homework">
@php $en=$lang==='en'; @endphp
@if($screen==='login')
<div class="card" style="max-width:460px;margin:45px auto">
<h1>{{ $en?'Student sign in':'تسجيل دخول الطالب' }}</h1>
<p class="muted">{{ $en?'Use the unique code and password from your teacher.':'استخدم كود الدخول وكلمة المرور التي أرسلها المدرس لك.' }}</p>
<form method="post" action="{{ route('homework.student.login.post') }}">@csrf
<label>{{ $en?'Student code':'كود الطالب' }}</label><input name="code" required maxlength="24" autocomplete="username" autofocus>
<label>{{ $en?'Password':'كلمة المرور' }}</label><input name="password" type="password" required autocomplete="current-password">
<p><button style="width:100%">{{ $en?'Sign in':'تسجيل الدخول' }}</button></p></form>
<p class="muted">{{ $en?'Signing in here ends the previous phone or browser session automatically.':'تسجيل الدخول هنا ينهي جلسة الموبايل أو المتصفح السابقة تلقائيًا.' }}</p></div>
@elseif($screen==='dashboard')
<div class="row" style="justify-content:space-between">
<div><h1>{{ $en?'My homework':'واجباتي' }}</h1><p class="muted">{{ $student->name }}</p></div>
<form method="post" action="{{ route('homework.student.logout') }}">@csrf<button class="secondary">{{ $en?'Sign out':'خروج' }}</button></form></div>
<div class="grid">
<div class="card"><h2>{{ $en?'Assignments':'الواجبات' }}</h2>
@forelse($assignments as $a)
<div class="card" style="padding:12px">
<div class="row" style="justify-content:space-between"><div><b>{{ $a['title'] }}</b>
<p class="muted">{{ $a['due_at']??($en?'No deadline':'بدون موعد تسليم') }}</p></div>
<a class="btn sm" href="{{ route('homework.student.show',$a['id']) }}">{{ $a['can_retry']?($en?'View results / retry':'النتائج / إعادة المحاولة'):($a['submitted']?($en?'View grade':'عرض الدرجة'):($en?'Solve homework':'حل الواجب')) }}</a></div>
@if($a['submitted'])
<span class="tag">{{ $en?'Latest':'آخر درجة' }}: {{ $a['score'] }} / {{ $a['total'] }}</span>
<span class="tag">{{ $en?'Best':'أفضل درجة' }}: {{ $a['best_score'] }} / {{ $a['total'] }}</span>
<span class="tag">{{ $en?'Attempts':'المحاولات' }}: {{ $a['attempts_count'] }}</span>
@endif
@if($a['allow_retakes'])<small class="muted">{{ $en?'Multiple attempts permitted':'يسمح بمحاولات متعددة' }}</small>@endif</div>
@empty<p class="muted">{{ $en?'No homework assigned yet.':'لم ينشر المدرس واجبات بعد.' }}</p>@endforelse
</div>
<div class="card"><h2>{{ $en?'Notifications':'الإشعارات' }}</h2>
@forelse($notices as $notice)
<div style="padding:10px 0;border-bottom:1px solid #EBF1FA">
<b>{{ $en?$notice->title_en:$notice->title_ar }}</b>
<p class="muted">{{ $en?$notice->body_en:$notice->body_ar }}</p></div>
@empty<p class="muted">{{ $en?'No notifications yet':'لا توجد إشعارات' }}</p>@endforelse
</div></div>
@elseif($screen==='solve')
<div class="row" style="justify-content:space-between"><div><h1>{{ $assignment['title'] }}</h1>
<p class="muted">{{ $assignment['due_at']??($en?'No deadline':'بدون موعد تسليم') }}</p></div>
<a class="btn secondary" href="{{ route('homework.student.dashboard') }}">{{ $en?'Back':'رجوع' }}</a></div>
@if($assignment['submitted'])
<div class="card">
 <h2>{{ $en?'Your grade (latest)':'درجتك (آخر محاولة)' }}: {{ $assignment['submitted']['score'] }} / {{ $assignment['submitted']['total'] }}</h2>
 <p>
  <span class="tag">{{ $en?'Best grade':'أفضل درجة' }}: {{ $assignment['best_score'] }} / {{ $assignment['submitted']['total'] }}</span>
  <span class="tag">{{ $en?'Attempts':'المحاولات' }}: {{ $assignment['attempts_count'] }}</span>
 </p>
 <h3>{{ $en?'Your previous attempts':'سجل محاولاتك السابقة' }}</h3>
 <div class="wide"><table><tr><th>{{ $en?'Attempt':'المحاولة' }}</th><th>{{ $en?'Grade':'الدرجة' }}</th><th>{{ $en?'Submitted at':'تاريخ التسليم' }}</th></tr>
 @foreach($assignment['attempts'] as $attempt)
 <tr><td>{{ $attempt['attempt_number'] }}</td><td>{{ $attempt['score'] }} / {{ $attempt['total'] }}</td><td>{{ $attempt['submitted_at'] }}</td></tr>
 @endforeach
 </table></div>
 <details style="margin-top:12px">
  <summary style="cursor:pointer">{{ $en?'Review latest answers':'مراجعة إجابات آخر محاولة' }}</summary>
  @foreach($assignment['questions'] as $index=>$q)
  @php $given=$assignment['submitted']['answers'][$q['id']]??null; @endphp
  <div class="card"><b>{{ $index+1 }}. {{ $q['body'] }}</b>
  @if(($q['type']??'mcq')==='matching')
    @foreach($q['options']['left'] as $i=>$left)
      <p class="muted">{{ $left }} — {{ isset($given[$i]) ? ($q['options']['right'][$given[$i]]??'—') : '—' }}
      <span style="color:#168651">({{ $en?'Correct':'الصحيح' }}: {{ $q['options']['right'][$q['answer_key'][$i]] }})</span></p>
    @endforeach
  @elseif(($q['type']??'mcq')==='ordering')
    <p class="muted">{{ $en?'Your order':'ترتيبك' }}:</p>
    @foreach(is_array($given)?$given:[] as $position)
      <div>{{ $loop->iteration }}. {{ $q['options'][$position]??'—' }}</div>
    @endforeach
    <p style="color:#168651">{{ $en?'Correct order':'الترتيب الصحيح' }}:</p>
    @foreach($q['answer_key'] as $position)
      <div>{{ $loop->iteration }}. {{ $q['options'][$position] }}</div>
    @endforeach
  @else
    <p class="muted">{{ $en?'Your answer':'إجابتك' }}: {{ $q['options'][$given]??'—' }}</p>
    <p style="color:#168651">{{ $en?'Correct answer':'الإجابة الصحيحة' }}: {{ $q['options'][$q['correct_index']] }}</p>
  @endif
  </div>
  @endforeach
 </details>
</div>
@endif
@if($assignment['can_submit'])
<div class="card">
 <h2>{{ $assignment['submitted']?($en?'New attempt':'محاولة جديدة'):($en?'Solve homework':'حل الواجب') }}</h2>
 @if($assignment['submitted'])
 <p class="muted">{{ $en?'Your next submission will be saved as an additional attempt; previous grades remain in your history.':'تسليمك القادم هيتسجل كمحاولة جديدة، وكل الدرجات السابقة هتفضل محفوظة.' }}</p>
 @endif
 <form method="post" action="{{ route('homework.student.submit',$assignment['id']) }}">@csrf
 @foreach($assignment['questions'] as $index=>$q)
 <div class="card"><h3>{{ $index+1 }}. {{ $q['body'] }} <span class="tag">{{ $q['points'] }} {{ $en?'points':'درجات' }}</span></h3>
 @if(($q['type']??'mcq')==='matching')
  <p class="muted">{{ $en?'For every item in the first column, choose its matching answer from the second column. Use each answer once.':'لكل عنصر في العمود الأول، اختار الإجابة المقابلة من العمود الثاني. استخدم كل إجابة مرة واحدة.' }}</p>
  <div class="wide"><table><tr><th>{{ $en?'First column':'العمود الأول' }}</th><th>{{ $en?'Second column — choose match':'العمود الثاني — اختر المقابل' }}</th></tr>
  @foreach($q['options']['left'] as $i=>$left)
   <tr><td>{{ $left }}</td><td><select required name="answers[{{ $q['id'] }}][]">
   <option value="">{{ $en?'Choose a match':'اختر المقابل' }}</option>
   @foreach($q['options']['right'] as $j=>$right)<option value="{{ $j }}">{{ $right }}</option>@endforeach
   </select></td></tr>
  @endforeach
  </table></div>
 @elseif(($q['type']??'mcq')==='ordering')
  <p class="muted">{{ $en?'Move each sentence up/down until the order is correct.':'حرّك كل جملة لفوق أو لتحت لحد ما الجمل تبقى بالترتيب الصحيح.' }}</p>
  <div class="schoolpdf-order-list" id="order-{{ $q['id'] }}">
   @foreach($q['options'] as $j=>$sentence)
   <div class="option schoolpdf-order-row" style="display:flex;gap:10px;align-items:center" data-order="{{ $j }}">
    <input type="hidden" name="answers[{{ $q['id'] }}][]" value="{{ $j }}">
    <span class="grow">{{ $sentence }}</span>
    <button type="button" class="secondary sm" data-move="-1" aria-label="{{ $en?'Move sentence up':'حرّك الجملة لأعلى' }}">↑</button>
    <button type="button" class="secondary sm" data-move="1" aria-label="{{ $en?'Move sentence down':'حرّك الجملة لأسفل' }}">↓</button>
   </div>
   @endforeach
  </div>
 @else
  @foreach($q['options'] as $i=>$option)
  <label class="option"><input class="small-checkbox" type="radio" required name="answers[{{ $q['id'] }}]" value="{{ $i }}"><span>{{ $option }}</span></label>
  @endforeach
 @endif
 </div>
 @endforeach
 <p><button style="width:100%" onclick="return confirm(@json($en?'Submit this attempt now?':'تسليم المحاولة دي الآن؟'))">{{ $assignment['submitted']?($en?'Submit new attempt':'تسليم محاولة جديدة'):($en?'Submit homework':'تسليم الواجب') }}</button></p>
 </form>
</div>
@else
<p class="muted">{{ $assignment['submitted']?($en?'No more attempts are permitted.':'لا يُسمح بمحاولات إضافية.'):($en?'The submission deadline has passed.':'انتهى وقت التسليم.') }}</p>
@endif

<script>
document.querySelectorAll('.schoolpdf-order-list').forEach(function(list){
  list.addEventListener('click',function(e){
    const button=e.target.closest('button[data-move]');
    if(!button)return;
    const row=button.closest('.schoolpdf-order-row');
    const direction=Number(button.dataset.move);
    if(direction===-1&&row.previousElementSibling)list.insertBefore(row,row.previousElementSibling);
    else if(direction===1&&row.nextElementSibling)list.insertBefore(row.nextElementSibling,row);
  });
});
</script>
@endif
</x-homework-layout>
