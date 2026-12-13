<x-homework-layout :lang="$lang" title="School PDF — Teacher Dashboard">
@php $en=$lang==='en';$tab=request('view','groups');$totals=$groups->count();$issued=session('issued_credentials'); @endphp
<div class="row" style="justify-content:space-between;margin-bottom:15px">
 <div><h1>{{ $en?'Teacher dashboard':'لوحة المدرس' }}</h1><p class="muted">{{ auth()->user()->name }}</p></div>
 <form method="post" action="{{ route('homework.teacher.logout') }}">@csrf<button class="secondary">{{ $en?'Sign out':'خروج' }}</button></form>
</div>
<div class="stats" style="margin-bottom:16px">
 <div class="stat"><strong>{{ $groups->count() }}</strong>{{ $en?'Groups':'المجموعات' }}</div>
 <div class="stat"><strong>{{ $students->count() }}</strong>{{ $en?'Students':'الطلاب' }}</div>
 <div class="stat"><strong>{{ $questions->count() }}</strong>{{ $en?'Questions':'الأسئلة' }}</div>
 <div class="stat"><strong>{{ $assignments->count() }}</strong>{{ $en?'Homework':'الواجبات' }}</div>
</div>
<nav style="background:white;padding:10px;border-radius:15px;margin-bottom:18px">
 <a class="{{ $tab==='groups'?'active':'' }}" href="?view=groups">{{ $en?'Groups & students':'المجموعات والطلاب' }}</a>
 <a class="{{ $tab==='questions'?'active':'' }}" href="?view=questions">{{ $en?'Question bank':'بنك الأسئلة' }}</a>
 <a class="{{ $tab==='homework'?'active':'' }}" href="?view=homework">{{ $en?'Homework':'الواجبات' }}</a>
 <a class="{{ $tab==='results'?'active':'' }}" href="?view=results">{{ $en?'Results':'النتائج' }}</a>
</nav>
@if($issued)
 <div class="credentials">
 <h3>{{ $en?'Student credentials — available now only':'بيانات دخول الطالب — تُعرض الآن فقط' }}</h3>
 <p>{{ $issued['name'] }} | <strong>{{ $issued['code'] }}</strong> | <strong>{{ $issued['password'] }}</strong></p>
 <p class="muted">{{ $en?'The password is stored securely hashed. Save or share privately now; later you can reset it.':'كلمة المرور مخزّنة بصورة مشفرة ولا يمكن استعادتها لاحقًا؛ احفظها أو شاركها الآن بشكل خاص، أو أعد تعيينها عند الحاجة.' }}</p>
 @php $msg=($en?'School PDF student login':'دخول طالب School PDF')."\n".route('homework.student.login')."\n".($en?'Name: ':'الاسم: ').$issued['name']."\n".($en?'Code: ':'الكود: ').$issued['code']."\n".($en?'Password: ':'كلمة المرور: ').$issued['password']; @endphp
 <a class="btn" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text={{ rawurlencode($msg) }}">{{ $en?'Share privately on WhatsApp':'إرسال البيانات بالواتساب بشكل خاص' }}</a>
 </div>
@endif
@if($tab==='groups')
<div class="grid">
 <div class="card"><h2>{{ $en?'Create group':'إنشاء مجموعة' }}</h2>
 <form method="post" action="{{ route('homework.groups.create') }}">@csrf
 <label>{{ $en?'Group name':'اسم المجموعة' }}</label><input name="name" required maxlength="120" placeholder="Science Grade 7"><p><button>{{ $en?'Create group':'إنشاء المجموعة' }}</button></p></form></div>
 <div class="card"><h2>{{ $en?'Add student':'إضافة طالب' }}</h2>
 <p class="muted">{{ $en?'Generate a unique login code and password automatically. No invitation approval needed.':'توليد كود دخول وكلمة مرور فريدين تلقائيًا دون موافقات انضمام.' }}</p>
 @foreach($groups as $group)
 <form method="post" action="{{ route('homework.students.create',$group->id) }}">@csrf
 <div class="row"><div class="grow"><label>{{ $group->name }}</label><input name="name" required maxlength="120" placeholder="{{ $en?'Student name':'اسم الطالب' }}"></div>
 <button style="align-self:end">{{ $en?'Add':'إضافة' }}</button></div></form>
 @endforeach
 </div>
