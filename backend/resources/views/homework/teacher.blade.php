<x-homework-layout :lang="$lang" title="School PDF — Teacher Dashboard">
@php $en=$lang==='en';$tab=request('view','groups');$totals=$groups->count();$issued=session('issued_credentials'); @endphp
<div class="row" style="justify-content:space-between;margin-bottom:15px">
 <div><h1>{{ $en?'Teacher dashboard':'لوحة المدرس' }}</h1><p class="muted">{{ auth()->user()->name }}</p></div>
 <form method="post" action="{{ route('homework.teacher.logout') }}">@csrf<button class="secondary">{{ $en?'Sign out':'خروج' }}</button></form>
</div>
<div class="stats" style="margin-bottom:16px">
 <div class="stat"><strong>{{ $groups->count() }}</strong>{{ $en?'Groups':'المجموعات' }}</div>
 <div class="stat"><strong>{{ $students->count() }}</strong>{{ $en?'Students':'الطلاب' }}</div>
 <div class="stat"><strong>{{ $questionCount }}</strong>{{ $en?'Questions':'الأسئلة' }}</div>
 <div class="stat"><strong>{{ $subjects->count() }}</strong>{{ $en?'Subjects':'المواد' }}</div>
 <div class="stat"><strong>{{ $assignments->count() }}</strong>{{ $en?'Homework':'الواجبات' }}</div>
</div>
<nav style="background:white;padding:10px;border-radius:15px;margin-bottom:18px">
 <a class="{{ $tab==='subjects'?'active':'' }}" href="?view=subjects">{{ $en?'Subjects':'المواد الدراسية' }}</a>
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
@if(session('student_magic_link'))
@php $magic=session('student_magic_link'); $shareMagic=($en?'School PDF — personal homework access for ':'رابط الدخول المباشر لواجبات School PDF للطالب: ').$magic['name']."\n".$magic['url']."\n".($en?'Single-use, valid for 72 hours. Keep private.':'رابط لمرة واحدة صالح لمدة ٧٢ ساعة، لا تشاركه إلا مع الطالب.'); @endphp
<div class="card" style="border:2px solid #12A86B">
 <h2>{{ $en?'Student personal login link — share now':'رابط الدخول المباشر للطالب — شاركه الآن' }}</h2>
 <p><strong>{{ $magic['name'] }}</strong> · {{ $en?'Expires':'تنتهي صلاحيته' }}: {{ $magic['expires_at'] }}</p>
 <input id="student-one-tap-url" value="{{ $magic['url'] }}" readonly onclick="this.select()" style="direction:ltr">
 <div class="row" style="margin-top:12px">
  <a class="btn" href="https://wa.me/?text={{ rawurlencode($shareMagic) }}" target="_blank" rel="noopener noreferrer">{{ $en?'Share link on WhatsApp':'مشاركة رابط الدخول عبر واتساب' }}</a>
  <button type="button" class="secondary" onclick="navigator.clipboard?.writeText(document.getElementById('student-one-tap-url').value)">{{ $en?'Copy link':'نسخ الرابط' }}</button>
 </div>
 <p class="muted">{{ $en?'This link contains no password. It works once, for up to 72 hours, and signs out the previous phone/browser. Generate a new link if it expires or is used.':'الرابط لا يحتوي الباسورد، صالح لمرة واحدة خلال ٧٢ ساعة، وبيعمل خروج للجهاز السابق. اعمل رابط جديد لو انتهت صلاحيته أو استُخدم.' }}</p>
</div>
@endif
@if($tab==='subjects')
<div class="grid">
 <div class="card"><h2>{{ $en?'Add subject':'إضافة مادة' }}</h2>
 <form method="post" action="{{ route('homework.subjects.create') }}">@csrf
  <label>{{ $en?'Subject name':'اسم المادة' }}</label>
  <input name="name" required minlength="2" maxlength="120" placeholder="Mathematics">
  <p><button>{{ $en?'Add subject':'إضافة المادة' }}</button></p>
 </form></div>
 <div class="card"><h2>{{ $en?'Manage subjects':'إدارة المواد' }}</h2>
  <p class="muted">{{ $en?'Rename subjects while preserving the attached questions, assignments and scores. Classify old records from General using Edit.':'يمكن تغيير أسماء المواد مع الحفاظ على الأسئلة والواجبات والدرجات. انقل المحتوى القديم من General باستخدام تعديل.' }}</p>
  @foreach($subjects as $subject)
  <form class="row" method="post" action="{{ route('homework.subjects.update',$subject->id) }}" style="margin:8px 0;gap:10px">@csrf @method('PATCH')
   <input class="grow" name="name" minlength="2" maxlength="120" value="{{ $subject->name }}" required>
   <button class="secondary sm">{{ $en?'Rename':'تغيير الاسم' }}</button>
  </form>
  @endforeach
 </div>
</div>
@elseif($tab==='groups')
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
 <form method="post" action="{{ route('homework.students.access.issue',[$group->id,$student->id]) }}">@csrf
