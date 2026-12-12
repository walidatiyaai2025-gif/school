<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void {
  Schema::create('homework_groups',function(Blueprint $t){
   $t->id();$t->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
   $t->string('name',120);$t->timestamps();$t->index(['teacher_id','name']);
  });
  Schema::create('homework_students',function(Blueprint $t){
   $t->id();$t->foreignId('group_id')->constrained('homework_groups')->cascadeOnDelete();
   $t->string('name',120);$t->string('login_code',24)->unique();
   $t->string('password');$t->char('active_token_hash',64)->nullable();
   $t->string('active_platform',24)->nullable();$t->timestamp('last_login_at')->nullable();
   $t->text('fcm_token')->nullable();$t->boolean('push_opt_in')->default(false);
   $t->timestamps();$t->index(['group_id','name']);
  });
  Schema::create('homework_bank_questions',function(Blueprint $t){
   $t->id();$t->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
   $t->string('category',120);$t->json('tags');$t->string('type',20);
   $t->text('body');$t->json('options');$t->unsignedTinyInteger('correct_index');
   $t->unsignedSmallInteger('points')->default(1);$t->timestamps();$t->index(['teacher_id','category']);
  });
  Schema::create('homework_assignments',function(Blueprint $t){
   $t->id();$t->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
   $t->foreignId('group_id')->constrained('homework_groups')->cascadeOnDelete();
   $t->string('title',160);$t->timestamp('due_at')->nullable();
   $t->timestamp('published_at')->nullable();$t->timestamps();$t->index(['group_id','published_at']);
  });
  Schema::create('homework_items',function(Blueprint $t){
   $t->id();$t->foreignId('assignment_id')->constrained('homework_assignments')->cascadeOnDelete();
   $t->foreignId('question_id')->nullable()->constrained('homework_bank_questions')->nullOnDelete();
   $t->text('body');$t->json('options');$t->unsignedTinyInteger('correct_index');
   $t->unsignedSmallInteger('points');$t->unsignedSmallInteger('sort_order')->default(0);
   $t->index(['assignment_id','sort_order']);
  });
  Schema::create('homework_submissions',function(Blueprint $t){
   $t->id();$t->foreignId('assignment_id')->constrained('homework_assignments')->cascadeOnDelete();
   $t->foreignId('student_id')->constrained('homework_students')->cascadeOnDelete();
   $t->json('answers');$t->unsignedInteger('score');$t->unsignedInteger('total');
   $t->timestamp('submitted_at');$t->timestamps();$t->unique(['assignment_id','student_id']);
  });
  Schema::create('homework_notices',function(Blueprint $t){
   $t->id();$t->foreignId('student_id')->constrained('homework_students')->cascadeOnDelete();
   $t->string('kind',30);$t->string('title_ar',180);$t->string('title_en',180);
   $t->text('body_ar')->nullable();$t->text('body_en')->nullable();
   $t->timestamp('read_at')->nullable();$t->timestamps();$t->index(['student_id','read_at']);
  });
 }
 public function down(): void {
  foreach(['homework_notices','homework_submissions','homework_items','homework_assignments',
   'homework_bank_questions','homework_students','homework_groups'] as $table) Schema::dropIfExists($table);
 }
};
