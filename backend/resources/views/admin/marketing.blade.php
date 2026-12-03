<x-shell title="School PDF — Marketing & SEO">
<div class="row" style="justify-content:space-between"><h1>🌐 Marketing & SEO — 14 Languages</h1>
<a class="btn" href="{{ route('admin.dashboard') }}">Dashboard</a></div>
<p class="muted">AI-assisted launch copy is bundled in the signed update. Edits stay in the database; save a draft and publish explicitly. Preview is private and never indexed.</p>
@if(session('ok'))<p class="ok">{{ session('ok') }}</p>@endif
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
<div class="card"><form method="get" action="{{ route('admin.marketing') }}" class="row">
<label for="marketing-locale">Language</label>
<select id="marketing-locale" name="locale" style="width:auto">
@foreach(config('marketing.locales') as $code => $copy)
<option value="{{ $code }}" @selected($locale===$code)>{{ $copy['name'] }} ({{ $code }})</option>
@endforeach</select>
<label for="marketing-slug">Page</label><select id="marketing-slug" name="slug" style="width:auto">
@foreach(\App\Services\MarketingPages::slugs() as $page)
<option value="{{ $page }}" @selected($slug===$page)>{{ $page }}</option>
@endforeach</select><button>Open editor</button></form></div>
<div class="card">
<h2>{{ config('marketing.locales')[$locale]['name'] }} — {{ $slug }}</h2>
<p class="muted">Published: {{ $record?->published_at?->toDateTimeString() ?? 'Bundled AI-assisted copy' }}</p>
<form method="post" action="{{ route('admin.marketing.save') }}">@csrf
<input type="hidden" name="locale" value="{{ $locale }}"><input type="hidden" name="slug" value="{{ $slug }}">
<label for="mtitle">Page title / SEO title</label>
<input id="mtitle" name="title" maxlength="180" required value="{{ old('title', $record?->draft_title ?? $source['title']) }}">
<label for="msummary">Meta description / intro</label>
<textarea id="msummary" name="summary" maxlength="500" required>{{ old('summary', $record?->draft_summary ?? $source['summary']) }}</textarea>
<label for="mbody">Useful page content — separate paragraphs with a blank line</label>
<textarea id="mbody" name="body" rows="7" maxlength="10000" required>{{ old('body', $record?->draft_body ?? $source['body']) }}</textarea>
<p><button>Save Draft</button></p></form>
<div class="row">
<a class="btn" href="{{ route('admin.marketing.preview', ['locale'=>$locale, 'slug'=>$slug]) }}" target="_blank" rel="noopener">Preview Draft</a>
@if($record?->draft_title && $record?->draft_summary && $record?->draft_body)
<form method="post" action="{{ route('admin.marketing.publish') }}"
onsubmit="return confirm('Publish this exact saved draft?')">@csrf
<input type="hidden" name="locale" value="{{ $locale }}"><input type="hidden" name="slug" value="{{ $slug }}">
<button>Publish Saved Draft</button></form>
@endif
<a href="{{ $slug==='home' ? url('/'.$locale) : url('/'.$locale.'/'.$slug) }}" target="_blank" rel="noopener">View public page</a>
</div></div>
<p class="muted">Google Play destination: {{ config('marketing.store_url') }}. Only trusted application links are bundled; never enter private signing keys here.</p>
</x-shell>
