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
}
