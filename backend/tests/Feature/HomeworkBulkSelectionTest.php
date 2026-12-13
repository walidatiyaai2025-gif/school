<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeworkBulkSelectionTest extends TestCase {
    use RefreshDatabase;

    private function teacher(string $email = 'bulk-teacher@example.invalid'): User {
        return User::create([
            'name' => 'Bulk Teacher', 'email' => $email,
            'password' => Hash::make('Test-Teacher-Secret-123'),
            'role' => 'teacher', 'is_active' => true,
        ]);
    }

    private function group(User $teacher): int {
        return DB::table('homework_groups')->insertGetId([
            'teacher_id' => $teacher->id, 'name' => 'Grade 7',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function question(User $teacher, string $body, string $category, array $tags = []): int {
        return DB::table('homework_bank_questions')->insertGetId([
            'teacher_id' => $teacher->id, 'category' => $category,
            'tags' => json_encode($tags, JSON_UNESCAPED_UNICODE),
            'type' => 'mcq', 'body' => $body,
            'options' => '["A","B"]', 'correct_index' => 1, 'points' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function create(int $group, array $selection): \Illuminate\Testing\TestResponse {
        return $this->post('/teacher/assignments', array_merge([
            'group_id' => $group, 'title' => 'Selection-based homework',
        ], $selection));
    }

    public function test_teacher_sees_bulk_category_tag_controls_in_both_languages(): void {
        $teacher = $this->teacher();
        $this->question($teacher, 'Q1', 'Science', ['Unit 2', 'Easy']);
        $this->question($teacher, 'Q2', 'Science', ['Unit 2']);
        $this->question($teacher, 'Q3', 'Math', ['Easy']);
        $this->actingAs($teacher)->get('/teacher?view=homework&lang=en')
            ->assertOk()
            ->assertSee('Select all by category')
            ->assertSee('Select all by tag')
            ->assertSee('name="selected_categories[]"', false)
            ->assertSee('name="selected_tags[]"', false)
            ->assertSee('name="exclude_question_ids[]"', false)
            ->assertSee('Science')
            ->assertSee('Unit 2');
        $this->actingAs($teacher)->get('/teacher?view=homework&lang=ar')
            ->assertOk()
            ->assertSee('إضافة كل أسئلة التصنيف')
            ->assertSee('إضافة كل أسئلة التاج');
    }

    public function test_whole_category_adds_all_own_questions_without_manual_ids(): void {
        $teacher = $this->teacher();
        $group = $this->group($teacher);
        $a = $this->question($teacher, 'Q1', 'Science', ['Unit 2']);
        $b = $this->question($teacher, 'Q2', 'Science', ['Unit 3']);
        $this->question($teacher, 'Q3', 'Math', ['Unit 2']);
        $this->actingAs($teacher);
        $this->create($group, ['selected_categories' => ['Science']])->assertRedirect();
        $assignment = DB::table('homework_assignments')->first();
        $items = DB::table('homework_items')->where('assignment_id', $assignment->id)->orderBy('sort_order')->get();
        $this->assertSame([$a, $b], $items->pluck('question_id')->all());
        $this->assertSame([0, 1], $items->pluck('sort_order')->all());
        $this->assertSame(1, (int) DB::table('homework_assignments')->count());
        $this->assertSame(0, (int) DB::table('homework_submissions')->count());
        $this->assertNull($assignment->published_at);
    }

    public function test_tag_selects_all_matching_questions_including_other_categories(): void {
        $teacher = $this->teacher();
        $group = $this->group($teacher);
        $a = $this->question($teacher, 'Q1', 'Science', ['Easy', 'Unit 2']);
        $this->question($teacher, 'Q2', 'Science', ['Difficult']);
        $b = $this->question($teacher, 'Q3', 'Math', ['Easy']);
        $this->actingAs($teacher);
        $this->create($group, ['selected_tags' => ['Easy']])->assertRedirect();
        $selected = DB::table('homework_items')->orderBy('sort_order')->pluck('question_id')->all();
        $this->assertSame([$a, $b], $selected);
    }

    public function test_multi_category_tag_union_deduplicates_and_explicit_exclusion_wins(): void {
        $teacher = $this->teacher();
        $group = $this->group($teacher);
        $a = $this->question($teacher, 'Science Q1', 'Science', ['Easy']);
        $b = $this->question($teacher, 'Science Q2', 'Science', ['Hard']);
        $c = $this->question($teacher, 'Math Q3', 'Math', ['Easy']);
        $d = $this->question($teacher, 'Arabic Q4', 'Arabic', ['Grammar']);
        $this->actingAs($teacher);
        $this->create($group, [
            'selected_categories' => ['Science'],
            'selected_tags' => ['Easy'],
            'question_ids' => [$d],
            'exclude_question_ids' => [$b],
        ])->assertRedirect();
        $ids = DB::table('homework_items')->orderBy('sort_order')->pluck('question_id')->all();
        $this->assertCount(3, $ids);
        $this->assertSame([$d, $a, $c], $ids);
        $this->assertNotContains($b, $ids);
    }

    public function test_category_selection_does_not_truncate_to_last_250_shown_questions(): void {
        $teacher = $this->teacher();
        $group = $this->group($teacher);
        $original = $this->question($teacher, 'Oldest science question', 'Science', ['Unit 1']);
        for ($i = 0; $i < 260; $i++) {
            $this->question($teacher, 'Recent math '.$i, 'Math', ['Other']);
        }
        $this->actingAs($teacher)->get('/teacher?view=homework')
            ->assertOk()->assertSee('Science')
            ->assertDontSee('Oldest science question');
        $this->create($group, ['selected_categories' => ['Science']])->assertRedirect();
        $this->assertDatabaseHas('homework_items', ['question_id' => $original]);
    }

    public function test_more_than_50_questions_is_rejected_without_creating_draft(): void {
        $teacher = $this->teacher();
        $group = $this->group($teacher);
        for ($i = 0; $i < 51; $i++) $this->question($teacher, 'Q'.$i, 'Big Unit', ['Huge']);
        $this->actingAs($teacher);
        $this->create($group, ['selected_categories' => ['Big Unit']])
            ->assertRedirect()->assertSessionHasErrors('question_ids');
        $this->assertDatabaseCount('homework_assignments', 0);
        $this->assertDatabaseCount('homework_items', 0);
    }

    public function test_another_teachers_questions_are_not_added_by_matching_tag_or_category(): void {
        $teacher = $this->teacher();
        $other = $this->teacher('other-bulk@example.invalid');
        $group = $this->group($teacher);
        $ownId = $this->question($teacher, 'Own Q', 'Science', ['Easy']);
        $otherId = $this->question($other, 'Foreign Q', 'Science', ['Easy']);
        $this->actingAs($teacher);
        $this->create($group, ['selected_categories' => ['Science'], 'selected_tags' => ['Easy']])
            ->assertRedirect();
        $this->assertDatabaseHas('homework_items', ['question_id' => $ownId]);
        $this->assertDatabaseMissing('homework_items', ['question_id' => $otherId]);
        $this->assertDatabaseCount('homework_items', 1);
        $this->create($group, [
            'selected_categories' => ['Science'],
            'question_ids' => [$otherId],
        ])->assertRedirect()->assertSessionHasErrors('question_ids');
        $this->assertDatabaseCount('homework_assignments', 1);
    }

    public function test_selecting_only_foreign_categories_or_tags_creates_no_homework(): void {
        $teacher = $this->teacher();
        $other = $this->teacher('other2@example.invalid');
        $group = $this->group($teacher);
        $this->question($other, 'Foreign Q', 'History', ['Private']);
        $this->actingAs($teacher);
        $this->create($group, ['selected_categories' => ['History'], 'selected_tags' => ['Private']])
            ->assertRedirect()->assertSessionHasErrors('question_ids');
        $this->assertDatabaseCount('homework_assignments', 0);
    }

    public function test_existing_manual_question_selection_still_works(): void {
        $teacher = $this->teacher();
        $group = $this->group($teacher);
        $q = $this->question($teacher, 'Manual question', 'Science', ['Unit 1']);
        $this->actingAs($teacher);
        $this->create($group, ['question_ids' => [$q]])->assertRedirect();
        $this->assertDatabaseCount('homework_items', 1);
        $this->assertDatabaseHas('homework_items', ['question_id' => $q]);
    }
}
