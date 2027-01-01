<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('daily_fact_settings')) {
            Schema::table('daily_fact_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('daily_fact_settings', 'push_enabled')) {
                    $table->boolean('push_enabled')->default(true);
                }
                if (!Schema::hasColumn('daily_fact_settings', 'push_time')) {
                    $table->string('push_time', 5)->default('09:00');
                }
                if (!Schema::hasColumn('daily_fact_settings', 'push_timezone')) {
                    $table->string('push_timezone', 64)->default('Asia/Kuwait');
                }
            });
        }
        if (Schema::hasTable('daily_facts') && !Schema::hasColumn('daily_facts', 'push_dispatched_at')) {
            Schema::table('daily_facts', function (Blueprint $table) {
                $table->timestamp('push_dispatched_at')->nullable();
                $table->index(['enabled', 'publish_date', 'push_dispatched_at'], 'daily_facts_push_due_index');
            });
            // Never blast pushes for facts that were already in the past when
            // this feature was installed. Today's and future facts stay due.
            DB::table('daily_facts')->where('publish_date', '<', today()->toDateString())
                ->update(['push_dispatched_at' => now()]);
        }
        if (!Schema::hasTable('daily_fact_push_deliveries')) {
            Schema::create('daily_fact_push_deliveries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('daily_fact_id')->constrained('daily_facts')->cascadeOnDelete();
                $table->foreignId('device_registration_id')->constrained('device_registrations')->cascadeOnDelete();
                $table->string('status', 24)->default('queued');
                $table->string('provider_message_id')->nullable();
                $table->string('error_message')->nullable();
                $table->timestamps();
                $table->unique(['daily_fact_id', 'device_registration_id'], 'daily_fact_push_once');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_fact_push_deliveries');
        if (Schema::hasTable('daily_facts') && Schema::hasColumn('daily_facts', 'push_dispatched_at')) {
            Schema::table('daily_facts', function (Blueprint $table) {
                $table->dropIndex('daily_facts_push_due_index');
                $table->dropColumn('push_dispatched_at');
            });
        }
        if (Schema::hasTable('daily_fact_settings')) {
            $columns = array_values(array_filter(
                ['push_enabled', 'push_time', 'push_timezone'],
                fn ($column) => Schema::hasColumn('daily_fact_settings', $column)
            ));
            if ($columns) {
                Schema::table('daily_fact_settings', fn (Blueprint $table) => $table->dropColumn($columns));
            }
        }
    }
};
