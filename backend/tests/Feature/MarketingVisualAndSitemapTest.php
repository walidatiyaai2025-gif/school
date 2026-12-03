<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class MarketingVisualAndSitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_98_localized_pages_use_the_original_landing_design_and_visuals(): void
    {
        $this->assertCount(14, config('marketing_extras'));
        foreach (config('marketing.locales') as $code => $copy) {
            $this->assertNotEmpty(config('marketing_extras.'.$code.'.faq'));
            foreach (\App\Services\MarketingPages::slugs() as $slug) {
                $uri = '/'.$code.($slug === 'home' ? '' : '/'.$slug);
                $this->get($uri)->assertOk()
                    ->assertSee('class="site-nav"', false)
                    ->assertSee('class="hero"', false)
                    ->assertSee('class="marketing-gallery"', false)
                    ->assertSee('id="faq"', false)
                    ->assertSee('/marketing-illustrations/', false)
                    ->assertSee('School PDF')
                    ->assertSee('hreflang="'.$code.'"', false)
                    ->assertSee('rel="canonical"', false);
            }
        }
    }

    public function test_builtin_illustrations_are_served_as_safe_svg_over_laravel(): void
    {
        foreach (\App\Services\MarketingPages::media() as $id) {
            $this->get('/marketing-illustrations/'.$id.'.svg')->assertOk()
                ->assertHeader('Content-Type', 'image/svg+xml; charset=utf-8')
                ->assertHeader('X-Content-Type-Options', 'nosniff');
        }
        $this->get('/marketing-illustrations/secrets.svg')->assertNotFound();
    }

    public function test_sitemap_contains_only_103_public_canonical_urls_and_all_14_hreflang_alternates(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('hreflang="x-default"', false)
            ->assertSee('hreflang="pt-BR"', false)
            ->assertSee('hreflang="es-419"', false)
            ->assertSee('<image:image>', false);
        $xml = $response->getContent();
        $this->assertSame(file_get_contents(public_path('sitemap.xml')), $xml);
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        $this->assertLessThan(1048576, strlen($xml));
        $this->assertSame(103, substr_count($xml, '<url>'));
        $this->assertSame(98, substr_count($xml, '<image:image>'));
        $this->assertSame(1386, substr_count($xml, 'hreflang='));
        // New user-uploaded images are discoverable through their published page,
        // while the sitemap remains stable independently of MySQL availability.
        $this->assertStringNotContainsString('/admin/', $xml);
        $this->assertStringNotContainsString('/install', $xml);
        $this->assertStringNotContainsString('/preview', $xml);
        $this->assertStringNotContainsString('/api/', $xml);
        $this->assertStringContainsString('/ar/image-to-pdf', $xml);
        $this->assertStringContainsString('/marketing-illustrations/capture.svg', $xml);
        $this->assertStringContainsString('/fil/homework-to-pdf', $xml);
        $this->assertStringContainsString('/th/offline-pdf', $xml);
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Sitemap: https://sclpdf.50sols.com/sitemap.xml', $robots);
    }

    public function test_structured_editor_preview_and_publish_are_safe_and_preserve_existing_text(): void
    {
        $this->get('/admin/marketing')->assertRedirect('/admin/login');
        $admin = User::create(['name'=>'Editor','email'=>'editor@example.invalid',
            'password'=>Hash::make('test-password'), 'role'=>'super_admin', 'is_active'=>true]);
        $this->actingAs($admin);
        $loc = 'ar';
        $slug = 'image-to-pdf';
        $before = $this->get('/ar/image-to-pdf')->assertOk()->getContent();
        $features = config('marketing.locales.ar.titles');
        $summaries = config('marketing.locales.ar.summaries');
        $lines = [];
        foreach ($features as $i => $name) $lines[] = $name.' | '.$summaries[$i];
        $this->post('/admin/marketing/save', [
            'locale'=>$loc,'slug'=>$slug,
            'title'=>'تعديل واجهة صفحة PDF للمدارس',
            'summary'=>str_repeat('ملخص تعليمي واضح عن PDF. ', 3),
            'body'=>str_repeat('محتوى تفصيلي لشرح وظيفة تحويل الصور. ', 4),
            'hero_badge'=>'تجربة الصفحة الجديدة',
            'feature_lead'=>'وصف إضافي مخصص لواجهة الصفحة في الداشبورد',
            'benefits_text'=>implode("\n",$lines),
            'use_cases_text'=>"تصوير الأوراق\nترتيب المستندات\nمشاركة PDF",
            'faq'=>[
                ['question'=>'كيف أستخدم تطبيق School PDF؟','answer'=>'اختر صورك وابدأ بإنشاء ملف PDF.'],
                ['question'=>'هل يمكن ترتيب الصفحات؟','answer'=>'نعم، رتب الصور قبل الحفظ.'],
            ],
            'gallery'=>['crop','result','files'],
        ])->assertRedirect();
        $this->get('/ar/image-to-pdf')->assertSee(config('marketing.locales.ar.titles.0'))
            ->assertDontSee('تجربة الصفحة الجديدة');
        $this->get('/admin/marketing/preview/ar/image-to-pdf')->assertOk()
            ->assertSee('تجربة الصفحة الجديدة')
            ->assertSee('/marketing-illustrations/crop.svg', false)
            ->assertHeader('X-Robots-Tag','noindex, nofollow');
        $this->post('/admin/marketing/publish',['locale'=>$loc,'slug'=>$slug])->assertRedirect();
        $this->get('/ar/image-to-pdf')->assertSee('تجربة الصفحة الجديدة')
            ->assertSee('/marketing-illustrations/result.svg', false);
        $this->assertNotEquals($before,$this->get('/ar/image-to-pdf')->getContent());
        $this->post('/admin/marketing/save',[
            'locale'=>$loc,'slug'=>$slug,'title'=>'عنوان صحيح لصفحة الاختبار',
            'summary'=>str_repeat('النص المخصص للتجربة. ',4),
            'body'=>str_repeat('شرح جديد يناسب الصفحة. ',4),
            'gallery'=>['../.env'],
        ])->assertSessionHasErrors('gallery.0');
    }
}
