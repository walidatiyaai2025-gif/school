<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AppNewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_news_are_ordered_and_localized_and_global_switch_is_respected(): void
    {
        foreach(\App\Http\Controllers\Admin\AppNewsController::LOCALES as $locale) {
            $this->getJson('/api/v1/app-news?locale='.$locale)->assertOk()
                ->assertJsonPath('enabled',true)->assertJsonCount(3,'items')
                ->assertJsonPath('items.0.destination','device_pdf')
                ->assertJsonPath('items.1.destination','teacher_signup')
                ->assertJsonPath('items.2.destination','games');
        }
        $this->getJson('/api/v1/app-news?locale=ar')->assertJsonPath('items.0.text',
            'الآن يمكنك فتح واستعراض جميع ملفات PDF بدون إعلانات مزعجة');
        DB::table('app_news')->where('destination','device_pdf')->update(['starts_at'=>now()->addDay()]);
        DB::table('app_news')->where('destination','games')->update(['ends_at'=>now()->subMinute()]);
        $this->getJson('/api/v1/app-news?locale=en')->assertJsonCount(1,'items')
            ->assertJsonPath('items.0.destination','teacher_signup');
        DB::table('app_news_settings')->update(['enabled'=>false]);
        $this->getJson('/api/v1/app-news')->assertJsonPath('enabled',false)->assertJsonCount(0,'items');
    }

    public function test_only_super_admin_can_manage_news_and_arbitrary_urls_are_rejected(): void
    {
        $teacher=User::create(['name'=>'Teacher','email'=>'teacher@example.invalid','password'=>Hash::make('secret123'),'role'=>'teacher','is_active'=>true]);
        $admin=User::create(['name'=>'Admin','email'=>'admin@example.invalid','password'=>Hash::make('secret123'),'role'=>'super_admin','is_active'=>true]);
        $this->get('/admin/app-news')->assertRedirect('/admin/login');
        $this->actingAs($teacher)->post('/admin/app-news/settings',['enabled'=>0,'speed'=>45])->assertForbidden();
        $this->actingAs($admin)->get('/admin/app-news')->assertOk();
        $data=['translations'=>array_fill_keys(\App\Http\Controllers\Admin\AppNewsController::LOCALES,'Test news'),'destination'=>'https://example.invalid','sort_order'=>0,'enabled'=>1];
        $this->postJson('/admin/app-news',$data)->assertUnprocessable()->assertJsonValidationErrors('destination');
        $data['destination']='text';
        $this->post('/admin/app-news',$data)->assertRedirect();
        $this->getJson('/api/v1/app-news')->assertJsonPath('items.0.text','Test news');
        $this->post('/admin/app-news/settings',['enabled'=>0,'speed'=>60])->assertRedirect();
        $this->getJson('/api/v1/app-news')->assertJsonCount(0,'items');
    }
}
