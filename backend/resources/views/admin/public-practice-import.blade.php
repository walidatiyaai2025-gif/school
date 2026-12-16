<x-shell title="School PDF — Review public practice import">
<div class="row"><h1><span data-v4-ar="مراجعة استيراد التدريبات" data-v4-en="Preview practice import">مراجعة استيراد التدريبات</span></h1><a class="btn" href="{{ route('admin.practice.index') }}"><span data-v4-ar="رجوع" data-v4-en="Back">رجوع</span></a></div>
<div class="card"><p>{{ count($preview['records']) }} <span data-v4-ar="صالح" data-v4-en="valid">صالح</span> / {{ count($preview['errors']) }} <span data-v4-ar="أخطاء" data-v4-en="errors">أخطاء</span></p>
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
@foreach($preview['errors'] as $error)<p class="error"><span data-v4-ar="الصف" data-v4-en="Row">الصف</span> {{ $error['row'] }}: {{ $error['message'] }}</p>@endforeach
<div style="overflow:auto"><table><tr><th><span data-v4-ar="الصف" data-v4-en="Row">الصف</span></th><th><span data-v4-ar="المنهج الدراسي" data-v4-en="Curriculum">المنهج الدراسي</span></th><th><span data-v4-ar="السؤال" data-v4-en="Question">السؤال</span></th><th><span data-v4-ar="النوع / الدرجة" data-v4-en="Type / points">النوع / الدرجة</span></th><th><span data-v4-ar="التصنيف / الوسوم" data-v4-en="Category / tags">التصنيف / الوسوم</span></th><th><span data-v4-ar="الإجابة" data-v4-en="Answer">الإجابة</span></th></tr>
@foreach($preview['records'] as $q)<tr><td>{{ $q['row'] }}</td><td>{{ implode(' / ',$q['academic']??[]) }}</td><td>{{ $q['body'] }}</td><td>{{ $q['type'] }} / {{ $q['points'] }}</td><td>{{ $q['category'] }} / {{ implode(', ',$q['tags']) }}</td><td>
@if($q['type']==='matching')@foreach($q['options']['left'] as $i=>$left)<div>{{ $left }} → {{ $q['options']['right'][$q['answer_key'][$i]] }}</div>@endforeach
@elseif($q['type']==='ordering')@foreach($q['answer_key'] as $i)<div>{{ $q['options'][$i] }}</div>@endforeach
@else{{ $q['options'][$q['correct_index']] }}@endif
</td></tr>@endforeach</table></div>
@if(!$preview['errors']&&$preview['records'])<form method="post" action="{{ route('admin.practice.import.confirm') }}">@csrf<button><span data-v4-ar="تأكيد الاستيراد كمسودات" data-v4-en="Confirm import as drafts">تأكيد الاستيراد كمسودات</span></button></form>@endif
</div></x-shell>
