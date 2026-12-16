<x-shell title="School PDF — Review public practice import">
<div class="row"><h1>مراجعة استيراد التدريبات / Preview</h1><a class="btn" href="{{ route('admin.practice.index') }}">Back</a></div>
<div class="card"><p>{{ count($preview['records']) }} valid / {{ count($preview['errors']) }} errors</p>
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
@foreach($preview['errors'] as $error)<p class="error">Row {{ $error['row'] }}: {{ $error['message'] }}</p>@endforeach
<div style="overflow:auto"><table><tr><th>Row</th><th>Curriculum</th><th>Question</th><th>Type / points</th><th>Category / tags</th><th>Answer</th></tr>
@foreach($preview['records'] as $q)<tr><td>{{ $q['row'] }}</td><td>{{ implode(' / ',$q['academic']??[]) }}</td><td>{{ $q['body'] }}</td><td>{{ $q['type'] }} / {{ $q['points'] }}</td><td>{{ $q['category'] }} / {{ implode(', ',$q['tags']) }}</td><td>
@if($q['type']==='matching')@foreach($q['options']['left'] as $i=>$left)<div>{{ $left }} → {{ $q['options']['right'][$q['answer_key'][$i]] }}</div>@endforeach
@elseif($q['type']==='ordering')@foreach($q['answer_key'] as $i)<div>{{ $q['options'][$i] }}</div>@endforeach
@else{{ $q['options'][$q['correct_index']] }}@endif
</td></tr>@endforeach</table></div>
@if(!$preview['errors']&&$preview['records'])<form method="post" action="{{ route('admin.practice.import.confirm') }}">@csrf<button>Confirm import as drafts</button></form>@endif
</div></x-shell>
