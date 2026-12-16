<x-shell title="School PDF — Public Practice Analytics">
<style>@media print{header,footer,.no-print{display:none!important}main{max-width:none;margin:0;padding:0}tr{break-inside:avoid}.card{box-shadow:none}}</style>
<div class="row"><h1><span data-v4-ar="تقارير التحصيل العام" data-v4-en="Public practice analytics">تقارير التحصيل العام</span></h1>
<a class="btn no-print" href="{{ route('admin.practice.students') }}">الطلاب / Students</a>
<a class="btn no-print" href="{{ route('admin.practice.reports.export',$filters) }}">CSV / Excel</a>
<button class="no-print" onclick="window.print()">PDF / Print</button></div>
<div class="card no-print"><form method="get" action="{{ route('admin.practice.reports') }}"><input type="hidden" name="size_page" value="{{ $rows->perPage() }}">
<div class="grid">
@foreach($options as $field=>$values)
<div><label data-v4-ar="{{ $labels[$field][0] }}" data-v4-en="{{ $labels[$field][1] }}">{{ $labels[$field][0] }}</label>
<input name="{{ $field }}" list="report-{{ $field }}" value="{{ $filters[$field]??'' }}" maxlength="120" autocomplete="off"><datalist id="report-{{ $field }}">@foreach($values as $value)<option value="{{ $value }}"></option>@endforeach</datalist></div>
@endforeach
<div><label data-v4-ar="من تاريخ" data-v4-en="From">من تاريخ</label><input type="date" name="from" value="{{ $filters['from']??'' }}"></div>
<div><label data-v4-ar="إلى تاريخ" data-v4-en="To">إلى تاريخ</label><input type="date" name="to" value="{{ $filters['to']??'' }}"></div>
<div><label data-v4-ar="رقم الطالب" data-v4-en="Student ID">رقم الطالب</label><input type="number" min="1" name="student_id" value="{{ $filters['student_id']??'' }}"></div>
<div><label data-v4-ar="البريد الإلكتروني الكامل" data-v4-en="Exact email">البريد الإلكتروني الكامل</label><input type="email" name="email" value="{{ $filters['email']??'' }}"></div>
<div><label data-v4-ar="التجميع حسب" data-v4-en="Group by">التجميع حسب</label><select name="group">@foreach($labels as $key=>$names)<option value="{{ $key }}" data-v4-ar="{{ $names[0] }}" data-v4-en="{{ $names[1] }}" @selected($filters['group']===$key)>{{ $names[0] }}</option>@endforeach</select></div>
<div><label data-v4-ar="الترتيب" data-v4-en="Sort">الترتيب</label><select name="sort">
@foreach(['path'=>['حسب المجموعة','By group'],'weakest'=>['الأقل تحصيلاً','Lowest scores'],'strongest'=>['الأعلى تحصيلاً','Highest scores'],'most_answers'=>['الأكثر إجابات','Most answered']] as $key=>$names)
<option value="{{ $key }}" data-v4-ar="{{ $names[0] }}" data-v4-en="{{ $names[1] }}" @selected($filters['sort']===$key)>{{ $names[0] }}</option>
@endforeach</select></div>
</div>
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
<p><button data-v4-ar="تطبيق الفلاتر" data-v4-en="Apply filters">تطبيق الفلاتر</button> <a href="{{ route('admin.practice.reports') }}" data-v4-ar="مسح الفلاتر" data-v4-en="Reset filters">مسح الفلاتر</a></p></form></div>
<p class="muted">@foreach($filters as $key=>$value) @if($key!=='email') {{ $labels[$key][0]??$key }}: {{ $value }} · @endif @endforeach</p>
<div class="grid">
@foreach(['students'=>['الطلاب النشطون','Active students'],'attempts'=>['المحاولات المكتملة','Completed attempts'],'answers'=>['الإجابات','Answered items'],'review'=>['إجابات للمراجعة','Items to review'],'average'=>['المتوسط المرجح','Weighted average'],'started'=>['بدأوا تدريباً (محاولات)','Started attempts'],'cohort_completed'=>['المكتملة من المحاولات التي بدأت','Completed from started cohort'],'completion'=>['نسبة الإكمال','Completion rate'],'returning_students'=>['الطلاب النشطون في يومين فأكثر','Students active on 2+ days'],'return_rate'=>['نسبة الطلاب العائدين','Repeat-day participation']] as $key=>$names)
<div class="card"><p data-v4-ar="{{ $names[0] }}" data-v4-en="{{ $names[1] }}">{{ $names[0] }}</p><div class="metric">{{ $summary[$key]===null?'—':number_format($summary[$key],in_array($key,['average','completion','return_rate'])?2:0).(in_array($key,['average','completion','return_rate'])?'%':'') }}</div></div>
@endforeach
</div>
<div class="card"><h2 data-v4-ar="مقارنة الأداء عبر الفترة" data-v4-en="Performance over the selected period">مقارنة الأداء عبر الفترة</h2>
<div class="grid"><div><p data-v4-ar="أول يوم نشاط" data-v4-en="First activity day">أول يوم نشاط</p><p>{{ $summary['first_activity_day']??'—' }} · {{ $summary['first_day_average']===null?'—':$summary['first_day_average'].'%' }}</p></div>
<div><p data-v4-ar="آخر يوم نشاط" data-v4-en="Last activity day">آخر يوم نشاط</p><p>{{ $summary['last_activity_day']??'—' }} · {{ $summary['last_day_average']===null?'—':$summary['last_day_average'].'%' }}</p></div>
<div><p data-v4-ar="التغير بالنقاط المئوية" data-v4-en="Change in percentage points">التغير بالنقاط المئوية</p><p>{{ $summary['change_pp']===null?'—':$summary['change_pp'] }}</p></div></div>
<p class="muted" data-v4-ar="المقارنة وصفية وقد يختلف الطلاب والأسئلة بين اليومين؛ نسبة العودة تعني نشاط الطالب في يومين مختلفين على الأقل ضمن الفلاتر، وليست احتفاظ D7 أو D30." data-v4-en="Descriptive comparison: students and questions may differ between days. Repeat-day participation means activity on at least two distinct days within the filters, not D7 or D30 retention.">المقارنة وصفية وقد يختلف الطلاب والأسئلة بين اليومين؛ نسبة العودة تعني نشاط الطالب في يومين مختلفين على الأقل ضمن الفلاتر، وليست احتفاظ D7 أو D30.</p></div>
<p class="muted" data-v4-ar="النتائج حسب تاريخ التسليم؛ الإكمال حسب المحاولات التي بدأت خلال الفترة واكتملت حتى نهايتها. متوسط الإجابات مرجح بالدرجات، وليس مقياس إتقان الأسئلة الفريدة. لا تجمع أعداد الطلاب أو المحاولات عبر الموضوعات." data-v4-en="Results use submission dates; completion uses attempts started in the period and completed by its end. Weighted item scores are not unique-question mastery. Student and attempt counts are not additive across topics.">النتائج حسب تاريخ التسليم؛ الإكمال حسب المحاولات التي بدأت خلال الفترة واكتملت حتى نهايتها. متوسط الإجابات مرجح بالدرجات، وليس مقياس إتقان الأسئلة الفريدة. لا تجمع أعداد الطلاب أو المحاولات عبر الموضوعات.</p>
<div class="card"><div style="overflow:auto"><table><thead><tr><th>التجميع / Group</th><th>الطلاب / Students</th><th>المحاولات / Attempts</th><th>الإجابات / Answers</th><th>للمراجعة / Review</th><th>الدرجات / Marks</th><th>المتوسط / Average</th></tr></thead><tbody>
@forelse($rows as $r)<tr><td>{{ $reports->rowLabel($r,$filters['group']) }}
@if($filters['group']==='student') <a href="{{ route('admin.practice.student',$r->student_id) }}">Student 360</a>@endif</td><td>{{ $r->students }}</td><td>{{ $r->attempts }}</td><td>{{ $r->answers }}</td><td>{{ $r->review }}</td><td>{{ $r->earned }} / {{ $r->possible }}</td><td>{{ \App\Services\PublicPracticeReports::percent($r->earned,$r->possible) }}%</td></tr>
@empty<tr><td colspan="7">لا توجد بيانات مطابقة / No matching results</td></tr>@endforelse
</tbody></table></div><div class="no-print"><x-admin-pager :paginator="$rows" /></div></div>
<p class="muted">PDF: الصفحة الحالية فقط / current page only. CSV: كل النتائج المطابقة / all matching rows.</p>
</x-shell>
