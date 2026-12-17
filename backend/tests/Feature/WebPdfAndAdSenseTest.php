<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class WebPdfAndAdSenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_tool_is_indexable_and_has_no_upload_form_or_ad_script(): void
    {
        foreach(['ar','en'] as $locale){
            $this->get('/'.$locale.'/images-to-pdf')->assertOk()
                ->assertSee('hreflang="'.$locale.'"',false)
                ->assertSee('assets/schoolpdf/browser-pdf.js',false)
                ->assertDontSee('adsbygoogle.js',false)
                ->assertDontSee('enctype="multipart/form-data"',false);
        }
        $this->get('/')->assertOk()->assertSee('/ar/images-to-pdf');
        $this->get('/en')->assertOk()->assertSee('/en/images-to-pdf');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/ar/images-to-pdf')->assertSee('/en/images-to-pdf');
        $this->get('/images-to-pdf')->assertRedirect('/en/images-to-pdf');
    }

    public function test_web_adsense_verification_is_owner_only_and_does_not_enable_ads(): void
    {
        Storage::fake('local');
        $public=Storage::disk('local')->path('web-public');
        mkdir($public,0755,true);
        $this->app->usePublicPath($public);
        $this->get('/ads.txt')->assertOk()->assertSee('not configured');
        $this->post('/admin/ads/web-verification',['publisher'=>'ca-pub-1234567890123456'])->assertRedirect('/admin/login');
        $user=User::create(['name'=>'Teacher','email'=>'web-ad-teacher@example.test','password'=>Hash::make('test-password'),'role'=>'teacher','is_active'=>true]);
        $this->actingAs($user)->post('/admin/ads/web-verification',['publisher'=>'ca-pub-1234567890123456'])->assertForbidden();
        $user->update(['role'=>'super_admin']);
        $this->actingAs($user)->postJson('/admin/ads/web-verification',['publisher'=>'<script>'])->assertUnprocessable();
        $this->post('/admin/ads/web-verification',['publisher'=>'ca-pub-1234567890123456'])->assertRedirect();
        $this->get('/ads.txt')->assertOk()->assertSee('google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0');
        $this->assertSame("google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0\n",file_get_contents($public.'/ads.txt'));
        $this->get('/')->assertOk()->assertSee('name="google-adsense-account" content="ca-pub-1234567890123456"',false)->assertDontSee('adsbygoogle.js',false);
        $this->get('/en/images-to-pdf')->assertOk()->assertDontSee('adsbygoogle.js',false);
    }
}
