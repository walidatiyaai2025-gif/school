<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

final class WebAdsController
{
    private const KEY='web-adsense-publisher.txt';
    public static function publisher(): ?string
    {
        try {
            $id=trim(Storage::disk('local')->get(self::KEY)??'');
            return preg_match('/^ca-pub-[0-9]{16}$/D',$id)?$id:null;
        } catch (\Throwable) { return null; }
    }
    public function save(Request $request)
    {
        $data=$request->validate(['publisher'=>'nullable|regex:/^ca-pub-[0-9]{16}$/D']);
        abort_unless(Storage::disk('local')->put(self::KEY,$data['publisher']??''),503);
        return back()->with('ok','Web AdSense verification saved. No web ad requests enabled.');
    }
    public function sellers()
    {
        $id=self::publisher();
        return response($id?'google.com, '.substr($id,3).', DIRECT, f08c47fec0942fa0'."\n":"# Web AdSense publisher not configured.\n",200,['Content-Type'=>'text/plain; charset=UTF-8','Cache-Control'=>'no-cache']);
    }
}
