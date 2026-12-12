<?php
namespace App\Http\Controllers\Homework;

use App\Services\HomeworkSessions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;

class StudentController {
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
    'points'=>$q->points
   ])->all();
 }
 private function listing(object $s): array {
  $assignments=DB::table('homework_assignments')->where('group_id',$s->group_id)
   ->whereNotNull('published_at')->orderByDesc('published_at')->get();
  $subs=DB::table('homework_submissions')->where('student_id',$s->id)
   ->whereIn('assignment_id',$assignments->pluck('id'))->get()->keyBy('assignment_id');
  return $assignments->map(fn($a)=>[
   'id'=>$a->id,'title'=>$a->title,'due_at'=>$a->due_at,
   'published_at'=>$a->published_at,'submitted'=>isset($subs[$a->id]),
   'score'=>$subs[$a->id]->score??null,'total'=>$subs[$a->id]->total??null,
  ])->all();
 }
 private function detail(int $id,object $s): array {
  $a=$this->assignment($id,$s);
  $submission=DB::table('homework_submissions')->where('assignment_id',$id)
   ->where('student_id',$s->id)->first();
  $rows=$this->items($a);
  if($submission){
   $keys=DB::table('homework_items')->where('assignment_id',$id)->pluck('correct_index','id');
   foreach($rows as &$row)$row['correct_index']=$keys[$row['id']];
   unset($row);
  }
  return ['id'=>$a->id,'title'=>$a->title,'due_at'=>$a->due_at,'questions'=>$rows,
   'submitted'=>$submission?['score'=>$submission->score,'total'=>$submission->total,
      'answers'=>json_decode($submission->answers,true)]:null];
 }
 private function submitAnswers(Request $r,int $id,object $s): array {
  // Authorize assignment membership before validating even malformed answers.
  $a=$this->assignment($id,$s);
  $validated=$r->validate(['answers'=>'required|array','answers.*'=>'required|integer|min:0|max:5']);
  abort_if($a->due_at && now()->greaterThan($a->due_at),422,'HOMEWORK_CLOSED');
  $questions=DB::table('homework_items')->where('assignment_id',$id)->get();
  abort_if($questions->isEmpty(),422,'HOMEWORK_EMPTY');
  $answers=$validated['answers'];
  $expected=$questions->pluck('id')->map(fn($i)=>(string)$i)->sort()->values()->all();
  $received=array_map('intval',array_keys($answers));
  $expected=array_map('intval',$expected);
  sort($received,SORT_NUMERIC);sort($expected,SORT_NUMERIC);
  abort_if($received!==$expected,422,'COMPLETE_ALL_QUESTIONS');
  $score=0;$total=0;
  foreach($questions as $q){
   $choice=(int)$answers[$q->id];
   abort_if($choice>=count(json_decode($q->options,true)),422,'INVALID_OPTION');
   $total+=$q->points;if($choice===$q->correct_index)$score+=$q->points;
  }
  try{
   DB::transaction(function()use($id,$s,$answers,$score,$total) {
    abort_if(DB::table('homework_submissions')->where('assignment_id',$id)
     ->where('student_id',$s->id)->exists(),409,'ALREADY_SUBMITTED');
    DB::table('homework_submissions')->insert([
     'assignment_id'=>$id,'student_id'=>$s->id,'answers'=>json_encode($answers),
     'score'=>$score,'total'=>$total,'submitted_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
    DB::table('homework_notices')->insert([
     'student_id'=>$s->id,'kind'=>'grade','title_ar'=>'تم تصحيح الواجب',
     'title_en'=>'Homework graded','body_ar'=>"$score / $total",
     'body_en'=>"$score / $total",'created_at'=>now(),'updated_at'=>now()]);
   });
  }catch(QueryException $e) {
   if(DB::table('homework_submissions')->where('assignment_id',$id)
     ->where('student_id',$s->id)->exists())abort(409,'ALREADY_SUBMITTED');
   throw $e;
  }
  return ['score'=>$score,'total'=>$total];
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
  $this->submitAnswers($r,$assignment,$s);
  return redirect()->route('homework.student.show',$assignment)->with('ok','Submitted / تم التسليم');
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
 public function apiShow(Request $r,int $assignment) {
  return response()->json($this->detail($assignment,$this->student($r)));
 }
 public function apiSubmit(Request $r,int $assignment) {
  return response()->json($this->submitAnswers($r,$assignment,$this->student($r)),201);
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
