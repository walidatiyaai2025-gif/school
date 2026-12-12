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
<a class="btn sm" href="{{ route('homework.student.show',$a['id']) }}">{{ $a['submitted']?($en?'View grade':'عرض الدرجة'):($en?'Solve homework':'حل الواجب') }}</a></div>
@if($a['submitted'])<span class="tag">{{ $a['score'] }} / {{ $a['total'] }}</span>@endif</div>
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
<div class="card"><h2>{{ $en?'Your grade':'درجتك' }}: {{ $assignment['submitted']['score'] }} / {{ $assignment['submitted']['total'] }}</h2>
@foreach($assignment['questions'] as $index=>$q)
<div class="card"><b>{{ $index+1 }}. {{ $q['body'] }}</b>
<p class="muted">{{ $en?'Your answer':'إجابتك' }}: {{ $q['options'][$assignment['submitted']['answers'][$q['id']]]??'—' }}</p>
<p style="color:#168651">{{ $en?'Correct answer':'الإجابة الصحيحة' }}: {{ $q['options'][$q['correct_index']] }}</p></div>
@endforeach</div>
@else
<form method="post" action="{{ route('homework.student.submit',$assignment['id']) }}">@csrf
@foreach($assignment['questions'] as $index=>$q)
<div class="card"><h2>{{ $index+1 }}. {{ $q['body'] }} <span class="tag">{{ $q['points'] }} {{ $en?'points':'درجات' }}</span></h2>
@foreach($q['options'] as $i=>$option)
<label class="option"><input class="small-checkbox" type="radio" required name="answers[{{ $q['id'] }}]" value="{{ $i }}"><span>{{ $option }}</span></label>
@endforeach</div>
@endforeach
<p><button style="width:100%" onclick="return confirm(@json($en?'Submit all answers now? You cannot retry.':'تسليم جميع الإجابات الآن؟ لا يمكن إعادة المحاولة.'))">{{ $en?'Submit homework':'تسليم الواجب' }}</button></p>
</form>
@endif
@endif
</x-homework-layout>