<button class="sm" title="{{ $en?'Secure one-time login to homework':'رابط دخول مباشر آمن للواجبات' }}">{{ $en?'Personal login link':'رابط دخول مباشر' }}</button></form>
<form method="post" action="{{ route('homework.students.access.revoke',[$group->id,$student->id]) }}">@csrf
<button class="secondary sm" title="{{ $en?'Cancel all unused links':'إلغاء كل الروابط غير المستخدمة' }}">{{ $en?'Revoke links':'إلغاء الروابط' }}</button></form>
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
  <label>{{ $en?'Subject for imported questions':'المادة الخاصة بالأسئلة المستوردة' }}</label>
  <select name="subject_id" required>
  @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
  </select>
  <label for="teacher-question-excel">{{ $en?'Choose completed Excel file':'اختر ملف Excel بعد تعبئته' }}</label>
  <input id="teacher-question-excel" type="file" name="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
  @error('file')<p class="muted" role="alert" style="color:#b91c1c">{{ $message }}</p>@enderror
  <p><button>{{ $en?'Preview questions — do not save yet':'معاينة الأسئلة قبل الحفظ' }}</button></p>
 </form>
 <p class="muted">{{ $en?'The Excel sample now supports MCQ, True/False, Matching (left_1–left_8 paired with right_1–right_8), and Ordering (sentence_1–sentence_8 in correct order). Matching/order leave options and correct_option blank. Old 12-column Excel files remain valid for MCQ/TrueFalse. Examples are never imported.':'النموذج الجديد يدعم الاختيار من متعدد، صح/خطأ، وصل العمودين (left_1 إلى left_8 مع right_1 إلى right_8)، وترتيب ٨ جمل (sentence_1 إلى sentence_8 بالترتيب الصحيح). اترك أعمدة الاختيارات والإجابة الرقمية فارغة للوَصل والترتيب. ملفات Excel القديمة تظل مدعومة للاختيار والصح/خطأ، والأمثلة لا تُستورد.' }}</p>
</div>
<div class="card" id="bulk-question-subjects">
 <h2>🗂️ {{ $en?'Bulk assign questions to a subject':'تعديل مادة الأسئلة بالتاجات أو التصنيفات' }}</h2>
 <p class="muted">{{ $en?'Move all matching questions in your bank to another subject, based on one or more categories or tags. If both are chosen, any matching category OR tag is included. Preview the exact number before confirming.':'انقل جميع أسئلة بنكك المطابقة إلى مادة أخرى عن طريق اختيار تصنيف أو أكثر أو تاج أو أكثر. إذا اخترت الاثنين، ستشمل العملية الأسئلة المطابقة لأي تصنيف أو لأي تاج. ستظهر معاينة بالعدد والتفاصيل قبل تأكيد النقل.' }}</p>
 <form method="post" action="{{ route('homework.questions.bulk.subjects.preview') }}">
  @csrf
  <div class="grid">
   <div>
    <label for="bulk-source-subject">{{ $en?'Current subject (optional)':'المادة الحالية (اختياري)' }}</label>
    <select id="bulk-source-subject" name="source_subject_id">
     <option value="">{{ $en?'All my subjects':'كل موادي' }}</option>
     @foreach($subjects as $s)
     <option value="{{ $s->id }}" {{ (string)old('source_subject_id')===(string)$s->id?'selected':'' }}>{{ $s->name }}</option>
     @endforeach
    </select>
    <small class="muted">{{ $en?'Limit the selection to one existing subject, or include all subjects.':'اختر مادة حالية لتحديد الأسئلة بداخلها فقط، أو اتركها «كل موادي».' }}</small>
   </div>
   <div>
    <label for="bulk-target-subject">{{ $en?'Move matching questions to subject':'انقل الأسئلة المطابقة إلى المادة' }}</label>
    <select id="bulk-target-subject" name="target_subject_id" required>
     <option value="" disabled {{ !old('target_subject_id')?'selected':'' }}>{{ $en?'Choose destination subject':'اختر المادة المستهدفة' }}</option>
     @foreach($subjects as $s)
     <option value="{{ $s->id }}" {{ (string)old('target_subject_id')===(string)$s->id?'selected':'' }}>{{ $s->name }}</option>
     @endforeach
    </select>
   </div>
  </div>
  <div class="grid" style="margin-top:12px">
   <div>
    <h3>{{ $en?'Categories':'التصنيفات' }}</h3>
    <div style="max-height:240px;overflow:auto;border:1px solid var(--line);border-radius:12px;padding:9px">
     @forelse($categoryCounts as $entry)
     <label class="option" style="margin:5px 0">
      <input type="checkbox" name="selected_categories[]" class="small-checkbox"
       value="{{ $entry->category }}" {{ in_array($entry->category,old('selected_categories',[]),true)?'checked':'' }}>
      <span>{{ $entry->category }} <small class="muted">({{ $entry->total }})</small></span>
     </label>
     @empty<p class="muted">{{ $en?'No categories yet.':'لا توجد تصنيفات.' }}</p>
     @endforelse
    </div>
   </div>
   <div>
    <h3>{{ $en?'Tags':'التاجات' }}</h3>
    <div style="max-height:240px;overflow:auto;border:1px solid var(--line);border-radius:12px;padding:9px">
     @forelse($tagCounts as $tagName=>$total)
     <label class="option" style="margin:5px 0">
      <input type="checkbox" name="selected_tags[]" class="small-checkbox"
       value="{{ $tagName }}" {{ in_array($tagName,old('selected_tags',[]),true)?'checked':'' }}>
      <span>{{ $tagName }} <small class="muted">({{ $total }})</small></span>
     </label>
     @empty<p class="muted">{{ $en?'No tags yet.':'لا توجد تاجات.' }}</p>
     @endforelse
    </div>
   </div>
  </div>
  @error('selected_categories')<p role="alert" style="color:#b91c1c">{{ $message }}</p>@enderror
  @error('target_subject_id')<p role="alert" style="color:#b91c1c">{{ $message }}</p>@enderror
  <p class="muted">{{ $en?'Only the question bank subject changes; existing published/draft assignments and all attempt results remain unchanged.':'التغيير على تبعية الأسئلة في البنك فقط، ولا يعدّل الواجبات السابقة أو المسودات الموجودة أو درجات ومحاولات الطلاب.' }}</p>
  <p><button type="submit">{{ $en?'Preview matching questions':'معاينة الأسئلة قبل النقل' }}</button></p>
 </form>

