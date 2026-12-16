<?php

namespace App\Http\Controllers\Api;

use App\Services\HomeworkInteractiveQuestions;
use App\Services\PublicPracticeAchievement;
use App\Services\PublicPracticeIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PublicPracticeController
{
    private function available(): void { abort_unless(PublicPracticeIdentity::enabled(),503,'Practice unavailable'); }
    private function curriculumFilter($query,string $field,string $value): void
    {
        $canonical=\App\Services\PublicPracticeTopics::label($field,$value);
        $query->where(function($q)use($field,$value,$canonical){
            $q->whereIn('t.'.$field,array_unique([$value,$canonical]));
            // A whole term includes its separately imported sections.
            if($field==='term'&&$canonical==='Term 1')$q->orWhere('t.term','like','Term 1 - Part %');
        });
    }
    public function catalog(Request $r)
    {
        $this->available();
        if($r->boolean('browse'))return $this->browseCatalog($r);
        $fields=['country','certificate','grade','term','subject','topic'];
        $query=DB::table('public_practice_topics as t')->where('t.published',true)
            ->whereExists(fn($q)=>$q->selectRaw('1')->from('public_practice_questions as q')->whereColumn('q.topic_id','t.id')->where('q.published',true));
        foreach($fields as $field) {
            if(!$r->filled($field)){
                if($field==='topic'){
                    $page=$query->select('t.id','t.topic')->selectSub(DB::table('public_practice_questions as q')->selectRaw('count(*)')->whereColumn('q.topic_id','t.id')->where('q.published',true),'question_count')->orderBy('t.topic')->orderBy('t.id')->paginate(100);
                    return response()->json(['level'=>'topic','items'=>$page->items(),'has_more'=>$page->hasMorePages()]);
                }
                return response()->json(['level'=>$field,'items'=>$query->distinct()->orderBy('t.'.$field)->limit(500)->pluck('t.'.$field)]);
            }
            $data=$r->validate([$field=>'required|string|max:120']);
            $this->curriculumFilter($query,$field,$data[$field]);
        }
        return response()->json(['level'=>'topic','items'=>$query->limit(100)->get(['t.id','t.topic'])]);
    }
    // Opt-in contract: each curriculum field is independently optional; old clients retain the legacy hierarchy.
    private function browseCatalog(Request $r)
    {
        $fields=['country','certificate','grade','term','subject'];
        $rules=array_fill_keys($fields,'sometimes|nullable|string|max:120');
        $data=$r->validate($rules+['search'=>'sometimes|nullable|string|max:120','mode'=>'sometimes|in:normal,mistakes','page'=>'sometimes|integer|min:1']);
        $questions=DB::table('public_practice_questions as q')->where('q.published',true);
        if(($data['mode']??'normal')==='mistakes'){
            $student=app(PublicPracticeIdentity::class)->current($r);
            $questions->whereIn('q.id',DB::table('public_practice_items')->whereIn('id',PublicPracticeAchievement::latestItems($student->id))->whereColumn('earned','<','points')->select('question_id'));
        }
        $counts=$questions->select('q.topic_id')->selectRaw('count(*) as question_count')->groupBy('q.topic_id');
        $base=DB::table('public_practice_topics as t')->joinSub($counts,'counts','counts.topic_id','=','t.id')->where('t.published',true);
        $apply=function($query,?string $except=null)use($fields,$data){
            foreach($fields as $field)if($field!==$except&&isset($data[$field])&&$data[$field]!=='')$this->curriculumFilter($query,$field,$data[$field]);
            return $query;
        };
        $facets=[];
        foreach($fields as $field)$facets[$field]=$apply(clone $base,$field)->distinct()->orderBy('t.'.$field)->pluck('t.'.$field)->values();
        $query=$apply(clone $base);
        if(!empty($data['search'])){
            $needle=str_replace(['!','%','_'],['!!','!%','!_'],$data['search']);
            $query->whereRaw("LOWER(t.topic) LIKE LOWER(?) ESCAPE '!'",['%'.$needle.'%']);
        }
        $totalQuestions=(int)(clone $query)->sum('counts.question_count');
        $page=$query->orderBy('t.topic')->orderBy('t.id')->paginate(100,['t.id','t.country','t.certificate','t.grade','t.term','t.subject','t.topic','counts.question_count']);
        return response()->json(['level'=>'topic','total_questions'=>$totalQuestions,'facets'=>$facets,'items'=>$page->getCollection()->map(function($item){$item->question_count=(int)$item->question_count;return $item;})->values(),'has_more'=>$page->hasMorePages(),'total_topics'=>$page->total()]);
    }
    public function deviceProfile(Request $r,PublicPracticeIdentity $identity){return response()->json($identity->deviceProfile($r));}
    public function changeDeviceEmail(Request $r,PublicPracticeIdentity $identity){return response()->json($identity->deviceProfile($r,true));}
    public function requestCode(Request $r,PublicPracticeIdentity $identity){return response()->json($identity->requestCode($r));}
    public function verifyCode(Request $r,PublicPracticeIdentity $identity){return response()->json($identity->verify($r));}
    public function requestChange(Request $r,PublicPracticeIdentity $identity){return response()->json($identity->requestCode($r,$identity->current($r)));}
    public function verifyChange(Request $r,PublicPracticeIdentity $identity){return response()->json($identity->verify($r,$identity->current($r)));}
    public function me(Request $r,PublicPracticeIdentity $identity){
        $s=$identity->current($r);return response()->json(['id'=>$s->id,'email'=>Crypt::decryptString($s->email_encrypted),'email_verified'=>$s->verified_at!==null]);
    }
    public function delete(Request $r,PublicPracticeIdentity $identity){
        $s=$identity->current($r);
        DB::transaction(function()use($s){
            $locked=DB::table('public_practice_students')->where('id',$s->id)->lockForUpdate()->first();
            abort_unless($locked && $locked->token_hash===$s->token_hash,401);
            DB::table('public_practice_email_challenges')->where('email_hash',$s->email_hash)->delete();
            DB::table('public_practice_students')->where('id',$s->id)->delete();
        });
        return response()->json(['deleted'=>true]);
    }
    private function ownedAttempt(int $id,object $student): object {
        return DB::table('public_practice_attempts')->where('student_id',$student->id)->find($id)?:abort(404);
    }
    private function detail(object $attempt): array {
        $submitted=$attempt->submitted_at!==null;
        $answers=$submitted?json_decode($attempt->answers,true):[];
        $favorites=DB::table('public_practice_favorites')->where('student_id',$attempt->student_id)->pluck('question_id')->flip();
        $items=DB::table('public_practice_items')->where('attempt_id',$attempt->id)->orderBy('sort_order')->get();
        $ids=$items->pluck('question_id')->filter()->unique()->values();
        $likes=DB::table('public_practice_likes')->where('student_id',$attempt->student_id)->whereIn('question_id',$ids)->pluck('question_id')->flip();
        $reports=DB::table('public_practice_question_reports')->where('student_id',$attempt->student_id)->whereIn('question_id',$ids)->pluck('question_id')->flip();
        return ['id'=>$attempt->id,'total'=>(int)$attempt->total,'score'=>$submitted?(float)$attempt->score:null,
            'submitted_at'=>$attempt->submitted_at,'curriculum'=>json_decode($attempt->curriculum,true),
            'questions'=>$items
              ->map(function($q)use($submitted,$answers,$favorites,$likes,$reports){
                $out=['id'=>$q->id,'topic_id'=>$q->topic_id,'body'=>$q->body,'type'=>$q->type,
                    'options'=>json_decode($q->options,true),'points'=>(int)$q->points,'favorite'=>$q->question_id!==null&&$favorites->has($q->question_id)];
                if($submitted)$out+=['answer'=>$answers[$q->id]??null,'correct_index'=>(int)$q->correct_index,
                    'answer_key'=>json_decode($q->answer_key??'null',true),'earned'=>(float)$q->earned,
                     'liked'=>$q->question_id!==null&&$likes->has($q->question_id),
                     'reported'=>$q->question_id!==null&&$reports->has($q->question_id),
                     'feedback_available'=>$q->question_id!==null];
                return $out;
              })->all()];
    }
    public function start(Request $r,PublicPracticeIdentity $identity)
    {
        $this->available();$student=$identity->current($r);
        $data=$r->validate(['request_id'=>'required|uuid','topic_ids'=>'required_unless:all_matching,true|array|min:1|max:100',
            'all_matching'=>'sometimes|boolean','filters'=>'sometimes|array:country,certificate,grade,term,subject','filters.*'=>'nullable|string|max:120','search'=>'sometimes|nullable|string|max:120',
            'topic_ids.*'=>'required|integer|distinct|min:1','count'=>'required|integer|min:1|max:100',
            'mode'=>'nullable|in:normal,mistakes,favorites','mixed_curriculum'=>'sometimes|boolean']);
        $id=DB::transaction(function()use($data,$student){
            $locked=DB::table('public_practice_students')->where('id',$student->id)->lockForUpdate()->first();
            abort_unless($locked && $locked->token_hash===$student->token_hash,401);
            $existing=DB::table('public_practice_attempts')->where('student_id',$student->id)->where('request_id',$data['request_id'])->first();
            if($existing)return $existing->id;
            $topicQuery=DB::table('public_practice_topics as t')->where('t.published',true);
            if($data['all_matching']??false){
                foreach(['country','certificate','grade','term','subject'] as $field)
                    if(!empty($data['filters'][$field]))$this->curriculumFilter($topicQuery,$field,$data['filters'][$field]);
                if(!empty($data['search'])){
                    $needle=str_replace(['!','%','_'],['!!','!%','!_'],$data['search']);
                    $topicQuery->whereRaw("LOWER(t.topic) LIKE LOWER(?) ESCAPE '!'",['%'.$needle.'%']);
                }
                $topicQuery->whereExists(fn($q)=>$q->selectRaw('1')->from('public_practice_questions as q')->whereColumn('q.topic_id','t.id')->where('q.published',true));
            }else{
                $topicQuery->whereIn('t.id',$data['topic_ids']);
            }
            $topics=$topicQuery->get();
            if($topics->isEmpty()||(!($data['all_matching']??false)&&$topics->count()!==count($data['topic_ids'])))throw ValidationException::withMessages(['topic_ids'=>'Select published topics.']);
            $curriculum=array_intersect_key((array)$topics->first(),array_flip(['country','certificate','grade','term','subject']));
            foreach($topics as $topic){
                $path=array_intersect_key((array)$topic,array_flip(['country','certificate','grade','term','subject']));
                if(!($data['mixed_curriculum']??false)&&$path!==$curriculum)
                    throw ValidationException::withMessages(['topic_ids'=>'Select topics from one subject and curriculum.']);
                if($data['mixed_curriculum']??false)foreach($curriculum as $key=>$value)if($value!==$path[$key])$curriculum[$key]=null;
            }
            $query=DB::table('public_practice_questions')->whereIn('topic_id',(clone $topicQuery)->select('t.id'))->where('published',true);
            if(($data['mode']??'normal')==='mistakes') {
                $latest=PublicPracticeAchievement::latestItems($student->id);
                $query->whereIn('id',DB::table('public_practice_items')->whereIn('id',$latest)->whereColumn('earned','<','points')->select('question_id'));
            }
            if(($data['mode']??'normal')==='favorites'){
                $query->whereIn('id',DB::table('public_practice_favorites')->where('student_id',$student->id)->select('question_id'));
            }
            $questions=$query->inRandomOrder()->limit($data['count'])->get();
            if($questions->isEmpty())throw ValidationException::withMessages(['topic_ids'=>'No eligible questions.']);
            $id=DB::table('public_practice_attempts')->insertGetId(['student_id'=>$student->id,'request_id'=>$data['request_id'],
                'curriculum'=>json_encode($curriculum,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
                'total'=>$questions->sum('points'),'created_at'=>now(),'updated_at'=>now()]);
            foreach($questions as $i=>$q)DB::table('public_practice_items')->insert([
                'attempt_id'=>$id,'question_id'=>$q->id,'topic_id'=>$q->topic_id,'body'=>$q->body,'type'=>$q->type,
                'options'=>$q->options,'answer_key'=>$q->answer_key,'correct_index'=>$q->correct_index,'points'=>$q->points,'sort_order'=>$i]);
            return $id;
        },3);
        return response()->json($this->detail($this->ownedAttempt($id,$student)));
    }
    public function show(Request $r,int $attempt,PublicPracticeIdentity $identity){return response()->json($this->detail($this->ownedAttempt($attempt,$identity->current($r))));}
    public function abandon(Request $r,int $attempt,PublicPracticeIdentity $identity)
    {
        $student=$identity->current($r);
        DB::transaction(function()use($student,$attempt){
            $locked=DB::table('public_practice_students')->where('id',$student->id)->lockForUpdate()->first();
            abort_unless($locked&&$locked->token_hash===$student->token_hash,401);
            $row=DB::table('public_practice_attempts')->where('student_id',$student->id)->where('id',$attempt)->lockForUpdate()->first();
            if(!$row)return;
            abort_if($row->submitted_at!==null,409,'Completed practice cannot be discarded.');
            DB::table('public_practice_items')->where('attempt_id',$attempt)->delete();
            DB::table('public_practice_attempts')->where('id',$attempt)->delete();
        },3);
        return response()->json(['discarded'=>true]);
    }
    public function submit(Request $r,int $attempt,PublicPracticeIdentity $identity){
        $this->available();$s=$identity->current($r);
        $data=$r->validate(['answers'=>'required|array|min:1|max:100']);
        DB::transaction(function()use($s,$attempt,$data){
            $locked=DB::table('public_practice_students')->where('id',$s->id)->lockForUpdate()->first();
            abort_unless($locked&&$locked->token_hash===$s->token_hash,401);
            $a=DB::table('public_practice_attempts')->where('student_id',$s->id)->where('id',$attempt)->lockForUpdate()->first()?:abort(404);
            if($a->submitted_at!==null)return;
            $items=DB::table('public_practice_items')->where('attempt_id',$attempt)->get();
            if(count($data['answers'])!==$items->count())throw ValidationException::withMessages(['answers'=>'Complete every question.']);
            $score=0;
            foreach($items as $q){
                if(!array_key_exists($q->id,$data['answers']))throw ValidationException::withMessages(['answers'=>'Missing answer.']);
                $earned=HomeworkInteractiveQuestions::awarded($q,$data['answers'][$q->id]);$score+=$earned;
                DB::table('public_practice_items')->where('id',$q->id)->update(['earned'=>$earned]);
            }
            DB::table('public_practice_attempts')->where('id',$attempt)->update([
                'answers'=>json_encode($data['answers'],JSON_THROW_ON_ERROR),'score'=>round($score,2),
                'submitted_at'=>now(),'updated_at'=>now()]);
        },3);
        return $this->show($r,$attempt,$identity);
    }
    public function history(Request $r,PublicPracticeIdentity $identity){
        $s=$identity->current($r);
        return response()->json(DB::table('public_practice_attempts')->where('student_id',$s->id)->orderByDesc('id')
            ->paginate(30,['id','curriculum','score','total','submitted_at','created_at']));
    }
    public function favorites(Request $r,PublicPracticeIdentity $identity){
        $this->available();$s=$identity->current($r);
        $q=DB::table('public_practice_favorites as f')->join('public_practice_questions as q','q.id','=','f.question_id')
          ->join('public_practice_topics as t','t.id','=','q.topic_id')->where('f.student_id',$s->id)->where('q.published',true)->where('t.published',true);
        return response()->json($q->orderByDesc('f.created_at')->orderBy('q.id')->paginate(30,['q.id','q.body','q.topic_id','t.country','t.certificate','t.grade','t.term','t.subject','t.topic']));
    }
    public function favorite(Request $r,int $item,PublicPracticeIdentity $identity){
        $this->available();$s=$identity->current($r);$data=$r->validate(['favorite'=>'required|boolean']);
        DB::transaction(function()use($s,$item,$data){
            $locked=DB::table('public_practice_students')->where('id',$s->id)->lockForUpdate()->first();
            abort_unless($locked&&$locked->token_hash===$s->token_hash,401);
            $q=DB::table('public_practice_items as i')->join('public_practice_attempts as a','a.id','=','i.attempt_id')
              ->where('a.student_id',$s->id)->where('i.id',$item)->whereNotNull('i.question_id')->first(['i.question_id']);
            abort_unless($q,404);
            $key=['student_id'=>$s->id,'question_id'=>$q->question_id];
            if($data['favorite']){
                abort_unless(DB::table('public_practice_questions as q')->join('public_practice_topics as t','t.id','=','q.topic_id')->where('q.id',$q->question_id)->where('q.published',true)->where('t.published',true)->exists(),404);
                DB::table('public_practice_favorites')->insertOrIgnore($key+['created_at'=>now(),'updated_at'=>now()]);
            }else DB::table('public_practice_favorites')->where($key)->delete();
        },3);
        return response()->json(['favorite'=>(bool)$data['favorite']]);
    }
    public function removeFavorite(Request $r,int $question,PublicPracticeIdentity $identity){
        $this->available();$s=$identity->current($r);
        DB::transaction(function()use($s,$question){
            $locked=DB::table('public_practice_students')->where('id',$s->id)->lockForUpdate()->first();
            abort_unless($locked&&$locked->token_hash===$s->token_hash,401);
            DB::table('public_practice_favorites')->where('student_id',$s->id)->where('question_id',$question)->delete();
        },3);
        return response()->json(['favorite'=>false]);
    }
    private function feedbackQuestion(object $student,int $item): int {
        $locked=DB::table('public_practice_students')->where('id',$student->id)->lockForUpdate()->first();
        abort_unless($locked&&$locked->token_hash===$student->token_hash,401);
        $question=DB::table('public_practice_items as i')->join('public_practice_attempts as a','a.id','=','i.attempt_id')
            ->where('a.student_id',$student->id)->whereNotNull('a.submitted_at')->where('i.id',$item)
            ->whereNotNull('i.question_id')->value('i.question_id');
        abort_unless($question,404);
        abort_unless(DB::table('public_practice_questions')->where('id',$question)->exists(),404);
        return (int)$question;
    }
    public function like(Request $r,int $item,PublicPracticeIdentity $identity){
        $this->available();$s=$identity->current($r);$data=$r->validate(['liked'=>'required|boolean']);
        DB::transaction(function()use($s,$item,$data){
            $question=$this->feedbackQuestion($s,$item);
            $key=['student_id'=>$s->id,'question_id'=>$question];
            if($data['liked'])DB::table('public_practice_likes')->insertOrIgnore($key+['created_at'=>now(),'updated_at'=>now()]);
            else DB::table('public_practice_likes')->where($key)->delete();
        },3);
        return response()->json(['liked'=>(bool)$data['liked']]);
    }
    public function reportQuestion(Request $r,int $item,PublicPracticeIdentity $identity){
        $this->available();$s=$identity->current($r);
        $data=$r->validate(['reason'=>'required|in:wrong_answer,unclear_question,wrong_options,other']);
        DB::transaction(function()use($s,$item,$data){
            $question=$this->feedbackQuestion($s,$item);
            DB::table('public_practice_question_reports')->insertOrIgnore([
                'student_id'=>$s->id,'question_id'=>$question,'reason'=>$data['reason'],
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        },3);
        return response()->json(['reported'=>true]);
    }
    public function goal(Request $r,PublicPracticeIdentity $identity){
        $this->available();$s=$identity->current($r);
        $data=$r->validate(['target'=>'present|nullable|integer|min:1|max:100']);
        DB::transaction(function()use($s,$data){
            $locked=DB::table('public_practice_students')->where('id',$s->id)->lockForUpdate()->first();
            abort_unless($locked&&$locked->token_hash===$s->token_hash,401);
            DB::table('public_practice_students')->where('id',$s->id)->update(['daily_goal'=>$data['target']]);
        },3);
        return response()->json(app(PublicPracticeAchievement::class)->forStudent($s->id));
    }
    public function achievement(Request $r,PublicPracticeIdentity $identity,PublicPracticeAchievement $achievement){
        return response()->json($achievement->forStudent($identity->current($r)->id));
    }
}
