<nav class="admin-navigation nav nav-tabs" aria-label="Admin workspace">
@foreach([
 ['admin.dashboard','admin.dashboard','نظرة عامة','Overview'],
 ['admin.practice.index','admin.practice.index','بنك الأسئلة','Question bank'],
 ['admin.practice.students','admin.practice.student*','الطلاب والتحصيل','Students & achievement'],
 ['admin.practice.reports','admin.practice.reports*','التقارير','Reports'],
 ['admin.homework.index','admin.homework.*','المدرسون والواجبات','Teachers & homework'],
 ['admin.app-news.index','admin.app-news.*','الأخبار','News'],
 ['admin.marketing','admin.marketing*','التسويق','Marketing'],
 ['admin.ads','admin.ads*','الإعلانات','Advertising'],
 ['admin.firebase.index','admin.firebase.*','Firebase','Firebase'],
 ['admin.mobile-updates.index','admin.mobile-updates.*','تحديثات التطبيق','App updates'],
 ['admin.updates','admin.updates*','النظام والتحديثات','System updates'],
] as [$route,$pattern,$ar,$en])
<a class="nav-link {{ request()->routeIs($pattern)?'active':'' }}" @if(request()->routeIs($pattern)) aria-current="page" @endif href="{{ route($route) }}"><span data-v4-ar="{{ $ar }}" data-v4-en="{{ $en }}">{{ $ar }}</span></a>
@endforeach
<form class="admin-logout" method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit" class="btn btn-outline-danger btn-sm"><span data-v4-ar="خروج" data-v4-en="Sign out">خروج</span></button></form>
</nav>