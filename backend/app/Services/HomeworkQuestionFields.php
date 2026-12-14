<?php
namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HomeworkQuestionFields {
    /** Common teacher create/edit validation for all four question types. */
    public function validate(Request $request): array {
        $type = $request->input('type', 'mcq');
        $interactive = in_array($type, ['matching', 'ordering'], true);
        $data = $request->validate([
            'category' => 'required|string|max:120',
            'subject_id' => 'nullable|integer|min:1',
            'tags' => 'nullable|string|max:300',
            'type' => ['required', Rule::in(HomeworkInteractiveQuestions::TYPES)],
            'body' => 'required|string|max:2000',
            'points' => 'required|integer|min:1|max:100',
            'options' => $interactive ? 'prohibited' : 'required|array|min:2|max:6',
            'options.*' => 'nullable|string|max:400',
            'correct_index' => $interactive ? 'prohibited' : 'required|integer|min:0|max:5',
            'left_items' => $type === 'matching' ? 'required|array|min:2|max:8' : 'prohibited',
            'left_items.*' => 'nullable|string|max:400',
            'right_items' => $type === 'matching' ? 'required|array|min:2|max:8' : 'prohibited',
            'right_items.*' => 'nullable|string|max:400',
            'order_items' => $type === 'ordering' ? 'required|array|min:2|max:8' : 'prohibited',
            'order_items.*' => 'nullable|string|max:400',
        ]);
        $tags = array_values(array_unique(array_filter(
            array_map('trim', explode(',', str_replace('،', ',', (string)($data['tags']??'')))),
            fn($tag)=>$tag !== ''
        )));
        if (count($tags)>8 || collect($tags)->contains(fn($tag)=>mb_strlen($tag)>45)) {
            throw ValidationException::withMessages([
                'tags'=>'Up to 8 tags, maximum 45 chars each / حتى ٨ وسوم، ٤٥ حرفًا للوسم.',
            ]);
        }
        $common = [
            'category'=>trim($data['category']),
            'tags'=>json_encode($tags, JSON_UNESCAPED_UNICODE),
            'type'=>$data['type'],
            'body'=>trim($data['body']),
            'points'=>(int)$data['points'],
        ];

        if ($interactive) {
            return $common + HomeworkInteractiveQuestions::compose($type, $data);
        }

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
        if (count($options) < 2 || ($type==='true_false' && count($options)!==2)) {
            throw ValidationException::withMessages([
                'options' => 'Use 2–6 choices, or exactly 2 for True/False / اختر من ٢ إلى ٦ إجابات أو إجابتين للصح والخطأ.',
            ]);
        }
        if ((int)$data['correct_index'] >= count($options)) {
            throw ValidationException::withMessages([
                'correct_index' => 'The correct choice must refer to a filled option / الإجابة الصحيحة خارج الاختيارات.',
            ]);
        }
        return $common + [
            'options'=>json_encode($options, JSON_UNESCAPED_UNICODE),
            'answer_key'=>null,
            'correct_index'=>(int)$data['correct_index'],
        ];
    }
}
