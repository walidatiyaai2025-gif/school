<?php
namespace App\Http\Controllers\Homework;

use App\Services\HomeworkSubjects;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Two-step, teacher-owned question bank reclassification.
 * Never modifies immutable homework_items or any student submission.
 */
final class BulkQuestionSubjectsController
{
    private const SESSION_KEY = 'schoolpdf.question_subject_reassignment';

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'target_subject_id' => 'required|integer|min:1',
            'source_subject_id' => 'nullable|integer|min:1',
            'selected_categories' => 'nullable|array|max:40',
            'selected_categories.*' => 'required|string|max:120|distinct',
            'selected_tags' => 'nullable|array|max:40',
            'selected_tags.*' => 'required|string|max:45|distinct',
        ]);
        $teacher = (int) Auth::id();
        $target = HomeworkSubjects::resolve($teacher, $data['target_subject_id']);
        $source = isset($data['source_subject_id'])
            ? HomeworkSubjects::resolve($teacher, $data['source_subject_id']) : null;
        $categories = array_values($data['selected_categories'] ?? []);
        $tags = array_values($data['selected_tags'] ?? []);
        if (!$categories && !$tags) {
            throw ValidationException::withMessages([
                'selected_categories' => 'Select at least one category or tag / اختر تصنيفًا أو تاجًا واحدًا على الأقل.',
            ]);
        }
        return compact('teacher', 'target', 'source', 'categories', 'tags');
    }

    private function matching(array $filters): Builder
    {
        $query = DB::table('homework_bank_questions')
            ->where('teacher_id', $filters['teacher']);
        if ($filters['source'] !== null) {
            HomeworkSubjects::scopeQuestions($query, $filters['source']);
        }
        $categories = $filters['categories'];
        $tags = $filters['tags'];
        // The union of selected categories and tags, NOT their intersection.
        $query->where(function (Builder $q) use ($categories, $tags) {
            if ($categories) {
                $q->whereIn('category', $categories);
            }
            foreach ($tags as $tag) {
                $q->orWhereJsonContains('tags', $tag);
            }
        });
        return $query;
    }

    private function rows(array $filters, bool $lock = false)
    {
        $query = $this->matching($filters)->orderBy('id')
            ->select('id', 'subject_id', 'body', 'category', 'tags');
        if ($lock) {
            $query->lockForUpdate();
        }
        return $query->get();
    }

    private function fingerprint($rows): string
    {
        return hash('sha256', $rows->map(
            fn ($row) => implode(':', [$row->id, $row->subject_id === null ? 'NULL' : $row->subject_id, hash('sha256', $row->category.'|'.$row->tags.'|'.$row->body)])
        )->implode('|'));
    }

    private function sourceName($subjectId, $subjects): string
    {
        return $subjects->firstWhere('id', $subjectId)?->name ?? 'General';
    }

    public function preview(Request $request)
    {
        $filters = $this->filters($request);
        $rows = $this->rows($filters);
        if (!$rows->count()) {
            throw ValidationException::withMessages([
                'selected_categories' => 'No questions match these filters / لا توجد أسئلة مطابقة للتصنيفات والتاجات.',
            ]);
        }
        $subjects = DB::table('homework_subjects')
            ->where('teacher_id', $filters['teacher'])->orderBy('name')->get();
        $target = $filters['target'];
        $general = (int) $subjects->firstWhere('name', 'General')?->id;
        $toMove = $rows->filter(fn ($row) => (int) ($row->subject_id ?? $general) !== $target);
        $bySubject = $rows->groupBy(
            fn ($row) => $this->sourceName($row->subject_id, $subjects)
        )->map->count()->sortKeys();

        $token = bin2hex(random_bytes(32));
        $request->session()->put(self::SESSION_KEY, [
            'token' => $token, 'filters' => $filters,
            'fingerprint' => $this->fingerprint($rows),
            'count' => $rows->count(),
        ]);

        return view('homework.bulk-subject-preview', [
            'lang' => $request->session()->get('homework_lang', 'ar'),
            'filters' => $filters, 'subjects' => $subjects,
            'targetName' => $this->sourceName($target, $subjects),
            'sourceName' => $filters['source'] === null ? null
                : $this->sourceName($filters['source'], $subjects),
            'matchingCount' => $rows->count(), 'movingCount' => $toMove->count(),
            'unchangedCount' => $rows->count() - $toMove->count(),
            'bySubject' => $bySubject, 'examples' => $toMove->take(12),
            'token' => $token,
        ]);
    }

    public function confirm(Request $request)
    {
        $data = $request->validate([
            'preview_token' => 'required|string|size:64|regex:/^[a-f0-9]{64}$/',
        ]);
        $preview = $request->session()->get(self::SESSION_KEY);
        abort_unless(
            is_array($preview) && isset($preview['token'], $preview['filters'],
                $preview['fingerprint'], $preview['count'])
            && hash_equals($preview['token'], $data['preview_token'])
            && $preview['filters']['teacher'] === (int) Auth::id(),
            403,
            'Preview expired / انتهت صلاحية المعاينة؛ أعد المعاينة.'
        );
        // One-time confirmation. An invalid/stale snapshot cannot be replayed.
        $request->session()->forget(self::SESSION_KEY);
        $filters = $preview['filters'];
        try {
            $changed = DB::transaction(function () use ($filters, $preview) {
            $rows = $this->rows($filters, true);
            if ($rows->count() !== $preview['count'] ||
                !hash_equals($preview['fingerprint'], $this->fingerprint($rows))) {
                throw ValidationException::withMessages([
                    'selected_categories' => 'Questions changed since preview; refresh the bank and preview again / تغيرت الأسئلة منذ المعاينة؛ أعد المعاينة أولاً.',
                ]);
            }
            $subjects = DB::table('homework_subjects')
                ->where('teacher_id', $filters['teacher'])->get();
            $general = (int) $subjects->firstWhere('name', 'General')?->id;
            $target = HomeworkSubjects::resolve($filters['teacher'], $filters['target']);
            $ids = $rows->filter(fn ($row) =>
                (int) ($row->subject_id ?? $general) !== $target
            )->pluck('id');
            foreach ($ids->chunk(400) as $chunk) {
                DB::table('homework_bank_questions')
                    ->where('teacher_id', $filters['teacher'])
                    ->whereIn('id', $chunk->all())
                    ->update(['subject_id' => $target, 'updated_at' => now()]);
            }
            return $ids->count();
            }, 3);
        } catch (ValidationException $e) {
            // Preview was a POST-only page: don't redirect the browser back to it via GET.
            return redirect()->route('homework.teacher.dashboard', ['view' => 'questions'])
                ->withErrors($e->errors());
        }
        return redirect()->route('homework.teacher.dashboard', ['view' => 'questions'])
            ->with('ok', $changed.' bank questions reassigned; previously published homework and scores unchanged / تم نقل '
                .$changed.' سؤال في البنك دون تغيير الواجبات المنشورة أو الدرجات.');
    }
}
