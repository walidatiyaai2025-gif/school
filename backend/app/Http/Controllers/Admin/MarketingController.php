<?php
namespace App\Http\Controllers\Admin;

use App\Models\MarketingPageContent;
use App\Services\MarketingPages;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class MarketingController
{
    private function selection(Request $request): array
    {
        $locale = (string) $request->input('locale', 'ar');
        $slug = (string) $request->input('slug', 'home');
        abort_unless(MarketingPages::valid($locale, $slug), 404);
        return [$locale, $slug];
    }

    public function index(Request $request)
    {
        [$locale, $slug] = $this->selection($request);
        $source = MarketingPages::source($locale, $slug);
        $record = MarketingPageContent::query()->where('locale', $locale)
            ->where('slug', $slug)->first();
        return view('admin.marketing', compact('locale', 'slug', 'source', 'record'));
    }

    public function save(Request $request)
    {
        $validated = $request->validate([
            'locale' => 'required|string|max:12',
            'slug' => 'required|string|max:80',
            'title' => 'required|string|min:8|max:180',
            'summary' => 'required|string|min:40|max:500',
            'body' => 'required|string|min:40|max:10000',
            'hero_badge' => 'nullable|string|max:160',
            'feature_lead' => 'nullable|string|max:700',
            'use_cases_text' => 'nullable|string|max:2500',
            'benefits_text' => 'nullable|string|max:4800',
            'gallery' => 'nullable|array|max:6',
            'gallery.*' => ['string', Rule::in(MarketingPages::media())],
            'faq' => 'nullable|array|max:6',
            'faq.*.question' => 'nullable|string|max:180',
            'faq.*.answer' => 'nullable|string|max:900',
        ]);
        [$locale, $slug] = $this->selection($request);
        $source = MarketingPages::source($locale, $slug);
        $stored = MarketingPageContent::query()->where('locale', $locale)->where('slug', $slug)->first();
        $sections = MarketingPages::cleanSections(
            $stored && is_array($stored->draft_sections) ? $stored->draft_sections : [], $source['sections']
        );
        $changes = [];
        if (array_key_exists('hero_badge', $validated)) $changes['badge'] = $validated['hero_badge'];
        if (array_key_exists('feature_lead', $validated)) $changes['feature_lead'] = $validated['feature_lead'];
        if (array_key_exists('use_cases_text', $validated)) {
            $changes['use_cases'] = preg_split('/\R/u', trim($validated['use_cases_text']));
        }
        if (array_key_exists('benefits_text', $validated)) {
            $benefits = [];
            foreach (preg_split('/\R/u', trim($validated['benefits_text'])) as $line) {
                $fields = explode('|', $line, 2);
                if (count($fields) === 2) $benefits[] = [
                    'title' => trim($fields[0]), 'description' => trim($fields[1])];
            }
            if (count($benefits) !== 6) {
                return back()->withErrors(['benefits_text' => 'Provide exactly six feature lines: title | description.'])->withInput();
            }
            $changes['benefits'] = $benefits;
        }
        if (array_key_exists('faq', $validated)) $changes['faq'] = $validated['faq'];
        if (array_key_exists('gallery', $validated)) $changes['gallery'] = $validated['gallery'];
        $sections = MarketingPages::cleanSections($changes, $sections);
        MarketingPageContent::query()->updateOrCreate(
            ['locale' => $locale, 'slug' => $slug],
            [
                'draft_title' => $validated['title'],
                'draft_summary' => $validated['summary'],
                'draft_body' => $validated['body'],
                'draft_sections' => $sections,
            ]
        );
        return redirect()->route('admin.marketing', compact('locale', 'slug'))
            ->with('ok', 'Draft saved. Published pages remain unchanged.');
    }

    public function publish(Request $request)
    {
        [$locale, $slug] = $this->selection($request);
        $record = MarketingPageContent::query()->where('locale', $locale)
            ->where('slug', $slug)->firstOrFail();
        abort_unless($record->draft_title && $record->draft_summary && $record->draft_body, 422);
        $record->forceFill([
            'published_title' => $record->draft_title,
            'published_summary' => $record->draft_summary,
            'published_body' => $record->draft_body,
            'published_sections' => $record->draft_sections,
            'published_at' => now(),
        ])->save();
        return redirect()->route('admin.marketing', compact('locale', 'slug'))
            ->with('ok', 'Published successfully.');
    }

    public function preview(Request $request, string $locale, string $slug)
    {
        abort_unless(MarketingPages::valid($locale, $slug), 404);
        $record = MarketingPageContent::query()->where('locale', $locale)
            ->where('slug', $slug)->first();
        $copy = MarketingPages::source($locale, $slug);
        if ($record && $record->draft_title && $record->draft_summary && $record->draft_body) {
            $copy['title'] = $record->draft_title;
            $copy['summary'] = $record->draft_summary;
            $copy['body'] = $record->draft_body;
            $copy['sections'] = MarketingPages::cleanSections(
                is_array($record->draft_sections) ? $record->draft_sections : [], $copy['sections']);
        }
        return response()->view('marketing.page', compact('locale', 'slug', 'copy'))
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store');
    }
}
