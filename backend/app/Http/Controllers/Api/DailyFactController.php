<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Admin\DailyFactController as AdminFacts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Jobs\DispatchDailyFactPush;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class DailyFactController
{
    public function __invoke(Request $request): JsonResponse
    {
        $locale = $request->query('locale', 'en');
        if (!in_array($locale, AdminFacts::LOCALES, true)) {
            $locale = 'en';
        }
        $days = filter_var($request->query('days', 14), FILTER_VALIDATE_INT);
        $days = $days === false ? 14 : min(30, max(1, $days));
        $settings = DB::table('daily_fact_settings')->find(1);
        $result = ['enabled'=>(bool) ($settings->enabled ?? false), 'today'=>null, 'upcoming'=>[]];
        if ($result['enabled']) {
            $now = today();
            $date = $now->toDateString();
            $facts = DB::table('daily_facts')->where('enabled', true);
            $latest = (clone $facts)->where('publish_date', '<=', $date)->orderByDesc('publish_date')->first();
            if ($latest) {
                $result['today'] = $this->localize($latest, $locale);
            }
            $result['upcoming'] = (clone $facts)->where('publish_date', '>', $date)
                ->orderBy('publish_date')->limit($days)->get()
                ->map(fn ($row) => $this->localize($row, $locale, true))->filter()->values();
            $result['archive_days'] = (int) $settings->archive_days;
            // Opt-in history also lets a fresh install read older published facts.
            if ($request->boolean('archive')) {
                $result['archive'] = $facts->where('publish_date', '<', $latest->publish_date ?? $date)
                    ->where('publish_date', '>=', $now->subDays($result['archive_days'])->toDateString())
                    ->orderByDesc('publish_date')->limit($result['archive_days'])->get()
                    ->map(fn ($row) => $this->localize($row, $locale))->filter()->values();
            }
        }
        // Opportunistic scheduler: on hosting where cron may not run, the
        // first fact fetch after the due time triggers the push. Throttled
        // and idempotent; runs after the response is sent.
        if ($result['enabled'] && ($settings->push_enabled ?? false)
            && Cache::add('daily-fact-push-trigger', 1, 300)) {
            dispatch(function () {
                try {
                    DispatchDailyFactPush::dispatch();
                } catch (\Throwable $e) {
                    report($e);
                }
            })->afterResponse();
        }
        return response()->json($result)->header('Cache-Control', 'private, max-age=300');
    }

    private function localize(object $row, string $locale, bool $preview = false): ?array
    {
        if (!filter_var($row->source_url, FILTER_VALIDATE_URL) ||
            strtolower((string) parse_url($row->source_url, PHP_URL_SCHEME)) !== 'https') {
            return null;
        }
        $translations = json_decode($row->translations, true);
        $out = ['id'=>(int) $row->id, 'date'=>$row->publish_date, 'category'=>$row->category,
            'source_url'=>$row->source_url, 'locale'=>'en'];
        foreach ($preview ? ['question','teaser'] : array_keys(AdminFacts::LIMITS) as $field) {
            $value = $translations[$locale][$field] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $out['locale'] = $locale;
            } else {
                $value = $translations['en'][$field] ?? null;
            }
            if (!is_string($value) || trim($value) === '') {
                return null;
            }
            $out[$field] = trim($value);
        }
        $link = $row->link_url;
        if (!$preview && $link && filter_var($link, FILTER_VALIDATE_URL) &&
            strtolower((string) parse_url($link, PHP_URL_SCHEME)) === 'https') {
            $label = trim($translations[$locale]['link_text'] ?? '');
            if ($label === '') {
                $label = trim($translations['en']['link_text'] ?? '');
            }
            if ($label !== '') {
                $out['link_url'] = $link;
                $out['link_text'] = $label;
            }
        }
        return $out;
    }
}
