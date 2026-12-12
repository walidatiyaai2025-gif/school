<?php
namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class HomeworkFeatureTest extends TestCase {
 use RefreshDatabase;

 private function teacher(string $email='teacher@example.invalid'): User {
  return User::create(['name'=>'Ms Science','email'=>$email,
   'password'=>Hash::make('A-Teacher-Pass-123'),'role'=>'teacher','is_active'=>true]);
 }
 private function fixture(User $teacher): array {
  $this->actingAs($teacher);
  $this->post('/teacher/groups',['name'=>'Science Grade 7'])->assertRedirect();
  $group=DB::table('homework_groups')->where('teacher_id',$teacher->id)->first();
  $this->post('/teacher/groups/'.$group->id.'/students',['name'=>'Student A'])->assertRedirect();
  $student=DB::table('homework_students')->where('group_id',$group->id)->first();
  $password=session('issued_credentials.password');
  $this->post('/teacher/questions',['category'=>'Science','tags'=>'Unit 2, Easy',
   'type'=>'mcq','body'=>'Which is a compound?','options'=>['Oxygen','Water','Iron','Hydrogen'],
   'correct_index'=>1,'points'=>2])->assertRedirect();
  $q=DB::table('homework_bank_questions')->where('teacher_id',$teacher->id)->first();
  $this->post('/teacher/assignments',['group_id'=>$group->id,'title'=>'Science Homework',
   'question_ids'=>[$q->id]])->assertRedirect();
  $a=DB::table('homework_assignments')->where('group_id',$group->id)->first();
  $this->post('/teacher/assignments/'.$a->id.'/publish')->assertRedirect();
  return [$group,$student,$password,$q,$a];
 }
 public function test_teacher_portal_is_not_super_admin(): void {
  $teacher=$this->teacher();
  $this->actingAs($teacher)->get('/teacher')->assertOk();
  $this->actingAs($teacher)->get('/admin')->assertForbidden();
  $super=$this->teacher('admin@example.invalid');$super->update(['role'=>'super_admin']);
  $this->actingAs($super)->get('/teacher')->assertForbidden();
  $this->actingAs($super)->get('/admin')->assertOk();
 }
 public function test_teacher_owns_only_own_groups_students_and_questions(): void {
  $first=$this->teacher();
  [$group,$student,,,$a]=$this->fixture($first);
  $other=$this->teacher('other@example.invalid');
  $this->actingAs($other)->delete('/teacher/groups/'.$group->id)->assertNotFound();
  $this->actingAs($other)->post('/teacher/groups/'.$group->id.'/students',
   ['name'=>'Intruder'])->assertNotFound();
  $this->actingAs($other)->post('/teacher/groups/'.$group->id.'/students/'.$student->id.'/logout')
   ->assertNotFound();
  $this->actingAs($other)->post('/teacher/assignments/'.$a->id.'/publish')->assertNotFound();
  $this->assertDatabaseHas('homework_students',['id'=>$student->id]);
 }
 public function test_student_login_replaces_old_device_and_grading_is_server_side(): void {
  $teacher=$this->teacher();
  [, $student,$password,, $a]=$this->fixture($teacher);
  $first=$this->postJson('/api/v1/homework/login',[
   'code'=>$student->login_code,'password'=>$password,'platform'=>'android'])->assertOk();
  $token1=$first->json('token');
  $this->withToken($token1)->getJson('/api/v1/homework/assignments')->assertOk()
    ->assertJsonPath('assignments.0.title','Science Homework');
  $new=$this->postJson('/api/v1/homework/login',[
   'code'=>$student->login_code,'password'=>$password,'platform'=>'web'])->assertOk();
  $token2=$new->json('token');
  $this->withToken($token1)->getJson('/api/v1/homework/me')->assertUnauthorized();
  $this->withToken($token2)->getJson('/api/v1/homework/me')->assertOk()
   ->assertJsonPath('active_platform','web');
  $item=DB::table('homework_items')->where('assignment_id',$a->id)->first();
  $answers=[(string)$item->id=>1];
  $this->withToken($token2)->postJson('/api/v1/homework/assignments/'.$a->id.'/submit',
    ['answers'=>$answers,'score'=>999])->assertCreated()->assertJsonPath('score',2);
  $this->withToken($token2)->postJson('/api/v1/homework/assignments/'.$a->id.'/submit',
    ['answers'=>$answers])->assertStatus(409);
  $this->assertDatabaseHas('homework_submissions',['student_id'=>$student->id,'score'=>2,'total'=>2]);
  $this->assertDatabaseHas('homework_notices',['student_id'=>$student->id,'kind'=>'grade']);
 }
 public function test_student_cannot_read_other_group_homework(): void {
  $teacher=$this->teacher();[$group,$student,$password,,$a]=$this->fixture($teacher);
  $second=DB::table('homework_groups')->insertGetId([
   'teacher_id'=>$teacher->id,'name'=>'Other group','created_at'=>now(),'updated_at'=>now()]);
  $foreign=DB::table('homework_assignments')->insertGetId([
   'teacher_id'=>$teacher->id,'group_id'=>$second,'title'=>'Private group quiz',
   'published_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
  $token=$this->postJson('/api/v1/homework/login',[
   'code'=>$student->login_code,'password'=>$password,'platform'=>'android'])->json('token');
  $this->withToken($token)->getJson('/api/v1/homework/assignments/'.$foreign)->assertNotFound();
  $this->withToken($token)->postJson('/api/v1/homework/assignments/'.$foreign.'/submit',
   ['answers'=>[]])->assertNotFound();
 }
 public function test_teacher_removes_student_and_group_with_cascade(): void {
  $teacher=$this->teacher();[$group,$student,,,$a]=$this->fixture($teacher);
  $this->actingAs($teacher)->delete('/teacher/groups/'.$group->id)->assertRedirect();
  $this->assertDatabaseMissing('homework_groups',['id'=>$group->id]);
  $this->assertDatabaseMissing('homework_students',['id'=>$student->id]);
  $this->assertDatabaseMissing('homework_assignments',['id'=>$a->id]);
 }
 public function test_students_cannot_access_teacher_and_admin_panels(): void {
  $this->get('/teacher')->assertRedirect('/teacher/login');
  $this->get('/admin')->assertRedirect('/admin/login');
  $this->get('/api/v1/homework/me')->assertUnauthorized();
 }
}
