<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Preserve previous whole-number grades while supporting proportional credit
 * for correctly matched pairs. No records are rewritten or silently regraded.
 * Database-backed scores (including attempt history) retain two decimals.
 */
return new class extends Migration {
    public function up(): void {
        foreach (['homework_submissions','homework_submission_attempts'] as $name) {
            if (!Schema::hasTable($name) || !Schema::hasColumn($name,'score')) continue;
            Schema::table($name, function(Blueprint $table) {
                $table->decimal('score',10,2)->unsigned()->change();
            });
        }
    }
    public function down(): void {
        // Decimal -> integer would discard previously earned fractional marks.
        throw new \RuntimeException('Fractional homework scores cannot be downgraded without data loss. Restore a verified backup.');
    }
};