<div class="grid">
<div class="card"><h2>{{ $en?'Add question':'إضافة سؤال' }}</h2>
<form method="post" action="{{ route('homework.questions.create') }}" id="questionForm">@csrf
<label>{{ $en?'Subject':'المادة' }}</label>
<select name="subject_id" required>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
<label>{{ $en?'Category':'التصنيف' }}</label><input name="category" required maxlength="120" placeholder="Science / Chemistry">
<label>{{ $en?'Tags (comma separated)':'الوسوم / التاجات (مفصولة بفواصل)' }}</label>
<input name="tags" maxlength="300" placeholder="Grade 7, Unit 2, Easy">
<label>{{ $en?'Question type':'نوع السؤال' }}</label>
<select name="type" id="qtype">
<option value="mcq">{{ $en?'Multiple choice':'اختيار من متعدد' }}</option>
<option value="true_false">{{ $en?'True / False':'صح أو خطأ' }}</option>
<option value="matching">{{ $en?'Match two columns':'وصل عمودين' }}</option>
<option value="ordering">{{ $en?'Put sentences in order':'رتب الجمل' }}</option>
</select>
<label>{{ $en?'Question / instruction':'نص السؤال أو التعليمات' }}</label>
<textarea name="body" required maxlength="2000" placeholder="{{ $en?'Match each word with its meaning / Put these sentences in the correct order':'وصل كل كلمة بمعناها / رتب الجمل ترتيبًا صحيحًا' }}"></textarea>
<div id="question-options-normal">
 <label>{{ $en?'Choices — mark the correct answer':'الاختيارات — حدد الإجابة الصحيحة' }}</label>
 @for($i=0;$i<6;$i++)
 <div class="row" id="opt_{{ $i }}" style="margin:6px 0">
  <input type="radio" name="correct_index" value="{{ $i }}" class="small-checkbox" {{ $i===0?'checked':'' }}>
  <input name="options[]" maxlength="400" class="grow" placeholder="{{ $en?'Option ':'الاختيار ' }}{{ $i+1 }}" {{ $i<2?'required':'' }}>
 </div>
 @endfor
</div>
<div id="question-options-matching" hidden>
 <h3>{{ $en?'Matching — write correct pairs on each row':'وصل العمودين — اكتب الزوج الصحيح في كل صف' }}</h3>
 <p class="muted">{{ $en?'Fill 2–8 correct left/right pairs. Students see the right column shuffled automatically.':'اكتب من زوجين إلى ٨ أزواج صحيحة. العمود التاني هيتلخبط تلقائيًا عند عرض السؤال للطالب.' }}</p>
 <div class="wide"><table>
 <tr><th>{{ $en?'Column A (first)':'العمود الأول' }}</th><th>{{ $en?'Column B (matching answer)':'العمود الثاني (الإجابة الصحيحة)' }}</th></tr>
 @for($i=0;$i<8;$i++)
 <tr><td><input name="left_items[]" maxlength="400" placeholder="{{ $en?'First column ':'العمود الأول ' }}{{ $i+1 }}"></td>
 <td><input name="right_items[]" maxlength="400" placeholder="{{ $en?'Matching answer ':'الإجابة المقابلة ' }}{{ $i+1 }}"></td></tr>
 @endfor
 </table></div>
</div>
<div id="question-options-ordering" hidden>
 <h3>{{ $en?'Ordering — write the sentences in CORRECT order':'ترتيب — اكتب الجمل بالترتيب الصحيح' }}</h3>
 <p class="muted">{{ $en?'Fill 2–8 sentences in the correct order. Students see them shuffled and must reorder them.':'اكتب من جملتين إلى ٨ جمل بالترتيب الصحيح. الطالب هتظهر له الجمل ملخبطة ويعيد ترتيبها.' }}</p>
 @for($i=0;$i<8;$i++)
 <div class="row" style="margin:6px 0"><span>{{ $i+1 }}.</span>
 <input class="grow" name="order_items[]" maxlength="400" placeholder="{{ $en?'Correct sentence ':'الجملة الصحيحة ' }}{{ $i+1 }}"></div>
 @endfor
