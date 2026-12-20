<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\HomeworkQuestionSpreadsheet;
use App\Services\QuestionBankDuplicates;
use App\Services\PublicPracticeLandingStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class QuestionBankDomainIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_and_landing_exclude_private_and_unpublished_content(): void
    {
        DB::table('public_practice_settings')->update(['enabled'=>true]);
        $teacher=User::create(['name'=>'Private Teacher','email'=>'isolation@example.invalid','password'=>Hash::make('test-password'),'role'=>'teacher','is_active'=>true]);
        $this->actingAs($teacher)->post('/teacher/questions',[
            'category'=>'PrivateCategoryXYZ','tags'=>'PrivateTagXYZ','type'=>'mcq','body'=>'PrivateBodyXYZ',
            'options'=>['A','B'],'correct_index'=>0,'points'=>1,
        ])->assertRedirect();
        $makeTopic=function($label,$published){
            return DB::table('public_practice_topics')->insertGetId([
                'path_hash'=>hash('sha256',$label),'country'=>'Kuwait','certificate'=>'IGCSE','grade'=>'Grade 7',
                'term'=>'Term 1','subject'=>$label,'topic'=>$label,'published'=>$published,'created_at'=>now(),'updated_at'=>now(),
            ]);
        };
        $makeQuestion=function($id,$body,$published){
            DB::table('public_practice_questions')->insert([
                'topic_id'=>$id,'category'=>'PublicCategoryXYZ','tags'=>'["PublicTagXYZ"]','type'=>'mcq','body'=>$body,
                'options'=>'["A","B"]','correct_index'=>0,'points'=>1,'published'=>$published,'created_at'=>now(),'updated_at'=>now(),
            ]);
        };
        $public=$makeTopic('PublicSubjectXYZ',true);
        $makeQuestion($public,'PublicBodyXYZ',true);
        $makeQuestion($public,'DraftQuestionXYZ',false);
        $makeQuestion($makeTopic('DraftSubjectXYZ',false),'HiddenBodyXYZ',true);
        $this->assertSame(1,PublicPracticeLandingStats::read()['questions']);
        $this->get('/')->assertOk()->assertSee('id="practice-statistics"',false)->assertSee('PublicSubjectXYZ')->assertDontSee('DraftSubjectXYZ')->assertDontSee('PrivateTagXYZ');
        $this->get('/en')->assertOk()->assertSee('PublicSubjectXYZ')->assertDontSee('PrivateCategoryXYZ');
        $this->getJson('/api/v1/practice/catalog?browse=1')->assertOk()->assertJsonPath('total_questions',1)->assertJsonMissing(['topic'=>'DraftSubjectXYZ'])->assertJsonMissing(['topic'=>'PrivateCategoryXYZ']);
        $this->get('/teacher?view=questions')->assertOk()->assertSee('PrivateTagXYZ')->assertDontSee('PublicTagXYZ')->assertDontSee('PublicCategoryXYZ');
        $this->assertSame([],QuestionBankDuplicates::rows([['type'=>'mcq','body'=>'PrivateBodyXYZ']]));
        $this->assertSame([],QuestionBankDuplicates::rows([['type'=>'mcq','body'=>'PublicBodyXYZ']],$teacher->id));
        DB::table('public_practice_settings')->update(['enabled'=>false]);
        $this->get('/')->assertOk()->assertDontSee('id="practice-statistics"',false);
    }

    public function test_scoped_templates_cannot_be_uploaded_to_other_bank(): void
    {
        $sheet=new HomeworkQuestionSpreadsheet();
        foreach (['practice'=>'homework','homework'=>'practice'] as $source=>$target) {
            $path=$sheet->templateFile(true,$source);
            try {
                $sheet->parse(new UploadedFile($path,'questions.xlsx',null,null,true),$target);
                $this->fail('Cross-bank workbook must be rejected before parsing rows.');
            } catch (ValidationException $e) {
                $this->assertStringContainsString('Wrong question bank template',$e->errors()['file'][0]);
            } finally {
                @unlink($path);
            }
        }
    }
}
