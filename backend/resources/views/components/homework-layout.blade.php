@props(['lang'=>'ar','title'=>'School PDF — Homework'])
@php $en=$lang==='en'; @endphp
<!doctype html>
<html lang="{{ $lang }}" dir="{{ $en?'ltr':'rtl' }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>{{ $title }}</title>
<style>
:root{--blue:#075DEB;--navy:#102448;--aqua:#00C9ED;--green:#12A86B;--bg:#F3F7FE;--muted:#71819D;--line:#D8E3F2}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--navy);font:15px/1.55 system-ui,"Segoe UI",Tahoma,sans-serif}
header{background:#fff;border-bottom:1px solid var(--line);padding:12px max(18px,calc((100vw - 1150px)/2));display:flex;align-items:center;justify-content:space-between;gap:15px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:12px;font-size:23px;font-weight:900;color:var(--navy);text-decoration:none}.brand img{height:44px;width:44px;border-radius:10px}.brand b{color:var(--blue)}
main{max-width:1150px;margin:25px auto;padding:0 18px 50px}.card{background:white;border:1px solid var(--line);border-radius:20px;padding:20px;margin-bottom:18px;box-shadow:0 9px 29px #17396A0A}
h1,h2,h3{margin:0 0 12px}h1{font-size:26px}h2{font-size:20px}h3{font-size:16px}.muted{color:var(--muted);font-size:13px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(245px,1fr));gap:14px}.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}
.stat{background:#F3F7FE;border-radius:16px;padding:16px}.stat strong{display:block;font-size:25px;color:var(--blue)}
label{display:block;font-weight:700;margin:11px 0 5px}input,select,textarea{width:100%;border:1px solid var(--line);border-radius:12px;padding:11px 12px;font:inherit;background:white;color:var(--navy)}
textarea{min-height:85px}button,.btn{background:var(--blue);color:white;border:0;border-radius:12px;padding:10px 16px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block}
button.secondary,.btn.secondary{background:#E7F0FF;color:#0B50C9}button.danger{background:#D54457}.btn.sm,button.sm{padding:6px 10px;font-size:12px}
a{color:var(--blue)}nav{display:flex;gap:9px;align-items:center;flex-wrap:wrap}nav a{color:var(--navy);padding:7px 10px;text-decoration:none;border-radius:8px;font-weight:700}nav a.active{background:#E7F0FF;color:var(--blue)}
.lang{border:1px solid var(--line);border-radius:20px;padding:5px 10px;white-space:nowrap}
table{width:100%;border-collapse:collapse}th,td{border-bottom:1px solid #EBF1FA;padding:11px 8px;text-align:start;vertical-align:middle}th{background:#F6F9FF}
.row{display:flex;align-items:center;gap:9px;flex-wrap:wrap}.grow{flex:1}.mini{display:flex;gap:6px;flex-wrap:wrap}.mini form{margin:0}.tag{background:#E7F0FF;color:#075DEB;border-radius:20px;padding:3px 9px;font-size:12px}
.error{background:#FFF0F2;border:1px solid #F2C7CE;color:#A12339;border-radius:12px;padding:12px;margin-bottom:12px}
.ok{background:#E4F7ED;color:#146D48;border-radius:12px;padding:12px;margin-bottom:12px}
.inline{display:inline}.divide{border:0;border-top:1px solid var(--line);margin:18px 0}.credentials{border:2px dashed #0D79F6;background:#F2F8FF;padding:17px;border-radius:14px}
.option{display:flex;gap:9px;align-items:center;border:1px solid var(--line);padding:12px;border-radius:12px;margin:7px 0;cursor:pointer}
.option input,.small-checkbox{width:auto;accent-color:var(--blue)}
@media(max-width:760px){header{padding:12px 16px}.card{padding:15px}.wide{overflow-x:auto}nav{width:100%}.brand{font-size:20px}}
</style></head>
<body>
<header>
 <a href="{{ url('/') }}" class="brand"><img src="{{ asset('brand-icon.png') }}" alt="School PDF">
 School <b>PDF</b> <span style="font-size:13px;font-weight:600">| {{ $en?'Homework':'الواجبات' }}</span></a>
 <nav>
 @if(request()->is('teacher*') && auth()->check() && auth()->user()->role==='teacher')
 <a href="{{ route('homework.teacher.dashboard') }}">{{ $en?'Teacher portal':'لوحة المدرس' }}</a>
 @elseif(request()->is('student*'))
 <a href="{{ route('homework.student.dashboard') }}">{{ $en?'My homework':'واجباتي' }}</a>
 @endif
 <span class="lang"><a href="{{ request()->fullUrlWithQuery(['lang'=>'ar']) }}">عربي</a> / <a href="{{ request()->fullUrlWithQuery(['lang'=>'en']) }}">EN</a></span>
 </nav>
</header>
<main>
 @if(session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
 @if(session('expired'))<div class="error">{{ $en?'Your previous session ended. Please sign in again.':'انتهت الجلسة السابقة. يرجى تسجيل الدخول مرة أخرى.' }}</div>@endif
 @if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
 {{ $slot }}
</main></body></html>
