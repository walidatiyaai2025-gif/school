<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;

final class WebAdsController
{
    public static function publisher(): ?string
    {
        // The existing fixed-root cPanel bridge serves this public file directly.
        $path=public_path('ads.txt');
        if (!is_file($path)||!is_readable($path)) return null;
        $body=file_get_contents($path);
        if(!is_string($body)) return null;
        return preg_match('/^google\.com, pub-([0-9]{16}), DIRECT, f08c47fec0942fa0$/m',$body,$match)?'ca-pub-'.$match[1]:null;
    }
    public function index()
    {
        return view('admin.adsense',['publisher'=>self::publisher()]);
    }

    public function save(Request $request)
    {
        $data=$request->validate(['publisher'=>'nullable|string|max:24|regex:/^(?:ca-)?pub-[0-9]{16}$/D']);
        $id=$data['publisher']??null;
        if($id && str_starts_with($id,'pub-')) $id='ca-'.$id;
        $body=$id?'google.com, '.substr($id,3).', DIRECT, f08c47fec0942fa0'."\n":"# Web AdSense publisher not configured.\n";
        $target=public_path('ads.txt');
        $tmp=tempnam(dirname($target),'.ads-');
        abort_unless($tmp!==false,503);
        try {
            abort_unless(file_put_contents($tmp,$body,LOCK_EX)===strlen($body),503);
            abort_unless(chmod($tmp,0644)&&rename($tmp,$target),503);
        } finally { if(is_file($tmp)) unlink($tmp); }
        return redirect()->route('admin.adsense')->with('ok','AdSense verification saved. No web ad requests enabled.');
    }
    public function sellers()
    {
        $id=self::publisher();
        return response($id?'google.com, '.substr($id,3).', DIRECT, f08c47fec0942fa0'."\n":"# Web AdSense publisher not configured.\n",200,['Content-Type'=>'text/plain; charset=UTF-8','Cache-Control'=>'no-cache']);
    }
}
