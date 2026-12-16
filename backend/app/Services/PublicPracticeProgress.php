<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
final class PublicPracticeProgress {
 public static function settings(): array {
  $s=DB::table('public_practice_settings')->where('id',1)->first();
  return ['review_below'=>(int)$s->review_below,'strong_at'=>(int)$s->strong_at,'minimum_topic_sample'=>(int)$s->minimum_topic_sample,'daily_goal'=>(int)$s->daily_goal];
 }
 public static function level(?float $percent,int $sample,array $settings): string {
  if($percent===null||$sample<$settings['minimum_topic_sample'])return 'insufficient';
  return $percent<$settings['review_below']?'review':($percent>=$settings['strong_at']?'strong':'developing');
 }
 public static function daily(int $student,array $settings,int $unique,int $attempts): array {
  $goal=(int)(DB::table('public_practice_students')->where('id',$student)->value('daily_goal')??$settings['daily_goal']);
  $today=now()->startOfDay();
  $base=DB::table('public_practice_items as i')->join('public_practice_attempts as a','a.id','=','i.attempt_id')
   ->where('a.student_id',$student)->whereNotNull('a.submitted_at')->whereNotNull('i.question_id');
  $answered=(clone $base)->where('a.submitted_at','>=',$today)->where('a.submitted_at','<',$today->copy()->addDay())->distinct()->count('i.question_id');
  $days=(clone $base)->selectRaw('DATE(a.submitted_at) as day')->groupByRaw('DATE(a.submitted_at)')->orderByDesc('day')->cursor();
  $streak=0;$longest=0;$run=0;$previous=null;$isCurrent=false;
  foreach($days as $d){
   $day=\Illuminate\Support\Carbon::parse($d->day)->startOfDay();
   if($previous===null||$previous->copy()->subDay()->toDateString()!==$day->toDateString()){
    $run=0;$isCurrent=$day->toDateString()===$today->toDateString()||$day->toDateString()===$today->copy()->subDay()->toDateString();
   }
   $run++;$longest=max($longest,$run);if($isCurrent)$streak=$run;$previous=$day;
  }
  $badges=[];if($attempts>=1)$badges[]='first_attempt';if($unique>=50)$badges[]='questions_50';if($unique>=100)$badges[]='questions_100';if($longest>=7)$badges[]='streak_7';
  return ['date'=>$today->toDateString(),'timezone'=>config('app.timezone'),'target'=>$goal,'answered'=>$answered,'reached'=>$answered>=$goal,'streak'=>$streak,'badges'=>$badges];
 }
}
