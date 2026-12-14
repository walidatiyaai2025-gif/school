<x-homework-layout :lang="$lang" title="School PDF — Bulk Subject Preview">
@php $en=$lang==='en'; @endphp
<div class="row" style="justify-content:space-between;margin-bottom:17px">
 <div><h1>{{ $en?'Review subject reassignment':'مراجعة نقل أسئلة البنك بين المواد' }}</h1>
 <p class="muted">{{ $en?'Preview only — no questions have changed yet.':'دي معاينة فقط — لم يتم تعديل أي سؤال حتى الآن.' }}</p></div>
 <a class="btn secondary" href="{{ route('homework.teacher.dashboard',['view'=>'questions']) }}#bulk-question-subjects">{{ $en?'Back to bank':'العودة إلى بنك الأسئلة' }}</a>
</div>
<div class="card">
 <h2>{{ $en?'Selection summary':'ملخص الاختيار' }}</h2>
 <div class="stats">
  <div class="stat"><strong>{{ $matchingCount }}</strong>{{ $en?'Matching questions':'سؤال مطابق' }}</div>
  <div class="stat"><strong>{{ $movingCount }}</strong>{{ $en?'Will move':'سيتم نقلها' }}</div>
  <div class="stat"><strong>{{ $unchangedCount }}</strong>{{ $en?'Already in destination':'موجودة بالفعل في المادة' }}</div>
 </div>
 <p><strong>{{ $en?'Destination subject':'المادة المستهدفة' }}:</strong> {{ $targetName }}</p>
 <p><strong>{{ $en?'Current subject filter':'فلتر المادة الحالية' }}:</strong>
 {{ $sourceName??($en?'All my subjects':'كل موادي') }}</p>
 <p><strong>{{ $en?'Selected categories':'التصنيفات المختارة' }}:</strong>
 {{ implode('، ',$filters['categories'])?:'—' }}</p>
 <p><strong>{{ $en?'Selected tags':'التاجات المختارة' }}:</strong>
 {{ implode('، ',$filters['tags'])?:'—' }}</p>
 <p class="muted">{{ $en?'Selected categories and tags are combined with OR: every question in any selected category or carrying any selected tag is included.':'الاختيار يعمل بقاعدة «أو»: كل سؤال في أي تصنيف مختار أو يحمل أي تاج مختار يدخل في العملية.' }}</p>
 <h3>{{ $en?'Matching questions by current subject':'عدد الأسئلة المطابقة حسب المادة الحالية' }}</h3>
 <div class="wide"><table><thead><tr><th>{{ $en?'Current subject':'المادة الحالية' }}</th><th>{{ $en?'Matching questions':'الأسئلة المطابقة' }}</th></tr></thead>
 <tbody>@foreach($bySubject as $name=>$count)<tr><td>{{ $name }}</td><td>{{ $count }}</td></tr>@endforeach</tbody></table></div>
</div>
<div class="card">
 <h2>{{ $en?'Examples of questions that will move':'أمثلة على الأسئلة التي سيتم نقلها' }}</h2>
 <p class="muted">{{ $en?'Up to 12 examples are shown; confirmation updates ALL matching questions in your bank that are not already in the destination.':'تظهر ١٢ عينة بحد أقصى؛ التأكيد ينقل كل الأسئلة المطابقة في بنكك التي ليست موجودة بالفعل في المادة المستهدفة.' }}</p>
 <div class="wide"><table>
 <thead><tr><th>ID</th><th>{{ $en?'Question':'السؤال' }}</th><th>{{ $en?'Category':'التصنيف' }}</th></tr></thead>
 <tbody>
 @forelse($examples as $q)<tr><td>{{ $q->id }}</td><td>{{ $q->body }}</td><td>{{ $q->category }}</td></tr>
 @empty<tr><td colspan="3">{{ $en?'No subject changes necessary.':'لا توجد أسئلة تحتاج إلى نقل.' }}</td></tr>
 @endforelse
 </tbody></table></div>
</div>
<div class="card">
 <p class="muted">{{ $en?'Safe operation: no question text, options, correct answers, homework snapshots, grades or submission attempts will be changed. If the bank changes after preview, confirmation is rejected and a new preview is required.':'عملية آمنة: لن تتغير نصوص الأسئلة أو اختياراتها أو إجاباتها أو نسخ الواجبات أو الدرجات أو محاولات التسليم. لو اتغير البنك بعد المعاينة، يلزم إجراء معاينة جديدة قبل النقل.' }}</p>
 <div class="row">
 @if($movingCount>0)
 <form method="post" action="{{ route('homework.questions.bulk.subjects.confirm') }}"
  onsubmit="return confirm(@json($en?'Confirm moving '.$movingCount.' bank questions to '.$targetName.'?':'تأكيد نقل '.$movingCount.' سؤال في البنك إلى مادة '.$targetName.'؟'))">
  @csrf
  <input type="hidden" name="preview_token" value="{{ $token }}">
  <button type="submit">{{ $en?'Confirm moving '.$movingCount.' questions':'تأكيد نقل '.$movingCount.' سؤال' }}</button>
 </form>
 @endif
 <a class="btn secondary" href="{{ route('homework.teacher.dashboard',['view'=>'questions']) }}#bulk-question-subjects">{{ $en?'Cancel — change nothing':'إلغاء بدون تعديل' }}</a>
 </div>
</div>
</x-homework-layout>