</div>
<p class="muted">{{ $en?'Matching: earn proportional credit for each correct pair (to two decimals). Ordering: full points only when the entire order is correct.':'الوصل: الطالب بياخد جزء من درجة السؤال على كل زوج صحيح (لحد رقمين عشريين). الترتيب: لازم كل الجمل تكون صحيحة عشان ياخد الدرجة كاملة.' }}</p>
<label>{{ $en?'Points':'الدرجة' }}</label><input type="number" name="points" min="1" max="100" value="1" required>
<p><button>{{ $en?'Save question':'حفظ السؤال' }}</button></p></form>
<script>
(function(){
 const select=document.getElementById('qtype');
 const normal=document.getElementById('question-options-normal');
 const matching=document.getElementById('question-options-matching');
 const ordering=document.getElementById('question-options-ordering');
 function sync(){
  const type=select.value, traditional=type==='mcq'||type==='true_false';
  for(const [el,visible] of [[normal,traditional],[matching,type==='matching'],[ordering,type==='ordering']]){
   el.hidden=!visible;
   el.querySelectorAll('input').forEach(input=>input.disabled=!visible);
  }
  for(let i=2;i<6;i++){
   const row=document.getElementById('opt_'+i);
   row.hidden=type==='true_false';
   row.querySelectorAll('input').forEach(input=>input.disabled=!traditional||type==='true_false');
  }
  const first=normal.querySelectorAll('input[name="options[]"]');
  if(type==='true_false' && first.length>1){first[0].value='True';first[1].value='False';}
 }
 select.addEventListener('change',sync);sync();
})();
</script></div>
<div class="card"><h2>{{ $en?'Advanced question-bank search':'البحث المتقدم في بنك الأسئلة' }}</h2>
<p class="muted">{{ $en?'Search across your entire bank, not just the latest 250 questions. Results are paginated (20 per page).':'ابحث في كل بنك أسئلتك مهما كان كبيرًا، مش بس آخر ٢٥٠ سؤال. النتائج مقسمة صفحات (٢٠ سؤال في الصفحة).' }}</p>
<form method="get" role="search"><input type="hidden" name="view" value="questions">
@foreach(request()->only(['subject_id','category','tag','type','min_points','max_points','sort']) as $field=>$value)<input type="hidden" name="{{ $field }}" value="{{ $value }}">@endforeach
<label>{{ $en?'Question text or question ID':'نص السؤال أو رقم السؤال (ID)' }}</label>
<input type="search" name="search" value="{{ $search }}" maxlength="160" placeholder="{{ $en?'Search words or e.g. 123':'اكتب كلمة أو رقم السؤال مثل 123' }}"><button>{{ $en?'Search':'بحث' }}</button></form>
<form method="get"><input type="hidden" name="view" value="questions"><input type="hidden" name="search" value="{{ $search }}">
<label>{{ $en?'Subject':'المادة' }}</label>
<select name="subject_id"><option value="">{{ $en?'All subjects':'كل المواد' }}</option>
@foreach($subjects as $s)<option value="{{ $s->id }}" {{ $subjectFilter===(string)$s->id?'selected':'' }}>{{ $s->name }}</option>@endforeach
</select>
<label>{{ $en?'Category':'التصنيف' }}</label>
<select name="category"><option value="">{{ $en?'All categories':'كل التصنيفات' }}</option>
@foreach($categoryCounts as $entry)
<option value="{{ $entry->category }}" {{ $category===$entry->category?'selected':'' }}>{{ $entry->category }} ({{ $entry->total }})</option>
@endforeach</select>
<label>{{ $en?'Tag':'التاج' }}</label>
<select name="tag"><option value="">{{ $en?'All tags':'كل التاجات' }}</option>
@foreach($tagCounts as $tagName=>$tagTotal)
<option value="{{ $tagName }}" {{ $tag===$tagName?'selected':'' }}>{{ $tagName }} ({{ $tagTotal }})</option>
@endforeach</select>
<label>{{ $en?'Question type':'نوع السؤال' }}</label>
<select name="type">
<option value="">{{ $en?'All types':'كل الأنواع' }}</option>
<option value="mcq" {{ $questionType==='mcq'?'selected':'' }}>{{ $en?'Multiple choice':'اختيار من متعدد' }}</option>
<option value="true_false" {{ $questionType==='true_false'?'selected':'' }}>{{ $en?'True/False':'صح أو خطأ' }}</option>
<option value="matching" {{ $questionType==='matching'?'selected':'' }}>{{ $en?'Match two columns':'وصل عمودين' }}</option>
<option value="ordering" {{ $questionType==='ordering'?'selected':'' }}>{{ $en?'Order sentences':'رتب الجمل' }}</option>
</select>
<div class="row">
 <div class="grow"><label>{{ $en?'Minimum points':'أقل درجة' }}</label><select name="min_points"><option value="">{{ $en?'Any':'الكل' }}</option>@for($point=1;$point<=100;$point++)<option value="{{ $point }}" @selected((string)$minPoints===(string)$point)>{{ $point }}</option>@endfor</select></div>
 <div class="grow"><label>{{ $en?'Maximum points':'أعلى درجة' }}</label><select name="max_points"><option value="">{{ $en?'Any':'الكل' }}</option>@for($point=1;$point<=100;$point++)<option value="{{ $point }}" @selected((string)$maxPoints===(string)$point)>{{ $point }}</option>@endfor</select></div>
