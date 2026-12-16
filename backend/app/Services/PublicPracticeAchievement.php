<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Attempts measure activity; mastery uses each unique question's latest completed answer. */
final class PublicPracticeAchievement
{
    public static function latestItems(int $student): \Illuminate\Database\Query\Builder
    {
        return DB::table('public_practice_items as pi')
            ->join('public_practice_attempts as pa','pa.id','=','pi.attempt_id')
            ->where('pa.student_id',$student)->whereNotNull('pa.submitted_at')->whereNotNull('pi.question_id')
            ->whereNotExists(function($q){
                $q->selectRaw('1')->from('public_practice_items as ni')
                  ->join('public_practice_attempts as na','na.id','=','ni.attempt_id')
                  ->whereColumn('na.student_id','pa.student_id')->whereColumn('ni.question_id','pi.question_id')
                  ->whereNotNull('na.submitted_at')->where(function($newer){
                    $newer->whereColumn('na.submitted_at','>','pa.submitted_at')->orWhere(function($tie){
                        $tie->whereColumn('na.submitted_at','pa.submitted_at')->whereColumn('na.id','>','pa.id');
                    });
                  });
            })->select('pi.id');
    }
    public function forStudent(int $student): array
    {
        $settings=PublicPracticeProgress::settings();
        $base=DB::table('public_practice_attempts')->where('student_id',$student)->whereNotNull('submitted_at');
        $totals=(clone $base)->selectRaw('COUNT(*) as attempts, COALESCE(SUM(score),0) as earned, COALESCE(SUM(total),0) as possible, MAX(submitted_at) as last_at')->first();
        $latest=self::latestItems($student);
        $mastery=DB::table('public_practice_items as pi')->joinSub($latest,'latest',fn($join)=>$join->on('pi.id','=','latest.id'))
            ->join('public_practice_topics as t','t.id','=','pi.topic_id')
            ->select('t.id as topic_id','t.country','t.certificate','t.grade','t.term','t.subject','t.topic')
            ->selectRaw('COUNT(*) as questions, SUM(pi.earned) as earned, SUM(pi.points) as possible')
            ->groupBy('t.id','t.country','t.certificate','t.grade','t.term','t.subject','t.topic')->get()
            ->map(fn($row)=>array_merge((array)$row,['percent'=>self::percentage((float)$row->earned,(float)$row->possible)]))->values();
        $timeline=(clone $base)->orderByDesc('submitted_at')->orderByDesc('id')->limit(50)
            ->get(['id','score','total','submitted_at','curriculum'])->map(fn($a)=>[
                'id'=>$a->id,'score'=>(float)$a->score,'total'=>(int)$a->total,
                'percent'=>self::percentage((float)$a->score,(float)$a->total),
                'submitted_at'=>$a->submitted_at,'curriculum'=>json_decode($a->curriculum,true),
            ]);
        $mastery=$mastery->map(fn($r)=>$r+['level'=>PublicPracticeProgress::level($r['percent'],(int)$r['questions'],$settings)]);
        $ranked=$mastery->filter(fn($r)=>$r['questions']>=$settings['minimum_topic_sample'])->sortBy('percent')->values();
        $daily=(clone $base)->selectRaw('DATE(submitted_at) as day, COUNT(*) as attempts, SUM(score) as earned, SUM(total) as possible')
            ->groupByRaw('DATE(submitted_at)')->orderByDesc('day')->limit(30)->get()->reverse()->values()
            ->map(fn($r)=>['day'=>$r->day,'attempts'=>(int)$r->attempts,'percent'=>self::percentage((float)$r->earned,(float)$r->possible)]);
        $correct=DB::table('public_practice_items as pi')->joinSub(self::latestItems($student),'latest',fn($j)=>$j->on('pi.id','=','latest.id'))
            ->whereColumn('pi.earned','>=','pi.points')->count();
        return [
            'fully_correct_questions'=>$correct,
            'questions_to_review'=>(int)$mastery->sum('questions')-$correct,
            'strengths'=>$ranked->filter(fn($r)=>$r['level']==='strong')->sortByDesc('percent')->values(),
            'weaknesses'=>$ranked->filter(fn($r)=>$r['level']==='review')->values(),
            'minimum_topic_sample'=>$settings['minimum_topic_sample'],
            'level_settings'=>$settings,
            'level'=>PublicPracticeProgress::level(self::percentage((float)$mastery->sum('earned'),(float)$mastery->sum('possible')),(int)$mastery->sum('questions'),$settings),
            'daily_goal'=>PublicPracticeProgress::daily($student,$settings,(int)$mastery->sum('questions'),(int)$totals->attempts),
            'daily_trend'=>$daily,
            'last_activity'=>$totals->last_at,
            'completed_attempts'=>(int)$totals->attempts,
            'attempt_average'=>self::percentage((float)$totals->earned,(float)$totals->possible),
            'unique_questions'=>(int)$mastery->sum('questions'),
            'mastery'=>self::percentage((float)$mastery->sum('earned'),(float)$mastery->sum('possible')),
            'topics'=>$mastery,'recent_attempts'=>$timeline,
            'subjects'=>$mastery->groupBy(fn($r)=>json_encode([$r['country'],$r['certificate'],$r['grade'],$r['term'],$r['subject']]))
                ->map(fn($rows)=>array_intersect_key($rows->first(),array_flip(['country','certificate','grade','term','subject']))+[
                    'questions'=>(int)$rows->sum('questions'),
                    'percent'=>self::percentage((float)$rows->sum('earned'),(float)$rows->sum('possible')),
                    'level'=>PublicPracticeProgress::level(self::percentage((float)$rows->sum('earned'),(float)$rows->sum('possible')),(int)$rows->sum('questions'),$settings),
                ])->values(),
        ];
    }
    private static function percentage(float $earned,float $possible): ?float
    {
        return $possible>0?round($earned/$possible*100,2):null;
    }
}
