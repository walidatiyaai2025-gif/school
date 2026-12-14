<x-homework-layout :lang="$lang" title="School PDF — Edit Question">
@php
$en=$lang==='en';
$parts=\App\Services\HomeworkInteractiveQuestions::teacherInput($question);
$ordinaryOptions=in_array($question->type,['mcq','true_false'],true)?json_decode($question->options,true):[];
$options=old('options',array_pad(is_array($ordinaryOptions)?$ordinaryOptions:[],6,''));
$leftItems=old('left_items',array_pad($parts['left_items'],8,''));
$rightItems=old('right_items',array_pad($parts['right_items'],8,''));
$orderItems=old('order_items',array_pad($parts['order_items'],8,''));
$selected=(int)old('correct_index',$question->correct_index);
@endphp
<div class="row" style="justify-content:space-between;margin-bottom:18px">
 <div><h1>{{ $en?'Edit bank question':'تعديل سؤال في البنك' }} #{{ $question->id }}</h1>
 <p class="muted">{{ $en?'Changes only affect your bank. Previously assigned homework retains its question, answer key and score.':'التعديل على البنك فقط؛ الواجبات السابقة تحتفظ بالسؤال وإجابته ودرجاته.' }}</p></div>
 <a class="btn secondary" href="{{ route('homework.teacher.dashboard',['view'=>'questions']) }}">{{ $en?'Back to bank':'العودة لبنك الأسئلة' }}</a>
</div>
<div class="card">
 <form method="post" action="{{ route('homework.questions.update',$question->id) }}">
 @csrf @method('PATCH')
 <label>{{ $en?'Subject':'المادة' }}</label>
 <select name="subject_id" required>
 @foreach($subjects as $s)<option value="{{ $s->id }}" {{ (int)old('subject_id',$question->subject_id)===(int)$s->id?'selected':'' }}>{{ $s->name }}</option>@endforeach
 </select>
 <label>{{ $en?'Category':'التصنيف' }}</label>
 <input name="category" maxlength="120" required value="{{ old('category',$question->category) }}">
 <label>{{ $en?'Tags (comma-separated)':'التاجات (افصل بينها بفاصلة)' }}</label>
 <input name="tags" maxlength="300" value="{{ old('tags',implode(', ',json_decode($question->tags,true)?:[])) }}">
 <label>{{ $en?'Type':'نوع السؤال' }}</label>
 <select name="type" id="edit-qtype" required>
 @foreach(['mcq'=>($en?'Multiple choice':'اختيار من متعدد'),'true_false'=>($en?'True / False':'صح أو خطأ'),'matching'=>($en?'Match two columns':'وصل العمودين'),'ordering'=>($en?'Order sentences':'ترتيب الجمل')] as $type=>$label)
 <option value="{{ $type }}" {{ old('type',$question->type)===$type?'selected':'' }}>{{ $label }}</option>
 @endforeach
 </select>
 <label>{{ $en?'Question text / instructions':'نص السؤال / التعليمات' }}</label>
 <textarea name="body" maxlength="2000" required>{{ old('body',$question->body) }}</textarea>
 <div id="edit-normal">
  <h3>{{ $en?'Options — choose the correct one':'الاختيارات — حدد الإجابة الصحيحة' }}</h3>
  @for($i=0;$i<6;$i++)
  <div class="row" id="edit-opt-{{ $i }}" style="margin:6px 0">
   <label><input type="radio" class="small-checkbox" name="correct_index" value="{{ $i }}" {{ $selected===$i?'checked':'' }}> {{ $en?'Correct':'صحيحة' }}</label>
   <input class="grow" name="options[]" maxlength="400" placeholder="{{ $en?'Option ':'اختيار ' }}{{ $i+1 }}" value="{{ $options[$i]??'' }}" {{ $i<2?'required':'' }}>
  </div>
  @endfor
 </div>
 <div id="edit-matching" hidden>
  <h3>{{ $en?'Correct left/right pairs':'الأزواج الصحيحة في العمودين' }}</h3>
  <p class="muted">{{ $en?'Fill each matching pair on the same row. The second column is shuffled for the student.':'كل صف فيه العنصر وإجابته الصحيحة؛ الطالب هيشوف العمود التاني ملخبط.' }}</p>
  <div class="wide"><table><tr><th>{{ $en?'Column A':'العمود الأول' }}</th><th>{{ $en?'Column B — correct pair':'العمود الثاني — المقابل الصحيح' }}</th></tr>
  @for($i=0;$i<8;$i++)
   <tr><td><input name="left_items[]" maxlength="400" value="{{ $leftItems[$i]??'' }}"></td>
   <td><input name="right_items[]" maxlength="400" value="{{ $rightItems[$i]??'' }}"></td></tr>
  @endfor
  </table></div>
 </div>
 <div id="edit-ordering" hidden>
  <h3>{{ $en?'Sentences in the CORRECT order':'الجمل بالترتيب الصحيح' }}</h3>
  @for($i=0;$i<8;$i++)
   <div class="row" style="margin:6px 0"><span>{{ $i+1 }}.</span><input class="grow" name="order_items[]" maxlength="400" value="{{ $orderItems[$i]??'' }}"></div>
  @endfor
 </div>
 <label>{{ $en?'Points':'الدرجة' }}</label>
 <input type="number" name="points" min="1" max="100" required value="{{ old('points',$question->points) }}">
 <p><button>{{ $en?'Save changes':'حفظ تعديلات السؤال' }}</button></p>
 </form>
</div>
<script>
(function(){
const type=document.getElementById('edit-qtype'), ordinary=document.getElementById('edit-normal'), matching=document.getElementById('edit-matching'), ordering=document.getElementById('edit-ordering');
function sync(){
 const kind=type.value,isOrdinary=kind==='mcq'||kind==='true_false';
 for(const [section,show] of [[ordinary,isOrdinary],[matching,kind==='matching'],[ordering,kind==='ordering']]){
  section.hidden=!show;section.querySelectorAll('input').forEach(el=>el.disabled=!show);
 }
 for(let i=2;i<6;i++){
  const row=document.getElementById('edit-opt-'+i),hidden=kind==='true_false';
  row.hidden=hidden;row.querySelectorAll('input').forEach(el=>el.disabled=!isOrdinary||hidden);
 }
}
type.addEventListener('change',sync);sync();
})();
</script>
</x-homework-layout>
