<?php
namespace App\Services;

use App\Models\MarketingPageContent;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class MarketingPages
{
    public static function locales(): array
    {
        return config('marketing.locales', []);
    }

    public static function slugs(): array
    {
        return ['home', ...config('marketing.slugs', [])];
    }

    public static function valid(string $locale, string $slug): bool
    {
        return array_key_exists($locale, self::locales()) && in_array($slug, self::slugs(), true);
    }

    public static function source(string $locale, string $slug): array
    {
        if (!self::valid($locale, $slug)) {
            abort(404);
        }
        $copy = self::locales()[$locale];
        if ($slug === 'home') {
            return [
                'title' => 'School PDF — '.$copy['tagline'],
                'summary' => $copy['tagline'],
                'body' => implode("\n\n", $copy['steps']),
            ];
        }
        $position = array_search($slug, config('marketing.slugs'), true);
        return [
            'title' => $copy['titles'][$position],
            'summary' => $copy['summaries'][$position],
            'body' => implode("\n\n", $copy['steps']),
        ];
    }

    public static function published(string $locale, string $slug): array
    {
        $content = self::source($locale, $slug);
        try {
            // A fresh pre-install visitor must never fail because MySQL is not set up yet.
            if (Schema::hasTable('marketing_page_contents')) {
                $item = MarketingPageContent::query()
                    ->where('locale', $locale)->where('slug', $slug)->first();
                if ($item && $item->published_at && $item->published_title) {
                    $content = [
                        'title' => $item->published_title,
                        'summary' => $item->published_summary,
                        'body' => $item->published_body,
                    ];
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
        return $content;
    }
}
