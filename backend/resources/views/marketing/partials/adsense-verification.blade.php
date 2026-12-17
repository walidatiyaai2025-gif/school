@if(!request()->is('admin/*') && ($webPublisher=\App\Http\Controllers\WebAdsController::publisher()))
<meta name="google-adsense-account" content="{{ $webPublisher }}">
@endif
