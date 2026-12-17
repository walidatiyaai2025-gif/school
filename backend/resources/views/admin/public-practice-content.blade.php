<x-shell title="School PDF — Content analytics">
<div class="admin-page-head"><div><h1 data-v4-ar="تقارير محتوى بنك الأسئلة" data-v4-en="Question bank content analytics">تقارير محتوى بنك الأسئلة</h1><p>توزيع الأسئلة والمحتوى المتاح للطالب / Curriculum coverage and published availability</p></div><a class="btn" href="{{ route('admin.practice.index') }}">بنك الأسئلة / Question bank</a></div>
<div class="card">
<form method="get" class="admin-filter-grid">
@foreach(['country'=>'الدولة / Country','certificate'=>'الشهادة / Certificate','grade'=>'الصف / Grade','term'=>'الفصل / Term','subject'=>'المادة / Subject','topic'=>'الموضوع / Topic'] as $field=>$label)
<div><label for="coverage-{{ $field }}">{{ $label }}</label><select id="coverage-{{ $field }}" name="{{ $field }}"><option value="">الكل / All</option>@foreach($options[$field] as $value)<option @selected(($filters[$field]??null)===$value)>{{ $value }}</option>@endforeach</select></div>
@endforeach
<div><label for="coverage-type">النوع / Type</label><select id="coverage-type" name="type"><option value="">All</option>@foreach(['mcq','true_false','matching','ordering'] as $type)<option @selected(($filters['type']??null)===$type)>{{ $type }}</option>@endforeach</select></div>
<div><label for="coverage-status">حالة السؤال / Question status</label><select id="coverage-status" name="published"><option value="">All</option><option value="1" @selected(($filters['published']??null)==='1')>Published</option><option value="0" @selected(($filters['published']??null)==='0')>Draft</option></select></div>
<div><label for="coverage-group">عرض حسب / Group by</label><select id="coverage-group" name="group">@foreach(['country','certificate','grade','term','subject','topic','type'] as $key)<option @selected($group===$key)>{{ $key }}</option>@endforeach</select></div>
<div class="filter-actions"><button>عرض / Apply</button><a href="{{ route('admin.practice.content') }}">Reset</a></div>
</form>
</div>
<div class="card"><div class="d-flex flex-wrap gap-3">
@foreach(['إجمالي الأسئلة / Total'=>$summary->total,'متاح للطالب / Live'=>$summary->live,'غير متاح / Not live'=>$summary->total-$summary->live,'موضوعات بها أسئلة / Populated topics'=>$summary->topics] as $label=>$value)
<div class="border rounded p-3 flex-fill"><div>{{ $label }}</div><strong style="font-size:1.8rem">{{ number_format($value) }}</strong></div>
@endforeach</div></div>
<div class="card"><h2>توزيع المحتوى / Content distribution</h2><p>الأخضر: متاح للطالب؛ الرمادي: باقي الأسئلة. / Green: live; gray: remaining questions.</p>
@php($max=max(1,(int)($rows->max('total')??0)))
@forelse($rows as $row)
<div class="mb-3"><div class="d-flex justify-content-between flex-wrap"><strong>{{ $row->label }}</strong><span>{{ number_format($row->live) }} / {{ number_format($row->total) }}</span></div>
<div role="img" aria-label="{{ $row->label }}: {{ $row->live }} live of {{ $row->total }}" style="height:20px;display:flex;width:{{ 100*$row->total/$max }}%;background:#a8b5c5;border-radius:6px;overflow:hidden"><div style="background:#16834c;width:{{ 100*$row->live/max(1,$row->total) }}%"></div></div></div>
@empty<p>لا توجد أسئلة مطابقة / No matching questions.</p>@endforelse
{{ $rows->links() }}
</div></x-shell>
