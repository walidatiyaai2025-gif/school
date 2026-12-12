<x-shell title="School PDF — Teachers & Homework / المدرسون والواجبات">
@php
  $en=$lang==='en';
  $tr=fn(string $ar,string $english)=>$en?$english:$ar;
@endphp
<section dir="{{ $en?'ltr':'rtl' }}" class="oversight">
<style>
.oversight{--h-blue:#075DEB;--h-navy:#102448;--h-aqua:#00C9ED;--h-line:#D8E3F2}
.oversight .hw-title{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:17px}
.oversight .hw-title h1{margin:0;font-size:26px;color:var(--h-navy)}
.oversight .hw-title p{margin:5px 0;color:#51617D}
.oversight .hw-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:20px}
.oversight .hw-kpi{background:#fff;border:1px solid var(--h-line);border-radius:16px;padding:16px}
.oversight .hw-kpi strong{font-size:29px;color:var(--h-blue);display:block}
.oversight .hw-actions{display:flex;gap:9px;align-items:center;flex-wrap:wrap}
.oversight .hw-actions form{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.oversight .hw-actions input{width:min(350px,75vw)}
.oversight .hw-rows{overflow-x:auto}
.oversight table{min-width:650px}
.oversight td,.oversight th{text-align:start}
.oversight .hw-status{border-radius:100px;padding:3px 9px;font-size:12px;background:#E7F1FF;color:#075DEB}
.oversight .hw-status.off{background:#F2F4F7;color:#667085}
.oversight .hw-pill{display:inline-block;border-radius:10px;background:#F0F7FF;padding:4px 9px;margin:3px;color:#075DEB;font-size:12px}
.oversight .hw-meta{color:#51617D;font-size:13px}
.oversight .hw-pager{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:12px 0}
.oversight .hw-pager .btn{padding:7px 12px;font-size:13px}
.oversight a.btn{color:#fff}
.oversight .hw-blank{background:#F5F8FE;padding:16px;border-radius:12px}
.oversight .hw-question{padding:13px 0;border-bottom:1px solid var(--h-line)}
.oversight .hw-question:last-child{border:0}
.oversight .hw-note{border-inline-start:4px solid var(--h-aqua);background:#EAF8FF;padding:12px 15px;border-radius:10px;margin-bottom:16px;color:var(--h-navy)}
@media(max-width:680px){.oversight .hw-title h1{font-size:22px}.oversight .hw-actions input{width:100%}}
</style>

<div class="hw-title">
  <div>
    <h1>👩‍🏫 {{ $tr('المدرسون والواجبات','Teachers & Homework') }}</h1>
    <p>{{ $tr('لوحة متابعة عامة للـSuper Admin فقط','Read-only Super Admin oversight') }}</p>
  </div>
  <div class="hw-actions">
    <a href="{{ route('admin.dashboard') }}" class="btn">{{ $tr('لوحة الإدارة','Dashboard') }}</a>
    <a href="{{ route('admin.homework.index',['lang'=>'ar']) }}" class="btn">العربية</a>
    <a href="{{ route('admin.homework.index',['lang'=>'en']) }}" class="btn">English</a>
  </div>
</div>
<div class="hw-note">{{ $tr('متابعة فقط: لا يمكن للأدمن تسجيل الدخول نيابة عن المدرس أو الطالب، ولا تُعرض كلمات المرور أو مفاتيح الجلسات.','Monitoring only: no teacher/student impersonation, passwords or session tokens are exposed.') }}</div>

@if($screen==='teachers')
<div class="hw-kpis">
  <div class="hw-kpi"><strong>{{ number_format($totals['teachers']) }}</strong>{{ $tr('المدرسون','Teachers') }}</div>
  <div class="hw-kpi"><strong>{{ number_format($totals['groups']) }}</strong>{{ $tr('المجموعات','Groups') }}</div>
  <div class="hw-kpi"><strong>{{ number_format($totals['students']) }}</strong>{{ $tr('الطلاب','Students') }}</div>
  <div class="hw-kpi"><strong>{{ number_format($totals['assignments']) }}</strong>{{ $tr('الواجبات المنشورة','Published homework') }}</div>
  <div class="hw-kpi"><strong>{{ number_format($totals['submissions']) }}</strong>{{ $tr('مرات التسليم','Submissions') }}</div>
</div>
<div class="card">
  <div class="hw-title">
    <h2>{{ $tr('جميع المدرسين','All teachers') }}</h2>
    <form method="get" action="{{ route('admin.homework.index') }}" class="hw-actions">
      <input type="hidden" name="lang" value="{{ $lang }}">
      <input type="search" name="q" value="{{ $search }}" maxlength="120"
        placeholder="{{ $tr('ابحث باسم المدرس أو بريده','Search by name or email') }}"
        aria-label="{{ $tr('بحث المدرسين','Search teachers') }}">
      <button type="submit">{{ $tr('بحث','Search') }}</button>
      @if($search!=='')<a href="{{ route('admin.homework.index',['lang'=>$lang]) }}">{{ $tr('مسح','Clear') }}</a>@endif
    </form>
  </div>
  <div class="hw-rows"><table><thead><tr>
    <th>{{ $tr('المدرس','Teacher') }}</th>
    <th>{{ $tr('الحالة','Status') }}</th>
    <th>{{ $tr('المجموعات','Groups') }}</th>
    <th>{{ $tr('الطلاب','Students') }}</th>
    <th>{{ $tr('الواجبات','Homework') }}</th>
    <th>{{ $tr('التفاصيل','Details') }}</th>
  </tr></thead><tbody>
  @forelse($teachers as $teacher)
  <tr>
    <td><strong>{{ $teacher->name }}</strong><div class="hw-meta">{{ $teacher->email }}</div></td>
    <td><span class="hw-status {{ $teacher->is_active?'':'off' }}">{{ $teacher->is_active?$tr('نشط','Active'):$tr('موقوف','Inactive') }}</span></td>
    <td>{{ number_format($teacher->groups_count) }}</td>
    <td>{{ number_format($teacher->students_count) }}</td>
    <td>{{ number_format($teacher->assignments_count) }}</td>
    <td><a href="{{ route('admin.homework.teacher',['teacher'=>$teacher->id,'lang'=>$lang]) }}">{{ $tr('عرض المجموعات','View groups') }}</a></td>
  </tr>
  @empty
  <tr><td colspan="6">{{ $tr('لا يوجد مدرسون مطابقون للبحث','No teachers match your search') }}</td></tr>
  @endforelse
  </tbody></table></div>
  @if($teachers->hasPages())
  <div class="hw-pager">
    @if(!$teachers->onFirstPage())<a class="btn" href="{{ $teachers->previousPageUrl() }}">{{ $tr('السابق','Previous') }}</a>@endif
    <span class="hw-meta">{{ $tr('صفحة','Page') }} {{ $teachers->currentPage() }} / {{ $teachers->lastPage() }}</span>
    @if($teachers->hasMorePages())<a class="btn" href="{{ $teachers->nextPageUrl() }}">{{ $tr('التالي','Next') }}</a>@endif
  </div>
  @endif
</div>

@elseif($screen==='teacher')
<div class="card">
  <div class="hw-title">
    <div>
      <h2>{{ $teacherRecord->name }}</h2>
      <div class="hw-meta">{{ $teacherRecord->email }} · {{ $teacherRecord->is_active?$tr('نشط','Active'):$tr('موقوف','Inactive') }}</div>
    </div>
    <a href="{{ route('admin.homework.index',['lang'=>$lang]) }}" class="btn">{{ $tr('جميع المدرسين','All teachers') }}</a>
  </div>
  <div class="hw-kpis">
    <div class="hw-kpi"><strong>{{ number_format($groups->total()) }}</strong>{{ $tr('المجموعات','Groups') }}</div>
    <div class="hw-kpi"><strong>{{ number_format($counts['questions']) }}</strong>{{ $tr('أسئلة البنك','Bank questions') }}</div>
    <div class="hw-kpi"><strong>{{ number_format($counts['submissions']) }}</strong>{{ $tr('التسليمات','Submissions') }}</div>
  </div>
  <h2>{{ $tr('مجموعات المدرس','Teacher groups') }}</h2>
  <div class="hw-rows"><table><thead><tr><th>{{ $tr('المجموعة','Group') }}</th><th>{{ $tr('الطلاب','Students') }}</th><th>{{ $tr('الواجبات','Homework') }}</th><th></th></tr></thead><tbody>
  @forelse($groups as $group)
  <tr><td>{{ $group->name }}</td><td>{{ $group->students_count }}</td><td>{{ $group->assignments_count }}</td>
    <td><a href="{{ route('admin.homework.group',['group'=>$group->id,'lang'=>$lang]) }}">{{ $tr('تفاصيل المجموعة','Group details') }}</a></td></tr>
  @empty<tr><td colspan="4">{{ $tr('لم ينشئ المدرس مجموعات بعد','This teacher has no groups yet') }}</td></tr>@endforelse
  </tbody></table></div>
  @if($groups->hasPages())<div class="hw-pager">
    @if(!$groups->onFirstPage())<a class="btn" href="{{ $groups->previousPageUrl() }}">{{ $tr('السابق','Previous') }}</a>@endif
    {{ $groups->currentPage() }} / {{ $groups->lastPage() }}
    @if($groups->hasMorePages())<a class="btn" href="{{ $groups->nextPageUrl() }}">{{ $tr('التالي','Next') }}</a>@endif
  </div>@endif
</div>
<div class="card">
  <h2>{{ $tr('بنك أسئلة المدرس (للمراجعة فقط)','Teacher question bank (read-only)') }}</h2>
  @forelse($questions as $question)
  <div class="hw-question">
    <div><strong>{{ $question->body }}</strong></div>
    <div class="hw-meta">{{ $question->category }} · {{ $question->type }} · {{ $question->points }} {{ $tr('درجة','pts') }}</div>
    @foreach((json_decode($question->tags,true)?:[]) as $tag)<span class="hw-pill">{{ $tag }}</span>@endforeach
  </div>
  @empty<div class="hw-blank">{{ $tr('لا توجد أسئلة في البنك','No questions in the bank') }}</div>@endforelse
  @if($questions->hasPages())<div class="hw-pager">
    @if(!$questions->onFirstPage())<a class="btn" href="{{ $questions->previousPageUrl() }}">{{ $tr('السابق','Previous') }}</a>@endif
    {{ $questions->currentPage() }} / {{ $questions->lastPage() }}
    @if($questions->hasMorePages())<a class="btn" href="{{ $questions->nextPageUrl() }}">{{ $tr('التالي','Next') }}</a>@endif
  </div>@endif
</div>

@elseif($screen==='group')
<div class="card">
  <div class="hw-title">
    <div>
      <h2>{{ $groupRecord->name }}</h2>
      <div class="hw-meta">{{ $tr('المدرس','Teacher') }}: {{ $groupRecord->teacher_name }}</div>
    </div>
    <a class="btn" href="{{ route('admin.homework.teacher',['teacher'=>$groupRecord->teacher_id,'lang'=>$lang]) }}">{{ $tr('العودة للمدرس','Teacher details') }}</a>
  </div>
  <div class="hw-kpis">
    <div class="hw-kpi"><strong>{{ number_format($studentCount) }}</strong>{{ $tr('الطلاب','Students') }}</div>
    <div class="hw-kpi"><strong>{{ number_format($assignments->total()) }}</strong>{{ $tr('الواجبات','Homework') }}</div>
  </div>
  <h2>{{ $tr('واجبات المجموعة','Group homework') }}</h2>
  <div class="hw-rows"><table><thead><tr>
    <th>{{ $tr('الواجب','Homework') }}</th><th>{{ $tr('الحالة','Status') }}</th><th>{{ $tr('موعد التسليم','Due') }}</th>
    <th>{{ $tr('سلّموا','Submitted') }}</th><th></th>
  </tr></thead><tbody>
  @forelse($assignments as $a)
  <tr>
    <td>{{ $a->title }}</td>
    <td><span class="hw-status {{ $a->published_at?'':'off' }}">{{ $a->published_at?$tr('منشور','Published'):$tr('مسودة','Draft') }}</span></td>
    <td>{{ $a->due_at??'—' }}</td>
    <td>{{ $a->submissions_count }} / {{ $studentCount }}</td>
    <td><a href="{{ route('admin.homework.assignment',['assignment'=>$a->id,'lang'=>$lang]) }}">{{ $tr('الدرجات','Grades') }}</a></td>
  </tr>
  @empty<tr><td colspan="5">{{ $tr('لم تُنشأ واجبات بعد','No homework yet') }}</td></tr>@endforelse
  </tbody></table></div>
  @if($assignments->hasPages())<div class="hw-pager">
    @if(!$assignments->onFirstPage())<a class="btn" href="{{ $assignments->previousPageUrl() }}">{{ $tr('السابق','Previous') }}</a>@endif
    {{ $assignments->currentPage() }} / {{ $assignments->lastPage() }}
    @if($assignments->hasMorePages())<a class="btn" href="{{ $assignments->nextPageUrl() }}">{{ $tr('التالي','Next') }}</a>@endif
  </div>@endif
</div>
<div class="card">
  <h2>{{ $tr('طلاب المجموعة','Group students') }}</h2>
  <div class="hw-rows"><table><thead><tr>
    <th>{{ $tr('الطالب','Student') }}</th><th>{{ $tr('آخر دخول','Last login') }}</th><th>{{ $tr('الجهاز / المنصة','Platform') }}</th>
  </tr></thead><tbody>
  @forelse($students as $student)
  <tr><td>{{ $student->name }}</td><td>{{ $student->last_login_at??'—' }}</td>
    <td>{{ $student->active_platform??'—' }}</td></tr>
  @empty<tr><td colspan="3">{{ $tr('لا يوجد طلاب بعد','No students yet') }}</td></tr>@endforelse
  </tbody></table></div>
  @if($students->hasPages())<div class="hw-pager">
    @if(!$students->onFirstPage())<a class="btn" href="{{ $students->previousPageUrl() }}">{{ $tr('السابق','Previous') }}</a>@endif
    {{ $students->currentPage() }} / {{ $students->lastPage() }}
    @if($students->hasMorePages())<a class="btn" href="{{ $students->nextPageUrl() }}">{{ $tr('التالي','Next') }}</a>@endif
  </div>@endif
</div>

@elseif($screen==='assignment')
<div class="card">
  <div class="hw-title">
    <div>
      <h2>{{ $assignmentRecord->title }}</h2>
      <div class="hw-meta">{{ $assignmentRecord->teacher_name }} · {{ $assignmentRecord->group_name }}</div>
    </div>
    <a class="btn" href="{{ route('admin.homework.group',['group'=>$assignmentRecord->group_id,'lang'=>$lang]) }}">{{ $tr('المجموعة','Group') }}</a>
  </div>
  <div class="hw-kpis">
    <div class="hw-kpi"><strong>{{ number_format($counts['students']) }}</strong>{{ $tr('الطلاب','Students') }}</div>
    <div class="hw-kpi"><strong>{{ number_format($counts['submitted']) }}</strong>{{ $tr('تم التسليم','Submitted') }}</div>
    <div class="hw-kpi"><strong>{{ number_format(max(0,$counts['students']-$counts['submitted'])) }}</strong>{{ $tr('لم يسلّموا','Pending') }}</div>
  </div>
  <div class="hw-meta">{{ $tr('موعد التسليم','Due date') }}: {{ $assignmentRecord->due_at??'—' }}</div>
  <h2 style="margin-top:20px">{{ $tr('درجات الطلاب','Student grades') }}</h2>
  <div class="hw-rows"><table><thead><tr>
    <th>{{ $tr('الطالب','Student') }}</th><th>{{ $tr('الحالة','Status') }}</th>
    <th>{{ $tr('الدرجة','Grade') }}</th><th>{{ $tr('وقت التسليم','Submitted at') }}</th>
  </tr></thead><tbody>
  @forelse($students as $student)
  <tr>
    <td>{{ $student->name }}</td>
    <td>{{ $student->submitted_at?$tr('سلّم','Submitted'):$tr('لم يسلّم','Pending') }}</td>
    <td>{{ $student->submitted_at?($student->score.' / '.$student->total):'—' }}</td>
    <td>{{ $student->submitted_at??'—' }}</td>
  </tr>
  @empty<tr><td colspan="4">{{ $tr('لا يوجد طلاب في المجموعة','No students in this group') }}</td></tr>@endforelse
  </tbody></table></div>
  @if($students->hasPages())<div class="hw-pager">
    @if(!$students->onFirstPage())<a class="btn" href="{{ $students->previousPageUrl() }}">{{ $tr('السابق','Previous') }}</a>@endif
    {{ $students->currentPage() }} / {{ $students->lastPage() }}
    @if($students->hasMorePages())<a class="btn" href="{{ $students->nextPageUrl() }}">{{ $tr('التالي','Next') }}</a>@endif
  </div>@endif
</div>
<div class="card">
  <h2>{{ $tr('أسئلة هذا الواجب ونموذج الإجابة','Questions and correct answers') }}</h2>
  @forelse($items as $item)
  @php $choices=json_decode($item->options,true)?:[]; @endphp
  <div class="hw-question">
    <strong>{{ $loop->iteration }}. {{ $item->body }}</strong>
    <div class="hw-meta">{{ $item->points }} {{ $tr('درجة','points') }}</div>
    @foreach($choices as $i=>$choice)
      <div class="hw-meta">{{ $i+1 }}. {{ $choice }} @if((int)$i===(int)$item->correct_index)<span class="hw-pill">✓ {{ $tr('الصحيحة','Correct') }}</span>@endif</div>
    @endforeach
  </div>
  @empty<div class="hw-blank">{{ $tr('لا توجد أسئلة','No questions') }}</div>@endforelse
</div>
@endif
</section>
</x-shell>
