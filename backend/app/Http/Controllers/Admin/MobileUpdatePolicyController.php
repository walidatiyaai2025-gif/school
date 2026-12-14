<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MobileUpdatePolicyController
{
    public function index()
    {
        $policies=DB::table('mobile_update_policies')->get()->keyBy('platform');
        return view('admin.mobile-updates', compact('policies'));
    }

    public function save(Request $request)
    {
        $data=$request->validate([
            'platform'=>'required|in:android,ios',
            'latest_build'=>'required|integer|min:0|max:2000000000',
            'min_supported_build'=>'required|integer|min:0|max:2000000000',
            'release_published'=>'nullable|boolean',
            'force_update'=>'nullable|boolean',
            'store_url'=>'nullable|url|max:512',
        ]);
        $platform=$data['platform'];
        $latest=(int)$data['latest_build'];
        $minimum=(int)$data['min_supported_build'];
        $published=$request->boolean('release_published');
        $force=$request->boolean('force_update');
        $url=trim((string)($data['store_url']??''));
        if($minimum>$latest) {
            throw ValidationException::withMessages(['min_supported_build'=>
                'Minimum supported build cannot exceed latest published build.']);
        }
        if($force && (!$published || !$minimum || !$latest || !$url)) {
            throw ValidationException::withMessages(['force_update'=>
                'Confirm the update is published, supply a trusted store link, and configure minimum/latest builds before enabling Force Update.']);
        }
        if($url!=='') {
            $parts=parse_url($url);
            $host=strtolower((string)($parts['host']??''));
            $path=(string)($parts['path']??'');
            $valid=$parts!==false && ($parts['scheme']??'')==='https'
                && empty($parts['user']) && empty($parts['pass'])
                && ($parts['port']??443)===443;
            if($platform==='android') {
                parse_str((string)($parts['query']??''),$params);
                $valid=$valid && $host==='play.google.com'
                    && $path==='/store/apps/details'
                    && ($params['id']??'')==='com.fiftysols.schoolpdf';
            } else {
                $valid=$valid && ($host==='apps.apple.com') && str_contains($path,'/app/');
            }
            if(!$valid) {
                throw ValidationException::withMessages(['store_url'=>
                    'Use the official Google Play link for com.fiftysols.schoolpdf or the official Apple App Store listing URL.']);
            }
        }
        DB::table('mobile_update_policies')->updateOrInsert(
            ['platform'=>$platform],
            [
                'latest_build'=>$latest,
                'min_supported_build'=>$minimum,
                'release_published'=>$published,
                'force_update'=>$force,
                'store_url'=>$url?:null,
                'updated_by'=>auth()->id(),
                'updated_at'=>now(),
                // updateOrInsert sets created_at only for initial insert via conditional?
            ]
        );
        return back()->with('ok','Mobile update policy saved. Force Update activates only when the listed build is published in the store.');
    }
}
