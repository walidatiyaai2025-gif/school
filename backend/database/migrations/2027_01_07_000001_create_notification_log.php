<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('device_registrations')) {
            Schema::table('device_registrations', function (Blueprint $table) {
                if (!Schema::hasColumn('device_registrations', 'is_test_device')) {
                    $table->boolean('is_test_device')->default(false)->index();
                }
                if (!Schema::hasColumn('device_registrations', 'test_label')) {
                    $table->string('test_label', 40)->nullable();
                }
                foreach (['test_device_marked_at', 'push_token_invalid_at'] as $name) {
                    if (!Schema::hasColumn('device_registrations', $name)) {
                        $table->timestamp($name)->nullable();
                    }
                }
            });
        }

        if (!Schema::hasTable('notification_sends')) {
            Schema::create('notification_sends', function (Blueprint $table) {
                $table->id();
                $table->string('event_type', 24);
                $table->string('event_ref', 64)->nullable();
                $table->unique(['event_type', 'event_ref'], 'notification_event_once');
                $table->string('title', 200);
                $table->string('body_preview', 255);
                $table->json('data')->nullable();
                $table->foreignId('daily_fact_id')->nullable()->index()->constrained()->nullOnDelete();
                $table->foreignId('push_campaign_id')->nullable()->index()->constrained()->nullOnDelete();
                $table->boolean('is_test')->default(false);
                $table->string('triggered_by', 32);
                $table->foreignId('attempted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 16)->default('sending');
                foreach (['total_targets', 'sent_count', 'failed_count', 'skipped_count'] as $name) {
                    $table->unsignedInteger($name)->default(0);
                }
                $table->unsignedSmallInteger('retry_count')->default(0);
                $table->timestamp('started_at')->nullable()->index();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('notification_send_targets')) {
            Schema::create('notification_send_targets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('notification_send_id')->index()->constrained()->cascadeOnDelete();
                $table->foreignId('device_registration_id')->constrained()->cascadeOnDelete();
                $table->string('status', 24)->default('queued');
                $table->unsignedSmallInteger('attempts')->default(0);
                $this->resultColumns($table);
                $table->boolean('retryable')->default(true);
                $table->timestamp('first_attempted_at')->nullable();
                $table->timestamp('last_attempted_at')->nullable();
                $table->timestamps();
                $table->unique(['notification_send_id', 'device_registration_id'], 'notification_target_once');
                $table->index(['notification_send_id', 'status'], 'notification_target_status');
            });
        }

        if (!Schema::hasTable('notification_send_attempts')) {
            Schema::create('notification_send_attempts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('notification_send_target_id')->index('notification_attempt_target')
                    ->constrained()->cascadeOnDelete();
                $table->unsignedSmallInteger('attempt_no');
                $table->string('status', 24);
                $this->resultColumns($table);
                $table->timestamp('created_at');
                $table->unique(['notification_send_target_id', 'attempt_no'], 'notification_attempt_once');
            });
        }
    }

    private function resultColumns(Blueprint $table): void
    {
        $table->string('provider_message_id')->nullable();
        $table->string('error_code', 48)->nullable();
        $table->string('error_status', 48)->nullable();
        $table->unsignedSmallInteger('http_status')->nullable();
        $table->string('error_message', 255)->nullable();
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_send_attempts');
        Schema::dropIfExists('notification_send_targets');
        Schema::dropIfExists('notification_sends');
        if (Schema::hasTable('device_registrations')) {
            $columns = array_filter(
                ['is_test_device', 'test_label', 'test_device_marked_at', 'push_token_invalid_at'],
                fn ($name) => Schema::hasColumn('device_registrations', $name)
            );
            if ($columns) {
                Schema::table('device_registrations', function (Blueprint $table) use ($columns) {
                    if (in_array('is_test_device', $columns, true)) {
                        $table->dropIndex(['is_test_device']);
                    }
                    $table->dropColumn(array_values($columns));
                });
            }
        }
    }
};
