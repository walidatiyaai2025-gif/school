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
    public function catalog(Request $r)
    {
        $this->available();
        $fields=['country','certificate','grade','term','subject','topic'];
        $query=DB::table('public_practice_topics as t')->where('t.published',true)
            ->whereExists(fn($q)=>$q->selectRaw('1')->from('public_practice_questions as q')->whereColumn('q.topic_id','t.id')->where('q.published',true));
        foreach($fields as $field) {
            if(!$r->filled($field)){
                if($field==='topic')return response()->json(['level'=>'topic','items'=>$query->orderBy('t.topic')->orderBy('t.id')->paginate(100,['t.id','t.topic'])->items()]);
                return response()->json(['level'=>$field,'items'=>$query->distinct()->orderBy('t.'.$field)->limit(500)->pluck('t.'.$field)]);
            }
            $data=$r->validate([$field=>'required|string|max:120']);
            $query->where('t.'.$field,$data[$field]);
        }
        return response()->json(['level'=>'topic','items'=>$query->limit(100)->get(['t.id','t.topic'])]);
    }
    public function requestCode(Request $r,PublicPracticeIdentity $identity){return response()->json($identity->requestCode($r));}
    public function verifyCode(Request $r,PublicPracticeIdentity $identity){return response()->json($identity->verify($r));}
    public function requestChange(Request $r,PublicPracticeIdentity $identity){return response()->json($identity->requestCode($r,$identity->current($r)));}
    public function verifyChange(Request $r,PublicPracticeIdentity $identity){return response()->json($identity->verify($r,$identity->current($r)));}
    public function me(Request $r,PublicPracticeIdentity $identity){
        $s=$identity->current($r);return response()->json(['id'=>$s->id,'email'=>Crypt::decryptString($s->email_encrypted)]);
    }
    public function delete(Request $r,PublicPracticeIdentity $identity){
        $s=$identity->current($r);
        DB::transaction(function()use($s){
            DB::table('public_practice_email_challenges')->where('email_hash',$s->email_hash)->delete();
            DB::table('public_practice_students')->where('id',$s->id)->where('token_hash',$s->token_hash)->delete();
        });
        return response()->json(['deleted'=>true]);
    }
    private function ownedAttempt(int $id,object $student): object {
        return DB::table('public_practice_attempts')->where('student_id',$student->id)->find($id)?:abort(404);
    }
    private function detail(object $attempt): array {
        $submitted=$attempt->submitted_at!==null;
        $answers=$submitted?json_decode($attempt->answers,true):[];
        return ['id'=>$attempt->id,'total'=>(int)$attempt->total,'score'=>$submitted?(float)$attempt->score:null,
            'submitted_at'=>$attempt->submitted_at,'curriculum'=>json_decode($attempt->curriculum,true),
            'questions'=>DB::table('public_practice_items')->where('attempt_id',$attempt->id)->orderBy('sort_order')->get()
              ->map(function($q)use($submitted,$answers){
                $out=['id'=>$q->id,'topic_id'=>$q->topic_id,'body'=>$q->body,'type'=>$q->type,
                    'options'=>json_decode($q->options,true),'points'=>(int)$q->points];
                if($submitted)$out+=['answer'=>$answers[$q->id]??null,'correct_index'=>(int)$q->correct_index,
                    'answer_key'=>json_decode($q->answer_key??'null',true),'earned'=>(float)$q->earned];
                return $out;
              })->all()];
    }
    public function start(Request $r,PublicPracticeIdentity $identity)
    {
        $this->available();$student=$identity->current($r);
        $data=$r->validate(['request_id'=>'required|uuid','topic_ids'=>'required|array|min:1|max:100',
            'topic_ids.*'=>'required|integer|distinct|min:1','count'=>'required|integer|min:1|max:100',
            'mode'=>'nullable|in:normal,mistakes']);
        $id=DB::transaction(function()use($data,$student){
            $locked=DB::table('public_practice_students')->where('id',$student->id)->lockForUpdate()->first();
            abort_unless($locked && $locked->token_hash===$student->token_hash,401);
            $existing=DB::table('public_practice_attempts')->where('student_id',$student->id)->where('request_id',$data['request_id'])->first();
            if($existing)return $existing->id;
            $topics=DB::table('public_practice_topics')->whereIn('id',$data['topic_ids'])->where('published',true)->get();
            if($topics->count()!==count($data['topic_ids']))throw ValidationException::withMessages(['topic_ids'=>'Select published topics.']);
            $curriculum=array_intersect_key((array)$topics->first(),array_flip(['country','certificate','grade','term','subject']));
            foreach($topics as $topic)if(array_intersect_key((array)$topic,$curriculum)!==$curriculum)
                throw ValidationException::withMessages(['topic_ids'=>'Select topics from one subject and curriculum.']);
            $query=DB::table('public_practice_questions')->whereIn('topic_id',$data['topic_ids'])->where('published',true);
            if(($data['mode']??'normal')==='mistakes') {
                $latest=DB::table('public_practice_items as pi')->join('public_practice_attempts as pa','pa.id','=','pi.attempt_id')
                    ->where('pa.student_id',$student->id)->whereNotNull('pa.submitted_at')->whereNotNull('pi.question_id')
                    ->groupBy('pi.question_id')->selectRaw('MAX(pi.id) as id');
                $query->whereIn('id',DB::table('public_practice_items')->whereIn('id',$latest)->whereColumn('earned','<','points')->select('question_id'));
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
    public function achievement(Request $r,PublicPracticeIdentity $identity,PublicPracticeAchievement $achievement){
        return response()->json($achievement->forStudent($identity->current($r)->id));
    }
}
