<?php

namespace App\Http\Controllers\Homework;

use App\Services\HomeworkSessions;
use App\Services\HomeworkStudentAccessLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudentAccessController {
    public function issue(Request $request,int $group,int $student,HomeworkStudentAccessLinks $links){
        $teacher=(int)Auth::id();
        $owned=DB::table('homework_students as s')->join('homework_groups as g','g.id','=','s.group_id')
            ->where('g.teacher_id',$teacher)->where('g.id',$group)->where('s.id',$student)
            ->select('s.id','s.name','s.login_code')->first();
        abort_unless($owned,404);
        $secret=$links->issue($teacher,$group,$student);
        $url=route('homework.student.access',['token'=>$secret]);
        // The raw bearer URL is displayed ONCE via flash to the issuing teacher.
        // No plaintext token is persisted or written to app logs by us.
        return redirect()->route('homework.teacher.dashboard',['view'=>'groups'])
            ->with('student_magic_link',[
                'name'=>$owned->name,
                'url'=>$url,
                'expires_at'=>now()->addHours(HomeworkStudentAccessLinks::EXPIRY_HOURS)->format('Y-m-d H:i'),
            ])->with('ok','Student personal link ready. Share it privately / رابط الطالب جاهز للمشاركة الخاصة.');
    }

    public function revoke(Request $request,int $group,int $student,HomeworkStudentAccessLinks $links){
        $teacher=(int)Auth::id();
        $owned=DB::table('homework_students as s')->join('homework_groups as g','g.id','=','s.group_id')
            ->where('g.teacher_id',$teacher)->where('g.id',$group)->where('s.id',$student)
            ->select('s.id')->first();
        abort_unless($owned,404);
        $links->revokeStudent($student);
        return redirect()->route('homework.teacher.dashboard',['view'=>'groups'])
            ->with('ok','Unused student links revoked / تم إلغاء روابط الطالب غير المستخدمة.');
    }

    public function landing(Request $request,string $token){
        // GET never redeems the link; WhatsApp previews and crawlers should not
        // use up the one-time token. A browser auto-submits a CSRF-protected POST
        // and falls back to a manual button when JS is disabled.
        abort_unless(preg_match('/^[a-f0-9]{64}$/D',$token),404);
        return response()->view('homework.student-access',[
            'lang'=>in_array($request->query('lang'), ['ar', 'en'], true)
                ? $request->query('lang') : $request->session()->get('homework_lang','ar'),
            'token'=>$token,
            'androidDevice'=>str_contains(strtolower($request->userAgent() ?? ''),'android'),
            'appLaunchFailed'=>$request->query('app')==='unsupported',
        ])->header('Cache-Control','private, no-store, max-age=0')
          ->header('Referrer-Policy','no-referrer')
          ->header('X-Robots-Tag','noindex, nofollow, noarchive')
          ->header('X-Content-Type-Options','nosniff');
    }

    public function browserRedeem(Request $request,string $token,
                                  HomeworkStudentAccessLinks $links,HomeworkSessions $sessions) {
        $credentials=$links->redeem($token,'web',$sessions);
        if(!$credentials) {
            return redirect()->route('homework.student.login')
                ->withErrors(['code'=>'Link expired or already used. Ask your teacher for a new link / الرابط منتهي أو استُخدم؛ اطلب رابطًا جديدًا من المدرس.']);
        }
        $sessions->websiteLogin($request,$credentials);
        return redirect()->route('homework.student.dashboard');
    }

    public function apiRedeem(Request $request,HomeworkStudentAccessLinks $links,
                              HomeworkSessions $sessions) {
        $data=$request->validate([
            'token'=>'required|string|regex:/^[a-f0-9]{64}$/D',
            'platform'=>'required|in:android,ios',
        ]);
        $credentials=$links->redeem($data['token'],$data['platform'],$sessions);
        if(!$credentials)return response()->json(['message'=>'LINK_EXPIRED_USED_OR_REVOKED'],410);
        return response()->json($credentials+['message'=>'OTHER_SESSIONS_REVOKED'],200)
            ->header('Cache-Control','no-store');
    }
}
