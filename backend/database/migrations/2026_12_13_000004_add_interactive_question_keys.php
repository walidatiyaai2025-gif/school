<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Immutable answer keys and question types on homework snapshots. Old MCQ/TF
 * answers remain valid; new matching/ordering question data is separate.
 */
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('homework_bank_questions', 'answer_key')) {
            Schema::table('homework_bank_questions', function (Blueprint $table) {
                $table->json('answer_key')->nullable();
            });
        }
        if (!Schema::hasColumn('homework_items', 'type')) {
            Schema::table('homework_items', function (Blueprint $table) {
                $table->string('type', 20)->default('mcq');
            });
        }
        if (!Schema::hasColumn('homework_items', 'answer_key')) {
            Schema::table('homework_items', function (Blueprint $table) {
                $table->json('answer_key')->nullable();
            });
        }
    }

    public function down(): void {
        // No destructive database downgrade: a released match/ordering answer
        // key is part of historical grading and should never be removed.
        throw new \RuntimeException(
            'Interactive homework answer keys are irreversible. Restore the verified backup for recovery.'
        );
    }
};