</div>
<label>{{ $en?'Sort results':'ترتيب النتائج' }}</label>
<select name="sort">
@foreach(['newest'=>($en?'Newest':'الأحدث'),'oldest'=>($en?'Oldest':'الأقدم'),'category'=>($en?'Category':'التصنيف'),'points_high'=>($en?'Highest points':'الأعلى درجة'),'points_low'=>($en?'Lowest points':'الأقل درجة')] as $value=>$text)
<option value="{{ $value }}" {{ $sort===$value?'selected':'' }}>{{ $text }}</option>
@endforeach
</select>
<p class="row"><button>{{ $en?'Apply filters':'تطبيق الفلاتر' }}</button>
<a class="btn secondary" href="{{ route('homework.teacher.dashboard',['view'=>'questions']) }}">{{ $en?'Clear filters':'مسح الفلاتر' }}</a></p></form>
<p class="muted">{{ $filtered->total() }} {{ $en?'matching questions out of':'سؤال مطابق من أصل' }} {{ $questionCount }}</p></div>
</div>
<div class="card"><h2>{{ $en?'Questions':'الأسئلة' }}</h2><div class="wide"><table>
<tr><th>{{ $en?'Question':'السؤال' }}</th><th>{{ $en?'Subject':'المادة' }}</th><th>{{ $en?'Category / Tags':'التصنيف والتاجات' }}</th><th>{{ $en?'Type':'النوع' }}</th><th></th></tr>
@forelse($filtered as $q)<tr><td>{{ $q->body }}</td><td>{{ $subjects->firstWhere('id',$q->subject_id)?->name??'General' }}</td>
<td>{{ $q->category }}<br>@foreach(json_decode($q->tags,true)??[] as $tagName)<span class="tag">{{ $tagName }}</span> @endforeach</td>
<td>{{ $q->type }} ({{ $q->points }})</td><td><a class="btn sm secondary" href="{{ route('homework.questions.edit',$q->id) }}">{{ $en?'Edit':'تعديل' }}</a> <form style="display:inline-block" method="post" action="{{ route('homework.questions.delete',$q->id) }}" onsubmit="return confirm(@json($en?'Delete bank question? Published homework stays unchanged.':'حذف السؤال من البنك؟ الواجبات المنشورة لن تتغير.'))">@csrf @method('DELETE')<button class="danger sm">{{ $en?'Delete':'حذف' }}</button></form></td></tr>
@empty<tr><td colspan="5">{{ $en?'No matching questions':'لا توجد أسئلة مطابقة' }}</td></tr>@endforelse</table></div>
@if($filtered->hasPages())
 <nav aria-label="{{ $en?'Question-bank pages':'صفحات بنك الأسئلة' }}" class="row" style="justify-content:center;margin:14px 0">
 @if($filtered->previousPageUrl())<a class="btn secondary sm" href="{{ $filtered->previousPageUrl() }}">{{ $en?'Previous':'السابق' }}</a>@endif
 <span class="muted">{{ $en?'Page':'صفحة' }} {{ $filtered->currentPage() }} / {{ $filtered->lastPage() }}</span>
 @if($filtered->nextPageUrl())<a class="btn secondary sm" href="{{ $filtered->nextPageUrl() }}">{{ $en?'Next':'التالي' }}</a>@endif
 </nav>
@endif
</div>
@elseif($tab==='homework')
@php $preferredSubject=$subjects->first(fn($item)=>(int)($subjectQuestionCounts[$item->id]??0)>0)??$subjects->first(); $selectedSubject=(int)old('subject_id',$preferredSubject?->id); @endphp
<div class="card"><h2>{{ $en?'Create homework or quiz draft':'إنشاء واجب أو اختبار' }}</h2>
<form method="post" action="{{ route('homework.assignments.create') }}">@csrf
<div class="grid">
<div><label>{{ $en?'Subject':'المادة' }}</label><select name="subject_id" id="homework-subject-select" required>
@foreach($subjects as $s)<option value="{{ $s->id }}" {{ $selectedSubject===(int)$s->id?'selected':'' }}>{{ $s->name }} ({{ $subjectQuestionCounts[$s->id]??0 }} {{ $en?'questions':'سؤال' }})</option>@endforeach
</select><small id="homework-subject-available" class="muted" role="status"></small></div>
<div><label>{{ $en?'Type':'النوع' }}</label><select name="kind">
<option value="homework" {{ old('kind')==='homework'?'selected':'' }}>{{ $en?'Homework':'واجب' }}</option>
<option value="quiz" {{ old('kind')==='quiz'?'selected':'' }}>{{ $en?'Quiz':'اختبار' }}</option>
</select></div>
<div><label>{{ $en?'Homework title':'عنوان الواجب' }}</label><input name="title" maxlength="160" required placeholder="Unit 2 Homework"></div>
<div><label>{{ $en?'Group':'المجموعة' }}</label><select name="group_id" required>@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></div>
<div><label>{{ $en?'Due date (optional)':'موعد التسليم (اختياري)' }}</label><input type="datetime-local" name="due_at" value="{{ old('due_at') }}"></div>
<div><label for="homework-question-count">{{ $en?'Number of questions (optional)':'عدد أسئلة الاختبار (اختياري)' }}</label>
<input id="homework-question-count" type="number" name="question_count" min="1" max="2000" value="{{ old('question_count') }}" placeholder="{{ $en?'e.g. 20':'مثلاً 20' }}">
<small class="muted">{{ $en?'Enter a count to randomly select distinct questions from the subject and optional categories/tags. Leave blank to use all selected questions. Quiz maximum: 2000; homework maximum: 50.':'اكتب عدد الأسئلة ليختار النظام عشوائياً أسئلة مختلفة من المادة والتصنيفات/التاجات لو اخترتها. اتركه فارغاً لإضافة كل الأسئلة المختارة. أقصى عدد للاختبار ٢٠٠٠ وللواجب ٥٠.' }}</small>
@error('question_count')<small role="alert" style="color:#b91c1c">{{ $message }}</small>@enderror
</div>
</div>
<label class="option" style="margin-top:12px">
 <input type="checkbox" name="allow_retakes" value="1" class="small-checkbox" {{ old('allow_retakes')?'checked':'' }}>
 <span><strong>{{ $en?'Allow students to submit multiple attempts':'السماح للطالب بتسليم الواجب أكثر من مرة' }}</strong>
 <small class="muted" style="display:block">{{ $en?'Keep every attempt and grade; students see latest and best scores.':'كل محاولة ودرجتها محفوظة، والطالب يشوف آخر وأفضل درجة.' }}</small></span>
