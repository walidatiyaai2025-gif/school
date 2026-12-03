<?php
namespace App\Services;

use App\Models\MarketingPageContent;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class MarketingPages
{
    private const MEDIA = ['capture', 'crop', 'arrange', 'result', 'files', 'learn'];

    public static function locales(): array { return config('marketing.locales', []); }

    public static function slugs(): array { return ['home', ...config('marketing.slugs', [])]; }

    public static function media(): array { return self::MEDIA; }

    public static function validMediaId(string $id): bool
    {
        return in_array($id, self::MEDIA, true) ||
            (bool) preg_match('/^upload-[a-f0-9]{32}$/D', $id);
    }

    public static function mediaUrl(string $id): string
    {
        if (in_array($id, self::MEDIA, true)) {
            return route('marketing.illustration', ['name' => $id]);
        }
        abort_unless((bool) preg_match('/^upload-([a-f0-9]{32})$/D', $id, $match), 404);
        return route('marketing.media', ['token' => $match[1]]);
    }

    public static function valid(string $locale, string $slug): bool
    {
        return array_key_exists($locale, self::locales()) && in_array($slug, self::slugs(), true);
    }

    public static function sections(string $locale, string $slug): array
    {
        if (!self::valid($locale, $slug)) abort(404);
        $c = self::locales()[$locale];
        $extra = config('marketing_extras.'.$locale, config('marketing_extras.en'));
        $gallery = [
            'home' => self::MEDIA,
            'image-to-pdf' => ['capture', 'arrange', 'crop', 'result', 'files'],
            'document-scanner' => ['capture', 'crop', 'result', 'files'],
            'combine-pdf-pages' => ['arrange', 'capture', 'result', 'files'],
            'scan-and-enhance' => ['crop', 'capture', 'arrange', 'result'],
            'homework-to-pdf' => ['capture', 'arrange', 'result', 'files'],
            'offline-pdf' => ['capture', 'arrange', 'result', 'files'],
        ];
        return [
            'badge' => $extra['cta'],
            'feature_lead' => $c['tagline'],
            'benefits' => array_map(static fn ($title, $summary) =>
                ['title' => $title, 'description' => $summary], $c['titles'], $c['summaries']),
            'use_cases' => $c['steps'],
            'faq' => [
                ['question' => $extra['question1'], 'answer' => $extra['answer1']],
                ['question' => $extra['question2'], 'answer' => $extra['answer2']],
                ['question' => $extra['question3'], 'answer' => $extra['answer3']],
            ],
            'gallery' => $gallery[$slug] ?? self::MEDIA,
        ];
    }

    public static function cleanSections(array $changes, array $defaults): array
    {
        $result = $defaults;
        if (isset($changes['badge']) && is_string($changes['badge'])) {
            $result['badge'] = mb_substr(trim($changes['badge']), 0, 160);
        }
        if (isset($changes['feature_lead']) && is_string($changes['feature_lead'])) {
            $result['feature_lead'] = mb_substr(trim($changes['feature_lead']), 0, 700);
        }
        if (isset($changes['benefits']) && is_array($changes['benefits'])) {
            $benefits = [];
            foreach (array_slice($changes['benefits'], 0, 6) as $benefit) {
                if (!is_array($benefit) || !is_string($benefit['title'] ?? null) ||
                    !is_string($benefit['description'] ?? null) ||
                    trim($benefit['title']) === '' || trim($benefit['description']) === '') continue;
                $benefits[] = ['title' => mb_substr(trim($benefit['title']), 0, 180),
                    'description' => mb_substr(trim($benefit['description']), 0, 500)];
            }
            if (count($benefits) === 6) $result['benefits'] = $benefits;
        }
        if (isset($changes['use_cases']) && is_array($changes['use_cases'])) {
            $result['use_cases'] = array_slice(array_values(array_filter($changes['use_cases'],
                static fn ($v) => is_string($v) && trim($v) !== '')), 0, 6);
        }
        if (isset($changes['faq']) && is_array($changes['faq'])) {
            $faqs = [];
            foreach (array_slice($changes['faq'], 0, 6) as $faq) {
                if (!is_array($faq) || !is_string($faq['question'] ?? null) ||
                    !is_string($faq['answer'] ?? null) ||
                    trim($faq['question']) === '' || trim($faq['answer']) === '') continue;
                $faqs[] = ['question' => mb_substr($faq['question'], 0, 180),
                           'answer' => mb_substr($faq['answer'], 0, 900)];
            }
            if ($faqs !== []) $result['faq'] = $faqs;
        }
        if (isset($changes['gallery_alt']) && is_array($changes['gallery_alt'])) {
            $result['gallery_alt'] = [];
            foreach ($changes['gallery_alt'] as $id => $alt) {
                if (is_string($id) && self::validMediaId($id) && is_string($alt) && trim($alt) !== '') {
                    $result['gallery_alt'][$id] = mb_substr(trim($alt), 0, 180);
                }
            }
        }
        if (isset($changes['gallery']) && is_array($changes['gallery'])) {
            $ids = array_values(array_unique(array_filter($changes['gallery'],
                static fn ($id) => is_string($id) && self::validMediaId($id))));
            $result['gallery'] = array_slice($ids, 0, 12);
        }
        return $result;
    }

    public static function source(string $locale, string $slug): array
    {
        if (!self::valid($locale, $slug)) abort(404);
        $copy = self::locales()[$locale];
        $sections = self::sections($locale, $slug);
        if ($slug === 'home') {
            return [
                'title' => 'School PDF — '.$copy['tagline'],
                'summary' => $copy['tagline'],
                'body' => implode("\n\n", $copy['steps']),
                'sections' => $sections,
            ];
        }
        $position = array_search($slug, config('marketing.slugs'), true);
        return [
            'title' => $copy['titles'][$position],
            'summary' => $copy['summaries'][$position],
            'body' => implode("\n\n", $copy['steps']),
            'sections' => $sections,
        ];
    }

    public static function published(string $locale, string $slug): array
    {
        $content = self::source($locale, $slug);
        try {
            if (Schema::hasTable('marketing_page_contents')) {
                $item = MarketingPageContent::query()
                    ->where('locale', $locale)->where('slug', $slug)->first();
                if ($item && $item->published_at && $item->published_title) {
                    $content['title'] = $item->published_title;
                    $content['summary'] = $item->published_summary;
                    $content['body'] = $item->published_body;
                    $content['sections'] = self::cleanSections(
                        is_array($item->published_sections) ? $item->published_sections : [], $content['sections']);
                }
            }
        } catch (Throwable $e) { report($e); }
        return $content;
    }
}
