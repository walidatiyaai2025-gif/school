<x-homework-layout :lang="$lang" title="School PDF — Edit Homework">
@php
$en=$lang==='en';
$published=(bool)$assignment->published_at;
$dueValue=$assignment->due_at ? \Illuminate\Support\Carbon::parse($assignment->due_at)->format('Y-m-d\TH:i') : '';
@endphp
<div class="row" style="justify-content:space-between;margin-bottom:17px">
 <div>
  <h1>{{ $en?'Edit homework':'تعديل الواجب' }} #{{ $assignment->id }}</h1>
  <p class="muted">{{ $published?($en?'Published — question content is locked to protect student grading.':'منشور — الأسئلة مثبتة لحماية درجات الطلاب.') : ($en?'Draft — you can still change which questions are included.':'مسودة — تقدر تعدل الأسئلة قبل النشر.') }}</p>
 </div>
 <a class="btn secondary" href="{{ route('homework.teacher.dashboard',['view'=>'homework']) }}">{{ $en?'Back to homework':'العودة للواجبات' }}</a>
</div>
<div class="card">
 <h2>{{ $en?'Homework settings':'إعدادات الواجب' }}</h2>
 <form method="post" action="{{ route('homework.assignments.update',$assignment->id) }}">
  @csrf @method('PATCH')
  <div class="grid">
   <div><label>{{ $en?'Homework title':'عنوان الواجب' }}</label>
    <input name="title" required maxlength="160" value="{{ old('title',$assignment->title) }}"></div>
   <div><label>{{ $en?'Subject':'المادة' }}</label>
    <select name="subject_id" required>
    @foreach($subjects as $s)<option value="{{ $s->id }}" {{ (int)old('subject_id',$assignment->subject_id)===(int)$s->id?'selected':'' }}>{{ $s->name }}</option>@endforeach
    </select>
    <small class="muted">{{ $en?'Changing the subject moves this assignment without deleting previous scores.':'تغيير المادة ينقل الواجب مع الحفاظ على النتائج السابقة.' }}</small>
   </div>
   <div><label>{{ $en?'Type':'النوع' }}</label>
    <select name="kind">
      <option value="homework" {{ old('kind',$assignment->kind??'homework')==='homework'?'selected':'' }}>{{ $en?'Homework':'واجب' }}</option>
      <option value="quiz" {{ old('kind',$assignment->kind??'homework')==='quiz'?'selected':'' }}>{{ $en?'Quiz':'اختبار' }}</option>
    </select>
   </div>
   <div><label>{{ $en?'Due date (optional)':'موعد التسليم (اختياري)' }}</label>
    <input type="datetime-local" name="due_at" value="{{ old('due_at',$dueValue) }}"></div>
   <div>
    <label>{{ $en?'Class / group':'المجموعة' }}</label>
    @if($published)
      <p>{{ $groups->firstWhere('id',$assignment->group_id)?->name }}</p>
      <p class="muted">{{ $en?'Published homework cannot move to another group.':'لا يمكن نقل الواجب المنشور إلى مجموعة أخرى.' }}</p>
    @else
     <select name="group_id" required>
      @foreach($groups as $group)
       <option value="{{ $group->id }}" {{ (int)old('group_id',$assignment->group_id)===$group->id?'selected':'' }}>{{ $group->name }}</option>
      @endforeach
     </select>
    @endif
   </div>
  </div>
  <label class="option" style="margin-top:16px">
   <input type="checkbox" class="small-checkbox" name="allow_retakes" value="1" {{ old('allow_retakes',$assignment->allow_retakes)?'checked':'' }}>
   <span>
    <strong>{{ $en?'Allow students to submit more than once':'السماح للطالب بتسليم الواجب أكثر من مرة' }}</strong>
    <small class="muted" style="display:block">{{ $en?'Every attempt gets its own grade and timestamp; students see all attempts and best/latest results. If disabled, only the first attempt is allowed.':'كل محاولة تُحفظ بدرجتها وتاريخها؛ الطالب يقدر يتابع كل المحاولات وأعلى وآخر درجة. لو غير محدد، تسليم واحد فقط.' }}</small>
   </span>
  </label>
  <p><button>{{ $en?'Save homework settings':'حفظ إعدادات الواجب' }}</button></p>
 </form>
