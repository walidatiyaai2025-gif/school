<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeworkLandingPromotionTest extends TestCase
{
    public function test_root_landing_explains_homework_without_claiming_built_in_ai(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('id="homework"', $html);
        $this->assertStringContainsString('class="hw-nav-link"', $html);
        $this->assertStringContainsString('data-homework-auth="signup"', $html);
        $this->assertStringContainsString('data-homework-auth="login"', $html);
        $this->assertStringContainsString('SchoolPDF-QuestionBank-Template.xlsx', $html);
        $this->assertStringContainsString('ChatGPT / AI', $html);
        $this->assertStringContainsString('data-i18n-en="From a question sheet', $html);
        $this->assertStringContainsString('data-i18n-ar="من ورقة أسئلة', $html);
        $this->assertStringContainsString("u.searchParams.set('lang',l==='ar'?'ar':'en')", $html);
        $this->assertStringContainsString(route('homework.teacher.signup').'?lang=ar', $html);
        $this->assertStringContainsString(route('homework.teacher.login').'?lang=ar', $html);
    }

    public function test_homework_promotion_is_complete_for_every_published_locale(): void
    {
        $locales = array_keys(config('marketing.locales'));
        $this->assertCount(14, $locales);
        $this->assertSame($locales, array_keys(config('marketing_homework')));

        $required = [
            'nav','badge','title','lead','step1','detail1','step2','detail2',
            'step3','detail3','types','mcq','tf','matching','ordering',
            'primary','secondary','note','preview','bank','activity','student','studio',
        ];

        foreach ($locales as $locale) {
            $copy = config('marketing_homework.'.$locale);
            foreach ($required as $key) {
                $this->assertIsString($copy[$key] ?? null, "$locale is missing $key");
                $this->assertNotSame('', trim($copy[$key]), "$locale has blank $key");
            }
            $page = $this->get('/'.$locale)->assertOk()
                ->assertSee('id="homework"', false)
                ->assertSee($copy['title'])
                ->assertSee($copy['detail2'])
                ->assertSee($copy['note']);

            foreach (['mcq','tf','matching','ordering'] as $kind) {
                $page->assertSee($copy[$kind]);
            }

            $portalLanguage = $locale === 'ar' ? 'ar' : 'en';
            $this->assertStringContainsString(
                route('homework.teacher.signup').'?lang='.$portalLanguage,
                $page->getContent()
            );
        }
    }

    public function test_registration_page_includes_parents_without_changing_educator_account_role(): void
    {
        $this->get('/teacher/signup?lang=ar')->assertOk()
            ->assertSee('إنشاء حساب مدرس أو ولي أمر')
            ->assertSee('اسم المدرس أو ولي الأمر');

        $this->get('/teacher/signup?lang=en')->assertOk()
            ->assertSee('Create educator account')
            ->assertSee('Teachers and parents use an educator account');
    }

    public function test_homework_section_is_scoped_to_homepages_not_every_seo_article(): void
    {
        $this->get('/en/image-to-pdf')->assertOk()
            ->assertDontSee('id="homework"', false);
    }
}
