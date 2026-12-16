<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Super Admin, read-only monitoring of teacher-managed homework.
 * Mounted exclusively inside the existing installed -> admin middleware group.
 */
class HomeworkOversightController
{
    private function lang(Request $request): string
    {
        return $request->query('lang') === 'en' ? 'en' : 'ar';
    }

    public function index(Request $request)
    {
        $lang = $this->lang($request);
        $search = trim((string) $request->query('q', ''));
        abort_if(mb_strlen($search) > 120, 422);

        $teachers = DB::table('users as u')
            ->where('u.role', 'teacher')
            ->select('u.id', 'u.name', 'u.email', 'u.is_active', 'u.created_at')
            ->selectSub(fn ($q) => $q->from('homework_groups as g')
                ->selectRaw('COUNT(*)')->whereColumn('g.teacher_id', 'u.id'), 'groups_count')
            ->selectSub(fn ($q) => $q->from('homework_students as s')
                ->join('homework_groups as g', 'g.id', '=', 's.group_id')
                ->selectRaw('COUNT(*)')->whereColumn('g.teacher_id', 'u.id'), 'students_count')
            ->selectSub(fn ($q) => $q->from('homework_assignments as a')
                ->selectRaw('COUNT(*)')->whereColumn('a.teacher_id', 'u.id'), 'assignments_count')
            ->when($search !== '', fn ($q) => $q->where(function ($match) use ($search) {
                $match->where('u.name', 'like', '%'.$search.'%')
                    ->orWhere('u.email', 'like', '%'.$search.'%');
            }))
            ->orderByDesc('u.id')
            ->paginate(\App\Support\AdminGrid::size($request))->withQueryString();

        $totals = [
            'teachers' => DB::table('users')->where('role', 'teacher')->count(),
            'groups' => DB::table('homework_groups')->count(),
            'students' => DB::table('homework_students')->count(),
            'assignments' => DB::table('homework_assignments')->whereNotNull('published_at')->count(),
            'submissions' => DB::table('homework_submissions')->count(),
        ];

        return view('admin.homework-oversight', compact('lang', 'teachers', 'totals', 'search'))
            ->with('screen', 'teachers');
    }

    public function teacher(Request $request, int $teacher)
    {
        $lang = $this->lang($request);
        $teacherRecord = DB::table('users')->where('role', 'teacher')
            ->select('id', 'name', 'email', 'is_active', 'created_at')->find($teacher);
        abort_unless($teacherRecord, 404);

        $groups = DB::table('homework_groups as g')->where('g.teacher_id', $teacher)
            ->select('g.id', 'g.name', 'g.created_at')
            ->selectSub(fn ($q) => $q->from('homework_students as s')
                ->selectRaw('COUNT(*)')->whereColumn('s.group_id', 'g.id'), 'students_count')
            ->selectSub(fn ($q) => $q->from('homework_assignments as a')
                ->selectRaw('COUNT(*)')->whereColumn('a.group_id', 'g.id'), 'assignments_count')
            ->orderByDesc('g.id')->paginate(\App\Support\AdminGrid::size($request,'groups_page'), ['*'], 'groups_page')->withQueryString();

        $questions = DB::table('homework_bank_questions')
            ->where('teacher_id', $teacher)
            ->select('id', 'body', 'category', 'tags', 'type', 'points')
            ->orderByDesc('id')->paginate(\App\Support\AdminGrid::size($request,'questions_page'), ['*'], 'questions_page')->withQueryString();

        $counts = [
            'questions' => DB::table('homework_bank_questions')->where('teacher_id', $teacher)->count(),
            'submissions' => DB::table('homework_submissions as s')
                ->join('homework_assignments as a', 'a.id', '=', 's.assignment_id')
                ->where('a.teacher_id', $teacher)->count(),
        ];

        return view('admin.homework-oversight', compact('lang', 'teacherRecord',
            'groups', 'questions', 'counts'))->with('screen', 'teacher');
    }

    public function group(Request $request, int $group)
    {
        $lang = $this->lang($request);
        $groupRecord = DB::table('homework_groups as g')
            ->join('users as u', 'u.id', '=', 'g.teacher_id')
            ->where('u.role', 'teacher')->where('g.id', $group)
            ->select('g.id', 'g.name', 'g.teacher_id', 'u.name as teacher_name')
            ->first();
        abort_unless($groupRecord, 404);

        // PII minimized: never select a password, FCM token or session token.
        $students = DB::table('homework_students')
            ->where('group_id', $group)
            ->select('id', 'name', 'active_platform', 'last_login_at')
            ->orderBy('name')->paginate(\App\Support\AdminGrid::size($request,'students_page'), ['*'], 'students_page')->withQueryString();

        $assignments = DB::table('homework_assignments as a')
            ->where('a.group_id', $group)
            ->select('a.id', 'a.title', 'a.due_at', 'a.published_at')
            ->selectSub(fn ($q) => $q->from('homework_submissions as s')
                ->selectRaw('COUNT(*)')->whereColumn('s.assignment_id', 'a.id'), 'submissions_count')
            ->orderByDesc('a.id')->paginate(\App\Support\AdminGrid::size($request,'assignments_page'), ['*'], 'assignments_page')->withQueryString();

        $studentCount = DB::table('homework_students')->where('group_id', $group)->count();

        return view('admin.homework-oversight', compact('lang', 'groupRecord',
            'students', 'assignments', 'studentCount'))->with('screen', 'group');
    }

    public function assignment(Request $request, int $assignment)
    {
        $lang = $this->lang($request);
        $assignmentRecord = DB::table('homework_assignments as a')
            ->join('homework_groups as g', 'g.id', '=', 'a.group_id')
            ->join('users as u', 'u.id', '=', 'a.teacher_id')
            ->where('u.role', 'teacher')->where('a.id', $assignment)
            ->select('a.id', 'a.title', 'a.group_id', 'a.due_at', 'a.published_at',
                'g.name as group_name', 'g.teacher_id', 'u.name as teacher_name')
            ->first();
        abort_unless($assignmentRecord, 404);

        $items = DB::table('homework_items')->where('assignment_id', $assignment)
            ->select('body', 'options', 'correct_index', 'points', 'sort_order')
            ->orderBy('sort_order')->get();

        $students = DB::table('homework_students as st')
            ->where('st.group_id', $assignmentRecord->group_id)
            ->leftJoin('homework_submissions as sub', function ($join) use ($assignment) {
                $join->on('sub.student_id', '=', 'st.id')
                    ->where('sub.assignment_id', '=', $assignment);
            })
            ->select('st.id', 'st.name', 'sub.score', 'sub.total', 'sub.submitted_at')
            ->orderBy('st.name')->paginate(\App\Support\AdminGrid::size($request))->withQueryString();

        $counts = [
            'students' => DB::table('homework_students')
                ->where('group_id', $assignmentRecord->group_id)->count(),
            'submitted' => DB::table('homework_submissions')
                ->where('assignment_id', $assignment)->count(),
        ];

        return view('admin.homework-oversight', compact('lang', 'assignmentRecord',
            'items', 'students', 'counts'))->with('screen', 'assignment');
    }
}
