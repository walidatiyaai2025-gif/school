<?php
namespace Tests\Feature;

use App\Services\PublicPracticeReports;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicPracticeReportsTest extends TestCase
{
    use RefreshDatabase;
    public function test_topic_scope_weighted_scores_and_completion_cohort(): void
    {
        $student=DB::table('public_practice_students')->insertGetId(['email_hash'=>hash('sha256','a'),'email_encrypted'=>Crypt::encryptString('a@example.invalid'),'verified_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        $topics=[];
        foreach(['Energy','Motion'] as $name)$topics[]=DB::table('public_practice_topics')->insertGetId(['path_hash'=>hash('sha256',$name),'country'=>'Kuwait','certificate'=>'British','grade'=>'7','term'=>'1','subject'=>'Science','topic'=>$name,'published'=>true]);
        foreach([['2026-01-01','2026-01-02',3],['2026-01-02',null,null],['2026-01-03','2026-01-04',3]] as [$created,$submitted,$score]){
            $a=DB::table('public_practice_attempts')->insertGetId(['student_id'=>$student,'request_id'=>(string)Str::uuid(),'curriculum'=>'{}','score'=>$score,'total'=>5,'created_at'=>$created.' 10:00:00','submitted_at'=>$submitted?$submitted.' 10:00:00':null]);
            foreach($topics as $i=>$topic)DB::table('public_practice_items')->insert(['attempt_id'=>$a,'topic_id'=>$topic,'body'=>'Q'.$i,'type'=>'mcq','options'=>'["A","B"]','correct_index'=>0,'points'=>$i===0?2:3,'earned'=>$submitted?($i===0?0:3):null,'sort_order'=>$i]);
        }
        $report=app(PublicPracticeReports::class);
        $filters=['topic'=>'Energy','from'=>'2026-01-01','to'=>'2026-01-03','group'=>'topic'];
        $s=$report->summary($filters);
        $this->assertSame(1,$s['students']);$this->assertSame(1,$s['attempts']);$this->assertSame(1,$s['answers']);
        $this->assertSame(0.0,$s['average']);$this->assertSame(3,$s['started']);$this->assertSame(1,$s['cohort_completed']);
        $this->assertSame(33.33,$s['completion']);$this->assertSame(0,$s['returning_students']);$this->assertNull($s['change_pp']);
        $row=$report->grouped($filters)->first();$this->assertSame('Energy',$row->topic);$this->assertSame(1,(int)$row->answers);
        $filters['topic']='Motion';$this->assertSame(100.0,$report->summary($filters)['average']);
        unset($filters['topic']);$this->assertSame(60.0,$report->summary($filters)['average']);
        $filters['to']='2026-01-04';$this->assertSame(1,$report->summary($filters)['returning_students']);
        $this->assertSame(100.0,$report->summary($filters)['return_rate']);
        $filters['sort']='weakest';$this->assertSame('Energy',$report->grouped($filters)->first()->topic);
        $filters['sort']='strongest';$this->assertSame('Motion',$report->grouped($filters)->first()->topic);
        $this->get('/admin/practice/reports')->assertRedirect('/admin/login');
        $admin=\App\Models\User::create(['name'=>'Admin','email'=>'admin@example.invalid','password'=>\Illuminate\Support\Facades\Hash::make('secret123'),'role'=>'super_admin','is_active'=>true]);
        $this->actingAs($admin)->get('/admin/practice/reports?group=topic&topic=Energy')->assertOk()->assertSee('Energy');
        $this->get('/admin/practice/reports/export?group=topic')->assertOk()->assertDownload('SchoolPDF-Public-Practice-Report.csv');
    }
}
