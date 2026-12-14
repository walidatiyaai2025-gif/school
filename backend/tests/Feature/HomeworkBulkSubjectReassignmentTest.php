<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeworkBulkSubjectReassignmentTest extends TestCase
{
    use RefreshDatabase;

    private function teacher(string $email): User
    {
        return User::create([
            'name' => 'Test Teacher', 'email' => $email,
            'password' => Hash::make('StrongTeacherPass-123'), 'role' => 'teacher',
            'is_active' => true,
        ]);
    }

    private function subject(User $teacher, string $name): int
    {
        return (int) DB::table('homework_subjects')->insertGetId([
            'teacher_id' => $teacher->id, 'name' => $name,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function question(User $teacher, ?int $subject, string $category, array $tags, string $body): int
    {
        return (int) DB::table('homework_bank_questions')->insertGetId([
            'teacher_id' => $teacher->id, 'subject_id' => $subject,
            'category' => $category, 'tags' => json_encode($tags),
            'type' => 'mcq', 'body' => $body,
            'options' => json_encode(['Yes', 'No']),
            'correct_index' => 0, 'points' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function previewToken(array $filters): string
    {
        $response = $this->post('/teacher/questions/bulk-subjects/preview', $filters)
            ->assertOk()->assertSee('preview_token');
        $this->assertMatchesRegularExpression(
            '/name="preview_token"\s+value="[a-f0-9]{64}"/',
            $response->getContent()
        );
        preg_match('/name="preview_token"\s+value="([a-f0-9]{64})"/', $response->getContent(), $matches);
        return $matches[1];
    }

    public function test_categories_or_tags_bulk_move_with_preview_and_preserved_published_results(): void
    {
        $teacher = $this->teacher('bulk-subject@example.invalid');
        $other = $this->teacher('other-bulk-subject@example.invalid');
        $general = $this->subject($teacher, 'General');
        $math = $this->subject($teacher, 'Mathematics');
        $science = $this->subject($teacher, 'Science');
        $otherSubject = $this->subject($other, 'Foreign');
        $a = $this->question($teacher, $general, 'Geometry', ['Unit 2'], 'Q-A');
        $b = $this->question($teacher, $science, 'Chemistry', ['Unit 2'], 'Q-B');
        $c = $this->question($teacher, $math, 'Geometry', ['Other'], 'Q-C');
        $d = $this->question($teacher, $science, 'History', ['Other'], 'Q-D');
        $legacy = $this->question($teacher, null, 'Geometry', [], 'Q-Legacy');
        $foreign = $this->question($other, $otherSubject, 'Geometry', ['Unit 2'], 'Q-FOREIGN');

        $group = (int) DB::table('homework_groups')->insertGetId([
            'teacher_id' => $teacher->id, 'name' => 'Grade 7',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $student = (int) DB::table('homework_students')->insertGetId([
            'group_id' => $group, 'name' => 'Student A', 'login_code' => 'BULK98765',
            'password' => Hash::make('StudentStrongPass-123'),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $assignment = (int) DB::table('homework_assignments')->insertGetId([
            'teacher_id' => $teacher->id, 'group_id' => $group, 'subject_id' => $general,
            'kind' => 'homework', 'title' => 'Historical Homework', 'published_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('homework_items')->insert([
            'assignment_id' => $assignment, 'question_id' => $a, 'body' => 'Q-A',
            'type' => 'mcq', 'options' => json_encode(['Yes', 'No']),
            'correct_index' => 0, 'points' => 2, 'sort_order' => 0,
        ]);
        DB::table('homework_submissions')->insert([
            'assignment_id' => $assignment, 'student_id' => $student,
            'answers' => json_encode(['1' => 0]), 'score' => 2, 'total' => 2,
            'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($teacher)->get('/teacher?view=questions&lang=en')
            ->assertOk()->assertSee('Bulk assign questions to a subject')
            ->assertSee('name="selected_categories[]"', false)
            ->assertSee('name="selected_tags[]"', false);
        $token = $this->previewToken([
            'target_subject_id' => $math,
            'selected_categories' => ['Geometry'],
            'selected_tags' => ['Unit 2'],
        ]);
        // Matching set = A, B, C and legacy. C is already in Math.
        $this->assertSame($general, (int) DB::table('homework_bank_questions')->find($a)->subject_id);
        $this->post('/teacher/questions/bulk-subjects/confirm', [
            'preview_token' => $token,
        ])->assertRedirect('/teacher?view=questions')->assertSessionHas('ok');

        foreach ([$a, $b, $c, $legacy] as $id) {
            $this->assertDatabaseHas('homework_bank_questions', ['id' => $id, 'subject_id' => $math]);
        }
        $this->assertDatabaseHas('homework_bank_questions', ['id' => $d, 'subject_id' => $science]);
        $this->assertDatabaseHas('homework_bank_questions', ['id' => $foreign, 'subject_id' => $otherSubject]);
        $this->assertDatabaseHas('homework_items', [
            'assignment_id' => $assignment, 'body' => 'Q-A', 'question_id' => $a,
            'correct_index' => 0, 'points' => 2,
        ]);
        $this->assertDatabaseHas('homework_assignments', ['id' => $assignment, 'subject_id' => $general]);
        $this->assertDatabaseHas('homework_submissions', [
            'assignment_id' => $assignment, 'student_id' => $student, 'score' => 2,
        ]);
        $this->post('/teacher/questions/bulk-subjects/confirm', [
            'preview_token' => $token,
        ])->assertForbidden();
    }

    public function test_source_subject_filter_and_stale_preview_prevent_unintended_bulk_changes(): void
    {
        $teacher = $this->teacher('bulk-stale@example.invalid');
        $general = $this->subject($teacher, 'General');
        $math = $this->subject($teacher, 'Math');
        $science = $this->subject($teacher, 'Science');
        $a = $this->question($teacher, $general, 'Fractions', ['Grade 7'], 'General fractions');
        $b = $this->question($teacher, $science, 'Fractions', ['Grade 7'], 'Science fractions');

        $this->actingAs($teacher);
        $filters = [
            'source_subject_id' => $general, 'target_subject_id' => $math,
            'selected_categories' => ['Fractions'],
        ];
        $token = $this->previewToken($filters);
        // Material changes after preview reject the entire transaction, not a partial move.
        DB::table('homework_bank_questions')->where('id', $a)->update(['category' => 'Other']);
        $this->post('/teacher/questions/bulk-subjects/confirm', [
            'preview_token' => $token,
        ])->assertRedirect()->assertSessionHasErrors('selected_categories');
        $this->assertDatabaseHas('homework_bank_questions', ['id' => $a, 'subject_id' => $general]);
        $this->assertDatabaseHas('homework_bank_questions', ['id' => $b, 'subject_id' => $science]);

        DB::table('homework_bank_questions')->where('id', $a)->update(['category' => 'Fractions']);
        $newToken = $this->previewToken($filters);
        $this->post('/teacher/questions/bulk-subjects/confirm', [
            'preview_token' => $newToken,
        ])->assertRedirect('/teacher?view=questions');
        $this->assertDatabaseHas('homework_bank_questions', ['id' => $a, 'subject_id' => $math]);
        $this->assertDatabaseHas('homework_bank_questions', ['id' => $b, 'subject_id' => $science]);
    }

    public function test_guardrails_reject_no_filters_foreign_subjects_and_cross_teacher_confirmation(): void
    {
        $teacher = $this->teacher('bulk-guards@example.invalid');
        $other = $this->teacher('bulk-guards-other@example.invalid');
        $general = $this->subject($teacher, 'General');
        $science = $this->subject($teacher, 'Science');
        $foreignSubject = $this->subject($other, 'Private');
        $id = $this->question($teacher, $general, 'Physics', ['Unit 1'], 'Private bank item');

        $this->actingAs($teacher)->post('/teacher/questions/bulk-subjects/preview', [
            'target_subject_id' => $science,
        ])->assertSessionHasErrors('selected_categories');
        $this->post('/teacher/questions/bulk-subjects/preview', [
            'target_subject_id' => $foreignSubject, 'selected_tags' => ['Unit 1'],
        ])->assertSessionHasErrors('subject_id');
        $this->post('/teacher/questions/bulk-subjects/preview', [
            'source_subject_id' => $foreignSubject,
            'target_subject_id' => $science, 'selected_tags' => ['Unit 1'],
        ])->assertSessionHasErrors('subject_id');
        $token = $this->previewToken([
            'target_subject_id' => $science, 'selected_tags' => ['Unit 1'],
        ]);
        $this->actingAs($other)->post('/teacher/questions/bulk-subjects/confirm', [
            'preview_token' => $token,
        ])->assertForbidden();
        $this->assertDatabaseHas('homework_bank_questions', ['id' => $id, 'subject_id' => $general]);
    }
}
