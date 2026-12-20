<!doctype html>
<html lang="{{ $locale }}" dir="{{ config('marketing.locales')[$locale]['dir'] }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0755bd">
<title>{{ $copy['title'] }} | School PDF</title>
<meta name="description" content="{{ $copy['summary'] }}">
<meta name="robots" content="{{ request()->is('admin/*') ? 'noindex,nofollow' : 'index,follow' }}">
<link rel="icon" href="{{ asset('brand-icon.png') }}">
@php
$locales = config('marketing.locales');
$c = $locales[$locale];
$ui = config('marketing_extras.'.$locale);
$s = $copy['sections'];
$store = config('marketing.store_url');
$canonical = $slug === 'home' ? url('/'.$locale) : url('/'.$locale.'/'.$slug);
$path = fn ($language) => $slug === 'home' ? url('/'.$language) : url('/'.$language.'/'.$slug);
$images = [
    'capture' => $c['titles'][1],
    'crop' => $c['titles'][3],
    'arrange' => $c['titles'][2],
    'result' => $c['titles'][0],
    'files' => $ui['benefit3'],
    'learn' => $ui['all_in_one'],
];
$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'SoftwareApplication',
    'name' => 'School PDF',
    'operatingSystem' => 'Android',
    'applicationCategory' => 'EducationApplication',
    'description' => $copy['summary'],
    'url' => $store,
];
@endphp
<link rel="canonical" href="{{ $canonical }}">
@foreach($locales as $code => $item)
<link rel="alternate" hreflang="{{ $code }}" href="{{ $path($code) }}">
@endforeach
<link rel="alternate" hreflang="x-default" href="{{ url('/') }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="School PDF">
<meta property="og:locale" content="{{ $locale }}">
<meta property="og:title" content="{{ $copy['title'] }} | School PDF">
<meta property="og:description" content="{{ $copy['summary'] }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ asset('brand-icon.png') }}">
<meta name="twitter:card" content="summary">
<script type="application/ld+json">@json($schema)</script>
<style>
@include('marketing.partials.landing-css')
/* Extend the existing landing design without a second, competing visual identity. */
.marketing-hero-heading{font-size:clamp(20px,2.45vw,32px);line-height:1.35;font-weight:850;margin:9px auto 11px;max-width:670px;color:#fff}
.marketing-hero-heading + .hero-desc{max-width:630px;font-size:clamp(14px,1.25vw,18px)}
.site-nav .locale-select{max-width:165px;min-width:110px;border:1px solid #98c2f3;background:#f5faff;color:#164173;border-radius:11px;padding:9px;font:inherit;font-size:12px;cursor:pointer}
.navlinks a:first-child{border-color:transparent}
.navlinks a:hover,.navlinks a.current{border-color:#fff}
.trust span:before{margin-inline:5px}
.marketing-gallery{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:15px}
.marketing-shot{background:#fff;border:1px solid #dbe7f7;border-radius:17px;padding:12px;box-shadow:0 8px 24px #19477a18;text-align:center}
.marketing-shot img{width:100%;height:258px;object-fit:contain;background:#e9f3ff;border-radius:12px}
.marketing-shot strong{display:block;color:#144176;font-size:12px;line-height:1.6;margin-top:9px}
.marketing-short{background:#edf5ff;border-radius:22px;padding:24px;line-height:1.85}
.marketing-short p{margin:0 0 12px;font-size:16px}
.marketing-short p:last-child{margin-bottom:0}
.marketing-benefits{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px}
.marketing-benefits .feature{height:auto;min-height:152px;align-items:flex-start;text-align:start;padding:18px;gap:8px;box-shadow:0 6px 24px #14417c16}
.marketing-benefits .feature strong{font-size:16px;color:#0d4387}
.marketing-benefits .feature p{font-size:13px;color:#527094;line-height:1.75;margin:0}
.marketing-faq{display:grid;gap:12px}
.marketing-faq details{background:#fff;border:1px solid #d9e7f6;border-radius:16px;padding:18px 21px;box-shadow:0 4px 15px #165caf0d}
.marketing-faq summary{cursor:pointer;font-size:16px;font-weight:750;color:#0b3b78}
.marketing-faq details p{margin:12px 0 0;line-height:1.9;color:#476788}
.marketing-related{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.marketing-related a{display:block;background:#fff;border:1px solid #d9e5f5;padding:18px;border-radius:16px;box-shadow:0 4px 15px #0752a713;line-height:1.6}
.marketing-related a strong{display:block;color:#0868ca;font-size:15px}
.marketing-related a span{display:block;color:#5c7190;font-size:12px;margin-top:8px}
.marketing-note{font-size:12px;color:#60799a;margin-top:10px}
.marketing-main{background:#f7fbff}
.marketing-main .screens-section{padding:26px 0}
.marketing-main .section{padding:30px 0}
.marketing-main .step-band{grid-template-columns:repeat(3,minmax(0,1fr))}
.marketing-main .step{border-radius:24px;align-items:center}
.marketing-main .office-preview{padding-block:24px}
.marketing-main .launch-inner{padding-inline:28px;max-width:1240px;margin:auto}
html[dir="ltr"] .section-heading,html[dir="ltr"] .hero-copy{text-align:left}
html[dir="ltr"] .section-heading:after{margin-inline-start:0}
html[dir="ltr"] .hero-title{text-align:center}
html[dir="ltr"] .marketing-hero-heading,html[dir="ltr"] .hero-desc{text-align:center}
html[dir="ltr"] .trust,html[dir="ltr"] .store-row{justify-content:center}
html[dir="ltr"] .screens-layout{direction:ltr}
html[dir="ltr"] .nav-inner{direction:ltr}
html[dir="rtl"] .nav-inner{direction:rtl}
html[dir="ltr"] .marketing-benefits .feature{text-align:left}
html[dir="rtl"] .marketing-benefits .feature{text-align:right}
@media(min-width:1101px){
.marketing-main .hero,.marketing-main .hero-inner{height:auto;min-height:400px}
.marketing-main .hero-art{height:365px}
.marketing-main .hero-copy{padding:25px 0}
.marketing-main .hero-brand{transform:none}
.marketing-main .hero-art{transform:none}
.marketing-main .store-row{transform:none}
.marketing-main .screens-layout{display:block}
.marketing-main .shots{transform:none}
.marketing-main #how>.wrap{display:block}
.marketing-main #how .step-band{margin:0;padding:16px;display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.marketing-main #how .section-heading{margin-bottom:16px}
}
@media(max-width:1050px){.marketing-benefits,.marketing-related{grid-template-columns:repeat(2,minmax(0,1fr))}.marketing-main .hero-art{height:320px}}
@media(max-width:700px){
.marketing-main .hero,.marketing-main .hero-inner{height:auto;min-height:0}
.marketing-main .hero-copy{padding:24px 0 14px}
.marketing-main .hero-title{font-size:44px}
.marketing-hero-heading{font-size:22px}
.marketing-main .hero-art{height:315px}
.marketing-benefits,.marketing-related{grid-template-columns:1fr}
.marketing-gallery{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
.marketing-shot{padding:7px}.marketing-shot img{height:220px}
.marketing-main .step-band{grid-template-columns:1fr}
.site-nav .navlinks{direction:inherit;flex-wrap:nowrap;white-space:nowrap}
.marketing-main .launch-inner{padding:24px 16px;flex-wrap:wrap;gap:18px}
.marketing-main .section{padding:22px 0}
}
@include('marketing.partials.homework-promo-css')
</style>
@include('marketing.partials.adsense-verification')
</head>
<body>
<header class="site-nav"><div class="wrap nav-inner">
<a class="brand" href="{{ url('/'.$locale) }}" aria-label="School PDF">
<img src="{{ asset('brand-icon.png') }}" alt="" width="48" height="48"><span><strong>School <span>PDF</span></strong><small>sclpdf.50sols.com</small></span>
</a>
<nav class="navlinks" aria-label="School PDF navigation">
<a href="{{ url('/'.$locale) }}" class="{{ $slug==='home' ? 'current' : '' }}">School PDF</a>
<a href="#features">{{ $ui['features'] }}</a>
<a href="#screens">{{ $ui['screens'] }}</a>
<a href="#how">{{ $ui['how'] }}</a>
<a href="#faq">{{ $ui['faq'] }}</a>
</nav>
<a class="hw-nav-link" href="{{ route('homework.teacher.signup') }}?lang={{ $locale === 'ar' ? 'ar' : 'en' }}" aria-label="{{ config('marketing_homework.'.$locale.'.nav') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 8 9-5 9 5-9 5-9-5Z"/><path d="M7 11v5c3 2.5 7 2.5 10 0v-5M21 8v7"/></svg><span>{{ config('marketing_homework.'.$locale.'.nav') }}</span></a>
<select class="locale-select" aria-label="Choose website language" onchange="if(this.value)location.href=this.value">
@foreach($locales as $code => $entry)
<option value="{{ $path($code) }}" @selected($locale === $code)>{{ $entry['name'] }}</option>
@endforeach
</select>
<div class="languages" aria-label="Quick languages">
<a href="{{ $path('en') }}" aria-label="English" style="padding:6px 9px" class="{{ $locale==='en'?'active':'' }}">EN</a>
<a href="{{ $path('ar') }}" aria-label="العربية" style="padding:6px 9px" class="{{ $locale==='ar'?'active':'' }}">AR</a>
</div>
</div></header>
<main class="marketing-main" id="landing-main">
<section class="hero" id="home"><div class="wrap hero-inner">
<div class="hero-copy">
<span class="soon-pill">{{ $s['badge'] }}</span>
<div class="hero-brand"><img src="{{ asset('brand-icon.png') }}" alt="" width="80" height="80"><div class="hero-title">School <span>PDF</span></div></div>
<h1 class="marketing-hero-heading">{{ $copy['title'] }}</h1>
<p class="hero-desc">{{ $copy['summary'] }}</p>
<div class="trust"><span>{{ $ui['benefit1'] }}</span><span>{{ $ui['benefit2'] }}</span><span>{{ $ui['benefit3'] }}</span></div>
<div class="store-row">
<a class="store" href="{{ $store }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $c['download'] }}">
<svg viewBox="0 0 32 32" aria-hidden="true"><path d="M4 2v28l15-14L4 2zm2-1 18 10-5 4L6 1zm18 20L6 31l13-14 5 4zm2-9 5 3c1 .6 1 1.4 0 2l-5 3-5-4 5-4z"/></svg>
<span><strong>Google Play</strong><small>{{ $c['download'] }}</small></span>
</a>
<div class="store" aria-disabled="true" title="iOS Coming Soon"><span><small>Download on the</small><strong>App Store</strong><small>Coming Soon</small></span></div>
</div>
</div>
<div class="hero-art" aria-label="{{ $ui['illustrative'] }}">
<div class="phone screen-splash"><div class="phone-screen splash-screen"><img src="{{ asset('brand-icon.png') }}" alt=""><b>School PDF</b><small>{{ $ui['flow'] }}</small></div></div>
<div class="phone screen-home"><div class="phone-screen" dir="{{ $c['dir'] }}"><div class="app-head">School PDF</div><div class="app-welcome">{{ $ui['flow'] }}</div>
<div class="app-grid">
@foreach(array_slice($c['titles'],0,6) as $index => $feature)
<div class="app-tile"><i>{{ ['📷','📄','📚','🔄','📁','🔗'][$index] }}</i><span>{{ $feature }}</span></div>
@endforeach
</div></div></div>
</div>
</div></section>

@if($slug === 'home')
@include('marketing.partials.web-pdf-promo', ['toolLocale' => $locale])
@include('marketing.partials.homework-promo', ['homeworkLocale' => $locale])
@include('marketing.partials.practice-stats', ['stats' => $practiceStats ?? null])
@endif

<section id="features" class="section"><div class="wrap">
<h2 class="section-heading">{{ $ui['features'] }}</h2>
<p class="section-sub">{{ $s['feature_lead'] }}</p>
<div class="marketing-benefits">
@foreach($s['benefits'] as $i => $benefit)
<a class="feature" href="{{ url('/'.$locale.'/'.config('marketing.slugs')[$i]) }}">
<span class="glyph" aria-hidden="true">{{ ['📷','▣','📚','✨','📄','📱'][$i] }}</span>
<strong>{{ $benefit['title'] }}</strong><p>{{ $benefit['description'] }}</p>
</a>
@endforeach
</div>
</div></section>

<section id="details" class="office-preview"><div class="wrap">
<h2 class="section-heading">{{ $ui['all_in_one'] }}</h2>
<div class="office-grid">
@foreach($c['steps'] as $index => $step)
<div class="office-card"><span class="office-symbol" aria-hidden="true">{{ ['📷','📑','✅'][$index] }}</span>
<strong>{{ $ui['benefit'.($index+1)] }}</strong><small style="direction:inherit">{{ $step }}</small></div>
@endforeach
<div class="office-card"><span class="office-symbol" aria-hidden="true">📤</span>
<strong>PDF</strong><small style="direction:inherit">{{ $ui['flow'] }}</small></div>
</div></div></section>

<section id="screens" class="screens-section"><div class="wrap">
<h2 class="section-heading">{{ $ui['screens'] }}</h2>
<p class="section-sub">{{ $ui['illustrative'] }}</p>
<div class="marketing-gallery">
@foreach($s['gallery'] as $imageId)
@if(\App\Services\MarketingPages::validMediaId($imageId))
<figure class="marketing-shot">
<img src="{{ \App\Services\MarketingPages::mediaUrl($imageId) }}" loading="lazy" decoding="async" width="360" height="740" alt="{{ $s['gallery_alt'][$imageId] ?? ($images[$imageId] ?? 'School PDF app image') }}">
<figcaption><strong>{{ $s['gallery_alt'][$imageId] ?? ($images[$imageId] ?? 'School PDF') }}</strong></figcaption>
</figure>
@endif
@endforeach
</div></div></section>

<section id="how" class="section"><div class="wrap">
<h2 class="section-heading">{{ $ui['how'] }}</h2>
<div class="step-band">
@foreach($c['steps'] as $index => $step)
<div class="step"><span class="step-num">{{ $index+1 }}</span><span><strong>{{ $ui['benefit'.($index+1)] }}</strong><small>{{ $step }}</small></span></div>
@endforeach
</div></div></section>

<section id="uses" class="section"><div class="wrap">
<h2 class="section-heading">{{ $ui['uses'] }}</h2>
<div class="marketing-short">
<p><strong>{{ $copy['title'] }}</strong></p>
<p>{{ $copy['summary'] }}</p>
@foreach(preg_split('/\R{2,}/u', $copy['body']) as $paragraph)
@if(trim($paragraph)!=='')<p>{{ $paragraph }}</p>@endif
@endforeach
@foreach($s['use_cases'] as $case)<p>✓ {{ $case }}</p>@endforeach
</div></div></section>

<section id="faq" class="section"><div class="wrap">
<h2 class="section-heading">{{ $ui['faq'] }}</h2>
<div class="marketing-faq">
@foreach($s['faq'] as $item)
<details><summary>{{ $item['question'] }}</summary><p>{{ $item['answer'] }}</p></details>
@endforeach
</div></div></section>

<section id="related" class="section"><div class="wrap">
<h2 class="section-heading">{{ $ui['related'] }}</h2>
<div class="marketing-related">
@foreach(config('marketing.slugs') as $index => $otherSlug)
@if($otherSlug !== $slug)
<a href="{{ url('/'.$locale.'/'.$otherSlug) }}">
<strong>{{ $c['titles'][$index] }}</strong><span>{{ $c['summaries'][$index] }}</span>
</a>
@endif
@endforeach
</div></div></section>

<section class="launch"><div class="wrap launch-inner"><div>
<h2>{{ $ui['cta'] }}</h2><p>{{ $c['tagline'] }}</p>
</div><a href="{{ $store }}" target="_blank" rel="noopener noreferrer">{{ $c['download'] }}</a></div></section>
</main>
<footer class="site-footer"><div class="wrap footer-inner"><span>© {{ date('Y') }} School PDF · sclpdf.50sols.com</span>
<div class="footer-links">
<a href="{{ url('/privacy') }}">Privacy</a><a href="{{ url('/terms') }}">Terms</a>
<a href="{{ url('/support') }}">Support</a><a href="{{ url('/data-deletion') }}">Data deletion</a>
<a href="{{ url('/admin') }}">Dashboard</a></div></div></footer>
</body></html>
