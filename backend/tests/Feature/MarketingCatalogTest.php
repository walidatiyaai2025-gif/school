<?php
namespace Tests\Feature;

use Tests\TestCase;

class MarketingCatalogTest extends TestCase
{
    public function test_catalog_matches_the_mobile_fourteen_language_codes(): void
    {
        $expected = ['en','ar','id','hi','pt-BR','es-419','vi','bn','tr','ur','th','fr','de','fil'];
        $this->assertEqualsCanonicalizing($expected, array_keys(config('marketing.locales')));
        $this->assertEqualsCanonicalizing($expected, array_keys(config('marketing_ui')));
        foreach (config('marketing.locales') as $locale => $copy) {
            $this->assertCount(6, $copy['titles'], $locale);
            $this->assertCount(6, $copy['summaries'], $locale);
            $this->assertCount(3, $copy['steps'], $locale);
            foreach (array_merge($copy['titles'], $copy['summaries'], $copy['steps']) as $value) {
                $this->assertGreaterThan(14, mb_strlen(trim($value)), $locale);
            }
            foreach (config('marketing_ui.'.$locale) as $label) {
                $this->assertNotEmpty(trim($label), $locale);
            }
        }
    }
}
