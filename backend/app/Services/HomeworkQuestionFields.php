<?php
namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HomeworkQuestionFields {
    /** Shared by question creation/editing. Always preserve option indexes. */
    public function validate(Request $request): array {
        $data = $request->validate([
            'category' => 'required|string|max:120',
            'tags' => 'nullable|string|max:300',
            'type' => ['required', Rule::in(['mcq', 'true_false'])],
            'body' => 'required|string|max:2000',
            'options' => 'required|array|min:2|max:6',
            'options.*' => 'nullable|string|max:400',
            'correct_index' => 'required|integer|min:0|max:5',
            'points' => 'required|integer|min:1|max:100',
        ]);
        $raw = array_map(fn($value)=>trim((string)($value ?? '')), $data['options']);
        $options = [];
        $gap = false;
        foreach ($raw as $value) {
            if ($value === '') { $gap = true; continue; }
            if ($gap) throw ValidationException::withMessages([
                'options' => 'Fill option slots in order without gaps / املأ الاختيارات بالترتيب دون فراغات.',
            ]);
            $options[] = $value;
        }
        if (count($options) < 2 || ($data['type']==='true_false' && count($options)!==2)) {
            throw ValidationException::withMessages([
                'options' => 'Use 2–6 choices, or exactly 2 for True/False / اختر من ٢ إلى ٦ إجابات أو إجابتين للصح والخطأ.',
            ]);
        }
        if ((int)$data['correct_index'] >= count($options)) {
            throw ValidationException::withMessages([
                'correct_index' => 'The correct choice must refer to a filled option / الإجابة الصحيحة خارج الاختيارات.',
            ]);
        }
        $tags = array_values(array_unique(array_filter(
            array_map('trim', explode(',', str_replace('،', ',', (string)($data['tags']??'')))),
            fn($tag)=>$tag !== ''
        )));
        if (count($tags)>8 || collect($tags)->contains(fn($tag)=>mb_strlen($tag)>45)) {
            throw ValidationException::withMessages([
                'tags'=>'Up to 8 tags, maximum 45 chars each / حتى ٨ وسوم، ٤٥ حرفًا للوسم.',
            ]);
        }
        return [
            'category'=>trim($data['category']),
            'tags'=>json_encode($tags, JSON_UNESCAPED_UNICODE),
            'type'=>$data['type'],
            'body'=>trim($data['body']),
            'options'=>json_encode($options, JSON_UNESCAPED_UNICODE),
            'correct_index'=>(int)$data['correct_index'],
            'points'=>(int)$data['points'],
        ];
    }
}
