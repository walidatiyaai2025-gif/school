<x-homework-layout :lang="$lang" title="School PDF — Question Import Review">
@php $en=$lang==='en'; @endphp
<div class="row" style="justify-content:space-between;margin-bottom:16px;align-items:center">
 <div>
  <h1>{{ $en?'Review Excel questions':'مراجعة أسئلة Excel' }}</h1>
  <p class="muted">{{ $en?'Nothing has been saved to your question bank yet.':'لم يتم حفظ أي سؤال في بنكك حتى الآن.' }}</p>
 </div>
 <a class="btn secondary" href="{{ route('homework.teacher.dashboard',['view'=>'questions']) }}">{{ $en?'Back to bank':'رجوع لبنك الأسئلة' }}</a>
</div>
<p class="muted">{{ $en?'Import subject':'مادة الاستيراد' }}: <strong>{{ $subjectName??'General' }}</strong></p>
<div class="stats" style="margin-bottom:15px">
 <div class="stat"><strong>{{ (int)$preview['total'] }}</strong>{{ $en?'Excel rows':'صف في Excel' }}</div>
 <div class="stat"><strong>{{ count($preview['records']) }}</strong>{{ $en?'Valid questions':'أسئلة صحيحة' }}</div>
 <div class="stat"><strong>{{ count($preview['errors']) }}</strong>{{ $en?'Errors (must fix all)':'أخطاء يجب تصحيحها' }}</div>
</div>
@if($errors->any())
 <div class="card" style="border-color:#dc2626">
  @foreach($errors->all() as $message)<p style="color:#b91c1c">{{ $message }}</p>@endforeach
 </div>
@endif
@if(count($preview['errors']))
<div class="card" style="border-color:#dc2626">
 <h2>{{ $en?'Import blocked: fix the following rows':'لا يمكن الاستيراد: صحّح الصفوف التالية' }}</h2>
 <p class="muted">{{ $en?'Edit your Excel file and upload it again. No partial imports will be performed.':'عدّل ملف Excel ثم ارفعه مجددًا. لن يتم استيراد بعض الأسئلة وترك الباقي.' }}</p>
 <div class="wide"><table>
  <thead><tr><th>{{ $en?'Excel row':'رقم الصف' }}</th><th>{{ $en?'Validation problem':'المشكلة' }}</th></tr></thead>
  <tbody>@foreach($preview['errors'] as $error)
   <tr><td>{{ $error['row'] }}</td><td>{{ $error['message'] }}</td></tr>
  @endforeach</tbody>
 </table></div>
</div>
@endif
<div class="card">
 <h2>{{ $en?'Questions to import':'الأسئلة الجاهزة للاستيراد' }}</h2>
 <div class="wide"><table>
  <thead><tr>
   <th>#</th><th>{{ $en?'Question':'السؤال' }}</th><th>{{ $en?'Category / tags':'التصنيف والوسوم' }}</th>
   <th>{{ $en?'Options':'الاختيارات' }}</th><th>{{ $en?'Correct answer':'الإجابة الصحيحة' }}</th>
   <th>{{ $en?'Points':'الدرجة' }}</th>
  </tr></thead>
  <tbody>
  @forelse($preview['records'] as $question)
  <tr>
   <td>{{ $question['row'] }}</td>
   <td>{{ $question['body'] }}<br><small class="muted">{{ $question['type'] }}</small></td>
   <td>{{ $question['category'] }}<br><small class="muted">{{ implode(', ', $question['tags']) }}</small>@if(!empty($question['academic']))<br><small>{{ implode(' / ',$question['academic']) }}</small>@endif</td>
   <td>
   @if($question['type']==='matching')
     @foreach($question['options']['left'] as $index=>$left)
      <div>{{ $loop->iteration }}. {{ $left }} — {{ $question['options']['right'][$question['answer_key'][$index]] }}</div>
     @endforeach
   @elseif($question['type']==='ordering')
     @foreach($question['answer_key'] as $index)
      <div>{{ $loop->iteration }}. {{ $question['options'][$index] }}</div>
     @endforeach
   @else
     @foreach($question['options'] as $option)<div>{{ $loop->iteration }}. {{ $option }}</div>@endforeach
   @endif
   </td>
   <td>
   @if($question['type']==='matching')
    <strong>{{ $en?'All matching pairs':'كل الأزواج الصحيحة' }}</strong>
   @elseif($question['type']==='ordering')
    <strong>{{ $en?'Exact sentence order':'الترتيب الكامل للجمل' }}</strong>
   @else
    <strong>{{ $question['correct_index'] + 1 }} — {{ $question['options'][$question['correct_index']] }}</strong>
   @endif
   </td>
   <td>{{ $question['points'] }}</td>
  </tr>
  @empty
   <tr><td colspan="6">{{ $en?'No valid questions':'لا توجد أسئلة صحيحة' }}</td></tr>
  @endforelse
  </tbody>
 </table></div>
</div>
<div class="row" style="gap:12px;flex-wrap:wrap;margin:18px 0">
 @if($canConfirm)
 <form method="post" action="{{ route('homework.questions.import.confirm') }}">
  @csrf
  <button>{{ $en?'Confirm and import into MY bank':'تأكيد واستيراد إلى بنك أسئلتي' }}</button>
 </form>
 @else
 <p class="muted">{{ $en?'Confirmation disabled until the workbook has no errors.':'تم تعطيل الاستيراد حتى تصحيح جميع الأخطاء.' }}</p>
 @endif
 <form method="post" action="{{ route('homework.questions.import.cancel') }}">
  @csrf
  <button class="secondary">{{ $en?'Cancel import':'إلغاء الاستيراد' }}</button>
 </form>
</div>
<p class="muted">{{ $en?'This import will not create, publish, or change any homework assignments. Only the signed-in teacher account receives the questions.':'الاستيراد لا ينشئ ولا ينشر واجبًا ولا يغيّر واجبات سابقة. جميع الأسئلة الجديدة ستُحفظ في حساب المدرس الحالي فقط.' }}</p>
</x-homework-layout>
