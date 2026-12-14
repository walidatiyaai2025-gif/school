<?php
namespace App\Http\Controllers\Homework;

use App\Services\HomeworkSessions;
use App\Services\HomeworkInteractiveQuestions;
use App\Services\HomeworkQuestionOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;

class StudentController {
 private static function scoreNumber(int|float|string|null $value): int|float|null {
  if($value===null)return null;
  $rounded=round((float)$value,2);
  return $rounded===(float)(int)$rounded?(int)$rounded:$rounded;
 }
 private function lang(Request $r): string {
  $v=$r->query('lang');if(in_array($v,['ar','en'],true))$r->session()->put('homework_lang',$v);
  return $r->session()->get('homework_lang','ar');
 }
 private function student(Request $r): object {
  $s=app(HomeworkSessions::class)->current($r);
  abort_unless($s,401,'SESSION_REPLACED_OR_EXPIRED');
  return $s;
 }
 private function assignment(int $id,object $student): object {
  return DB::table('homework_assignments')
   ->where('group_id',$student->group_id)->whereNotNull('published_at')->find($id) ?: abort(404);
 }
 private function items(object $a): array {
  return DB::table('homework_items')->where('assignment_id',$a->id)
   ->orderBy('sort_order')->get()->map(fn($q)=>[
    'id'=>$q->id,'body'=>$q->body,'options'=>json_decode($q->options,true),
    'type'=>$q->type??'mcq','points'=>$q->points
   ])->all();
 }
 private function listing(object $s): array {
  $assignments=DB::table('homework_assignments')
   ->leftJoin('homework_subjects as hs','hs.id','=','homework_assignments.subject_id')
   ->select('homework_assignments.*','hs.name as subject_name')
   ->where('homework_assignments.group_id',$s->group_id)
   ->whereNotNull('published_at')->orderByDesc('published_at')->get();
  $ids=$assignments->pluck('id');
  $subs=DB::table('homework_submissions')->where('student_id',$s->id)
   ->whereIn('assignment_id',$ids)->get()->keyBy('assignment_id');
  $attempts=DB::table('homework_submission_attempts')->where('student_id',$s->id)
   ->whereIn('assignment_id',$ids)->select('assignment_id')
   ->selectRaw('COUNT(*) as attempts_count')->selectRaw('MAX(score) as best_score')
   ->groupBy('assignment_id')->get()->keyBy('assignment_id');
  return $assignments->map(function($a)use($subs,$attempts){
   $submitted=$subs[$a->id]??null;
   $canSubmit=(!$submitted || (bool)$a->allow_retakes) &&
    (!$a->due_at || now()->lessThanOrEqualTo($a->due_at));
   return [
    'id'=>$a->id,'title'=>$a->title,'due_at'=>$a->due_at,
    'subject_id'=>$a->subject_id,'subject_name'=>$a->subject_name??'General',
    'kind'=>$a->kind??'homework',
    'published_at'=>$a->published_at,'allow_retakes'=>(bool)$a->allow_retakes,
    'can_submit'=>$canSubmit,'can_retry'=>(bool)$submitted&&$canSubmit,
    'submitted'=>(bool)$submitted,
    'score'=>self::scoreNumber($submitted->score??null),'total'=>$submitted->total??null,
    'attempts_count'=>(int)($attempts[$a->id]->attempts_count??0),
    'best_score'=>self::scoreNumber($attempts[$a->id]->best_score??null),
   ];
  })->all();
 }
 private function detail(int $id,object $s): array {
  $a=$this->assignment($id,$s);
  $submission=DB::table('homework_submissions')->where('assignment_id',$id)
   ->where('student_id',$s->id)->first();
  $attempts=DB::table('homework_submission_attempts')
   ->where('assignment_id',$id)->where('student_id',$s->id)
   ->orderBy('attempt_number')->get(['attempt_number','score','total','submitted_at']);
  $canSubmit=(!$submission||(bool)$a->allow_retakes) &&
   (!$a->due_at || now()->lessThanOrEqualTo($a->due_at));
  $attemptToDisplay=$canSubmit ? $attempts->count()+1 : max(1,$attempts->count());
  $rows=HomeworkQuestionOrder::arrange($this->items($a),(int)$s->id,(int)$id,$attemptToDisplay);
  $matchBreakdown=[];
  if($submission){
   $savedAnswers=json_decode($submission->answers,true);
   // Preserve current released API contract: old Android builds use
   // correct_index for submitted homework review.
   $keys=DB::table('homework_items')->where('assignment_id',$id)->get()
    ->keyBy('id');
   foreach($rows as &$row){
    $item=$keys[$row['id']];
    if(in_array($row['type'],['matching','ordering'],true)){
     $row['answer_key']=json_decode($item->answer_key,true);
     if($row['type']==='matching'){
      $answer=$savedAnswers[(string)$row['id']]??null;
      if($answer!==null){
       $matchBreakdown[(string)$row['id']]=HomeworkInteractiveQuestions::matchingBreakdown($item,$answer);
      }
     }
    }else $row['correct_index']=$item->correct_index;
   }
   unset($row);
  }
  return [
   'id'=>$a->id,'title'=>$a->title,'due_at'=>$a->due_at,
   'subject_id'=>$a->subject_id,
   'subject_name'=>DB::table('homework_subjects')->where('id',$a->subject_id)->value('name')??'General',
   'kind'=>$a->kind??'homework',
   'allow_retakes'=>(bool)$a->allow_retakes,'can_submit'=>$canSubmit,
   'can_retry'=>(bool)$submission&&$canSubmit,'questions'=>$rows,
   'matching_breakdown'=>$matchBreakdown,
   'attempts'=>$attempts->map(fn($attempt)=>[
    'attempt_number'=>$attempt->attempt_number,'score'=>self::scoreNumber($attempt->score),
    'total'=>$attempt->total,'submitted_at'=>$attempt->submitted_at,
   ])->all(),
   'attempts_count'=>$attempts->count(),'best_score'=>self::scoreNumber($attempts->max('score')),
   'submitted'=>$submission?['score'=>self::scoreNumber($submission->score),'total'=>$submission->total,
      'answers'=>json_decode($submission->answers,true)]:null,
  ];
 }
 private function submitAnswers(Request $r,int $id,object $s): array {
  // Authorize membership before interpreting an answer payload.
  $a=$this->assignment($id,$s);
  $validated=$r->validate(['answers'=>'required|array','answers.*'=>'required']);
  abort_if($a->due_at && now()->greaterThan($a->due_at),422,'HOMEWORK_CLOSED');
  $questions=DB::table('homework_items')->where('assignment_id',$id)->get();
  abort_if($questions->isEmpty(),422,'HOMEWORK_EMPTY');
  $answers=$validated['answers'];
  $expected=array_map('intval',$questions->pluck('id')->all());
  $received=array_map('intval',array_keys($answers));
  sort($received,SORT_NUMERIC);sort($expected,SORT_NUMERIC);
  abort_if($received!==$expected,422,'COMPLETE_ALL_QUESTIONS');
  $score=0;$total=0;
  foreach($questions as $q){
   $total+=(int)$q->points;
   $score+=HomeworkInteractiveQuestions::awarded($q,$answers[$q->id]);
  }
  // Lock the student row to serialize attempts, including two simultaneous
  // first submissions. The attempt history and current result commit together.
  $attemptNumber=DB::transaction(function()use($id,$s,$answers,$score,$total){
   $student=DB::table('homework_students')->where('id',$s->id)->lockForUpdate()->first();
   abort_unless($student&&$student->group_id===$s->group_id,401,'SESSION_EXPIRED');
   $assignment=DB::table('homework_assignments')->where('group_id',$student->group_id)
    ->whereNotNull('published_at')->where('id',$id)->first();
   abort_unless($assignment,404);
   abort_if($assignment->due_at&&now()->greaterThan($assignment->due_at),422,'HOMEWORK_CLOSED');
   $previous=DB::table('homework_submissions')->where('assignment_id',$id)
    ->where('student_id',$s->id)->first();
   abort_if($previous&&!(bool)$assignment->allow_retakes,409,'ALREADY_SUBMITTED');
   $last=(int)DB::table('homework_submission_attempts')->where('assignment_id',$id)
    ->where('student_id',$s->id)->max('attempt_number');
   // Historical single submission was backfilled as attempt 1 by migration.
   // On partially migrated sites, never erase a previous submission.
   if($previous&&$last===0)abort(409,'ATTEMPT_HISTORY_NOT_READY');
   $attempt=$last+1;
   $values=[
    'answers'=>json_encode($answers),'score'=>$score,'total'=>$total,
    'submitted_at'=>now(),'updated_at'=>now(),
   ];
   DB::table('homework_submission_attempts')->insert($values+[
    'assignment_id'=>$id,'student_id'=>$s->id,'attempt_number'=>$attempt,
    'created_at'=>now(),
   ]);
   if($previous) {
    DB::table('homework_submissions')->where('id',$previous->id)->update($values);
   } else {
    DB::table('homework_submissions')->insert($values+[
     'assignment_id'=>$id,'student_id'=>$s->id,'created_at'=>now(),
    ]);
   }
   DB::table('homework_notices')->insert([
    'student_id'=>$s->id,'kind'=>'grade','title_ar'=>'تم تصحيح الواجب',
    'title_en'=>'Homework graded',
    'body_ar'=>"المحاولة $attempt: $score / $total",
    'body_en'=>"Attempt $attempt: $score / $total",
    'created_at'=>now(),'updated_at'=>now(),
   ]);
   return $attempt;
  },3);
  return ['score'=>self::scoreNumber($score),'total'=>$total,'attempt_number'=>$attemptNumber,
   'attempts_count'=>$attemptNumber];
 }
 public function loginPage(Request $r) {
  return view('homework.student',['lang'=>$this->lang($r),'screen'=>'login']);
 }
 public function login(Request $r,HomeworkSessions $sessions) {
  $d=$r->validate(['code'=>'required|string|max:24','password'=>'required|string|max:128']);
  $credentials=$sessions->login($d['code'],$d['password'],'web');
  if(!$credentials)return back()->withErrors(['code'=>'Invalid login / بيانات الدخول غير صحيحة']);
  $sessions->websiteLogin($r,$credentials);
  return redirect()->route('homework.student.dashboard');
 }
 public function dashboard(Request $r) {
  $s=app(HomeworkSessions::class)->current($r);
  if(!$s)return redirect()->route('homework.student.login')->with('expired',true);
  $assignments=$this->listing($s);
  $notices=DB::table('homework_notices')->where('student_id',$s->id)
   ->orderByDesc('id')->limit(20)->get();
  return view('homework.student',['lang'=>$this->lang($r),'screen'=>'dashboard',
   'student'=>$s,'assignments'=>$assignments,'notices'=>$notices]);
 }
 public function show(Request $r,int $assignment) {
  $s=app(HomeworkSessions::class)->current($r);
  if(!$s)return redirect()->route('homework.student.login')->with('expired',true);
  return view('homework.student',['lang'=>$this->lang($r),'screen'=>'solve',
   'student'=>$s,'assignment'=>$this->detail($assignment,$s)]);
 }
 public function submit(Request $r,int $assignment) {
  $s=$this->student($r);
  $result=$this->submitAnswers($r,$assignment,$s);
  return redirect()->route('homework.student.show',$assignment)
   ->with('ok','Submitted / تم التسليم')->with('grade_result',$result);
 }
 public function logout(Request $r,HomeworkSessions $sessions) {
  $sessions->logout($r);$r->session()->regenerate();
  return redirect()->route('homework.student.login');
 }
 public function apiLogin(Request $r,HomeworkSessions $sessions) {
  $d=$r->validate(['code'=>'required|string|max:24','password'=>'required|string|max:128',
   'platform'=>'required|in:android,ios,web']);
  $result=$sessions->login($d['code'],$d['password'],$d['platform']);
  if(!$result)return response()->json(['message'=>'INVALID_CREDENTIALS'],401);
  return response()->json(['token'=>$result['token'],'student_id'=>$result['student_id'],
   'message'=>'OTHER_SESSIONS_REVOKED']);
 }
 public function apiMe(Request $r) {
  $s=$this->student($r);$g=DB::table('homework_groups')->find($s->group_id);
  return response()->json(['id'=>$s->id,'name'=>$s->name,'group'=>$g?->name,
   'active_platform'=>$s->active_platform]);
 }
 public function apiAssignments(Request $r) {
  return response()->json(['assignments'=>$this->listing($this->student($r))]);
 }
 private function appVersionGate(Request $r,int $assignment,object $student): ?\Illuminate\Http\JsonResponse {
  $this->assignment($assignment,$student);
  // Old app builds assumed every question had a List of MCQ options. Do not
  // send matching Map/options to those builds: request an app upgrade instead.
  if($r->is('api/*') && $r->header('X-SchoolPDF-Question-Types')!=='2' &&
   DB::table('homework_items')->where('assignment_id',$assignment)
    ->whereIn('type',['matching','ordering'])->exists()) {
   return response()->json(['message'=>'APP_UPDATE_REQUIRED_FOR_INTERACTIVE_HOMEWORK'],426);
  }
  return null;
 }
 public function apiShow(Request $r,int $assignment) {
  $student=$this->student($r);
  if($gate=$this->appVersionGate($r,$assignment,$student))return $gate;
  return response()->json($this->detail($assignment,$student));
 }
 public function apiSubmit(Request $r,int $assignment) {
  $student=$this->student($r);
  if($gate=$this->appVersionGate($r,$assignment,$student))return $gate;
  return response()->json($this->submitAnswers($r,$assignment,$student),201);
 }
 public function apiNotices(Request $r) {
  $s=$this->student($r);
  $rows=DB::table('homework_notices')->where('student_id',$s->id)
   ->orderByDesc('id')->limit(40)->get();
  return response()->json(['notices'=>$rows]);
 }
 public function apiPushToken(Request $r) {
  $s=$this->student($r);
  $d=$r->validate(['fcm_token'=>'nullable|string|max:4096','opt_in'=>'required|boolean']);
  DB::table('homework_students')->where('id',$s->id)->update([
   'fcm_token'=>($d['opt_in'] && !empty($d['fcm_token'])) ? Crypt::encryptString($d['fcm_token']) : null,
   'push_opt_in'=>(bool)$d['opt_in'] && !empty($d['fcm_token'])]);
  return response()->json(['ok'=>true]);
 }
 public function apiLogout(Request $r,HomeworkSessions $sessions) {
  $this->student($r);$sessions->logout($r);return response()->json(['ok'=>true]);
 }
}
