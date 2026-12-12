<?php
namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class HomeworkSessions {
 public function login(string $code,string $password,string $platform): ?array {
  $student=DB::table('homework_students')->where('login_code',strtoupper(trim($code)))->first();
  if(!$student || !Hash::check($password,$student->password)) return null;
  $token=bin2hex(random_bytes(32));
  DB::table('homework_students')->where('id',$student->id)->update([
   'active_token_hash'=>hash('sha256',$token),'active_platform'=>substr($platform,0,24),
   'last_login_at'=>now(),'fcm_token'=>null,'push_opt_in'=>false,
  ]);
  return ['student_id'=>$student->id,'token'=>$student->id.'.'.$token];
 }
 public function current(Request $request): ?object {
  $raw=$request->bearerToken();
  if(!$raw && $request->hasSession())$raw=$request->session()->get('homework_student_token');
  if(!is_string($raw) || !preg_match('/^([1-9][0-9]*)\.([a-f0-9]{64})$/D',$raw,$m))return null;
  $student=DB::table('homework_students')->where('id',(int)$m[1])->first();
  if(!$student || !$student->active_token_hash ||
     !hash_equals($student->active_token_hash,hash('sha256',$m[2])))return null;
  return $student;
 }
 public function logout(Request $request): void {
  $student=$this->current($request);
  if($student)DB::table('homework_students')->where('id',$student->id)
   ->where('active_token_hash',$student->active_token_hash)
   ->update(['active_token_hash'=>null,'fcm_token'=>null,'push_opt_in'=>false]);
  if($request->hasSession())$request->session()->forget(['homework_student_token','homework_student_id']);
 }
 public function websiteLogin(Request $request,array $credentials): void {
  $request->session()->regenerate();
  $request->session()->put('homework_student_token',$credentials['token']);
  $request->session()->put('homework_student_id',$credentials['student_id']);
 }
};
