<?php
namespace App\Http\Controllers\Admin;

use App\Models\MarketingPageContent;
use App\Models\MarketingMedia;
use App\Services\MarketingPages;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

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
        $uploads = MarketingMedia::query()->latest()->limit(80)->get();
        return view('admin.marketing', compact('locale', 'slug', 'source', 'record', 'uploads'));
    }

    public function upload(Request $request)
    {
        [$locale, $slug] = $this->selection($request);
        $validated = $request->validate([
            'image' => 'required|file|max:5120|mimetypes:image/jpeg,image/png,image/webp',
            'alt_text' => 'required|string|min:5|max:180',
        ]);
        $upload = $request->file('image');
        $file = $upload->getRealPath();
        $data = @getimagesize($file);
        $types = [
            IMAGETYPE_JPEG => ['jpeg', 'image/jpeg'],
            IMAGETYPE_PNG => ['png', 'image/png'],
            IMAGETYPE_WEBP => ['webp', 'image/webp'],
        ];
        if (!is_array($data) || !isset($types[$data[2] ?? 0]) ||
            $data[0] < 1 || $data[1] < 1 || $data[0] > 6000 || $data[1] > 6000) {
            return back()->withErrors(['image' => 'Upload a valid JPG, PNG, or WebP image up to 6000 pixels per side.']);
        }
        [$ext, $mime] = $types[$data[2]];
        if ($upload->getMimeType() !== $mime) {
            return back()->withErrors(['image' => 'The uploaded file type does not match its image contents.']);
        }
        $directory = storage_path('app/private/marketing-media');
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Private marketing image storage is unavailable.');
        }
        $token = bin2hex(random_bytes(16));
        $name = $token.'.'.$ext;
        $upload->move($directory, $name);
        $destination = $directory.'/'.$name;
        chmod($destination, 0640);
        try {
            MarketingMedia::query()->create([
                'token' => $token, 'extension' => $ext, 'mime_type' => $mime,
                'original_name' => mb_substr($upload->getClientOriginalName(), 0, 190),
                'alt_text' => trim($validated['alt_text']),
                'bytes' => filesize($destination),
                'sha256' => hash_file('sha256', $destination),
            ]);
        } catch (\Throwable $e) {
            @unlink($destination);
            throw $e;
        }
        return redirect()->route('admin.marketing', compact('locale', 'slug'))
            ->with('ok', 'Image uploaded securely. Select it in the gallery, Save Draft, then Publish.');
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
            'gallery' => 'nullable|array|max:12',
            'gallery.*' => ['string', 'max:45'],
            'gallery_order' => 'nullable|array|max:100',
            'gallery_order.*' => 'nullable|integer|between:1,99',
            'gallery_alt' => 'nullable|array|max:100',
            'gallery_alt.*' => 'nullable|string|max:180',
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
        // Reject untrusted identifiers even if an older form omits gallery_selection.
        // gallery_selection only controls whether a valid list replaces the draft selection.
        $ids = $validated['gallery'] ?? [];
        $uploads = [];
        foreach ($ids as $id) {
            if (!MarketingPages::validMediaId($id)) {
                return back()->withErrors(['gallery.0' => 'Invalid gallery image identifier.'])->withInput();
            }
            if (str_starts_with($id, 'upload-')) $uploads[] = substr($id, 7);
        }
        if ($uploads) {
            $present = MarketingMedia::query()->whereIn('token', $uploads)->count();
            if ($present !== count(array_unique($uploads))) {
                return back()->withErrors(['gallery.0' => 'One or more selected images are unavailable.'])->withInput();
            }
        }
        if ($request->has('gallery_selection')) {
            $orders = $validated['gallery_order'] ?? [];
            usort($ids, static fn ($a, $b) =>
                (($orders[$a] ?? 99) <=> ($orders[$b] ?? 99)));
            $changes['gallery'] = $ids;
            $changes['gallery_alt'] = $validated['gallery_alt'] ?? [];
        }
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
