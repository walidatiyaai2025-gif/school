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
        $filter=$r->validate([
            'q'=>'nullable|string|max:120','topic_id'=>'nullable|integer|min:1',
            'topic_q'=>'nullable|string|max:120','type'=>'nullable|in:mcq,true_false,matching,ordering',
            'category'=>'nullable|string|max:120','tag'=>'nullable|string|max:120',
            'published'=>'nullable|in:0,1','feedback'=>'nullable|in:liked,reported','sort'=>'nullable|in:id,subject,topic,body,type,points,published,likes_count,reports_count',
            'direction'=>'nullable|in:asc,desc','topic_sort'=>'nullable|in:country,certificate,grade,term,subject,topic,published',
            'topic_direction'=>'nullable|in:asc,desc',
        ]);
        foreach(PublicPracticeTopics::FIELDS as $field){
            $filter[$field]=$r->validate([$field=>'nullable|string|max:120'])[$field]??null;
        }
        $topicQuery=DB::table('public_practice_topics')
            ->select('public_practice_topics.*')
            ->selectSub(DB::table('public_practice_questions as q')->selectRaw('COUNT(*)')->whereColumn('q.topic_id','public_practice_topics.id'),'question_total')
            ->selectSub(DB::table('public_practice_questions as q')->selectRaw('COUNT(*)')->whereColumn('q.topic_id','public_practice_topics.id')->where('q.published',true),'question_published');
        if(!empty($filter['topic_q']))$topicQuery->where(function($q)use($filter){
            foreach(PublicPracticeTopics::FIELDS as $field)$q->orWhere($field,'like','%'.$filter['topic_q'].'%');
        });
        $topics=$topicQuery->orderBy($filter['topic_sort']??'country',$filter['topic_direction']??'asc')
            ->orderBy('id')->paginate(\App\Support\AdminGrid::size($r,'topics_page'),['*'],'topics_page')->withQueryString();
        $questions=DB::table('public_practice_questions as q')->join('public_practice_topics as t','t.id','=','q.topic_id')
            ->select('q.*','t.country','t.certificate','t.grade','t.term','t.subject','t.topic')
            ->selectSub(DB::table('public_practice_likes as l')->selectRaw('COUNT(*)')->whereColumn('l.question_id','q.id'),'likes_count')
            ->selectSub(DB::table('public_practice_question_reports as r')->selectRaw('COUNT(*)')->whereColumn('r.question_id','q.id')->whereNull('r.resolved_at'),'reports_count');
        if(!empty($filter['q']))$questions->where(fn($q)=>$q->where('q.body','like','%'.$filter['q'].'%')->orWhere('q.category','like','%'.$filter['q'].'%')->orWhere('q.tags','like','%'.$filter['q'].'%'));
        if(!empty($filter['topic_id']))$questions->where('q.topic_id',$filter['topic_id']);
        foreach(PublicPracticeTopics::FIELDS as $field)if(!empty($filter[$field]))$questions->where('t.'.$field,$filter[$field]);
        if(isset($filter['category']))$questions->where('q.category',$filter['category']);
        if(isset($filter['tag']))$questions->whereJsonContains('q.tags',$filter['tag']);
        if(!empty($filter['type']))$questions->where('q.type',$filter['type']);
        if(isset($filter['published']))$questions->where('q.published',(int)$filter['published']);
        if(($filter['feedback']??null)==='liked')$questions->whereExists(fn($q)=>$q->selectRaw('1')->from('public_practice_likes as l')->whereColumn('l.question_id','q.id'));
        if(($filter['feedback']??null)==='reported')$questions->whereExists(fn($q)=>$q->selectRaw('1')->from('public_practice_question_reports as r')->whereColumn('r.question_id','q.id')->whereNull('r.resolved_at'));
        $sort=$filter['sort']??'id';
        $column=in_array($sort,['likes_count','reports_count'],true)?$sort:(in_array($sort,['subject','topic'],true)?'t.'.$sort:'q.'.$sort);
        $questions=$questions->orderBy($column,$filter['direction']??'desc')->orderByDesc('q.id')
            ->paginate(\App\Support\AdminGrid::size($r,'questions_page'),['*'],'questions_page')->withQueryString();
        $options=[];
        foreach(PublicPracticeTopics::FIELDS as $field){
            $options[$field]=DB::table('public_practice_topics')->distinct()->orderBy($field)->pluck($field);
        }
        $options['category']=DB::table('public_practice_questions')->distinct()->orderBy('category')->pluck('category');
        $tags=[];
        foreach(DB::table('public_practice_questions')->select('id','tags')->lazyById(500) as $row){
            foreach(json_decode($row->tags,true)?:[] as $tag)if(is_string($tag)&&$tag!=='')$tags[$tag]=true;
        }
        $options['tag']=array_keys($tags);sort($options['tag'],SORT_NATURAL|SORT_FLAG_CASE);
        $topicChoices=DB::table('public_practice_topics')->orderBy('subject')->orderBy('topic')->orderBy('id')->get(['id','country','certificate','grade','term','subject','topic']);
        $likedQuestions=DB::table('public_practice_likes')->distinct()->count('question_id');
        $totalLikes=DB::table('public_practice_likes')->count();
        $reportedQuestions=DB::table('public_practice_question_reports')->whereNull('resolved_at')->distinct()->count('question_id');
        $reportReasons=DB::table('public_practice_question_reports')->whereNull('resolved_at')
            ->whereIn('question_id',$questions->getCollection()->pluck('id'))
            ->select('question_id','reason')->selectRaw('COUNT(*) as total')->groupBy('question_id','reason')->get()->groupBy('question_id');
        $bankTotals=DB::table('public_practice_questions as q')->join('public_practice_topics as t','t.id','=','q.topic_id')->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN q.published = 1 AND t.published = 1 THEN 1 ELSE 0 END),0) as live')->first();
        $topicTotal=DB::table('public_practice_topics')->count();
        return view('admin.public-practice',compact('bankTotals','topicTotal','settings','topics','questions','options','topicChoices','likedQuestions','totalLikes','reportedQuestions','reportReasons'));
    }
    public function resolveQuestionReports(Request $r,int $question)
    {
        abort_unless(DB::table('public_practice_questions')->where('id',$question)->exists(),404);
        DB::table('public_practice_question_reports')->where('question_id',$question)->whereNull('resolved_at')
            ->update(['resolved_at'=>now(),'updated_at'=>now()]);
        return back()->with('ok','Question reports marked reviewed / تم تسجيل مراجعة بلاغات السؤال.');
    }
    public function bulkQuestions(Request $r)
    {
        $data=$r->validate([
            'question_ids'=>'required|array|min:1|max:100',
            'question_ids.*'=>'required|integer|distinct|min:1|exists:public_practice_questions,id',
            'action'=>'required|in:publish,unpublish,category,tag',
            'value'=>'nullable|required_if:action,category,tag|string|max:120',
        ]);
        $ids=array_map('intval',$data['question_ids']);sort($ids);
        DB::transaction(function()use($ids,$data){
            $locked=DB::table('public_practice_questions')->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get(['id','topic_id','tags']);
            if($locked->count()!==count($ids))throw ValidationException::withMessages(['question_ids'=>'Question selection changed. Reload and try again.']);
            if($data['action']==='category'){
                DB::table('public_practice_questions')->whereIn('id',$ids)->update(['category'=>trim($data['value']),'updated_at'=>now()]);
            }elseif($data['action']==='tag'){
                $tag=trim($data['value']);
                foreach($locked as $question){
                    $tags=json_decode($question->tags,true,512,JSON_THROW_ON_ERROR);
                    if(!is_array($tags))throw ValidationException::withMessages(['question_ids'=>'Invalid stored tags.']);
                    if(!in_array($tag,$tags,true))$tags[]=$tag;
                    if(count($tags)>50)throw ValidationException::withMessages(['value'=>'A question cannot have more than 50 tags.']);
                    DB::table('public_practice_questions')->where('id',$question->id)->update(['tags'=>json_encode(array_values($tags),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'updated_at'=>now()]);
                }
            }else{
                DB::table('public_practice_questions')->whereIn('id',$ids)->update(['published'=>$data['action']==='publish','updated_at'=>now()]);
                if($data['action']==='publish')DB::table('public_practice_topics')->whereIn('id',$locked->pluck('topic_id')->unique())->update(['published'=>true,'updated_at'=>now()]);
            }
        });
        return back()->with('ok',count($ids).' selected questions updated.');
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
        DB::transaction(function()use($question,$data){
            \App\Services\QuestionBankDuplicates::lock();
            \App\Services\QuestionBankDuplicates::assertNew($question);
            DB::table('public_practice_questions')->insert($question+['topic_id'=>$data['topic_id'],'published'=>false,'created_at'=>now(),'updated_at'=>now()]);
        },3);
        return back()->with('ok','Draft question created.');
    }
    public function publishQuestion(Request $r,int $question)
    {
        $data=$r->validate(['published'=>'required|boolean']);
        DB::transaction(function()use($question,$data){
            $row=DB::table('public_practice_questions')->where('id',$question)->lockForUpdate()->first();
            abort_unless($row,404);
            DB::table('public_practice_questions')->where('id',$question)->update(['published'=>$data['published'],'updated_at'=>now()]);
            if($data['published'])DB::table('public_practice_topics')->where('id',$row->topic_id)->update(['published'=>true,'updated_at'=>now()]);
        },3);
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
        if(!empty($data['email']))$query->where(fn($q)=>$q->where('s.email_hash',PublicPracticeIdentity::emailHash($data['email']))->orWhere('s.claimed_email_hash',PublicPracticeIdentity::emailHash($data['email'])));
        $attempts=DB::table('public_practice_attempts')->whereNotNull('submitted_at')->groupBy('student_id')
            ->selectRaw('student_id, COUNT(*) as attempts, SUM(score) as score, SUM(total) as total');
        $students=$query->leftJoinSub($attempts,'a',fn($j)=>$j->on('a.student_id','=','s.id'))
            ->select('s.id','s.email_encrypted','s.verified_at','a.attempts','a.score','a.total')
            ->orderByDesc('s.id')->paginate(\App\Support\AdminGrid::size($r))->withQueryString();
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
