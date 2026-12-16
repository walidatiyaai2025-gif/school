<?php

namespace App\Http\Controllers\Admin;

use App\Services\PublicPracticeReports;
use Illuminate\Http\Request;

final class PublicPracticeReportController
{
    public function index(Request $request,PublicPracticeReports $reports)
    {
        $filters=$reports->filters($request);
        $summary=$reports->summary($filters);
        $rows=$reports->grouped($filters)->simplePaginate(\App\Support\AdminGrid::size($request))->withQueryString();
        $options=$reports->options($filters);
        $labels=$reports->labels();
        return response()->view('admin.public-practice-reports',compact('filters','summary','rows','options','labels','reports'))
            ->header('Cache-Control','private, no-store');
    }

    public function export(Request $request,PublicPracticeReports $reports)
    {
        $filters=$reports->filters($request);
        return response()->streamDownload(function()use($filters,$reports){
            $out=fopen('php://output','w');
            fwrite($out,"\xEF\xBB\xBF");
            $write=function(array $row)use($out){
                fputcsv($out,array_map(fn($v)=>is_string($v)&&preg_match('/^[\s\p{Cf}]*[=+@-]/u',$v)?"'".$v:$v,$row),',','"','');
            };
            $write(['Report filters']);
            foreach($filters as $key=>$value)if($key!=='email')$write([$key,$value]);
            if(isset($filters['email']))$write(['Email filter','Applied']);
            $write(['Summary']);
            foreach($reports->summary($filters) as $key=>$value)$write([$key,$value]);
            $write(['Group','Label','Students','Completed attempts','Answered items','Items to review','Earned','Possible','Weighted percent']);
            foreach($reports->grouped($filters)->cursor() as $r){
                $write([$filters['group'],$reports->rowLabel($r,$filters['group']),$r->students,$r->attempts,$r->answers,$r->review,$r->earned,$r->possible,PublicPracticeReports::percent($r->earned,$r->possible)]);
            }
            fclose($out);
        },'SchoolPDF-Public-Practice-Report.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
}
