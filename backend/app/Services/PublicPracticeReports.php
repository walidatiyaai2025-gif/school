<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class PublicPracticeReports
{
    public const FIELDS=['country','certificate','grade','term','subject','topic'];
    public const GROUPS=['country','certificate','grade','term','subject','topic','question','day','student'];
    private const LABELS=[
        'country'=>['الدولة','Country'],'certificate'=>['المنهج','Curriculum'],
        'grade'=>['الصف','Grade'],'term'=>['الفصل الدراسي','Term'],'subject'=>['المادة','Subject'],
        'topic'=>['الموضوع','Topic'],'question'=>['السؤال','Question'],
        'day'=>['اليوم','Day'],'student'=>['الطالب','Student'],
    ];

    public function filters(Request $request): array
    {
        $rules=array_fill_keys(self::FIELDS,'nullable|string|max:120');
        $rules+=['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d',
            'group'=>['nullable',Rule::in(self::GROUPS)],'student_id'=>'nullable|integer|min:1',
            'email'=>'nullable|email:rfc|max:254','sort'=>['nullable',Rule::in(['path','weakest','strongest','most_answers'])]];
        if($request->filled('from'))$rules['to'].='|after_or_equal:from';
        $data=$request->validate($rules);
        return array_filter($data,fn($value)=>$value!==null&&$value!=='')+['group'=>'subject','sort'=>'path'];
    }
    public function labels(): array { return self::LABELS; }

    private function academic(Builder $q,array $f): Builder
    {
        foreach(self::FIELDS as $field)if(isset($f[$field]))$q->where('t.'.$field,$f[$field]);
        return $q;
    }
    private function student(Builder $q,array $f): Builder
    {
        if(isset($f['student_id']))$q->where('a.student_id',$f['student_id']);
        if(isset($f['email']))$q->whereExists(fn($s)=>$s->selectRaw('1')->from('public_practice_students as s')
            ->whereColumn('s.id','a.student_id')->where(fn($email)=>$email->where('s.email_hash',PublicPracticeIdentity::emailHash($f['email']))->orWhere('s.claimed_email_hash',PublicPracticeIdentity::emailHash($f['email']))));
        return $q;
    }
    private function dates(Builder $q,array $f,string $column): Builder
    {
        if(isset($f['from']))$q->where($column,'>=',$f['from'].' 00:00:00');
        if(isset($f['to']))$q->where($column,'<',\Illuminate\Support\Carbon::parse($f['to'])->addDay()->toDateString().' 00:00:00');
        return $q;
    }
    /** The reporting grain is one answered item. Topic filters never count unrelated questions from the same attempt. */
    public function items(array $f): Builder
    {
        $q=DB::table('public_practice_items as i')->join('public_practice_attempts as a','a.id','=','i.attempt_id')
            ->join('public_practice_topics as t','t.id','=','i.topic_id')->whereNotNull('a.submitted_at');
        return $this->dates($this->student($this->academic($q,$f),$f),$f,'a.submitted_at');
    }
    public function summary(array $f): array
    {
        $totals=$this->items($f)->selectRaw('COUNT(*) as answers, COUNT(DISTINCT a.student_id) as students, COUNT(DISTINCT a.id) as attempts, COALESCE(SUM(i.earned),0) as earned, COALESCE(SUM(i.points),0) as possible, COALESCE(SUM(CASE WHEN i.earned < i.points THEN 1 ELSE 0 END),0) as review')->first();
        // Completion is a separate started-at cohort, not completed-in-period divided by started-in-period.
        $cohort=$this->dates($this->student(DB::table('public_practice_attempts as a'),$f),$f,'a.created_at')
            ->whereExists(function($q)use($f){
                $this->academic($q->selectRaw('1')->from('public_practice_items as i')->join('public_practice_topics as t','t.id','=','i.topic_id')->whereColumn('i.attempt_id','a.id'),$f);
            });
        $started=(clone $cohort)->count();
        $done=(clone $cohort)->whereNotNull('a.submitted_at');
        if(isset($f['to']))$done->where('a.submitted_at','<',\Illuminate\Support\Carbon::parse($f['to'])->addDay()->toDateString().' 00:00:00');
        $completed=$done->count();
        $days=$this->items($f)->selectRaw('DATE(a.submitted_at) as day, SUM(i.earned) as earned, SUM(i.points) as possible')->groupByRaw('DATE(a.submitted_at)');
        $first=(clone $days)->orderBy('day')->first();
        $last=(clone $days)->orderByDesc('day')->first();
        $firstAverage=$first?self::percent($first->earned,$first->possible):null;
        $lastAverage=$last?self::percent($last->earned,$last->possible):null;
        $returning=DB::query()->fromSub($this->items($f)->select('a.student_id')->groupBy('a.student_id')
            ->havingRaw('COUNT(DISTINCT DATE(a.submitted_at)) >= 2'),'returning_students')->count();
        return ['returning_students'=>$returning,'return_rate'=>self::percent($returning,$totals->students),
            'first_activity_day'=>$first?->day,'last_activity_day'=>$last?->day,
            'first_day_average'=>$firstAverage,'last_day_average'=>$lastAverage,
            'change_pp'=>$first&&$last&&$first->day!==$last->day&&$firstAverage!==null&&$lastAverage!==null?round($lastAverage-$firstAverage,2):null,
            'students'=>(int)$totals->students,'attempts'=>(int)$totals->attempts,'answers'=>(int)$totals->answers,
            'review'=>(int)$totals->review,'average'=>self::percent($totals->earned,$totals->possible),
            'started'=>$started,'cohort_completed'=>$completed,'completion'=>self::percent($completed,$started)];
    }
    public static function percent($earned,$possible): ?float
    {
        return (float)$possible>0?round((float)$earned/(float)$possible*100,2):null;
    }
    /** Full academic ancestry avoids conflating identically named subjects across curricula. */
    public function grouped(array $f): Builder
    {
        $q=$this->items($f);
        $group=$f['group']??'subject';
        $sort=$f['sort']??'path';
        if($sort==='weakest'||$sort==='strongest')$q->orderByRaw('SUM(i.earned) * 1.0 / NULLIF(SUM(i.points),0) '.($sort==='weakest'?'ASC':'DESC'));
        elseif($sort==='most_answers')$q->orderByRaw('COUNT(*) DESC');
        if(in_array($group,self::FIELDS,true)){
            $columns=array_slice(self::FIELDS,0,array_search($group,self::FIELDS,true)+1);
            $q->select(array_map(fn($k)=>'t.'.$k,$columns))->groupBy(...array_map(fn($k)=>'t.'.$k,$columns));
            foreach($columns as $k)$q->orderBy('t.'.$k);
        }elseif($group==='day'){
            $q->selectRaw('DATE(a.submitted_at) as day')->groupByRaw('DATE(a.submitted_at)')->orderBy('day');
        }elseif($group==='student'){
            $q->select('a.student_id')->groupBy('a.student_id')->orderBy('a.student_id');
        }else{
            // Historical snapshot text, not a mutable question-bank label.
            $q->select('i.question_id','i.topic_id','i.body','t.country','t.certificate','t.grade','t.term','t.subject','t.topic')
                ->groupBy('i.question_id','i.topic_id','i.body','t.country','t.certificate','t.grade','t.term','t.subject','t.topic')
                ->orderBy('i.topic_id')->orderBy('i.question_id')->orderBy('i.body');
        }
        return $q->selectRaw('COUNT(DISTINCT a.student_id) as students, COUNT(DISTINCT a.id) as attempts, COUNT(*) as answers, SUM(i.earned) as earned, SUM(i.points) as possible, SUM(CASE WHEN i.earned < i.points THEN 1 ELSE 0 END) as review');
    }
    public function rowLabel(object $r,string $group): string
    {
        if($group==='day')return (string)$r->day;
        if($group==='student')return '#'.$r->student_id;
        $path=implode(' / ',array_filter(array_map(fn($k)=>$r->$k??null,self::FIELDS),fn($v)=>$v!==null));
        return $group==='question'?$path.' — '.$r->body:$path;
    }
    public function options(array $f): array
    {
        $result=[];
        foreach(self::FIELDS as $k){
            // Keep the selected value visible even if another filter makes the result empty.
            $q=DB::table('public_practice_topics as t');
            $prior=array_slice(self::FIELDS,0,array_search($k,self::FIELDS,true));
            foreach($prior as $p)if(isset($f[$p]))$q->where('t.'.$p,$f[$p]);
            $result[$k]=$q->distinct()->orderBy('t.'.$k)->limit(500)->pluck('t.'.$k)->all();
            if(isset($f[$k])&&!in_array($f[$k],$result[$k],true))$result[$k][]=$f[$k];
        }
        return $result;
    }
}
