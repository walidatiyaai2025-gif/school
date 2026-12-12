<x-homework-layout :lang="$lang" title="School PDF — Teacher">
@php $en=$lang==='en'; @endphp
<div class="card" style="max-width:480px;margin:45px auto">
 <h1>{{ $signup?($en?'Create teacher account':'إنشاء حساب مدرس'):($en?'Teacher sign in':'دخول المدرس') }}</h1>
 <p class="muted">{{ $en?'Teacher access is separate from School PDF administration.':'حساب المدرس مستقل تمامًا عن لوحة إدارة School PDF.' }}</p>
 <form method="post" action="{{ $signup?route('homework.teacher.signup.post'):route('homework.teacher.login.post') }}">@csrf
 @if($signup)<label>{{ $en?'Teacher name':'اسم المدرس' }}</label><input name="name" required maxlength="120" value="{{ old('name') }}"></input>@endif
 <label>{{ $en?'Email':'البريد الإلكتروني' }}</label><input type="email" name="email" required maxlength="190" value="{{ old('email') }}">
 <label>{{ $en?'Password':'كلمة المرور' }}</label><input type="password" name="password" required minlength="{{ $signup?10:1 }}" autocomplete="{{ $signup?'new-password':'current-password' }}">
 @if($signup)<label>{{ $en?'Confirm password':'تأكيد كلمة المرور' }}</label><input type="password" name="password_confirmation" required minlength="10"></input>@endif
 <p><button style="width:100%">{{ $signup?($en?'Create account':'إنشاء الحساب'):($en?'Sign in':'تسجيل الدخول') }}</button></p>
 </form>
 <p><a href="{{ $signup?route('homework.teacher.login'):route('homework.teacher.signup') }}">
 {{ $signup?($en?'Already registered? Sign in':'لديك حساب؟ دخول'):($en?'New teacher? Register':'مدرس جديد؟ إنشاء حساب') }}</a></p>
 <p class="muted">{{ $en?'Students use a different entrance.':'الطلاب يستخدمون بوابة دخول منفصلة.' }}
 <a href="{{ route('homework.student.login') }}">{{ $en?'Student sign in':'دخول الطالب' }}</a></p>
</div>
</x-homework-layout>
