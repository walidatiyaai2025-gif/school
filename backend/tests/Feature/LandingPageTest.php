<?php
namespace Tests\Feature;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_public_landing_contains_expected_sections_and_policy_links(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('School PDF')
            ->assertSee('Google Play')
            ->assertSee('App Store')
            ->assertSee('id="guide"', false)
            ->assertSee('id="app-feature-summary"', false)
            ->assertSee('id="teacher-summary"', false)
            ->assertSee('id="homework"', false)
            ->assertSee('id="practice-statistics"', false)
            ->assertSee('/privacy')
            ->assertSee('/data-deletion')
            ->assertSee('/support');
    }

    public function test_android_download_link_is_active_and_ios_remains_unavailable(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('aria-disabled="true"', $html);
        $this->assertStringContainsString('play.google.com/store/apps/details', $html);
        
        $this->assertStringNotContainsString('apps.apple.com/app/', $html);
    }

    public function test_language_switch_and_local_illustration_are_shipped(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-lang="en"', $html);
        $this->assertStringContainsString('data-lang="ar"', $html);
        $this->assertStringContainsString('data-i18n-en="School PDF app features"', $html);
        $this->assertStringContainsString('landing/hero-ornaments.svg', $html);
        $this->assertFileExists(public_path('landing/worksheet-scene.svg'));
        $this->assertStringNotContainsString('</i data-i18n-', $html);
    }

    public function test_reference_aligned_layout_and_assets_are_in_source(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('class="hero-brand"', $html);
        $this->assertStringContainsString('hero-ornaments.svg', $html);
        $this->assertStringContainsString('landing-language', $html);
        $this->assertStringContainsString('landing-locales.js', $html);
        $this->assertSame(1, substr_count($html, 'id="app-feature-summary"'));
        $this->assertStringNotContainsString('class="content legacy-info"', $html);
        $this->assertStringNotContainsString('id="office-preview"', $html);
        $this->assertStringNotContainsString('id="screens"', $html);
        $this->assertFileExists(public_path('assets/schoolpdf/js/landing-locales.js'));
        $this->assertFileExists(public_path('landing/hero-ornaments.svg'));
    }

    public function test_legal_pages_remain_available(): void
    {
        $this->get('/privacy')->assertOk();
        $this->get('/terms')->assertOk();
        $this->get('/support')->assertOk();
        $this->get('/data-deletion')->assertOk();
    }
    public function test_old_landing_is_absent_after_scrolling(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('legacy-info', $html);
        $this->assertStringNotContainsString('class="screens-section"', $html);
        $this->assertSame(1, substr_count($html, 'id="faq"'));
        $this->assertStringContainsString('id="practice-statistics"', $html);
    }

}
