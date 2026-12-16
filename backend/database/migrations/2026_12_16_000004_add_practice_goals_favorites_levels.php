<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('public_practice_settings',function(Blueprint $t){
   $t->unsignedTinyInteger('review_below')->default(60);
   $t->unsignedTinyInteger('strong_at')->default(80);
   $t->unsignedSmallInteger('minimum_topic_sample')->default(3);
   $t->unsignedSmallInteger('daily_goal')->default(10);
  });
  Schema::table('public_practice_students',fn(Blueprint $t)=>$t->unsignedSmallInteger('daily_goal')->nullable());
  Schema::create('public_practice_favorites',function(Blueprint $t){
   $t->foreignId('student_id')->constrained('public_practice_students')->cascadeOnDelete();
   $t->foreignId('question_id')->constrained('public_practice_questions')->cascadeOnDelete();
   $t->timestamps();$t->primary(['student_id','question_id']);
  });
 }
 public function down(): void {
  Schema::dropIfExists('public_practice_favorites');
  Schema::table('public_practice_students',fn(Blueprint $t)=>$t->dropColumn('daily_goal'));
  Schema::table('public_practice_settings',fn(Blueprint $t)=>$t->dropColumn(['review_below','strong_at','minimum_topic_sample','daily_goal']));
 }
};
