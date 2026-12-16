<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminWorkspaceTest extends TestCase
{
    use RefreshDatabase;
    private function user(string $role='super_admin'): User
    {
        return User::create(['name'=>'Admin','email'=>$role.'@example.invalid','password'=>Hash::make('admin-test-password'),'role'=>$role,'is_active'=>true]);
    }
    private function seedQuestions(): array
    {
        $topic=DB::table('public_practice_topics')->insertGetId(['path_hash'=>hash('sha256','grid'),'country'=>'Kuwait','certificate'=>'British','grade'=>'7','term'=>'1','subject'=>'Science','topic'=>'Energy','published'=>true,'created_at'=>now(),'updated_at'=>now()]);
        $ids=[];
        for($i=1;$i<=27;$i++)$ids[]=DB::table('public_practice_questions')->insertGetId(['topic_id'=>$topic,'category'=>'Energy','tags'=>'[]','type'=>'mcq','body'=>sprintf('Grid question %02d',$i),'options'=>'["A","B"]','correct_index'=>1,'points'=>$i,'published'=>$i%2===0,'created_at'=>now(),'updated_at'=>now()]);
        return [$topic,$ids];
    }
    public function test_full_width_server_pagination_filters_sort_and_assets(): void
    {
        [$topic,$ids]=$this->seedQuestions();
        $this->actingAs($this->user());
        $response=$this->get('/admin/practice?panel=questions&topic_id='.$topic)
            ->assertOk()->assertSee('container-fluid admin-main',false)->assertSee('assets/schoolpdf/vendor/bootstrap/bootstrap.rtl.min.css',false)->assertSee('admin-sidebar',false)
            ->assertSee('practice-question-grid',false)->assertSee('size_questions_page',false);
        $questions=$response->viewData('questions');
        $this->assertSame(10,$questions->perPage());
        $this->assertSame(27,$questions->total());
        $this->assertCount(10,$questions->items());
        $filtered=$this->get('/admin/practice?country=Kuwait&subject=Science&published=0&sort=points&direction=asc&size_questions_page=25')->assertOk()->viewData('questions');
        $this->assertSame(25,$filtered->perPage());$this->assertSame(14,$filtered->total());
        $this->assertSame($ids[0],(int)$filtered->items()[0]->id);
        $this->get('/admin/practice?sort=invalid')->assertRedirect();
        $this->assertSame(10,$this->get('/admin/practice?size_questions_page=999999')->assertOk()->viewData('questions')->perPage());
        $this->assertFileExists(public_path('assets/schoolpdf/vendor/bootstrap/bootstrap.rtl.min.css'));
        $this->assertFileExists(public_path('assets/schoolpdf/css/admin-workspace.css'));

    }
    public function test_bulk_actions_require_admin_validate_entire_selection_and_preserve_other_questions(): void
    {
        [$topic,$ids]=$this->seedQuestions();
        $url='/admin/practice/questions/bulk';
        $body=['action'=>'publish','question_ids'=>[$ids[0],$ids[2]]];
        $this->post($url,$body)->assertRedirect('/admin/login');
        $this->actingAs($this->user('viewer'))->post($url,$body)->assertForbidden();
        $this->actingAs($this->user())->postJson($url,['action'=>'publish','question_ids'=>[$ids[0],9999999]])->assertUnprocessable();
        $this->assertDatabaseHas('public_practice_questions',['id'=>$ids[0],'published'=>false]);
        $this->post($url,$body)->assertRedirect();
        foreach([$ids[0],$ids[2]] as $id)$this->assertDatabaseHas('public_practice_questions',['id'=>$id,'published'=>true]);
        $this->assertDatabaseHas('public_practice_questions',['id'=>$ids[4],'published'=>false]);
        $this->post($url,['action'=>'category','question_ids'=>[$ids[0]],'value'=>'New category'])->assertRedirect();
        $this->post($url,['action'=>'tag','question_ids'=>[$ids[0]],'value'=>'Revision'])->assertRedirect();
        $this->assertDatabaseHas('public_practice_questions',['id'=>$ids[0],'category'=>'New category']);
        $this->assertSame(['Revision'],json_decode(DB::table('public_practice_questions')->where('id',$ids[0])->value('tags'),true));
        $this->post($url,['action'=>'unpublish','question_ids'=>[$ids[0]]])->assertRedirect();
        $this->assertDatabaseHas('public_practice_questions',['id'=>$ids[0],'published'=>false]);
        $this->assertDatabaseHas('public_practice_topics',['id'=>$topic,'published'=>true]);
    }
    public function test_public_question_bank_filters_and_manual_duplicate_guard(): void
    {
        [$topic,$ids]=$this->seedQuestions();
        $this->actingAs($this->user());
        $response=$this->get('/admin/practice?category=Energy&country=Kuwait')->assertOk();
        $this->assertSame(27,$response->viewData('questions')->total());
        foreach(['country','certificate','grade','term','subject','topic','topic_id','category','tag','type','published','sort','direction'] as $name){
            $response->assertSee('<select name="'.$name.'"',false);
        }
        $data=['topic_id'=>$topic,'category'=>'Different','type'=>'mcq','body'=>'GRID  QUESTION 01','options'=>['A','B'],'correct_index'=>1,'points'=>1];
        $this->postJson('/admin/practice/questions',$data)->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->assertDatabaseCount('public_practice_questions',27);
        $data['body']='Genuinely new question';
        $this->post('/admin/practice/questions',$data)->assertRedirect();
        $this->assertDatabaseCount('public_practice_questions',28);
    }

}
