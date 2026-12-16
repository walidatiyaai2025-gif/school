<?php
namespace App\Http\Controllers\Homework;

use App\Models\User;
use App\Services\HomeworkSubjects;
use App\Jobs\SendHomeworkNotice;
use App\Jobs\SendHomeworkReminder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TeacherController {
 private function language(Request $r): string {
  $v=$r->query('lang');
  if(in_array($v,['ar','en'],true))$r->session()->put('homework_lang',$v);
  return $r->session()->get('homework_lang','ar');
 }
 private function ownerGroup(int $id): object {
  return DB::table('homework_groups')->where('teacher_id',Auth::id())->find($id) ?: abort(404);
 }
 private function ownerStudent(int $group,int $student): object {
  $this->ownerGroup($group);
  return DB::table('homework_students')->where('group_id',$group)->find($student) ?: abort(404);
 }
 private function ownerAssignment(int $id): object {
  return DB::table('homework_assignments')->where('teacher_id',Auth::id())->find($id) ?: abort(404);
 }
 public function loginPage(Request $r) {
  if(Auth::check() && Auth::user()->role==='teacher')return redirect()->route('homework.teacher.dashboard');
  return view('homework.teacher-auth',['signup'=>false,'lang'=>$this->language($r)]);
 }
 public function signupPage(Request $r) {
  return view('homework.teacher-auth',['signup'=>true,'lang'=>$this->language($r)]);
 }
 public function signup(Request $r) {
  $data=$r->validate(['name'=>'required|string|max:120','email'=>'required|email|max:190|unique:users,email',
   'password'=>'required|string|min:10|max:128|confirmed']);
  $user=User::create(['name'=>$data['name'],'email'=>strtolower($data['email']),
   'password'=>$data['password'],'role'=>'teacher','is_active'=>true]);
  Auth::login($user);$r->session()->regenerate();
  return redirect()->route('homework.teacher.dashboard');
 }
 public function login(Request $r) {
  $data=$r->validate(['email'=>'required|email','password'=>'required|string']);
  if(!Auth::attempt(['email'=>strtolower($data['email']),'password'=>$data['password'],'is_active'=>true]))
   return back()->withErrors(['email'=>'Invalid credentials / بيانات الدخول غير صحيحة']);
  if(Auth::user()->role!=='teacher') {
   Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();
   return back()->withErrors(['email'=>'Not a teacher account / ليس حساب مدرس']);
  }
  $r->session()->regenerate();
  return redirect()->route('homework.teacher.dashboard');
 }
 public function logout(Request $r) {
  Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();
  return redirect()->route('homework.teacher.login');
 }
 public function dashboard(Request $r) {
  $lang=$this->language($r);$teacher=Auth::id();
  HomeworkSubjects::resolve((int)$teacher,null);
  $subjects=DB::table('homework_subjects')->where('teacher_id',$teacher)->orderBy('name')->get();
  $groups=DB::table('homework_groups')->where('teacher_id',$teacher)->orderByDesc('id')->get();
  $students=DB::table('homework_students')->whereIn('group_id',$groups->pluck('id'))->orderBy('name')->get();
  $ownQuestionBank=DB::table('homework_bank_questions')->where('teacher_id',$teacher);
  // Subject-aware picker counts, including older unclassified General questions.
  $generalSubjectId=(int)$subjects->firstWhere('name','General')?->id;
  $subjectQuestionCounts=[];$categorySubjectCounts=[];$tagSubjectCounts=[];
  foreach((clone $ownQuestionBank)->select('subject_id','category','tags')->cursor() as $bankRow){
   $sid=(int)($bankRow->subject_id??$generalSubjectId);
   $subjectQuestionCounts[$sid]=($subjectQuestionCounts[$sid]??0)+1;
   $categorySubjectCounts[$bankRow->category][$sid]=($categorySubjectCounts[$bankRow->category][$sid]??0)+1;
   foreach(json_decode($bankRow->tags,true)?:[] as $tagValue){
    $name=(string)$tagValue;
    if($name!=='')$tagSubjectCounts[$name][$sid]=($tagSubjectCounts[$name][$sid]??0)+1;
   }
  }
  // Homework draft builder remains capped at 250 recent questions for
  // manual selection. Advanced question-bank search queries the ENTIRE bank.
  $questions=(clone $ownQuestionBank)->orderByDesc('id')->limit(250)->get();
  $questionCount=(clone $ownQuestionBank)->count();
  $categoryCounts=(clone $ownQuestionBank)->select('category')
   ->selectRaw('COUNT(*) as total')->groupBy('category')->orderBy('category')->get();
  $tagCounts=[];
  foreach ((clone $ownQuestionBank)->select('tags')->cursor() as $row) {
   $rawTags=$row->tags;
   foreach (json_decode($rawTags,true) ?: [] as $tagValue) {
    $tagValue=(string)$tagValue;
    if($tagValue!=='')$tagCounts[$tagValue]=($tagCounts[$tagValue]??0)+1;
   }
  }
  uksort($tagCounts,'strnatcasecmp');
  $search=trim((string)$r->query('search',''));
  $category=trim((string)$r->query('category',''));
  $tag=trim((string)$r->query('tag',''));
  $questionType=trim((string)$r->query('type',''));
  $subjectFilter=trim((string)$r->query('subject_id',''));
  $sort=trim((string)$r->query('sort','newest'));
  $minPoints=trim((string)$r->query('min_points',''));
  $maxPoints=trim((string)$r->query('max_points',''));
  abort_if(mb_strlen($search)>160||mb_strlen($category)>120||mb_strlen($tag)>45||
   !in_array($questionType,['','mcq','true_false','matching','ordering'],true)||
   !in_array($sort,['newest','oldest','category','points_high','points_low'],true)||
   ($minPoints!=='' && (!ctype_digit($minPoints)||intval($minPoints)<1||intval($minPoints)>100))||
   ($maxPoints!=='' && (!ctype_digit($maxPoints)||intval($maxPoints)<1||intval($maxPoints)>100)),422);
  $filteredQuery=(clone $ownQuestionBank);
  if($search!==''){
   // Numeric input is an exact bank ID lookup, not a broad text search
   // matching thousands of question numbers.
   if(ctype_digit($search))$filteredQuery->where('id',(int)$search);
   else $filteredQuery->where('body','like','%'.$search.'%');
  }
  if($subjectFilter!=='')HomeworkSubjects::scopeQuestions($filteredQuery,HomeworkSubjects::resolve((int)$teacher,$subjectFilter));
  if($category!=='')$filteredQuery->where('category',$category);
  if($tag!=='')$filteredQuery->whereJsonContains('tags',$tag);
  if($questionType!=='')$filteredQuery->where('type',$questionType);
  if($minPoints!=='')$filteredQuery->where('points','>=',(int)$minPoints);
  if($maxPoints!=='')$filteredQuery->where('points','<=',(int)$maxPoints);
  $filtered=match($sort){
   'oldest'=>$filteredQuery->orderBy('id'),
   'category'=>$filteredQuery->orderBy('category')->orderByDesc('id'),
   'points_high'=>$filteredQuery->orderByDesc('points')->orderByDesc('id'),
   'points_low'=>$filteredQuery->orderBy('points')->orderByDesc('id'),
   default=>$filteredQuery->orderByDesc('id')
  };
  $filtered=$filtered->paginate(20,['*'],'questions_page')->withQueryString();
  $attemptSummary=DB::table('homework_submission_attempts')
   ->whereIn('assignment_id',DB::table('homework_assignments')->where('teacher_id',$teacher)->select('id'))
   ->select('assignment_id','student_id')->selectRaw('COUNT(*) as attempts_count')
   ->selectRaw('MAX(score) as best_score')
   ->groupBy('assignment_id','student_id')->get()->keyBy(fn($v)=>$v->assignment_id.':'.$v->student_id);
  $assignments=DB::table('homework_assignments')->where('teacher_id',$teacher)->orderByDesc('id')->limit(150)->get();
  $items=DB::table('homework_items')->whereIn('assignment_id',$assignments->pluck('id'))->get();
  $submissions=DB::table('homework_submissions')->whereIn('assignment_id',$assignments->pluck('id'))->get();
  [$resultGroupId,$resultStudentId,$resultAssignmentId]=$this->resultFilters($r,$groups,$students,$assignments);
  $resultStudentGroupId=$resultStudentId?(int)$students->firstWhere('id',$resultStudentId)->group_id:0;
  $resultAssignments=$assignments->whereNotNull('published_at')->filter(
   fn($a)=>(!$resultGroupId || (int)$a->group_id===$resultGroupId)
    && (!$resultStudentGroupId || (int)$a->group_id===$resultStudentGroupId)
    && (!$resultAssignmentId || (int)$a->id===$resultAssignmentId));
  $resultStudents=$students->filter(fn($st)=>(!$resultGroupId || (int)$st->group_id===$resultGroupId)
   && (!$resultStudentId || (int)$st->id===$resultStudentId));
  return view('homework.teacher',compact('lang','groups','students','questions','filtered','assignments','items','submissions','category','tag','search','categoryCounts','tagCounts','questionCount','questionType','sort','minPoints','maxPoints','attemptSummary','subjects','subjectFilter','subjectQuestionCounts','categorySubjectCounts','tagSubjectCounts','resultGroupId','resultStudentId','resultAssignmentId','resultAssignments','resultStudents'));
 }
 private function resultFilters(Request $r,$groups,$students,$assignments): array {
  $values=[];
  foreach(['result_group_id','result_student_id','result_assignment_id'] as $name){
   $raw=(string)$r->query($name,'');
   abort_if($raw!=='' && (!ctype_digit($raw) || (int)$raw<1),422);
   $values[]=$raw===''?0:(int)$raw;
  }
  [$group,$student,$assignment]=$values;
  abort_if($group && !$groups->contains('id',$group),404);
  $selectedStudent=$student?$students->firstWhere('id',$student):null;
  abort_if($student && !$selectedStudent,404);
  abort_if($group && $selectedStudent && (int)$selectedStudent->group_id!==$group,422);
  abort_if($assignment && !$assignments->contains('id',$assignment),404);
  if($assignment){
   $a=$assignments->firstWhere('id',$assignment);
   abort_if($group && (int)$a->group_id!==$group,422);
   abort_if($selectedStudent && (int)$a->group_id!==(int)$selectedStudent->group_id,422);
  }
  return $values;
 }
 public function exportResults(Request $r) {
  $teacher=(int)Auth::id();
  $groups=DB::table('homework_groups')->where('teacher_id',$teacher)->get();
  $students=DB::table('homework_students')->whereIn('group_id',$groups->pluck('id'))->get();
  $assignments=DB::table('homework_assignments')->where('teacher_id',$teacher)->get();
  [$group,$student,$assignment]=$this->resultFilters($r,$groups,$students,$assignments);
  $attempts=DB::table('homework_submission_attempts')
   ->select('assignment_id','student_id')->selectRaw('COUNT(*) as attempts_count')
   ->selectRaw('MAX(score) as best_score')->groupBy('assignment_id','student_id');
  $query=DB::table('homework_assignments as a')
   ->join('homework_groups as g','g.id','=','a.group_id')
   ->join('homework_students as st','st.group_id','=','g.id')
   ->leftJoin('homework_submissions as sub',function($join){
    $join->on('sub.assignment_id','=','a.id')->on('sub.student_id','=','st.id');
   })
   ->leftJoinSub($attempts,'history',function($join){
    $join->on('history.assignment_id','=','a.id')->on('history.student_id','=','st.id');
   })
   ->where('a.teacher_id',$teacher)->whereNotNull('a.published_at')
   ->when($group,fn($q)=>$q->where('a.group_id',$group))
   ->when($student,fn($q)=>$q->where('st.id',$student))
   ->when($assignment,fn($q)=>$q->where('a.id',$assignment))
   ->select('g.name as group_name','st.name as student_name','a.title as assignment_title',
    'a.kind','sub.score','sub.total','sub.submitted_at','history.best_score','history.attempts_count')
   ->orderBy('g.name')->orderBy('st.name')->orderByDesc('a.id');
  return response()->streamDownload(function()use($query){
   $file=fopen('php://output','w');
   fwrite($file,"\xEF\xBB\xBF");
   fputcsv($file,['Group','Student','Assignment','Type','Status','Latest score','Total','Best score','Attempts','Submitted at']);
   $safe=function($value):string{
    $value=(string)($value??'');
    return preg_match('/^\\s*[=+@-]/u',$value)?"'".$value:$value;
   };
   foreach($query->cursor() as $row){
    fputcsv($file,[$safe($row->group_name),$safe($row->student_name),
     $safe($row->assignment_title),$safe($row->kind??'homework'),
     $row->submitted_at?'Submitted':'Pending',
     $row->submitted_at?$row->score:'',$row->submitted_at?$row->total:'',
     $row->submitted_at?$row->best_score:'',$row->attempts_count??0,
     $row->submitted_at??'']);
   }
   fclose($file);
  },'SchoolPDF-results-'.now()->format('Ymd').'.csv',[
   'Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
 }
 public function storeSubject(Request $r) {
  $d=$r->validate(['name'=>'required|string|min:2|max:120']);
  $name=trim($d['name']);
  if(DB::table('homework_subjects')->where('teacher_id',Auth::id())->where('name',$name)->exists())
   return back()->withErrors(['name'=>'Subject already exists / المادة موجودة مسبقًا']);
  DB::table('homework_subjects')->insert(['teacher_id'=>Auth::id(),'name'=>$name,'created_at'=>now(),'updated_at'=>now()]);
  return back()->with('ok','Subject added / تم إضافة المادة');
 }
 public function renameSubject(Request $r,int $subject) {
  $d=$r->validate(['name'=>'required|string|min:2|max:120']);
  $row=DB::table('homework_subjects')->where('teacher_id',Auth::id())->find($subject);
  abort_unless($row,404);
  $name=trim($d['name']);
  if(DB::table('homework_subjects')->where('teacher_id',Auth::id())->where('name',$name)->where('id','!=',$subject)->exists())
   return back()->withErrors(['name'=>'Subject already exists / المادة موجودة مسبقًا']);
  DB::table('homework_subjects')->where('id',$subject)->update(['name'=>$name,'updated_at'=>now()]);
  return back()->with('ok','Subject renamed / تم تعديل المادة');
 }
 public function storeGroup(Request $r) {
  $d=$r->validate(['name'=>'required|string|min:2|max:120']);
  DB::table('homework_groups')->insert(['teacher_id'=>Auth::id(),'name'=>$d['name'],'created_at'=>now(),'updated_at'=>now()]);
  return back()->with('ok','Group created / تم إنشاء المجموعة');
 }
 public function deleteGroup(int $group) {
  $this->ownerGroup($group);
  DB::table('homework_groups')->where('id',$group)->delete();
  return back()->with('ok','Group deleted / تم حذف المجموعة');
 }
 public function storeStudent(Request $r,int $group) {
  $this->ownerGroup($group);
  $d=$r->validate(['name'=>'required|string|min:2|max:120']);
  do{$code='SP'.strtoupper(Str::random(8));}
  while(DB::table('homework_students')->where('login_code',$code)->exists());
  $password=Str::password(12,letters:true,numbers:true,symbols:false,spaces:false);
  DB::table('homework_students')->insert(['group_id'=>$group,'name'=>$d['name'],'login_code'=>$code,
   'password'=>Hash::make($password),'created_at'=>now(),'updated_at'=>now()]);
  return back()->with('ok','Student added / تمت إضافة الطالب')
   ->with('issued_credentials',['name'=>$d['name'],'code'=>$code,'password'=>$password]);
 }
 public function deleteStudent(int $group,int $student) {
  $this->ownerStudent($group,$student);
  DB::table('homework_students')->where('id',$student)->delete();
  return back()->with('ok','Student deleted / تم حذف الطالب');
 }
 public function resetStudent(int $group,int $student,\App\Services\HomeworkStudentAccessLinks $links) {
  $s=$this->ownerStudent($group,$student);
  $links->revokeStudent($student);
  $password=Str::password(12,letters:true,numbers:true,symbols:false,spaces:false);
  DB::table('homework_students')->where('id',$student)->update(['password'=>Hash::make($password),
   'active_token_hash'=>null,'fcm_token'=>null,'push_opt_in'=>false,'updated_at'=>now()]);
  return back()->with('ok','Password reset / تم تغيير كلمة المرور')
   ->with('issued_credentials',['name'=>$s->name,'code'=>$s->login_code,'password'=>$password]);
 }
 public function revokeStudent(int $group,int $student,\App\Services\HomeworkStudentAccessLinks $links) {
  $this->ownerStudent($group,$student);
  $links->revokeStudent($student);
  DB::table('homework_students')->where('id',$student)->update([
   'active_token_hash'=>null,'fcm_token'=>null,'push_opt_in'=>false,'updated_at'=>now()]);
  return back()->with('ok','Session ended / تم إنهاء الجلسة');
 }
 public function storeQuestion(Request $r, \App\Services\HomeworkQuestionFields $fields) {
  $question=$fields->validate($r);
  $question['subject_id']=HomeworkSubjects::resolve((int)Auth::id(),$r->input('subject_id'));
  DB::transaction(function()use($question){
   $teacher=(int)Auth::id();
   \App\Services\QuestionBankDuplicates::lock($teacher);
   \App\Services\QuestionBankDuplicates::assertNew($question,$teacher);
   DB::table('homework_bank_questions')->insert($question+[
    'teacher_id'=>$teacher,'created_at'=>now(),'updated_at'=>now()
   ]);
  },3);
  return back()->with('ok','Question saved / تم حفظ السؤال');
 }
 public function deleteQuestion(int $question) {
  $q=DB::table('homework_bank_questions')->where('teacher_id',Auth::id())->find($question);
  DB::table('homework_bank_questions')->where('id',$q->id)->delete();
  return back()->with('ok','Question removed; published homework is unchanged / تم حذف السؤال');
 }
 public function storeAssignment(Request $r) {
  // The teacher may use explicit questions, whole categories, whole tags,
  // or their union. Removal always wins over bulk selection.
  $d=$r->validate([
   'group_id'=>'required|integer','title'=>'required|string|max:160',
   'subject_id'=>'nullable|integer|min:1','kind'=>'sometimes|in:homework,quiz',
   'due_at'=>'nullable|date|after:now',
   'question_ids'=>'sometimes|array|max:2000',
   'question_count'=>'nullable|integer|min:1|max:2000',
   'question_ids.*'=>'integer|distinct',
   'selected_categories'=>'sometimes|array|max:30',
   'selected_categories.*'=>'required|string|max:120|distinct',
   'selected_tags'=>'sometimes|array|max:30',
   'selected_tags.*'=>'required|string|max:45|distinct',
   'exclude_question_ids'=>'sometimes|array|max:2000',
   'exclude_question_ids.*'=>'integer|distinct',
   'allow_retakes'=>'sometimes|boolean',
  ]);
  $this->ownerGroup((int)$d['group_id']);
  $subjectId=HomeworkSubjects::resolve((int)Auth::id(),$d['subject_id']??null);
  $kind=$d['kind']??'homework';
  $maxQuestions=$kind==='quiz'?2000:50;
  $count=isset($d['question_count'])?(int)$d['question_count']:0;
  if($count>$maxQuestions)
   return back()->withErrors(['question_count'=>'Too many questions for this type / العدد أكبر من الحد المسموح للنوع المحدد'])->withInput();
  $manualIds=array_map('intval',$d['question_ids']??[]);
  $categories=$d['selected_categories']??[];
  $tags=$d['selected_tags']??[];
  $excluded=array_flip(array_map('intval',$d['exclude_question_ids']??[]));
  if(!$manualIds && !$categories && !$tags && !$count)
   return back()->withErrors(['question_ids'=>'Choose questions, a category, a tag, or enter a question count / اختر أسئلة أو تصنيفاً أو تاجاً أو حدد عدد الأسئلة'])->withInput();

  // Explicit IDs must belong to the teacher even when bulk filters are used.
  $manual=collect();
  if($manualIds) {
   $manual=HomeworkSubjects::scopeQuestions(
     DB::table('homework_bank_questions')->where('teacher_id',Auth::id()),$subjectId)
    ->whereIn('id',$manualIds)->get()->keyBy('id');
   if($manual->count()!==count($manualIds))
    return back()->withErrors(['question_ids'=>'Invalid question selection'])->withInput();
  }
  $selected=[];
  foreach($manualIds as $id) {
   if(!isset($excluded[$id]))$selected[$id]=$manual[$id];
  }
  if(($categories || $tags) && !$count) {
   $query=HomeworkSubjects::scopeQuestions(DB::table('homework_bank_questions')->where('teacher_id',Auth::id()),$subjectId);
   $query->where(function($builder)use($categories,$tags) {
    if($categories)$builder->whereIn('category',$categories);
    foreach($tags as $value) {
     $builder->orWhereJsonContains('tags',$value);
    }
   });
   if($excluded)$query->whereNotIn('id',array_keys($excluded));
   // An entire category may contain hundreds of questions: reject safely
   // rather than silently truncating the assignment at 50.
   $bulk=$query->orderBy('id')->limit($maxQuestions+1)->get();
   foreach($bulk as $q)$selected[$q->id]=$q;
  }
  if($count) {
   if(count($selected)>$count)
    return back()->withErrors(['question_count'=>'The requested count is smaller than manually selected questions / العدد المطلوب أقل من الأسئلة المختارة يدوياً'])->withInput();
   $need=$count-count($selected);
   if($need){
    $query=HomeworkSubjects::scopeQuestions(DB::table('homework_bank_questions')->where('teacher_id',Auth::id()),$subjectId);
    if($categories || $tags){
     $query->where(function($builder)use($categories,$tags){
      if($categories)$builder->whereIn('category',$categories);
      foreach($tags as $value)$builder->orWhereJsonContains('tags',$value);
     });
    }
    if($excluded)$query->whereNotIn('id',array_keys($excluded));
    if($selected)$query->whereNotIn('id',array_keys($selected));
    $additional=$query->inRandomOrder()->limit($need)->get();
    if($additional->count()<$need)
     return back()->withErrors(['question_count'=>'Not enough questions in the selected subject and filters / عدد الأسئلة المتاحة في المادة والتصنيفات أقل من العدد المطلوب'])->withInput();
    foreach($additional as $q)$selected[$q->id]=$q;
   }
  }
  if(!$selected)
   return back()->withErrors(['question_ids'=>'No questions in this subject or filters. Select a subject with available questions / لا توجد أسئلة للمادة والفلاتر المحددة؛ اختر مادة بها أسئلة'])->withInput();
  if(count($selected)>$maxQuestions)
   return back()->withErrors(['question_ids'=>'Too many questions for this type; select a smaller count / عدد الأسئلة أكبر من الحد المسموح؛ حدد عدداً أقل'])->withInput();
  $questions=collect($selected);
  $ids=array_keys($selected);
  DB::transaction(function()use($d,$ids,$questions,$subjectId) {
   $id=DB::table('homework_assignments')->insertGetId([
    'teacher_id'=>Auth::id(),'group_id'=>$d['group_id'],'title'=>$d['title'],
    'subject_id'=>$subjectId,'kind'=>$d['kind']??'homework',
    'due_at'=>$d['due_at']??null,'allow_retakes'=>(bool)($d['allow_retakes']??false),'created_at'=>now(),'updated_at'=>now()]);
   $rows=[];
   foreach($ids as $i=>$qid){$q=$questions[$qid];
    $rows[]=['assignment_id'=>$id,'question_id'=>$qid,'body'=>$q->body,'options'=>$q->options,
     'type'=>$q->type,'answer_key'=>$q->answer_key,
     'correct_index'=>$q->correct_index,'points'=>$q->points,'sort_order'=>$i];
    if(count($rows)>=100){DB::table('homework_items')->insert($rows);$rows=[];}
   }
   if($rows)DB::table('homework_items')->insert($rows);
  });
  return back()->with('ok','Draft created; publish to notify students / تم إنشاء المسودة');
 }
 public function remindUnsubmitted(int $assignment)
 {
  $teacher=(int)Auth::id();
  $this->ownerAssignment($assignment);
  [$created, $recipients]=DB::transaction(function()use($assignment,$teacher){
   $a=DB::table('homework_assignments')->where('teacher_id',$teacher)
    ->where('id',$assignment)->lockForUpdate()->first();
   abort_unless($a,404);
   abort_unless($a->published_at,422,'Publish the homework before sending reminders.');
   $students=DB::table('homework_students')->where('group_id',$a->group_id)
    ->whereNotIn('id',DB::table('homework_submissions')
     ->where('assignment_id',$assignment)->select('student_id'))
    ->orderBy('id')->lockForUpdate()->get(['id']);
   $created=0;$recipients=[];$now=now();$notices=[];
   foreach($students as $student) {
    $record=DB::table('homework_reminders')->where('assignment_id',$assignment)
     ->where('student_id',$student->id)->first();
    if($record && \Illuminate\Support\Carbon::parse($record->last_reminded_at)->greaterThan($now->copy()->subDay()))continue;
    if($record)DB::table('homework_reminders')->where('id',$record->id)->update([
     'last_sent_by'=>$teacher,'last_reminded_at'=>$now,
     'reminder_count'=>DB::raw('reminder_count + 1'),'updated_at'=>$now,
    ]);
    else DB::table('homework_reminders')->insert([
     'assignment_id'=>$assignment,'student_id'=>$student->id,
     'last_sent_by'=>$teacher,'last_reminded_at'=>$now,'reminder_count'=>1,
     'created_at'=>$now,'updated_at'=>$now,
    ]);
    $notices[]=[
     'student_id'=>$student->id,'kind'=>'homework_reminder',
     'title_ar'=>'تذكير بالواجب','title_en'=>'Homework reminder',
     'body_ar'=>'لسه عليك واجب: '.$a->title,
     'body_en'=>'Pending homework: '.$a->title,
     'created_at'=>$now,'updated_at'=>$now,
    ];
    $recipients[]=(int)$student->id;$created++;
    if(count($notices)>=100){DB::table('homework_notices')->insert($notices);$notices=[];}
   }
   if($notices)DB::table('homework_notices')->insert($notices);
   return [$created,$recipients];
  },3);
  if($created && config('queue.default')!=='sync'){
   foreach(array_chunk($recipients,50) as $chunk)
    SendHomeworkReminder::dispatch($assignment,$chunk);
  }
  return back()->with('ok',$created
   ?'Sent '. $created .' reminders to students who have not submitted / تم إرسال '.$created.' تذكير للطلاب الذين لم يسلّموا.'
   :'No new reminders needed; all submitted or were reminded within the last 24 hours / لا توجد تذكيرات جديدة: إما تم التسليم أو أُرسل تذكير خلال آخر ٢٤ ساعة.');
 }
 public function publish(int $assignment) {
  $a=$this->ownerAssignment($assignment);
  if($a->published_at)return back()->with('ok','Already published / تم النشر مسبقاً');
  if($a->due_at && now()->greaterThanOrEqualTo($a->due_at))
   return back()->withErrors(['due_at'=>'The due date has already passed']);
  DB::transaction(function()use($assignment,$a) {
   $changed=DB::table('homework_assignments')->where('id',$assignment)
    ->whereNull('published_at')->update(['published_at'=>now(),'updated_at'=>now()]);
   if(!$changed)return;
   DB::table('homework_students')->where('group_id',$a->group_id)->select('id')->orderBy('id')
    ->chunkById(100,function($students)use($a,$assignment) {
     $rows=[];
     foreach($students as $s) $rows[]=[
      'student_id'=>$s->id,'kind'=>'new_homework',
      'title_ar'=>'واجب جديد','title_en'=>'New homework',
      'body_ar'=>$a->title,'body_en'=>$a->title,'created_at'=>now(),'updated_at'=>now()];
     DB::table('homework_notices')->insert($rows);
    });
  });
  // FCM is best-effort. In-app notices remain authoritative.
  if(config('queue.default')!=='sync') SendHomeworkNotice::dispatch($assignment);
  return back()->with('ok','Published and notifications created / تم نشر الواجب والإشعارات');
 }
 public function deleteAssignment(int $assignment) {
  $this->ownerAssignment($assignment);
  DB::table('homework_assignments')->where('id',$assignment)->delete();
  return back()->with('ok','Homework deleted / تم حذف الواجب');
 }
}
