@php
$toolLocale=$toolLocale??'ar';
$toolCopy=config('web_pdf.'.$toolLocale);
$toolAr=config('web_pdf.ar');
$toolEn=config('web_pdf.en');
@endphp
<section class="section"><div class="wrap"><div style="background:#eaf5ff;border:1px solid #c9dff9;border-radius:22px;padding:24px;line-height:1.7">
<h2 style="margin:0 0 8px" data-pdf-locale="heading" data-i18n-ar="{{ $toolAr['heading'] }}" data-i18n-en="{{ $toolEn['heading'] }}">{{ $toolCopy['heading'] }}</h2>
<p data-pdf-locale="description" data-i18n-ar="{{ $toolAr['description'] }}" data-i18n-en="{{ $toolEn['description'] }}">{{ $toolCopy['description'] }}</p>
<a style="display:inline-block;background:#087442;color:#fff;padding:12px 20px;border-radius:10px;font-weight:bold" data-web-pdf-link data-pdf-locale="cta" data-i18n-ar="{{ $toolAr['cta'] }}" data-i18n-en="{{ $toolEn['cta'] }}" href="{{ route('web.images-to-pdf',['locale'=>$toolLocale]) }}">{{ $toolCopy['cta'] }}</a>
</div></div></section>
