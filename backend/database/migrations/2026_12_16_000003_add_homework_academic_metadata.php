<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('homework_bank_questions',function(Blueprint $t){
   foreach(['country','certificate','grade','term','topic'] as $field)$t->string($field,120)->nullable();
  });
 }
 public function down(): void {
  Schema::table('homework_bank_questions',fn(Blueprint $t)=>$t->dropColumn(['country','certificate','grade','term','topic']));
 }
};
