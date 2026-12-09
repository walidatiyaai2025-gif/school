<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('rewarded_ad_attempts', function (Blueprint $table) {
            $table->id();
            $table->char('token_hash', 64)->unique();
            $table->string('ad_unit_id', 100);
            $table->string('platform', 10);
            $table->string('game', 20);
            $table->string('transaction_id', 128)->nullable()->unique();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('rewarded_ad_attempts');
    }
};
