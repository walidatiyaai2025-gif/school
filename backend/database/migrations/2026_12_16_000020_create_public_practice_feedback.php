<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void {
  if (!Schema::hasTable('public_practice_likes')) {
   Schema::create('public_practice_likes',function(Blueprint $t){
    $t->foreignId('student_id')->constrained('public_practice_students')->cascadeOnDelete();
    $t->foreignId('question_id')->constrained('public_practice_questions')->cascadeOnDelete();
    $t->timestamps();$t->primary(['student_id','question_id']);$t->index('question_id');
   });
  }
  if (!Schema::hasTable('public_practice_question_reports')) {
   Schema::create('public_practice_question_reports',function(Blueprint $t){
    $t->foreignId('student_id')->constrained('public_practice_students')->cascadeOnDelete();
    $t->foreignId('question_id')->constrained('public_practice_questions')->cascadeOnDelete();
    $t->string('reason',30);$t->timestamp('resolved_at')->nullable();$t->timestamps();
    $t->primary(['student_id','question_id']);$t->index(['question_id','resolved_at']);$t->index('resolved_at');
   });
  }
 }
 public function down(): void {
  Schema::dropIfExists('public_practice_question_reports');
  Schema::dropIfExists('public_practice_likes');
 }
};
