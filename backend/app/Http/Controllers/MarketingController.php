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
        return response()->view('marketing.page', compact('locale', 'slug', 'copy'));
    }

    /**
     * A physical public/sitemap.xml is served directly by Apache on cPanel.
     * This route provides the identical stable document to Laravel/testing or
     * hosts that route all requests through public/index.php.
     * It MUST NOT query MySQL or depend on private/admin state.
     */
    public function sitemap(): Response
    {
        $path = public_path('sitemap.xml');
        abort_unless(is_file($path) && is_readable($path), 503,
            'Static sitemap deployment is incomplete.');
        return response((string) file_get_contents($path), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }
}
