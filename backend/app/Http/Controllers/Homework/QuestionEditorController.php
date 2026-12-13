<?php
namespace App\Http\Controllers\Homework;

use App\Services\HomeworkQuestionFields;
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
        return view('homework.edit-question',['lang'=>$lang,'question'=>$record]);
    }
    public function update(Request $request, int $question, HomeworkQuestionFields $fields) {
        $this->own($question);
        $changes=$fields->validate($request);
        DB::table('homework_bank_questions')->where('teacher_id',Auth::id())
            ->where('id',$question)->update($changes+['updated_at'=>now()]);
        // Existing homework_items are immutable snapshots; editing the bank
        // never changes already-assigned questions, answers or student grades.
        return redirect()->route('homework.teacher.dashboard',['view'=>'questions'])
            ->with('ok','Question updated. Existing homework snapshots unchanged / تم تعديل السؤال دون تغيير الواجبات السابقة.');
    }
}
