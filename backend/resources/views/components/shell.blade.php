@php $adminShell=request()->is('admin','admin/*'); $adminNav=$adminShell && auth()->check() && auth()->user()->role==='super_admin' && auth()->user()->is_active && !request()->routeIs('admin.login'); @endphp
<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">@if(request()->is('admin*'))<meta name="robots" content="noindex">@else<meta name="robots" content="index,follow">@endif<title>{{ $title ?? 'School PDF' }}</title>@if($adminShell)<link id="admin-bootstrap" rel="stylesheet" href="{{ asset('assets/schoolpdf/vendor/bootstrap/bootstrap.rtl.min.css') }}?v=1.1.25" data-ltr="{{ asset('assets/schoolpdf/vendor/bootstrap/bootstrap.min.css') }}?v=1.1.25" data-rtl="{{ asset('assets/schoolpdf/vendor/bootstrap/bootstrap.rtl.min.css') }}?v=1.1.25">@endif<style>
:root{color-scheme:light;--navy:#0A2E6D;--blue:#1E77FF;--cyan:#00D7FF;--muted:#51617D;--border:#DAE4F3}*{box-sizing:border-box}body{margin:0;background:#F5F8FE;color:#142546;font-family:system-ui,'Segoe UI',Tahoma,sans-serif}header{background:linear-gradient(110deg,#09265E,#1E77FF);color:#fff;padding:25px 6vw;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}header a{color:#fff;margin:0 12px;text-decoration:none;font-weight:600}main{max-width:1100px;margin:28px auto;padding:0 22px}.card{background:#fff;border:1px solid var(--border);box-shadow:0 12px 35px #002C8810;border-radius:18px;padding:22px;margin-bottom:18px}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px}.metric{font-size:34px;font-weight:800;color:var(--blue)}.muted{color:var(--muted);font-size:14px}h1,h2,h3{margin:0 0 12px}label{display:block;margin:14px 0 6px;font-weight:600}input,select,textarea{background:#fff;color:#112D59;width:100%;padding:13px 14px;font:inherit;border:1px solid #B9CAEA;border-radius:10px}textarea{min-height:105px}button,.btn{border:0;border-radius:10px;padding:12px 19px;background:var(--blue);color:white;font-weight:700;cursor:pointer;display:inline-block;text-decoration:none;font:inherit}button.danger{background:#A31D37}button:disabled{background:#9BA9C0}table{border-collapse:collapse;width:100%}th,td{padding:11px;text-align:right;border-bottom:1px solid #E7EEF9}th{background:#F2F6FE}.error{background:#FCE9ED;padding:12px;border-radius:10px;color:#8A1B30}.ok{background:#E7F8F0;padding:12px;border-radius:10px;color:#067348}.pill{border-radius:100px;background:#E7F1FF;color:#1558C9;padding:5px 10px;display:inline-block;font-size:13px}footer{padding:30px;text-align:center;color:#667;line-height:2}a{color:#155CC7}.row{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.rtl{direction:rtl}.en{direction:ltr;text-align:left}code{font-family:monospace;overflow-wrap:anywhere}form.inline{display:inline-block}small{color:#64748B}

.language-switch{display:inline-flex;direction:ltr;gap:3px;border:1px solid #ffffff8a;border-radius:30px;padding:3px;margin-inline:10px}
.language-switch button{padding:6px 10px;font-size:12px;border-radius:30px;background:transparent;border:0;color:#fff;font-weight:700}
.language-switch button.active{background:white;color:#155cc7}
.card[hidden]{display:none!important}
html[dir="ltr"] th,html[dir="ltr"] td{text-align:left}
@media(max-width:700px){header{justify-content:center}header nav{display:flex;align-items:center;justify-content:center;flex-wrap:wrap;row-gap:10px}.language-switch{margin:0 6px}}
@if($adminShell)
body.admin-shell main.admin-main{max-width:none;width:100%;margin:0;padding:18px}
.admin-shell .admin-navigation{display:flex;flex-direction:column;gap:4px}.admin-shell .admin-navigation a{display:block;padding:8px;text-decoration:none}
.admin-shell .admin-navigation svg,.admin-shell .pagination svg{width:18px;height:18px}
.admin-shell .admin-frame{display:grid;grid-template-columns:224px minmax(0,1fr);min-height:100vh}
.admin-shell .admin-content{min-width:0}.admin-shell .admin-sidebar{background:#fff;border-inline-end:1px solid #d9e3ee;padding:14px}
@media(max-width:850px){.admin-shell .admin-frame{grid-template-columns:minmax(0,1fr)}}
@endif
</style>@if($adminShell)<link rel="stylesheet" href="{{ asset('assets/schoolpdf/css/admin-workspace.css') }}?v=1.1.25">@endif</head><body @if($adminShell) class="admin-shell" @endif>@if($adminNav)
<div class="admin-frame">
 @include('admin.workspace-nav')
 <div class="admin-content">
  <header class="admin-topbar">
   <div class="admin-topbar-start">
    <button type="button" class="admin-menu-toggle" data-sidebar-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="Menu">☰</button>
    <span class="admin-breadcrumb"><span data-v4-ar="مساحة الإدارة" data-v4-en="Admin workspace">مساحة الإدارة</span><span class="admin-breadcrumb-separator">/</span><strong>{{ \Illuminate\Support\Str::after($title ?? 'School PDF','School PDF — ') }}</strong></span>
   </div>
   <div class="admin-topbar-end">
    <a class="admin-site-link" href="{{ url('/') }}" target="_blank" rel="noopener"><span data-v4-ar="الموقع العام" data-v4-en="Public website">الموقع العام</span> ↗</a>
    <span data-site-languages class="language-switch" aria-label="Site language"><button type="button" data-lang="ar" class="active" aria-pressed="true">AR</button><button type="button" data-lang="en" aria-pressed="false">EN</button></span>
    <span class="admin-avatar" aria-hidden="true">SA</span><span class="admin-account-label">Super Admin</span>
   </div>
  </header>
  <main class="container-fluid admin-main" id="admin-content">{{ $slot }}</main>
  <footer class="admin-footer">School PDF <span>·</span> <span data-v4-ar="لوحة الإدارة" data-v4-en="Administration">لوحة الإدارة</span></footer>
 </div>
</div>
@else
<header><div><img src="/brand-icon.png" alt="School PDF" width="46" height="46" style="border-radius:12px;vertical-align:middle;margin-left:10px"><strong style="font-size:27px">School <span style="color:#6EDBFF">PDF</span></strong><div style="opacity:.88">sclpdf.50sols.com</div></div><nav><a href="{{ url('/') }}">الرئيسية</a><a href="{{ url('/privacy') }}">الخصوصية</a><a href="{{ url('/support') }}">الدعم</a><a href="{{ url('/data-deletion') }}">حذف البيانات</a><a href="{{ url('/admin') }}">Dashboard</a><span data-site-languages class="language-switch" aria-label="Site language"><button type="button" data-lang="ar" class="active" aria-pressed="true">AR</button><button type="button" data-lang="en" aria-pressed="false">EN</button></span></nav></header><main @if($adminShell) class="container-fluid admin-main admin-login-main" @endif>{{ $slot }}</main><footer>School PDF · <a href="{{ url('/privacy') }}">Privacy</a> · <a href="{{ url('/terms') }}">Terms</a> · <a href="{{ url('/support') }}">Support</a> · <a href="{{ url('/data-deletion') }}">Delete data</a> · <a href="mailto:{{ config('schoolpdf.support_email') }}">{{ config('schoolpdf.support_email') }}</a></footer>@endif<script src="{{ asset('assets/schoolpdf/js/site-i18n.js') }}?v=1.1.25" defer></script>@if($adminShell)<script src="{{ asset('assets/schoolpdf/js/admin-workspace.js') }}?v=1.1.25" defer></script>@endif</body></html>
