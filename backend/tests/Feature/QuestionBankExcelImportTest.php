<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\HomeworkQuestionSpreadsheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class QuestionBankExcelImportTest extends TestCase {
    use RefreshDatabase;

    private array $temp = [];

    protected function setUp(): void {
        parent::setUp();
        Storage::fake('local');
    }
    protected function tearDown(): void {
        foreach ($this->temp as $name) @unlink($name);
        parent::tearDown();
    }
    private function teacher(string $email = 'teacher@example.test'): User {
        return User::create([
            'name' => 'Teacher', 'email' => $email,
            'password' => Hash::make('NotARealTeacherPass123'),
            'role' => 'teacher', 'is_active' => true,
        ]);
    }
    /** Makes a real XLSX from the public sample, modifying only Questions sheet. */
    private function workbook(array $questions, bool $formula = false, bool $academic = false): UploadedFile {
        $path = app(HomeworkQuestionSpreadsheet::class)->templateFile($academic);
        $this->temp[] = $path;
        $z = new ZipArchive();
        $this->assertTrue($z->open($path) === true);
        $original = $z->getFromName('xl/worksheets/sheet1.xml');
        $xml = '';
        foreach ($questions as $index => $values) {
            $row = $index + 2;
            $xml .= '<row r="'.$row.'">';
            foreach ($values as $col => $value) {
                if ($value === null || $value === '') continue;
                $ref = chr(65 + $col).$row;
                if ($formula && $index === 0 && $col === 3) {
                    $xml .= '<c r="'.$ref.'"><f>1+2</f><v>3</v></c>';
                } else {
                    $xml .= '<c r="'.$ref.'" t="inlineStr"><is><t>'.
                        htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8').
                        '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $this->assertTrue($z->addFromString('xl/worksheets/sheet1.xml',
            str_replace('</sheetData>', $xml.'</sheetData>', $original)));
        $this->assertTrue($z->close());
        return new UploadedFile($path, 'questions.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
    private function goodRows(): array {
        return [
            ['Science','Grade 7, Unit 2','mcq','Which of these is a compound?',
             'Oxygen','Water','Iron','Hydrogen','','',2,2],
            ['العلوم','الصف السابع، الوحدة 2','true_false','الماء مادة نقية.',
             'صح','خطأ','','','','',1,1],
        ];
    }

    public function test_template_is_downloadable_only_by_teacher_and_sample_has_separate_sheet(): void {
        $this->get('/teacher/questions/import/template')->assertRedirect('/teacher/login');
        $teacher = $this->teacher();
        $this->actingAs($teacher)->get('/teacher/questions/import/template')
            ->assertOk()->assertDownload('SchoolPDF-QuestionBank-Template.xlsx');
        $file = app(HomeworkQuestionSpreadsheet::class)->templateFile();
        $this->temp[] = $file;
        $z = new ZipArchive();
        $this->assertTrue($z->open($file) === true);
        $this->assertStringContainsString('Questions', $z->getFromName('xl/workbook.xml'));
        $this->assertStringContainsString('Examples', $z->getFromName('xl/workbook.xml'));
        $this->assertStringContainsString('Instructions', $z->getFromName('xl/workbook.xml'));
        $this->assertStringContainsString('Which of these is a compound?',
            $z->getFromName('xl/worksheets/sheet2.xml'));
        $z->close();
        $admin = $this->teacher('admin@example.test');
        $admin->update(['role' => 'super_admin']);
        $this->actingAs($admin)->get('/teacher/questions/import/template')->assertForbidden();
    }

    public function test_question_bank_tab_has_download_sample_and_upload_buttons_for_teacher(): void {
        $teacher = $this->teacher();
        $this->actingAs($teacher)->get('/teacher?view=questions&lang=en')
            ->assertOk()
            ->assertSee('Download Excel sample (.xlsx)')
            ->assertSee(route('homework.questions.import.template'))
            ->assertSee(route('homework.questions.import.preview'))
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('type="file" name="file"', false)
            ->assertSee('Preview questions');
        $this->actingAs($teacher)->get('/teacher?view=questions&lang=ar')
            ->assertOk()
            ->assertSee('تحميل نموذج Excel (.xlsx)')
            ->assertSee('معاينة الأسئلة قبل الحفظ');
    }

    public function test_teacher_previews_then_atomically_imports_mcq_and_true_false_from_excel(): void {
        $teacher = $this->teacher();
        $this->actingAs($teacher)->post('/teacher/questions/import/preview',
            ['file' => $this->workbook($this->goodRows())])
            ->assertRedirect('/teacher/questions/import/review');
        $this->assertDatabaseCount('homework_bank_questions', 0);
        $this->get('/teacher/questions/import/review')->assertOk()
            ->assertSee('Which of these is a compound?')
            ->assertSee('الماء مادة نقية.')
            ->assertSee('2 — Water');
        $this->post('/teacher/questions/import/confirm')->assertRedirect('/teacher?view=questions');
        $this->assertDatabaseCount('homework_bank_questions', 2);
        $q = DB::table('homework_bank_questions')->where('teacher_id', $teacher->id)
            ->where('type', 'mcq')->first();
        $this->assertSame(1, (int) $q->correct_index); // Excel's 2 is DB's 0-based 1
        $this->assertSame(['Grade 7','Unit 2'], json_decode($q->tags, true));
        $this->assertSame(2, (int) $q->points);
        $this->post('/teacher/questions/import/confirm')
            ->assertRedirect('/teacher?view=questions');
        $this->assertDatabaseCount('homework_bank_questions', 2);
    }

    public function test_invalid_answer_blocks_entire_file_until_corrected(): void {
        $teacher = $this->teacher();
        $rows = $this->goodRows();
        $rows[1][10] = 8;
        $this->actingAs($teacher)->post('/teacher/questions/import/preview',
            ['file' => $this->workbook($rows)])
            ->assertRedirect('/teacher/questions/import/review');
        $this->get('/teacher/questions/import/review')->assertOk()
            ->assertSee('correct_option must be 1 through');
        $this->post('/teacher/questions/import/confirm')->assertRedirect('/teacher/questions/import/review');
        $this->assertDatabaseCount('homework_bank_questions', 0);
    }

    public function test_formulas_are_rejected_and_never_evaluated_or_imported(): void {
        $teacher = $this->teacher();
        $this->actingAs($teacher)->post('/teacher/questions/import/preview',
            ['file' => $this->workbook($this->goodRows(), true)])
            ->assertRedirect('/teacher/questions/import/review');
        $this->get('/teacher/questions/import/review')
            ->assertOk()->assertSee('Formulas are not permitted');
        $this->post('/teacher/questions/import/confirm')->assertRedirect('/teacher/questions/import/review');
        $this->assertDatabaseCount('homework_bank_questions', 0);
    }

    public function test_duplicate_question_in_same_bank_blocks_import_without_partial_save(): void {
        $teacher = $this->teacher();
        $now = now();
        DB::table('homework_bank_questions')->insert([
            'teacher_id' => $teacher->id, 'category' => 'Science',
            'tags' => '[]', 'type' => 'mcq',
            'body' => 'Which of these is a compound?',
            'options' => '["Oxygen","Water"]', 'correct_index' => 1,
            'points' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->actingAs($teacher)->post('/teacher/questions/import/preview',
            ['file' => $this->workbook($this->goodRows())])
            ->assertRedirect('/teacher/questions/import/review');
        $this->get('/teacher/questions/import/review')->assertOk()
            ->assertSee('Already present in your bank');
        $this->post('/teacher/questions/import/confirm')
            ->assertRedirect('/teacher/questions/import/review');
        $this->assertDatabaseCount('homework_bank_questions', 1);
    }

    public function test_cross_teacher_session_cannot_review_or_confirm_private_import(): void {
        $teacher = $this->teacher();
        $other = $this->teacher('other@example.test');
        $this->actingAs($teacher)->post('/teacher/questions/import/preview',
            ['file' => $this->workbook($this->goodRows())])
            ->assertRedirect('/teacher/questions/import/review');
        $this->actingAs($other)->get('/teacher/questions/import/review')
            ->assertRedirect('/teacher?view=questions');
        $this->post('/teacher/questions/import/confirm')
            ->assertRedirect('/teacher?view=questions');
        $this->assertDatabaseCount('homework_bank_questions', 0);
    }

    public function test_cancel_removes_encrypted_staging_and_upload_is_restricted(): void {
        $teacher = $this->teacher();
        $this->actingAs($teacher)->post('/teacher/questions/import/preview',
            ['file' => UploadedFile::fake()->createWithContent('wrong.xlsx', 'not a ZIP')])
            ->assertSessionHasErrors('file');
        $this->post('/teacher/questions/import/preview',
            ['file' => $this->workbook($this->goodRows())])
            ->assertRedirect('/teacher/questions/import/review');
        $this->assertCount(1, Storage::disk('local')->allFiles('teacher-question-imports/'.$teacher->id));
        $this->post('/teacher/questions/import/cancel')->assertRedirect('/teacher?view=questions');
        $this->assertSame([], Storage::disk('local')->allFiles('teacher-question-imports/'.$teacher->id));
        $this->assertDatabaseCount('homework_bank_questions', 0);
    }
    public function test_repeat_workbook_and_manual_duplicate_are_rejected_across_categories(): void {
        $teacher=$this->teacher();
        $this->actingAs($teacher)->post('/teacher/questions/import/preview',['file'=>$this->workbook($this->goodRows())])->assertRedirect();
        $this->post('/teacher/questions/import/confirm')->assertRedirect('/teacher?view=questions');
        $this->post('/teacher/questions/import/preview',['file'=>$this->workbook($this->goodRows())])->assertRedirect();
        $this->get('/teacher/questions/import/review')->assertOk()->assertSee('Already present in your bank');
        $this->post('/teacher/questions/import/confirm')->assertRedirect('/teacher/questions/import/review');
        $data=['category'=>'Other','type'=>'mcq','body'=>'WHICH  of these is a compound?', 'options'=>['Water','Iron'],'correct_index'=>0,'points'=>1];
        $this->postJson('/teacher/questions',$data)->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->assertDatabaseCount('homework_bank_questions',2);
        $other=$this->teacher('independent@example.test');
        $this->actingAs($other)->post('/teacher/questions',$data)->assertRedirect();
        $this->assertDatabaseCount('homework_bank_questions',3);
    }
    public function test_duplicate_rows_in_same_workbook_even_with_different_category(): void {
        $teacher=$this->teacher();
        $rows=$this->goodRows();
        $duplicate=$rows[0];$duplicate[0]='Other';$duplicate[3]='Which  of these is a compound?';
        $rows[]=$duplicate;
        $this->actingAs($teacher)->post('/teacher/questions/import/preview',['file'=>$this->workbook($rows)])->assertRedirect();
        $this->get('/teacher/questions/import/review')->assertOk()->assertSee('Duplicate of row');
        $this->post('/teacher/questions/import/confirm')->assertRedirect('/teacher/questions/import/review');
        $this->assertDatabaseCount('homework_bank_questions',0);
    }

    public function test_public_excel_reupload_and_manual_then_import_are_rejected(): void {
        $admin=$this->teacher('public-admin@example.test');
        $admin->update(['role'=>'super_admin']);
        $this->actingAs($admin);
        $row=array_merge(['Kuwait','IGCSE','7','1','Science','Chemistry'],$this->goodRows()[0]);
        $this->post('/admin/practice/import/preview',['file'=>$this->workbook([$row],false,true)])->assertRedirect();
        $this->post('/admin/practice/import/confirm')->assertRedirect();
        $this->assertDatabaseCount('public_practice_questions',1);
        $row[5]='New topic';$row[6]='New category';$row[9]='WHICH  OF THESE IS A COMPOUND?';
        $this->post('/admin/practice/import/preview',['file'=>$this->workbook([$row],false,true)])->assertRedirect();
        $this->get('/admin/practice/import/review')->assertOk()->assertSee('Already present in the public question bank');
        $this->postJson('/admin/practice/import/confirm')->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('public_practice_questions',1);
        $topic=(int)DB::table('public_practice_topics')->value('id');
        $this->post('/admin/practice/questions',['topic_id'=>$topic,'category'=>'Science','type'=>'mcq','body'=>'New manual question','options'=>['A','B'],'correct_index'=>0,'points'=>1])->assertRedirect();
        $this->assertDatabaseCount('public_practice_questions',2);
        $row[9]='New manual  question';
        $this->post('/admin/practice/import/preview',['file'=>$this->workbook([$row],false,true)])->assertRedirect();
        $this->get('/admin/practice/import/review')->assertOk()->assertSee('Already present in the public question bank');
        $this->assertDatabaseCount('public_practice_questions',2);
    }
    public function test_manual_edit_cannot_duplicate_an_existing_question(): void {
        $teacher=$this->teacher();
        $this->actingAs($teacher);
        $data=['category'=>'Science','type'=>'mcq','body'=>'Question A','options'=>['A','B'],'correct_index'=>0,'points'=>1];
        $this->post('/teacher/questions',$data)->assertRedirect();
        $data['body']='Question B';
        $this->post('/teacher/questions',$data)->assertRedirect();
        $id=DB::table('homework_bank_questions')->where('body','Question B')->value('id');
        $data['body']='Question  A';
        $this->patchJson('/teacher/questions/'.$id,$data)->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->assertDatabaseHas('homework_bank_questions',['id'=>$id,'body'=>'Question B']);
        $this->assertDatabaseCount('homework_bank_questions',2);
    }


    public function test_sequential_public_imports_do_not_share_the_login_or_preview_rate_limit(): void {
        $admin=$this->teacher('bulk-import@example.test');
        $admin->update(['role'=>'super_admin']);
        $this->actingAs($admin);
        for($i=0;$i<7;$i++){
            $row=array_merge(['Kuwait','IGCSE','7','1','Science','Chemistry'],$this->goodRows()[0]);
            $row[9]='Distinct import question number '.$i;
            $this->post('/admin/practice/import/preview',['file'=>$this->workbook([$row],false,true)])->assertRedirect('/admin/practice/import/review');
            $this->post('/admin/practice/import/confirm')->assertRedirect('/admin/practice');
        }
        $this->assertDatabaseCount('public_practice_questions',7);
        $this->assertDatabaseCount('public_practice_topics',1);
        $this->get('/admin/practice/content?country=Kuwait&group=subject')
            ->assertOk()->assertViewHas('summary',fn($s)=>(int)$s->total===7&&(int)$s->live===0);
        $this->get('/admin/practice')->assertOk()->assertViewHas('bankTotals',fn($s)=>(int)$s->total===7);
    }
}
