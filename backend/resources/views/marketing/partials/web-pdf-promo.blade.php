@php($toolAr=($toolLocale??'ar')==='ar')
<section class="section"><div class="wrap"><div style="background:#eaf5ff;border:1px solid #c9dff9;border-radius:22px;padding:24px;line-height:1.7">
<h2 style="margin:0 0 8px">{{ $toolAr?'جديد: تحويل الصور إلى PDF من المتصفح':'New: convert images to PDF in your browser' }}</h2>
<p>{{ $toolAr?'رتّب حتى 20 صفحة مجاناً، دوّر الصور وقصها وعدّل السطوع والتباين. بدون تسجيل أو رفع الصور إلى الخادم.':'Arrange up to 20 pages for free, rotate, crop and adjust brightness and contrast. No registration or image upload.' }}</p>
<a style="display:inline-block;background:#087442;color:#fff;padding:12px 20px;border-radius:10px;font-weight:bold" href="{{ route('web.images-to-pdf',['locale'=>$toolAr?'ar':'en']) }}">{{ $toolAr?'ابدأ التحويل المجاني':'Open free PDF converter' }}</a>
</div></div></section>
