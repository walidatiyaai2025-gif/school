<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('public_practice_students', function (Blueprint $table) {
            $table->char('claimed_email_hash', 64)->nullable()->index();
            $table->timestamp('verified_at')->nullable()->change();
        });
    }
    public function down(): void
    {
        if (DB::table('public_practice_students')->whereNull('verified_at')->exists()) {
            throw new RuntimeException('Device practice profiles exist; rollback requires a data-preserving recovery plan.');
        }
        Schema::table('public_practice_students', function (Blueprint $table) {
            $table->dropIndex(['claimed_email_hash']);
            $table->dropColumn('claimed_email_hash');
            $table->timestamp('verified_at')->nullable(false)->change();
        });
    }
};
