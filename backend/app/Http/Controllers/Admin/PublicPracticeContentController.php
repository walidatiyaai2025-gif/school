<?php
namespace App\Http\Controllers\Admin;

use App\Services\PublicPracticeTopics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PublicPracticeContentController
{
    public function index(Request $request)
    {
        $fields=PublicPracticeTopics::FIELDS;
        $filters=$request->validate(array_fill_keys($fields,'nullable|string|max:120')+['type'=>'nullable|in:mcq,true_false,matching,ordering','published'=>'nullable|in:0,1','group'=>'nullable|in:country,certificate,grade,term,subject,topic,type']);
        $group=$filters['group']??'subject';
        $topics=DB::table('public_practice_topics as t');
        foreach($fields as $field) if(isset($filters[$field])) $topics->where('t.'.$field,$filters[$field]);
        $query=(clone $topics)->join('public_practice_questions as q','q.topic_id','=','t.id');
        if(isset($filters['type'])) $query->where('q.type',$filters['type']);
        if(isset($filters['published'])) $query->where('q.published',(int)$filters['published']);
        $summary=(clone $query)->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN q.published = 1 AND t.published = 1 THEN 1 ELSE 0 END),0) as live, COUNT(DISTINCT t.id) as topics')->first();
        $column=$group==='type'?'q.type':'t.'.$group;
        $rows=(clone $query)->select($column.' as label')->selectRaw('COUNT(*) as total, SUM(CASE WHEN q.published = 1 AND t.published = 1 THEN 1 ELSE 0 END) as live')->groupBy($column)->orderByDesc('total')->orderBy('label')->paginate(20)->withQueryString();
        $options=[];
        foreach($fields as $field) {
            $choices=DB::table('public_practice_topics');
            foreach($fields as $other) if($other!==$field && isset($filters[$other])) $choices->where($other,$filters[$other]);
            $options[$field]=$choices->distinct()->orderBy($field)->pluck($field);
        }
        return response()->view('admin.public-practice-content',compact('filters','group','summary','rows','options'))->header('Cache-Control','private, no-store');
    }
}
