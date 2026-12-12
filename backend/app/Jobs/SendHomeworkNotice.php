<?php
namespace App\Jobs;
use App\Services\FcmSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
class SendHomeworkNotice implements ShouldQueue {
 use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;
 public int $tries=2;
 public function __construct(public int $assignmentId) {}
 public function handle(FcmSender $fcm): void {
  $assignment=DB::table('homework_assignments')->find($this->assignmentId);
  if(!$assignment || !$assignment->published_at)return;
  DB::table('homework_students')->where('group_id',$assignment->group_id)
   ->where('push_opt_in',true)->whereNotNull('fcm_token')
   ->select('id','fcm_token')->orderBy('id')->chunkById(50,function($students)use($fcm,$assignment) {
    foreach($students as $student) {
     try {$fcm->send(Crypt::decryptString($student->fcm_token),'School PDF — Homework',$assignment->title);}
     catch(\Throwable $e) {
      // FCM failures do not cancel homework publication; no secret logging.
     }
    }
   });
 }
}
