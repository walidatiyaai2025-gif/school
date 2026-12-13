<x-homework-layout :lang="$lang" title="School PDF — Edit Question">
@php
$en=$lang==='en';
$currentOptions=json_decode($question->options,true)?:[];
$options=old('options',array_pad($currentOptions,6,''));
$selected=(int)old('correct_index',$question->correct_index);
@endphp
<div class="row" style="justify-content:space-between;margin-bottom:18px">
 <div><h1>{{ $en?'Edit bank question':'تعديل سؤال في البنك' }} #{{ $question->id }}</h1>
 <p class="muted">{{ $en?'Changes apply to your question bank only. Previously created homework keeps its original question and correct answer.':'التعديل يخص السؤال داخل بنكك فقط. الواجبات التي أُنشئت سابقًا تحتفظ بالسؤال والإجابة كما كانت.' }}</p></div>
 <a class="btn secondary" href="{{ route('homework.teacher.dashboard',['view'=>'questions']) }}">{{ $en?'Back to question bank':'العودة لبنك الأسئلة' }}</a>
</div>
<div class="card">
 <form method="post" action="{{ route('homework.questions.update',$question->id) }}">
 @csrf @method('PATCH')
 <label>{{ $en?'Category':'التصنيف' }}</label>
 <input name="category" maxlength="120" required value="{{ old('category',$question->category) }}">
 <label>{{ $en?'Tags (comma-separated)':'التاجات (افصل بينها بفاصلة)' }}</label>
 <input name="tags" maxlength="300" value="{{ old('tags',implode(', ',json_decode($question->tags,true)?:[])) }}">
 <label>{{ $en?'Type':'نوع السؤال' }}</label>
 <select name="type" required>
  <option value="mcq" {{ old('type',$question->type)==='mcq'?'selected':'' }}>{{ $en?'Multiple choice':'اختيار من متعدد' }}</option>
  <option value="true_false" {{ old('type',$question->type)==='true_false'?'selected':'' }}>{{ $en?'True/False':'صح أو خطأ' }}</option>
 </select>
 <label>{{ $en?'Question text':'نص السؤال' }}</label>
 <textarea name="body" maxlength="2000" required>{{ old('body',$question->body) }}</textarea>
 <h3 style="margin-top:18px">{{ $en?'Options — mark the correct one':'الاختيارات — حدد الإجابة الصحيحة' }}</h3>
 <p class="muted">{{ $en?'Enter 2–6 options without gaps; True/False requires exactly two.':'اكتب من اختيارين إلى ستة بدون فراغات؛ صح أو خطأ يحتاج اختيارين فقط.' }}</p>
 @for($i=0;$i<6;$i++)
 <div class="row" style="margin:6px 0">
   <label style="display:flex;gap:6px;align-items:center;white-space:nowrap"><input type="radio" class="small-checkbox" name="correct_index" value="{{ $i }}" {{ $selected===$i?'checked':'' }}> {{ $en?'Correct':'صحيحة' }}</label>
   <input class="grow" name="options[]" maxlength="400" placeholder="{{ $en?'Option ':'الاختيار ' }}{{ $i+1 }}" value="{{ $options[$i]??'' }}" {{ $i<2?'required':'' }}>
 </div>
 @endfor
 <label>{{ $en?'Points':'الدرجة' }}</label>
 <input type="number" name="points" min="1" max="100" required value="{{ old('points',$question->points) }}">
 <p><button>{{ $en?'Save question changes':'حفظ تعديلات السؤال' }}</button></p>
 </form>
</div>
</x-homework-layout>
