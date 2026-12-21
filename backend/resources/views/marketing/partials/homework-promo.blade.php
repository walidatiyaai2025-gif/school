@php
    $currentLocale = $homeworkLocale ?? 'ar';
    $copy = config('marketing_homework.'.$currentLocale) ?? config('marketing_homework.en');
    $ar = config('marketing_homework.ar');
    $en = config('marketing_homework.en');
    // The educator portal currently offers Arabic/English, even when the public landing uses other locales.
    $portalLanguage = $currentLocale === 'ar' ? 'ar' : 'en';
    $signupUrl = route('homework.teacher.signup').'?lang='.$portalLanguage;
    $loginUrl = route('homework.teacher.login').'?lang='.$portalLanguage;
@endphp
<section class="hw-promo" id="homework" aria-labelledby="hw-promo-title" dir="auto">
 <div class="wrap hw-promo-layout">
  <div class="hw-promo-copy">
   <div class="hw-promo-kicker"><span class="hw-promo-kicker-icon" aria-hidden="true">✦</span> <span data-homework-locale="badge" {!! 'data-i18n-ar="'.e($ar['badge']).'" data-i18n-en="'.e($en['badge']).'"' !!}>{{ $copy['badge'] }}</span></div>
   <h2 id="hw-promo-title"><span data-homework-locale="title" {!! 'data-i18n-ar="'.e($ar['title']).'" data-i18n-en="'.e($en['title']).'"' !!}>{{ $copy['title'] }}</span></h2>
   <p class="hw-promo-lead"><span data-homework-locale="lead" {!! 'data-i18n-ar="'.e($ar['lead']).'" data-i18n-en="'.e($en['lead']).'"' !!}>{{ $copy['lead'] }}</span></p>
   <ol class="hw-promo-steps">
    @foreach([1,2,3] as $number)
    <li><span class="hw-promo-count">{{ $number }}</span><div><strong><span data-homework-locale="step{{ $number }}" {!! 'data-i18n-ar="'.e($ar['step'.$number]).'" data-i18n-en="'.e($en['step'.$number]).'"' !!}>{{ $copy['step'.$number] }}</span></strong><p><span data-homework-locale="detail{{ $number }}" {!! 'data-i18n-ar="'.e($ar['detail'.$number]).'" data-i18n-en="'.e($en['detail'.$number]).'"' !!}>{{ $copy['detail'.$number] }}</span></p></div></li>
    @endforeach
   </ol>
   <div class="hw-promo-types"><strong><span data-homework-locale="types" {!! 'data-i18n-ar="'.e($ar['types']).'" data-i18n-en="'.e($en['types']).'"' !!}>{{ $copy['types'] }}</span></strong><div class="hw-promo-chips">
     @foreach(['mcq','tf','matching','ordering'] as $type)
     <span class="hw-promo-chip"><span data-homework-locale="{{ $type }}" {!! 'data-i18n-ar="'.e($ar[$type]).'" data-i18n-en="'.e($en[$type]).'"' !!}>{{ $copy[$type] }}</span></span>
     @endforeach
   </div></div>
   <div class="hw-promo-actions">
     <a class="hw-promo-button" href="{{ $signupUrl }}" data-homework-auth="signup"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 8 9-5 9 5-9 5-9-5Z"/><path d="M7 11v5c3 2.5 7 2.5 10 0v-5M21 8v7"/></svg><span><span data-homework-locale="primary" {!! 'data-i18n-ar="'.e($ar['primary']).'" data-i18n-en="'.e($en['primary']).'"' !!}>{{ $copy['primary'] }}</span></span></a>
     <a class="hw-promo-signin" href="{{ $loginUrl }}" data-homework-auth="login"><span data-homework-locale="secondary" {!! 'data-i18n-ar="'.e($ar['secondary']).'" data-i18n-en="'.e($en['secondary']).'"' !!}>{{ $copy['secondary'] }}</span> <span aria-hidden="true">↗</span></a>
   </div>
   <p class="hw-promo-note"><span data-homework-locale="note" {!! 'data-i18n-ar="'.e($ar['note']).'" data-i18n-en="'.e($en['note']).'"' !!}>{{ $copy['note'] }}</span></p>
  </div>
  <div class="hw-promo-visual" aria-label="{{ $copy['preview'] }}">
   <div class="hw-promo-visual-head"><div><span class="hw-promo-status"></span> School PDF <small><span data-homework-locale="studio" {!! 'data-i18n-ar="'.e($ar['studio']).'" data-i18n-en="'.e($en['studio']).'"' !!}>{{ $copy['studio'] }}</span></small></div><span class="hw-promo-header-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 8 9-5 9 5-9 5-9-5Z"/><path d="M7 11v5c3 2.5 7 2.5 10 0v-5M21 8v7"/></svg></span></div>
   <div class="hw-promo-flow">
    <div class="hw-promo-mini-card"><span class="hw-promo-mini-icon excel" aria-hidden="true">X</span><div><b>SchoolPDF-QuestionBank-Template.xlsx</b><small>Questions · Examples · Instructions</small></div><span class="hw-promo-check" aria-hidden="true">✓</span></div>
    <div class="hw-promo-flow-arrow" aria-hidden="true">↓</div>
    <div class="hw-promo-mini-card"><span class="hw-promo-mini-icon ai" aria-hidden="true">✧</span><div><b>ChatGPT / AI</b><small><span data-homework-locale="step2" {!! 'data-i18n-ar="'.e($ar['step2']).'" data-i18n-en="'.e($en['step2']).'"' !!}>{{ $copy['step2'] }}</span></small></div><span class="hw-promo-check" aria-hidden="true">✓</span></div>
    <div class="hw-promo-flow-arrow" aria-hidden="true">↓</div>
    <div class="hw-promo-mini-card"><span class="hw-promo-mini-icon bank" aria-hidden="true">▦</span><div><b><span data-homework-locale="bank" {!! 'data-i18n-ar="'.e($ar['bank']).'" data-i18n-en="'.e($en['bank']).'"' !!}>{{ $copy['bank'] }}</span></b><small><span data-homework-locale="types" {!! 'data-i18n-ar="'.e($ar['types']).'" data-i18n-en="'.e($en['types']).'"' !!}>{{ $copy['types'] }}</span></small></div><span class="hw-promo-check" aria-hidden="true">✓</span></div>
    <div class="hw-promo-flow-arrow" aria-hidden="true">↓</div>
    <div class="hw-promo-mini-card hw-promo-mini-last"><span class="hw-promo-mini-icon send" aria-hidden="true">➤</span><div><b><span data-homework-locale="activity" {!! 'data-i18n-ar="'.e($ar['activity']).'" data-i18n-en="'.e($en['activity']).'"' !!}>{{ $copy['activity'] }}</span></b><small><span data-homework-locale="student" {!! 'data-i18n-ar="'.e($ar['student']).'" data-i18n-en="'.e($en['student']).'"' !!}>{{ $copy['student'] }}</span></small></div><span class="hw-promo-check" aria-hidden="true">✓</span></div>
   </div>
   <div class="hw-promo-visual-foot"><span class="hw-promo-pulse"></span><span data-homework-locale="preview" {!! 'data-i18n-ar="'.e($ar['preview']).'" data-i18n-en="'.e($en['preview']).'"' !!}>{{ $copy['preview'] }}</span></div>
  </div>
 </div>
</section>
