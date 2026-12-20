<?php
namespace App\Http\Controllers;

use App\Services\MarketingPages;
use Illuminate\Http\Response;

final class MarketingController
{
    public function page(string $locale, ?string $slug = null)
    {
        $slug = $slug ?: 'home';
        if (!MarketingPages::valid($locale, $slug)) abort(404);
        $copy = MarketingPages::published($locale, $slug);
        $practiceStats = $slug === 'home' ? \App\Services\PublicPracticeLandingStats::read() : null;
        return response()->view('marketing.page', compact('locale', 'slug', 'copy', 'practiceStats'));
    }

    public function sitemap(): Response
    {
        $safe = static fn (string $value): string =>
            htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" '
            .'xmlns:xhtml="http://www.w3.org/1999/xhtml" '
            .'xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
        // Only public indexable pages belong here. No admin, draft, setup, or API routes.
        foreach (['/', '/privacy', '/terms', '/support', '/data-deletion'] as $path) {
            $xml .= '<url><loc>'.$safe(url($path)).'</loc></url>';
        }
        $locales = array_keys(MarketingPages::locales());
        foreach ($locales as $language) {
            $xml .= '<url><loc>'.$safe(url('/'.$language.'/images-to-pdf')).'</loc>';
            foreach ([...$locales,'x-default'] as $alternative) {
                $xml .= '<xhtml:link rel="alternate" hreflang="'.$alternative.'" href="'.$safe(url('/'.($alternative==='x-default'?'en':$alternative).'/images-to-pdf')).'"/>';
            }
            $xml .= '</url>';
        }
        foreach (MarketingPages::slugs() as $slug) {
            foreach ($locales as $locale) {
                $page = static fn (string $lang): string =>
                    $slug === 'home' ? url('/'.$lang) : url('/'.$lang.'/'.$slug);
                $xml .= '<url><loc>'.$safe($page($locale)).'</loc>';
                foreach ($locales as $alternative) {
                    $xml .= '<xhtml:link rel="alternate" hreflang="'.$safe($alternative)
                        .'" href="'.$safe($page($alternative)).'"/>';
                }
                $xml .= '<xhtml:link rel="alternate" hreflang="x-default" href="'
                    .$safe(url('/')).'"/>';
                // List only published, crawlable images, including approved admin uploads.
                $content = MarketingPages::published($locale, $slug);
                foreach (array_slice($content['sections']['gallery'] ?? [], 0, 12) as $imageId) {
                    if (!MarketingPages::validMediaId($imageId)) continue;
                    $xml .= '<image:image><image:loc>'
                        .$safe(MarketingPages::mediaUrl($imageId))
                        .'</image:loc></image:image>';
                }
                $xml .= '</url>';
            }
        }
        $xml .= '</urlset>';
        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=900',
        ]);
    }
}
