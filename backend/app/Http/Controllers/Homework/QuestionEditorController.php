<?php
namespace App\Http\Controllers\Homework;

use App\Services\HomeworkQuestionFields;
use App\Services\HomeworkSubjects;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class QuestionEditorController {
    private function own(int $id): object {
        return DB::table('homework_bank_questions')
            ->where('teacher_id', Auth::id())->find($id) ?: abort(404);
    }
    public function edit(Request $request, int $question) {
        $record=$this->own($question);
        $lang=$request->session()->get('homework_lang','ar');
        return view('homework.edit-question',['lang'=>$lang,'question'=>$record,
            'subjects'=>DB::table('homework_subjects')->where('teacher_id',Auth::id())->orderBy('name')->get()]);
    }
    public function update(Request $request, int $question, HomeworkQuestionFields $fields) {
        $record=$this->own($question);
        $changes=$fields->validate($request);
        $changes['subject_id']=HomeworkSubjects::resolve((int)Auth::id(),$request->input('subject_id',$record->subject_id));
        DB::transaction(function()use($question,$changes){
            $teacher=(int)Auth::id();
            \App\Services\QuestionBankDuplicates::lock($teacher);
            $this->own($question);
            \App\Services\QuestionBankDuplicates::assertNew($changes,$teacher,$question);
            DB::table('homework_bank_questions')->where('teacher_id',$teacher)
                ->where('id',$question)->update($changes+['updated_at'=>now()]);
        },3);
        // Existing homework_items are immutable snapshots; editing the bank
        // never changes already-assigned questions, answers or student grades.
        return redirect()->route('homework.teacher.dashboard',['view'=>'questions'])
            ->with('ok','Question updated. Existing homework snapshots unchanged / تم تعديل السؤال دون تغيير الواجبات السابقة.');
    }
}