</label>
<h3 style="margin-top:18px">{{ $en?'Choose questions from your bank':'اختيار الأسئلة من بنكك' }}</h3>
<p class="muted">{{ $en?'Only questions belonging to the selected subject can be used. A mismatched question will be rejected by the server.':'يمكن استخدام أسئلة المادة المحددة فقط؛ النظام يمنع تلقائيًا اختيار سؤال من مادة أخرى.' }}</p>
<p class="muted">{{ $en?'Choose categories/tags, individual questions, or just enter the desired number. Only questions in the chosen subject are eligible.':'اختر تصنيفات أو تاجات أو أسئلة فردية، أو اكتب العدد المطلوب مباشرة. النظام يختار من أسئلة المادة المحددة فقط.' }}</p>
<div class="grid" id="homework-bulk-picker">
 <div class="card">
  <h3>{{ $en?'Select all by category':'إضافة كل أسئلة التصنيف (Category)' }}</h3>
  <p class="muted">{{ $en?'Mark one or more categories to add every question in them.':'علّم على تصنيف أو أكثر لإضافة كل أسئلته بضغطة.' }}</p>
  <div style="max-height:210px;overflow:auto">
   @forelse($categoryCounts as $entry)
   <label class="option homework-category-option"><input type="checkbox" class="small-checkbox" name="selected_categories[]" value="{{ $entry->category }}" {{ in_array($entry->category,old('selected_categories',[]),true)?'checked':'' }}>
    <span>{{ $entry->category }} <small class="muted homework-category-count"></small></span>
   </label>
   @empty<p class="muted">{{ $en?'No categories yet.':'مفيش تصنيفات لسه.' }}</p>
   @endforelse
  </div>
 </div>
 <div class="card">
  <h3>{{ $en?'Select all by tag':'إضافة كل أسئلة التاج (Tag)' }}</h3>
  <p class="muted">{{ $en?'Mark one or more tags to add all tagged questions.':'علّم على تاج أو أكثر لإضافة كل الأسئلة المرتبطة بيه.' }}</p>
  <div style="max-height:210px;overflow:auto">
   @forelse($tagCounts as $tagName=>$total)
   <label class="option homework-tag-option"><input type="checkbox" class="small-checkbox" name="selected_tags[]" value="{{ $tagName }}" {{ in_array($tagName,old('selected_tags',[]),true)?'checked':'' }}>
    <span>{{ $tagName }} <small class="muted homework-tag-count"></small></span>
   </label>
   @empty<p class="muted">{{ $en?'No tags yet.':'مفيش تاجات لسه.' }}</p>
   @endforelse
  </div>
 </div>
</div>
<details style="margin-top:15px" {{ old('question_ids')||old('exclude_question_ids')?'open':'' }}>
 <summary style="cursor:pointer;font-weight:600">{{ $en?'Individual questions — add or exclude particular items':'أسئلة فردية — إضافة أو استبعاد أسئلة معينة (اختياري)' }}</summary>
 <p class="muted">{{ $en?'Use Add for extra individual questions. Use Exclude to remove any item, even if its category/tag is selected above. The list shows the latest 250 questions; whole category/tag selection still searches your entire bank.':'لو عايز تزود سؤال بعينه استخدم «إضافة»، ولو عايز تشيل سؤال من التصنيف أو التاج اختار «استبعاد». القائمة تعرض آخر ٢٥٠ سؤال، لكن الاختيار الجماعي يشمل بنكك كله.' }}</p>
 <div style="max-height:340px;overflow:auto">
 @forelse($questions as $q)
 <div class="option homework-bank-question" data-subject-id="{{ $q->subject_id??$subjects->firstWhere('name','General')?->id }}" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
  <label style="display:flex;align-items:center;gap:5px;flex-shrink:0"><input type="checkbox" name="question_ids[]" value="{{ $q->id }}" class="small-checkbox" {{ in_array($q->id,old('question_ids',[]))?'checked':'' }}> {{ $en?'Add':'إضافة' }}</label>
  <label style="display:flex;align-items:center;gap:5px;flex-shrink:0"><input type="checkbox" name="exclude_question_ids[]" value="{{ $q->id }}" class="small-checkbox" {{ in_array($q->id,old('exclude_question_ids',[]))?'checked':'' }}> {{ $en?'Exclude':'استبعاد' }}</label>
  <span class="grow">{{ $q->body }} <small class="muted">— {{ $q->category }} ({{ $q->points }})</small></span>
 </div>
 @empty<p>{{ $en?'Add questions in the question bank first.':'أضف أسئلة إلى بنك الأسئلة أولاً.' }}</p>@endforelse
 </div>
