<?php

namespace App\Http\Controllers\Admin;

use App\Services\HomeworkQuestionFields;
use App\Services\PublicPracticeAchievement;
use App\Services\PublicPracticeIdentity;
use App\Services\PublicPracticeTopics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

final class PublicPracticeAdminController
{
    public function index(Request $r)
    {
        $settings=DB::table('public_practice_settings')->where('id',1)->first();
        $topics=DB::table('public_practice_topics')->orderBy('country')->orderBy('subject')->orderBy('topic')->paginate(30,['*'],'topics_page');
        $questions=DB::table('public_practice_questions as q')->join('public_practice_topics as t','t.id','=','q.topic_id')
            ->select('q.*','t.country','t.certificate','t.grade','t.term','t.subject','t.topic');
        $filter=$r->validate(['q'=>'nullable|string|max:120','topic_id'=>'nullable|integer|min:1']);
        if(!empty($filter['q']))$questions->where(fn($q)=>$q->where('q.body','like','%'.$filter['q'].'%')->orWhere('q.category','like','%'.$filter['q'].'%')->orWhere('q.tags','like','%'.$filter['q'].'%'));
        if(!empty($filter['topic_id']))$questions->where('q.topic_id',$filter['topic_id']);
        $questions=$questions->orderByDesc('q.id')->paginate(30,['*'],'questions_page')->withQueryString();
        return view('admin.public-practice',compact('settings','topics','questions'));
    }
    public function settings(Request $r)
    {
        $data=$r->validate(['enabled'=>'required|boolean','privacy_review'=>'nullable|accepted']);
        if($r->boolean('enabled')&&!$r->boolean('privacy_review'))
            throw ValidationException::withMessages(['privacy_review'=>'Complete and confirm the privacy, child consent, mail delivery and store review before enabling.']);
        DB::table('public_practice_settings')->where('id',1)->update(['enabled'=>$data['enabled']]);
        return back()->with('ok','Practice availability saved.');
    }
    public function achievementSettings(Request $r)
    {
        $data=$r->validate(['review_below'=>'required|integer|min:1|max:99','strong_at'=>'required|integer|gt:review_below|max:100','minimum_topic_sample'=>'required|integer|min:1|max:100','daily_goal'=>'required|integer|min:1|max:100']);
        DB::table('public_practice_settings')->where('id',1)->update($data);
        return back()->with('ok','Achievement settings saved.');
    }
    public function topic(Request $r)
    {
        $rules=array_fill_keys(PublicPracticeTopics::FIELDS,'required|string|max:120');
        PublicPracticeTopics::resolve($r->validate($rules));
        return back()->with('ok','Draft topic created.');
    }
    public function publishTopic(Request $r,int $topic)
    {
        $data=$r->validate(['published'=>'required|boolean']);
        abort_unless(DB::table('public_practice_topics')->where('id',$topic)->exists(),404);
        DB::table('public_practice_topics')->where('id',$topic)->update(['published'=>$data['published'],'updated_at'=>now()]);
        return back()->with('ok','Topic status updated.');
    }
    public function question(Request $r,HomeworkQuestionFields $fields)
    {
        $data=$r->validate(['topic_id'=>'required|integer|exists:public_practice_topics,id']);
        $question=$fields->validate($r);
        DB::table('public_practice_questions')->insert($question+['topic_id'=>$data['topic_id'],'published'=>false,'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('ok','Draft question created.');
    }
    public function publishQuestion(Request $r,int $question)
    {
        $data=$r->validate(['published'=>'required|boolean']);
        abort_unless(DB::table('public_practice_questions')->where('id',$question)->exists(),404);
        DB::table('public_practice_questions')->where('id',$question)->update(['published'=>$data['published'],'updated_at'=>now()]);
        return back()->with('ok','Question status updated.');
    }
    public function publishAll(Request $r,int $topic)
    {
        $data=$r->validate(['published'=>'required|boolean']);
        DB::transaction(function()use($topic,$data){
            abort_unless(DB::table('public_practice_topics')->where('id',$topic)->lockForUpdate()->first(),404);
            DB::table('public_practice_questions')->where('topic_id',$topic)->update(['published'=>$data['published'],'updated_at'=>now()]);
            DB::table('public_practice_topics')->where('id',$topic)->update(['published'=>$data['published'],'updated_at'=>now()]);
        });
        return back()->with('ok','Topic and questions status updated.');
    }
    public function students(Request $r)
    {
        $data=$r->validate(['email'=>'nullable|email:rfc|max:254']);
        $query=DB::table('public_practice_students as s');
        if(!empty($data['email']))$query->where('s.email_hash',PublicPracticeIdentity::emailHash($data['email']));
        $attempts=DB::table('public_practice_attempts')->whereNotNull('submitted_at')->groupBy('student_id')
            ->selectRaw('student_id, COUNT(*) as attempts, SUM(score) as score, SUM(total) as total');
        $students=$query->leftJoinSub($attempts,'a',fn($j)=>$j->on('a.student_id','=','s.id'))
            ->select('s.id','s.email_encrypted','s.verified_at','a.attempts','a.score','a.total')
            ->orderByDesc('s.id')->paginate(30)->withQueryString();
        foreach($students as $s)$s->email=Crypt::decryptString($s->email_encrypted);
        $summary=[
            'students'=>DB::table('public_practice_students')->count(),
            'attempts'=>DB::table('public_practice_attempts')->whereNotNull('submitted_at')->count(),
            'topics'=>DB::table('public_practice_topics')->where('published',true)->count(),
        ];
        return response()->view('admin.public-practice-students',compact('students','summary'))->header('Cache-Control','no-store, private');
    }
    public function student(int $student,PublicPracticeAchievement $achievement)
    {
        $profile=DB::table('public_practice_students')->find($student)?:abort(404);
        $email=Crypt::decryptString($profile->email_encrypted);
        $report=$achievement->forStudent($student);
        return response()->view('admin.public-practice-student',compact('email','report','student'))->header('Cache-Control','no-store, private');
    }
    public function exportStudent(int $student,PublicPracticeAchievement $achievement)
    {
        abort_unless(DB::table('public_practice_students')->where('id',$student)->exists(),404);
        $report=$achievement->forStudent($student);
        return response()->streamDownload(function()use($report){
            $out=fopen('php://output','w');
            fwrite($out,"\xEF\xBB\xBF");
            // Neutralize spreadsheet formulas even when user-authored curriculum text is exported.
            $write=function(array $row)use($out){
                $safe=array_map(fn($v)=>is_string($v)&&preg_match('/^[\s\p{Cf}]*[=+@-]/u',$v)?"'".$v:$v,$row);
                fputcsv($out,$safe,',','"','');
            };
            $write(['Section','Country','Curriculum','Grade','Term','Subject','Topic','Questions','Earned','Possible','Percent','Date']);
            foreach($report['topics'] as $t)$write(['Topic',$t['country'],$t['certificate'],$t['grade'],$t['term'],$t['subject'],$t['topic'],$t['questions'],$t['earned'],$t['possible'],$t['percent'],null]);
            foreach($report['recent_attempts'] as $a){
                $c=$a['curriculum'];
                $write(['Attempt',$c['country']??null,$c['certificate']??null,$c['grade']??null,$c['term']??null,$c['subject']??null,null,null,$a['score'],$a['total'],$a['percent'],$a['submitted_at']]);
            }
            fclose($out);
        },'SchoolPDF-Achievement-'.$student.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
}
