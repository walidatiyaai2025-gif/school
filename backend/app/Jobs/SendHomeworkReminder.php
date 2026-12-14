<?php
namespace App\Jobs;

use App\Services\FcmSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class SendHomeworkReminder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public int $assignmentId, public array $studentIds) {}

    public function handle(FcmSender $fcm): void
    {
        $assignment = DB::table('homework_assignments')
            ->where('id', $this->assignmentId)->whereNotNull('published_at')->first();
        if (!$assignment) return;
        $students = DB::table('homework_students')
            ->where('group_id', $assignment->group_id)
            ->whereIn('id', $this->studentIds)
            ->where('push_opt_in', true)->whereNotNull('fcm_token')
            ->whereNotIn('id', DB::table('homework_submissions')
                ->where('assignment_id', $assignment->id)->select('student_id'))
            ->get(['id', 'fcm_token']);
        foreach ($students as $student) {
            try {
                $fcm->send(
                    Crypt::decryptString($student->fcm_token),
                    'School PDF — Homework reminder',
                    $assignment->title
                );
            } catch (\Throwable $exception) {
                // In-app notification already committed; FCM is best effort.
                // Never log tokens or service account secrets.
            }
        }
    }
}
