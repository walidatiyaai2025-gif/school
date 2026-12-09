<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('ad_settings', function (Blueprint $table) {
            $table->string('rewarded_unit_id')->nullable();
            $table->boolean('rewarded_enabled')->default(false);
        });
    }

    public function down(): void {
        Schema::table('ad_settings', function (Blueprint $table) {
            $table->dropColumn(['rewarded_unit_id', 'rewarded_enabled']);
        });
    }
};