</details>
<script>
(() => {
 const subject=document.getElementById('homework-subject-select');
 if(!subject)return;
 const categories=@json($categorySubjectCounts),tags=@json($tagSubjectCounts),totals=@json($subjectQuestionCounts);
 const countText=@json($en?'questions available in this subject':'سؤال متاح في المادة');
 const unit=@json($en?'questions':'سؤال');
 function filter(selector,counts,countSelector){
  document.querySelectorAll(selector).forEach(el=>{
   const input=el.querySelector('input'),qty=Number((counts[input.value]||{})[subject.value]||0);
   el.hidden=qty===0;el.style.display=qty===0?'none':'flex';input.disabled=qty===0;
   if(qty===0)input.checked=false;
   el.querySelector(countSelector).textContent='('+qty+' '+unit+')';
  });
 }
 function refresh(){
  document.getElementById('homework-subject-available').textContent=Number(totals[subject.value]||0)+' '+countText;
  filter('.homework-category-option',categories,'.homework-category-count');
  filter('.homework-tag-option',tags,'.homework-tag-count');
  document.querySelectorAll('.homework-bank-question').forEach(el=>{
   const enabled=el.dataset.subjectId===subject.value;
   el.hidden=!enabled;el.style.display=enabled?'flex':'none';
   el.querySelectorAll('input').forEach(input=>{input.disabled=!enabled;if(!enabled)input.checked=false;});
  });
 }
 subject.addEventListener('change',refresh);refresh();
})();
</script>
<p class="muted">{{ $en?'All selected questions are copied into the homework draft with their answer keys and scores. Existing published homework remains unchanged.':'الأسئلة المختارة تتنسخ لمسودة الواجب بالإجابات والدرجات. الواجبات المنشورة مش هتتغير.' }}</p>
@error('question_ids')<p role="alert" style="color:#b91c1c">{{ $message }}</p>@enderror
<p><button>{{ $en?'Save homework draft with selected questions':'حفظ مسودة الواجب بالأسئلة المختارة' }}</button></p>
</form></div>
<div class="card"><h2>{{ $en?'Homework list':'قائمة الواجبات' }}</h2>
<div class="wide"><table><tr><th>{{ $en?'Title':'العنوان' }}</th><th>{{ $en?'Group':'المجموعة' }}</th><th>{{ $en?'Questions':'الأسئلة' }}</th><th>{{ $en?'Status / Share':'الحالة / المشاركة' }}</th></tr>
@forelse($assignments as $a)
<tr><td>{{ $a->title }}<br><small class="muted">{{ $subjects->firstWhere('id',$a->subject_id)?->name??'General' }} · {{ $a->kind??'homework' }}</small></td><td>{{ $groups->firstWhere('id',$a->group_id)?->name }}</td>
<td>{{ $items->where('assignment_id',$a->id)->count() }}<br><small class="muted">{{ $a->allow_retakes?($en?'Retries allowed':'إعادة التسليم متاحة'):($en?'One attempt':'محاولة واحدة') }}</small></td><td><div class="mini">
<a class="btn sm secondary" href="{{ route('homework.assignments.edit',$a->id) }}">{{ $en?'Edit':'تعديل' }}</a>
@if(!$a->published_at)
<form method="post" action="{{ route('homework.assignments.publish',$a->id) }}">@csrf<button class="sm">{{ $en?'Publish':'نشر' }}</button></form>
@else
<span class="tag">{{ $en?'Published':'منشور' }}</span>
@php $groupStudentCount=$students->where('group_id',$a->group_id)->count();
$submittedCount=$submissions->where('assignment_id',$a->id)->count();
$pendingCount=max(0,$groupStudentCount-$submittedCount); @endphp
@if($pendingCount>0)
<form method="post" action="{{ route('homework.assignments.remind',$a->id) }}"
 onsubmit="return confirm(@json($en?'Remind '.$pendingCount.' students who have not submitted yet?':'إرسال تذكير إلى '.$pendingCount.' طالب لم يسلّموا الواجب؟'))">
