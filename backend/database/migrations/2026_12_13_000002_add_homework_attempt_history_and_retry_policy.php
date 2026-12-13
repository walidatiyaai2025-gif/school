<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Add opt-in retakes while retaining homework_submissions as the backwards
 * compatible "latest result" record for existing web/mobile/admin clients.
 */
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('homework_assignments', 'allow_retakes')) {
            Schema::table('homework_assignments', function (Blueprint $table) {
                $table->boolean('allow_retakes')->default(false);
            });
        }
        if (!Schema::hasTable('homework_submission_attempts')) {
            Schema::create('homework_submission_attempts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('assignment_id')->constrained('homework_assignments')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('homework_students')->cascadeOnDelete();
                $table->unsignedInteger('attempt_number');
                $table->json('answers');
                $table->unsignedInteger('score');
                $table->unsignedInteger('total');
                $table->timestamp('submitted_at');
                $table->timestamps();
                $table->unique(['assignment_id', 'student_id', 'attempt_number'], 'homework_attempt_unique');
                $table->index(['student_id', 'assignment_id'], 'homework_attempt_student_assignment');
            });
        }

        // Lossless compatibility migration: each historical single submission
        // is its original first attempt. Chunk and insertOrIgnore make retries
        // safe after an interrupted MySQL DDL / migration run.
        DB::table('homework_submissions')->orderBy('id')->chunkById(200, function ($rows) {
            $now = now();
            $batch = [];
            foreach ($rows as $row) {
                $batch[] = [
                    'assignment_id' => $row->assignment_id,
                    'student_id' => $row->student_id,
                    'attempt_number' => 1,
                    'answers' => $row->answers,
                    'score' => $row->score,
                    'total' => $row->total,
                    'submitted_at' => $row->submitted_at,
                    'created_at' => $row->created_at ?? $now,
                    'updated_at' => $row->updated_at ?? $now,
                ];
            }
            DB::table('homework_submission_attempts')->insertOrIgnore($batch);
        });
    }

    public function down(): void {
        // Rollback would irreversibly erase all retry history. Never silently
        // destroy student attempts during a downgrade/recovery operation.
        throw new \RuntimeException('Homework attempt history is irreversible; use the verified database backup for recovery.');
    }
};
