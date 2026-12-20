<?php

namespace App\Http\Controllers\Admin;

use App\Services\HomeworkQuestionSpreadsheet;
use App\Services\PublicPracticeTopics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class PublicPracticeImportController
{
    private const KEY='public_practice_import';
    private function path(int $owner,string $token): string { return 'public-practice-imports/'.$owner.'/'.$token.'.enc'; }
    private function clear(Request $r): void
    {
        $state=$r->session()->pull(self::KEY);
        if(is_array($state)&&($state['owner']??null)===(int)auth()->id()&&preg_match('/^[a-f0-9]{32}$/D',$state['token']??''))
            Storage::disk('local')->delete($this->path($state['owner'],$state['token']));
    }
    private function staged(Request $r): ?array
    {
        $state=$r->session()->get(self::KEY);
        if(!is_array($state)||($state['owner']??null)!==(int)auth()->id()||
            !preg_match('/^[a-f0-9]{32}$/D',$state['token']??'')||time()-($state['time']??0)>1800)return null;
        try{return json_decode(Crypt::decryptString(Storage::disk('local')->get($this->path($state['owner'],$state['token']))),true,512,JSON_THROW_ON_ERROR);}
        catch(\Throwable){return null;}
    }
    public function template(HomeworkQuestionSpreadsheet $sheet)
    {
        return response()->download($sheet->templateFile(true, 'practice'),'SchoolPDF-Universal-QuestionBank-V2.xlsx',[
            'Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','Cache-Control'=>'private, no-store'
        ])->deleteFileAfterSend(true);
    }
    private function duplicates(array $records): array
    {
        $errors=[];
        foreach($records as $row){
            if(empty($row['academic']))$errors[]=['row'=>$row['row'],'message'=>'Use the universal template and fill all six curriculum columns.'];
        }
        foreach(\App\Services\QuestionBankDuplicates::rows($records) as $row)$errors[]=['row'=>$row,'message'=>'Already present in the public question bank / السؤال موجود مسبقًا في بنك الأسئلة.'];
        return $errors;
    }
    public function preview(Request $r,HomeworkQuestionSpreadsheet $sheet)
    {
        $data=$sheet->parse($r->validate(['file'=>'required|file|max:3072'])['file'], 'practice');
        $data['errors']=array_merge($data['errors'],$this->duplicates($data['records']));
        $this->clear($r);$owner=(int)auth()->id();$token=bin2hex(random_bytes(16));
        abort_unless(Storage::disk('local')->put($this->path($owner,$token),Crypt::encryptString(json_encode($data,JSON_THROW_ON_ERROR))),503);
        $r->session()->put(self::KEY,['owner'=>$owner,'token'=>$token,'time'=>time()]);
        return redirect()->route('admin.practice.import.review');
    }
    public function review(Request $r)
    {
        $preview=$this->staged($r);
        if(!$preview)return redirect()->route('admin.practice.index')->withErrors(['file'=>'Preview expired.']);
        return response()->view('admin.public-practice-import',compact('preview'))->header('Cache-Control','private, no-store');
    }
    public function confirm(Request $r)
    {
        $preview=$this->staged($r);
        if(!$preview||!empty($preview['errors'])||empty($preview['records']))throw ValidationException::withMessages(['file'=>'Fix all import errors and preview again.']);
        DB::transaction(function()use($preview){
            // Serialize public imports across administrators, then revalidate duplicates.
            \App\Services\QuestionBankDuplicates::lock();
            if($this->duplicates($preview['records']))throw ValidationException::withMessages(['file'=>'Duplicate or invalid rows. Preview again.']);
            foreach($preview['records'] as $q){
                $topic=PublicPracticeTopics::resolve($q['academic']);
                DB::table('public_practice_questions')->insert([
                    'topic_id'=>$topic,'category'=>$q['category'],'tags'=>json_encode($q['tags'],JSON_UNESCAPED_UNICODE),
                    'type'=>$q['type'],'body'=>$q['body'],'points'=>$q['points'],'options'=>json_encode($q['options'],JSON_UNESCAPED_UNICODE),
                    'answer_key'=>$q['answer_key']===null?null:json_encode($q['answer_key']),'correct_index'=>$q['correct_index'],
                    'published'=>false,'created_at'=>now(),'updated_at'=>now()
                ]);
            }
        },3);
        $this->clear($r);
        return redirect()->route('admin.practice.index')->with('ok',count($preview['records']).' questions imported as drafts.');
    }
}
