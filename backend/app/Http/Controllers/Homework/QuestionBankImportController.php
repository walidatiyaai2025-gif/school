<?php
namespace App\Http\Controllers\Homework;

use App\Services\HomeworkQuestionSpreadsheet;
use App\Services\HomeworkSubjects;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionBankImportController {
    private const SESSION_KEY = 'schoolpdf_question_import_v1';
    private const TTL_SECONDS = 1800;

    public function template(HomeworkQuestionSpreadsheet $sheet): BinaryFileResponse {
        $file = $sheet->templateFile(true);
        return response()->download($file, 'SchoolPDF-QuestionBank-Template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend(true);
    }

    private function storagePath(int $owner, string $token): string {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) abort(404);
        return 'teacher-question-imports/'.$owner.'/'.$token.'.enc';
    }

    private function forget(Request $request): void {
        $current = $request->session()->get(self::SESSION_KEY);
        if (is_array($current) &&
            ($current['teacher_id'] ?? null) === Auth::id() &&
            is_string($current['token'] ?? null) &&
            preg_match('/^[a-f0-9]{32}$/', $current['token'])) {
            Storage::disk('local')->delete($this->storagePath((int)Auth::id(), $current['token']));
        }
        $request->session()->forget(self::SESSION_KEY);
    }

    /**
     * Preview file belongs to BOTH this session and the authenticated teacher.
     * The encrypted server-side staging file never appears under public_html.
     */
    private function staged(Request $request): ?array {
        $current = $request->session()->get(self::SESSION_KEY);
        if (!is_array($current) || ($current['teacher_id'] ?? null) !== Auth::id() ||
            !is_string($current['token'] ?? null) ||
            !preg_match('/^[a-f0-9]{32}$/', $current['token']) ||
            !is_int($current['created_at'] ?? null) ||
            time() - $current['created_at'] > self::TTL_SECONDS) {
            $this->forget($request);
            return null;
        }
        $path = $this->storagePath((int)Auth::id(), $current['token']);
        $disk = Storage::disk('local');
        if (!$disk->exists($path)) {
            $this->forget($request);
            return null;
        }
        try {
            $data = json_decode(Crypt::decryptString($disk->get($path)), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($data) || ($data['teacher_id'] ?? null) !== Auth::id() ||
                !isset($data['records'], $data['errors'], $data['total'])) {
                $this->forget($request);
                return null;
            }
            return $data;
        } catch (\Throwable $error) {
            $this->forget($request);
            return null;
        }
    }

    private function duplicates(int $teacher, array $records, int $subjectId): array {
        if (!$records) return [];
        $academic=array_filter($records,fn($q)=>!empty($q['academic']));
        $records=array_filter($records,fn($q)=>empty($q['academic']));
        $academicDuplicates=[];
        foreach($academic as $row){
            $meta=$row['academic'];
            $query=DB::table('homework_bank_questions as q')->join('homework_subjects as s','s.id','=','q.subject_id')
              ->where('q.teacher_id',$teacher)->where('s.teacher_id',$teacher)->where('s.name',$meta['subject'])
              ->where('q.body',$row['body'])->where('q.type',$row['type'])->where('q.category',$row['category']);
            foreach(['country','certificate','grade','term','topic'] as $field)$query->where('q.'.$field,$meta[$field]);
            if($query->exists())$academicDuplicates[]=(int)$row['row'];
        }
        if(!$records)return $academicDuplicates;
        $bodies = array_values(array_unique(array_column($records, 'body')));
        $existing = DB::table('homework_bank_questions')
            ->where('teacher_id', $teacher)
            ->whereIn('body', $bodies)
            ->when(DB::table('homework_subjects')->where('id',$subjectId)->where('name','General')->exists(),
                fn($q)=>$q->where(fn($s)=>$s->where('subject_id',$subjectId)->orWhereNull('subject_id')),
                fn($q)=>$q->where('subject_id',$subjectId))
            ->get(['body', 'category', 'type']);
        $known = [];
        foreach ($existing as $q) {
            $known[mb_strtolower(trim($q->category).'|'.$q->type.'|'.trim($q->body))] = true;
        }
        $duplicates = [];
        foreach ($records as $row) {
            $key = mb_strtolower(trim($row['category']).'|'.$row['type'].'|'.trim($row['body']));
            if (isset($known[$key])) $duplicates[] = (int) $row['row'];
        }
        return array_merge($academicDuplicates,$duplicates);
    }

    public function preview(Request $request, HomeworkQuestionSpreadsheet $sheet): RedirectResponse {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:3072'],
            'subject_id' => 'nullable|integer|min:1',
        ]);
        $data = $sheet->parse($validated['file']);
        $teacher = (int) Auth::id();
        $subjectId=HomeworkSubjects::resolve($teacher,$validated['subject_id']??null);
        $data['subject_id']=$subjectId;
        $dupRows = $this->duplicates($teacher, $data['records'],$subjectId);
        foreach ($dupRows as $row) {
            $data['errors'][] = ['row' => $row,
                'message' => 'Already present in your bank / السؤال موجود مسبقًا في بنكك.'];
        }
        $this->forget($request);
        $token = bin2hex(random_bytes(16));
        $payload = $data + ['teacher_id' => $teacher];
        $path = $this->storagePath($teacher, $token);
        $written = Storage::disk('local')->put($path, Crypt::encryptString(
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
        ));
        if (!$written) {
            throw ValidationException::withMessages(['file' => 'Cannot store private import preview.']);
        }
        $request->session()->put(self::SESSION_KEY, [
            'teacher_id' => $teacher, 'token' => $token, 'created_at' => time(),
        ]);
        return redirect()->route('homework.questions.import.review');
    }

    public function review(Request $request) {
        $preview = $this->staged($request);
        if (!$preview) {
            return redirect()->route('homework.teacher.dashboard', ['view' => 'questions'])
                ->withErrors(['file' => 'Import expired. Upload the Excel file again.']);
        }
        $lang = $request->session()->get('homework_lang', 'ar');
        return response()->view('homework.question-import-review', [
            'lang' => $lang, 'preview' => $preview,
            'subjectName'=>DB::table('homework_subjects')->where('teacher_id',Auth::id())->where('id',$preview['subject_id']??0)->value('name'),
            'canConfirm' => count($preview['errors']) === 0 && count($preview['records']) > 0,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function confirm(Request $request): RedirectResponse {
        $preview = $this->staged($request);
        if (!$preview) {
            return redirect()->route('homework.teacher.dashboard', ['view' => 'questions'])
                ->withErrors(['file' => 'Import expired. Upload the Excel file again.']);
        }
        if ($preview['errors'] || !$preview['records'] ||
            count($preview['records']) > HomeworkQuestionSpreadsheet::MAX_QUESTIONS) {
            return redirect()->route('homework.questions.import.review')
                ->withErrors(['file' => 'Fix all spreadsheet errors before confirming.']);
        }
        $teacher = (int) Auth::id();
        $subjectId=HomeworkSubjects::resolve($teacher,$preview['subject_id']??null);
        // Recheck under a teacher row lock to serialize concurrent import
        // confirmations. All-or-nothing: never partially save a bad workbook.
        DB::transaction(function () use ($teacher, $preview,$subjectId): void {
            $owner = DB::table('users')->where('id', $teacher)->lockForUpdate()->first();
            if (!$owner || $owner->role !== 'teacher' || !$owner->is_active) abort(403);
            if ($this->duplicates($teacher, $preview['records'],$subjectId)) {
                throw ValidationException::withMessages(['file' =>
                    'Some questions were added since preview. Reload and review the Excel file.']);
            }
            $now = now();
            $insert = [];
            foreach ($preview['records'] as $q) {
                $metadata=$q['academic']??[];
                $rowSubject=$subjectId;
                if($metadata){
                    DB::table('homework_subjects')->insertOrIgnore(['teacher_id'=>$teacher,'name'=>$metadata['subject'],'created_at'=>$now,'updated_at'=>$now]);
                    $rowSubject=(int)DB::table('homework_subjects')->where('teacher_id',$teacher)->where('name',$metadata['subject'])->value('id');
                }
                $insert[] = array_replace(array_fill_keys(['country','certificate','grade','term','topic'],null),array_intersect_key($metadata,array_flip(['country','certificate','grade','term','topic']))) + [
                    // NEVER use a teacher_id supplied by Excel or the browser.
                    'teacher_id' => $teacher,'subject_id'=>$rowSubject,
                    'category' => $q['category'],
                    'tags' => json_encode($q['tags'], JSON_UNESCAPED_UNICODE),
                    'type' => $q['type'], 'body' => $q['body'],
                    'options' => json_encode($q['options'], JSON_UNESCAPED_UNICODE),
                    'answer_key' => $q['answer_key'] === null ? null : json_encode($q['answer_key']),
                    'correct_index' => $q['correct_index'],
                    'points' => $q['points'],
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
            foreach (array_chunk($insert, 100) as $batch) {
                DB::table('homework_bank_questions')->insert($batch);
            }
        }, 3);
        $count = count($preview['records']);
        $this->forget($request);
        return redirect()->route('homework.teacher.dashboard', ['view' => 'questions'])
            ->with('ok', $count.' questions imported to YOUR bank / تم استيراد '.$count.' سؤالًا إلى بنكك.');
    }

    public function cancel(Request $request): RedirectResponse {
        $this->forget($request);
        return redirect()->route('homework.teacher.dashboard', ['view' => 'questions'])
            ->with('ok', 'Import cancelled / تم إلغاء الاستيراد.');
    }
}
