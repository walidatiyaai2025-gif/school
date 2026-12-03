<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('marketing_media', function (Blueprint $table) {
            $table->id();
            $table->char('token', 32)->unique();
            $table->string('extension', 5);
            $table->string('mime_type', 30);
            $table->string('original_name', 190);
            $table->string('alt_text', 180);
            $table->unsignedBigInteger('bytes');
            $table->char('sha256', 64);
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('marketing_media');
    }
};
