<!doctype html>
@php
$copy=config('web_pdf.'.$locale);
$locales=\App\Services\MarketingPages::locales();
@endphp
<html lang="{{ $locale }}" dir="{{ $locales[$locale]['dir'] }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $copy['heading'] }} | School PDF</title>
<meta name="description" content="{{ $copy['description'] }}">
<link rel="canonical" href="{{ url('/'.$locale.'/images-to-pdf') }}">
@foreach($locales as $code=>$entry)<link rel="alternate" hreflang="{{ $code }}" href="{{ route('web.images-to-pdf',['locale'=>$code]) }}">@endforeach
<link rel="alternate" hreflang="x-default" href="{{ url('/en/images-to-pdf') }}">
<link rel="icon" href="{{ asset('brand-icon.png') }}"><meta property="og:type" content="website"><meta property="og:title" content="{{ $copy['heading'] }} | School PDF"><meta property="og:description" content="{{ $copy['description'] }}"><meta property="og:url" content="{{ url('/'.$locale.'/images-to-pdf') }}">
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f7fc;color:#172d4c;font:16px/1.65 system-ui,sans-serif}main,nav,footer{max-width:1100px;margin:auto;padding:20px}nav{display:flex;justify-content:space-between;align-items:center;gap:12px}a{color:#0755bd}header{background:#e3efff;border-bottom:1px solid #d5e1f2}h1{font-size:clamp(1.8rem,4vw,2.8rem);line-height:1.25;margin:0}h2{font-size:1.35rem}article,.panel{background:white;border:1px solid #d9e4f2;border-radius:20px;padding:clamp(15px,3vw,28px);margin:20px 0;box-shadow:0 8px 25px #173c6910}.tools{display:flex;flex-wrap:wrap;gap:14px;align-items:end}.tools label{display:grid;gap:4px}button,select,input{font:inherit}button,select,input[type=text]{padding:8px 12px;border:1px solid #b5c7dc;border-radius:8px;background:white;color:#173759}button{cursor:pointer}button:disabled{opacity:.45;cursor:not-allowed}button.primary{background:#087442;color:white;border-color:#087442;padding:12px 20px}button:focus-visible,a:focus-visible,input:focus-visible,select:focus-visible{outline:3px solid #e6a324;outline-offset:3px}.drop{display:block;text-align:center;border:2px dashed #7fa9e0;padding:24px;border-radius:15px;background:#f6faff}.drop input{max-width:100%}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px;margin:18px 0}.page{border:1px solid #d8e4f2;padding:12px;border-radius:12px;min-width:0}.page img{width:100%;height:170px;object-fit:contain;background:#eef2f8}.page label{display:flex;align-items:center;justify-content:space-between;gap:5px;font-size:.85rem}.page input[type=range]{width:100px}.page button{font-size:.8rem;padding:5px 8px}.filename{overflow-wrap:anywhere;font-size:.85rem}.status{min-height:1.6em;font-weight:600}.muted{color:#506781}.progress{width:100%}footer{border-top:1px solid #d9e4f2}footer a{margin-inline-end:16px}
</style></head>
<body data-locale="{{ $locale }}">
<header><nav><a href="{{ url('/'.$locale) }}"><strong>School PDF</strong></a><details><summary>{{ $copy['language'] }} · {{ $locales[$locale]['name'] }}</summary><div style="display:flex;flex-wrap:wrap;gap:12px">@foreach($locales as $code=>$entry)<a lang="{{ $code }}" hreflang="{{ $code }}" href="{{ route('web.images-to-pdf',['locale'=>$code]) }}" @if($code===$locale) aria-current="page" @endif>{{ $entry['name'] }}</a>@endforeach</div></details></nav></header>
<main><article><h1>{{ $copy['heading'] }}</h1>
<p>{{ $copy['intro'] }}</p>
<p class="muted">{{ $copy['note'] }}</p></article>
<section class="panel" id="editor" aria-labelledby="editor-title"><h2 id="editor-title">{{ $copy['editor'] }}</h2>
<label class="drop" id="drop"><strong>{{ $copy['choose'] }}</strong><br><input id="images" type="file" multiple accept="image/jpeg,image/png,image/webp"><br><small>{{ $copy['limits'] }}</small></label>
<p id="status" class="status" role="status" aria-live="polite"></p><progress id="progress" class="progress" max="100" value="0" hidden></progress>
<div id="pages" class="grid"></div>
<div class="tools"><label>{{ $copy['size'] }}<select id="size"><option value="a4">A4</option><option value="letter">Letter</option></select></label>
<label>{{ $copy['orientation'] }}<select id="orientation"><option value="auto">{{ $copy['auto'] }}</option><option value="portrait">{{ $copy['portrait'] }}</option><option value="landscape">{{ $copy['landscape'] }}</option></select></label>
<label>{{ $copy['margin'] }}<select id="margin"><option value="0">0 mm</option><option value="10" selected>10 mm</option><option value="20">20 mm</option></select></label>
<label>{{ $copy['filename'] }}<input id="filename" type="text" maxlength="80" value="SchoolPDF"></label>
<button id="export" type="button" class="primary" disabled>{{ $copy['export'] }}</button><button id="clear" type="button" disabled>{{ $copy['clear'] }}</button></div>
<noscript>{{ $copy['noscript'] }}</noscript>
</section>
<article><h2>{{ $copy['how'] }}</h2><ol><li>{{ $copy['step1'] }}</li><li>{{ $copy['step2'] }}</li><li>{{ $copy['step3'] }}</li></ol>
<h2>{{ $copy['faq'] }}</h2><h3>{{ $copy['uploadq'] }}</h3><p>{{ $copy['uploada'] }}</p><h3>{{ $copy['freeq'] }}</h3><p>{{ $copy['freea'] }}</p><h3>{{ $copy['appq'] }}</h3><p>{{ $copy['appa'] }}</p></article>
</main><footer><a href="{{ url('/privacy') }}">{{ $copy['privacy'] }}</a><a href="{{ url('/terms') }}">{{ $copy['terms'] }}</a><a href="{{ url('/support') }}">{{ $copy['support'] }}</a><a href="{{ url('/'.$locale) }}">{{ $copy['home'] }}</a></footer>
<script id="pdf-editor-copy" type="application/json">@json(config('web_pdf_editor.'.$locale))</script>
<script src="{{ asset('assets/schoolpdf/browser-pdf.js') }}?v={{ filemtime(public_path('assets/schoolpdf/browser-pdf.js')) }}" defer></script></body></html>
