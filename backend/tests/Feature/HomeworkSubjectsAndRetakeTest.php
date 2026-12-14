<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\HomeworkQuestionOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeworkSubjectsAndRetakeTest extends TestCase {
    use RefreshDatabase;

    private function teacher(string $email): User {
        return User::create(['name'=>'Subject Teacher','email'=>$email,
            'password'=>Hash::make('TeacherPass-12345'),'role'=>'teacher','is_active'=>true]);
    }

    private function setupSubjectsAndQuestions(User $teacher): array {
        $this->actingAs($teacher);
        $this->post('/teacher/subjects',['name'=>'Mathematics'])->assertRedirect();
        $this->post('/teacher/subjects',['name'=>'Science'])->assertRedirect();
        $math=(int)DB::table('homework_subjects')->where('teacher_id',$teacher->id)->where('name','Mathematics')->value('id');
        $science=(int)DB::table('homework_subjects')->where('teacher_id',$teacher->id)->where('name','Science')->value('id');
        $this->post('/teacher/groups',['name'=>'Grade Seven'])->assertRedirect();
        $group=(int)DB::table('homework_groups')->where('teacher_id',$teacher->id)->value('id');
        $this->post("/teacher/groups/$group/students",['name'=>'Student One'])->assertRedirect();
        $student=DB::table('homework_students')->where('group_id',$group)->first();
        $password=session('issued_credentials.password');
        $mathQuestions=[];
        foreach(range(1,4) as $i) {
            $this->post('/teacher/questions',['subject_id'=>$math,'category'=>'Fractions','tags'=>'Unit 1',
                'type'=>'mcq','body'=>"Math question $i?",'options'=>['Correct','Incorrect'],
                'correct_index'=>0,'points'=>2])->assertRedirect();
            $mathQuestions[]=(int)DB::table('homework_bank_questions')->where('teacher_id',$teacher->id)
                ->where('body',"Math question $i?")->value('id');
        }
        $this->post('/teacher/questions',['subject_id'=>$science,'category'=>'Chemistry','tags'=>'Unit 1',
            'type'=>'mcq','body'=>'What is water?','options'=>['Compound','Element'],
            'correct_index'=>0,'points'=>1])->assertRedirect();
        $scienceQuestion=(int)DB::table('homework_bank_questions')->where('teacher_id',$teacher->id)
            ->where('body','What is water?')->value('id');
        return [$math,$science,$group,$student,$password,$mathQuestions,$scienceQuestion];
    }

    public function test_subject_scoping_assignments_and_legacy_bank_defaults(): void {
        $teacher=$this->teacher('subject@example.invalid');
        [$math,$science,$group,,$password,$questions,$scienceQuestion]=$this->setupSubjectsAndQuestions($teacher);
        $this->post('/teacher/assignments',['group_id'=>$group,'subject_id'=>$math,
            'title'=>'Wrong subject homework','question_ids'=>[$scienceQuestion]])
            ->assertSessionHasErrors('question_ids');
        $this->post('/teacher/assignments',['group_id'=>$group,'subject_id'=>$math,'kind'=>'quiz',
            'title'=>'Math quiz','question_ids'=>$questions,'allow_retakes'=>1])->assertRedirect();
        $a=DB::table('homework_assignments')->where('title','Math quiz')->first();
        $this->assertSame($math,(int)$a->subject_id);
        $this->assertSame('quiz',$a->kind);
        $this->actingAs($teacher)->get('/teacher?view=subjects')->assertOk()->assertSee('Mathematics');
        $this->actingAs($teacher)->get('/teacher?view=questions&subject_id='.$science)
            ->assertOk()->assertSee('What is water?')->assertDontSee('Math question 1?');
        $this->post('/teacher/questions',['category'=>'Legacy','tags'=>'',
            'type'=>'mcq','body'=>'Old client question','options'=>['Yes','No'],
            'correct_index'=>0,'points'=>1])->assertRedirect();
        $legacy=DB::table('homework_bank_questions')->where('body','Old client question')->first();
        $this->assertSame('General',DB::table('homework_subjects')->where('id',$legacy->subject_id)->value('name'));
        $other=$this->teacher('other-subject@example.invalid');
        $this->actingAs($other)->patch("/teacher/subjects/$math",['name'=>'Hacked'])->assertNotFound();
        $this->actingAs($other)->post('/teacher/assignments',['group_id'=>$group,'subject_id'=>$math,
            'title'=>'Unauthorized','question_ids'=>$questions])->assertNotFound();
    }

    public function test_retake_reorders_questions_but_keeps_ids_and_all_grades(): void {
        $teacher=$this->teacher('retake@example.invalid');
        [$math,,$group,$student,$password,$questions]=$this->setupSubjectsAndQuestions($teacher);
        $this->post('/teacher/assignments',['group_id'=>$group,'subject_id'=>$math,'kind'=>'quiz',
            'title'=>'Retake Maths','question_ids'=>$questions,'allow_retakes'=>1])->assertRedirect();
        $a=DB::table('homework_assignments')->where('title','Retake Maths')->first();
        $this->post("/teacher/assignments/$a->id/publish")->assertRedirect();
        $token=$this->postJson('/api/v1/homework/login',[
            'code'=>$student->login_code,'password'=>$password,'platform'=>'android'])->json('token');
        $path="/api/v1/homework/assignments/$a->id";
        $first=$this->withToken($token)->getJson($path)->assertOk()->json();
        $same=$this->withToken($token)->getJson($path)->assertOk()->json();
        $ids=array_column($first['questions'],'id');
        $this->assertSame($ids,array_column($same['questions'],'id'),'Order must be stable within an attempt.');
        $this->assertSame('Mathematics',$first['subject_name']);
        $this->assertSame('quiz',$first['kind']);
        $this->assertSame(0,$first['attempts_count']);
        $allItems=DB::table('homework_items')->where('assignment_id',$a->id)->pluck('id')->all();
        $correct=array_fill_keys(array_map('strval',$allItems),0);
        $wrong=array_fill_keys(array_map('strval',$allItems),1);
        $this->withToken($token)->postJson($path.'/submit',['answers'=>$wrong])
            ->assertCreated()->assertJsonPath('score',0)->assertJsonPath('attempt_number',1);
        $second=$this->withToken($token)->getJson($path)->assertOk()->json();
        $secondIds=array_column($second['questions'],'id');
        $this->assertNotSame($ids,$secondIds,'Every consecutive retake must change the order.');
        $this->assertEqualsCanonicalizing($ids,$secondIds);
        $this->assertSame($secondIds,array_column($this->withToken($token)->getJson($path)->json('questions'),'id'));
        $this->withToken($token)->postJson($path.'/submit',['answers'=>$correct])
            ->assertCreated()->assertJsonPath('score',8)->assertJsonPath('attempt_number',2);
        $third=$this->withToken($token)->getJson($path)->assertOk()->json();
        $this->assertNotSame($secondIds,array_column($third['questions'],'id'));
        $this->assertSame(2,$third['attempts_count']);
        $this->assertSame(8,$third['best_score']);
        $this->assertCount(2,$third['attempts']);
        $this->assertDatabaseHas('homework_submission_attempts',[
            'assignment_id'=>$a->id,'student_id'=>$student->id,'attempt_number'=>1,'score'=>0]);
        $this->assertDatabaseHas('homework_submission_attempts',[
            'assignment_id'=>$a->id,'student_id'=>$student->id,'attempt_number'=>2,'score'=>8]);
        $this->withToken($token)->getJson('/api/v1/homework/assignments')->assertOk()
            ->assertJsonPath('assignments.0.subject_name','Mathematics')
            ->assertJsonPath('assignments.0.attempts_count',2);
    }

    public function test_published_homework_can_be_reclassified_without_losing_results(): void {
        $teacher=$this->teacher('reclass@example.invalid');
        [$math,$science,$group,$student,$password,$questions]=$this->setupSubjectsAndQuestions($teacher);
        $this->post('/teacher/assignments',['group_id'=>$group,'subject_id'=>$math,
            'title'=>'Original Maths','question_ids'=>$questions])->assertRedirect();
        $a=DB::table('homework_assignments')->where('title','Original Maths')->first();
        $this->post("/teacher/assignments/$a->id/publish")->assertRedirect();
        $token=$this->postJson('/api/v1/homework/login',[
            'code'=>$student->login_code,'password'=>$password,'platform'=>'android'])->json('token');
        $ids=DB::table('homework_items')->where('assignment_id',$a->id)->pluck('id')->all();
        $answers=array_fill_keys(array_map('strval',$ids),0);
        $this->withToken($token)->postJson("/api/v1/homework/assignments/$a->id/submit",
            ['answers'=>$answers])->assertCreated()->assertJsonPath('score',8);
        $this->actingAs($teacher)->patch("/teacher/assignments/$a->id",[
            'title'=>'Original Maths','subject_id'=>$science,'kind'=>'homework','allow_retakes'=>0
        ])->assertRedirect();
        $this->assertDatabaseHas('homework_assignments',['id'=>$a->id,'subject_id'=>$science]);
        $this->assertDatabaseHas('homework_submissions',['assignment_id'=>$a->id,'student_id'=>$student->id,'score'=>8]);
        $this->withToken($token)->getJson("/api/v1/homework/assignments/$a->id")
            ->assertOk()->assertJsonPath('subject_name','Science')->assertJsonPath('submitted.score',8);
    }
}
