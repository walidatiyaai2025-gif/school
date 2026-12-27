<?php
namespace App\Http\Controllers\Api;

use App\Models\AdApproval;
use App\Models\AdSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ConfigController {
    public function __invoke() {
        // Only approved/active AdMob placements. Server emergency stop overrides
        // all dashboard settings. Before migration or on DB failure, fail OFF.
        $enabled=AdApproval::isApproved()
            && !config('schoolpdf.ads_emergency_stop');
        $providers=$enabled
            ? AdSetting::where('provider','admob')->where('enabled',true)
                ->whereIn('platform',['android','ios'])
                ->get(['provider','platform','banner_unit_id','interstitial_unit_id','interstitial_enabled','rewarded_unit_id','rewarded_enabled'])
                ->map(fn($row)=>[
                    'provider'=>$row->provider,
                    'platform'=>$row->platform,
                    'banner_unit_id'=>$row->banner_unit_id,
                    'interstitial_enabled'=>(bool)$row->interstitial_enabled && (bool)$row->interstitial_unit_id,
                    'interstitial_unit_id'=>$row->interstitial_enabled ? $row->interstitial_unit_id : null,
                    'rewarded_enabled'=>(bool)$row->rewarded_enabled && (bool)$row->rewarded_unit_id,
                    'rewarded_unit_id'=>$row->rewarded_enabled ? $row->rewarded_unit_id : null,
                ])
            : [];
        // Never infer a mandatory update from the deployed dashboard version.
        // Only an explicitly confirmed official-store release may require one.
        $appUpdates=['android'=>['latest_build'=>0,'min_supported_build'=>0,'force'=>false,'published'=>false,'store_url'=>null],
          'ios'=>['latest_build'=>0,'min_supported_build'=>0,'force'=>false,'published'=>false,'store_url'=>null]];
        if(Schema::hasTable('mobile_update_policies')) {
            foreach(DB::table('mobile_update_policies')->get() as $policy){
                if(!isset($appUpdates[$policy->platform]))continue;
                $published=(bool)$policy->release_published;
                $appUpdates[$policy->platform]=[
                  'latest_build'=>$published?(int)$policy->latest_build:0,
                  'min_supported_build'=>$published?(int)$policy->min_supported_build:0,
                  'force'=>$published && (bool)$policy->force_update,
                  'published'=>$published,
                  'store_url'=>$published?$policy->store_url:null,
                ];
            }
        }
        return response()->json([
            'app'=>'School PDF','version'=>'1.1.5',
            'privacy_url'=>'https://sclpdf.50sols.com/privacy',
            'support_url'=>'https://sclpdf.50sols.com/support',
            'app_updates'=>$appUpdates,
            'ads'=>[
                'enabled'=>$enabled && count($providers)>0,
                'families_safe'=>true,
                'max_content_rating'=>'G',
                // Only Meta Audience Network bidding through AdMob is approved.
                // No placement IDs or tokens are ever sent to the client.
                'third_party_mediation'=>(bool)config('schoolpdf.meta_mediation_enabled'),
                'mediation_partners'=>config('schoolpdf.meta_mediation_enabled')
                    ? ['meta_audience_network'] : [],
                'providers'=>$providers,
            ],
        ])->header('Cache-Control','private, no-store');
    }
}
