<?php
namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class MarketingPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_14_languages_and_six_marketing_pages_render_indexable_copy(): void
    {
        $this->assertCount(14, config('marketing.locales'));
        $this->assertCount(6, config('marketing.slugs'));
        foreach (config('marketing.locales') as $code => $data) {
            $this->get('/'.$code)->assertOk()->assertSee('hreflang="'.$code.'"', false);
            foreach (config('marketing.slugs') as $slug) {
                $this->get('/'.$code.'/'.$slug)->assertOk()
                    ->assertSee($data['download'])
                    ->assertSee('play.google.com/store/apps/details', false);
            }
        }
        $this->get('/xx/image-to-pdf')->assertNotFound();
        $this->get('/ar/unknown')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertSee('hreflang="es-419"', false);
    }

    public function test_google_play_destination_is_a_trusted_https_package_url(): void
    {
        $this->assertSame(
            'https://play.google.com/store/apps/details?id=com.fiftysols.schoolpdf',
            config('marketing.store_url')
        );
        $this->get('/ar/image-to-pdf')->assertOk()->assertSee('com.fiftysols.schoolpdf');
    }

    public function test_marketing_draft_remains_private_until_published(): void
    {
        $this->get('/admin/marketing')->assertRedirect('/admin/login');
        $user = User::create(['name'=>'Admin','email'=>'marketing@example.invalid',
            'password'=>Hash::make('test-password'),'role'=>'super_admin','is_active'=>true]);
        $this->actingAs($user);
        $title = 'مدرسة PDF — عنوان اختبار التسويق';
        $this->post('/admin/marketing/save', [
            'locale'=>'ar','slug'=>'image-to-pdf',
            'title'=>$title,'summary'=>str_repeat('ملخص اختبار عربي. ', 4),
            'body'=>str_repeat('شرح واضح لإنشاء PDF خطوة بخطوة. ', 4),
        ])->assertRedirect();
        $this->get('/ar/image-to-pdf')->assertDontSee($title);
        $this->get('/admin/marketing/preview/ar/image-to-pdf')->assertOk()
            ->assertSee($title)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->post('/admin/marketing/publish', ['locale'=>'ar','slug'=>'image-to-pdf'])
            ->assertRedirect();
        $this->get('/ar/image-to-pdf')->assertSee($title);
        $this->post('/admin/marketing/save', ['locale'=>'xx','slug'=>'image-to-pdf',
            'title'=>'Invalid language title','summary'=>str_repeat('bad ', 20),
            'body'=>str_repeat('bad ', 20)])->assertNotFound();
    }
}