</div>
@foreach($groups as $group)
<div class="card">
 <div class="row" style="justify-content:space-between"><h2>{{ $group->name }}</h2>
 <form method="post" action="{{ route('homework.groups.delete',$group->id) }}" onsubmit="return confirm(@json($en?'Delete this group, students, submissions and results permanently?':'حذف المجموعة والطلاب والنتائج نهائيًا؟'))">
 @csrf @method('DELETE')<button class="danger sm">{{ $en?'Delete group':'حذف المجموعة' }}</button></form></div>
 <div class="wide"><table><thead><tr>
 <th>{{ $en?'Student':'الطالب' }}</th><th>{{ $en?'Login code':'كود الدخول' }}</th><th>{{ $en?'Current session':'الجلسة الحالية' }}</th><th>{{ $en?'Actions':'الإجراءات' }}</th>
 </tr></thead><tbody>
 @forelse($students->where('group_id',$group->id) as $student)
 <tr><td>{{ $student->name }}</td><td><code>{{ $student->login_code }}</code></td>
 <td>{{ $student->active_token_hash?($student->active_platform??'active'):($en?'Signed out':'غير متصل') }}</td>
 <td><div class="mini">
 <form method="post" action="{{ route('homework.students.password',[$group->id,$student->id]) }}" onsubmit="return confirm(@json($en?'Reset password and end active session?':'تغيير كلمة المرور وإنهاء الجلسة الحالية؟'))">@csrf<button class="secondary sm">{{ $en?'Reset password':'تغيير الباسورد' }}</button></form>
 <form method="post" action="{{ route('homework.students.logout',[$group->id,$student->id]) }}">@csrf<button class="secondary sm">{{ $en?'Sign out device':'خروج الجهاز' }}</button></form>
 <form method="post" action="{{ route('homework.students.delete',[$group->id,$student->id]) }}" onsubmit="return confirm(@json($en?'Delete student and answers permanently?':'حذف الطالب وإجاباته نهائيًا؟'))">@csrf @method('DELETE')<button class="danger sm">{{ $en?'Delete':'حذف' }}</button></form>
 </div></td></tr>
 @empty<tr><td colspan="4">{{ $en?'No students yet':'لا يوجد طلاب بعد' }}</td></tr>@endforelse
 </tbody></table></div>
</div>
@endforeach
@elseif($tab==='questions')
<div class="card">
 <h2>{{ $en?'Excel import to my question bank':'استيراد Excel إلى بنك أسئلتي' }}</h2>
 <p class="muted">{{ $en?'1. Download the sample template. 2. Give it to ChatGPT with your question paper. 3. Upload the returned XLSX, review all questions, and confirm.':'١. حمّل قالب Excel. ٢. ارفعه إلى ChatGPT مع ورقة الأسئلة. ٣. ارفع ملف XLSX الناتج هنا، وراجع الأسئلة قبل التأكيد.' }}</p>
 <div class="row" style="align-items:center;flex-wrap:wrap;gap:12px">
  <a class="btn secondary" href="{{ route('homework.questions.import.template') }}">{{ $en?'Download Excel sample (.xlsx)':'تحميل نموذج Excel (.xlsx)' }}</a>
  <span class="muted">{{ $en?'Up to 200 questions / upload; only your own bank is updated.':'حتى ٢٠٠ سؤال في الملف؛ يتم التعديل على بنكك فقط.' }}</span>
 </div>
 <form method="post" action="{{ route('homework.questions.import.preview') }}" enctype="multipart/form-data" style="margin-top:12px">
  @csrf
  <label for="teacher-question-excel">{{ $en?'Choose completed Excel file':'اختر ملف Excel بعد تعبئته' }}</label>
  <input id="teacher-question-excel" type="file" name="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
  @error('file')<p class="muted" role="alert" style="color:#b91c1c">{{ $message }}</p>@enderror
  <p><button>{{ $en?'Preview questions — do not save yet':'معاينة الأسئلة قبل الحفظ' }}</button></p>
 </form>
 <p class="muted">{{ $en?'Required headers: category, tags, type, question, option_1 ... option_6, correct_option, points. Correct answer is a 1-based option number. Sample questions are on a separate Examples sheet and are not imported.':'الحقول المطلوبة داخل القالب: التصنيف، الوسوم، النوع، السؤال، الاختيارات، رقم الإجابة الصحيحة، والدرجة. ترقيم الإجابة يبدأ من ١، والأمثلة موجودة في تبويب منفصل ولا يتم استيرادها.' }}</p>
