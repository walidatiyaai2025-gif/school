<?php
namespace Tests\Feature;
use App\Services\PublicPracticeIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicPracticeTest extends TestCase {
 use RefreshDatabase;
 private function identity(string $email): array {
  $device=(string)Str::uuid();$token=bin2hex(random_bytes(32));
  $id=DB::table('public_practice_students')->insertGetId([
   'email_hash'=>PublicPracticeIdentity::emailHash($email),'email_encrypted'=>Crypt::encryptString($email),
   'token_hash'=>hash('sha256',$token),'device_hash'=>hash_hmac('sha256','practice-device:'.$device,(string)config('app.key')),
   'verified_at'=>now(),'session_expires_at'=>now()->addDay(),'created_at'=>now(),'updated_at'=>now()
  ]);
  return [$id,['Authorization'=>'Bearer '.$token,'X-Practice-Device'=>$device]];
 }
 public function test_device_email_profile_never_claims_existing_verified_account(): void {
  $base='/api/v1/practice';
  $device=(string)Str::uuid();$other=(string)Str::uuid();
  $payload=['email'=>'student@example.invalid','device'=>$device];
  $this->postJson($base.'/profile',$payload,['X-Practice-Device'=>$device])->assertStatus(503);
  DB::table('public_practice_settings')->update(['enabled'=>true]);
  [$verified,$verifiedHeaders]=$this->identity('student@example.invalid');
  $this->postJson($base.'/profile',['email'=>'bad','device'=>$device],['X-Practice-Device'=>$device])->assertUnprocessable();
  $a=$this->postJson($base.'/profile',$payload,['X-Practice-Device'=>$device])->assertOk()->assertJsonPath('email_verified',false)->json();
  $b=$this->postJson($base.'/profile',['email'=>$payload['email'],'device'=>$other],['X-Practice-Device'=>$other])->assertOk()->json();
  $this->assertNotEquals($verified,$a['student_id']);
  $this->assertNotEquals($a['student_id'],$b['student_id']);
  $this->assertDatabaseHas('public_practice_students',['id'=>$a['student_id'],'verified_at'=>null]);
  $this->getJson($base.'/me',$verifiedHeaders)->assertOk()->assertJsonPath('id',$verified)->assertJsonPath('email_verified',true);
  $headers=['Authorization'=>'Bearer '.$a['token'],'X-Practice-Device'=>$device];
  $this->getJson($base.'/me',$headers)->assertOk()->assertJsonPath('id',$a['student_id']);
  $this->getJson($base.'/me',['Authorization'=>'Bearer '.$a['token'],'X-Practice-Device'=>$other])->assertUnauthorized();
  $this->putJson($base.'/profile/email',['email'=>'new@example.invalid','device'=>$device],$headers)->assertOk()->assertJsonPath('student_id',$a['student_id']);
  $this->assertDatabaseCount('public_practice_email_challenges',0);
 }
 public function test_favorites_goals_and_dynamic_levels_are_isolated_and_validated(): void {
  DB::table('public_practice_settings')->update(['enabled'=>true]);
  [$student,$headers]=$this->identity('goals@example.invalid');
  [, $other]=$this->identity('other-goals@example.invalid');
  $topic=DB::table('public_practice_topics')->insertGetId(['path_hash'=>hash('sha256','goals'),'country'=>'Kuwait','certificate'=>'British','grade'=>'7','term'=>'1','subject'=>'Science','topic'=>'Energy','published'=>true,'created_at'=>now(),'updated_at'=>now()]);
  $q=DB::table('public_practice_questions')->insertGetId(['topic_id'=>$topic,'category'=>'Energy','tags'=>'[]','type'=>'mcq','body'=>'Choose B','options'=>'["A","B"]','correct_index'=>1,'points'=>2,'published'=>true,'created_at'=>now(),'updated_at'=>now()]);
  $base='/api/v1/practice';
  $this->getJson($base.'/favorites')->assertUnauthorized();
  $this->putJson($base.'/goal',['target'=>0],$headers)->assertUnprocessable();
  $this->putJson($base.'/goal',['target'=>1],$headers)->assertOk()->assertJsonPath('daily_goal.target',1)->assertJsonPath('daily_goal.answered',0);
  $this->getJson($base.'/achievement',$other)->assertOk()->assertJsonPath('daily_goal.target',10);
  $payload=['request_id'=>(string)Str::uuid(),'topic_ids'=>[$topic],'count'=>1];
  $a=$this->postJson($base.'/attempts',$payload,$headers)->assertOk()->json();
  $item=$a['questions'][0]['id'];$favorite=$base.'/items/'.$item.'/favorite';
  $this->putJson($favorite,['favorite'=>true],$other)->assertNotFound();
  $this->putJson($favorite,['favorite'=>true],$headers)->assertOk()->assertJsonPath('favorite',true);
  $this->putJson($favorite,['favorite'=>true],$headers)->assertOk();
  $this->assertDatabaseCount('public_practice_favorites',1);
  $this->getJson($base.'/favorites',$headers)->assertOk()->assertJsonPath('data.0.id',$q)->assertJsonMissingPath('data.0.correct_index')->assertJsonMissingPath('data.0.answer_key');
  $this->getJson($base.'/favorites',$other)->assertOk()->assertJsonCount(0,'data');
  $this->deleteJson($base.'/favorites/'.$q,[],$other)->assertOk();
  $this->assertDatabaseHas('public_practice_favorites',['student_id'=>$student,'question_id'=>$q]);
  $this->postJson($base.'/attempts/'.$a['id'].'/submit',['answers'=>[$item=>1]],$headers)->assertOk();
  $payload['request_id']=(string)Str::uuid();$payload['mode']='favorites';
  $this->postJson($base.'/attempts',$payload,$other)->assertUnprocessable();
  $b=$this->postJson($base.'/attempts',$payload,$headers)->assertOk()->assertJsonPath('questions.0.favorite',true)->json();
  $this->postJson($base.'/attempts/'.$b['id'].'/submit',['answers'=>[$b['questions'][0]['id']=>0]],$headers)->assertOk();
  $this->getJson($base.'/achievement',$headers)->assertOk()->assertJsonPath('daily_goal.answered',1)->assertJsonPath('daily_goal.reached',true)->assertJsonPath('daily_goal.streak',1)->assertJsonPath('daily_goal.badges.0','first_attempt')->assertJsonPath('level','insufficient');
  $this->post('/admin/practice/achievement-settings',['review_below'=>50,'strong_at'=>90,'minimum_topic_sample'=>1,'daily_goal'=>15])->assertRedirect('/admin/login');
  $admin=\App\Models\User::create(['name'=>'Admin','email'=>'goals-admin@example.invalid','password'=>\Illuminate\Support\Facades\Hash::make('secret123'),'role'=>'super_admin','is_active'=>true]);
  $this->actingAs($admin)->postJson('/admin/practice/achievement-settings',['review_below'=>90,'strong_at'=>50,'minimum_topic_sample'=>1,'daily_goal'=>15])->assertUnprocessable();
  $this->actingAs($admin)->post('/admin/practice/achievement-settings',['review_below'=>50,'strong_at'=>90,'minimum_topic_sample'=>1,'daily_goal'=>15])->assertRedirect();
  $this->getJson($base.'/achievement',$headers)->assertOk()->assertJsonPath('level','review')->assertJsonPath('topics.0.level','review')->assertJsonPath('level_settings.strong_at',90);
  $this->putJson($base.'/goal',['target'=>null],$headers)->assertOk()->assertJsonPath('daily_goal.target',15);
  DB::table('public_practice_questions')->where('id',$q)->update(['published'=>false]);
  $this->getJson($base.'/favorites',$headers)->assertOk()->assertJsonCount(0,'data');
  $payload['request_id']=(string)Str::uuid();$this->postJson($base.'/attempts',$payload,$headers)->assertUnprocessable();
  $this->deleteJson($base.'/me',[],$headers)->assertOk();
  $this->assertDatabaseCount('public_practice_favorites',0);
 }
 public function test_optional_catalog_counts_search_and_mixed_attempts(): void {
  DB::table('public_practice_settings')->update(['enabled'=>true]);
  $make=function($certificate,$subject,$topic,$number,$published=true){
   $id=DB::table('public_practice_topics')->insertGetId(['path_hash'=>hash('sha256',$certificate.$subject.$topic),'country'=>'Kuwait','certificate'=>$certificate,'grade'=>'7','term'=>'1','subject'=>$subject,'topic'=>$topic,'published'=>$published,'created_at'=>now(),'updated_at'=>now()]);
   for($i=0;$i<$number;$i++)DB::table('public_practice_questions')->insert(['topic_id'=>$id,'category'=>'Topic','tags'=>'[]','type'=>'mcq','body'=>'Question '.$i,'options'=>'["A","B"]','correct_index'=>1,'points'=>1,'published'=>true,'created_at'=>now(),'updated_at'=>now()]);
   DB::table('public_practice_questions')->insert(['topic_id'=>$id,'category'=>'Topic','tags'=>'[]','type'=>'mcq','body'=>'Hidden','options'=>'["A","B"]','correct_index'=>1,'points'=>1,'published'=>false,'created_at'=>now(),'updated_at'=>now()]);
   return $id;
  };
  $a=$make('IGCSE','Science','Energy',3);$b=$make('Ministry','English','Grammar',2);
  $make('IGCSE','Science','Hidden',4,false);$make('IGCSE','Science','Empty',0);
  $base='/api/v1/practice';
  $this->getJson($base.'/catalog?browse=1')->assertOk()->assertJsonPath('total_topics',2)->assertJsonPath('items.0.question_count',3)->assertJsonPath('items.1.question_count',2)->assertJsonCount(2,'facets.certificate');
  $this->getJson($base.'/catalog?browse=1&subject=English')->assertOk()->assertJsonPath('total_topics',1)->assertJsonPath('items.0.id',$b);
  $this->getJson($base.'/catalog?browse=1&search=grammar')->assertOk()->assertJsonPath('items.0.id',$b)->assertJsonPath('total_topics',1);
  $admin=\App\Models\User::create(['name'=>'Admin','email'=>'counts-admin@example.invalid','password'=>\Illuminate\Support\Facades\Hash::make('secret123'),'role'=>'super_admin','is_active'=>true]);
  $this->actingAs($admin)->get('/admin/practice?panel=topics')->assertOk()->assertViewHas('topics',function($topics)use($a){
   $row=$topics->getCollection()->firstWhere('id',$a);
   return $row&&(int)$row->question_total===4&&(int)$row->question_published===3;
  });
  $this->getJson($base.'/catalog?browse=1&mode=mistakes')->assertUnauthorized();
  [, $headers]=$this->identity('mixed@example.invalid');
  $payload=['request_id'=>(string)Str::uuid(),'topic_ids'=>[$a,$b],'count'=>5];
  $this->postJson($base.'/attempts',$payload,$headers)->assertUnprocessable();
  $payload['mixed_curriculum']=true;
  $attempt=$this->postJson($base.'/attempts',$payload,$headers)->assertOk()->assertJsonCount(5,'questions')->assertJsonPath('curriculum.subject',null)->json();
  $answers=[];foreach($attempt['questions'] as $q)$answers[$q['id']]=0;
  $this->postJson($base.'/attempts/'.$attempt['id'].'/submit',['answers'=>$answers],$headers)->assertOk();
  $this->getJson($base.'/catalog?browse=1&mode=mistakes',$headers)->assertOk()->assertJsonPath('items.0.question_count',3);
 }
 public function test_optional_catalog_paginates_all_topics_and_searches_beyond_first_page(): void {
  DB::table('public_practice_settings')->update(['enabled'=>true]);
  for($i=1;$i<=101;$i++){
   $name=sprintf('Topic %03d',$i);
   $id=DB::table('public_practice_topics')->insertGetId(['path_hash'=>hash('sha256',$name),'country'=>'Kuwait','certificate'=>'IGCSE','grade'=>'7','term'=>'1','subject'=>'Science','topic'=>$name,'published'=>true,'created_at'=>now(),'updated_at'=>now()]);
   DB::table('public_practice_questions')->insert(['topic_id'=>$id,'category'=>'Topic','tags'=>'[]','type'=>'mcq','body'=>$name,'options'=>'["A","B"]','correct_index'=>1,'points'=>1,'published'=>true,'created_at'=>now(),'updated_at'=>now()]);
  }
  $url='/api/v1/practice/catalog?browse=1';
  $this->getJson($url)->assertOk()->assertJsonPath('total_topics',101)->assertJsonPath('total_questions',101)->assertJsonPath('has_more',true)->assertJsonCount(100,'items');
  $this->getJson($url.'&page=2')->assertOk()->assertJsonPath('has_more',false)->assertJsonPath('total_questions',101)->assertJsonCount(1,'items')->assertJsonPath('items.0.topic','Topic 101')->assertJsonPath('items.0.question_count',1);
  $this->getJson($url.'&search=101')->assertOk()->assertJsonCount(1,'items')->assertJsonPath('items.0.topic','Topic 101');
 }
 public function test_canonical_curriculum_whole_subject_and_discard(): void {
  DB::table('public_practice_settings')->update(['enabled'=>true]);
  $service=\App\Services\PublicPracticeTopics::class;
  $legacy=['country'=>'دولة الكويت','certificate'=>'IGCSE','grade'=>'الصف السابع','term'=>'الفصل الأول - القسم الثاني','subject'=>'اللغة العربية','topic'=>'Grammar'];
  $canonical=['country'=>'Kuwait','certificate'=>'IGCSE','grade'=>'Grade 7','term'=>'Term 1 - Part 2','subject'=>'لغة عربية','topic'=>'Grammar'];
  $id=$service::resolve($legacy);
  $this->assertSame($id,$service::resolve($canonical));
  $this->assertDatabaseHas('public_practice_topics',$canonical+['id'=>$id]);
  $science=$service::resolve(array_replace($canonical,['term'=>'Term 1','subject'=>'Science','topic'=>'Cells']));
  DB::table('public_practice_topics')->whereIn('id',[$id,$science])->update(['published'=>true]);
  foreach([$id,$science] as $topic)for($i=0;$i<3;$i++){
   DB::table('public_practice_questions')->insert(['topic_id'=>$topic,'category'=>'Topic','tags'=>'[]','type'=>'mcq','body'=>'Question '.$topic.' '.$i,'options'=>'["A","B"]','correct_index'=>0,'points'=>1,'published'=>$i!==2,'created_at'=>now(),'updated_at'=>now()]);
  }
  $base='/api/v1/practice';
  $this->getJson($base.'/catalog?browse=1&country=Kuwait&certificate=IGCSE&grade=Grade%207&term=Term%201')
   ->assertOk()->assertJsonPath('total_topics',2)->assertJsonPath('total_questions',4)->assertJsonCount(1,'facets.country')->assertJsonCount(2,'facets.subject');
  [$student,$headers]=$this->identity('canonical@example.invalid');
  [, $other]=$this->identity('other-canonical@example.invalid');
  $payload=['request_id'=>(string)Str::uuid(),'all_matching'=>true,'filters'=>['country'=>'Kuwait','subject'=>'Science'],'count'=>10,'mixed_curriculum'=>true];
  $attempt=$this->postJson($base.'/attempts',$payload,$headers)->assertOk()->assertJsonCount(2,'questions')->assertJsonPath('curriculum.subject','Science')->json();
  $this->deleteJson($base.'/attempts/'.$attempt['id'],[],$other)->assertOk();
  $this->assertDatabaseHas('public_practice_attempts',['id'=>$attempt['id'],'student_id'=>$student]);
  $this->deleteJson($base.'/attempts/'.$attempt['id'],[],$headers)->assertOk()->assertJsonPath('discarded',true);
  $this->assertDatabaseMissing('public_practice_attempts',['id'=>$attempt['id']]);
  $this->assertDatabaseMissing('public_practice_items',['attempt_id'=>$attempt['id']]);
  $this->getJson($base.'/achievement',$headers)->assertOk()->assertJsonPath('completed_attempts',0);
 }
 public function test_catalog_rate_limit_does_not_consume_student_or_admin_budget(): void {
  DB::table('public_practice_settings')->update(['enabled'=>true]);
  [$student,$headers]=$this->identity('rate-limit@example.invalid');
  for($i=0;$i<60;$i++)$this->getJson('/api/v1/practice/catalog')->assertOk();
  $this->getJson('/api/v1/practice/catalog')->assertStatus(429);
  $this->getJson('/api/v1/practice/me',$headers)->assertOk()->assertJsonPath('id',$student);
  $this->get('/admin/practice/students/'.$student.'/export')->assertRedirect('/admin/login');
 }
 public function test_catalog_attempts_grading_mastery_and_student_isolation(): void {
  $this->getJson('/api/v1/practice/catalog')->assertStatus(503);
  DB::table('public_practice_settings')->update(['enabled'=>true]);
  $topic=DB::table('public_practice_topics')->insertGetId([
   'path_hash'=>hash('sha256','test'),'country'=>'Kuwait','certificate'=>'British','grade'=>'7','term'=>'1','subject'=>'Science','topic'=>'Energy','published'=>true,'created_at'=>now(),'updated_at'=>now()
  ]);
  DB::table('public_practice_questions')->insert([
   'topic_id'=>$topic,'category'=>'Energy','tags'=>'[]','type'=>'mcq','body'=>'Choose B','options'=>'["A","B"]','correct_index'=>1,'points'=>2,'published'=>true,'created_at'=>now(),'updated_at'=>now()
  ]);
  $this->getJson('/api/v1/practice/catalog')->assertOk()->assertJsonPath('items.0','Kuwait');
  $this->getJson('/api/v1/practice/catalog?country=Kuwait&certificate=British&grade=7&term=1&subject=Science')->assertOk()->assertJsonPath('items.0.id',$topic);
  [$student,$headers]=$this->identity('student@example.invalid');
  [, $other]=$this->identity('other@example.invalid');
  $this->getJson('/api/v1/practice/achievement')->assertUnauthorized();
  $payload=['request_id'=>(string)Str::uuid(),'topic_ids'=>[$topic],'count'=>1];
  $first=$this->postJson('/api/v1/practice/attempts',$payload,$headers)->assertOk()->json();
  $this->assertArrayNotHasKey('correct_index',$first['questions'][0]);
  $this->assertArrayNotHasKey('answer_key',$first['questions'][0]);
  $this->postJson('/api/v1/practice/attempts',$payload,$headers)->assertOk()->assertJsonPath('id',$first['id']);
  $path='/api/v1/practice/attempts/'.$first['id'];
  $this->getJson($path,$other)->assertNotFound();
  $this->postJson($path.'/submit',['answers'=>[$first['questions'][0]['id']=>0]],$headers)->assertOk()->assertJsonPath('score',0);
  $this->getJson('/api/v1/practice/achievement',$headers)->assertOk()->assertJsonPath('mastery',0)->assertJsonPath('unique_questions',1);
  $payload['request_id']=(string)Str::uuid();$payload['mode']='mistakes';
  $second=$this->postJson('/api/v1/practice/attempts',$payload,$headers)->assertOk()->json();
  $this->postJson('/api/v1/practice/attempts/'.$second['id'].'/submit',['answers'=>[$second['questions'][0]['id']=>1]],$headers)->assertOk()->assertJsonPath('score',2);
  $this->getJson('/api/v1/practice/achievement',$headers)->assertOk()->assertJsonPath('mastery',100)->assertJsonPath('attempt_average',50)->assertJsonPath('unique_questions',1)->assertJsonPath('completed_attempts',2)->assertJsonPath('questions_to_review',0)->assertJsonPath('fully_correct_questions',1)->assertJsonCount(0,'strengths')->assertJsonCount(0,'weaknesses')->assertJsonCount(1,'daily_trend');
  $this->get('/admin/practice/students/'.$student.'/export')->assertRedirect('/admin/login');
  $admin=\App\Models\User::create(['name'=>'Admin','email'=>'admin@example.invalid','password'=>\Illuminate\Support\Facades\Hash::make('secret123'),'role'=>'super_admin','is_active'=>true]);
  $this->actingAs($admin)->get('/admin/practice/students/'.$student.'/export')->assertOk()->assertDownload('SchoolPDF-Achievement-'.$student.'.csv');
  $this->deleteJson('/api/v1/practice/me',[],$headers)->assertOk();
  $this->assertDatabaseMissing('public_practice_students',['id'=>$student]);
  $this->assertDatabaseMissing('public_practice_attempts',['student_id'=>$student]);
 }
 public function test_submitted_question_feedback_is_idempotent_private_and_visible_to_admin(): void {
  DB::table('public_practice_settings')->update(['enabled'=>true]);
  [$student,$headers]=$this->identity('feedback@example.invalid');
  [, $other]=$this->identity('feedback-other@example.invalid');
  $topic=DB::table('public_practice_topics')->insertGetId(['path_hash'=>hash('sha256','feedback'),'country'=>'Kuwait','certificate'=>'British','grade'=>'7','term'=>'1','subject'=>'Science','topic'=>'Energy','published'=>true,'created_at'=>now(),'updated_at'=>now()]);
  $question=DB::table('public_practice_questions')->insertGetId(['topic_id'=>$topic,'category'=>'Energy','tags'=>'[]','type'=>'mcq','body'=>'Choose B','options'=>'["A","B"]','correct_index'=>1,'points'=>2,'published'=>true,'created_at'=>now(),'updated_at'=>now()]);
  $base='/api/v1/practice';
  $payload=['request_id'=>(string)Str::uuid(),'topic_ids'=>[$topic],'count'=>1];
  $a=$this->postJson($base.'/attempts',$payload,$headers)->assertOk()->assertJsonMissingPath('questions.0.correct_index')->json();
  $item=$a['questions'][0]['id'];$like=$base.'/items/'.$item.'/like';$report=$base.'/items/'.$item.'/report';
  $this->putJson($like,['liked'=>true],$headers)->assertNotFound();
  $this->postJson($report,['reason'=>'wrong_answer'],$headers)->assertNotFound();
  $this->postJson($base.'/attempts/'.$a['id'].'/submit',['answers'=>[$item=>0]],$headers)->assertOk()->assertJsonPath('questions.0.correct_index',1)->assertJsonPath('questions.0.liked',false);
  $this->putJson($like,['liked'=>true],$other)->assertNotFound();
  $this->postJson($report,['reason'=>'wrong_answer'],$other)->assertNotFound();
  $this->postJson($report,['reason'=>'free text'],$headers)->assertUnprocessable();
  for($i=0;$i<2;$i++){
   $this->putJson($like,['liked'=>true],$headers)->assertOk()->assertJsonPath('liked',true);
   $this->postJson($report,['reason'=>'wrong_answer'],$headers)->assertOk()->assertJsonPath('reported',true);
  }
  $this->assertDatabaseCount('public_practice_likes',1);
  $this->assertDatabaseCount('public_practice_question_reports',1);
  $this->getJson($base.'/attempts/'.$a['id'],$headers)->assertOk()->assertJsonPath('questions.0.liked',true)->assertJsonPath('questions.0.reported',true);
  $this->putJson($like,['liked'=>false],$headers)->assertOk();
  $this->assertDatabaseCount('public_practice_likes',0);
  $this->putJson($like,['liked'=>true],$headers)->assertOk();
  $this->post('/admin/practice/questions/'.$question.'/resolve-reports')->assertRedirect('/admin/login');
  $admin=\App\Models\User::create(['name'=>'Admin','email'=>'feedback-admin@example.invalid','password'=>\Illuminate\Support\Facades\Hash::make('secret123'),'role'=>'super_admin','is_active'=>true]);
  $response=$this->actingAs($admin)->get('/admin/practice?feedback=reported&sort=reports_count')->assertOk();
  $this->assertSame(1,$response->viewData('likedQuestions'));
  $this->assertSame(1,$response->viewData('reportedQuestions'));
  $this->assertSame(1,(int)$response->viewData('questions')->items()[0]->likes_count);
  $this->assertSame(1,(int)$response->viewData('questions')->items()[0]->reports_count);
  $response->assertSee('Incorrect answer');
  $this->post('/admin/practice/questions/'.$question.'/resolve-reports')->assertRedirect();
  $this->assertSame(0,$this->get('/admin/practice?feedback=reported')->assertOk()->viewData('reportedQuestions'));
  $this->deleteJson($base.'/me',[],$headers)->assertOk();
  $this->assertDatabaseCount('public_practice_likes',0);
  $this->assertDatabaseCount('public_practice_question_reports',0);
 }

 public function test_canonical_curriculum_multiple_topics_subject_count_and_discard(): void {
  DB::table('public_practice_settings')->update(['enabled'=>true]);
  $path=['country'=>'دولة الكويت','certificate'=>'igcse','grade'=>'الصف السابع','term'=>'الفصل الأول - القسم الثاني','subject'=>'العلوم','topic'=>'Energy'];
  $a=\App\Services\PublicPracticeTopics::resolve($path);
  $same=\App\Services\PublicPracticeTopics::resolve(array_replace($path,['country'=>'Kuwait','certificate'=>'IGCSE','grade'=>'Grade 7','term'=>'Term 1 - Part 2','subject'=>'Science']));
  $this->assertSame($a,$same);
  $b=\App\Services\PublicPracticeTopics::resolve(array_replace($path,['topic'=>'Motion','term'=>'Term 1']));
  $c=\App\Services\PublicPracticeTopics::resolve(array_replace($path,['subject'=>'لغة عربية','topic'=>'Grammar']));
  DB::table('public_practice_topics')->whereIn('id',[$a,$b,$c])->update(['published'=>true]);
  foreach([$a,$b,$c] as $id){
   DB::table('public_practice_questions')->insert(['topic_id'=>$id,'category'=>'Topic','tags'=>'[]','type'=>'mcq','body'=>'Question '.$id,'options'=>'["A","B"]','correct_index'=>1,'points'=>1,'published'=>true]);
   DB::table('public_practice_questions')->insert(['topic_id'=>$id,'category'=>'Topic','tags'=>'[]','type'=>'mcq','body'=>'Draft '.$id,'options'=>'["A","B"]','correct_index'=>1,'points'=>1,'published'=>false]);
  }
  $base='/api/v1/practice';
  $this->getJson($base.'/catalog?browse=1')->assertOk()->assertJsonCount(1,'facets.country')->assertJsonCount(2,'facets.subject')->assertJsonPath('total_questions',3);
  $this->getJson($base.'/catalog?browse=1&subject=Science&term=Term%201')->assertOk()->assertJsonPath('total_questions',2);
  [, $headers]=$this->identity('whole-subject@example.invalid');
  [, $other]=$this->identity('discard-other@example.invalid');
  $attempt=$this->postJson($base.'/attempts',['request_id'=>(string)Str::uuid(),'all_matching'=>true,'filters'=>['country'=>'Kuwait','subject'=>'Science'],'count'=>10,'mixed_curriculum'=>true],$headers)->assertOk()->assertJsonCount(2,'questions')->json();
  $this->deleteJson($base.'/attempts/'.$attempt['id'],[],$other)->assertOk();
  $this->assertDatabaseHas('public_practice_attempts',['id'=>$attempt['id']]);
  $this->deleteJson($base.'/attempts/'.$attempt['id'],[],$headers)->assertOk();
  $this->assertDatabaseMissing('public_practice_attempts',['id'=>$attempt['id']]);
  $this->getJson($base.'/achievement',$headers)->assertOk()->assertJsonPath('completed_attempts',0);
 }
}
