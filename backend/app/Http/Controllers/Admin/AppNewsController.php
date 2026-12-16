<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class AppNewsController
{
    public const LOCALES = ['ar','en','id','hi','pt-BR','es-419','vi','bn','tr','ur','th','fr','de','fil'];
    public const DESTINATIONS = ['text','device_pdf','teacher_signup','games'];

    public function index(Request $request)
    {
        $items=DB::table('app_news')->orderBy('sort_order')->orderBy('id')->paginate(\App\Support\AdminGrid::size($request))->withQueryString();
        $settings=DB::table('app_news_settings')->where('id',1)->first();
        return view('admin.app-news', compact('items','settings'));
    }

    public function settings(Request $request)
    {
        $data=$request->validate(['enabled'=>'required|boolean','speed'=>'required|integer|min:15|max:100']);
        DB::table('app_news_settings')->where('id',1)->update($data);
        return back()->with('ok','News settings saved.');
    }

    public function save(Request $request, ?int $news=null)
    {
        $rules=[
            'translations'=>['required','array:'.implode(',', self::LOCALES)],
            'destination'=>['required',Rule::in(self::DESTINATIONS)],
            'sort_order'=>'required|integer|min:0|max:100000',
            'enabled'=>'required|boolean',
            'starts_at'=>'nullable|date',
            'ends_at'=>'nullable|date|after:starts_at',
        ];
        foreach(self::LOCALES as $locale) $rules['translations.'.$locale]='required|string|max:500';
        // Allow end-only scheduling; both boundaries are optional.
        if (!$request->filled('starts_at')) $rules['ends_at']='nullable|date';
        $data=$request->validate($rules);
        $data['translations']=json_encode($data['translations'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $data['updated_at']=now();
        if($news===null) {
            $data['created_at']=now();
            DB::table('app_news')->insert($data);
        } else {
            abort_unless(DB::table('app_news')->where('id',$news)->exists(),404);
            DB::table('app_news')->where('id',$news)->update($data);
        }
        return back()->with('ok','News saved.');
    }

    public function destroy(int $news)
    {
        abort_unless(DB::table('app_news')->where('id',$news)->delete(),404);
        return back()->with('ok','News deleted.');
    }
}
