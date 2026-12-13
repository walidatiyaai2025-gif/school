<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\HomeworkSessions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeworkStudentAccessLinksTest extends TestCase {
    use RefreshDatabase;

    private function teacher(string $email = 'link-teacher@example.invalid'): User {
        return User::create([
            'name'=>'Teacher','email'=>$email,'password'=>Hash::make('TestPass123!'),
            'role'=>'teacher','is_active'=>true,
        ]);
    }
    private function makeStudent(User $teacher): array {
        $group=DB::table('homework_groups')->insertGetId([
            'teacher_id'=>$teacher->id,'name'=>'Science Grade 7',
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        $id=DB::table('homework_students')->insertGetId([
            'group_id'=>$group,'name'=>'Student',
            'login_code'=>strtoupper(bin2hex(random_bytes(8))),
            'password'=>Hash::make('AStudentPassword55'),
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        return [$group,$id];
    }
    private function issue(User $teacher,int $group,int $id): array {
        $this->actingAs($teacher)->post("/teacher/groups/$group/students/$id/access-link")
            ->assertRedirect('/teacher?view=groups')->assertSessionHas('student_magic_link');
        $value=session('student_magic_link');
        $this->assertIsArray($value);
        $url=$value['url'];
        $path=parse_url($url,PHP_URL_PATH);
        $this->assertMatchesRegularExpression('#^/student/access/[a-f0-9]{64}$#',$path);
        return [substr($path,strrpos($path,'/')+1),$path];
    }

    public function test_personal_link_shows_web_and_mobile_choices_without_consuming_on_get(): void {
        $teacher=$this->teacher();[$group,$student]=$this->makeStudent($teacher);
        [$token,$path]=$this->issue($teacher,$group,$student);
        $response=$this->get($path.'?lang=en')->assertOk()
            ->assertSee('Continue on Web')
            ->assertSee('Continue in School PDF App')
            ->assertSee("schoolpdf://homework/access/$token")
            ->assertDontSee('student-access-redeem');
        $this->assertSame('no-referrer',$response->headers->get('Referrer-Policy'));
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        $this->assertDatabaseHas('homework_student_access_links',[
            'student_id'=>$student,'token_hash'=>hash('sha256',$token),
            'used_at'=>null,'revoked_at'=>null,
        ]);
        $this->get($path)->assertOk()->assertSee('الدخول من الويب')
            ->assertSee('الدخول من التطبيق');
        $this->assertNull(DB::table('homework_student_access_links')
            ->where('student_id',$student)->value('used_at'));
    }

    public function test_android_app_button_uses_explicit_chrome_intent_and_safe_web_fallback(): void {
        $teacher=$this->teacher();[$group,$student]=$this->makeStudent($teacher);
        [$token,$path]=$this->issue($teacher,$group,$student);
        $fallback=route('homework.student.access',['token'=>$token]).'?app=unsupported';
        $intent='intent://homework/access/'.$token
            .'#Intent;scheme=schoolpdf;package=com.fiftysols.schoolpdf;S.browser_fallback_url='
            .rawurlencode($fallback).';end';
        $this->withHeader('User-Agent','Mozilla/5.0 (Linux; Android 15; Pixel 8) Chrome/130.0 Mobile')
            ->get($path)->assertOk()->assertSee($intent,false)
            ->assertDontSee('schoolpdf://homework/access/'.$token);
        $this->get($path.'?app=unsupported')->assertOk()
            ->assertSee('تعذر فتح تطبيق School PDF')
            ->assertSee('الدخول من الويب');
        $this->assertNull(DB::table('homework_student_access_links')
            ->where('token_hash',hash('sha256',$token))->value('used_at'));
        $this->withHeader('User-Agent','Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)')
            ->get($path)->assertOk()->assertSee('schoolpdf://homework/access/'.$token);
    }

    public function test_web_choice_signs_in_once_and_opens_student_homework(): void {
        $teacher=$this->teacher();[$group,$student]=$this->makeStudent($teacher);
        [$token,$path]=$this->issue($teacher,$group,$student);
        $login=app(HomeworkSessions::class)->login(
            DB::table('homework_students')->find($student)->login_code,'AStudentPassword55','android');
        $this->assertNotNull($login);
        $this->post($path)->assertRedirect('/student');
        $this->get('/student')->assertOk()->assertSee('واجباتي');
        $this->assertNull(app(HomeworkSessions::class)->current(
            \Illuminate\Http\Request::create('/api/v1/homework/me','GET',[],[],[],[
                'HTTP_AUTHORIZATION'=>'Bearer '.$login['token'],
            ])
        ));
        $this->assertNotNull(DB::table('homework_student_access_links')
            ->where('token_hash',hash('sha256',$token))->value('used_at'));
        $this->post($path)->assertRedirect('/student/login')->assertSessionHasErrors('code');
        $this->postJson('/api/v1/homework/access',[
            'token'=>$token,'platform'=>'android',
        ])->assertStatus(410);
    }

    public function test_mobile_choice_signs_in_using_api_and_blocks_replay_and_old_session(): void {
        $teacher=$this->teacher();[$group,$student]=$this->makeStudent($teacher);
        [$token,$path]=$this->issue($teacher,$group,$student);
        $credentials=app(HomeworkSessions::class)->login(
            DB::table('homework_students')->find($student)->login_code,
            'AStudentPassword55','web');
        $this->postJson('/api/v1/homework/access',[
            'token'=>$token,'platform'=>'android',
        ])->assertOk()->assertJsonPath('student_id',$student)
            ->assertJsonPath('message','OTHER_SESSIONS_REVOKED');
        $this->withToken($credentials['token'])->getJson('/api/v1/homework/me')->assertUnauthorized();
        $this->postJson('/api/v1/homework/access',[
            'token'=>$token,'platform'=>'android',
        ])->assertStatus(410);
        $this->post($path)->assertRedirect('/student/login')->assertSessionHasErrors('code');
    }

    public function test_new_link_revokes_old_link_and_student_reset_revokes_unused_links(): void {
        $teacher=$this->teacher();[$group,$student]=$this->makeStudent($teacher);
        [$old]=$this->issue($teacher,$group,$student);
        [$new]=$this->issue($teacher,$group,$student);
        $this->assertNotEquals($new,$old);
        $this->assertNotNull(DB::table('homework_student_access_links')
            ->where('token_hash',hash('sha256',$old))->value('revoked_at'));
        $this->postJson('/api/v1/homework/access',[
            'token'=>$old,'platform'=>'android',
        ])->assertStatus(410);
        $this->actingAs($teacher)->post("/teacher/groups/$group/students/$student/access-link/revoke")
            ->assertRedirect('/teacher?view=groups');
        $this->postJson('/api/v1/homework/access',[
            'token'=>$new,'platform'=>'android',
        ])->assertStatus(410);
        [$third]=$this->issue($teacher,$group,$student);
        $this->post("/teacher/groups/$group/students/$student/password")->assertRedirect();
        $this->postJson('/api/v1/homework/access',[
            'token'=>$third,'platform'=>'android',
        ])->assertStatus(410);
    }

    public function test_expired_link_rejected_both_web_and_app(): void {
        $teacher=$this->teacher();[$group,$student]=$this->makeStudent($teacher);
        [$token,$path]=$this->issue($teacher,$group,$student);
        $this->travel(73)->hours();
        $this->get($path)->assertOk();
        $this->post($path)->assertRedirect('/student/login')->assertSessionHasErrors('code');
        $this->postJson('/api/v1/homework/access',[
            'token'=>$token,'platform'=>'ios',
        ])->assertStatus(410);
    }

    public function test_foreign_teacher_cannot_generate_or_revoke_link_and_invalid_token_fails(): void {
        $teacher=$this->teacher();[$group,$student]=$this->makeStudent($teacher);
        $foreign=$this->teacher('foreign-link@example.invalid');
        $this->actingAs($foreign)->post("/teacher/groups/$group/students/$student/access-link")
            ->assertNotFound();
        $this->post("/teacher/groups/$group/students/$student/access-link/revoke")
            ->assertNotFound();
        $this->assertDatabaseCount('homework_student_access_links',0);
        $this->postJson('/api/v1/homework/access',[
            'token'=>str_repeat('0',64),'platform'=>'android',
        ])->assertStatus(410);
    }

    public function test_same_invitation_only_ever_creates_one_student_login(): void {
        $teacher=$this->teacher();[$group,$student]=$this->makeStudent($teacher);
        [$token]=$this->issue($teacher,$group,$student);
        $this->postJson('/api/v1/homework/access',[
            'token'=>$token,'platform'=>'ios',
        ])->assertOk();
        $previousHash=DB::table('homework_students')->where('id',$student)
            ->value('active_token_hash');
        $this->postJson('/api/v1/homework/access',[
            'token'=>$token,'platform'=>'ios',
        ])->assertStatus(410);
        $this->assertSame($previousHash,DB::table('homework_students')
            ->where('id',$student)->value('active_token_hash'));
    }
}
