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
        $locales=config('marketing.locales');
        $this->assertCount(14,$locales);
        $this->assertSame(array_keys($locales),array_keys(config('web_pdf')));
        $this->assertSame(array_keys($locales),array_keys(config('web_pdf_editor')));
        foreach($locales as $locale=>$info){
            $copy=config('web_pdf.'.$locale);
            $editor=config('web_pdf_editor.'.$locale);
            $this->assertSame(array_keys(config('web_pdf.en')),array_keys($copy));
            $this->assertSame(array_keys(config('web_pdf_editor.en')),array_keys($editor));
            foreach([...array_values($copy),...array_values($editor)] as $phrase){
                $this->assertIsString($phrase);
                $this->assertNotSame('',trim($phrase));
            }
            if($locale!=='en'){
                $this->assertNotSame(config('web_pdf.en.heading'),$copy['heading']);
                $this->assertNotSame(config('web_pdf_editor.en.rotate'),$editor['rotate']);
            }
            $uri='/'.$locale.'/images-to-pdf';
            $response=$this->get($uri)->assertOk()
                ->assertHeader('Referrer-Policy','no-referrer')
                ->assertSee('lang="'.$locale.'" dir="'.$info['dir'].'"',false)
                ->assertSee('rel="canonical" href="'.url($uri).'"',false)
                ->assertSee($copy['heading'])
                ->assertSee($copy['description'])
                ->assertSee($copy['export'])
                ->assertSee('assets/schoolpdf/browser-pdf.js',false)
                ->assertDontSee('adsbygoogle.js',false)
                ->assertDontSee('enctype="multipart/form-data"',false);
            foreach(array_keys($locales) as $alternative){
                $response->assertSee('hreflang="'.$alternative.'" href="'.url('/'.$alternative.'/images-to-pdf').'"',false);
            }
            $this->get('/'.$locale)->assertOk()->assertSee($uri)->assertSee($copy['cta']);
            $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>'.url($uri).'</loc>',false);
        }
        $this->get('/')->assertOk()->assertSee('/ar/images-to-pdf');
        $this->get('/xx/images-to-pdf')->assertNotFound();
        $this->get('/images-to-pdf')->assertRedirect('/en/images-to-pdf');
    }

    public function test_web_adsense_verification_is_owner_only_and_does_not_enable_ads(): void
    {
        Storage::fake('local');
        $public=Storage::disk('local')->path('web-public');
        mkdir($public,0755,true);
        $this->app->usePublicPath($public);
        $this->get('/ads.txt')->assertOk()->assertSee('not configured');
        $this->get('/admin/adsense')->assertRedirect('/admin/login');
        $this->post('/admin/ads/web-verification',['publisher'=>'ca-pub-1234567890123456'])->assertRedirect('/admin/login');
        $user=User::create(['name'=>'Teacher','email'=>'web-ad-teacher@example.test','password'=>Hash::make('test-password'),'role'=>'teacher','is_active'=>true]);
        $this->actingAs($user)->post('/admin/ads/web-verification',['publisher'=>'ca-pub-1234567890123456'])->assertForbidden();
        $this->get('/admin/adsense')->assertForbidden();
        $user->update(['role'=>'super_admin']);
        $this->actingAs($user)->get('/admin/adsense')->assertOk()->assertSee('Google AdSense')->assertSee('web-publisher')->assertSee('OFF — verification only');
        $this->actingAs($user)->postJson('/admin/ads/web-verification',['publisher'=>'<script>'])->assertUnprocessable();
        $this->post('/admin/ads/web-verification',['publisher'=>'pub-1234567890123456'])->assertRedirect(route('admin.adsense'));
        $this->get('/admin/adsense')->assertOk()->assertSee('ca-pub-1234567890123456')->assertSee('adsense-meta')->assertSee('adsense-seller');
        $this->get('/ads.txt')->assertOk()->assertSee('google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0');
        $this->assertSame("google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0\n",file_get_contents($public.'/ads.txt'));
        $this->get('/')->assertOk()->assertSee('name="google-adsense-account" content="ca-pub-1234567890123456"',false)->assertDontSee('adsbygoogle.js',false);
        foreach(array_keys(config('marketing.locales')) as $locale){
            $this->get('/'.$locale.'/images-to-pdf')->assertOk()->assertSee('name="google-adsense-account" content="ca-pub-1234567890123456"',false)->assertDontSee('adsbygoogle.js',false);
        }
        $this->get('/admin/adsense')->assertDontSee('name="google-adsense-account"',false);
        $this->post('/admin/ads/web-verification',['publisher'=>''])->assertRedirect(route('admin.adsense'));
        $this->get('/ads.txt')->assertOk()->assertSee('not configured');
        $this->get('/en/images-to-pdf')->assertDontSee('name="google-adsense-account"',false);
    }
}
