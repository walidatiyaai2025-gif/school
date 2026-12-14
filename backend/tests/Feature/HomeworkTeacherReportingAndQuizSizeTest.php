<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeworkTeacherReportingAndQuizSizeTest extends TestCase {
 use RefreshDatabase;

 private function teacher(string $email): User {
  return User::create(['name'=>'Grade Seven Teacher','email'=>$email,
   'password'=>Hash::make('TeacherPassword123!'),'role'=>'teacher','is_active'=>true]);
 }
 private function group(User $teacher,string $name): int {
  return (int)DB::table('homework_groups')->insertGetId([
   'teacher_id'=>$teacher->id,'name'=>$name,'created_at'=>now(),'updated_at'=>now()]);
 }
 private function student(int $group,string $name): int {
  return (int)DB::table('homework_students')->insertGetId([
   'group_id'=>$group,'name'=>$name,'login_code'=>'S'.strtoupper(bin2hex(random_bytes(6))),
   'password'=>Hash::make('StudentPassword123!'),'created_at'=>now(),'updated_at'=>now()]);
 }
 private function subject(User $teacher,string $name): int {
  return (int)DB::table('homework_subjects')->insertGetId([
   'teacher_id'=>$teacher->id,'name'=>$name,'created_at'=>now(),'updated_at'=>now()]);
 }
 private function questions(User $teacher,int $subject,int $count,string $category): array {
  $ids=[];
  for($i=0;$i<$count;$i++)
   $ids[]=(int)DB::table('homework_bank_questions')->insertGetId([
    'teacher_id'=>$teacher->id,'subject_id'=>$subject,'category'=>$category,
    'tags'=>json_encode(['Unit 2']),'type'=>'mcq','body'=>"$category Q$i",
    'options'=>json_encode(['A','B']),'correct_index'=>0,'points'=>1,
    'created_at'=>now(),'updated_at'=>now()]);
  return $ids;
 }

 public function test_quiz_question_count_can_exceed_fifty_and_only_uses_selected_subject(): void {
  $teacher=$this->teacher('quiz-count@example.invalid');
  $math=$this->subject($teacher,'Math');
  $science=$this->subject($teacher,'Science');
  $group=$this->group($teacher,'Group A');
  $mathIds=$this->questions($teacher,$math,75,'Fractions');
  $scienceIds=$this->questions($teacher,$science,4,'Chemistry');
  $this->actingAs($teacher)->get('/teacher?view=homework&lang=en')->assertOk()
   ->assertSee('Number of questions (optional)')
   ->assertSee('Math (75 questions)')
   ->assertSee('Science (4 questions)');
  $this->post('/teacher/assignments',[
   'group_id'=>$group,'subject_id'=>$math,'title'=>'70 Math items','kind'=>'quiz',
   'question_count'=>70])->assertRedirect()->assertSessionHasNoErrors();
  $assignment=DB::table('homework_assignments')->where('title','70 Math items')->first();
  $this->assertNotNull($assignment);
  $this->assertSame('quiz',$assignment->kind);
  $picked=DB::table('homework_items')->where('assignment_id',$assignment->id)->pluck('question_id')->all();
  $this->assertCount(70,$picked);
  $this->assertCount(70,array_unique($picked));
  $this->assertEmpty(array_intersect($picked,$scienceIds));
  $this->assertSame(70,count(array_intersect($picked,$mathIds)));
  $this->post('/teacher/assignments',[
   'group_id'=>$group,'subject_id'=>$science,'title'=>'Not enough chemistry',
   'kind'=>'quiz','question_count'=>6])
   ->assertRedirect()->assertSessionHasErrors('question_count');
  $this->post('/teacher/assignments',[
   'group_id'=>$group,'subject_id'=>$math,'title'=>'Too many homework',
   'kind'=>'homework','question_count'=>51])
   ->assertRedirect()->assertSessionHasErrors('question_count');
  $this->assertDatabaseCount('homework_assignments',1);
 }

 public function test_results_filter_to_one_student_or_one_group_and_export_pending_and_best_score(): void {
  $teacher=$this->teacher('reporting@example.invalid');
  $other=$this->teacher('another-reporter@example.invalid');
  $groupA=$this->group($teacher,'Blue Class');
  $groupB=$this->group($teacher,'Green Class');
  $studentA=$this->student($groupA,'Alice Student');
  $studentB=$this->student($groupB,'Bob Student');
  $assignmentA=(int)DB::table('homework_assignments')->insertGetId([
   'teacher_id'=>$teacher->id,'group_id'=>$groupA,'title'=>'Science assessment',
   'kind'=>'quiz','published_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
  DB::table('homework_assignments')->insert([
   'teacher_id'=>$teacher->id,'group_id'=>$groupB,'title'=>'Math practice',
   'kind'=>'homework','published_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
  DB::table('homework_submissions')->insert([
   'assignment_id'=>$assignmentA,'student_id'=>$studentA,'score'=>4.5,
   'total'=>6,'answers'=>'{}','submitted_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
  DB::table('homework_submission_attempts')->insert([
   'assignment_id'=>$assignmentA,'student_id'=>$studentA,'attempt_number'=>1,
   'score'=>4.5,'total'=>6,'answers'=>'{}','submitted_at'=>now(),
   'created_at'=>now(),'updated_at'=>now()]);
  $this->actingAs($teacher)->get('/teacher?view=results&lang=en&result_student_id='.$studentA)
   ->assertOk()->assertSee('Alice Student')->assertDontSee('Bob Student</td>',false)
   ->assertSee('Download selected results (Excel CSV)');
  $this->get('/teacher?view=results&result_group_id='.$groupB)
   ->assertOk()->assertSee('Bob Student')->assertDontSee('Alice Student</td>',false);
  $this->get('/teacher?view=results&result_group_id='.$groupA.'&result_student_id='.$studentB)
   ->assertStatus(422);
  $this->actingAs($other)->get('/teacher?view=results&result_student_id='.$studentA)->assertNotFound();
  $this->get('/teacher/results/export?result_student_id='.$studentA)->assertNotFound();
  $response=$this->actingAs($teacher)->get('/teacher/results/export?result_group_id='.$groupA);
  $response->assertOk()->assertHeader('content-type','text/csv; charset=UTF-8');
  ob_start();$response->baseResponse->sendContent();$csv=ob_get_clean();
  $this->assertStringContainsString('Alice Student',$csv);
  $this->assertStringContainsString('Science assessment',$csv);
  $this->assertStringNotContainsString('Bob Student',$csv);
  $this->assertStringContainsString('Submitted',$csv);
  $this->assertStringContainsString('4.5',$csv);
  $pending=$this->get('/teacher/results/export?result_group_id='.$groupB);
  ob_start();$pending->baseResponse->sendContent();$pendingCsv=ob_get_clean();
  $this->assertStringContainsString('Bob Student',$pendingCsv);
  $this->assertStringContainsString('Pending',$pendingCsv);
  $this->assertStringNotContainsString('Alice Student',$pendingCsv);
 }
}
