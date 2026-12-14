<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\HomeworkInteractiveQuestions;
use App\Services\HomeworkQuestionSpreadsheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class HomeworkInteractiveQuestionsTest extends TestCase {
    use RefreshDatabase;
    private array $temporary = [];

    protected function setUp(): void {
        parent::setUp();
        Storage::fake('local');
    }

    protected function tearDown(): void {
        foreach ($this->temporary as $path) @unlink($path);
        parent::tearDown();
    }

    private function teacher(): User {
        return User::create([
            'name'=>'Science Teacher','email'=>'matching-test@example.invalid',
            'password'=>Hash::make('LongTeacherPass123'),
            'role'=>'teacher','is_active'=>true,
        ]);
    }
    private function createQuestion(string $type,array $payload): int {
        $this->post('/teacher/questions',array_merge([
            'category'=>'Science','tags'=>'Grade 7, Unit 2',
            'type'=>$type,'body'=>'Interactive practice','points'=>6,
        ],$payload))->assertRedirect();
        return (int) DB::table('homework_bank_questions')->latest('id')->value('id');
    }
    private function validMatching(): array {
        return [
            'left_items'=>['H2O','CO2','NaCl','','','','',''],
            'right_items'=>['Water','Carbon dioxide','Salt','','','','',''],
        ];
    }
    private function validOrdering(): array {
        return [
            'order_items'=>['I wake up','I brush my teeth','I eat breakfast','I go to school',
                'I study','I return home','I do homework','I go to sleep'],
        ];
    }
    private static function column(int $zero): string {
        $result='';$index=$zero+1;
        while($index>0){$index--; $result=chr(65+($index%26)).$result; $index=intdiv($index,26);}
        return $result;
    }
    private function workbook(array $rows,bool $legacy=false): UploadedFile {
        $path=app(HomeworkQuestionSpreadsheet::class)->templateFile();
        $this->temporary[]=$path;
        $zip=new ZipArchive();
        $this->assertTrue($zip->open($path)===true);
        $headers=$legacy?HomeworkQuestionSpreadsheet::LEGACY_HEADERS:HomeworkQuestionSpreadsheet::HEADERS;
        array_unshift($rows,$headers);
        $xml='';
        foreach($rows as $idx=>$values) {
            $n=$idx+1;
            $xml.='<row r="'.$n.'">';
            foreach($values as $i=>$value) {
                if ($value===null||$value==='')continue;
                $col=self::column($i).$n;
                $xml.='<c r="'.$col.'" t="inlineStr"><is><t>'.
                    htmlspecialchars((string)$value,ENT_XML1|ENT_QUOTES,'UTF-8').
                    '</t></is></c>';
            }
            $xml.='</row>';
        }
        $original=$zip->getFromName('xl/worksheets/sheet1.xml');
        $start=strpos($original,'<sheetData>');
        $end=strpos($original,'</sheetData>');
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);
        $updated=substr($original,0,$start+strlen('<sheetData>')).$xml.substr($original,$end);
        $this->assertTrue($zip->addFromString('xl/worksheets/sheet1.xml',$updated));
        $this->assertTrue($zip->close());
        return new UploadedFile($path,'chatgpt-questions.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',null,true);
    }
    private function matchingRow(): array {
        $row=array_fill(0,36,'');
        $row[0]='Science';$row[1]='Grade 7, Unit 2';$row[2]='matching';
        $row[3]='Match formulas';$row[11]='6';
        $row[12]='H2O';$row[13]='CO2';$row[14]='NaCl';
        $row[20]='Water';$row[21]='Carbon dioxide';$row[22]='Salt';
        return $row;
    }
    private function orderingRow(): array {
        $row=array_fill(0,36,'');
        $row[0]='English';$row[2]='ordering';
        $row[3]='Order the 8 sentences';$row[11]='8';
        foreach($this->validOrdering()['order_items'] as $i=>$sentence)$row[28+$i]=$sentence;
        return $row;
    }

    public function test_excel_template_contains_all_four_types_and_aa_to_aj_columns(): void {
        $file=app(HomeworkQuestionSpreadsheet::class)->templateFile();
        $this->temporary[]=$file;
        $zip=new ZipArchive();
        $this->assertTrue($zip->open($file)===true);
        $sheet=$zip->getFromName('xl/worksheets/sheet1.xml');
        $examples=$zip->getFromName('xl/worksheets/sheet2.xml');
        $instructions=$zip->getFromName('xl/worksheets/sheet3.xml');
        $this->assertStringContainsString('r="Z1"',$sheet);
        $this->assertStringContainsString('r="AA1"',$sheet);
        $this->assertStringContainsString('r="AJ1"',$sheet);
        $this->assertStringContainsString('matching',$examples);
        $this->assertStringContainsString('ordering',$examples);
        $this->assertStringContainsString('CORRECT order',$instructions);
        $zip->close();
    }

    public function test_new_excel_import_previews_and_confirms_matching_and_ordering(): void {
        $teacher=$this->teacher();
        $this->actingAs($teacher)->post('/teacher/questions/import/preview',[
            'file'=>$this->workbook([$this->matchingRow(),$this->orderingRow()]),
        ])->assertRedirect('/teacher/questions/import/review');
        $this->assertDatabaseCount('homework_bank_questions',0);
        $this->get('/teacher/questions/import/review')->assertOk()
            ->assertSee('Match formulas')
            ->assertSee('Water')
            ->assertSee('Order the 8 sentences')
            ->assertSee('I go to sleep');
        $this->post('/teacher/questions/import/confirm')
            ->assertRedirect('/teacher?view=questions');
        $this->assertDatabaseCount('homework_bank_questions',2);
        $matched=DB::table('homework_bank_questions')->where('type','matching')->first();
        $ordered=DB::table('homework_bank_questions')->where('type','ordering')->first();
        $this->assertCount(3,json_decode($matched->answer_key,true));
        $this->assertCount(8,json_decode($ordered->answer_key,true));
        $options=json_decode($matched->options,true);
        $keys=json_decode($matched->answer_key,true);
        $this->assertSame('Water',$options['right'][$keys[0]]);
        $this->assertSame('Carbon dioxide',$options['right'][$keys[1]]);
        $this->assertSame('Salt',$options['right'][$keys[2]]);
        $orderedOptions=json_decode($ordered->options,true);
        $orderedKey=json_decode($ordered->answer_key,true);
        $this->assertSame($this->validOrdering()['order_items'],
            array_map(fn($i)=>$orderedOptions[$i],$orderedKey));
    }

    public function test_old_twelve_column_excel_still_imports_mcq(): void {
        $teacher=$this->teacher();
        $row=['Science','Unit 2','mcq','Which is a compound?',
            'Iron','Water','Gold','','','',2,2];
        $this->actingAs($teacher)->post('/teacher/questions/import/preview',[
            'file'=>$this->workbook([$row],true),
        ])->assertRedirect('/teacher/questions/import/review');
        $this->post('/teacher/questions/import/confirm')->assertRedirect();
        $this->assertDatabaseHas('homework_bank_questions',[
            'teacher_id'=>$teacher->id,'type'=>'mcq','body'=>'Which is a compound?',
            'correct_index'=>1,'answer_key'=>null,
        ]);
    }

    public function test_invalid_interactive_excel_blocks_all_rows_without_partial_import(): void {
        $teacher=$this->teacher();
        $bad=$this->matchingRow();$bad[21]='Water'; // Duplicate right answer
        $this->actingAs($teacher)->post('/teacher/questions/import/preview',[
            'file'=>$this->workbook([$this->orderingRow(),$bad]),
        ])->assertRedirect('/teacher/questions/import/review');
        $this->get('/teacher/questions/import/review')->assertOk()
            ->assertSee('Items must be distinct');
        $this->post('/teacher/questions/import/confirm')
            ->assertRedirect('/teacher/questions/import/review');
        $this->assertDatabaseCount('homework_bank_questions',0);
    }

    public function test_teacher_can_create_and_edit_matching_and_ordering(): void {
        $teacher=$this->teacher();
        $this->actingAs($teacher)->get('/teacher?view=questions&lang=en')
            ->assertOk()->assertSee('Match two columns')->assertSee('Put sentences in order');
        $matchingId=$this->createQuestion('matching',$this->validMatching());
        $orderingId=$this->createQuestion('ordering',$this->validOrdering());
        $this->assertDatabaseCount('homework_bank_questions',2);
        $this->get('/teacher/questions/'.$matchingId.'/edit')->assertOk()
            ->assertSee('Carbon dioxide');
        $this->patch('/teacher/questions/'.$matchingId,[
            'category'=>'Science','type'=>'matching','body'=>'Edit match',
            'points'=>6,'left_items'=>['H2O','CO2'],
            'right_items'=>['Water','Carbon dioxide'],
        ])->assertRedirect('/teacher?view=questions');
        $this->assertCount(2,json_decode(
            DB::table('homework_bank_questions')->find($matchingId)->answer_key,true));
        $this->get('/teacher/questions/'.$orderingId.'/edit')->assertOk()
            ->assertSee('I go to sleep');
    }

    public function test_mixed_homework_is_scored_with_exact_permutations_and_rejects_invalid_answers(): void {
        $teacher=$this->teacher();
        $this->actingAs($teacher);
        $matching=$this->createQuestion('matching',$this->validMatching());
        $ordering=$this->createQuestion('ordering',$this->validOrdering());
        $group=DB::table('homework_groups')->insertGetId([
            'teacher_id'=>$teacher->id,'name'=>'Science Class',
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        $this->post('/teacher/assignments',[
            'title'=>'Interactive Homework','group_id'=>$group,
            'question_ids'=>[$matching,$ordering],
        ])->assertRedirect();
        $assignment=DB::table('homework_assignments')->first();
        $this->post('/teacher/assignments/'.$assignment->id.'/publish')->assertRedirect();
        $student=DB::table('homework_students')->insertGetId([
            'group_id'=>$group,'name'=>'Learner',
            'login_code'=>'SPINTERACT123','password'=>Hash::make('StudentPass123'),
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        $login=$this->postJson('/api/v1/homework/login',[
            'code'=>'SPINTERACT123','password'=>'StudentPass123','platform'=>'android',
        ])->assertOk();
        $token=$login->json('token');
        $detail='/api/v1/homework/assignments/'.$assignment->id;
        $this->withToken($token)->getJson($detail)->assertStatus(426)
            ->assertJsonPath('message','APP_UPDATE_REQUIRED_FOR_INTERACTIVE_HOMEWORK');
        $this->withHeader('X-SchoolPDF-Question-Types','2');
        $pre=$this->withToken($token)->getJson($detail)->assertOk()->json();
        foreach($pre['questions'] as $q){
            $this->assertArrayNotHasKey('answer_key',$q);
            $this->assertArrayNotHasKey('correct_index',$q);
        }
        $items=DB::table('homework_items')->where('assignment_id',$assignment->id)->orderBy('sort_order')->get();
        $answers=[];
        foreach($items as $item)$answers[(string)$item->id]=json_decode($item->answer_key,true);
        $url=$detail.'/submit';
        $bad=$answers;
        $bad[(string)$items[0]->id]=[0,0,0];
        $this->withToken($token)->postJson($url,['answers'=>$bad])->assertStatus(422);
        $this->assertDatabaseCount('homework_submissions',0);
        $this->withToken($token)->postJson($url,['answers'=>$answers])->assertCreated()
            ->assertJsonPath('score',12)->assertJsonPath('total',12);
        $this->assertDatabaseCount('homework_submissions',1);
        $this->assertDatabaseCount('homework_submission_attempts',1);
        $after=$this->withToken($token)->getJson($detail)->assertOk()->json();
        $this->assertCount(2,$after['questions']);
        foreach($after['questions'] as $q)$this->assertArrayHasKey('answer_key',$q);
        $this->assertSame(12,$after['submitted']['score']);
    }

    public function test_matching_key_grades_only_complete_bijection(): void {
        $details=HomeworkInteractiveQuestions::compose('matching',[
            'left_items'=>['Egypt','Kuwait'],
            'right_items'=>['Cairo','Kuwait City'],
        ]);
        $item=(object)[
            'type'=>'matching','options'=>$details['options'],
            'answer_key'=>$details['answer_key'],'points'=>5,'correct_index'=>0,
        ];
        $correct=json_decode($details['answer_key'],true);
        $this->assertSame(5,HomeworkInteractiveQuestions::awarded($item,$correct));
        $this->assertSame(0,HomeworkInteractiveQuestions::awarded($item,array_reverse($correct)));
        try {
            HomeworkInteractiveQuestions::awarded($item,[0,0]);
            $this->fail('Duplicate indices must be rejected');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
    }
    public function test_matching_awards_proportional_points_without_rounding_to_zero(): void {
        $fields=HomeworkInteractiveQuestions::compose('matching',[
            'left_items'=>['A','B','C','D','E','F','G','H'],
            'right_items'=>['1','2','3','4','5','6','7','8'],
        ]);
        $question=(object)[
            'type'=>'matching','options'=>$fields['options'],
            'answer_key'=>$fields['answer_key'],'points'=>1,'correct_index'=>0,
        ];
        $correct=json_decode($fields['answer_key'],true);
        $this->assertSame(1,HomeworkInteractiveQuestions::awarded($question,$correct));
        // Two incorrect pairs must not wipe out six correct matches.
        $partial=$correct;
        [$partial[6],$partial[7]]=[$partial[7],$partial[6]];
        $this->assertSame(0.75,HomeworkInteractiveQuestions::awarded($question,$partial));
        $this->assertSame([
            'correct_pairs'=>6,'total_pairs'=>8,'awarded'=>0.75,'possible'=>1,
        ],HomeworkInteractiveQuestions::matchingBreakdown($question,$partial));
        $other=$correct;
        [$other[0],$other[1],$other[2]]=[$other[1],$other[2],$other[0]];
        $this->assertSame(0.63,HomeworkInteractiveQuestions::awarded($question,$other));
        $this->assertSame(0,HomeworkInteractiveQuestions::awarded($question,array_reverse($correct)));
    }

    public function test_matching_partial_credit_is_persisted_across_retake_and_web_mobile_reviews(): void {
        $teacher=$this->teacher();
        $this->actingAs($teacher);
        $matching=$this->createQuestion('matching',[
            'left_items'=>['A','B','C','D'],
            'right_items'=>['1','2','3','4'],
            'points'=>1,
        ]);
        $group=DB::table('homework_groups')->insertGetId([
            'teacher_id'=>$teacher->id,'name'=>'Mathematics Grade 7',
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        $this->post('/teacher/assignments',[
            'title'=>'Match exercise','group_id'=>$group,
            'question_ids'=>[$matching],'allow_retakes'=>1,
        ])->assertRedirect();
        $assignment=DB::table('homework_assignments')->where('title','Match exercise')->first();
        $this->post('/teacher/assignments/'.$assignment->id.'/publish')->assertRedirect();
        $student=DB::table('homework_students')->insertGetId([
            'group_id'=>$group,'name'=>'Student',
            'login_code'=>'SPMATCH123','password'=>Hash::make('StudentPass123'),
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        $token=$this->postJson('/api/v1/homework/login',[
            'code'=>'SPMATCH123','password'=>'StudentPass123','platform'=>'android',
        ])->json('token');
        $this->withHeader('X-SchoolPDF-Question-Types','2');
        $item=DB::table('homework_items')->where('assignment_id',$assignment->id)->first();
        $correct=json_decode($item->answer_key,true);
        $partial=$correct;
        [$partial[0],$partial[1]]=[$partial[1],$partial[0]];
        $uri='/api/v1/homework/assignments/'.$assignment->id;
        $this->withToken($token)->postJson($uri.'/submit',[
            'answers'=>[(string)$item->id=>$partial]
        ])->assertCreated()->assertJsonPath('score',0.5)->assertJsonPath('total',1);
        $first=$this->withToken($token)->getJson($uri)->assertOk();
        $first->assertJsonPath('submitted.score',0.5)
            ->assertJsonPath('matching_breakdown.'.$item->id.'.correct_pairs',2)
            ->assertJsonPath('matching_breakdown.'.$item->id.'.awarded',0.5);
        $this->assertSame(0.5,(float)DB::table('homework_submission_attempts')->where('attempt_number',1)->value('score'));
        $this->withToken($token)->postJson($uri.'/submit',[
            'answers'=>[(string)$item->id=>$correct]
        ])->assertCreated()->assertJsonPath('score',1)->assertJsonPath('attempt_number',2);
        $this->withToken($token)->getJson($uri)->assertOk()
            ->assertJsonPath('attempts.0.score',0.5)
            ->assertJsonPath('attempts.1.score',1)
            ->assertJsonPath('attempts_count',2)
            ->assertJsonPath('best_score',1);
        $this->assertSame(0.5,(float)DB::table('homework_submission_attempts')->where('attempt_number',1)->value('score'));
        $this->assertSame(1.0,(float)DB::table('homework_submissions')->value('score'));
        $this->post('/student/login',['code'=>'SPMATCH123','password'=>'StudentPass123'])
            ->assertRedirect('/student');
        $this->withHeader('Authorization','');
        $this->get('/student/homework/'.$assignment->id)->assertOk()
            ->assertSee('الأزواج الصحيحة')->assertSee('سجل محاولاتك السابقة');
    }

}