@csrf<button class="sm secondary" title="{{ $en?'Notify only students who have not submitted. One reminder per student per 24 hours.':'تذكير الطلاب الذين لم يسلّموا فقط، مرة كل ٢٤ ساعة لكل طالب.' }}">
🔔 {{ $en?'Remind pending ('.$pendingCount.')':'تذكير غير المسلّمين ('.$pendingCount.')' }}
</button></form>
@endif
@php $shareMsg=($en?'New School PDF homework: ':'واجب جديد في School PDF: ').$a->title."\n".route('homework.student.login', ['assignment'=>$a->id]); @endphp
<a class="btn sm secondary" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text={{ rawurlencode($shareMsg) }}">{{ $en?'Share via WhatsApp':'مشاركة واتساب' }}</a>
@endif
<form method="post" action="{{ route('homework.assignments.delete',$a->id) }}" onsubmit="return confirm(@json($en?'Delete homework and all submissions?':'حذف الواجب وكل الإجابات؟'))">@csrf @method('DELETE')<button class="sm danger">{{ $en?'Delete':'حذف' }}</button></form>
</div></td></tr>
@empty<tr><td colspan="4">{{ $en?'No homework yet':'لا توجد واجبات' }}</td></tr>@endforelse</table></div></div>
@elseif($tab==='results')
<div class="card">
<h2>{{ $en?'Filter student and group results':'فلترة نتائج الطلاب والمجموعات' }}</h2>
<form method="get" action="{{ route('homework.teacher.dashboard') }}" class="grid">
<input type="hidden" name="view" value="results">
<div><label for="result-group">{{ $en?'Group':'المجموعة' }}</label><select id="result-group" name="result_group_id">
<option value="">{{ $en?'All groups':'كل المجموعات' }}</option>
@foreach($groups as $g)<option value="{{ $g->id }}" {{ $resultGroupId===(int)$g->id?'selected':'' }}>{{ $g->name }}</option>@endforeach
</select></div>
<div><label for="result-student">{{ $en?'Student':'الطالب' }}</label><select id="result-student" name="result_student_id">
<option value="">{{ $en?'All students':'كل الطلاب' }}</option>
@foreach($students as $st)<option value="{{ $st->id }}" data-group="{{ $st->group_id }}" {{ $resultStudentId===(int)$st->id?'selected':'' }}>{{ $st->name }} — {{ $groups->firstWhere('id',$st->group_id)?->name }}</option>@endforeach
</select></div>
<div><label for="result-assignment">{{ $en?'Homework / quiz':'الواجب / الاختبار' }}</label><select id="result-assignment" name="result_assignment_id">
<option value="">{{ $en?'All homework and quizzes':'كل الواجبات والاختبارات' }}</option>
@foreach($assignments->whereNotNull('published_at') as $a)<option value="{{ $a->id }}" data-group="{{ $a->group_id }}" {{ $resultAssignmentId===(int)$a->id?'selected':'' }}>{{ $a->title }}</option>@endforeach
</select></div>
<div class="row" style="align-self:end">
<button>{{ $en?'Show results':'عرض النتائج' }}</button>
<a class="btn secondary" href="{{ route('homework.teacher.dashboard',['view'=>'results']) }}">{{ $en?'Reset':'مسح الفلاتر' }}</a>
</div>
</form>
<p style="margin-top:14px"><a class="btn" href="{{ route('homework.teacher.results.export',['result_group_id'=>$resultGroupId?:null,'result_student_id'=>$resultStudentId?:null,'result_assignment_id'=>$resultAssignmentId?:null]) }}">{{ $en?'Download selected results (Excel CSV)':'تحميل النتائج المحددة (Excel CSV)' }}</a></p>
<p class="muted">{{ $en?'Includes submitted and pending students, latest score, best score, and attempt count.':'تشمل الطلاب الذين سلّموا والذين لم يسلّموا، مع آخر درجة وأفضل درجة وعدد المحاولات.' }}</p>
</div>
<script>
(() => {
 const group=document.getElementById('result-group'),student=document.getElementById('result-student'),assignment=document.getElementById('result-assignment');
 if(!group||!student||!assignment)return;
 function sync(){
  for(const control of [student,assignment]){
   for(const option of control.options){
    if(!option.value)continue;
    const available=!group.value||option.dataset.group===group.value;
    option.hidden=!available;option.disabled=!available;
    if(!available&&option.selected)control.value='';
   }
  }
 }
 group.addEventListener('change',sync);sync();
})();
</script>
@forelse($resultAssignments as $a)
@php $listedStudents=$resultStudents->where('group_id',$a->group_id); @endphp
@if($listedStudents->isNotEmpty())
<div class="card"><h2>{{ $a->title }} — {{ $groups->firstWhere('id',$a->group_id)?->name }}</h2>
<div class="stats"><div class="stat"><strong>{{ $listedStudents->count() }}</strong>{{ $en?'Students':'طلاب' }}</div>
<div class="stat"><strong>{{ $submissions->where('assignment_id',$a->id)->whereIn('student_id',$listedStudents->pluck('id'))->count() }}</strong>{{ $en?'Submitted':'سلّموا' }}</div></div>
<div class="wide"><table><tr><th>{{ $en?'Student':'الطالب' }}</th><th>{{ $en?'Status':'الحالة' }}</th><th>{{ $en?'Score':'الدرجة' }}</th></tr>
@foreach($listedStudents as $st)
@php $sub=$submissions->where('assignment_id',$a->id)->firstWhere('student_id',$st->id); $attempt=$attemptSummary->get($a->id.':'.$st->id); @endphp
<tr><td>{{ $st->name }}</td><td>{{ $sub?($en?'Submitted':'تم التسليم'):($en?'Pending':'لم يسلّم') }}</td>
<td>{{ $sub?$sub->score.' / '.$sub->total:'—' }}
@if($attempt)<br><small class="muted">{{ $en?'Attempts':'المحاولات' }}: {{ $attempt->attempts_count }} · {{ $en?'Best':'أفضل' }}: {{ $attempt->best_score }}</small>@endif
</td></tr>
@endforeach</table></div></div>
@endif
@empty
<div class="card"><p class="muted">{{ $en?'No published homework or quizzes match these filters.':'لا توجد واجبات أو اختبارات منشورة مطابقة للفلاتر.' }}</p></div>
@endforelse
@endif
</x-homework-layout>