</div>
<div class="grid">
<div class="card"><h2>{{ $en?'Add question':'إضافة سؤال' }}</h2>
<form method="post" action="{{ route('homework.questions.create') }}" id="questionForm">@csrf
<label>{{ $en?'Category':'التصنيف' }}</label><input name="category" required maxlength="120" placeholder="Science / Chemistry">
<label>{{ $en?'Tags (comma separated)':'الوسوم / التاجات (مفصولة بفواصل)' }}</label>
<input name="tags" maxlength="300" placeholder="Grade 7, Unit 2, Easy">
<label>{{ $en?'Question type':'نوع السؤال' }}</label>
<select name="type" id="qtype"><option value="mcq">{{ $en?'Multiple choice':'اختيار من متعدد' }}</option>
<option value="true_false">{{ $en?'True / False':'صح أو خطأ' }}</option></select>
<label>{{ $en?'Question':'السؤال' }}</label><textarea name="body" required maxlength="2000"></textarea>
<label>{{ $en?'Options — choose the correct answer':'الاختيارات — حدد الإجابة الصحيحة' }}</label>
@for($i=0;$i<4;$i++)
<div class="row" id="opt_{{ $i }}" style="margin:6px 0">
 <input type="radio" name="correct_index" value="{{ $i }}" class="small-checkbox" {{ $i===0?'checked':'' }}>
 <input name="options[]" maxlength="400" class="grow" placeholder="{{ $en?'Option ':'الاختيار ' }}{{ $i+1 }}" {{ $i<2?'required':'' }}>
