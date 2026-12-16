@props(['paginator','panel'=>null])
@php
 $pageName=$paginator->getPageName();
 $sizeName='size_'.$pageName;
 $query=request()->except([$pageName,$sizeName,'panel']);
 $language=request()->query('lang')==='en'?'en':'ar';
@endphp
<div class="admin-pager no-print">
 <form method="get" action="{{ request()->url() }}" class="admin-grid-tools">
 @foreach($query as $key=>$value)
 @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
 @endforeach
 @if($panel)<input type="hidden" name="panel" value="{{ $panel }}">@endif
 <label><span data-v4-ar="عدد الصفوف" data-v4-en="Rows">عدد الصفوف</span>
 <select class="form-select form-select-sm" name="{{ $sizeName }}" onchange="this.form.submit()">
 @foreach(\App\Support\AdminGrid::SIZES as $size)<option value="{{ $size }}" @selected($paginator->perPage()===$size)>{{ $size }}</option>@endforeach
 </select></label><noscript><button type="submit">Apply</button></noscript>
 </form>
 <nav aria-label="Pagination"><ul class="pagination pagination-sm">
 <li class="page-item {{ $paginator->onFirstPage()?'disabled':'' }}">
 @if($paginator->onFirstPage())<span class="page-link" aria-disabled="true">‹</span>@else<a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous">‹</a>@endif</li>
 @if($paginator instanceof \Illuminate\Pagination\LengthAwarePaginator)
 @php $center=min($paginator->lastPage(),max(1,$paginator->currentPage()));$pages=array_unique(array_merge([1],range(max(1,$center-2),min($paginator->lastPage(),$center+2)),[$paginator->lastPage()]));sort($pages);$previous=0; @endphp
 @foreach($pages as $number)
 @if($number>$previous+1)<li class="page-item disabled"><span class="page-link">…</span></li>@endif
 <li class="page-item {{ $number===$paginator->currentPage()?'active':'' }}">@if($number===$paginator->currentPage())<span class="page-link" aria-current="page">{{ $number }}</span>@else<a class="page-link" href="{{ $paginator->url($number) }}">{{ $number }}</a>@endif</li>
 @php $previous=$number; @endphp
 @endforeach
 @else
 <li class="page-item active"><span class="page-link" aria-current="page">{{ $paginator->currentPage() }}</span></li>
 @endif
 <li class="page-item {{ $paginator->hasMorePages()?'':'disabled' }}">
 @if($paginator->hasMorePages())<a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next">›</a>@else<span class="page-link" aria-disabled="true">›</span>@endif</li>
 </ul></nav>
 @if($paginator instanceof \Illuminate\Pagination\LengthAwarePaginator)<span class="admin-grid-info">{{ $paginator->firstItem()??0 }}–{{ $paginator->lastItem()??0 }} / {{ $paginator->total() }}</span>@endif
</div>