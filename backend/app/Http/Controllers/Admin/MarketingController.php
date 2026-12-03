<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketingPageContent;
use App\Services\MarketingPages;
use Illuminate\Http\Request;

final class MarketingController extends Controller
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
        ]);
        [$locale, $slug] = $this->selection($request);
        MarketingPageContent::query()->updateOrCreate(
            ['locale' => $locale, 'slug' => $slug],
            ['draft_title' => $validated['title'], 'draft_summary' => $validated['summary'],
             'draft_body' => $validated['body']]
        );
        return redirect()->route('admin.marketing', compact('locale', 'slug'))
            ->with('ok', 'Draft saved. The public page has not changed.');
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
        $copy = ($record && $record->draft_title && $record->draft_summary && $record->draft_body)
            ? ['title'=>$record->draft_title, 'summary'=>$record->draft_summary,
               'body'=>$record->draft_body]
            : MarketingPages::source($locale, $slug);
        return response()->view('marketing.page', compact('locale', 'slug', 'copy'))
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store');
    }
}
