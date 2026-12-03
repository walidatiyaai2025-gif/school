<?php
namespace App\Http\Controllers;

use App\Models\MarketingMedia;
use App\Models\MarketingPageContent;
use App\Services\MarketingPages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class MarketingImageController
{
    public function illustration(string $name)
    {
        abort_unless(in_array($name, MarketingPages::media(), true), 404);
        $file = public_path('landing/marketing/'.$name.'.svg');
        abort_unless(is_file($file), 404);
        // Explicit file response avoids missing/incorrect SVG MIME mapping on shared hosting.
        return response()->file($file, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function uploaded(string $token)
    {
        abort_unless((bool) preg_match('/^[a-f0-9]{32}$/D', $token), 404);
        $media = MarketingMedia::query()->where('token', $token)->firstOrFail();
        $admin = Auth::check() && Auth::user()?->role === 'super_admin' && Auth::user()?->is_active;
        $published = MarketingPageContent::query()
            ->whereNotNull('published_at')
            ->where('published_sections', 'like', '%upload-'.$token.'%')
            ->exists();
        abort_unless($admin || $published, 404);
        $file = storage_path('app/private/marketing-media/'.$media->token.'.'.$media->extension);
        abort_unless(is_file($file) && hash_equals($media->sha256, hash_file('sha256', $file)), 404);
        return response()->file($file, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline',
            'Cache-Control' => $published ? 'public, max-age=3600' : 'private, no-store',
        ]);
    }
}
