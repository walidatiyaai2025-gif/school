<?php
namespace App\Http\Controllers\Api;

use App\Models\AdApproval;
use App\Models\AdSetting;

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
        return response()->json([
            'app'=>'School PDF','version'=>'1.1.7',
            'updates'=>[
                'min_android_build'=>max(0,(int)config('schoolpdf.min_android_build',0)),
                'play_store_url'=>'https://play.google.com/store/apps/details?id=com.fiftysols.schoolpdf',
            ],
            'privacy_url'=>'https://sclpdf.50sols.com/privacy',
            'support_url'=>'https://sclpdf.50sols.com/support',
            'ads'=>[
                'enabled'=>$enabled && count($providers)>0,
                'families_safe'=>true,
                'max_content_rating'=>'G',
                'third_party_mediation'=>false,
                'providers'=>$providers,
            ],
        ])->header('Cache-Control','private, no-store');
    }
}
