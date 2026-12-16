<x-shell title="School PDF — Student 360">
<div class="row"><h1>Student 360 / ملف التحصيل</h1><a class="btn" href="{{ route('admin.practice.students') }}">Back</a></div><p>{{ $email }}</p>
<div class="grid"><div class="card">Completed attempts<div class="metric">{{ $report['completed_attempts'] }}</div></div><div class="card">Weighted attempt average<div class="metric">{{ $report['attempt_average']===null?'—':$report['attempt_average'].'%' }}</div></div><div class="card">Latest unique-question mastery<div class="metric">{{ $report['mastery']===null?'—':$report['mastery'].'%' }}</div></div><div class="card">Unique questions<div class="metric">{{ $report['unique_questions'] }}</div></div></div>
<div class="card"><h2>Subjects / المواد</h2><table><tr><th>Curriculum</th><th>Subject</th><th>Questions</th><th>Mastery</th></tr>
@foreach($report['subjects'] as $s)<tr><td>{{ $s['country'] }} / {{ $s['certificate'] }} / {{ $s['grade'] }} / {{ $s['term'] }}</td><td>{{ $s['subject'] }}</td><td>{{ $s['questions'] }}</td><td>{{ $s['percent'] }}%</td></tr>@endforeach</table></div>
<div class="card"><h2>Topics / الموضوعات</h2><table><tr><th>Subject / topic</th><th>Questions</th><th>Mastery</th></tr>
@foreach($report['topics'] as $t)<tr><td>{{ $t['subject'] }} / {{ $t['topic'] }}</td><td>{{ $t['questions'] }}</td><td>{{ $t['percent'] }}%</td></tr>@endforeach</table></div>
<div class="card"><h2>Recent attempts / آخر المحاولات</h2><table><tr><th>Time</th><th>Subject</th><th>Score</th></tr>
@foreach($report['recent_attempts'] as $a)<tr><td>{{ $a['submitted_at'] }}</td><td>{{ $a['curriculum']['subject']??'' }}</td><td>{{ $a['score'] }} / {{ $a['total'] }} ({{ $a['percent'] }}%)</td></tr>@endforeach</table></div>
<p class="muted">Practice results are not official school grades.</p>
</x-shell>
