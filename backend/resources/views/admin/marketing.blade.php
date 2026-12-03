@php
$ui = config('marketing_ui.'.$locale);
$extra = config('marketing_extras.'.$locale);
$sections = \App\Services\MarketingPages::cleanSections(
    is_array($record?->draft_sections) ? $record->draft_sections : [],
    $source['sections']
);
$benefitsText = implode("\n", array_map(static fn($b)=>$b['title'].' | '.$b['description'], $sections['benefits']));
$useCasesText = implode("\n", $sections['use_cases']);
$media = [
    'capture' => config('marketing.locales.'.$locale.'.titles.1'),
    'crop' => config('marketing.locales.'.$locale.'.titles.3'),
    'arrange' => config('marketing.locales.'.$locale.'.titles.2'),
    'result' => config('marketing.locales.'.$locale.'.titles.0'),
    'files' => $extra['benefit3'],
    'learn' => $extra['all_in_one'],
];
@endphp
<x-shell title="School PDF — Marketing & SEO">
<div class="row" style="justify-content:space-between">
<h1>🌐 {{ $ui['heading'] }} — 14</h1>
<a class="btn" href="{{ route('admin.dashboard') }}">{{ $ui['back'] }}</a>
</div>
<p class="muted">{{ $ui['note'] }}</p>
@if(session('ok'))<p class="ok">{{ session('ok') }}</p>@endif
@if($errors->any())<div class="error"><strong>Validation</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="card">
<form method="get" action="{{ route('admin.marketing') }}" class="row">
<label for="marketing-locale">{{ $ui['language'] }}</label>
<select id="marketing-locale" name="locale" style="width:auto">
@foreach(config('marketing.locales') as $code => $entry)
<option value="{{ $code }}" @selected($locale===$code)>{{ $entry['name'] }} ({{ $code }})</option>
@endforeach
</select>
<label for="marketing-slug">{{ $ui['page'] }}</label>
<select id="marketing-slug" name="slug" style="width:auto">
@foreach(\App\Services\MarketingPages::slugs() as $page)
<option value="{{ $page }}" @selected($slug===$page)>{{ $page }}</option>
@endforeach
</select>
<button type="submit">{{ $ui['open'] }}</button>
</form>
</div>

<div class="card">
<div class="row" style="justify-content:space-between">
<h2>{{ config('marketing.locales')[$locale]['name'] }} — {{ $slug }}</h2>
<span class="pill">{{ $record?->published_at?->toDateTimeString() ?? 'Bundled copy' }}</span>
</div>
<p class="muted">{{ $extra['illustrative'] }}. SEO title, hero and structured sections are editable below.</p>
<form method="post" action="{{ route('admin.marketing.save') }}">@csrf
<input type="hidden" name="locale" value="{{ $locale }}">
<input type="hidden" name="slug" value="{{ $slug }}">

<h3>01 — SEO / Hero</h3>
<label for="mtitle">{{ $ui['title'] }}</label>
<input id="mtitle" name="title" maxlength="180" required value="{{ old('title', $record?->draft_title ?? $source['title']) }}">
<label for="msummary">{{ $ui['summary'] }}</label>
<textarea id="msummary" name="summary" maxlength="500" required>{{ old('summary', $record?->draft_summary ?? $source['summary']) }}</textarea>
<label for="mbadge">Hero badge</label>
<input id="mbadge" name="hero_badge" maxlength="160" value="{{ old('hero_badge', $sections['badge']) }}">

<h3 style="margin-top:26px">02 — {{ $extra['features'] }}</h3>
<label for="mlead">{{ $extra['all_in_one'] }}</label>
<textarea id="mlead" name="feature_lead" maxlength="700">{{ old('feature_lead', $sections['feature_lead']) }}</textarea>
<label for="mbenefits">{{ $extra['features'] }} (6 cards — title | description)</label>
<textarea id="mbenefits" name="benefits_text" rows="10" maxlength="4800" style="white-space:pre-wrap" required>{{ old('benefits_text', $benefitsText) }}</textarea>

<h3 style="margin-top:26px">03 — {{ $extra['uses'] }}</h3>
<label for="mbody">{{ $ui['body'] }}</label>
<textarea id="mbody" name="body" rows="6" maxlength="10000" required>{{ old('body', $record?->draft_body ?? $source['body']) }}</textarea>
<label for="muse">{{ $extra['uses'] }} — one idea per line</label>
<textarea id="muse" name="use_cases_text" rows="5" maxlength="2500">{{ old('use_cases_text', $useCasesText) }}</textarea>

<h3 style="margin-top:26px">04 — {{ $extra['faq'] }}</h3>
@foreach($sections['faq'] as $i => $item)
<div style="padding:12px 16px;background:#f1f6ff;border-radius:14px;margin:12px 0">
<label for="faq-q-{{ $i }}">{{ $extra['faq'] }} {{ $i+1 }} — Q</label>
<input id="faq-q-{{ $i }}" name="faq[{{ $i }}][question]" maxlength="180" value="{{ old('faq.'.$i.'.question', $item['question']) }}">
<label for="faq-a-{{ $i }}">{{ $extra['faq'] }} {{ $i+1 }} — A</label>
<textarea id="faq-a-{{ $i }}" name="faq[{{ $i }}][answer]" maxlength="900">{{ old('faq.'.$i.'.answer', $item['answer']) }}</textarea>
</div>
@endforeach

<h3 style="margin-top:26px">05 — {{ $extra['screens'] }}</h3>
<p class="muted">{{ $extra['illustrative'] }}. Choose up to six curated visuals.</p>
<div class="grid">
@foreach($media as $key => $label)
<label style="display:block;background:#f7faff;border:1px solid #d9e7f5;border-radius:13px;padding:12px">
<img src="{{ asset('landing/marketing/'.$key.'.svg') }}" width="90" height="155" alt="" style="display:block;margin:auto">
<input type="checkbox" name="gallery[]" value="{{ $key }}" @checked(in_array($key, old('gallery', $sections['gallery']), true)) style="width:auto">
{{ $label }}
</label>
@endforeach
</div>
<p><button type="submit">{{ $ui['save'] }}</button></p>
</form>
<div class="row">
<a class="btn" href="{{ route('admin.marketing.preview', ['locale'=>$locale,'slug'=>$slug]) }}" target="_blank" rel="noopener">{{ $ui['preview'] }}</a>
@if($record?->draft_title && $record?->draft_summary && $record?->draft_body)
<form method="post" action="{{ route('admin.marketing.publish') }}" onsubmit="return confirm('Publish exactly the saved draft?')">
@csrf
<input type="hidden" name="locale" value="{{ $locale }}">
<input type="hidden" name="slug" value="{{ $slug }}">
<button type="submit">{{ $ui['publish'] }}</button>
</form>
@endif
<a href="{{ $slug==='home' ? url('/'.$locale) : url('/'.$locale.'/'.$slug) }}" target="_blank" rel="noopener">{{ $ui['view'] }}</a>
</div>
</div>
<p class="muted">Google Play: {{ config('marketing.store_url') }} · <a href="{{ url('/sitemap.xml') }}" target="_blank" rel="noopener">Sitemap.xml</a></p>
</x-shell>
