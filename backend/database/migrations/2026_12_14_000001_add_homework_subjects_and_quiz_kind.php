<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Non-destructive backfill: pre-existing homework and questions stay usable. */
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('homework_subjects')) {
            Schema::create('homework_subjects',function(Blueprint $t) {
                $t->id();
                $t->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
                $t->string('name',120);
                $t->timestamps();
                $t->unique(['teacher_id','name']);
            });
        }
        foreach (['homework_bank_questions','homework_assignments'] as $table) {
            if (!Schema::hasColumn($table,'subject_id')) {
                Schema::table($table,function(Blueprint $t) {
                    $t->foreignId('subject_id')->nullable()->constrained('homework_subjects')->nullOnDelete();
                });
            }
        }
        if (!Schema::hasColumn('homework_assignments','kind')) {
            Schema::table('homework_assignments',function(Blueprint $t) {
                $t->string('kind',16)->default('homework');
            });
        }
        $teachers=DB::table('homework_bank_questions')->distinct()->pluck('teacher_id')
            ->merge(DB::table('homework_assignments')->distinct()->pluck('teacher_id'))->unique();
        foreach ($teachers as $teacher) {
            DB::table('homework_subjects')->insertOrIgnore([
                'teacher_id'=>$teacher,'name'=>'General','created_at'=>now(),'updated_at'=>now(),
            ]);
            $subject=DB::table('homework_subjects')->where('teacher_id',$teacher)->where('name','General')->value('id');
            DB::table('homework_bank_questions')->where('teacher_id',$teacher)->whereNull('subject_id')->update(['subject_id'=>$subject]);
            DB::table('homework_assignments')->where('teacher_id',$teacher)->whereNull('subject_id')->update(['subject_id'=>$subject]);
        }
    }
    public function down(): void {
        throw new \RuntimeException('Subject classification is data-bearing: restore a verified backup instead of destructive rollback.');
    }
};
