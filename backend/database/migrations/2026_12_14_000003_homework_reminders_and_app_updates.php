<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('homework_reminders')) {
            Schema::create('homework_reminders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('assignment_id')->constrained('homework_assignments')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('homework_students')->cascadeOnDelete();
                $table->foreignId('last_sent_by')->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('reminder_count')->default(1);
                $table->timestamp('last_reminded_at');
                $table->timestamps();
                $table->unique(['assignment_id', 'student_id'], 'homework_reminder_student_unique');
            });
        }
        if (!Schema::hasTable('mobile_update_policies')) {
            Schema::create('mobile_update_policies', function (Blueprint $table) {
                $table->id();
                $table->string('platform', 16)->unique();
                $table->unsignedInteger('latest_build')->default(0);
                $table->unsignedInteger('min_supported_build')->default(0);
                $table->boolean('release_published')->default(false);
                $table->boolean('force_update')->default(false);
                $table->string('store_url', 512)->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Update policy and reminders are operational records; their loss is avoidable.
        // A verified database backup is required before an intentional reversal.
        throw new RuntimeException('Homework reminder history and mobile update policy must not be deleted on rollback.');
    }
};
