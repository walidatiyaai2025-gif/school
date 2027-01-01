<aside id="admin-sidebar" class="admin-sidebar" aria-label="Administration">
<a class="admin-brand" href="{{ route('admin.dashboard') }}"><img src="{{ asset('brand-icon.png') }}" width="40" height="40" alt=""><span><strong>School PDF</strong><small data-v4-ar="مركز الإدارة" data-v4-en="Control center">مركز الإدارة</small></span></a>
<nav class="admin-navigation nav flex-column" aria-label="Admin workspace">
@foreach([
 ['الرئيسية','Workspace',[
 ['admin.dashboard','admin.dashboard','◫','نظرة عامة','Overview'],
 ['admin.practice.index','admin.practice.index','▤','بنك الأسئلة','Question bank'],
 ['admin.practice.students','admin.practice.student*','♙','الطلاب والتحصيل','Students & achievement'],
 ['admin.practice.reports','admin.practice.reports*','▥','التقارير','Reports'],
 ['admin.homework.index','admin.homework.*','▣','المدرسون والواجبات','Teachers & homework'],
 ]],
 ['المحتوى والتواصل','Content & communication',[
 ['admin.app-news.index','admin.app-news.*','◉','الأخبار','News'],
 ['admin.daily-facts.index','admin.daily-facts.*','◈','معلومة كل يوم','Daily facts'],
 ['admin.notifications.index','admin.notifications.*','◔','سجل الإشعارات','Notification log'],
 ['admin.marketing','admin.marketing*','◎','التسويق','Marketing'],
 ['admin.ads','admin.ads','◇','إعلانات التطبيق AdMob','App ads · AdMob'],
 ['admin.adsense','admin.adsense','▧','إعلانات الموقع AdSense','Website ads · AdSense'],
 ['admin.firebase.index','admin.firebase.*','⌁','Firebase','Firebase'],
 ]],
 ['النظام','System',[
 ['admin.mobile-updates.index','admin.mobile-updates.*','↻','تحديثات التطبيق','App updates'],
 ['admin.updates','admin.updates*','⚙','النظام والتحديثات','System updates'],
 ]]
] as [$groupAr,$groupEn,$links])
<div class="admin-nav-group" data-v4-ar="{{ $groupAr }}" data-v4-en="{{ $groupEn }}">{{ $groupAr }}</div>
@foreach($links as [$route,$pattern,$icon,$ar,$en])
<a class="nav-link {{ request()->routeIs($pattern)?'active':'' }}" @if(request()->routeIs($pattern)) aria-current="page" @endif href="{{ route($route) }}"><span class="admin-nav-icon" aria-hidden="true">{{ $icon }}</span><span data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</span></a>
@endforeach
@endforeach
</nav>
<form class="admin-logout" method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit" class="btn btn-outline-danger btn-sm"><span aria-hidden="true">↪</span> <span data-v4-ar="تسجيل الخروج" data-v4-en="Sign out">تسجيل الخروج</span></button></form>
</aside>