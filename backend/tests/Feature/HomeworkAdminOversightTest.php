<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeworkAdminOversightTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email, string $name): User
    {
        return User::create([
            'name' => $name, 'email' => $email,
            'password' => Hash::make('CI-Teacher-Password-123'),
            'role' => $role, 'is_active' => true,
        ]);
    }

    private function seedTeacher(User $teacher, string $suffix): array
    {
        $group = DB::table('homework_groups')->insertGetId([
            'teacher_id' => $teacher->id, 'name' => "Group ".$suffix,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $student = DB::table('homework_students')->insertGetId([
            'group_id' => $group, 'name' => 'Student '.$suffix,
            'login_code' => 'CODE'.$suffix, 'password' => Hash::make('Secret-'.$suffix),
            'active_platform' => 'android', 'active_token_hash' => str_repeat('f', 64),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $question = DB::table('homework_bank_questions')->insertGetId([
            'teacher_id' => $teacher->id, 'category' => 'Science',
            'tags' => json_encode(['Grade 7','Unit 2']),
            'type' => 'mcq', 'body' => 'Question '.$suffix,
            'options' => json_encode(['A', 'B']),
            'correct_index' => 1, 'points' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $assignment = DB::table('homework_assignments')->insertGetId([
            'teacher_id' => $teacher->id, 'group_id' => $group,
            'title' => 'Homework '.$suffix,
            'published_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('homework_items')->insert([
            'assignment_id' => $assignment, 'question_id' => $question,
            'body' => 'Question '.$suffix, 'options' => json_encode(['A','B']),
            'correct_index' => 1, 'points' => 2, 'sort_order' => 0,
        ]);
        DB::table('homework_submissions')->insert([
            'assignment_id' => $assignment, 'student_id' => $student,
            'answers' => json_encode(['1' => 1]), 'score' => 2, 'total' => 2,
            'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        return [$group, $student, $assignment];
    }

    public function test_admin_can_navigate_teachers_groups_students_homework_and_scores(): void
    {
        $admin = $this->user('super_admin','admin@example.invalid','Super Admin');
        $first = $this->user('teacher','a@example.invalid','Teacher Alpha');
        $second = $this->user('teacher','b@example.invalid','Teacher Beta');
        [$firstGroup, $firstStudent, $firstAssignment] = $this->seedTeacher($first, 'ALPHA');
        [$secondGroup, $secondStudent, $secondAssignment] = $this->seedTeacher($second, 'BETA');
        $this->actingAs($admin);

        $this->get('/admin')->assertOk()
            ->assertSee('المدرسون والواجبات')
            ->assertSee('/admin/homework');
        $this->get('/admin/homework')->assertOk()
            ->assertSee('Teacher Alpha')->assertSee('Teacher Beta')
            ->assertSee('2')->assertSee('1');
        $this->get('/admin/homework?q=Alpha')->assertOk()
            ->assertSee('Teacher Alpha')->assertDontSee('Teacher Beta');
        $this->get('/admin/homework/teachers/'.$first->id)->assertOk()
            ->assertSee('Group ALPHA')->assertSee('Question ALPHA')
            ->assertSee('Grade 7')->assertDontSee('Group BETA');
        $this->get('/admin/homework/groups/'.$firstGroup)->assertOk()
            ->assertSee('Student ALPHA')->assertSee('Homework ALPHA')
            ->assertDontSee('Student BETA');
        $this->get('/admin/homework/assignments/'.$firstAssignment)->assertOk()
            ->assertSee('Student ALPHA')->assertSee('2 / 2')
            ->assertSee('Question ALPHA')->assertDontSee('Student BETA');
        $this->get('/admin/homework/assignments/'.$secondAssignment)->assertOk()
            ->assertSee('Student BETA')->assertDontSee('Student ALPHA');
    }

    public function test_super_admin_oversight_never_exposes_student_password_or_session_token(): void
    {
        $admin = $this->user('super_admin', 'admin@example.invalid', 'Admin');
        $teacher = $this->user('teacher', 'teacher@example.invalid', 'Teacher');
        [$group, $student, $assignment] = $this->seedTeacher($teacher, 'PRIVATE');
        $this->actingAs($admin);
        foreach ([
            '/admin/homework',
            '/admin/homework/teachers/'.$teacher->id,
            '/admin/homework/groups/'.$group,
            '/admin/homework/assignments/'.$assignment,
        ] as $path) {
            $this->get($path)->assertOk()
                ->assertDontSee('CODEPRIVATE')
                ->assertDontSee('Secret-PRIVATE')
                ->assertDontSee(str_repeat('f',64));
        }
    }

    public function test_oversight_is_super_admin_only_and_has_no_mutating_routes(): void
    {
        $teacher = $this->user('teacher', 'teacher@example.invalid','Teacher');
        $viewer = $this->user('viewer','viewer@example.invalid','Viewer');
        $admin = $this->user('super_admin','admin@example.invalid','Admin');
        [$group, $student, $assignment] = $this->seedTeacher($teacher, 'SAFE');
        foreach ([
            '/admin/homework',
            '/admin/homework/teachers/'.$teacher->id,
            '/admin/homework/groups/'.$group,
            '/admin/homework/assignments/'.$assignment,
        ] as $path) {
            auth()->logout(); // Ensure this request is genuinely anonymous.
            $this->get($path)->assertRedirect('/admin/login');
            $this->actingAs($teacher)->get($path)->assertForbidden();
            $this->actingAs($viewer)->get($path)->assertForbidden();
            $this->actingAs($admin)->get($path)->assertOk();
        }
        $this->actingAs($admin)->delete('/admin/homework/groups/'.$group)->assertStatus(405);
        $this->assertDatabaseHas('homework_groups',['id'=>$group]);
        $this->actingAs($admin)->post('/admin/homework/assignments/'.$assignment.'/publish')
            ->assertStatus(405);
    }

    public function test_bilingual_admin_oversight_and_missing_records(): void
    {
        $admin = $this->user('super_admin','admin@example.invalid','Admin');
        $teacher = $this->user('teacher','teacher@example.invalid','Teacher');
        [$group,, $assignment] = $this->seedTeacher($teacher, 'LANG');
        $this->actingAs($admin)
            ->get('/admin/homework?lang=en')->assertOk()
            ->assertSee('Teachers &amp; Homework', false)
            ->assertSee('Read-only Super Admin oversight');
        $this->get('/admin/homework/groups/'.$group.'?lang=en')
            ->assertOk()->assertSee('Group students');
        $this->get('/admin/homework/assignments/'.$assignment.'?lang=en')
            ->assertOk()->assertSee('Student grades');
        $this->get('/admin/homework/teachers/999999')->assertNotFound();
        $this->get('/admin/homework/groups/999999')->assertNotFound();
        $this->get('/admin/homework/assignments/999999')->assertNotFound();
    }
}
