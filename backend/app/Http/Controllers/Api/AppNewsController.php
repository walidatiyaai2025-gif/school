<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Admin\AppNewsController as AdminNews;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AppNewsController
{
    public function __invoke(Request $request)
    {
        $locale=$request->query('locale','en');
        if(!is_string($locale) || !in_array($locale,AdminNews::LOCALES,true)) $locale='en';
        $settings=DB::table('app_news_settings')->where('id',1)->first();
        if(!$settings || !$settings->enabled) return response()->json(['enabled'=>false,'speed'=>45,'items'=>[]]);
        $now=now();
        $items=DB::table('app_news')->where('enabled',true)
            ->where(fn($q)=>$q->whereNull('starts_at')->orWhere('starts_at','<=',$now))
            ->where(fn($q)=>$q->whereNull('ends_at')->orWhere('ends_at','>',$now))
            ->orderBy('sort_order')->orderBy('id')->limit(100)->get()
            ->map(function($item) use($locale) {
                $translations=json_decode($item->translations,true);
                return ['id'=>$item->id,'text'=>$translations[$locale]??$translations['en']??'',
                    'destination'=>in_array($item->destination,AdminNews::DESTINATIONS,true)?$item->destination:'text'];
            })->filter(fn($item)=>$item['text']!=='')->values();
        return response()->json(['enabled'=>true,'speed'=>(int)$settings->speed,'items'=>$items])
            ->header('Cache-Control','public, max-age=60');
    }
}
