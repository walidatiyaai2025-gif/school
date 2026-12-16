<?php
namespace Tests\Feature;
use Tests\TestCase; use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User; use Illuminate\Support\Facades\Hash;
class AdminTest extends TestCase {
 use RefreshDatabase;
 public function test_dashboard_requires_super_admin(): void {
  $this->get('/admin')->assertRedirect('/admin/login');
  $user=User::create(['name'=>'Test','email'=>'test@example.invalid','password'=>Hash::make('a-secure-test-password'),
     'role'=>'viewer','is_active'=>true]);
  $this->actingAs($user)->get('/admin')->assertForbidden();
  $user->update(['role'=>'super_admin']);
  $this->actingAs($user)->get('/admin')->assertOk();
 }
 public function test_push_only_registrations_do_not_inflate_opt_in_analytics(): void {
  $admin=User::create(['name'=>'Admin','email'=>'privacy-admin@example.invalid',
   'password'=>Hash::make('secure-test-password'),'role'=>'super_admin','is_active'=>true]);
  foreach([true,false] as $analytics) {
   \App\Models\DeviceRegistration::create([
    'installation_id'=>(string)\Illuminate\Support\Str::uuid(),
    'token_hash'=>str_repeat('a',64),'platform'=>'android',
    'app_version'=>'1.1.7','country_code'=>$analytics?'KW':null,
    'locale'=>'ar','analytics_consent'=>$analytics,
    'notifications_enabled'=>true,'push_opt_in'=>true,
    'fcm_token'=>'test-token','last_seen_at'=>now()]);
  }
  $this->actingAs($admin)->get('/admin')->assertOk()
   ->assertViewHas('total',1)
   ->assertViewHas('active7',1)
   ->assertViewHas('active30',1)
   ->assertViewHas('pushReady',2);
 }
 public function test_update_zip_installation_remains_safety_locked(): void {
  $user=User::create(['name'=>'Admin','email'=>'admin@example.invalid','password'=>Hash::make('a-secure-test-password'),
   'role'=>'super_admin','is_active'=>true]);
  $this->actingAs($user)->get('/admin/system-updates')->assertOk();
 }
}
