<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void {
  if(!Schema::hasTable('homework_student_access_links')){
   Schema::create('homework_student_access_links',function(Blueprint $t){
    $t->id();
    $t->foreignId('student_id')->constrained('homework_students')->cascadeOnDelete();
    $t->foreignId('issued_by')->constrained('users')->cascadeOnDelete();
    $t->char('token_hash',64)->unique();
    $t->timestamp('expires_at');
    $t->timestamp('used_at')->nullable();
    $t->timestamp('revoked_at')->nullable();
    $t->timestamps();
    $t->index(['student_id','expires_at']);
   });
  }
 }
 public function down(): void {
  // Only deletes invitation links; cannot remove student or homework records.
  Schema::dropIfExists('homework_student_access_links');
 }
};
