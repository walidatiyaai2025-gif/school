<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Teacher-owned subjects. Legacy clients without a subject use General. */
final class HomeworkSubjects {
    /** Null subject values inserted by older clients are legacy General questions. */
    public static function scopeQuestions(\Illuminate\Database\Query\Builder $query, int $subjectId): \Illuminate\Database\Query\Builder {
        $isGeneral=DB::table('homework_subjects')->where('id',$subjectId)->where('name','General')->exists();
        return $query->where(function($q)use($subjectId,$isGeneral){
            $q->where('subject_id',$subjectId);
            if($isGeneral)$q->orWhereNull('subject_id');
        });
    }
    public static function resolve(int $teacher, mixed $subjectId): int {
        if ($subjectId !== null && $subjectId !== '') {
            $id=(int)$subjectId;
            if ($id>0 && DB::table('homework_subjects')->where('teacher_id',$teacher)->where('id',$id)->exists()) return $id;
            throw ValidationException::withMessages(['subject_id'=>'Select one of your subjects / اختر مادة من المواد الخاصة بك.']);
        }
        $query=DB::table('homework_subjects')->where('teacher_id',$teacher)->where('name','General');
        $id=$query->value('id');
        if ($id) return (int)$id;
        DB::table('homework_subjects')->insertOrIgnore([
            'teacher_id'=>$teacher,'name'=>'General','created_at'=>now(),'updated_at'=>now(),
        ]);
        return (int)DB::table('homework_subjects')->where('teacher_id',$teacher)->where('name','General')->value('id');
    }
}
