<?php
namespace App\Http\Controllers;

use App\Services\MarketingPages;
use Illuminate\Http\Response;

final class MarketingController
{
    public function page(string $locale, ?string $slug = null)
    {
        $slug = $slug ?: 'home';
        if (!MarketingPages::valid($locale, $slug)) {
            abort(404);
        }
        $copy = MarketingPages::published($locale, $slug);
        return response()->view('marketing.page', compact('locale', 'slug', 'copy'));
    }

    public function sitemap(): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" '
            .'xmlns:xhtml="http://www.w3.org/1999/xhtml">';
        $pages = ['/' => null, '/privacy' => null, '/terms' => null,
            '/support' => null, '/data-deletion' => null];
        foreach ($pages as $path => $_) {
            $xml .= '<url><loc>'.e(url($path)).'</loc></url>';
        }
        foreach (MarketingPages::slugs() as $slug) {
            foreach (array_keys(MarketingPages::locales()) as $locale) {
                $url = $slug === 'home' ? url('/'.$locale) : url('/'.$locale.'/'.$slug);
                $xml .= '<url><loc>'.htmlspecialchars($url, ENT_XML1, 'UTF-8').'</loc>';
                foreach (array_keys(MarketingPages::locales()) as $other) {
                    $alternate = $slug === 'home' ? url('/'.$other) : url('/'.$other.'/'.$slug);
                    $xml .= '<xhtml:link rel="alternate" hreflang="'.htmlspecialchars($other, ENT_XML1, 'UTF-8')
                        .'" href="'.htmlspecialchars($alternate, ENT_XML1, 'UTF-8').'"/>';
                }
                $xml .= '</url>';
            }
        }
        $xml .= '</urlset>';
        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
