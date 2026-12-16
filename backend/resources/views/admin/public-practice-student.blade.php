<x-shell title="School PDF — Student 360">
<style>@media print{header,footer,.no-print{display:none!important}main{max-width:none;margin:0;padding:0}.card{box-shadow:none;break-inside:avoid}table{font-size:11px}tr{break-inside:avoid}body{background:white}progress{print-color-adjust:exact}} progress{width:100%;accent-color:#1765c1}</style>
<div class="row"><h1>Student 360 / ملف التحصيل</h1><div class="row no-print"><a class="btn" href="{{ route('admin.practice.students') }}">رجوع / Back</a><a class="btn" href="{{ route('admin.practice.student.export',$student) }}">CSV / Excel</a><button type="button" onclick="window.print()">طباعة أو حفظ PDF / Print or save PDF</button></div></div><p>{{ $email }}</p>
<div class="grid"><div class="card">Completed attempts<div class="metric">{{ $report['completed_attempts'] }}</div></div><div class="card">Weighted attempt average<div class="metric">{{ $report['attempt_average']===null?'—':$report['attempt_average'].'%' }}</div></div><div class="card">Latest unique-question mastery<div class="metric">{{ $report['mastery']===null?'—':$report['mastery'].'%' }}</div></div><div class="card">Unique questions<div class="metric">{{ $report['unique_questions'] }}</div></div></div>
<div class="card"><h2>Subjects / المواد</h2><table><tr><th>Curriculum</th><th>Subject</th><th>Questions</th><th>Mastery</th></tr>
@foreach($report['subjects'] as $s)<tr><td>{{ $s['country'] }} / {{ $s['certificate'] }} / {{ $s['grade'] }} / {{ $s['term'] }}</td><td>{{ $s['subject'] }}</td><td>{{ $s['questions'] }}</td><td>{{ $s['percent'] }}%</td></tr>@endforeach</table></div>
<div class="card"><h2>Topics / الموضوعات</h2><table><tr><th>Subject / topic</th><th>Questions</th><th>Mastery</th></tr>
@foreach($report['topics'] as $t)<tr><td>{{ $t['subject'] }} / {{ $t['topic'] }}</td><td>{{ $t['questions'] }}</td><td>{{ $t['percent'] }}%</td></tr>@endforeach</table></div>
<div class="card"><h2>Recent attempts / آخر المحاولات</h2><table><tr><th>Time</th><th>Subject</th><th>Score</th></tr>
@foreach($report['recent_attempts'] as $a)<tr><td>{{ $a['submitted_at'] }}</td><td>{{ $a['curriculum']['subject']??'' }}</td><td>{{ $a['score'] }} / {{ $a['total'] }} ({{ $a['percent'] }}%)</td></tr>@endforeach</table></div>
<div class="card"><h2>نقاط القوة والضعف / Strengths and weaknesses</h2><p class="muted">٣ أسئلة فريدة على الأقل لكل موضوع؛ قوة ≥ 80%، مراجعة &lt; 60%. / At least 3 unique questions per topic; strength ≥80%, review &lt;60%.</p>
@foreach(['strengths'=>'نقاط القوة / Strengths','weaknesses'=>'موضوعات للمراجعة / Review topics'] as $key=>$label)
<h3>{{ $label }}</h3>@forelse($report[$key] as $t)<p>{{ $t['subject'] }} / {{ $t['topic'] }} — {{ $t['percent'] }}% ({{ $t['questions'] }})<progress max="100" value="{{ $t['percent'] }}"></progress></p>@empty<p>بيانات غير كافية أو لا توجد موضوعات مطابقة / Insufficient data or no matching topics</p>@endforelse
@endforeach
<p>أسئلة تحتاج مراجعة / Questions to review: {{ $report['questions_to_review'] }}</p></div>
<div class="card"><h2>تطور النتائج / Daily performance</h2>@forelse($report['daily_trend'] as $d)<p>{{ $d['day'] }} — {{ $d['attempts'] }} — {{ $d['percent'] }}%<progress max="100" value="{{ $d['percent'] }}"></progress></p>@empty<p>لا توجد محاولات مكتملة / No completed attempts</p>@endforelse</div>
<p class="muted">نتائج التدريب ليست درجات مدرسية رسمية. / Practice results are not official school grades.</p>
</x-shell>
