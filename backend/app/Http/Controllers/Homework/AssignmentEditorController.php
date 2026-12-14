<?php
namespace App\Http\Controllers\Homework;

use Illuminate\Http\Request;
use App\Services\HomeworkSubjects;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentEditorController {
    private function own(int $id): object {
        return DB::table('homework_assignments')->where('teacher_id', Auth::id())
            ->find($id) ?: abort(404);
    }

    public function edit(Request $request, int $assignment) {
        $record=$this->own($assignment);
        $teacher=(int)Auth::id();
        $groups=DB::table('homework_groups')->where('teacher_id',$teacher)->orderBy('name')->get();
        $subjects=DB::table('homework_subjects')->where('teacher_id',$teacher)->orderBy('name')->get();
        $existing=DB::table('homework_items')->where('assignment_id',$assignment)
            ->orderBy('sort_order')->get();
        $questionIds=$existing->pluck('question_id')->filter()->map(fn($v)=>(int)$v)->all();
        $recentIds=DB::table('homework_bank_questions')->where('teacher_id',$teacher)
            ->orderByDesc('id')->limit(250)->pluck('id')->all();
        $questions=DB::table('homework_bank_questions')->where('teacher_id',$teacher)
            ->whereIn('id',array_values(array_unique(array_merge($questionIds,$recentIds))))
            ->orderByDesc('id')->get();
        $categoryCounts=DB::table('homework_bank_questions')->where('teacher_id',$teacher)
            ->select('category')->selectRaw('COUNT(*) as total')->groupBy('category')->orderBy('category')->get();
        $tagCounts=[];
        foreach(DB::table('homework_bank_questions')->where('teacher_id',$teacher)->select('tags')->cursor() as $row) {
            $raw=$row->tags;
            foreach(json_decode($raw,true)?:[] as $tag) {
                $tag=(string)$tag;
                if($tag!=='')$tagCounts[$tag]=($tagCounts[$tag]??0)+1;
            }
        }
        uksort($tagCounts,'strnatcasecmp');
        return view('homework.edit-assignment',[
            'lang'=>$request->session()->get('homework_lang','ar'),
            'assignment'=>$record,'groups'=>$groups,'subjects'=>$subjects,'questions'=>$questions,
            'items'=>$existing,'selectedIds'=>$questionIds,'categoryCounts'=>$categoryCounts,
            'tagCounts'=>$tagCounts,
        ]);
    }

    public function update(Request $request, int $assignment) {
        $this->own($assignment);
        $data=$request->validate([
            'title'=>'required|string|max:160',
            'due_at'=>'nullable|date',
            'group_id'=>'sometimes|required|integer',
            'subject_id'=>'nullable|integer|min:1',
            'kind'=>'sometimes|in:homework,quiz',
            'allow_retakes'=>'sometimes|boolean',
        ]);
        $teacher=(int)Auth::id();
        DB::transaction(function()use($assignment,$data,$teacher){
            $row=DB::table('homework_assignments')->where('teacher_id',$teacher)
                ->where('id',$assignment)->lockForUpdate()->first();
            abort_unless($row,404);
            $changes=[
                'title'=>trim($data['title']),
                'subject_id'=>HomeworkSubjects::resolve($teacher,$data['subject_id']??$row->subject_id),
                'kind'=>$data['kind']??($row->kind??'homework'),
                'due_at'=>$data['due_at']??null,
                'allow_retakes'=>(bool)($data['allow_retakes']??false),
                'updated_at'=>now(),
            ];
            if(isset($data['group_id'])) {
                $group=DB::table('homework_groups')->where('teacher_id',$teacher)
                    ->find((int)$data['group_id']);
                abort_unless($group,404);
                // Once published, never reassign to a different class.
                abort_if($row->published_at && $row->group_id!==(int)$data['group_id'],
                    409,'PUBLISHED_GROUP_IMMUTABLE');
                if(!$row->published_at)$changes['group_id']=$group->id;
            }
            DB::table('homework_assignments')->where('id',$assignment)->update($changes);
        });
        return redirect()->route('homework.assignments.edit',$assignment)
            ->with('ok','Homework settings saved / تم تعديل إعدادات الواجب.');
    }

    public function replaceQuestions(Request $request, int $assignment) {
        $current=$this->own($assignment);
        abort_if($current->published_at,409,'PUBLISHED_QUESTIONS_IMMUTABLE');
        $data=$request->validate([
            'question_ids'=>'sometimes|array|max:50',
            'question_ids.*'=>'integer|distinct',
            'selected_categories'=>'sometimes|array|max:30',
            'selected_categories.*'=>'required|string|max:120|distinct',
            'selected_tags'=>'sometimes|array|max:30',
            'selected_tags.*'=>'required|string|max:45|distinct',
            'exclude_question_ids'=>'sometimes|array|max:250',
            'exclude_question_ids.*'=>'integer|distinct',
        ]);
        $teacher=(int)Auth::id();
        $subjectId=HomeworkSubjects::resolve($teacher,$this->own($assignment)->subject_id);
        $manualIds=array_map('intval',$data['question_ids']??[]);
        $categories=$data['selected_categories']??[];
        $tags=$data['selected_tags']??[];
        $exclude=array_flip(array_map('intval',$data['exclude_question_ids']??[]));
        if(!$manualIds && !$categories && !$tags) {
            throw ValidationException::withMessages([
                'question_ids'=>'Choose one or more questions/categories/tags / اختر أسئلة أو تصنيفًا أو تاجًا.',
            ]);
        }
        // Resolve against this teacher only. Never trust IDs passed by the page.
        $manual=collect();
        if($manualIds) {
            $manual=HomeworkSubjects::scopeQuestions(DB::table('homework_bank_questions')->where('teacher_id',$teacher),$subjectId)
                ->whereIn('id',$manualIds)->get()->keyBy('id');
            if($manual->count()!==count($manualIds)) {
                throw ValidationException::withMessages([
                    'question_ids'=>'Invalid question selection / سؤال غير مسموح.',
                ]);
            }
        }
        $selected=[];
        foreach($manualIds as $id) {
            if(!isset($exclude[$id]))$selected[$id]=$manual[$id];
        }
        if($categories || $tags) {
            $q=HomeworkSubjects::scopeQuestions(DB::table('homework_bank_questions')->where('teacher_id',$teacher),$subjectId)
                ->where(function($builder)use($categories,$tags){
                    if($categories)$builder->whereIn('category',$categories);
                    foreach($tags as $tag)$builder->orWhereJsonContains('tags',$tag);
                });
            if($exclude)$q->whereNotIn('id',array_keys($exclude));
            foreach($q->orderBy('id')->limit(51)->get() as $item)$selected[$item->id]=$item;
        }
        if(count($selected)<1 || count($selected)>50) {
            throw ValidationException::withMessages([
                'question_ids'=>'Homework must contain 1 to 50 selected questions / يجب اختيار من سؤال إلى ٥٠ سؤالًا.',
            ]);
        }
        DB::transaction(function()use($assignment,$teacher,$selected){
            $row=DB::table('homework_assignments')->where('teacher_id',$teacher)
                ->where('id',$assignment)->lockForUpdate()->first();
            abort_unless($row,404);
            abort_if($row->published_at,409,'PUBLISHED_QUESTIONS_IMMUTABLE');
            abort_if(DB::table('homework_submissions')->where('assignment_id',$assignment)->exists(),
                409,'GRADED_QUESTIONS_IMMUTABLE');
            DB::table('homework_items')->where('assignment_id',$assignment)->delete();
            $i=0;
            foreach($selected as $question){
                DB::table('homework_items')->insert([
                    'assignment_id'=>$assignment,'question_id'=>$question->id,
                    'body'=>$question->body,'options'=>$question->options,
                    'type'=>$question->type,'answer_key'=>$question->answer_key,
                    'correct_index'=>$question->correct_index,'points'=>$question->points,
                    'sort_order'=>$i++,
                ]);
            }
            DB::table('homework_assignments')->where('id',$assignment)->update(['updated_at'=>now()]);
        });
        return redirect()->route('homework.assignments.edit',$assignment)
            ->with('ok','Draft questions updated / تم تحديث أسئلة المسودة.');
    }
}
