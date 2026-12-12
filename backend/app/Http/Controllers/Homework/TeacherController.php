<?php
namespace App\Http\Controllers\Homework;

use App\Models\User;
use App\Jobs\SendHomeworkNotice;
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
  $groups=DB::table('homework_groups')->where('teacher_id',$teacher)->orderByDesc('id')->get();
  $students=DB::table('homework_students')->whereIn('group_id',$groups->pluck('id'))->orderBy('name')->get();
  $questions=DB::table('homework_bank_questions')->where('teacher_id',$teacher)->orderByDesc('id')->limit(250)->get();
  $search=mb_strtolower(trim((string)$r->query('search','')));
  $category=trim((string)$r->query('category',''));
  $tag=mb_strtolower(trim((string)$r->query('tag','')));
  $filtered=$questions->filter(function($q) use($search,$category,$tag){
   $tags=json_decode($q->tags,true) ?: [];
   return ($search==='' || str_contains(mb_strtolower($q->body),$search)) &&
    ($category==='' || $q->category===$category) &&
    ($tag==='' || collect($tags)->contains(fn($v)=>mb_strtolower((string)$v)===$tag));
  });
  $assignments=DB::table('homework_assignments')->where('teacher_id',$teacher)->orderByDesc('id')->limit(150)->get();
  $items=DB::table('homework_items')->whereIn('assignment_id',$assignments->pluck('id'))->get();
  $submissions=DB::table('homework_submissions')->whereIn('assignment_id',$assignments->pluck('id'))->get();
  return view('homework.teacher',compact('lang','groups','students','questions','filtered','assignments','items','submissions','category','tag','search'));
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
 public function resetStudent(int $group,int $student) {
  $s=$this->ownerStudent($group,$student);
  $password=Str::password(12,letters:true,numbers:true,symbols:false,spaces:false);
  DB::table('homework_students')->where('id',$student)->update(['password'=>Hash::make($password),
   'active_token_hash'=>null,'fcm_token'=>null,'push_opt_in'=>false,'updated_at'=>now()]);
  return back()->with('ok','Password reset / تم تغيير كلمة المرور')
   ->with('issued_credentials',['name'=>$s->name,'code'=>$s->login_code,'password'=>$password]);
 }
 public function revokeStudent(int $group,int $student) {
  $this->ownerStudent($group,$student);
  DB::table('homework_students')->where('id',$student)->update([
   'active_token_hash'=>null,'fcm_token'=>null,'push_opt_in'=>false,'updated_at'=>now()]);
  return back()->with('ok','Session ended / تم إنهاء الجلسة');
 }
 public function storeQuestion(Request $r) {
  $d=$r->validate([
   'category'=>'required|string|max:120','tags'=>'nullable|string|max:300',
   'type'=>['required',Rule::in(['mcq','true_false'])],
   'body'=>'required|string|max:2000','options'=>'required|array|min:2|max:6',
   'options.*'=>'required|string|max:400',
   'correct_index'=>'required|integer|min:0|max:5','points'=>'required|integer|min:1|max:100',
  ]);
  if($d['type']==='true_false' && count($d['options'])!==2)
   return back()->withErrors(['options'=>'True/False must have two answers']);
  if($d['correct_index']>=count($d['options']))
   return back()->withErrors(['correct_index'=>'Correct answer is outside options']);
  $tags=array_values(array_unique(array_filter(array_map('trim',explode(',',$d['tags']??'')))));
  if(count($tags)>8 || collect($tags)->contains(fn($v)=>mb_strlen($v)>45))
   return back()->withErrors(['tags'=>'Up to 8 tags, each 45 characters']);
  DB::table('homework_bank_questions')->insert([
   'teacher_id'=>Auth::id(),'category'=>$d['category'],'tags'=>json_encode($tags,JSON_UNESCAPED_UNICODE),
   'type'=>$d['type'],'body'=>$d['body'],'options'=>json_encode(array_values($d['options']),JSON_UNESCAPED_UNICODE),
   'correct_index'=>$d['correct_index'],'points'=>$d['points'],
   'created_at'=>now(),'updated_at'=>now()]);
  return back()->with('ok','Question saved / تم حفظ السؤال');
 }
 public function deleteQuestion(int $question) {
  $q=DB::table('homework_bank_questions')->where('teacher_id',Auth::id())->find($question);
  DB::table('homework_bank_questions')->where('id',$q->id)->delete();
  return back()->with('ok','Question removed; published homework is unchanged / تم حذف السؤال');
 }
 public function storeAssignment(Request $r) {
  $d=$r->validate(['group_id'=>'required|integer','title'=>'required|string|max:160',
   'due_at'=>'nullable|date|after:now','question_ids'=>'required|array|min:1|max:50',
   'question_ids.*'=>'integer|distinct']);
  $this->ownerGroup((int)$d['group_id']);
  $ids=array_map('intval',$d['question_ids']);
  $questions=DB::table('homework_bank_questions')->where('teacher_id',Auth::id())
   ->whereIn('id',$ids)->get()->keyBy('id');
  if(count($ids)!==$questions->count())return back()->withErrors(['question_ids'=>'Invalid question selection']);
  DB::transaction(function()use($d,$ids,$questions) {
   $id=DB::table('homework_assignments')->insertGetId([
    'teacher_id'=>Auth::id(),'group_id'=>$d['group_id'],'title'=>$d['title'],
    'due_at'=>$d['due_at']??null,'created_at'=>now(),'updated_at'=>now()]);
   foreach($ids as $i=>$qid){$q=$questions[$qid];
    DB::table('homework_items')->insert([
     'assignment_id'=>$id,'question_id'=>$qid,'body'=>$q->body,'options'=>$q->options,
     'correct_index'=>$q->correct_index,'points'=>$q->points,'sort_order'=>$i]);
   }
  });
  return back()->with('ok','Draft created; publish to notify students / تم إنشاء المسودة');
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
