<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('marketing_page_contents', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 12);
            $table->string('slug', 80);
            $table->string('draft_title', 180)->nullable();
            $table->text('draft_summary')->nullable();
            $table->longText('draft_body')->nullable();
            $table->string('published_title', 180)->nullable();
            $table->text('published_summary')->nullable();
            $table->longText('published_body')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['locale', 'slug']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('marketing_page_contents');
    }
};