</div>
@endfor
<label>{{ $en?'Points':'الدرجة' }}</label><input type="number" name="points" min="1" max="100" value="1" required>
<p><button>{{ $en?'Save question':'حفظ السؤال' }}</button></p></form>
<script>
document.getElementById('qtype').addEventListener('change',function(){
let tf=this.value==='true_false';
for(let i=2;i<4;i++){let el=document.getElementById('opt_'+i);
el.hidden=tf;el.querySelector('input[type="text"]').disabled=tf;el.querySelector('input[type="radio"]').disabled=tf}
let rows=[...document.querySelectorAll('[id^="opt_"] input[name="options[]"]')];
if(tf){rows[0].value='True';rows[1].value='False'}else{rows[0].value='';rows[1].value=''}
});
</script></div>
<div class="card"><h2>{{ $en?'Search question bank':'البحث في بنك الأسئلة' }}</h2>
<form method="get"><input type="hidden" name="view" value="questions">
<label>{{ $en?'Search text':'نص السؤال' }}</label><input name="search" value="{{ $search }}">
<label>{{ $en?'Category':'التصنيف' }}</label><input name="category" value="{{ $category }}">
<label>{{ $en?'Tag':'الوسم' }}</label><input name="tag" value="{{ $tag }}">
<p><button>{{ $en?'Filter':'بحث' }}</button></p></form>
<p class="muted">{{ $filtered->count() }} {{ $en?'questions shown':'سؤال ظاهر' }}</p></div>
</div>
<div class="card"><h2>{{ $en?'Questions':'الأسئلة' }}</h2><div class="wide"><table>
<tr><th>{{ $en?'Question':'السؤال' }}</th><th>{{ $en?'Category / Tags':'التصنيف والتاجات' }}</th><th>{{ $en?'Type':'النوع' }}</th><th></th></tr>
@forelse($filtered as $q)<tr><td>{{ $q->body }}</td>
<td>{{ $q->category }}<br>@foreach(json_decode($q->tags,true)??[] as $tagName)<span class="tag">{{ $tagName }}</span> @endforeach</td>
<td>{{ $q->type }} ({{ $q->points }})</td><td><form method="post" action="{{ route('homework.questions.delete',$q->id) }}" onsubmit="return confirm(@json($en?'Delete bank question? Published homework stays unchanged.':'حذف السؤال من البنك؟ الواجبات المنشورة لن تتغير.'))">@csrf @method('DELETE')<button class="danger sm">{{ $en?'Delete':'حذف' }}</button></form></td></tr>
@empty<tr><td colspan="4">{{ $en?'No questions':'لا توجد أسئلة' }}</td></tr>@endforelse</table></div></div>
@elseif($tab==='homework')
<div class="card"><h2>{{ $en?'Create homework draft':'إنشاء مسودة واجب' }}</h2>
<form method="post" action="{{ route('homework.assignments.create') }}">@csrf
<div class="grid">
<div><label>{{ $en?'Homework title':'عنوان الواجب' }}</label><input name="title" maxlength="160" required placeholder="Unit 2 Homework"></div>
<div><label>{{ $en?'Group':'المجموعة' }}</label><select name="group_id" required>@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></div>
<div><label>{{ $en?'Due date (optional)':'موعد التسليم (اختياري)' }}</label><input type="datetime-local" name="due_at"></div>
</div>
<h3 style="margin-top:18px">{{ $en?'Choose questions':'اختر الأسئلة من البنك' }}</h3>
<p class="muted">{{ $en?'Published questions use a permanent snapshot of the correct answers and points.':'الواجب المنشور يحتفظ بنسخة ثابتة من الأسئلة والإجابات والدرجات.' }}</p>
@forelse($questions as $q)
<label class="option"><input type="checkbox" name="question_ids[]" value="{{ $q->id }}" class="small-checkbox">
<span>{{ $q->body }} <small class="muted"> — {{ $q->category }} ({{ $q->points }})</small></span></label>
@empty<p>{{ $en?'Add questions in the question bank first.':'أضف أسئلة إلى بنك الأسئلة أولاً.' }}</p>@endforelse
<p><button>{{ $en?'Save draft':'حفظ مسودة' }}</button></p>
</form></div>
<div class="card"><h2>{{ $en?'Homework list':'قائمة الواجبات' }}</h2>
<div class="wide"><table><tr><th>{{ $en?'Title':'العنوان' }}</th><th>{{ $en?'Group':'المجموعة' }}</th><th>{{ $en?'Questions':'الأسئلة' }}</th><th>{{ $en?'Status / Share':'الحالة / المشاركة' }}</th></tr>
@forelse($assignments as $a)
<tr><td>{{ $a->title }}</td><td>{{ $groups->firstWhere('id',$a->group_id)?->name }}</td>
<td>{{ $items->where('assignment_id',$a->id)->count() }}</td><td><div class="mini">
@if(!$a->published_at)
<form method="post" action="{{ route('homework.assignments.publish',$a->id) }}">@csrf<button class="sm">{{ $en?'Publish':'نشر' }}</button></form>
@else
<span class="tag">{{ $en?'Published':'منشور' }}</span>
@php $shareMsg=($en?'New School PDF homework: ':'واجب جديد في School PDF: ').$a->title."\n".route('homework.student.login', ['assignment'=>$a->id]); @endphp
<a class="btn sm secondary" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text={{ rawurlencode($shareMsg) }}">{{ $en?'Share via WhatsApp':'مشاركة واتساب' }}</a>
@endif
<form method="post" action="{{ route('homework.assignments.delete',$a->id) }}" onsubmit="return confirm(@json($en?'Delete homework and all submissions?':'حذف الواجب وكل الإجابات؟'))">@csrf @method('DELETE')<button class="sm danger">{{ $en?'Delete':'حذف' }}</button></form>
</div></td></tr>
@empty<tr><td colspan="4">{{ $en?'No homework yet':'لا توجد واجبات' }}</td></tr>@endforelse</table></div></div>
@elseif($tab==='results')
@foreach($assignments->whereNotNull('published_at') as $a)
<div class="card"><h2>{{ $a->title }} — {{ $groups->firstWhere('id',$a->group_id)?->name }}</h2>
<div class="stats"><div class="stat"><strong>{{ $students->where('group_id',$a->group_id)->count() }}</strong>{{ $en?'Students':'طلاب' }}</div>
<div class="stat"><strong>{{ $submissions->where('assignment_id',$a->id)->count() }}</strong>{{ $en?'Submitted':'سلّموا' }}</div></div>
<div class="wide"><table><tr><th>{{ $en?'Student':'الطالب' }}</th><th>{{ $en?'Status':'الحالة' }}</th><th>{{ $en?'Score':'الدرجة' }}</th></tr>
@foreach($students->where('group_id',$a->group_id) as $s)
@php $sub=$submissions->where('assignment_id',$a->id)->firstWhere('student_id',$s->id); @endphp
<tr><td>{{ $s->name }}</td><td>{{ $sub?($en?'Submitted':'تم التسليم'):($en?'Pending':'لم يسلّم') }}</td><td>{{ $sub?$sub->score.' / '.$sub->total:'—' }}</td></tr>
@endforeach</table></div></div>
@endforeach
@endif
</x-homework-layout>