</div>
<div class="card">
 <h2>{{ $en?'Homework questions':'أسئلة الواجب' }}</h2>
 <p class="muted">{{ $en?'These questions are stored as snapshots. Editing a bank question will never rewrite this homework automatically.':'الأسئلة محفوظة كنسخة ثابتة. تعديل السؤال في البنك لا يغير هذا الواجب تلقائيًا.' }}</p>
 <div class="wide"><table>
  <tr><th>#</th><th>{{ $en?'Question':'السؤال' }}</th><th>{{ $en?'Points':'الدرجة' }}</th></tr>
  @foreach($items as $item)<tr><td>{{ $loop->iteration }}</td><td>{{ $item->body }}</td><td>{{ $item->points }}</td></tr>@endforeach
 </table></div>
</div>
@if(!$published)
<div class="card">
 <h2>{{ $en?'Replace draft question selection':'تعديل أسئلة مسودة الواجب' }}</h2>
<p class="muted">{{ $en?'Only questions in the assignment subject are accepted.':'تُقبل فقط الأسئلة التابعة لمادة الواجب.' }}</p>
 <p class="muted">{{ $en?'Choose all questions from one or more categories or tags, or pick individuals. Exclusions override bulk selection. Saving replaces the draft question list only. Maximum 50.':'اختار تصنيفات أو تاجات كاملة أو أسئلة فردية، واستبعد اللي مش عايزه. حفظ القائمة يستبدل أسئلة المسودة فقط. الحد الأقصى ٥٠ سؤال.' }}</p>
 <form method="post" action="{{ route('homework.assignments.update.questions',$assignment->id) }}">
  @csrf @method('PATCH')
  <div class="grid">
   <div>
    <h3>{{ $en?'Whole categories':'تصنيفات كاملة' }}</h3>
    <div style="max-height:195px;overflow:auto">
    @foreach($categoryCounts as $item)
     <label class="option"><input class="small-checkbox" type="checkbox" name="selected_categories[]" value="{{ $item->category }}">
      <span>{{ $item->category }} ({{ $item->total }})</span></label>
    @endforeach
    </div>
   </div>
   <div>
    <h3>{{ $en?'Whole tags':'تاجات كاملة' }}</h3>
    <div style="max-height:195px;overflow:auto">
    @foreach($tagCounts as $tagName=>$count)
     <label class="option"><input class="small-checkbox" type="checkbox" name="selected_tags[]" value="{{ $tagName }}">
      <span>{{ $tagName }} ({{ $count }})</span></label>
    @endforeach
    </div>
   </div>
  </div>
  <details style="margin-top:15px">
   <summary style="cursor:pointer;font-weight:700">{{ $en?'Individual questions (currently included are checked)':'الأسئلة الفردية (الأسئلة الموجودة حاليًا محددة)' }}</summary>
   <div style="max-height:360px;overflow:auto">
   @foreach($questions as $question)
    <div class="option" style="display:flex;align-items:center;gap:11px;flex-wrap:wrap">
     <label style="display:flex;align-items:center;gap:5px">
      <input class="small-checkbox" type="checkbox" name="question_ids[]" value="{{ $question->id }}" {{ in_array($question->id,$selectedIds)?'checked':'' }}>
      {{ $en?'Include':'إضافة' }}
     </label>
     <label style="display:flex;align-items:center;gap:5px">
      <input class="small-checkbox" type="checkbox" name="exclude_question_ids[]" value="{{ $question->id }}">
      {{ $en?'Exclude':'استبعاد' }}
     </label>
     <span class="grow">{{ $question->body }} <small class="muted">{{ $question->category }} — {{ $question->points }}</small></span>
    </div>
   @endforeach
   </div>
  </details>
  <p class="muted">{{ $en?'This overwrites the current draft question selection after checking ownership and the 50-question limit. Unpublished drafts only.':'حفظ القائمة يستبدل أسئلة المسودة بعد التأكد من الصلاحيات وحد ٥٠ سؤالًا. المسودات فقط.' }}</p>
  <p><button>{{ $en?'Replace draft questions':'حفظ أسئلة المسودة الجديدة' }}</button></p>
 </form>
</div>
@else
<div class="card"><p class="muted">{{ $en?'Published homework answers and question order are locked. You may edit title, deadline and retry permission above without rewriting graded work.':'الواجب المنشور لا يسمح بتعديل الأسئلة أو ترتيبها. يمكنك تعديل العنوان والموعد والسماح بإعادة المحاولة فقط، دون تغيير التصحيح السابق.' }}</p></div>
@endif
</x-homework-layout>
