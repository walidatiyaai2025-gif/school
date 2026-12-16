<x-shell title="School PDF — Public Student Achievement">
<div class="row"><h1>تحصيل الطلاب العام / Public Student Achievement</h1><a class="btn" href="{{ route('admin.practice.index') }}">Practice management</a></div>
<div class="grid">@foreach($summary as $label=>$count)<div class="card"><p>{{ ucfirst($label) }}</p><div class="metric">{{ number_format($count) }}</div></div>@endforeach</div>
<div class="card"><form method="get"><label>Search exact email</label><input type="email" name="email" value="{{ request('email') }}"><button>Search</button></form>
<table><tr><th>Email</th><th>Completed practices</th><th>Weighted attempt average</th><th>Student 360</th></tr>
@foreach($students as $s)<tr><td>{{ $s->email }}</td><td>{{ $s->attempts??0 }}</td><td>{{ $s->total?round($s->score/$s->total*100,2).'%':'—' }}</td><td><a href="{{ route('admin.practice.student',$s->id) }}">Details</a></td></tr>@endforeach</table>{{ $students->links() }}</div>
</x-shell>
