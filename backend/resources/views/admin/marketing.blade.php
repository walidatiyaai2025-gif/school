@php
$ui = config('marketing_ui.'.$locale);
$mediaUI = config('marketing_media_ui.'.$locale);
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

<div data-admin-tabs="marketing" data-default-panel="editor"><div class="card" data-admin-panel="media" data-tab-ar="الوسائط" data-tab-en="Media" style="border:2px solid #c6dcfa;background:#f7fbff">
<h2>🖼️ {{ $mediaUI['upload'] }}</h2>
<p class="muted">{{ $mediaUI['hint'] }}. {{ $mediaUI['draft_note'] }}</p>
<form method="post" action="{{ route('admin.marketing.media.upload') }}" enctype="multipart/form-data">
@csrf
<input type="hidden" name="locale" value="{{ $locale }}">
<input type="hidden" name="slug" value="{{ $slug }}">
<label for="marketing-upload">{{ $mediaUI['upload'] }}</label>
<input id="marketing-upload" name="image" type="file" accept="image/jpeg,image/png,image/webp" required>
<label for="marketing-alt">{{ $mediaUI['alt_label'] }}</label>
<input id="marketing-alt" name="alt_text" type="text" maxlength="180" minlength="5"
required value="{{ old('alt_text') }}" placeholder="School PDF · screenshot">
<p><button type="submit">⬆️ {{ $mediaUI['upload_button'] }}</button></p>
</form>
</div>

<div class="card" data-admin-panel="editor" data-tab-ar="تحرير الصفحة" data-tab-en="Page editor">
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

<h3 style="margin-top:26px">05 — {{ $mediaUI['gallery'] }}</h3>
<p class="muted">{{ $mediaUI['gallery_hint'] }} · {{ $mediaUI['draft_note'] }}.</p>
<input type="hidden" name="gallery_selection" value="1">
<h4>{{ $mediaUI['bundled'] }}</h4>
<div class="grid">
@foreach($media as $key => $label)
<div style="background:#f7faff;border:1px solid #d9e7f5;border-radius:13px;padding:12px">
<img src="{{ \App\Services\MarketingPages::mediaUrl($key) }}" width="110" height="170"
loading="lazy" alt="{{ $label }}" style="display:block;margin:0 auto 9px;max-width:100%;object-fit:contain">
<label style="font-size:13px">
<input type="checkbox" name="gallery[]" value="{{ $key }}" @checked(in_array($key, old('gallery', $sections['gallery']), true)) style="width:auto">
{{ $label }}
</label>
<label for="order-{{ $key }}">{{ $mediaUI['order'] }}</label>
<input id="order-{{ $key }}" type="number" min="1" max="99"
name="gallery_order[{{ $key }}]" value="{{ old('gallery_order.'.$key, (array_search($key, $sections['gallery'], true) === false ? 99 : array_search($key, $sections['gallery'], true)+1)) }}">
<label for="alt-{{ $key }}">{{ $mediaUI['alt'] }}</label>
<input id="alt-{{ $key }}" name="gallery_alt[{{ $key }}]" maxlength="180"
value="{{ old('gallery_alt.'.$key, $sections['gallery_alt'][$key] ?? $label) }}">
</div>
@endforeach
</div>
<h4 style="margin-top:25px">{{ $mediaUI['library'] }}</h4>
@if($uploads->isEmpty())
<p class="muted">{{ $mediaUI['empty'] }}</p>
@else
<div class="grid">
@foreach($uploads as $uploaded)
@php($key='upload-'.$uploaded->token)
<div style="background:#f7faff;border:1px solid #d9e7f5;border-radius:13px;padding:12px">
<img src="{{ \App\Services\MarketingPages::mediaUrl($key) }}" loading="lazy"
width="110" height="170" alt="{{ $uploaded->alt_text }}"
style="display:block;margin:0 auto 9px;max-width:100%;object-fit:contain">
<label style="font-size:13px">
<input type="checkbox" name="gallery[]" value="{{ $key }}" @checked(in_array($key, old('gallery', $sections['gallery']), true)) style="width:auto">
{{ $uploaded->original_name }}
</label>
<label for="order-{{ $key }}">{{ $mediaUI['order'] }}</label>
<input id="order-{{ $key }}" type="number" min="1" max="99"
name="gallery_order[{{ $key }}]" value="{{ old('gallery_order.'.$key, (array_search($key, $sections['gallery'], true) === false ? 99 : array_search($key, $sections['gallery'], true)+1)) }}">
<label for="alt-{{ $key }}">{{ $mediaUI['alt'] }}</label>
<input id="alt-{{ $key }}" name="gallery_alt[{{ $key }}]" maxlength="180"
value="{{ old('gallery_alt.'.$key, $sections['gallery_alt'][$key] ?? $uploaded->alt_text) }}">
</div>
@endforeach
</div>
@endif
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
</div></x-shell>
