<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeworkRemindersAndMobileUpdatePolicyTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role,string $email): User
    {
        return User::create([
            'name'=>'Fixture User','role'=>$role,'email'=>$email,'is_active'=>true,
            'password'=>Hash::make('TestPasswordPass-123'),
        ]);
    }

    public function test_teacher_reminds_only_not_submitted_students_with_one_day_cooldown(): void
    {
        $teacher=$this->user('teacher','reminder-teacher@example.invalid');
        $other=$this->user('teacher','other-reminder@example.invalid');
        $group=(int)DB::table('homework_groups')->insertGetId([
            'teacher_id'=>$teacher->id,'name'=>'Grade 7',
            'created_at'=>now(),'updated_at'=>now()]);
        $studentIds=[];
        for($i=0;$i<3;$i++) {
            $studentIds[]=(int)DB::table('homework_students')->insertGetId([
                'group_id'=>$group,'name'=>'Student '.$i,'login_code'=>'REMINDER-'.$i,
                'password'=>Hash::make('Password123456'),
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        }
        $assignment=(int)DB::table('homework_assignments')->insertGetId([
            'teacher_id'=>$teacher->id,'group_id'=>$group,'title'=>'Chemistry practice',
            'published_at'=>now(),'kind'=>'homework',
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        DB::table('homework_submissions')->insert([
            'assignment_id'=>$assignment,'student_id'=>$studentIds[0],
            'answers'=>'{}','score'=>1,'total'=>2,'submitted_at'=>now(),
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        $this->actingAs($other)->post('/teacher/assignments/'.$assignment.'/remind')
            ->assertNotFound();
        $this->actingAs($teacher)->get('/teacher?view=homework')
            ->assertOk()->assertSee('/teacher/assignments/'.$assignment.'/remind',false);
        $this->post('/teacher/assignments/'.$assignment.'/remind')
            ->assertRedirect()->assertSessionHas('ok');
        $this->assertDatabaseCount('homework_reminders',2);
        $this->assertDatabaseCount('homework_notices',2);
        $this->assertDatabaseMissing('homework_reminders',[
            'assignment_id'=>$assignment,'student_id'=>$studentIds[0]]);
        foreach(array_slice($studentIds,1) as $id)
            $this->assertDatabaseHas('homework_notices',[
                'student_id'=>$id,'kind'=>'homework_reminder']);
        $this->post('/teacher/assignments/'.$assignment.'/remind')->assertRedirect();
        $this->assertDatabaseCount('homework_notices',2);
        $this->travel(25)->hours();
        $this->post('/teacher/assignments/'.$assignment.'/remind')->assertRedirect();
        $this->assertDatabaseCount('homework_notices',4);
        $this->assertDatabaseHas('homework_reminders',[
            'student_id'=>$studentIds[1],'reminder_count'=>2]);
    }

    public function test_mobile_update_force_policy_only_from_super_admin_and_published_store(): void
    {
        $admin=$this->user('super_admin','mobile-release-admin@example.invalid');
        $teacher=$this->user('teacher','mobile-release-teacher@example.invalid');
        $url='https://play.google.com/store/apps/details?id=com.fiftysols.schoolpdf';
        $this->getJson('/api/v1/config')->assertOk()->assertJsonPath(
            'app_updates.android.force',false);
        $this->actingAs($teacher)->get('/admin/mobile-updates')->assertForbidden();
        $this->actingAs($teacher)->post('/admin/mobile-updates',[
            'platform'=>'android','latest_build'=>21,'min_supported_build'=>20,
            'release_published'=>1,'force_update'=>1,'store_url'=>$url,
        ])->assertForbidden();
        $this->actingAs($admin)->get('/admin/mobile-updates')->assertOk()
            ->assertSee('Google Play');
        $this->post('/admin/mobile-updates',[
            'platform'=>'android','latest_build'=>21,'min_supported_build'=>20,
            'force_update'=>1,'store_url'=>$url,
        ])->assertSessionHasErrors('force_update');
        $this->post('/admin/mobile-updates',[
            'platform'=>'android','latest_build'=>21,'min_supported_build'=>20,
            'release_published'=>1,'force_update'=>1,
            'store_url'=>'https://evil.example/store/apps/details?id=com.fiftysols.schoolpdf',
        ])->assertSessionHasErrors('store_url');
        $this->post('/admin/mobile-updates',[
            'platform'=>'android','latest_build'=>21,'min_supported_build'=>22,
            'release_published'=>1,'force_update'=>1,'store_url'=>$url,
        ])->assertSessionHasErrors('min_supported_build');
        $this->post('/admin/mobile-updates',[
            'platform'=>'android','latest_build'=>21,'min_supported_build'=>20,
            'release_published'=>1,'force_update'=>1,'store_url'=>$url,
        ])->assertRedirect()->assertSessionHas('ok');
        $this->getJson('/api/v1/config')->assertOk()
            ->assertJsonPath('app_updates.android.force',true)
            ->assertJsonPath('app_updates.android.latest_build',21)
            ->assertJsonPath('app_updates.android.min_supported_build',20)
            ->assertJsonPath('app_updates.android.store_url',$url);
        // Admin can immediately disable a bad rollout without rebuilding mobile.
        $this->post('/admin/mobile-updates',[
            'platform'=>'android','latest_build'=>21,'min_supported_build'=>20,
            'store_url'=>$url,
        ])->assertRedirect();
        $this->getJson('/api/v1/config')->assertOk()
            ->assertJsonPath('app_updates.android.force',false);
    }
}
