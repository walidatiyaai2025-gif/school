<x-shell title="School PDF — Families Ads Settings">
<div class="row" style="justify-content:space-between">
  <h1>💰 AdMob — إعلانات آمنة لجميع الأعمار</h1>
  <a href="{{ route('admin.dashboard') }}">العودة للوحة</a>
</div>
<p>Official domain <code>sclpdf.50sols.com</code> · <a href="{{ url('/app-ads.txt') }}">app-ads.txt</a> · <a href="{{ url('/privacy') }}">Privacy</a></p>
@if(session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
<div class="card"><h2>Google AdSense — Website verification / التحقق من الموقع</h2>
<p>Web verification only. No ads are served on the editor, student portal or private pages. AdMob settings remain independent.</p>
<form method="post" action="{{ route('admin.ads.web-verification') }}">@csrf
<label for="web-publisher">AdSense Publisher ID</label><input id="web-publisher" name="publisher" placeholder="ca-pub-0000000000000000" pattern="ca-pub-[0-9]{16}" value="{{ \App\Http\Controllers\WebAdsController::publisher() }}">
<button>Save verification / حفظ التحقق</button></form>
<p><a href="{{ url('/ads.txt') }}">Web ads.txt</a> · <a href="https://support.google.com/adsense/answer/7584263">Google site review</a> · <a href="https://support.google.com/adsense/answer/13554116">Certified CMP</a></p>
<p>Before enabling web ads: obtain site approval, configure certified consent management where required, review child-directed treatment and restrict ads to eligible public content. Do not place ads next to file or download controls.</p>
</div>
<div data-admin-tabs="ads"><div class="card" data-admin-panel="policy" data-tab-ar="سياسة الإعلانات" data-tab-en="Ad policy">
  <h2>Families Advertising Readiness / مراجعة سياسة إعلانات الأطفال</h2>
  <p>الحالة الحالية: <strong>{{ $emergencyStop ? 'EMERGENCY STOP' : ($approval ? 'Approved by Super Admin' : 'Disabled — awaiting approval') }}</strong></p>
  <p class="muted">Only Google AdMob self-certified SDK. For child/teen/unknown: CHILD treatment, no personalized ads, G-rated inventory, no other mediation networks. Game interstitials require a separate, approved, age-safe unit and a dismissible creative. Confirm real Google Play / AdMob controls before enabling. This admin approval is NOT proof of Play certification.</p>
  <form action="{{ route('admin.ads.policy') }}" method="post">@csrf
    <label><input type="radio" name="enable" value="0" checked style="width:auto"> Disable all ads immediately / إيقاف كل الإعلانات</label>
    <label><input type="radio" name="enable" value="1" style="width:auto"> Enable after review / تفعيل بعد المراجعة</label>
    <label><input type="checkbox" name="certified_admob" value="1" style="width:auto"> Verified the installed Google AdMob Android SDK version is Families Self-Certified.</label>
    <label><input type="checkbox" name="child_treatment" value="1" style="width:auto"> Tested child, teen, adult, unknown: age screen, CHILD treatment, G rating and non-personalized ads.</label>
    <label><input type="checkbox" name="ump_configured" value="1" style="width:auto"> Configured Google AdMob Privacy &amp; messaging (UMP) for applicable adult audiences.</label>
    <label><input type="checkbox" name="play_declarations" value="1" style="width:auto"> Reviewed Google Play Families, Ads, Advertising ID, Data Safety and updated public privacy policy.</label>
    <label><input type="checkbox" name="mediation_review" value="1" style="width:auto"> Confirmed no unapproved third-party mediation/custom events can serve ads to children.</label>
    <p><button type="submit">Save reviewed policy / حفظ مراجعة الأمان</button></p>
  </form>
  <p class="muted">Emergency stop: <code>SCHOOLPDF_ADS_EMERGENCY_STOP=true</code> on host; this always forces ads off. All enable actions are protected by Super Admin auth and CSRF.</p>
</div>
<div class="card" id="admob-ssv" data-admin-panel="ssv" data-tab-ar="التحقق من المكافآت" data-tab-en="Reward verification">
  <h2>🔐 AdMob SSV / تأكيد المكافآت من السيرفر</h2>
  <p>SSV Callback URL — انسخ الرابط التالي وضعه في AdMob → Rewarded Ad Unit → Advanced settings → Server-side verification:</p>
  <p dir="ltr"><code id="schoolpdf-ssv-callback">{{ $ssvUrl }}</code></p>
  <p><a href="https://support.google.com/admob/answer/9603226" target="_blank" rel="noopener noreferrer">Google: configure server-side verification</a></p>
  <p>Verified callbacks: <strong>{{ $ssvVerified }}</strong> · Pending attempts: <strong>{{ $ssvPending }}</strong></p>
  <p class="muted">To verify this URL in AdMob: leave optional User ID and Custom data empty, then click Verify URL → Use verified URL → Save. A Google-signed setup probe returns HTTP 200 without granting a reward. A plain browser or unsigned request still returns HTTP 403. Live SDK rewards require ECDSA validation, a server-issued nonce, an approved Rewarded Unit and a unique transaction. Configure SSV for each rewarded unit. Never disable signature checks to test.</p>
</div>
<div class="grid" style="grid-template-columns:1fr 1fr">
<div class="card" data-admin-panel="units" data-tab-ar="الوحدات الإعلانية" data-tab-en="Ad units"><h2>Google AdMob Banner / بانر</h2>
<form method="post" action="{{ route('admin.ads.save') }}">@csrf
<label>الشبكة / Provider</label>
<select name="provider"><option value="admob">Google AdMob (Families certified)</option>
<option value="applovin">AppLovin (storage only — never enabled)</option>
<option value="unity_levelplay">Unity (storage only — never enabled)</option>
<option value="mintegral">Mintegral (storage only — never enabled)</option>
<option value="meta">Meta (storage only — never enabled)</option></select>
<label>المنصة / Platform</label><select name="platform"><option value="android">Android</option><option value="ios">iOS</option></select>
<label>AdMob App ID</label><input name="app_id" autocomplete="off" placeholder="ca-app-pub-...~...">
<label>Banner Unit ID</label><input name="banner_unit_id" autocomplete="off" placeholder="ca-app-pub-.../...">
<label>Game Interstitial Ad Unit ID (different from Banner)</label>
<input name="interstitial_unit_id" autocomplete="off" placeholder="ca-app-pub-.../...">
<label><input type="checkbox" name="enable_interstitial" value="1" style="width:auto">
Enable XO full-screen interstitial after six completed games, at the replay transition</label>
<label><input type="checkbox" name="interstitial_families_confirmed" value="1" style="width:auto">
I reviewed the Interstitial creative/close UX for children (clear dismissal within 5 seconds), Google Play Families compliance, G-rated non-personalized inventory, and AdMob app readiness.</label>
<p class="muted">Banner and Interstitial use separate Google AdMob units. Games remain free if no fill/consent/network. In debug, use Google's test Interstitial ID; do not click real ads during testing. New backend migration is required before enabling this format.</p>
<label>Game Rewarded Ad Unit ID (unique, different from Banner and Interstitial)</label>
<input name="rewarded_unit_id" autocomplete="off" placeholder="ca-app-pub-.../...">
<label><input type="checkbox" name="enable_rewarded" value="1" style="width:auto">
Enable optional rewarded assistance for adult users (child/teen/unknown get free help, no rewarded video).</label>
<label><input type="checkbox" name="rewarded_families_confirmed" value="1" style="width:auto">
I verified rewarded ad opt-in/cancel, actual SDK reward callback, AdMob Families policy and suitable close UX. Ad unit is dedicated and never auto-shown.</label>
<p class="muted">Rewarded ads default OFF until a verified AdMob unit and a Super Admin approval are provided. Rewarded content must comply with Play Families requirements (including ability to close child-targeted ads within five seconds). Child/unknown users receive free assistance without seeing rewarded inventory.</p>
<label>Notes</label><textarea name="notes"></textarea>
<label><input type="checkbox" name="enable" value="1" style="width:auto"> Enable this AdMob banner only after the Families checklist is approved</label>
<p><button>Save AdMob settings</button></p>
</form></div>
<div class="card" data-admin-panel="sellers" data-tab-ar="البائعون" data-tab-en="Authorized sellers"><h2>app-ads.txt — Authorized sellers</h2>
<form method="post" action="{{ route('admin.ads.sellers') }}">@csrf
<textarea rows="12" name="sellers" dir="ltr" spellcheck="false">{{ old('sellers',$txt) }}</textarea>
<p><button>Save app-ads.txt</button></p></form>
<p>Google UMP forms and ad mediation sources are configured separately in AdMob Console.</p>
</div></div>
<div class="card" data-admin-panel="providers" data-tab-ar="الشبكات" data-tab-en="Providers"><h2>Configured Providers / الشبكات المحفوظة</h2>
<table><tr><th>Provider</th><th>Platform</th><th>App ID</th><th>Banner</th><th>Interstitial</th><th>Rewarded</th><th>Status</th></tr>
@forelse($rows as $r)
<tr><td>{{ $r->provider }}</td><td>{{ $r->platform }}</td>
<td>{{ $r->app_id }}</td><td>{{ $r->banner_unit_id }}</td>
<td>{{ $r->interstitial_unit_id ?: '—' }} · {{ $r->interstitial_enabled && $r->enabled && $approval && !$emergencyStop ? 'Enabled' : 'OFF' }}</td>
<td>{{ $r->rewarded_unit_id ?: '—' }} · {{ $r->rewarded_enabled && $r->enabled && $approval && !$emergencyStop ? 'Enabled' : 'OFF' }}</td>
<td>{{ $r->enabled ? ($approval && !$emergencyStop ? 'Active' : 'Safety OFF') : 'Disabled' }}</td></tr>
@empty<tr><td colspan="7">No configured providers yet.</td></tr>@endforelse</table>
</div>
</div></x-shell>
