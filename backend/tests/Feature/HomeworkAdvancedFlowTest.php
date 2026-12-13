<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeworkAdvancedFlowTest extends TestCase {
    use RefreshDatabase;

    private function teacher(string $email='advanced-teacher@example.invalid'): User {
        return User::create([
            'name'=>'Teacher','email'=>$email,'role'=>'teacher','is_active'=>true,
            'password'=>Hash::make('SafeTeacherPass123'),
        ]);
    }
    private function group(User $teacher): int {
        return DB::table('homework_groups')->insertGetId([
            'teacher_id'=>$teacher->id,'name'=>'Science 7',
            'created_at'=>now(),'updated_at'=>now(),
        ]);
    }
    private function question(User $teacher,string $body,string $category='Science',
                              array $tags=['Unit 2'],int $points=2): int {
        return DB::table('homework_bank_questions')->insertGetId([
            'teacher_id'=>$teacher->id,'category'=>$category,
            'tags'=>json_encode($tags),'type'=>'mcq','body'=>$body,
            'options'=>json_encode(['Oxygen','Water','Iron']),
            'correct_index'=>1,'points'=>$points,
            'created_at'=>now(),'updated_at'=>now(),
        ]);
    }
    private function assignment(User $teacher,int $group,array $ids,bool $retakes=false,bool $published=false): int {
        $id=DB::table('homework_assignments')->insertGetId([
            'teacher_id'=>$teacher->id,'group_id'=>$group,'title'=>'Original',
            'allow_retakes'=>$retakes,'published_at'=>$published?now():null,
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        foreach($ids as $i=>$questionId){
            $q=DB::table('homework_bank_questions')->find($questionId);
            DB::table('homework_items')->insert([
                'assignment_id'=>$id,'question_id'=>$questionId,'body'=>$q->body,
                'options'=>$q->options,'correct_index'=>$q->correct_index,
                'points'=>$q->points,'sort_order'=>$i,
            ]);
        }
        return $id;
    }
    private function student(int $group): array {
        $this->post('/teacher/groups/'.$group.'/students',['name'=>'Grade 7 student'])
            ->assertRedirect();
        return [
            DB::table('homework_students')->where('group_id',$group)->first(),
            session('issued_credentials.password'),
        ];
    }

    public function test_advanced_search_reaches_all_questions_with_page_count_and_filters(): void {
        $teacher=$this->teacher();
        $oldest=$this->question($teacher,'Unique earliest question','Physics',['Unit 7'],5);
        for($i=0;$i<275;$i++){
            $this->question($teacher,'Question '.$i,$i%2?'Science':'Math',
                [$i%2?'Unit 2':'Easy'],$i%2?2:4);
        }
        $this->question($this->teacher('other-advanced@example.invalid'),
            'Secret foreign question','Physics',['Unit 7'],5);
        $this->actingAs($teacher)->get('/teacher?view=questions&lang=en')
            ->assertOk()->assertSee('Advanced question-bank search')
            ->assertSee('matching questions out of')
            ->assertDontSee('Unique earliest question');
        $this->get('/teacher?view=questions&search=Unique%20earliest')
            ->assertOk()->assertSee('Unique earliest question')
            ->assertDontSee('Secret foreign question');
        $this->get('/teacher?view=questions&search='.$oldest)
            ->assertOk()->assertSee('Unique earliest question');
        $this->get('/teacher?view=questions&category=Physics&tag=Unit%207&type=mcq&min_points=5&max_points=5')
            ->assertOk()->assertSee('Unique earliest question')
            ->assertDontSee('Question 274');
        $this->get('/teacher?view=questions&category=Physics&tag=Unit%207&min_points=6')
            ->assertOk()->assertDontSee('Unique earliest question');
        $this->get('/teacher?view=questions&sort=oldest')
            ->assertOk()->assertSee('Unique earliest question');
        $this->get('/teacher?view=questions&questions_page=2')
            ->assertOk()->assertSee('Page');
        $this->get('/teacher?view=questions&type=invalid')->assertStatus(422);
    }

    public function test_question_edit_is_owner_only_and_does_not_change_assignment_snapshots(): void {
        $teacher=$this->teacher();
        $group=$this->group($teacher);
        $qid=$this->question($teacher,'Original bank text');
        $assignment=$this->assignment($teacher,$group,[$qid],false,true);
        $other=$this->teacher('foreign-edit@example.invalid');
        $this->actingAs($other)->get('/teacher/questions/'.$qid.'/edit')->assertNotFound();
        $this->patch('/teacher/questions/'.$qid,[
            'category'=>'Hacked','type'=>'mcq','body'=>'Foreign edit','options'=>['A','B'],
            'correct_index'=>1,'points'=>1,
        ])->assertNotFound();
        $this->actingAs($teacher)->get('/teacher/questions/'.$qid.'/edit')
            ->assertOk()->assertSee('Original bank text');
        $this->patch('/teacher/questions/'.$qid,[
            'category'=>'Physics','tags'=>'Grade 7, Unit 3','type'=>'mcq',
            'body'=>'Updated bank text','options'=>['Alpha','Beta','','','',''],
            'correct_index'=>1,'points'=>4,
        ])->assertRedirect('/teacher?view=questions');
        $this->assertDatabaseHas('homework_bank_questions',[
            'id'=>$qid,'body'=>'Updated bank text','correct_index'=>1,'points'=>4,
        ]);
        $this->assertDatabaseHas('homework_items',[
            'assignment_id'=>$assignment,'body'=>'Original bank text',
            'correct_index'=>1,'points'=>2,
        ]);
        $this->patch('/teacher/questions/'.$qid,[
            'category'=>'Physics','type'=>'mcq','body'=>'Invalid',
            'options'=>['Alpha','Beta'],'correct_index'=>5,'points'=>1,
        ])->assertSessionHasErrors('correct_index');
        $this->assertDatabaseHas('homework_bank_questions',['id'=>$qid,'body'=>'Updated bank text']);
    }

    public function test_draft_questions_are_editable_but_published_answer_keys_locked(): void {
        $teacher=$this->teacher();
        $group=$this->group($teacher);
        $otherGroup=$this->group($teacher);
        $a=$this->question($teacher,'Original A');
        $b=$this->question($teacher,'New B','Math',['Unit 2']);
        $assignment=$this->assignment($teacher,$group,[$a]);
        $this->actingAs($teacher)->get('/teacher/assignments/'.$assignment.'/edit')
            ->assertOk()->assertSee('تعديل الواجب')->assertSee('Original A');
        $this->patch('/teacher/assignments/'.$assignment,[
            'title'=>'Revised draft','group_id'=>$otherGroup,'allow_retakes'=>1,
        ])->assertRedirect();
        $this->assertDatabaseHas('homework_assignments',[
            'id'=>$assignment,'title'=>'Revised draft','group_id'=>$otherGroup,'allow_retakes'=>1,
        ]);
        $this->patch('/teacher/assignments/'.$assignment.'/questions',[
            'selected_categories'=>['Math'],
        ])->assertRedirect();
        $this->assertDatabaseHas('homework_items',['assignment_id'=>$assignment,'question_id'=>$b]);
        $this->assertDatabaseMissing('homework_items',['assignment_id'=>$assignment,'question_id'=>$a]);
        $this->post('/teacher/assignments/'.$assignment.'/publish')->assertRedirect();
        $this->patch('/teacher/assignments/'.$assignment.'/questions',[
            'question_ids'=>[$a],
        ])->assertStatus(409);
        $this->patch('/teacher/assignments/'.$assignment,[
            'title'=>'Published title changed','allow_retakes'=>0,
        ])->assertRedirect();
        $this->assertDatabaseHas('homework_assignments',[
            'id'=>$assignment,'title'=>'Published title changed','allow_retakes'=>0,
        ]);
        $this->assertDatabaseHas('homework_items',['assignment_id'=>$assignment,'question_id'=>$b]);
        $foreign=$this->teacher('other-edit@example.invalid');
        $this->actingAs($foreign)->get('/teacher/assignments/'.$assignment.'/edit')->assertNotFound();
        $this->patch('/teacher/assignments/'.$assignment,['title'=>'Hijack'])->assertNotFound();
    }

    public function test_repeat_attempts_preserve_grades_and_latest_result_across_api_and_web(): void {
        $teacher=$this->teacher();
        $group=$this->group($teacher);
        $qid=$this->question($teacher,'What is water?');
        $assignment=$this->assignment($teacher,$group,[$qid],true,true);
        $this->actingAs($teacher);
        [$student,$password]=$this->student($group);
        $item=DB::table('homework_items')->where('assignment_id',$assignment)->first();
        $login=$this->postJson('/api/v1/homework/login',[
            'code'=>$student->login_code,'password'=>$password,'platform'=>'android',
        ])->assertOk();
        $token=$login->json('token');
        $uri='/api/v1/homework/assignments/'.$assignment.'/submit';
        $detail='/api/v1/homework/assignments/'.$assignment;
        $this->withToken($token)->getJson($detail)->assertOk()
            ->assertJsonPath('allow_retakes',true)->assertJsonPath('can_submit',true);
        $this->withToken($token)->postJson($uri,['answers'=>[(string)$item->id=>0]])
            ->assertCreated()->assertJsonPath('attempt_number',1)->assertJsonPath('score',0);
        $this->withToken($token)->postJson($uri,['answers'=>[(string)$item->id=>1], 'score'=>999])
            ->assertCreated()->assertJsonPath('attempt_number',2)->assertJsonPath('score',2);
        $this->assertDatabaseHas('homework_submissions',[
            'assignment_id'=>$assignment,'student_id'=>$student->id,'score'=>2,
        ]);
        $this->assertDatabaseCount('homework_submissions',1);
        $this->assertDatabaseCount('homework_submission_attempts',2);
        $this->withToken($token)->getJson($detail)
            ->assertOk()->assertJsonPath('attempts_count',2)
            ->assertJsonPath('best_score',2)
            ->assertJsonPath('attempts.0.score',0)
            ->assertJsonPath('attempts.1.score',2)
            ->assertJsonPath('can_retry',true);
        $this->withToken($token)->getJson('/api/v1/homework/assignments')
            ->assertOk()->assertJsonPath('assignments.0.attempts_count',2)
            ->assertJsonPath('assignments.0.best_score',2);

        // An ordinary website sign-in revokes the old phone session, but not
        // historic attempts. Website shows the same results and can retry.
        $this->post('/student/login',[
            'code'=>$student->login_code,'password'=>$password,
        ])->assertRedirect('/student');
        // API bearer from this synthetic test is not sent by a real browser.
        $this->withHeader('Authorization','');
        $this->get('/student/homework/'.$assignment)->assertOk()
            ->assertSee('سجل محاولاتك السابقة')
            ->assertSee('تسليم محاولة جديدة');
        $this->post('/student/homework/'.$assignment.'/submit',[
            'answers'=>[(string)$item->id=>0],
        ])->assertRedirect();
        $this->assertDatabaseCount('homework_submission_attempts',3);
        $this->assertDatabaseHas('homework_submissions',[
            'student_id'=>$student->id,'assignment_id'=>$assignment,'score'=>0,
        ]);
        $this->get('/student/homework/'.$assignment)->assertOk()
            ->assertSee('أفضل درجة')->assertSee('3'); // history includes all three attempts
    }

    public function test_single_attempt_remains_default_and_teacher_can_close_retries(): void {
        $teacher=$this->teacher();
        $group=$this->group($teacher);
        $q=$this->question($teacher,'One attempt only');
        $assignment=$this->assignment($teacher,$group,[$q],false,true);
        $this->actingAs($teacher);
        [$student,$password]=$this->student($group);
        $item=DB::table('homework_items')->where('assignment_id',$assignment)->first();
        $token=$this->postJson('/api/v1/homework/login',[
            'code'=>$student->login_code,'password'=>$password,'platform'=>'android',
        ])->json('token');
        $url='/api/v1/homework/assignments/'.$assignment.'/submit';
        $this->withToken($token)->postJson($url,['answers'=>[(string)$item->id=>1]])
            ->assertCreated();
        $this->withToken($token)->postJson($url,['answers'=>[(string)$item->id=>0]])
            ->assertStatus(409);
        $this->assertDatabaseCount('homework_submission_attempts',1);
        $this->actingAs($teacher)->patch('/teacher/assignments/'.$assignment,[
            'title'=>'Practice now','allow_retakes'=>1,
        ])->assertRedirect();
        $this->withToken($token)->postJson($url,['answers'=>[(string)$item->id=>0]])
            ->assertCreated()->assertJsonPath('attempt_number',2);
        $this->actingAs($teacher)->patch('/teacher/assignments/'.$assignment,[
            'title'=>'Practice closed','allow_retakes'=>0,
        ])->assertRedirect();
        $this->withToken($token)->postJson($url,['answers'=>[(string)$item->id=>1]])
            ->assertStatus(409);
        $this->assertDatabaseCount('homework_submission_attempts',2);
    }

    public function test_migration_backfills_old_single_submissions_without_duplicate_attempts(): void {
        $teacher=$this->teacher();
        $group=$this->group($teacher);
        $qid=$this->question($teacher,'Historical Q');
        $assignment=$this->assignment($teacher,$group,[$qid],false,true);
        $this->actingAs($teacher);
        [$student]=$this->student($group);
        DB::table('homework_submissions')->insert([
            'assignment_id'=>$assignment,'student_id'=>$student->id,
            'answers'=>json_encode(['1'=>1]),'score'=>2,'total'=>2,
            'submitted_at'=>now(),'created_at'=>now(),'updated_at'=>now(),
        ]);
        $migration=require database_path('migrations/2026_12_13_000002_add_homework_attempt_history_and_retry_policy.php');
        $migration->up();
        $migration->up();
        $this->assertDatabaseCount('homework_submission_attempts',1);
        $this->assertDatabaseHas('homework_submission_attempts',[
            'student_id'=>$student->id,'assignment_id'=>$assignment,
            'attempt_number'=>1,'score'=>2,
        ]);
    }
}
