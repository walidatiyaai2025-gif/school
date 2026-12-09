<?php

namespace Tests\Feature;

use App\Models\AdApproval;
use App\Models\AdSetting;
use App\Models\RewardedAdAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RewardedSsvTest extends TestCase {
    use RefreshDatabase;

    private const UNIT = 'ca-app-pub-3218037275900725/9876543210';

    private function approve(): void {
        AdApproval::updateOrCreate(['id'=>1],['approved'=>true]);
        AdSetting::create([
            'provider'=>'admob',
            'platform'=>'android',
            'app_id'=>'ca-app-pub-3218037275900725~8048418854',
            'banner_unit_id'=>'ca-app-pub-3218037275900725/8379591348',
            'rewarded_unit_id'=>self::UNIT,
            'rewarded_enabled'=>true,
            'enabled'=>true,
        ]);
    }

    private function signingKey(): \OpenSSLAsymmetricKey {
        $key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,
            'curve_name'=>'prime256v1']);
        $this->assertNotFalse($key);
        $details=openssl_pkey_get_details($key);
        Cache::forget('schoolpdf:admob:ssv:keys:v1');
        Http::preventStrayRequests();
        Http::fake([
            'https://www.gstatic.com/admob/reward/verifier-keys.json'=>Http::response([
                'keys'=>[['keyId'=>12345678,'pem'=>$details['key']]],
            ],200),
        ]);
        return $key;
    }

    private function callbackUrl(?string $token, \OpenSSLAsymmetricKey $private,
            ?string $transaction=null, ?string $unit=null): string {
        $claims=[
            'ad_network'=>'5450213213286189855',
            'ad_unit'=>$unit ?? '9876543210',
            'reward_amount'=>'1',
            'reward_item'=>'hint',
            'timestamp'=>(string)(now()->getTimestamp()*1000),
            'transaction_id'=>$transaction ?? bin2hex(random_bytes(16)),
        ];
        if ($token !== null) $claims['custom_data']=$token;
        ksort($claims);
        $message=http_build_query($claims,'','&',PHP_QUERY_RFC3986);
        $signature='';
        $this->assertTrue(openssl_sign($message,$signature,$private,OPENSSL_ALGO_SHA256));
        $encoded=rtrim(strtr(base64_encode($signature),'+/','-_'),'=');
        return '/api/v1/ads/rewarded/ssv?'.$message.'&signature='.$encoded.'&key_id=12345678';
    }

    public function test_admob_console_probe_without_optional_custom_data_is_signed_and_acknowledged(): void {
        // AdMob Verify URL sends a signed callback without custom_data when
        // optional fields in its dialog are blank. It must receive HTTP 200
        // without any ad attempt or reward being created.
        $private=$this->signingKey();
        $this->getJson($this->callbackUrl(null,$private))
            ->assertOk()->assertJsonPath('ok',true)
            ->assertJsonPath('rewarded',false);
        $this->assertDatabaseCount('rewarded_ad_attempts',0);

        // Console verification probes are not game reward transactions:
        // their signed transaction identifiers need not match our live
        // reward accounting format.
        $this->getJson($this->callbackUrl(null,$private,'admob_console_probe'))
            ->assertOk()->assertJsonPath('rewarded',false);
        $this->assertDatabaseCount('rewarded_ad_attempts',0);
    }

    public function test_signed_console_probe_with_placeholder_custom_data_cannot_grant_a_reward(): void {
        // Console's optional custom_data is user entered, NOT our 64-hex
        // server-issued nonce. Accept the verified callback without credit.
        $this->approve();
        $private=$this->signingKey();
        $this->getJson($this->callbackUrl('ADMOB_SSV_SETUP_TEST',$private))
            ->assertOk()->assertJsonPath('rewarded',false);
        $this->assertDatabaseCount('rewarded_ad_attempts',0);
    }

    public function test_unsigned_console_probe_is_rejected_without_reward(): void {
        $this->getJson('/api/v1/ads/rewarded/ssv?ad_unit=123&custom_data=setup')
            ->assertStatus(403);
        $this->assertDatabaseCount('rewarded_ad_attempts',0);
    }

    public function test_unsigned_callback_is_rejected_and_not_persisted(): void {
        $this->approve();
        $this->getJson('/api/v1/ads/rewarded/ssv?transaction_id=fake')
            ->assertStatus(403);
        $this->assertDatabaseCount('rewarded_ad_attempts',0);
    }

    public function test_approved_attempt_requires_google_signature_and_is_idempotent(): void {
        $this->approve();
        $issued=$this->postJson('/api/v1/ads/rewarded/attempt',[
            'platform'=>'android','game'=>'math',
        ])->assertOk()->json('custom_data');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/',$issued);
        $this->getJson('/api/v1/ads/rewarded/status/'.$issued)
            ->assertJsonPath('verified',false);

        $private=$this->signingKey();
        $url=$this->callbackUrl($issued,$private, str_repeat('a',32));
        $this->getJson($url)->assertOk()->assertJsonPath('ok',true);
        $this->getJson($url)->assertOk()->assertJsonPath('ok',true);
        $this->assertDatabaseCount('rewarded_ad_attempts',1);
        $this->assertNotNull(RewardedAdAttempt::first()->verified_at);
        $this->getJson('/api/v1/ads/rewarded/status/'.$issued)
            ->assertJsonPath('verified',true);

        $other=$this->postJson('/api/v1/ads/rewarded/attempt',[
            'platform'=>'android','game'=>'xo',
        ])->assertOk()->json('custom_data');
        // Google transaction IDs are unique even across separate attempts.
        $this->getJson($this->callbackUrl($other,$private,str_repeat('a',32)))
            ->assertStatus(403);
        $this->assertNull(RewardedAdAttempt::where('game','xo')->first()->verified_at);
    }

    public function test_invalid_signature_wrong_unit_and_unknown_nonce_fail_closed(): void {
        $this->approve();
        $token=$this->postJson('/api/v1/ads/rewarded/attempt',[
            'platform'=>'android','game'=>'sudoku',
        ])->assertOk()->json('custom_data');
        $private=$this->signingKey();
        $valid=$this->callbackUrl($token,$private);
        $this->getJson($valid.'&extra=unsigned')->assertStatus(403);
        $this->getJson($this->callbackUrl(str_repeat('1',64),$private))
            ->assertStatus(403);
        $this->getJson($this->callbackUrl($token,$private,null,'1234567890'))
            ->assertStatus(403);
        $this->assertNull(RewardedAdAttempt::first()->verified_at);
    }

    public function test_revocation_and_no_fill_do_not_create_verified_rewards(): void {
        $this->postJson('/api/v1/ads/rewarded/attempt',[
            'platform'=>'android','game'=>'xo',
        ])->assertStatus(403);
        $this->approve();
        $token=$this->postJson('/api/v1/ads/rewarded/attempt',[
            'platform'=>'android','game'=>'xo',
        ])->assertOk()->json('custom_data');
        $private=$this->signingKey();
        config()->set('schoolpdf.ads_emergency_stop',true);
        $this->getJson($this->callbackUrl($token,$private))->assertStatus(403);
        $this->getJson('/api/v1/ads/rewarded/status/'.$token)
            ->assertJsonPath('verified',false);
    }
}
