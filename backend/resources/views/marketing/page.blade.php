<!doctype html>
<html lang="{{ $locale }}" dir="{{ config('marketing.locales')[$locale]['dir'] }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $copy['title'] }} | School PDF</title>
<meta name="description" content="{{ $copy['summary'] }}">
<meta name="robots" content="{{ request()->is('admin/*') ? 'noindex,nofollow' : 'index,follow' }}">
<link rel="icon" href="{{ asset('brand-icon.png') }}">
<link rel="canonical" href="{{ $slug==='home' ? url('/'.$locale) : url('/'.$locale.'/'.$slug) }}">
@foreach(config('marketing.locales') as $code => $entry)
<link rel="alternate" hreflang="{{ $code }}" href="{{ $slug==='home' ? url('/'.$code) : url('/'.$code.'/'.$slug) }}">
@endforeach
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $copy['title'] }} | School PDF">
<meta property="og:description" content="{{ $copy['summary'] }}">
<meta property="og:url" content="{{ $slug==='home' ? url('/'.$locale) : url('/'.$locale.'/'.$slug) }}">
<meta property="og:image" content="{{ asset('brand-icon.png') }}">
@php
$c = config('marketing.locales')[$locale];
$store = config('marketing.store_url');
$jsonLd = ['@context'=>'https://schema.org','@type'=>'SoftwareApplication','name'=>'School PDF',
 'operatingSystem'=>'Android','applicationCategory'=>'EducationApplication',
 'url'=>$store,'description'=>$copy['summary']];
@endphp
<script type="application/ld+json">@json($jsonLd)</script>
<style>
:root{font-family:system-ui,'Segoe UI',Tahoma,Arial,sans-serif;color:#102851;background:#f5f9ff}
*{box-sizing:border-box}body{margin:0}a{text-decoration:none;color:inherit}a:focus-visible{outline:3px solid #ffba42}
.wrap{max-width:1140px;padding:0 22px;margin:auto}
header{background:white;border-bottom:1px solid #d9e8f8;position:sticky;top:0;z-index:4}
nav{min-height:70px;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:10px;font-size:20px;font-weight:800;direction:ltr}
.brand img{width:42px;height:42px;border-radius:10px}
select{padding:9px;border:1px solid #ceddf1;border-radius:9px;background:#fff;max-width:190px}
.hero{background:linear-gradient(132deg,#06449f,#1083d9);color:#fff;padding:66px 0;text-align:center}
.hero h1{font-size:clamp(31px,5vw,56px);line-height:1.27;margin:0 auto 20px;max-width:850px}
.hero p{font-size:clamp(16px,2vw,21px);line-height:1.85;max-width:760px;margin:0 auto 24px}
.cta{display:inline-flex;align-items:center;justify-content:center;padding:15px 24px;border-radius:12px;background:#0a6dc8;color:white;font-weight:800;box-shadow:0 8px 20px #063c8140}
.hero .cta{background:#fff;color:#0754a7}.section{padding:38px 0}.section h2{font-size:27px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:18px}
.card{background:white;padding:24px;border:1px solid #e1ebf8;border-radius:17px;box-shadow:0 7px 26px #0e4d8710;line-height:1.8}
.card b{display:block;font-size:18px;margin-bottom:8px}
.content{font-size:17px;line-height:2;background:white;border-radius:16px;padding:22px}
.links a{display:block;color:#0c59aa;border-bottom:1px solid #e2ecf7;padding:14px 0}
.final{text-align:center;background:#e7f2ff;padding:45px 20px}
footer{text-align:center;padding:26px;background:#082f6a;color:white}
footer a{margin:0 10px} .mobile-cta{display:none}
@media(max-width:650px){nav{padding-block:12px}.hero{padding:42px 0}.section{padding:25px 0}.mobile-cta{display:block;position:fixed;bottom:0;left:0;right:0;z-index:5;background:#fff;padding:10px 16px;box-shadow:0 -5px 23px #002d6a25;text-align:center}.mobile-cta .cta{display:block}footer{padding-bottom:95px}}
</style>
</head>
<body>
<header><nav class="wrap">
<a class="brand" href="{{ url('/'.$locale) }}"><img src="{{ asset('brand-icon.png') }}" alt="School PDF"><span>School PDF</span></a>
<form action="#" method="get" onsubmit="return false" aria-label="Language">
<label for="locale" style="position:absolute;left:-9999px">Language</label>
<select id="locale" onchange="location.href=this.value">
@foreach(config('marketing.locales') as $code => $item)
<option value="{{ $slug==='home' ? url('/'.$code) : url('/'.$code.'/'.$slug) }}" @selected($locale===$code)>{{ $item['name'] }}</option>
@endforeach
</select></form>
<a class="cta" href="{{ $store }}" rel="noopener noreferrer">{{ $c['download'] }}</a>
</nav></header>
<main>
<section class="hero"><div class="wrap">
<h1>{{ $copy['title'] }}</h1><p>{{ $copy['summary'] }}</p>
<a class="cta" href="{{ $store }}" rel="noopener noreferrer">{{ $c['download'] }}</a>
</div></section>
<section class="section"><div class="wrap">
<h2>{{ $c['how'] }}</h2>
<div class="grid">@foreach($c['steps'] as $i => $step)
<div class="card"><b>{{ $i+1 }}</b>{{ $step }}</div>
@endforeach</div>
</div></section>
<section class="section"><div class="wrap"><div class="content">
@foreach(preg_split('/\R{2,}/u', $copy['body']) as $paragraph)
<p>{{ $paragraph }}</p>
@endforeach
</div></div></section>
<section class="section"><div class="wrap"><h2>School PDF</h2><div class="grid links">
@foreach(config('marketing.slugs') as $i => $otherSlug)
@if($otherSlug!==$slug)<div class="card"><a href="{{ url('/'.$locale.'/'.$otherSlug) }}">{{ $c['titles'][$i] }}</a></div>@endif
@endforeach
</div></div></section>
<section class="final"><div class="wrap"><h2>School PDF</h2>
<p>{{ $c['tagline'] }}</p><a class="cta" href="{{ $store }}" rel="noopener noreferrer">{{ $c['download'] }}</a>
</div></section>
</main>
<footer><a href="{{ url('/privacy') }}">Privacy</a><a href="{{ url('/terms') }}">Terms</a>
<a href="{{ url('/support') }}">Support</a><a href="{{ url('/data-deletion') }}">Data deletion</a></footer>
<div class="mobile-cta"><a href="{{ $store }}" class="cta" rel="noopener noreferrer">{{ $c['download'] }}</a></div>
</body></html>
