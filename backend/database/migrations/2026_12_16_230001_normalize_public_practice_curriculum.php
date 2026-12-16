<?php

use App\Services\PublicPracticeTopics;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::transaction(function(){
            $rows=DB::table('public_practice_topics')->orderBy('id')->lockForUpdate()->get();
            $seen=[];$changes=[];
            foreach($rows as $row){
                $before=array_intersect_key((array)$row,array_flip(PublicPracticeTopics::FIELDS));
                $after=PublicPracticeTopics::normalize($before);
                $hash=PublicPracticeTopics::hash($after);
                if(isset($seen[$hash])){
                    throw new \RuntimeException('Equivalent practice topic paths need administrator review before normalization.');
                }
                $seen[$hash]=$row->id;
                if($before!==$after||$row->path_hash!==$hash)$changes[]=[$row->id,$after,$hash];
            }
            // Preflight existing unique hashes before writing; never delete or merge topic IDs.
            foreach($changes as [$id,$after,$hash]){
                if(DB::table('public_practice_topics')->where('path_hash',$hash)->where('id','!=',$id)->exists())
                    throw new \RuntimeException('Practice topic hash conflict; no data changed.');
            }
            foreach($changes as [$id,$after,$hash])
                DB::table('public_practice_topics')->where('id',$id)->update($after+['path_hash'=>$hash,'updated_at'=>now()]);
            // Repair the affected Kuwait Grade 7 catalog only. Existing draft questions stay drafts.
            DB::table('public_practice_topics')->where('country','Kuwait')->where('grade','Grade 7')
                ->whereIn('certificate',['IGCSE','وزارة التربية'])->whereIn('subject',['لغة عربية','Science'])
                ->whereIn('term',['Term 1','Term 1 - Part 1','Term 1 - Part 2'])->where('published',false)
                ->whereExists(fn($q)=>$q->selectRaw('1')->from('public_practice_questions as q')
                    ->whereColumn('q.topic_id','public_practice_topics.id')->where('q.published',true))
                ->update(['published'=>true,'updated_at'=>now()]);
        },3);
    }

    public function down(): void
    {
        // Canonical labels are intentionally retained: reversing aliases is ambiguous.
    }
};
