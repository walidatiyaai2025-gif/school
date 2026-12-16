<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void {
  Schema::create('public_practice_settings',function(Blueprint $t){
   $t->unsignedInteger('id')->primary();$t->boolean('enabled')->default(false);
  });
  DB::table('public_practice_settings')->insert(['id'=>1,'enabled'=>false]);
  Schema::create('public_practice_topics',function(Blueprint $t){
   $t->id();$t->char('path_hash',64)->unique();
   foreach(['country','certificate','grade','term','subject','topic'] as $field)$t->string($field,120);
   $t->boolean('published')->default(false);$t->timestamps();
   $t->index(['published','country']);
  });
  Schema::create('public_practice_questions',function(Blueprint $t){
   $t->id();$t->foreignId('topic_id')->constrained('public_practice_topics')->restrictOnDelete();
   $t->string('category',120);$t->json('tags');$t->string('type',20);
   $t->text('body');$t->json('options');$t->json('answer_key')->nullable();
   $t->unsignedTinyInteger('correct_index');$t->unsignedSmallInteger('points');
   $t->boolean('published')->default(false);$t->timestamps();
   $t->index(['topic_id','published']);
  });
  Schema::create('public_practice_students',function(Blueprint $t){
   $t->id();$t->char('email_hash',64)->unique();$t->text('email_encrypted');
   $t->char('token_hash',64)->nullable()->unique();$t->char('device_hash',64)->nullable();
   $t->timestamp('verified_at');$t->timestamp('session_expires_at')->nullable();$t->timestamps();
  });
  Schema::create('public_practice_email_challenges',function(Blueprint $t){
   $t->char('id',32)->primary();$t->char('email_hash',64)->index();$t->text('email_encrypted');
   $t->char('device_hash',64);$t->char('code_hash',64);
   $t->foreignId('student_id')->nullable()->constrained('public_practice_students')->cascadeOnDelete();
   $t->unsignedTinyInteger('attempts')->default(0);$t->timestamp('expires_at')->index();$t->timestamps();
  });
  Schema::create('public_practice_attempts',function(Blueprint $t){
   $t->id();$t->foreignId('student_id')->constrained('public_practice_students')->cascadeOnDelete();
   $t->char('request_id',36);$t->json('curriculum');$t->json('answers')->nullable();
   $t->decimal('score',10,2)->nullable();$t->unsignedInteger('total');
   $t->timestamp('submitted_at')->nullable();$t->timestamps();
   $t->unique(['student_id','request_id']);$t->index(['student_id','submitted_at']);
  });
  Schema::create('public_practice_items',function(Blueprint $t){
   $t->id();$t->foreignId('attempt_id')->constrained('public_practice_attempts')->cascadeOnDelete();
   $t->foreignId('question_id')->nullable()->constrained('public_practice_questions')->nullOnDelete();
   $t->foreignId('topic_id')->constrained('public_practice_topics')->restrictOnDelete();
   $t->text('body');$t->string('type',20);$t->json('options');$t->json('answer_key')->nullable();
   $t->unsignedTinyInteger('correct_index');$t->unsignedSmallInteger('points');
   $t->decimal('earned',7,2)->nullable();$t->unsignedSmallInteger('sort_order');
   $t->index(['attempt_id','sort_order']);$t->index(['question_id','attempt_id']);
  });
 }
 public function down(): void {
  foreach(['public_practice_items','public_practice_attempts','public_practice_email_challenges','public_practice_students','public_practice_questions','public_practice_topics','public_practice_settings'] as $table) Schema::dropIfExists($table);
 }
};
