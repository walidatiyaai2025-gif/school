<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HomeworkStudentAccessLinks {
    public const EXPIRY_HOURS = 72;

    /**
     * Mint a strong, short-lived bearer invitation, not the student's password.
     * Revoking every previous unused link stops old WhatsApp shares from remaining
     * valid after the teacher creates a replacement.
     */
    public function issue(int $teacherId, int $groupId, int $studentId): string {
        return DB::transaction(function () use ($teacherId, $groupId, $studentId) {
            $group = DB::table('homework_groups')->where('teacher_id', $teacherId)->find($groupId);
            abort_unless($group, 404);
            $student = DB::table('homework_students')->where('group_id', $groupId)
                ->where('id', $studentId)->lockForUpdate()->first();
            abort_unless($student, 404);
            DB::table('homework_student_access_links')->where('student_id', $studentId)
                ->whereNull('used_at')->whereNull('revoked_at')
                ->update(['revoked_at'=>now(),'updated_at'=>now()]);
            $secret = bin2hex(random_bytes(32));
            DB::table('homework_student_access_links')->insert([
                'student_id'=>$studentId,'issued_by'=>$teacherId,
                'token_hash'=>hash('sha256',$secret),
                'expires_at'=>now()->addHours(self::EXPIRY_HOURS),
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            return $secret;
        });
    }

    public function revokeStudent(int $studentId): void {
        DB::table('homework_student_access_links')->where('student_id', $studentId)
            ->whereNull('used_at')->whereNull('revoked_at')
            ->update(['revoked_at'=>now(),'updated_at'=>now()]);
    }

    /**
     * Atomic one-time link redemption: a link can grant exactly one new session
     * even if opened on two devices simultaneously.
     */
    public function redeem(string $secret, string $platform, HomeworkSessions $sessions): ?array {
        if (!preg_match('/^[a-f0-9]{64}$/D', $secret) ||
            !in_array($platform,['android','ios','web'],true)) return null;
        $hash=hash('sha256',$secret);
        return DB::transaction(function () use ($hash, $platform, $sessions) {
            $invitation=DB::table('homework_student_access_links')
                ->where('token_hash',$hash)->lockForUpdate()->first();
            if (!$invitation || $invitation->used_at || $invitation->revoked_at ||
                now()->greaterThanOrEqualTo($invitation->expires_at)) return null;
            $student=DB::table('homework_students')->where('id',$invitation->student_id)
                ->lockForUpdate()->first();
            if (!$student) return null;
            $teacher=DB::table('users')->where('id',$invitation->issued_by)->first();
            $group=DB::table('homework_groups')
                ->where('id',$student->group_id)->where('teacher_id',$invitation->issued_by)->first();
            if (!$teacher || $teacher->role!=='teacher' || !$teacher->is_active || !$group) return null;
            DB::table('homework_student_access_links')->where('id',$invitation->id)
                ->update(['used_at'=>now(),'updated_at'=>now()]);
            // Same semantics as password login: immediately invalidate every
            // previous app/web student session, never expose the password.
            return $sessions->issueForStudent((int)$student->id, $platform);
        },3);
    }
}
